/* =========================================================
   Glamora Global jQuery Validation Initializer
   ========================================================= */
(function ($) {
    'use strict';

    if (!$ || !$.fn || !$.fn.validate) {
        return;
    }

    $.validator.setDefaults({
        errorElement: 'div',
        errorClass: 'gf-jq-error',
        ignore: ':hidden:not(.select2-hidden-accessible)',
        highlight: function (element) {
            var $el = $(element);
            $el.addClass('is-invalid');
            $el.closest('.input-group, .glam-input-group').addClass('gf-group-invalid');
            if ($el.hasClass('select2-hidden-accessible')) {
                $el.next('.select2-container').find('.select2-selection').addClass('is-invalid');
            }
        },
        unhighlight: function (element) {
            var $el = $(element);
            $el.removeClass('is-invalid');
            $el.closest('.input-group, .glam-input-group').removeClass('gf-group-invalid');
            if ($el.hasClass('select2-hidden-accessible')) {
                $el.next('.select2-container').find('.select2-selection').removeClass('is-invalid');
            }
        },
        errorPlacement: function (error, element) {
            var $el = $(element);
            if ($el.hasClass('select2-hidden-accessible') && $el.next('.select2-container').length) {
                error.insertAfter($el.next('.select2-container'));
            } else if ($el.closest('.input-group, .glam-input-group').length) {
                error.insertAfter($el.closest('.input-group, .glam-input-group'));
            } else if ($el.closest('.custom-ajax-wrapper').length) {
                error.insertAfter($el.closest('.custom-ajax-wrapper'));
            } else if ($el.closest('.form-check, .glam-remember-label').length) {
                error.insertAfter($el.closest('.form-check, .glam-remember-label'));
            } else {
                error.insertAfter($el);
            }
        },
        submitHandler: function (form) {
            var $form = $(form);
            var $loginBtn = $form.find('#loginSubmitBtn');
            if ($loginBtn.length) {
                $loginBtn.prop('disabled', true);
                $loginBtn.html('<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Signing In...');
            }
            form.submit();
        }
    });

    function initForms(context) {
        $(context).find('form').not('.no-validate').each(function () {
            var $form = $(this);
            $form.attr('novalidate', 'novalidate');

            if ($form.data('validator')) {
                return;
            }

            // Skip pure GET filter forms with no required fields
            var method = ($form.attr('method') || 'GET').toUpperCase();
            if (method === 'GET' && $form.find('[required], [data-rule-required]').length === 0) {
                return;
            }

            var rules = {};
            var messages = {};

            // Auto-wire password confirmation if present
            if ($form.find('#password').length && $form.find('#password-confirm').length) {
                rules['password_confirmation'] = {
                    required: true,
                    equalTo: '#password'
                };
                messages['password_confirmation'] = {
                    equalTo: 'Passwords do not match.'
                };
            }

            $form.validate({
                rules: rules,
                messages: messages
            });
        });
    }

    $(document).ready(function () {
        initForms(document);

        // Re-validate Select2 on change
        $(document).on('change', 'select.select2-hidden-accessible', function () {
            var $form = $(this).closest('form');
            if ($form.data('validator')) {
                $(this).valid();
            }
        });

        // Initialize any forms inside dynamically shown modals
        $(document).on('shown.bs.modal', '.modal', function () {
            initForms(this);
        });
    });
})(window.jQuery);
