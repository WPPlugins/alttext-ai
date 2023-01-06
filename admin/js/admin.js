(function ($) {
  'use strict';

  window.atai = window.atai || {};

  function bulkGenerateAJAX() {
    $.ajax({
      type: 'post',
      dataType: 'json',
      data: {
        'action': 'atai_bulk_generate',
        'security': wp_atai.security_bulk_generate
      },
      url: wp_atai.ajax_url,
      success: function (response) {
        window.atai.progressCurrent += response.count;
        window.atai.progressBarEl.data('current', window.atai.progressCurrent);
        window.atai.progressCurrentEl.text(window.atai.progressCurrent);

        const percentage = (window.atai.progressCurrent * 100) / window.atai.progressMax;
        window.atai.progressBarEl.css('width', percentage + '%');

        if (response.recursive) {
          bulkGenerateAJAX();
        } else {
          window.location.reload();
        }
      }
    });
  }

  $('[data-bulk-generate-start]').on('click', function () {
    window.atai['progressWrapperEl'] = $('[data-bulk-generate-progress-wrapper]');
    window.atai['progressBarEl'] = $('[data-bulk-generate-progress-bar]');
    window.atai['progressCurrentEl'] = $('[data-bulk-generate-progress-current]');
    window.atai['progressCurrent'] = window.atai.progressBarEl.data('current');
    window.atai['progressMax'] = window.atai.progressBarEl.data('max');

    this.style.display = 'none';
    window.atai.progressWrapperEl.css('display', 'block')

    bulkGenerateAJAX();
  });

  $('[data-atai-settings-enable]').on('change', function () {
    const $this = $(this);
    const state = this.checked ? 'yes' : 'no';

    if (window.atai.enable_interval) {
      clearTimeout(window.atai.enable_interval);
      window.atai.enable_interval = null;
    }

    $.ajax({
      type: 'post',
      dataType: 'json',
      data: {
        'action': 'atai_update_enable',
        'security': wp_atai.security_enable,
        'state': state,
      },
      url: wp_atai.ajax_url,
      success: function () {
        const messageEl = $this.parent().next();
        messageEl.css('visibility', 'visible');

        window.atai.enable_interval = setTimeout(function () {
          messageEl.css('visibility', 'hidden');
        }, 3000);
      }
    });
  });
})(jQuery);
