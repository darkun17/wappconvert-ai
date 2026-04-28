(function ($) {
    'use strict';

    function cfg() {
        return window.WCAI || { settings: {}, context: {}, i18n: {}, ajaxUrl: '', nonce: '' };
    }

    function setContext($form) {
        var data = cfg();
        var c = data.context || {};
        $form.find('[data-wcai-product-id]').val(c.productId || '');
        $form.find('[data-wcai-product-name]').val(c.productName || '');
        $form.find('[data-wcai-product-price]').val(c.productPrice || '');
        $form.find('[data-wcai-page-url]').val(c.pageUrl || window.location.href);

        if (c.productName) {
            var $service = $form.find('[name="service"]');
            if ($service.length && (!$service.val() || $service.val() === 'Consulta general')) {
                $service.val(c.productName);
            }
        }
    }

    function responseBox($form, type, html) {
        var $box = $form.find('[data-wcai-form-response]');
        $box.removeClass('wcai-success wcai-error').addClass(type === 'success' ? 'wcai-success' : 'wcai-error');
        $box.html(html).prop('hidden', false);
    }

    function text(s) {
        return $('<div/>').text(s || '').html();
    }

    function initForms() {
        $('[data-wcai-lead-form]').each(function () {
            setContext($(this));
        });
    }

    $(document).on('click', '[data-wcai-open]', function () {
        var $widget = $(this).closest('[data-wcai-widget]');
        $widget.find('[data-wcai-panel]').prop('hidden', false);
        initForms();
    });

    $(document).on('click', '[data-wcai-close]', function () {
        $(this).closest('[data-wcai-panel]').prop('hidden', true);
    });

    $(document).on('click', '[data-wcai-faq-chip]', function () {
        var $panel = $(this).closest('[data-wcai-panel]');
        $panel.find('[data-wcai-faq-input]').val($(this).data('wcai-faq-chip'));
        $panel.find('[data-wcai-faq-search]').trigger('click');
    });

    $(document).on('click', '[data-wcai-faq-search]', function () {
        var data = cfg();
        var $box = $(this).closest('.wcai-faq-box');
        var $input = $box.find('[data-wcai-faq-input]');
        var $answer = $box.find('[data-wcai-faq-answer]');
        var question = $.trim($input.val());

        if (!question) {
            $answer.removeClass('wcai-success').addClass('wcai-error').text(data.i18n.faqEmpty || 'Write a question first.').prop('hidden', false);
            return;
        }

        $answer.removeClass('wcai-error').addClass('wcai-loading').text(data.i18n.faqSearching || 'Searching answer...').prop('hidden', false);

        $.ajax({
            url: data.ajaxUrl,
            method: 'POST',
            dataType: 'json',
            data: {
                action: 'wcai_search_faq',
                nonce: data.nonce,
                question: question
            }
        }).done(function (res) {
            if (res && res.success && res.data) {
                var title = res.data.matched && res.data.question ? '<strong>' + text(res.data.question) + '</strong><br>' : '';
                $answer.removeClass('wcai-loading wcai-error').addClass('wcai-success').html(title + res.data.answer).prop('hidden', false);
            } else {
                $answer.removeClass('wcai-loading').addClass('wcai-error').text('No answer available.').prop('hidden', false);
            }
        }).fail(function (xhr) {
            var msg = 'Could not search FAQ.';
            if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                msg = xhr.responseJSON.data.message;
            }
            $answer.removeClass('wcai-loading').addClass('wcai-error').text(msg).prop('hidden', false);
        });
    });

    $(document).on('submit', '[data-wcai-lead-form]', function (e) {
        e.preventDefault();
        var data = cfg();
        var $form = $(this);
        var $button = $form.find('[type="submit"]');
        var original = $button.text();

        setContext($form);

        if (!$form[0].checkValidity()) {
            $form[0].reportValidity();
            return;
        }

        $button.prop('disabled', true).text(data.i18n.sending || 'Sending...');

        var payload = $form.serializeArray();
        payload.push({ name: 'action', value: 'wcai_submit_lead' });
        payload.push({ name: 'nonce', value: data.nonce });

        $.ajax({
            url: data.ajaxUrl,
            method: 'POST',
            dataType: 'json',
            data: $.param(payload)
        }).done(function (res) {
            if (res && res.success && res.data) {
                var html = '<p>' + text(res.data.message || data.settings.successMessage || 'Lead saved.') + '</p>';
                if (res.data.whatsapp_url) {
                    html += '<p><a class="wcai-whatsapp-link" target="_blank" rel="noopener" href="' + res.data.whatsapp_url + '">' + text(data.i18n.continueWhatsApp || 'Continue on WhatsApp') + '</a></p>';
                } else {
                    html += '<p><small>WhatsApp number is not configured yet.</small></p>';
                }
                responseBox($form, 'success', html);
                $form[0].reset();
                setContext($form);
            } else {
                responseBox($form, 'error', text('Could not save the request.'));
            }
        }).fail(function (xhr) {
            var msg = 'Could not send the request.';
            if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                msg = xhr.responseJSON.data.message;
            }
            responseBox($form, 'error', text(msg));
        }).always(function () {
            $button.prop('disabled', false).text(original);
        });
    });

    $(function () {
        initForms();
    });
})(jQuery);
