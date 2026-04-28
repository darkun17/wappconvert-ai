(function ($) {
    'use strict';

    function renumberFaqRows() {
        $('#wcai-faq-rows .wcai-faq-row').each(function (index) {
            $(this).find('input, textarea').each(function () {
                var name = $(this).attr('name');
                if (!name) {
                    return;
                }
                name = name.replace(/faq_items\]\[[0-9]+\]/, 'faq_items][' + index + ']');
                $(this).attr('name', name);
            });
        });
    }

    $(document).on('click', '#wcai-add-faq', function () {
        var $rows = $('#wcai-faq-rows');
        var $last = $rows.find('.wcai-faq-row').last();
        var $clone = $last.clone();
        $clone.find('input, textarea').val('');
        $rows.append($clone);
        renumberFaqRows();
    });

    $(document).on('click', '.wcai-remove-faq', function () {
        var $rows = $('#wcai-faq-rows');
        if ($rows.find('.wcai-faq-row').length <= 1) {
            $(this).closest('.wcai-faq-row').find('input, textarea').val('');
            return;
        }
        $(this).closest('.wcai-faq-row').remove();
        renumberFaqRows();
    });
})(jQuery);
