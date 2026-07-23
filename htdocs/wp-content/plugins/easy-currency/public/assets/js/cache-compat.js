/**
 * Easy Currency — cache-plugin compatibility layer.
 *
 * The page arrives from the cache rendered in the store's base currency, with
 * every price carrying its raw base amount. This reads the visitor's own cookie
 * and rewrites those prices to their currency, so one cached snapshot serves
 * everybody correctly.
 *
 * The arithmetic here mirrors ECCW_WOO_FUNCTIONS::eccw_apply_extra_fee_and_rounding(),
 * eccw_wc_price_format() and eccw_dynamic_currency_position() on the PHP side.
 * If you change one, change the other — a mismatch shows the visitor a
 * different price than the server would charge.
 */
(function ($) {
    'use strict';

    if (typeof window.eccw_cache_vars === 'undefined') {
        return;
    }

    var vars = window.eccw_cache_vars;
    var HIDE_CLASS = 'eccw-hydrating';

    var ECCWCacheCompat = {

        enabled: true,

        /**
         * Kick off hydration.
         */
        init: function () {
            var self = this;

            // Cart/checkout: the server already did the real arithmetic and the
            // page was never cached. Nothing to rewrite.
            if (!vars.hydrate) {
                self.reveal();
                return;
            }

            // Never leave prices hidden because a request hung.
            self.failsafe = window.setTimeout(function () {
                self.reveal();
            }, 4000);

            var cookieCurrency = self.readCookie();

            if (cookieCurrency && self.row(cookieCurrency)) {
                self.apply(cookieCurrency);
                return;
            }

            // No cookie yet — ask the server once. It resolves GeoIP / welcome
            // currency and sets the cookie, so this never runs again.
            self.fetchState().then(function (currency) {
                self.apply(currency || vars.base);
            })['catch'](function () {
                self.apply(vars.base);
            });
        },

        /* ----------------------------------------------------------------
         * State
         * ------------------------------------------------------------- */

        readCookie: function () {
            var match = document.cookie.match(
                new RegExp('(?:^|; )' + vars.cookie.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)')
            );
            return match ? decodeURIComponent(match[1]).toUpperCase() : '';
        },

        fetchState: function () {
            return fetch(vars.restUrl, {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            }).then(function (res) {
                return res.json();
            }).then(function (data) {
                return data && data.currency ? data.currency : '';
            });
        },

        /**
         * Look up a currency's row. Returns undefined for codes the store
         * doesn't offer, which is what guards against a stale cookie.
         */
        row: function (code) {
            return vars.table[String(code).toUpperCase()];
        },

        /* ----------------------------------------------------------------
         * Money
         * ------------------------------------------------------------- */

        /**
         * Round half away from zero, matching PHP.
         *
         * The toPrecision(15) step drops the float noise that would otherwise
         * make values like 1.005 round the wrong way.
         */
        round: function (num, decimals) {
            var factor = Math.pow(10, decimals);
            return Math.round(Number((num * factor).toPrecision(15))) / factor;
        },

        /**
         * base amount -> target currency amount.
         * Mirrors apply_custom_currency_rate() + eccw_apply_extra_fee_and_rounding().
         */
        convert: function (baseAmount, row) {
            var price = baseAmount * row.rate;

            // PHP skips fees and rounding on zero/negative prices.
            if (price <= 0) {
                return price;
            }

            if (row.fee > 0) {
                price = row.feeType === 'percentage'
                    ? price + (price * (row.fee / 100))
                    : price + row.fee;
            }

            switch (row.rounding) {
                case 'up':
                    price = Math.ceil(price);
                    break;
                case 'down':
                    price = Math.floor(price);
                    break;
                case 'nearest':
                    price = this.round(price, 0);
                    break;
                default:
                    break;
            }

            return price;
        },

        /**
         * Mirrors PHP number_format().
         */
        formatNumber: function (amount, row) {
            var fixed = this.round(amount, row.decimals).toFixed(row.decimals);
            var parts = fixed.split('.');

            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, row.thouSep);

            return parts.join(row.decSep);
        },

        escapeHtml: function (str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        },

        /**
         * Rebuild WooCommerce's own price markup, so theme styles that target
         * .woocommerce-Price-currencySymbol keep working.
         *
         * The separators match eccw_dynamic_currency_position(), which uses a
         * plain space rather than WooCommerce's &nbsp;.
         */
        priceHtml: function (amount, row) {
            // WooCommerce puts the minus outside the symbol ("-$5.00", never
            // "$-5.00"), so the sign is split off before formatting.
            var negative = amount < 0;
            var num = this.formatNumber(Math.abs(amount), row);
            var sym = '<span class="woocommerce-Price-currencySymbol">' + this.escapeHtml(row.symbol) + '</span>';
            var inner;

            switch (row.position) {
                case 'right':
                    inner = num + sym;
                    break;
                case 'right_space':
                    inner = num + ' ' + sym;
                    break;
                case 'left_space':
                    inner = sym + ' ' + num;
                    break;
                default:
                    inner = sym + num;
                    break;
            }

            return '<span class="woocommerce-Price-amount amount"><bdi>'
                + (negative ? '-' : '') + inner
                + '</bdi></span>';
        },

        /* ----------------------------------------------------------------
         * Painting
         * ------------------------------------------------------------- */

        /**
         * Rewrite every tagged price into the given currency.
         */
        paintPrices: function (currency) {
            var self = this;
            var row = self.row(currency);

            if (!row) {
                return;
            }

            $('.eccw-price[data-eccw-amount]').each(function () {
                var $el = $(this);
                var base = parseFloat($el.attr('data-eccw-amount'));

                if (isNaN(base)) {
                    return;
                }

                var html = self.priceHtml(self.convert(base, row), row);
                var $amount = $el.find('.woocommerce-Price-amount').first();

                // Replace only the amount itself. wc_price() can append a tax
                // label ("ex. VAT") as a sibling, and overwriting the wrapper
                // would silently drop it.
                if ($amount.length) {
                    $amount.replaceWith(html);
                } else {
                    $el.html(html);
                }

                $el.removeAttr('data-eccw-pending');
            });
        },

        /**
         * Copy one label from the chosen option onto the switcher's button.
         *
         * Both are conditional on the same Show/Hide setting, so when the option
         * has no such span the button has none either — but check anyway rather
         * than blanking the button from a missing source.
         */
        copyLabel: function ($li, $toggle, sourceSel, targetSel) {
            var $src = $li.find(sourceSel).first();

            if ($src.length) {
                $toggle.find(targetSel).text($src.text().trim());
            }
        },

        /**
         * Point the switcher at the active currency by copying from the option
         * the server already rendered — no extra flag/symbol data needed.
         */
        paintSwitcher: function (currency) {
            var self = this;
            var code = String(currency).toUpperCase();

            // Dropdown shortcode.
            $('.easy-currency-switcher-select').each(function () {
                var $list = $(this);
                var $li = $list.find('li[data-value="' + code + '"]');

                if (!$li.length) {
                    return;
                }

                $list.find('li.option').removeClass('selected');
                $li.addClass('selected');

                var $toggle = $list.closest('.easy-currency-switcher')
                    .find('.easy-currency-switcher-toggle').first();

                if (!$toggle.length) {
                    return;
                }

                var flag = $li.find('img.flag').attr('src');
                if (flag) {
                    $toggle.find('img.flag').attr('src', flag);
                }

                $toggle.find('.easy-country-code').text(code);
                self.copyLabel($li, $toggle, '.eccw-dropdown-country-name', '.easy-country-name');
                self.copyLabel($li, $toggle, '.eccw-dropdown-symbol-code', '.easy-country-symbol');
            });

            // Popup shortcode.
            $('.easy-currency-popup-switcher').each(function () {
                var $switcher = $(this);
                var $li = $switcher.find('.easy-currency-popup-item[data-value="' + code + '"]');

                if (!$li.length) {
                    return;
                }

                $switcher.find('.easy-currency-popup-item').removeClass('selected');
                $li.addClass('selected');

                var $toggle = $switcher.find('> .easy-currency-switcher-toggle').first();

                if (!$toggle.length) {
                    return;
                }

                var flag = $li.find('img.flag').attr('src');
                if (flag) {
                    $toggle.find('img.flag').attr('src', flag);
                }

                $toggle.find('.easy-country-code').text(code);
                self.copyLabel($li, $toggle, '.eccw-popup-name', '.easy-country-name');
                self.copyLabel($li, $toggle, '.eccw-popup-symbol', '.easy-country-symbol');
            });
        },

        reveal: function () {
            if (this.failsafe) {
                window.clearTimeout(this.failsafe);
                this.failsafe = null;
            }
            document.documentElement.className =
                document.documentElement.className.replace(
                    new RegExp('(?:^|\\s)' + HIDE_CLASS + '(?!\\S)', 'g'), ''
                );
        },

        /**
         * Paint everything and hand control back to the page.
         */
        apply: function (currency) {
            this.current = String(currency).toUpperCase();

            this.paintPrices(this.current);
            this.paintSwitcher(this.current);
            this.reveal();

            $(document.body).trigger('eccw_currency_hydrated', [this.current]);
        },

        /* ----------------------------------------------------------------
         * Switching
         * ------------------------------------------------------------- */

        /**
         * Handle a click on a currency option.
         *
         * Called by public-script.js / popup.js instead of their own reload
         * path. Sends no nonce on purpose: on a cached page any nonce in the
         * HTML belongs to whoever filled the cache and expires within a day,
         * which is the silent 400/403 this mode exists to remove. The server
         * validates the code against the store's currency table instead.
         */
        select: function (currency, $li) {
            var self = this;
            var code = String(currency).toUpperCase();

            if (!self.row(code)) {
                return;
            }

            if ($li && $li.length) {
                $li.addClass('selected').siblings().removeClass('selected');
            }

            fetch(vars.restUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ currency: code })
            }).then(function (res) {
                if (!res.ok) {
                    throw new Error('eccw: currency rejected');
                }
                return res.json();
            }).then(function (data) {
                var applied = (data && data.currency) ? data.currency : code;

                // On pages the server renders for real (cart, checkout) the new
                // currency has to come from a fresh request.
                if (!vars.hydrate) {
                    window.location.reload();
                    return;
                }

                self.apply(applied);
            })['catch'](function () {
                // Fall back to a reload rather than showing a price the server
                // hasn't agreed to.
                window.location.reload();
            });
        }
    };

    window.eccwCacheCompat = ECCWCacheCompat;

    $(function () {
        ECCWCacheCompat.init();
    });

})(jQuery);
