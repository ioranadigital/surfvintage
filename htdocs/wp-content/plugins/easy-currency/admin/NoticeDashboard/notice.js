(function ($) {
    'use strict';

    var DATA = window.eccwNoticeData || {};

    function persistDismiss(noticeId) {
        if (!noticeId || !DATA.ajaxUrl || !DATA.nonce) {
            return;
        }
        // Use sendBeacon so the dismiss survives navigation — without this,
        // an async $.post can be aborted when the user reloads or clicks
        // away immediately after dismissing, and the notice re-appears.
        if (typeof navigator.sendBeacon === 'function') {
            var fd = new FormData();
            fd.append('action', 'eccw_notice_ignore_plugin_notice');
            fd.append('nonce', DATA.nonce);
            fd.append('notice_id', noticeId);
            navigator.sendBeacon(DATA.ajaxUrl, fd);
            return;
        }
        $.ajax({
            url: DATA.ajaxUrl,
            type: 'POST',
            async: false,
            data: {
                action: 'eccw_notice_ignore_plugin_notice',
                nonce: DATA.nonce,
                notice_id: noticeId
            }
        });
    }

    $(document).on('click', '.eccw-notice-maybe-later', function (e) {
        e.preventDefault();
        var $btn    = $(this);
        var $notice = $btn.closest('.eccw-notice');
        var id      = $btn.data('notice_id') || $notice.data('notice_id');

        persistDismiss(id);
        $notice.fadeOut(180, function () { $(this).remove(); });
    });

    // Also persist when the WP core "X" dismiss button is clicked.
    $(document).on('click', '.eccw-notice .notice-dismiss', function () {
        var $notice = $(this).closest('.eccw-notice');
        var id      = $notice.data('notice_id');
        persistDismiss(id);
    });

})(jQuery);
