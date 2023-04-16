(function () {
  'use strict';
  const { __ } = wp.i18n;
  window.atai = window.atai || { postsPerPage: 3, iterations: 0, intervals: {} };

  function singleGenerateAJAX(attachmentId) {
    if (!attachmentId) {
      return Promise.reject(new Error('Attachment ID is missing'));
    }

    return new Promise((resolve, reject) => {
      jQuery.ajax({
        type: 'post',
        dataType: 'json',
        data: {
          'action': 'atai_single_generate',
          'security': wp_atai.security_single_generate,
          'attachment_id': attachmentId,
        },
        url: wp_atai.ajax_url,
        success: function (response) {
          resolve(response);
        },
        error: function (response) {
          reject(new Error('AJAX request failed'));
        }
      });
    });
  }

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
          window.atai.progressBarWrapper.hide();
          window.atai.progressButtonFinished.show();
          window.atai.progressHeading.text(__('Update complete!', 'alttext-ai'));
        }
      }
    });
  }

  jQuery('[data-bulk-generate-start]').on('click', function () {
    window.atai['progressWrapperEl'] = jQuery('[data-bulk-generate-progress-wrapper]');
    window.atai['progressHeading'] = jQuery('[data-bulk-generate-progress-heading]');
    window.atai['progressBarWrapper'] = jQuery('[data-bulk-generate-progress-bar-wrapper]');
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

  jQuery('.notice--atai.is-dismissible').on('click', '.notice-dismiss', function () {
    jQuery.ajax(wp_atai.ajax_url, {
      type: 'POST',
      data: {
        action: 'atai_expire_insufficient_credits_notice',
        security: wp_atai.security_insufficient_credits_notice,
      }
    });
  });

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
      let generateButton = createGenerateButton(generateButtonId, attachmentId, 'modal');
      hostWrapper.appendChild(generateButton);

      return true;
    }

    return false;
  }

  function createGenerateButton(generateButtonId, attachmentId, context) {
    const generateUrl = new URL(window.location.href);
    generateUrl.searchParams.set('atai_action', 'generate');

    // Button wrapper
    const button = document.createElement('span');
    button.id = generateButtonId;
    button.style.display = 'block';

    // Clickable anchor inside the wrapper for initiating the action
    const anchor = document.createElement('a');
    anchor.id = generateButtonId + '-anchor';
    anchor.href = generateUrl;
    anchor.className = 'button-secondary button-large';

    // Check if the attachment is eligible for generation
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

    // If attachment is not eligible, we disable the button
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

    // Button icon
    const img = document.createElement('img');
    img.src = wp_atai.icon_button_generate;
    img.alt = __('Update Alt Text with AltText AI', 'alttext-ai');
    anchor.appendChild(img);

    // Button label/text
    const span = document.createElement('span');
    span.innerText = __('Update Alt Text', 'alttext-ai');
    anchor.appendChild(span);

    button.appendChild(anchor);

    // Notice element below the button,
    // to display "Updated" message when action is successful
    const updateNotice = document.createElement('span');
    updateNotice.classList.add('atai-update-notice');
    button.appendChild(updateNotice);

    // Event listener to initiate generation
    anchor.addEventListener('click', async function (event) {
      event.preventDefault();
      const titleEl = (context == 'single') ? document.getElementById('title') : document.querySelector('[data-setting="title"] input');
      const altTextEl = (context == 'single') ? document.getElementById('attachment_alt') : document.querySelector('[data-setting="alt"] textarea');

      // Hide notice
      if (updateNotice) {
        updateNotice.innerText = '';
        updateNotice.classList.remove('atai-update-notice--success', 'atai-update-notice--error');
      }

      // Generate alt text
      const response = await singleGenerateAJAX(attachmentId);

      // Update alt text in DOM
      if (response.status === 'success') {
        altTextEl.value = response.alt_text;

        if (wp_atai.should_update_title === 'yes') {
          titleEl.value = response.alt_text;

          if (context == 'single') {
            // Add class to label to hide it; initially it behaves as placeholder
            titleEl.previousElementSibling.classList.add('screen-reader-text');
          }
        }

        updateNotice.innerText = __('Updated', 'alttext-ai');
        updateNotice.classList.add('atai-update-notice--success');

        setTimeout(() => {
          updateNotice.classList.remove('atai-update-notice--success');
        }, 3000);
      } else {
        let errorMessage = __('Unable to generate alt text. Check error logs for details.', 'alttext-ai');

        if (response?.message) {
          errorMessage = response.message;
        }

        updateNotice.innerText = errorMessage;
        updateNotice.classList.add('atai-update-notice--error');
      }

      // Reset button
      anchor.classList.remove('disabled');
      anchor.querySelector('span').innerText = __('Update Alt Text', 'alttext-ai');
    });

    return button;
  }

  /**
   * Manage Generation for Single Image
   */
  document.addEventListener('DOMContentLoaded', async () => {
    const isAttachmentPage = window.location.href.includes('post.php') && getQueryParam('post');
    const isAttachmentModal = window.location.href.includes('upload.php');
    let attachmentId = null;
    let generateButtonId = 'atai-generate-button';
    let hostWrapperId = 'alt-text-description';

    if (isAttachmentPage) {
      attachmentId = getQueryParam('post');

      // Bail early if no post ID.
      if (!attachmentId) {
        return false;
      }

      attachmentId = parseInt(attachmentId, 10);

      // Bail early if post ID is not a number.
      if (!attachmentId) {
        return;
      }

      let hostWrapper = document.getElementById(hostWrapperId);

      if (hostWrapper) {
        let generateButton = createGenerateButton(generateButtonId, attachmentId, 'single');
        hostWrapper.appendChild(generateButton);
      }
    } else if (isAttachmentModal) {
      attachmentId = getQueryParam('item');

      // Listen to modal open
      jQuery(document).on('click', 'ul.attachments li.attachment', function () {
        let element = jQuery(this);

        // Bail early if no data-id attribute.
        if (!element.attr('data-id')) {
          return;
        }

        attachmentId = parseInt(element.attr('data-id'), 10);

        // Bail early if post ID is not a number.
        if (!attachmentId) {
          return;
        }

        addGenerateButtonToModal(hostWrapperId, generateButtonId, attachmentId);
      });

      // Listen to modal navigation
      document.addEventListener('click', function(event) {
        // Bail early if not clicking on the modal navigation.
        if (!event.target.matches('.media-modal .right, .media-modal .left')) {
          return;
        }

        // Get attachment ID from URL.
        const urlParams = new URLSearchParams(window.location.search);
        attachmentId = urlParams.get('item');

        // Bail early if post ID is not a number.
        if (!attachmentId) {
          return;
        }

        addGenerateButtonToModal(hostWrapperId, generateButtonId, attachmentId);
      });

      // Bail early if no post ID.
      if (!attachmentId) {
        return false;
      }

      // Check if this is a modal based on the attachment ID
      if (attachmentId) {
        // Wait until modal is in the DOM.
        let intervalCount = 0;
        window.atai.intervals['singleModal'] = setInterval(() => {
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
            clearInterval(window.atai.intervals['singleModal']);
          }
        }, 500);
      }
    } else {
      return false;
    }
  });
})();
