<?php
/**
 * Compatible with cache plugins.
 *
 * Full-page caches key their stored HTML on the URL alone, so anything that
 * varies per visitor — and currency is exactly that — gets frozen at whatever
 * the first visitor saw. Rather than punching a hole in the cache (which costs
 * every visitor the speed they installed the cache plugin for), this mode makes
 * the cached HTML deliberately visitor-neutral:
 *
 *   1. Every cacheable page renders in the store's base currency, so the stored
 *      snapshot is identical for everyone and stays valid.
 *   2. Each price carries its base amount in a data attribute.
 *   3. After load the browser reads the visitor's own cookie and rewrites those
 *      prices, hitting the REST API only when the cookie isn't there yet.
 *
 * Cart, checkout and order pages opt out entirely: real money is never
 * calculated in the browser, and those pages are excluded from page caching by
 * default anyway.
 *
 * @package Easy_Currency
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ECCW_Cache_Compat {

    const REST_NAMESPACE = 'eccw/v1';
    const COOKIE         = 'eccw_user_currency';

    /**
     * Singleton instance.
     *
     * @var ECCW_Cache_Compat|null
     */
    private static $instance = null;

    /**
     * Memoized verdict for is_hydrated_request(). Null until the main query has
     * run, because is_cart()/is_checkout() can't be answered before then.
     *
     * @var bool|null
     */
    private $hydrated = null;

    /**
     * @return ECCW_Cache_Compat
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {

        if ( ! eccw_is_cache_compat_enabled() ) {
            return;
        }

        // REST is never page-cached, so it's the only channel that can tell the
        // browser the truth about this particular visitor.
        add_action( 'rest_api_init', array( $this, 'eccw_register_routes' ) );

        if ( is_admin() && ! wp_doing_ajax() ) {
            return;
        }

        add_action( 'template_redirect', array( $this, 'eccw_maybe_bypass_page_cache' ), 0 );

        add_filter( 'eccw_pre_user_currency', array( $this, 'eccw_force_base_currency' ), 10 );
        add_filter( 'eccw_pre_user_preferred_currency_data', array( $this, 'eccw_force_base_currency_data' ), 10 );

        // Tag every wc_price() output with the amount the browser needs.
        add_filter( 'wc_price', array( $this, 'eccw_tag_price' ), 99, 5 );

        add_action( 'wp', array( $this, 'eccw_unhook_visitor_specific' ), 1 );
        add_action( 'wp', array( $this, 'eccw_recalculate_money_context_totals' ), 5 );

        add_action( 'wp_enqueue_scripts', array( $this, 'eccw_enqueue' ), 20 );
        add_action( 'wp_head', array( $this, 'eccw_print_hydrating_flag' ), 0 );
    }

    /* ---------------------------------------------------------------------
     * Request classification
     * ------------------------------------------------------------------ */

    /**
     * Whether this request should render base currency and let the browser
     * convert.
     *
     * False for anything where the server must do the real arithmetic: cart,
     * checkout, order pages, AJAX fragments, REST and cron.
     *
     * Callers run as early as `wp_loaded`, where the only thing that can still
     * be answered wrongly is the money context — is_cart() needs the main query.
     * Requests that land on the cart or checkout therefore compute their totals
     * once more on `wp`; see eccw_recalculate_money_context_totals().
     *
     * @return bool
     */
    public function is_hydrated_request() {

        $can_memoize = did_action( 'wp' ) > 0;

        if ( $can_memoize && null !== $this->hydrated ) {
            return $this->hydrated;
        }

        $hydrate = true;

        if ( is_admin() ) {
            $hydrate = false;
        } elseif ( wp_doing_ajax() ) {
            $hydrate = false;
        } elseif ( $this->eccw_is_rest_request() ) {
            $hydrate = false;
        } elseif ( defined( 'DOING_CRON' ) && DOING_CRON ) {
            $hydrate = false;
        } elseif ( defined( 'WP_CLI' ) && WP_CLI ) {
            $hydrate = false;
        } elseif ( $this->eccw_is_money_context() ) {
            $hydrate = false;
        }

        /**
         * Filter whether the current request renders base currency for the
         * browser to convert.
         *
         * @since 1.2.0
         *
         * @param bool $hydrate True to render base currency.
         */
        $hydrate = (bool) apply_filters( 'eccw_cache_compat_hydrate_request', $hydrate );

        if ( $can_memoize ) {
            $this->hydrated = $hydrate;
        }

        return $hydrate;
    }

    /**
     * Whether this request is being served by the REST API.
     *
     * REST_REQUEST can't be trusted on its own here. It is defined by
     * rest_api_loaded() on `parse_request`, which runs inside wp() — while
     * WooCommerce calculates the cart totals on `wp_loaded`, the last thing
     * wp-settings.php does, before wp() is ever called. So during the one hook
     * that decides what the visitor is charged, a Store API request is
     * indistinguishable from a page render by that constant alone, and the
     * totals for the Cart and Checkout blocks would be computed against the
     * base currency and cached in the session.
     *
     * Matching the URL is what closes that window.
     *
     * @return bool
     */
    protected function eccw_is_rest_request() {

        if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
            return true;
        }

        // Plain-permalink form: /?rest_route=/wc/store/v1/cart.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( ! empty( $_GET['rest_route'] ) ) {
            return true;
        }

        if ( ! function_exists( 'rest_get_url_prefix' ) || empty( $_SERVER['REQUEST_URI'] ) ) {
            return false;
        }

        $path = (string) wp_parse_url(
            sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ),
            PHP_URL_PATH
        );

        if ( '' === $path ) {
            return false;
        }

        // Matched as a whole path segment so the prefix is still found on
        // installs living in a subdirectory.
        $prefix = trim( rest_get_url_prefix(), '/' );

        return (bool) preg_match( '#(^|/)' . preg_quote( $prefix, '#' ) . '(/|$)#', $path );
    }

    /**
     * Whether the page being rendered carries the Cart or Checkout block.
     *
     * is_cart() and is_checkout() only recognise the page WooCommerce is
     * configured to point at, plus the `[woocommerce_cart]` shortcode — see
     * CartCheckoutUtils::is_page_type(). A store that keeps its block cart on a
     * different page than the configured one therefore looks like an ordinary
     * page to them, and this mode would render the visitor's real cart against
     * the base currency. The block is real money wherever it happens to live, so
     * find it directly.
     *
     * @return bool
     */
    protected function eccw_has_cart_or_checkout_block() {

        if ( ! function_exists( 'has_block' ) ) {
            return false;
        }

        $post = get_post();

        if ( ! $post instanceof WP_Post ) {
            return false;
        }

        return has_block( 'woocommerce/cart', $post ) || has_block( 'woocommerce/checkout', $post );
    }

    /**
     * Whether this request renders a cart or checkout, however it is built.
     *
     * @return bool
     */
    protected function eccw_is_cart_or_checkout() {

        if ( did_action( 'wp' ) < 1 ) {
            return false;
        }

        if ( function_exists( 'is_cart' ) && is_cart() ) {
            return true;
        }

        if ( function_exists( 'is_checkout' ) && is_checkout() ) {
            return true;
        }

        return $this->eccw_has_cart_or_checkout_block();
    }

    /**
     * Pages where a wrong number means a wrong charge.
     *
     * @return bool
     */
    protected function eccw_is_money_context() {

        if ( did_action( 'wp' ) < 1 ) {
            return false;
        }

        if ( $this->eccw_is_cart_or_checkout() ) {
            return true;
        }

        if ( function_exists( 'is_account_page' ) && is_account_page() ) {
            return true;
        }

        if ( function_exists( 'is_wc_endpoint_url' )
            && ( is_wc_endpoint_url( 'order-received' ) || is_wc_endpoint_url( 'order-pay' ) ) ) {
            return true;
        }

        return false;
    }

    /* ---------------------------------------------------------------------
     * Rendering
     * ------------------------------------------------------------------ */

    /**
     * Force the base currency code on cacheable renders.
     *
     * Runs as the `eccw_pre_user_currency` short-circuit: returning the base
     * code skips the storage read entirely; returning $pre (null) lets it run
     * as normal on the pages that need the visitor's real currency.
     *
     * @param string|null $pre Null when the storage read should proceed.
     * @return string|null
     */
    public function eccw_force_base_currency( $pre ) {
        return $this->is_hydrated_request() ? eccw_get_base_currency() : $pre;
    }

    /**
     * Force the base currency row (rate, symbol, formatting) on cacheable
     * renders.
     *
     * Runs as the `eccw_pre_user_preferred_currency_data` short-circuit:
     * returning the base row skips the resolver (and its WooCommerce session
     * read); returning $pre (null) lets it run on cart/checkout.
     *
     * @param array|false|null $pre Null when the resolver should proceed.
     * @return array|false|null
     */
    public function eccw_force_base_currency_data( $pre ) {

        if ( ! $this->is_hydrated_request() ) {
            return $pre;
        }

        $base_row = $this->eccw_get_currency_row( eccw_get_base_currency() );

        if ( ! $base_row ) {
            return $pre;
        }

        $base_row['rate']      = 1;
        $base_row['extra_fee'] = '';
        $base_row['rounding']  = 'disable';

        return $base_row;
    }

    /**
     * Wrap a formatted price with the base amount so the browser can rewrite it.
     *
     * @param string     $html              Formatted price HTML.
     * @param string     $price             Formatted number.
     * @param array      $args              wc_price() args.
     * @param float      $unformatted_price Price before formatting.
     * @param float|null $original_price    Raw input price.
     * @return string
     */
    public function eccw_tag_price( $html, $price, $args, $unformatted_price, $original_price = null ) {

        if ( ! $this->is_hydrated_request() ) {
            return $html;
        }

        if ( ! is_numeric( $unformatted_price ) ) {
            return $html;
        }

        if ( isset( $args['in_span'] ) && ! $args['in_span'] ) {
            return $html;
        }

        if ( isset( $args['currency'] ) && '' !== $args['currency']
            && strtoupper( $args['currency'] ) !== eccw_get_base_currency() ) {
            return $html;
        }

        return '<span class="eccw-price" data-eccw-pending="1" data-eccw-amount="' . esc_attr( (string) (float) $unformatted_price ) . '">'
            . $html
            . '</span>';
    }

    /**
     * Flag the document as hydrating, from an inline script in <head>.
     *
     * This has to be inline and this early: a stylesheet can't wait for the
     * footer script to load without the base-currency prices flashing first.
     * Doing it from script rather than in the markup also means a visitor with
     * JavaScript disabled never gets the class, so the CSS that hides prices
     * never applies to them and they keep readable base-currency prices.
     *
     * @return void
     */
    public function eccw_print_hydrating_flag() {

        if ( ! $this->is_hydrated_request() ) {
            return;
        }

        echo '<script>document.documentElement.className+=" eccw-hydrating";</script>' . "\n";
    }

    /**
     * Drop the "approximate amount" output on hydrated pages.
     *
     * It renders a second price in the visitor's *detected country's* currency,
     * which is per-visitor by definition — on a cached page it would freeze
     * whoever triggered the cache fill and show their country to everyone after.
     * Not supported in this mode.
     *
     * @return void
     */
    public function eccw_unhook_visitor_specific() {

        if ( ! $this->is_hydrated_request() ) {
            return;
        }

        if ( ! class_exists( 'ECCW_WOO_FUNCTIONS' ) ) {
            return;
        }

        $woo = ECCW_WOO_FUNCTIONS::get_instance();

        remove_filter( 'woocommerce_get_price_html', array( $woo, 'eccw_append_approximate_to_price_html' ), 110 );
        remove_action( 'woocommerce_cart_totals_after_order_total', array( $woo, 'eccw_display_approximate_amount' ) );
        remove_action( 'woocommerce_review_order_after_order_total', array( $woo, 'eccw_display_approximate_amount' ) );

        remove_action( 'woocommerce_before_calculate_totals', array( $woo, 'eccw_clear_cached_shipping_rates' ) );
    }

    /**
     * Recompute the cart totals now that the request has been classified.
     *
     * WooCommerce calculates cart totals on `wp_loaded` and caches them in the
     * session. That is before the main query, so is_cart()/is_checkout() can't
     * be answered yet and is_hydrated_request() has to assume "cacheable page" —
     * meaning the totals get computed against the base currency even when the
     * visitor is on the cart.
     *
     * The classic cart never showed this: WC_Shortcode_Cart::output() calls
     * calculate_totals() again while rendering, after the currency is known. The
     * Cart and Checkout blocks don't — the Store API hands back whatever was
     * already calculated (CartController::get_cart_for_response()), so the block
     * showed base-currency totals while the shortcode showed converted ones.
     *
     * `wp` is the earliest hook where the real currency is known. Recalculating
     * here also rewrites the session copy, so a later Store API request reuses
     * the converted totals instead of the base-currency ones.
     *
     * @return void
     */
    public function eccw_recalculate_money_context_totals() {

        if ( ! function_exists( 'WC' ) || ! $this->eccw_is_cart_or_checkout() ) {
            return;
        }

        if ( ! WC()->cart || WC()->cart->is_empty() ) {
            return;
        }

        WC()->cart->calculate_totals();
    }

    /**
     * Tell page caches to skip the pages where the server must do the maths.
     *
     * @return void
     */
    public function eccw_maybe_bypass_page_cache() {

        if ( ! $this->eccw_is_money_context() ) {
            return;
        }

        if ( ! defined( 'DONOTCACHEPAGE' ) ) {
            define( 'DONOTCACHEPAGE', true );
        }

        if ( ! headers_sent() ) {
            nocache_headers();
        }
    }

    /* ---------------------------------------------------------------------
     * Currency table
     * ------------------------------------------------------------------ */

    /**
     * Find a row in the configured currency table.
     *
     * @param string $code Currency code.
     * @return array|false
     */
    public function eccw_get_currency_row( $code ) {

        $code = strtoupper( (string) $code );

        foreach ( $this->eccw_get_currency_table() as $row ) {
            if ( isset( $row['code'] ) && strtoupper( $row['code'] ) === $code ) {
                return $row;
            }
        }

        return false;
    }

    /**
     * The raw configured currency table.
     *
     * @return array
     */
    protected function eccw_get_currency_table() {

        $saved = get_option( 'eccw_currency_settings' );

        return ( isset( $saved['eccw_currency_table'] ) && is_array( $saved['eccw_currency_table'] ) )
            ? $saved['eccw_currency_table']
            : array();
    }

    /**
     * Whether a code is one the store actually offers.
     *
     * This is what protects the endpoint: an unknown code is rejected outright,
     * so there is nothing a forged request could set that a visitor couldn't
     * already pick from the dropdown.
     *
     * @param string $code Currency code.
     * @return bool
     */
    public function eccw_is_valid_currency( $code ) {
        return (bool) $this->eccw_get_currency_row( $code );
    }

    /**
     * Symbol for a code, preferring the row's custom symbol, then the plugin's
     * own JSON (which carries "A$", "C$", "৳" where WooCommerce collapses
     * several currencies to a plain "$"), then WooCommerce's list.
     *
     * Mirrors ECCW_WOO_FUNCTIONS::change_currency_symbol().
     *
     * @param string $code Currency code.
     * @param array  $row  Currency table row.
     * @return string
     */
    protected function eccw_get_symbol( $code, $row ) {

        if ( ! empty( $row['custom_symbol'] ) ) {
            return $row['custom_symbol'];
        }

        $countries = eccw_get_currency_countries_data();
        if ( ! empty( $countries[ $code ]['symbol'] ) ) {
            return $countries[ $code ]['symbol'];
        }

        $symbols = function_exists( 'get_woocommerce_currency_symbols' ) ? get_woocommerce_currency_symbols() : array();

        return ! empty( $symbols[ $code ] ) ? $symbols[ $code ] : $code;
    }

    /**
     * The currency table, normalized for the browser.
     *
     * Every value here is store-wide rather than per-visitor, so it is safe to
     * print into cached HTML.
     *
     * @return array
     */
    public function eccw_get_js_currency_table() {

        $table = array();

        foreach ( $this->eccw_get_currency_table() as $row ) {

            if ( empty( $row['code'] ) ) {
                continue;
            }

            $code     = strtoupper( $row['code'] );
            $rounding = isset( $row['rounding'] ) ? $row['rounding'] : 'disable';

            $decimals = ( isset( $row['decimal'] ) && is_numeric( $row['decimal'] ) ) ? (int) $row['decimal'] : 2;
            if ( in_array( $rounding, array( 'up', 'down', 'nearest' ), true ) ) {
                $decimals = 0;
            }

            $rate = isset( $row['rate'] ) && is_numeric( $row['rate'] ) ? (float) $row['rate'] : 0.0;
            $rate = $rate > 0 ? $rate : 1.0;

            $table[ $code ] = array(
                'code'     => $code,
                'rate'     => $rate,
                'symbol'   => html_entity_decode( $this->eccw_get_symbol( $code, $row ), ENT_QUOTES, 'UTF-8' ),
                'position' => ! empty( $row['symbol_position'] ) ? $row['symbol_position'] : 'left',
                'decimals' => $decimals,
                'decSep'   => ( isset( $row['decimal_separator'] ) && '' !== $row['decimal_separator'] ) ? $row['decimal_separator'] : '.',
                'thouSep'  => ( isset( $row['thousand_separator'] ) && '' !== $row['thousand_separator'] ) ? $row['thousand_separator'] : ',',
                'rounding' => $rounding,
                'fee'      => ( isset( $row['extra_fee'] ) && '' !== $row['extra_fee'] && is_numeric( $row['extra_fee'] ) ) ? (float) $row['extra_fee'] : 0,
                'feeType'  => isset( $row['extra_fee_type'] ) ? $row['extra_fee_type'] : 'fixed',
            );
        }

        return $table;
    }

    /* ---------------------------------------------------------------------
     * Assets
     * ------------------------------------------------------------------ */

    /**
     * Enqueue the hydration script.
     *
     * @return void
     */
    public function eccw_enqueue() {

        $js_path  = ECCW_PL_PATH . 'public/assets/js/cache-compat.js';
        $css_path = ECCW_PL_PATH . 'public/assets/css/cache-compat.css';

        wp_enqueue_style(
            'eccw-cache-compat',
            ECCW_PL_URL . 'public/assets/css/cache-compat.css',
            array(),
            file_exists( $css_path ) ? filemtime( $css_path ) : ECCW_VERSION
        );

        wp_enqueue_script(
            'eccw-cache-compat',
            ECCW_PL_URL . 'public/assets/js/cache-compat.js',
            array( 'jquery' ),
            file_exists( $js_path ) ? filemtime( $js_path ) : ECCW_VERSION,
            true
        );

        wp_localize_script(
            'eccw-cache-compat',
            'eccw_cache_vars',
            array(
                'restUrl' => esc_url_raw( rest_url( self::REST_NAMESPACE . '/currency' ) ),
                'base'    => eccw_get_base_currency(),
                'table'   => $this->eccw_get_js_currency_table(),
                'cookie'  => self::COOKIE,
                'hydrate' => $this->is_hydrated_request(),
            )
        );
    }

    /* ---------------------------------------------------------------------
     * REST
     * ------------------------------------------------------------------ */

    /**
     * Register the currency state endpoint.
     *
     * @return void
     */
    public function eccw_register_routes() {

        register_rest_route(
            self::REST_NAMESPACE,
            '/currency',
            array(
                array(
                    'methods'             => 'GET',
                    'callback'            => array( $this, 'eccw_rest_get_currency' ),
                    'permission_callback' => '__return_true',
                ),
                array(
                    'methods'             => 'POST',
                    'callback'            => array( $this, 'eccw_rest_set_currency' ),
                    'permission_callback' => '__return_true',
                    'args'                => array(
                        'currency' => array(
                            'required'          => true,
                            'type'              => 'string',
                            'sanitize_callback' => 'sanitize_text_field',
                        ),
                    ),
                ),
            )
        );
    }

    /**
     * Resolve this visitor's currency (cookie, GeoIP, welcome, default).
     *
     * Called only when the browser has no cookie yet, so the GeoIP lookup here
     * happens once per visitor rather than once per page view.
     *
     * @return WP_REST_Response
     */
    public function eccw_rest_get_currency() {

        $server   = new ECCW_CURRENCY_SERVER();
        $currency = $server->eccw_get_user_preferred_currency();

        if ( ! $this->eccw_is_valid_currency( $currency ) ) {
            $currency = eccw_get_base_currency();
        }

        $currency = strtoupper( $currency );

        eccw_set_user_currency( $currency );

        return $this->eccw_rest_response( $currency );
    }

    /**
     * Store the visitor's chosen currency.
     *
     * No nonce is required, and that is deliberate: on a cached page any nonce
     * printed into the HTML is a snapshot of whoever triggered the cache fill
     * and goes stale within the day, which is exactly the silent failure this
     * mode exists to remove. The currency code is validated against the store's
     * own table instead, so a forged request can only ever set a value the
     * visitor could already have picked from the dropdown.
     *
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response|WP_Error
     */
    public function eccw_rest_set_currency( $request ) {

        $currency = strtoupper( (string) $request->get_param( 'currency' ) );

        if ( ! $this->eccw_is_valid_currency( $currency ) ) {
            return new WP_Error(
                'eccw_invalid_currency',
                __( 'That currency is not enabled on this store.', 'easy-currency' ),
                array( 'status' => 400 )
            );
        }

        if ( class_exists( 'WooCommerce' ) && function_exists( 'WC' ) && WC()->session && ! WC()->session->has_session() ) {
            WC()->session->set_customer_session_cookie( true );
        }

        eccw_set_user_currency( $currency );

        return $this->eccw_rest_response( $currency );
    }

    /**
     * Build the response, with headers that keep proxies and CDNs from ever
     * storing one visitor's currency and handing it to the next.
     *
     * @param string $currency Currency code.
     * @return WP_REST_Response
     */
    protected function eccw_rest_response( $currency ) {

        $response = new WP_REST_Response(
            array(
                'currency' => $currency,
                'base'     => eccw_get_base_currency(),
            )
        );

        $response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
        $response->header( 'Vary', 'Cookie' );

        return $response;
    }
}

ECCW_Cache_Compat::get_instance();
