(function ($) {
    'use strict';

    var DATA = window.twpgyNoticeData || {};

    function persistDismiss(noticeId) {
        if (!noticeId || !DATA.ajaxUrl || !DATA.nonce) {
            return;
        }
        $.post(DATA.ajaxUrl, {
            action: 'twpgy_notice_ignore_plugin_notice',
            nonce: DATA.nonce,
            notice_id: noticeId
        });
    }

    $(document).on('click', '.twpgy-notice-maybe-later', function (e) {
        e.preventDefault();
        var $btn    = $(this);
        var $notice = $btn.closest('.twpgy-notice');
        var id      = $btn.data('notice_id') || $notice.data('notice_id');

        persistDismiss(id);
        $notice.fadeOut(180, function () { $(this).remove(); });
    });

    // Also persist when the WP core "X" dismiss button is clicked.
    $(document).on('click', '.twpgy-notice .notice-dismiss', function () {
        var $notice = $(this).closest('.twpgy-notice');
        var id      = $notice.data('notice_id');
        persistDismiss(id);
    });

})(jQuery);
