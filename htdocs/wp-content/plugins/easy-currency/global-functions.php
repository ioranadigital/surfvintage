<?php
if (! defined('ABSPATH')) exit; // Exit if accessed directly

/**
 * Best-effort visitor IP detection (proxy/CDN aware).
 * Walks CF-Connecting-IP → X-Forwarded-For → X-Real-IP → REMOTE_ADDR.
 *
 * @return string Validated public IP, or empty string.
 */
function eccw_get_visitor_ip() {
    $candidates = array(
        'HTTP_CF_CONNECTING_IP',
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_REAL_IP',
        'REMOTE_ADDR',
    );

    foreach ( $candidates as $key ) {
        if ( empty( $_SERVER[ $key ] ) ) {
            continue;
        }

        $value = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );

        if ( false !== strpos( $value, ',' ) ) {
            $parts = explode( ',', $value );
            $value = trim( $parts[0] );
        }

        if ( filter_var( $value, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
            return $value;
        }
    }

    return '';
}

/**
 * Read the ip2location.io API key.
 *
 * Looks first in plugin settings (options.eccw_ip2location_api_key), then falls
 * back to the legacy ECCW_IP2LOCATION_API_KEY constant if defined in wp-config.
 *
 * @return string API key or empty string when unset.
 */
function eccw_get_ip2location_api_key() {
    $settings = get_option( 'eccw_currency_settings', array() );
    $options  = isset( $settings['options'] ) ? $settings['options'] : array();

    if ( ! empty( $options['eccw_ip2location_api_key'] ) ) {
        return sanitize_text_field( $options['eccw_ip2location_api_key'] );
    }

    if ( defined( 'ECCW_IP2LOCATION_API_KEY' ) && ECCW_IP2LOCATION_API_KEY ) {
        return (string) ECCW_IP2LOCATION_API_KEY;
    }

    return '';
}

/**
 * Resolve country code via ip2location.io. Successful results cached per-IP for
 * 24h; errors / empty responses cached for 1h so a transient outage doesn't
 * lock the site into a wrong country for a full day.
 *
 * @param string $ip Visitor IP.
 * @return string ISO-2 country code, or empty string on failure.
 */
function eccw_get_country_via_ip2location_api( $ip ) {
    if ( empty( $ip ) || ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
        return '';
    }

    $api_key = eccw_get_ip2location_api_key();
    if ( empty( $api_key ) ) {
        return '';
    }

    $cache_key = 'eccw_ip2location_geo_' . md5( $ip );
    $cached    = get_transient( $cache_key );
    if ( false !== $cached ) {
        return is_string( $cached ) ? $cached : '';
    }

    $url = add_query_arg(
        array(
            'key' => rawurlencode( $api_key ),
            'ip'  => rawurlencode( $ip ),
        ),
        'https://api.ip2location.io/'
    );

    $response = wp_remote_get(
        $url,
        array(
            'timeout' => 5,
            'headers' => array( 'Accept' => 'application/json' ),
        )
    );

    if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
        set_transient( $cache_key, '', HOUR_IN_SECONDS );
        return '';
    }

    $data         = json_decode( wp_remote_retrieve_body( $response ), true );
    $country_code = isset( $data['country_code'] ) ? strtoupper( sanitize_text_field( $data['country_code'] ) ) : '';

    // Cache full day on success, only an hour on empty (so a private-IP / quota miss self-heals).
    $ttl = ! empty( $country_code ) ? DAY_IN_SECONDS : HOUR_IN_SECONDS;
    set_transient( $cache_key, $country_code, $ttl );

    return $country_code;
}

/**
 * Resolve currency code for the visitor by matching their detected country
 * against the saved geo rules (eccw_currency_table_geo).
 *
 * Returns '' when:
 *   - "Auto select currency by countries Geo rule" is disabled
 *   - no geo rules are configured
 *   - visitor country can't be detected
 *   - no rule matches the visitor's country
 *
 * @return string ISO currency code, or empty string.
 */
function eccw_resolve_currency_by_geoip() {
    $currency_settings  = get_option( 'eccw_currency_settings', array() );
    $advanced_settings  = isset( $currency_settings['advanced_settings'] ) ? $currency_settings['advanced_settings'] : array();

    if (
        ! isset( $advanced_settings['eccw_auto_select_currency_by_country'] ) ||
        ! in_array( (string) $advanced_settings['eccw_auto_select_currency_by_country'], array( 'yes', '1' ), true )
    ) {
        return '';
    }

    $raw_geo_data = get_option( 'eccw_currency_table_geo', array() );
    if ( empty( $raw_geo_data ) ) {
        return '';
    }

    $visitor_country = eccw_detect_visitor_country();
    if ( empty( $visitor_country ) ) {
        return '';
    }

    foreach ( $raw_geo_data as $group ) {
        if ( ! isset( $group['countries'] ) || ! is_array( $group['countries'] ) ) {
            continue;
        }
        foreach ( $group['countries'] as $currency_code => $countries ) {
            if ( is_array( $countries ) && in_array( $visitor_country, $countries, true ) ) {
                return $currency_code;
            }
        }
    }

    return '';
}

/**
 * Detect visitor country (ISO-2 code).
 *
 * Detection order:
 *   1. ECCW_FORCE_COUNTRY constant — for local/dev testing (e.g. wp-config:
 *      define('ECCW_FORCE_COUNTRY','GB'); — bypasses every detection step.
 *   2. ip2location.io API (when an API key is saved in plugin settings or
 *      ECCW_IP2LOCATION_API_KEY is defined). Cached per-IP via transient.
 *   3. WooCommerce's WC_Geolocation (MaxMind GeoLite2 — only works when
 *      WooCommerce's "Default customer location" is set to a Geolocate option,
 *      so the database has been downloaded).
 *
 * @return string ISO-2 country code, or empty string when undetectable.
 */
function eccw_detect_visitor_country() {
    static $cached = null;
    if ( null !== $cached ) {
        return $cached;
    }

    // 1. Dev/test override.
    if ( defined( 'ECCW_FORCE_COUNTRY' ) && ECCW_FORCE_COUNTRY ) {
        $cached = strtoupper( sanitize_text_field( ECCW_FORCE_COUNTRY ) );
        return $cached;
    }

    $country = '';

    // 2. ip2location.io API.
    if ( eccw_get_ip2location_api_key() ) {
        $country = eccw_get_country_via_ip2location_api( eccw_get_visitor_ip() );
    }

    // 3. WooCommerce MaxMind fallback.
    if ( empty( $country ) && class_exists( 'WC_Geolocation' ) ) {
        $geo_data_ip = WC_Geolocation::geolocate_ip();
        $country     = isset( $geo_data_ip['country'] ) ? $geo_data_ip['country'] : '';
    }

    $cached = $country;
    return $country;
}

function eccw_get_pages_list_for_select()
{

    $special_pages = array(
        'home'              => 'Home Page',
        'single'            => 'Single Post/Page',
        'shop'              => 'Shop Page',
        'category'          => 'Category Page',
        'front_page'        => 'Front Page',
        'woocommerce'       => 'WooCommerce',
        'product_category'  => 'Product Category Page',
        'cart'              => 'Cart Page',
        'product'           => 'Single Product Page',
        'checkout'          => 'Checkout Page',
        'product_tag'       => 'Product Tag Page',
        'blog'              => 'Blog Page'
    );

    $special_page_ids = array();
    if (function_exists('wc_get_page_id')) {
        $special_page_ids[] = wc_get_page_id('shop');
        $special_page_ids[] = wc_get_page_id('cart');
        $special_page_ids[] = wc_get_page_id('checkout');
        $special_page_ids[] = wc_get_page_id('myaccount');
    }

    $special_page_ids = array_filter($special_page_ids, function ($id) {
        return $id > 0;
    });

    $pages = get_posts(array(
        'post_type'      => 'page',
        'post_status'    => 'publish',
        'orderby'        => 'title',
        'order'          => 'ASC',
        'posts_per_page' => -1,
    ));

    $normal_pages = array();
    if ( ! empty( $pages ) ) {
        foreach ( $pages as $page ) {
            if ( ! in_array( $page->ID, $special_page_ids, true ) ) {
                $normal_pages[ (string) $page->ID ] = $page->post_title;
            }
        }
    }

    $options = array(
        'Special Pages' => $special_pages,
        'Normal Pages'  => $normal_pages
    );

    return $options;
}


/**
 * Read the bundled currency/country map.
 *
 * The file ships inside this plugin, so it is read straight off disk and cached
 * for the request. Earlier versions fetched it with wp_remote_get() from the
 * site's own URL: a needless HTTP round trip on every render, and one that
 * returns a WP_Error wherever loopback requests are blocked, sit behind basic
 * auth, or hit a self-signed certificate — which then fataled ("Cannot use
 * object of type WP_Error as array") the moment a caller reached for ['body'].
 *
 * @return array Currency code => data. Empty array if the file can't be read.
 */
function eccw_get_currency_countries_data()
{
    static $cache = null;

    if ( null !== $cache ) {
        return $cache;
    }

    $cache = [];
    $file  = ECCW_PL_PATH . 'admin/assets/json/currency-countries.json';

    if ( ! is_readable( $file ) ) {
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            error_log( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                sprintf( '[Easy Currency] currency-countries.json missing or unreadable: %s', $file )
            );
        }
        return $cache;
    }

    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
    $body = file_get_contents( $file );

    if ( false === $body || '' === $body ) {
        return $cache;
    }

    $decoded = json_decode( $body, true );

    if ( ! is_array( $decoded ) ) {
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            error_log( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                sprintf( '[Easy Currency] currency-countries.json is not valid JSON: %s', json_last_error_msg() )
            );
        }
        return $cache;
    }

    $cache = $decoded;

    return $cache;
}

function eccw_get_currency_common_settings()
{

    $ecccw_get_plugin_settings = new ECCW_Plugin_Settings();
    $plugin_settings = $ecccw_get_plugin_settings->ecccw_get_plugin_settings();

    $admin_settings = new ECCW_admin_settings();
    $currency_settings = $plugin_settings;
    $eccw_currency_table = isset($currency_settings['eccw_currency_table']) ? $currency_settings['eccw_currency_table'] : [];
    $user_currency = eccw_get_user_currency();
    $default_currency = !empty($user_currency)
        ? $user_currency
        : (isset($currency_settings['default_currency']) ? $currency_settings['default_currency'] : 'USD');

    $welcome_currency = eccw_get_first_visit_currency();

    if ( !empty($welcome_currency) && !eccw_has_user_currency() ) {
        $default_currency = $welcome_currency;
    }

    $options = isset($currency_settings['options']) ? $currency_settings['options'] : [];
    $flag_visibility = isset($options['flag_visibility']) && !empty($options['flag_visibility']) ? $options['flag_visibility'] : 'no';

    // Decoded array, not an HTTP response — callers use it directly.
    $currency_countries = eccw_get_currency_countries_data();

    return [
        'eccw_currency_table' => $eccw_currency_table,
        'default_currency' => $default_currency,
        'flag_visibility' => $flag_visibility,
        'currency_countries' => $currency_countries,
    ];
}


 /**
 * Generate custom CSS from styles array
 *
 * @param array $styles Array of CSS rules and values.
 * @return string Generated CSS.
 */
/**
 * Generate custom CSS from styles array
 *
 * @param array $styles Array of CSS rules and values.
 * @return string Generated CSS.
 */
function eccw_generate_css(array $styles)
{
    $css = '';

    foreach ($styles as $selector => $properties) {

        if (empty(array_filter($properties))) {
            continue;
        }

        $css .= $selector . " {\n";
        foreach ($properties as $property => $value) {
            if ($value !== '') {
                $css .= "    {$property}: " . wp_strip_all_tags($value) . ";\n";
            }
        }
        $css .= "}\n";
    }

    return $css;
}

/**
 * eccw_do_shortcode function
 *
 * @param [type] $shortcode
 * @param array $atts
 * @return void
 */
function eccw_do_shortcode($shortcode, $atts = []) {
    $atts_string = '';
    foreach ($atts as $key => $value) {
        $atts_string .= $key . '="' . esc_attr($value) . '" ';
    }
    $atts_string = trim($atts_string);

    return do_shortcode("[$shortcode $atts_string]");
}

if ( ! function_exists( 'eccw_is_checkout_ajax_request' ) ) {

	/**
	 * Check if the current request is a WooCommerce checkout AJAX request.
	 *
	 * @return bool True if checkout-related AJAX request, false otherwise.
	 */
	function eccw_is_checkout_ajax_request() {
		if ( defined( 'DOING_AJAX' ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$ajax_request = isset( $_REQUEST['wc-ajax'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['wc-ajax'] ) ) : null;

			return in_array(
				$ajax_request,
				array( 'update_order_review', 'checkout', 'get_refreshed_fragments' ),
				true
			);
		}

		return false;
	}
}

/**
 * Get the currency storage type from settings.
 *
 * @return string 'session' or 'transient'
 */
function eccw_get_currency_storage_type() {
    $saved_settings = get_option('eccw_currency_settings');
    $options = isset($saved_settings['options']) ? $saved_settings['options'] : [];
    return isset($options['eccw_currency_storage']) ? $options['eccw_currency_storage'] : 'session';
}

/**
 * Set the user's preferred currency using the configured storage method.
 *
 * @param string $currency_code The currency code to store.
 */
function eccw_set_user_currency( $currency_code ) {
    $storage = eccw_get_currency_storage_type();
    $currency_code = sanitize_text_field( $currency_code );

    // Always mirror the currency into a cookie so it survives incognito sessions,
    // page caches, and environments where PHP sessions are unreliable.
    if ( ! headers_sent() ) {
        setcookie( 'eccw_user_currency', $currency_code, time() + ( 30 * DAY_IN_SECONDS ), '/' );
    }
    $_COOKIE['eccw_user_currency'] = $currency_code;

    if ($storage === 'transient') {
        $key = eccw_get_storage_key();
        if ($key) {
            set_transient('eccw_user_currency_' . $key, $currency_code, 30 * DAY_IN_SECONDS);
        }
    } else {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['eccw_user_preferred_currency'] = $currency_code;
        }
    }
}

/**
 * Whether "Compatible with cache plugins" is switched on.
 *
 * @return bool
 */
function eccw_is_cache_compat_enabled() {
    $saved    = get_option( 'eccw_currency_settings' );
    $advanced = isset( $saved['advanced_settings'] ) && is_array( $saved['advanced_settings'] )
        ? $saved['advanced_settings']
        : array();

    return isset( $advanced['eccw_cache_compatibility'] )
        && in_array( (string) $advanced['eccw_cache_compatibility'], array( 'yes', '1' ), true );
}

/**
 * The store's own currency — the one prices are actually entered in.
 *
 * @return string Uppercase ISO code.
 */
function eccw_get_base_currency() {
    $saved = get_option( 'eccw_currency_settings' );

    if ( ! empty( $saved['default_currency'] ) ) {
        return strtoupper( sanitize_text_field( $saved['default_currency'] ) );
    }

    return function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'USD';
}

/**
 * Get the user's preferred currency from the configured storage method.
 *
 * Every server-side "which currency is this visitor on?" read funnels through
 * here, so the filter below is the single place cache-compatibility mode has to
 * touch in order to pin a cacheable render to the base currency.
 *
 * @return string The currency code, or empty string if not set.
 */
function eccw_get_user_currency() {
    /**
     * Short-circuit the currency read before the storage is even touched.
     *
     * Returning a non-null value here skips eccw_resolve_user_currency()
     * entirely. Cache-compatibility mode uses this so a cacheable render never
     * calls session_start() / opens a WooCommerce session — a Set-Cookie on the
     * cache-fill request is by itself enough to stop most page caches from
     * storing the response.
     *
     * @since 1.2.0
     *
     * @param string|null $pre Null to read storage as usual.
     */
    $pre = apply_filters( 'eccw_pre_user_currency', null );
    if ( null !== $pre ) {
        return $pre;
    }

    /**
     * Filter the visitor's stored currency.
     *
     * @since 1.2.0
     *
     * @param string $currency Stored currency code, or '' when none is set.
     */
    return apply_filters( 'eccw_user_currency', eccw_resolve_user_currency() );
}

/**
 * Read the stored currency out of cookie / transient / session.
 *
 * @return string The currency code, or empty string if not set.
 */
function eccw_resolve_user_currency() {
    // Prefer the cookie — it is the only storage that works reliably across
    // incognito windows, PHP session misconfigurations, and server-side caches.
    if ( ! empty( $_COOKIE['eccw_user_currency'] ) ) {
        return sanitize_text_field( wp_unslash( $_COOKIE['eccw_user_currency'] ) );
    }

    $storage = eccw_get_currency_storage_type();

    if ($storage === 'transient') {
        $key = eccw_get_storage_key();
        if ($key) {
            $currency = get_transient('eccw_user_currency_' . $key);
            return $currency ? sanitize_text_field($currency) : '';
        }
        return '';
    } else {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['eccw_user_preferred_currency'])) {
            return sanitize_text_field($_SESSION['eccw_user_preferred_currency']);
        }
        return '';
    }
}

/**
 * Check if the user has a preferred currency set.
 *
 * @return bool
 */
function eccw_has_user_currency() {
    $currency = eccw_get_user_currency();
    return !empty($currency);
}

/**
 * Get a unique key for transient storage.
 *
 * @return string
 */
function eccw_get_storage_key() {
    if (is_user_logged_in()) {
        return 'user_' . get_current_user_id();
    }

    if (class_exists('WooCommerce') && WC()->session) {
        return 'wc_' . WC()->session->get_customer_id();
    }

    return '';
}

function eccw_get_first_visit_currency() {
   
    if ( ! class_exists('WooCommerce') || ! WC()->session ) {
        return '';
    }

    $first_visit_currency = WC()->session->get('eccw_firstvisit_client_currency');

    if ( !empty($first_visit_currency) ) {
        return $first_visit_currency;
    }
    
    return '';
}

function eccw_get_available_countries() {

    $eccw_currency_settings = get_option('eccw_currency_settings', []);

    $currencies = [];

    if (!empty($eccw_currency_settings) && isset($eccw_currency_settings['eccw_currency_table']) && count($eccw_currency_settings['eccw_currency_table']) > 0) {
        $eccw_currency_table = $eccw_currency_settings['eccw_currency_table'];

        foreach ($eccw_currency_table as $currency_data) {
            if (!empty($currency_data['code'])) {
                $currencies[$currency_data['code']] = $currency_data['code'];
            }
        }
    }

    $default_currency = isset($eccw_currency_settings['default_currency']) && !empty($eccw_currency_settings['default_currency']) ? $eccw_currency_settings['default_currency'] : 'USD';

    if ( isset($currencies[$default_currency]) ) {
        unset($currencies[$default_currency]);
    }

    return $currencies;
}

/**
 * Recursively sanitize input values.
 *
 * This function applies sanitize_text_field() to a single value
 * or recursively to all elements if an array is provided.
 *
 * @param mixed $value Value or array of values to sanitize.
 * @return mixed Sanitized value or array of sanitized values.
 */
function eccw_recursive_sanitize( $value ) {
    if ( is_array( $value ) ) {
        return array_map( 'eccw_recursive_sanitize', $value );
    }

    return sanitize_text_field( $value );
}


function eccw_get_shortcodes() {

    global $ECCW_Admin_Ajax;

    if ( ! isset( $ECCW_Admin_Ajax ) ) {
        return [];
    }

    $shortcodes = $ECCW_Admin_Ajax->eccw_get_all_shortcodes_cached();

    if ( empty( $shortcodes ) || ! is_array( $shortcodes ) ) {
        return [];
    }

    $options = [];

    foreach ( $shortcodes as $shortcode ) {
        if ( empty( $shortcode['id'] ) ) {
            continue;
        }

       
        $options[ $shortcode['id'] ] = $shortcode['switcher_name']
        // translators: %d is the switcher ID number.
            ?? sprintf( __( 'Switcher #%d', 'easy-currency' ), $shortcode['id'] );
    }

    return $options;
}


/* currency dropdown switcher block*/

add_filter( 'block_categories_all', 'eccw_currency_register_block_category', 10, 2 );

function eccw_currency_register_block_category( $categories, $post ) {

    $categories[] = array(
        'slug'  => 'easy-currency',
        'title' => __( 'Easy Currency', 'easy-currency' ),
        'icon'  => null, 
    );

    return $categories;
}

add_action('init', function() {

    $block_path = __DIR__ . '/build/currency-dropdown';

    if ( ! file_exists( $block_path . '/block.json' ) ) {
        return;
    }

    register_block_type( $block_path, [
        'attributes' => [
            'shortcode_id' => [
                'type' => 'string',
                'default' => '1', 
            ],
        ],
        'render_callback' => function( $attributes ) {
            $shortcode_id = $attributes['shortcode_id'] ?? '1';

            return do_shortcode("[easy_currency_switcher id='{$shortcode_id}']");
        },
    ] );
});


function eccw_enqueue_block_editor_assets() {
   
    wp_enqueue_script(
        'eccw-block-editor',
        ECCW_DIR_URL . "build/currency-dropdown/index.js",
        ['wp-blocks', 'wp-element', 'wp-components', 'wp-i18n', 'wp-editor'],
        ECCW_VERSION,
        true
    );

    $shortcodes = eccw_get_shortcodes(); 
    wp_add_inline_script(
        'eccw-block-editor',
        'var eccwData = ' . wp_json_encode(['shortcodes' => $shortcodes]) . ';'
    );
}


add_action( 'enqueue_block_editor_assets', 'eccw_enqueue_block_editor_assets' );