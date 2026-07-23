
(function($) {

    ECCWPublic = {
        init: function (){
            this.closeDropdownOutSideClick();
            this.stripCurrencyFromUrl();
            $( document )
                .on( 'click.ECCWPublic', '.easy-currency-switcher .easy-currency-switcher-toggle', this.openDropdown )
                .on( 'click.ECCWPublic', '.easy-currency-switcher-select li', this.updateSwitcher )
        },
        stripCurrencyFromUrl: function () {
            var removeFromUrl = (typeof eccw_vars !== 'undefined' && eccw_vars.remove_currency_from_url === 'yes');
            if (!removeFromUrl || typeof window.history === 'undefined' || typeof window.history.replaceState !== 'function') {
                return;
            }
            try {
                var url = new URL(window.location.href);
                if (url.searchParams.has('easy_currency')) {
                    url.searchParams.delete('easy_currency');
                    var cleaned = url.pathname + (url.search ? url.search : '') + (url.hash || '');
                    window.history.replaceState({}, document.title, cleaned);
                }
            } catch (err) {}
        },
       openDropdown: function (e) {
            e.stopPropagation();
            $('.easy-currency-switcher-select').not($(this).siblings('.easy-currency-switcher-select')).removeClass('open drop-up');

            const $toggle = $(this);
            const $select = $toggle.siblings('.easy-currency-switcher-select');
            $select.toggleClass('open');

            const $form2 = $toggle.parents('.easy_currency_switcher_form');
            $form2.toggleClass('open');

            if ($select.hasClass('open')) {
                ECCWPublic.positionDropdown($select, $toggle);
            } else {
                $select.removeClass('drop-up');
            }
        },
        positionDropdown: function ($select, $toggle) {
            $select.removeClass('drop-up');

            const toggleRect = $toggle[0].getBoundingClientRect();
            const dropdownHeight = $select.outerHeight();
            const viewportHeight = window.innerHeight;
            const spaceBelow = viewportHeight - toggleRect.bottom;
            const spaceAbove = toggleRect.top;

            if (spaceBelow < dropdownHeight && spaceAbove > spaceBelow) {
                $select.addClass('drop-up');
            }
        },
        closeDropdownOutSideClick: function () {
            // Close dropdown when clicking outside
            $(document).on('click', function (e) {
                const dropdown = $('.easy-currency-switcher-select');
                if (!dropdown.is(e.target) && dropdown.has(e.target).length === 0) {
                    dropdown.removeClass('open drop-up'); // Close dropdown
                }
            });

            $(window).on('resize.ECCWPublic scroll.ECCWPublic', function () {
                $('.easy-currency-switcher-select.open').each(function () {
                    const $select = $(this);
                    const $toggle = $select.siblings('.easy-currency-switcher-toggle');
                    if ($toggle.length) {
                        ECCWPublic.positionDropdown($select, $toggle);
                    }
                });
            });
        },

        updateSwitcher: function (e) {
            e.preventDefault();
            e.stopPropagation();

            let $li = $(e.target).closest('li');
            let selectedCurrency = $li.data('value');

            if (!selectedCurrency) return;

            let $form = $li.closest('.easy_currency_switcher_form');

            $form.find('input[name="easy_currency"]').val(selectedCurrency);

            // Cache-compatibility mode swaps the prices in place over the REST
            // endpoint. The reload paths below can't be used there: they carry a
            // nonce that, on a cached page, belongs to whoever filled the cache.
            if (window.eccwCacheCompat && window.eccwCacheCompat.enabled) {
                window.eccwCacheCompat.select(selectedCurrency, $li);
                return;
            }

            let removeFromUrl = (typeof eccw_vars !== 'undefined' && eccw_vars.remove_currency_from_url === 'yes');
            let baseUrl = window.location.href.split('?')[0];

            if (removeFromUrl) {
                let formData = new FormData();
                formData.append('action', 'eccw_set_currency');
                formData.append('easy_currency', selectedCurrency);
                formData.append('eccw_nonce', $form.find('input[name="eccw_nonce"]').val() || '');

                fetch(eccw_vars.ajaxurl, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                }).then(response => response.json())
                  .then(data => {
                      window.location.href = baseUrl;
                  })
                  .catch(() => {
                      window.location.href = baseUrl;
                  });
                return;
            }

            let formData = new FormData($form[0]);
            let redirectUrl = baseUrl + '?easy_currency=' + selectedCurrency;

            fetch(redirectUrl, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            }).then(response => {
                if (response.redirected) {
                    window.location.href = response.url;
                } else {
                    window.location.href = redirectUrl;
                }
            });
        }

    }


    ECCWPublic.init();



})(jQuery);