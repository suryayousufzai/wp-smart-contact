/**
 * WP Smart Contact — Frontend AJAX Form Handler
 */
(function ($) {
    'use strict';

    $(document).ready(function () {

        $('#wsc-contact-form').on('submit', function (e) {
            e.preventDefault();

            var $form    = $(this);
            var $btnText = $form.find('.wsc-btn-text');
            var $btnLoad = $form.find('.wsc-btn-loading');
            var $btn     = $form.find('.wsc-submit-btn');
            var $success = $form.closest('.wsc-form-wrap').find('.wsc-success');
            var $error   = $form.closest('.wsc-form-wrap').find('.wsc-error');

            // Hide previous messages
            $success.hide();
            $error.hide();

            // Show loading state
            $btnText.hide();
            $btnLoad.show();
            $btn.prop('disabled', true);

            // Collect form data
            var formData = {
                action:      'wsc_submit',
                nonce:       wscData.nonce,
                wsc_name:    $('#wsc_name').val(),
                wsc_email:   $('#wsc_email').val(),
                wsc_subject: $('#wsc_subject').val() || 'General Inquiry',
                wsc_message: $('#wsc_message').val(),
            };

            // AJAX request
            $.ajax({
                url:      wscData.ajax_url,
                type:     'POST',
                data:     formData,
                success:  function (response) {
                    if (response.success) {
                        $success.text(response.data.message).show();
                        $form[0].reset();
                    } else {
                        $error.text(response.data.message).show();
                    }
                },
                error: function () {
                    $error.text('Something went wrong. Please try again.').show();
                },
                complete: function () {
                    $btnText.show();
                    $btnLoad.hide();
                    $btn.prop('disabled', false);
                }
            });
        });

    });

}(jQuery));
