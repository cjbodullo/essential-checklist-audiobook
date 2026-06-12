(function ($) {
    'use strict';

    $(document).on('click', '.ecl-media-btn', function (e) {
        e.preventDefault();

        var targetId = $(this).data('target');
        var $input = $('#' + targetId);
        if (!$input.length) {
            return;
        }

        var frame = wp.media({
            title: 'Select file',
            button: { text: 'Use this file' },
            multiple: false,
        });

        frame.on('select', function () {
            var attachment = frame.state().get('selection').first().toJSON();
            if (attachment && attachment.url) {
                $input.val(attachment.url).trigger('change');
            }
        });

        frame.open();
    });
})(jQuery);
