(function () {
  'use strict';

  window.atai = window.atai || { postsPerPage: 3, iterations: 0, intervals: {} };

  function bulkGenerateAJAX() {
    jQuery.ajax({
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

  jQuery('[data-bulk-generate-start]').on('click', function () {
    window.atai['progressWrapperEl'] = jQuery('[data-bulk-generate-progress-wrapper]');
    window.atai['progressBarEl'] = jQuery('[data-bulk-generate-progress-bar]');
    window.atai['progressCurrentEl'] = jQuery('[data-bulk-generate-progress-current]');
    window.atai['progressCurrent'] = window.atai.progressBarEl.data('current');
    window.atai['progressSuccessfulEl'] = jQuery('[data-bulk-generate-progress-successful]');
    window.atai['progressSuccessful'] = window.atai.progressBarEl.data('successful');
    window.atai['progressMax'] = window.atai.progressBarEl.data('max');
    window.atai['progressButtonCancel'] = jQuery('[data-bulk-generate-cancel]');
    window.atai['progressButtonFinished'] = jQuery('[data-bulk-generate-finished]');

    this.style.display = 'none';
    window.atai.progressWrapperEl.css('display', 'block')

    bulkGenerateAJAX();
  });

  jQuery('[data-atai-settings-toggle]').on('change', function () {
    const $this = jQuery(this);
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

    jQuery.ajax({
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
})();

// Generate Button
(function () {
  const { __ } = wp.i18n;

  function getQueryParam(name) {
    name = name.replace(/[[]/, '\\[').replace(/[\]]/, '\\]');
    let regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
    let paramSearch = regex.exec(window.location.search);

    return paramSearch === null ? '' : decodeURIComponent(paramSearch[1].replace(/\+/g, ' '));
  }

  function addGenerateButtonToModal(hostWrapperId, generateButtonId, attachmentId) {
    let hostWrapper = document.getElementById(hostWrapperId);

    // Remove existing button, if any
    let oldGenerateButton = document.getElementById(generateButtonId);

    if (oldGenerateButton) {
      oldGenerateButton.remove();
    }

    if (hostWrapper) {
      let generateButton = createGenerateButton(generateButtonId, attachmentId);
      hostWrapper.appendChild(generateButton);

      return true;
    }

    return false;
  }

  function createGenerateButton(generateButtonId, attachmentId) {
    const generateUrl = new URL(window.location.href);
    generateUrl.searchParams.set('atai_action', 'generate');

    const button = document.createElement('div');
    button.id = generateButtonId;

    const anchor = document.createElement('a');
    anchor.id = generateButtonId + '-anchor';
    anchor.href = generateUrl;
    anchor.className = 'button-secondary button-large';

    const isAttachmentEligible = (attachmentId) => {
      let status = 'error';

      jQuery.ajax({
        type: 'post',
        dataType: 'json',
        async: false,
        data: {
          'action': 'atai_check_image_eligibility',
          'security': wp_atai.security_check_attachment_eligibility,
          'attachment_id': attachmentId,
        },
        url: wp_atai.ajax_url,
        success: function (response) {
          status = response.status;
        }
      });

      return status;
    };

    if (!wp_atai.can_user_upload_files || isAttachmentEligible(attachmentId) === 'error') {
      anchor.classList.add('disabled');
    }

    anchor.title = __('AltText AI: Update alt text for this single image', 'alttext-ai');
    anchor.onclick = function () {
      this.classList.add('disabled');
      let span = this.querySelector('span');

      if (span) {
        span.innerText = __('Processing...', 'alttext-ai');
      }
    };

    const img = document.createElement('img');
    img.src = wp_atai.icon_button_generate;
    img.alt = __('Update Alt Text with AltText AI', 'alttext-ai');
    anchor.appendChild(img);

    const span = document.createElement('span');
    span.innerText = __('Update Alt Text', 'alttext-ai');
    anchor.appendChild(span);

    button.appendChild(anchor);

    return button;
  }

  /**
  * DOMContentLoaded callback
  */
  document.addEventListener('DOMContentLoaded', async () => {
    let generateButtonId = 'atai-generate-button';
    let hostWrapperId = 'alt-text-description';

    if (window.location.href.includes('post.php')) {
      let attachmentId = getQueryParam('post');

      // Bail early if no post ID.
      if (!attachmentId) {
        return;
      }

      attachmentId = parseInt(attachmentId, 10);

      // Bail early if post ID is not a number.
      if (!attachmentId) {
        return;
      }

      let hostWrapper = document.getElementById(hostWrapperId);

      if (hostWrapper) {
        let generateButton = createGenerateButton(generateButtonId, attachmentId);
        hostWrapper.appendChild(generateButton);
      }
    } else if (window.location.href.includes('upload.php')) {
      let attachmentId = getQueryParam('item');
      // Check if this is a modal based on the attachment ID
      if (attachmentId) {
        // Wait until modal is in the DOM.
        let intervalCount = 0;
        let interval = setInterval(() => {
          intervalCount++;

          if (intervalCount > 20) {
            clearInterval(interval);
            return;
          }

          attachmentId = parseInt(attachmentId, 10);

          // Bail early if post ID is not a number.
          if (!attachmentId) {
            return;
          }

          let buttonAdded = addGenerateButtonToModal(hostWrapperId, generateButtonId, attachmentId);

          if (buttonAdded) {
            clearInterval(interval);
          }
        }, 500);
      }

      jQuery('body').on('click', 'ul.attachments li.attachment', function () {
        let element = jQuery(this);

        // Bail early if no data-id attribute.
        if (!element.attr('data-id')) {
          return;
        }

        let attachmentId = element.attr('data-id');

        attachmentId = parseInt(attachmentId, 10);

        // Bail early if post ID is not a number.
        if (!attachmentId) {
          return;
        }

        addGenerateButtonToModal(hostWrapperId, generateButtonId, attachmentId);
      });
    }
  });
})();
