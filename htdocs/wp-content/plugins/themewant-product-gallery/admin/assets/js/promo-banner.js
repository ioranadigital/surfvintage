(function ($) {
    'use strict';

    var DATA = window.twpgyPromoBanner || {};

    function persistDismiss() {
        if (!DATA.ajaxUrl || !DATA.action || !DATA.nonce) {
            return;
        }
        $.post(DATA.ajaxUrl, {
            action: DATA.action,
            nonce: DATA.nonce
        });
    }

    $(document).on('click', '.twpgy-promo-banner__close', function (e) {
        e.preventDefault();
        var $banner = $(this).closest('.twpgy-promo-banner');
        persistDismiss();
        $banner.fadeOut(180, function () { $(this).remove(); });
    });

})(jQuery);
