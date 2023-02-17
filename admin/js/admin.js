(function ($) {
  'use strict';

  window.atai = window.atai || { postsPerPage: 3, iterations: 0, intervals: {} };

  function bulkGenerateAJAX() {
    $.ajax({
      type: 'post',
      dataType: 'json',
      data: {
        'action': 'atai_bulk_generate',
        'security': wp_atai.security_bulk_generate,
        'posts_per_page': window.atai.postsPerPage,
        'offset': window.atai.postsPerPage * window.atai.iterations,
      },
      url: wp_atai.ajax_url,
      success: function (response) {
        window.atai.progressCurrent += response.process_count;
        window.atai.progressSuccessful += response.success_count;

        window.atai.progressBarEl.data('current', window.atai.progressCurrent);
        window.atai.progressCurrentEl.text(window.atai.progressCurrent);
        window.atai.progressSuccessfulEl.text(window.atai.progressSuccessful);

        const percentage = (window.atai.progressCurrent * 100) / window.atai.progressMax;
        window.atai.progressBarEl.css('width', percentage + '%');

        if (response.recursive) {
          window.atai.iterations++;
          bulkGenerateAJAX();
        } else {
          window.atai.progressButtonCancel.hide();
          window.atai.progressButtonFinished.show();
        }
      }
    });
  }

  $('[data-bulk-generate-start]').on('click', function () {
    window.atai['progressWrapperEl'] = $('[data-bulk-generate-progress-wrapper]');
    window.atai['progressBarEl'] = $('[data-bulk-generate-progress-bar]');
    window.atai['progressCurrentEl'] = $('[data-bulk-generate-progress-current]');
    window.atai['progressCurrent'] = window.atai.progressBarEl.data('current');
    window.atai['progressSuccessfulEl'] = $('[data-bulk-generate-progress-successful]');
    window.atai['progressSuccessful'] = window.atai.progressBarEl.data('successful');
    window.atai['progressMax'] = window.atai.progressBarEl.data('max');
    window.atai['progressButtonCancel'] = $('[data-bulk-generate-cancel]');
    window.atai['progressButtonFinished'] = $('[data-bulk-generate-finished]');

    this.style.display = 'none';
    window.atai.progressWrapperEl.css('display', 'block')

    bulkGenerateAJAX();
  });

  $('[data-atai-settings-toggle]').on('change', function () {
    const $this = $(this);
    const optionName = this.dataset.ataiOptionName;
    var state;
    if (this.type == 'checkbox') {
      state = this.checked ? 'yes' : 'no';
    } else {
      state = this.value;
    }

    if (window.atai.intervals[optionName]) {
      clearTimeout(window.atai.intervals[optionName]);
      window.atai.intervals[optionName] = null;
    }

    $.ajax({
      type: 'post',
      dataType: 'json',
      data: {
        'action': 'atai_update_toggle_option',
        'security': wp_atai.security_update_toggle,
        'option': optionName,
        'state': state,
      },
      url: wp_atai.ajax_url,
      success: function () {
        const noticeEl = $this.closest('td').find('.atai-toggle-notice');
        noticeEl.css('visibility', 'visible');

        window.atai.intervals[optionName] = setTimeout(function () {
          noticeEl.css('visibility', 'hidden');
        }, 3000);
      }
    });
  });
})(jQuery);
