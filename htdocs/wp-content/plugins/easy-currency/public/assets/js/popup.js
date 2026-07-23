/* Easy Currency — Dropdown Popup Shortcode */
(function ($) {
    'use strict';

    var ECCWPopup = {
        init: function () {
            $(document)
                .on('click.eccwPopup', '.easy-currency-popup-switcher > .easy-currency-switcher-toggle', this.openModal)
                .on('click.eccwPopup', '.easy-currency-popup-modal [data-eccw-popup-close]', this.closeModal)
                .on('keydown.eccwPopup', '.easy-currency-popup-modal [data-eccw-popup-close]', this.closeModalKeyboard)
                .on('click.eccwPopup', '.easy-currency-popup-item', this.applyCurrency)
                .on('keydown.eccwPopup', '.easy-currency-popup-item', this.applyCurrencyKeyboard)
                .on('input.eccwPopup', '.easy-currency-popup-search-input', this.filterList)
                .on('keydown.eccwPopup', this.handleEsc);
        },

        openModal: function (e) {
            e.preventDefault();
            e.stopPropagation();

            var $btn = $(e.currentTarget);
            var $modal = $btn.siblings('.easy-currency-popup-modal');
            if (!$modal.length) return;

            $btn.attr('aria-expanded', 'true');
            $modal.attr('aria-hidden', 'false').addClass('is-open');
            $('body').addClass('easy-currency-popup-open');

            var $input = $modal.find('.easy-currency-popup-search-input');
            $input.val('');
            $modal.find('.easy-currency-popup-item').removeClass('is-hidden');
            setTimeout(function () { $input.trigger('focus'); }, 50);
        },

        closeModal: function (e) {
            if (e) { e.preventDefault(); e.stopPropagation(); }

            var $modal = $(e ? e.currentTarget : null).closest('.easy-currency-popup-modal');
            if (!$modal.length) $modal = $('.easy-currency-popup-modal.is-open');

            $modal.removeClass('is-open').attr('aria-hidden', 'true');
            $modal.closest('.easy-currency-popup-switcher')
                .find('> .easy-currency-switcher-toggle')
                .attr('aria-expanded', 'false');
            $('body').removeClass('easy-currency-popup-open');
        },

        closeModalKeyboard: function (e) {
            if (e.key !== 'Enter' && e.key !== ' ') return;
            e.preventDefault();
            ECCWPopup.closeModal(e);
        },

        handleEsc: function (e) {
            if (e.key === 'Escape' && $('.easy-currency-popup-modal.is-open').length) {
                ECCWPopup.closeModal();
            }
        },

        filterList: function (e) {
            var query = $(e.currentTarget).val().trim().toLowerCase();
            var $items = $(e.currentTarget).closest('.easy-currency-popup-modal').find('.easy-currency-popup-item');
            if (!query) { $items.removeClass('is-hidden'); return; }
            $items.each(function () {
                var $li = $(this);
                var hay = ($li.attr('data-search') || '').toLowerCase();
                $li.toggleClass('is-hidden', hay.indexOf(query) === -1);
            });
        },

        applyCurrencyKeyboard: function (e) {
            if (e.key !== 'Enter' && e.key !== ' ') return;
            e.preventDefault();
            $(e.currentTarget).trigger('click');
        },

        applyCurrency: function (e) {
            e.preventDefault();
            e.stopPropagation();

            var $li = $(e.currentTarget);
            var selectedCurrency = $li.data('value');
            if (!selectedCurrency) return;

            var $form = $li.closest('.easy_currency_switcher_form');
            $form.find('input[name="easy_currency"]').val(selectedCurrency);

            $li.addClass('selected').siblings().removeClass('selected');

            // Cache-compatibility mode swaps the prices in place over the REST
            // endpoint. The reload paths below can't be used there: they carry a
            // nonce that, on a cached page, belongs to whoever filled the cache.
            if (window.eccwCacheCompat && window.eccwCacheCompat.enabled) {
                ECCWPopup.closeModal(e);
                window.eccwCacheCompat.select(selectedCurrency, $li);
                return;
            }

            var removeFromUrl = (typeof eccw_vars !== 'undefined' && eccw_vars.remove_currency_from_url === 'yes');
            var baseUrl = window.location.href.split('?')[0];

            if (removeFromUrl) {
                var formData = new FormData();
                formData.append('action', 'eccw_set_currency');
                formData.append('easy_currency', selectedCurrency);
                formData.append('eccw_nonce', $form.find('input[name="eccw_nonce"]').val() || '');

                fetch(eccw_vars.ajaxurl, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                }).then(function (r) { return r.json(); })
                  .then(function () { window.location.href = baseUrl; })
                  .catch(function () { window.location.href = baseUrl; });
                return;
            }

            var redirectUrl = baseUrl + '?easy_currency=' + encodeURIComponent(selectedCurrency);
            var fd = new FormData($form[0]);

            fetch(redirectUrl, {
                method: 'POST',
                body: fd,
                credentials: 'same-origin'
            }).then(function (response) {
                window.location.href = response.redirected ? response.url : redirectUrl;
            }).catch(function () {
                window.location.href = redirectUrl;
            });
        }
    };

    $(function () { ECCWPopup.init(); });

})(jQuery);
