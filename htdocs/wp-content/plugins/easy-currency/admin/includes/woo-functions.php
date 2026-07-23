<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
class ECCW_WOO_FUNCTIONS extends ECCW_Plugin_Settings {

    protected $ecccw_get_plugin_settings;
    protected $plugin_settings;
    protected $currency_server;
    private $geo_currency_data_cache = null;
    private $geo_currency_data_cached = false;

    /**
     * The instance whose methods are hooked to WooCommerce.
     *
     * remove_filter() matches on the exact object, so anything wanting to
     * unhook one of these callbacks needs this specific instance rather than a
     * fresh one.
     *
     * @var ECCW_WOO_FUNCTIONS|null
     */
    private static $instance = null;

    /**
     * @return ECCW_WOO_FUNCTIONS
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct(){

        self::$instance = $this;

        $this->currency_server = new ECCW_CURRENCY_SERVER();
        $this->ecccw_get_plugin_settings = new ECCW_Plugin_Settings();
        $this->plugin_settings = $this->ecccw_get_plugin_settings->ecccw_get_plugin_settings();

        if (!is_admin()) {

            add_filter('woocommerce_product_get_price', array($this, 'apply_custom_currency_rate'), 10, 2);

            add_filter('woocommerce_product_get_regular_price', array($this, 'apply_custom_currency_rate'), 10, 2);
            add_filter('woocommerce_product_get_sale_price', array($this, 'apply_custom_currency_rate'), 10, 2);

            // NEW filters for variable products
            add_filter('woocommerce_variable_price_html', array($this, 'eccw_convert_variable_price_html'), 10, 2);
            add_filter('woocommerce_variable_sale_price_html', array($this, 'eccw_convert_variable_price_html'), 10, 2);
            add_filter('woocommerce_get_price_html', array($this, 'eccw_convert_variable_price_html'), 20, 2);

            add_filter( 'woocommerce_package_rates', [ $this, 'eccw_convert_shipping_costs' ], 9999, 2 );
            add_action( 'woocommerce_before_calculate_totals', [ $this, 'eccw_clear_cached_shipping_rates' ] );

            // variation price

            add_filter('woocommerce_product_variation_get_price', array($this, 'eccw_convert_variation_price'), 10, 2);
            add_filter('woocommerce_product_variation_get_regular_price', array($this, 'eccw_convert_variation_price'), 10, 2);

            add_filter('woocommerce_currency_symbol', array($this, 'change_currency_symbol'), 10, 2);

            add_filter('wc_price_args', array($this, 'eccw_wc_price_format'));

            add_filter('woocommerce_price_format', array($this,'eccw_dynamic_currency_position'), 9999999, 2 );

            add_action('wp_loaded', array($this,'eccw_set_first_visit_currency_session') );

            add_action('woocommerce_cart_totals_after_order_total', array($this, 'eccw_display_approximate_amount'));
            add_action('woocommerce_review_order_after_order_total', array($this, 'eccw_display_approximate_amount'));

            // Append approximate price after each product's price html (shop, single, archive, etc.).
            // Priority 110 — runs after any price-info append (100) so the icon stays inline with the default price.
            add_filter( 'woocommerce_get_price_html', array( $this, 'eccw_append_approximate_to_price_html' ), 110, 2 );
        }

    }

    function eccw_dynamic_currency_position($format, $currency) {

        $plugin_settings = $this->plugin_settings;
        $allow_payment_with_selected_currency = isset($plugin_settings['options']['allow_payment_with_selected_currency']) && !empty($plugin_settings['options']['allow_payment_with_selected_currency']) ? $plugin_settings['options']['allow_payment_with_selected_currency'] : 'no';

        if( $this->eccw_should_skip_currency_conversion() ) {
            return $format;
        }

        $eccw_get_user_preferred_currency_data = $this->currency_server->eccw_get_user_preferred_currency_data();
        if (!empty($eccw_get_user_preferred_currency_data['symbol_position'])) {
            $symbol_position = $eccw_get_user_preferred_currency_data['symbol_position'];

            if ($symbol_position === 'right') {
                $format = '%2$s%1$s'; 
            } elseif ($symbol_position === 'right_space') {
                $format = '%2$s %1$s'; 
            } elseif ($symbol_position === 'left_space') {
                $format = '%1$s %2$s'; 
            } else {
                $format = '%1$s%2$s'; 
            }
        }

        return $format;
    }

    public function apply_custom_currency_rate_order($price, $item) {
    
        return $price; 
    }


    public function eccw_wc_price_format($args) {


        $plugin_settings = $this->plugin_settings;
        $allow_payment_with_selected_currency = isset($plugin_settings['options']['allow_payment_with_selected_currency']) && !empty($plugin_settings['options']['allow_payment_with_selected_currency']) ? $plugin_settings['options']['allow_payment_with_selected_currency'] : 'no';

        if( $this->eccw_should_skip_currency_conversion() ) {
            return $args;
        }

        $user_preferred_currency_data = $this->currency_server->eccw_get_user_preferred_currency_data();
        // Customize these settings
        $args['decimal_separator'] = isset($user_preferred_currency_data['decimal_separator']) && !empty($user_preferred_currency_data['decimal_separator']) ? $user_preferred_currency_data['decimal_separator'] : '.';  // Decimal separator (e.g., '.', ',')
        $args['thousand_separator'] = isset($user_preferred_currency_data['thousand_separator']) && !empty($user_preferred_currency_data['thousand_separator']) ? $user_preferred_currency_data['thousand_separator'] : ','; // Thousand separator (e.g., ',', ' ')
        $args['decimals'] = isset($user_preferred_currency_data['decimal']) && is_numeric($user_preferred_currency_data['decimal']) ? (int) $user_preferred_currency_data['decimal'] : 2;

        $rounding = isset($user_preferred_currency_data['rounding']) ? $user_preferred_currency_data['rounding'] : 'disable';
        if ( in_array($rounding, ['up', 'down', 'nearest'], true) ) {
            $args['decimals'] = 0;
        }

        return $args;
    }

    /**
     * Apply extra fee (fixed/percentage) and rounding (up/down/nearest) from
     * the user's preferred currency row.
     */
    public function eccw_apply_extra_fee_and_rounding($price) {
        if ( ! is_numeric($price) || (float) $price <= 0 ) {
            return $price;
        }

        if ( $this->eccw_should_skip_currency_conversion() ) {
            return $price;
        }

        $data = $this->currency_server->eccw_get_user_preferred_currency_data();
        if ( empty($data) || ! is_array($data) ) {
            return $price;
        }

        $price = (float) $price;

        $extra_fee      = isset($data['extra_fee']) && $data['extra_fee'] !== '' ? (float) $data['extra_fee'] : 0;
        $extra_fee_type = isset($data['extra_fee_type']) ? $data['extra_fee_type'] : 'fixed';

        if ( $extra_fee > 0 ) {
            if ( $extra_fee_type === 'percentage' ) {
                $price = $price + ( $price * ( $extra_fee / 100 ) );
            } else {
                $price = $price + $extra_fee;
            }
        }

        $rounding = isset($data['rounding']) ? $data['rounding'] : 'disable';

        switch ( $rounding ) {
            case 'up':
                $price = ceil($price);
                break;
            case 'down':
                $price = floor($price);
                break;
            case 'nearest':
                $price = round($price);
                break;
            case 'disable':
            default:
                break;
        }

        return $price;
    }


    public function apply_custom_currency_rate($price, $product) {

        if (!$product instanceof WC_Product) {
            $product = wc_get_product($product);
            if (!$product) return $price;
        }

        $currency_rate = $this->currency_server->eccw_get_currency_rate() ?: 1;

        // Priority 1: User Role Based Pricing (highest priority — no currency conversion applied)
        $user_role_prices = apply_filters('eccw_pricing_user_role_rules', [], $product);

        if (!empty($user_role_prices['easy_role_regular_price'])) {
            $role_regular_price = (float) $user_role_prices['easy_role_regular_price'];
            $role_sale_price    = isset($user_role_prices['easy_role_sale_price']) && $user_role_prices['easy_role_sale_price'] !== ''
                ? (float) $user_role_prices['easy_role_sale_price']
                : 0;

            $current_filter = current_filter();

            if ($current_filter === 'woocommerce_product_get_regular_price') {
                return $role_regular_price;
            } elseif ($current_filter === 'woocommerce_product_get_sale_price') {
                return $role_sale_price > 0 ? $role_sale_price : $role_regular_price;
            } elseif ($current_filter === 'woocommerce_product_get_price') {
                return $role_sale_price > 0 ? $role_sale_price : $role_regular_price;
            }
        }

        // Priority 2: Fixed Price Rules
        $geo_prices = apply_filters('eccw_pricing_geo_rules', [], $product);

        $fixed_rule_prices = apply_filters('eccw_pricing_fixed_rules', [], $product);

        $eccw_fixed_regular_price = isset($fixed_rule_prices['easy_fixed_rule_regular_price'])
            ? (float) $fixed_rule_prices['easy_fixed_rule_regular_price']
            : (float) get_post_meta($product->get_id(), '_regular_price', true);

        $eccw_fixed_sale_price = isset($fixed_rule_prices['easy_fixed_rule_sale_price'])
            ? (float) $fixed_rule_prices['easy_fixed_rule_sale_price']
            : (float) get_post_meta($product->get_id(), '_sale_price', true);

        // Priority 3: Geo IP Rules
        $geo_regular_price = isset($geo_prices['easy_geo_regular_price'])
            ? (float) $geo_prices['easy_geo_regular_price']
            : (float) get_post_meta($product->get_id(), '_regular_price', true);

        $geo_sale_price = isset($geo_prices['easy_geo_sale_price'])
            ? (float) $geo_prices['easy_geo_sale_price']
            : (float) get_post_meta($product->get_id(), '_sale_price', true);


        $current_filter = current_filter();

        if ($current_filter === 'woocommerce_product_get_regular_price') {
            if ( !empty( $fixed_rule_prices['easy_fixed_rule_regular_price'] ) ) {
                $final_price = $eccw_fixed_regular_price;
            } else {
                $final_price = $geo_regular_price;
            }

        } elseif ($current_filter === 'woocommerce_product_get_sale_price') {

            if ( !empty( $fixed_rule_prices['easy_fixed_rule_regular_price'] ) && !empty($fixed_rule_prices['easy_fixed_rule_sale_price'])) {
                $final_price = !empty($eccw_fixed_sale_price) && $eccw_fixed_sale_price > 0
                ? $eccw_fixed_sale_price
                : $eccw_fixed_regular_price;
            } else {
                $final_price = !empty($geo_sale_price) && $geo_sale_price > 0
                ? $geo_sale_price
                : $geo_regular_price;
            }
        } elseif ($current_filter === 'woocommerce_product_get_price') {

            if (  !empty( $fixed_rule_prices['easy_fixed_rule_regular_price'] ) && !empty($fixed_rule_prices['easy_fixed_rule_sale_price'])) {
                $final_price = !empty($eccw_fixed_sale_price) && $eccw_fixed_sale_price > 0
                ? $eccw_fixed_sale_price
                : $eccw_fixed_regular_price;
            } else {
                $final_price = !empty($geo_sale_price) && $geo_sale_price > 0
                ? $geo_sale_price
                : $geo_regular_price;
            }
        } else {
            $final_price = $price;
        }

        if (  empty( $fixed_rule_prices['easy_fixed_rule_regular_price'] ) ) {
            if (!$this->eccw_should_skip_currency_conversion()) {
                $final_price = (float) $final_price * $currency_rate;
                $final_price = $this->eccw_apply_extra_fee_and_rounding($final_price);
            }
        }

        return $final_price;
    }

    public function eccw_convert_variable_price_html($price_html, $product) {

        if( $this->eccw_should_skip_currency_conversion() ) {
            return $price_html;
        }

        if ( ! $product->is_type('variable') ) {
            return $price_html; 
        }

        $currency_rate = $this->currency_server->eccw_get_currency_rate();
        $currency_symbol = get_woocommerce_currency_symbol();
        $decimals = wc_get_price_decimals();

        if ($currency_rate ) {
            $min_price = (float) $product->get_variation_price('min', true);
            $max_price = (float) $product->get_variation_price('max', true);

            $converted_min = $min_price * $currency_rate;
            $converted_max = $max_price * $currency_rate;

            $converted_min = $this->eccw_apply_extra_fee_and_rounding($converted_min);
            $converted_max = $this->eccw_apply_extra_fee_and_rounding($converted_max);

            $converted_min = wc_price($converted_min);
            $converted_max = wc_price($converted_max);

            if ($min_price !== $max_price) {
                $price_html = $converted_min . ' – ' . $converted_max;
            } else {
                $price_html = $converted_min;
            }
        } else {
            return $price_html;
        }

        return $price_html;
    }

    /**
     * Convert WooCommerce shipping method costs based on custom currency rate.
     *
     * @param array $rates Shipping rates.
     * @param array $package Shipping package data.
     * @return array Modified rates with converted cost.
     */
    /**
     * Convert shipping costs based on selected currency.
     */
    public function eccw_convert_shipping_costs( $rates, $package ) {

        if ( $this->eccw_should_skip_currency_conversion() ) {
            return $rates;
        }

        $currency_rate = $this->currency_server->eccw_get_currency_rate();

        if ( ! $currency_rate || $currency_rate == 1 ) {
            return $rates;
        }

        foreach ( $rates as $rate_key => $rate ) {
            if ( isset( $rate->cost ) && $rate->cost > 0 ) {
                $converted_cost = floatval( $rate->cost ) * $currency_rate;
                $rates[ $rate_key ]->cost = $this->eccw_apply_extra_fee_and_rounding( $converted_cost );
            }

            if ( isset( $rate->taxes ) && is_array( $rate->taxes ) && ! empty( $rate->taxes ) ) {
                foreach ( $rate->taxes as $tax_id => $tax_cost ) {
                    $converted_tax = floatval( $tax_cost ) * $currency_rate;
                    $rates[ $rate_key ]->taxes[ $tax_id ] = $this->eccw_apply_extra_fee_and_rounding( $converted_tax );
                }
            }
        }

        return $rates;
    }

    /**
     * Clear WooCommerce cached shipping rates when currency changes.
     */
    public function eccw_clear_cached_shipping_rates( $cart ) {
        $current_currency = eccw_get_user_currency();
        if ( !empty($current_currency) ) {
            $session_currency = WC()->session->get( 'ecsw_shipping_currency' );

            if ( $current_currency !== $session_currency ) {
                WC()->session->set( 'ecsw_shipping_currency', $current_currency );
                WC()->session->set( 'shipping_for_package_0', false );
                WC()->shipping()->calculate_shipping( WC()->cart->get_shipping_packages() );
            }
        }
    }

    public function eccw_convert_variation_price($price, $product) {
      
        $plugin_settings = $this->plugin_settings;
        $allow_payment_with_selected_currency = $plugin_settings['options']['allow_payment_with_selected_currency'] ?? 'no';
        
        if( $this->eccw_should_skip_currency_conversion() ) {
            return $price;
        }
        
        // Get currency rate and convert
        $currency_rate = $this->currency_server->eccw_get_currency_rate();
        if ($currency_rate && $price > 0) {
            $converted = (float)$price * $currency_rate;
            return $this->eccw_apply_extra_fee_and_rounding($converted);
        }

        return $price;
    }

    public function change_currency_symbol($currency_symbol, $currency) {

        if ( $this->eccw_should_skip_currency_conversion() ) {
            return $currency_symbol;
        }

        $preferred_currency_data = $this->currency_server->eccw_get_user_preferred_currency_data();

        if ( empty( $preferred_currency_data ) || ! is_array( $preferred_currency_data ) ) {
            return $currency_symbol;
        }

        if ( ! empty($preferred_currency_data['custom_symbol']) ) {
            return $preferred_currency_data['custom_symbol'];
        }

        if ( ! empty($preferred_currency_data['code']) ) {
            $code = $preferred_currency_data['code'];

            // Prefer the plugin's JSON symbol — it carries distinctive glyphs
            // (e.g. "A$", "C$", "৳") where WC's built-in list collapses several
            // currencies to a plain "$".
            $json_symbol = $this->eccw_get_currency_json_symbol( $code );
            if ( ! empty( $json_symbol ) ) {
                return $json_symbol;
            }

            $all_symbols = get_woocommerce_currency_symbols();
            if ( ! empty( $all_symbols[ $code ] ) ) {
                return $all_symbols[ $code ];
            }

            return $code;
        }

        return $currency_symbol;
    }

    /**
     * Read the plugin's currency-countries.json once and return the symbol for
     * the given code, or an empty string when not found.
     */
    protected function eccw_get_currency_json_symbol( $code ) {
        static $data = null;

        if ( $data === null ) {
            $data     = array();
            $json_path = ECCW_PL_PATH . 'admin/assets/json/currency-countries.json';
            if ( file_exists( $json_path ) ) {
                $body = file_get_contents( $json_path );
                if ( $body ) {
                    $decoded = json_decode( $body, true );
                    if ( is_array( $decoded ) ) {
                        $data = $decoded;
                    }
                }
            }
        }

        return isset( $data[ $code ]['symbol'] ) ? $data[ $code ]['symbol'] : '';
    }

    /**
     * Check if currency conversion should be skipped for current request.
     *
     * @return bool
     */
    public function eccw_should_skip_currency_conversion() {
        $plugin_settings = $this->plugin_settings; 
        $allow_payment_with_selected_currency = isset($plugin_settings['options']['allow_payment_with_selected_currency']) && !empty($plugin_settings['options']['allow_payment_with_selected_currency'])
            ? $plugin_settings['options']['allow_payment_with_selected_currency']
            : 'no';

        if ($allow_payment_with_selected_currency !== 'no') {
            return false;
        }

        if ((function_exists('is_checkout') && is_checkout() && !is_wc_endpoint_url('order-pay')) ||
            (function_exists('is_wc_endpoint_url') && (is_wc_endpoint_url('order-received') || is_wc_endpoint_url('order-pay')))) {
            return true;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( defined( 'DOING_AJAX' ) && DOING_AJAX && isset( $_REQUEST['wc-ajax'] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $ajax_action = sanitize_text_field( wp_unslash( $_REQUEST['wc-ajax'] ));
            $checkout_ajax_actions = array(
                'update_order_review',
                'checkout',
                'get_refreshed_fragments',
                'woocommerce_checkout',
                'add_to_cart',
                'apply_coupon',
                'remove_coupon',
                'update_shipping_method'
            );
            if (in_array($ajax_action, $checkout_ajax_actions)) {
                return true;
            }
            
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            if ($ajax_action === 'checkout' && isset($_POST['woocommerce-process-checkout-nonce'])) {
                return true;
            }
        }

        if (defined('REST_REQUEST') && REST_REQUEST) {
            return true;
        }

        return false;
    }

    function eccw_set_first_visit_currency_session() {

        if ( ! class_exists('WooCommerce') || ! WC()->session ) {
            return;
        }

        $saved_settings = get_option('eccw_currency_settings', []);
        $options = isset($saved_settings['options']) ? $saved_settings['options'] : [];
        $welcome_currency = isset($options['eccw_welcome_currency']) ? $options['eccw_welcome_currency'] : '';

        $already_set = WC()->session->get('eccw_firstvisit_client_currency');

        if ( empty($already_set) ) {
            WC()->session->set('eccw_firstvisit_client_currency', $welcome_currency);
        }
    }

    private function eccw_get_geoip_currency_data() {
        if ( ! $this->geo_currency_data_cached ) {
            $this->geo_currency_data_cached = true;
            $this->geo_currency_data_cache  = $this->eccw_resolve_geoip_currency_data();
        }
        return $this->geo_currency_data_cache;
    }

    private function eccw_resolve_geoip_currency_data() {
        $eccw_currency_table = isset( $this->plugin_settings['eccw_currency_table'] ) ? $this->plugin_settings['eccw_currency_table'] : array();

        if ( empty( $eccw_currency_table ) ) {
            return null;
        }

        $visitor_country = eccw_detect_visitor_country();
        if ( empty( $visitor_country ) ) {
            return null;
        }

        // Build geo map directly from stored rules (bypasses auto-select enabled check).
        $raw_geo_data = get_option( 'eccw_currency_table_geo', array() );
        $geo_map      = array();

        foreach ( $raw_geo_data as $group ) {
            if ( ! isset( $group['countries'] ) || ! is_array( $group['countries'] ) ) {
                continue;
            }
            foreach ( $group['countries'] as $currency_code => $countries ) {
                if ( ! is_array( $countries ) ) {
                    continue;
                }
                if ( ! isset( $geo_map[ $currency_code ] ) ) {
                    $geo_map[ $currency_code ] = array();
                }
                $geo_map[ $currency_code ] = array_unique( array_merge( $geo_map[ $currency_code ], $countries ) );
            }
        }

        $geo_currency_code = null;
        foreach ( $geo_map as $currency_code => $countries ) {
            if ( in_array( $visitor_country, $countries, true ) ) {
                $geo_currency_code = $currency_code;
                break;
            }
        }

        if ( empty( $geo_currency_code ) ) {
            // Fallback: no admin geo rule covers this country (or no rules configured at all).
            // Try WooCommerce's i18n/locale-info.php — maps each country to its native currency_code.
            $geo_currency_code = $this->eccw_resolve_currency_via_locale_info( $visitor_country );
            if ( empty( $geo_currency_code ) ) {
                return null;
            }
        }

        foreach ( $eccw_currency_table as $currency ) {
            if ( isset( $currency['code'] ) && $currency['code'] === $geo_currency_code ) {
                return $currency;
            }
        }

        return null;
    }

    /**
     * Map an ISO-2 country code to a currency code via WooCommerce's i18n locale-info.
     * Used as a fallback when no admin-configured geo rule covers the visitor country.
     *
     * @param string $country_code ISO-2 country code (e.g. "GB").
     * @return string Currency code (e.g. "GBP") or empty string if WC unavailable / no mapping.
     */
    private function eccw_resolve_currency_via_locale_info( $country_code ) {
        if ( empty( $country_code ) || ! function_exists( 'WC' ) ) {
            return '';
        }
        $locale_path = WC()->plugin_path() . '/i18n/locale-info.php';
        if ( ! file_exists( $locale_path ) ) {
            return '';
        }
        $locale_info = include $locale_path;
        return isset( $locale_info[ $country_code ]['currency_code'] )
            ? sanitize_text_field( $locale_info[ $country_code ]['currency_code'] )
            : '';
    }

    public function eccw_display_approximate_amount() {

        $advanced_settings = isset( $this->plugin_settings['advanced_settings'] ) ? $this->plugin_settings['advanced_settings'] : array();

        $show_approx = isset( $advanced_settings['eccw_show_approximate_amount'] ) ? $advanced_settings['eccw_show_approximate_amount'] : '';


        if ( ! in_array( $show_approx, array( 'yes', '1', 1 ), true ) ) {
            return;
        }

        $geo_currency_data = $this->eccw_get_geoip_currency_data();

        if ( empty( $geo_currency_data ) || empty( $geo_currency_data['code'] ) ) {
            return;
        }

        $geo_currency_code = $geo_currency_data['code'];
        $geo_currency_rate = isset( $geo_currency_data['rate'] ) ? (float) $geo_currency_data['rate'] : 0;

        if ( ! $geo_currency_rate ) {
            return;
        }

        $current_currency = eccw_get_user_currency() ?: ( isset( $this->plugin_settings['default_currency'] ) ? $this->plugin_settings['default_currency'] : '' );
        if ( $current_currency === $geo_currency_code ) {
            return;
        }

        if ( ! WC()->cart ) {
            return;
        }

        $cart_total = (float) WC()->cart->get_total( 'edit' );

        if ( $this->eccw_should_skip_currency_conversion() ) {
            $base_total = $cart_total;
        } else {
            $current_rate = $this->currency_server->eccw_get_currency_rate() ?: 1;
            $base_total   = $cart_total / $current_rate;
        }

        $approximate_total = $base_total * $geo_currency_rate;

        $all_symbols = get_woocommerce_currency_symbols();
        $geo_symbol  = ! empty( $geo_currency_data['custom_symbol'] )
            ? $geo_currency_data['custom_symbol']
            : ( isset( $all_symbols[ $geo_currency_code ] ) ? $all_symbols[ $geo_currency_code ] : $geo_currency_code );

        $decimals     = isset( $geo_currency_data['decimal'] ) && $geo_currency_data['decimal'] !== '' ? (int) $geo_currency_data['decimal'] : 2;
        $decimal_sep  = ! empty( $geo_currency_data['decimal_separator'] )  ? $geo_currency_data['decimal_separator']  : '.';
        $thousand_sep = ! empty( $geo_currency_data['thousand_separator'] ) ? $geo_currency_data['thousand_separator'] : ',';

        $formatted_amount = number_format( $approximate_total, $decimals, $decimal_sep, $thousand_sep );

        echo '<tr class="eccw-approximate-amount">
            <th>' . esc_html__( 'Approximate amount', 'easy-currency' ) . '</th>
            <td><span>' . esc_html( $geo_symbol . $formatted_amount ) . ' <small>' . esc_html( $geo_currency_code ) . '</small></span></td>
        </tr>';
    }

    /**
     * Append approximate price (in visitor's geo currency) to a product's price HTML.
     * Active on shop, archive, and single product pages — skipped on cart/checkout
     * (where the cart-total approximate row is shown instead).
     */
    public function eccw_append_approximate_to_price_html( $price_html, $product ) {
        if ( is_admin() || ! $product instanceof WC_Product ) {
            return $price_html;
        }

        if ( ( function_exists( 'is_cart' ) && is_cart() ) || ( function_exists( 'is_checkout' ) && is_checkout() ) ) {
            return $price_html;
        }

        $advanced_settings = isset( $this->plugin_settings['advanced_settings'] ) ? $this->plugin_settings['advanced_settings'] : array();
        $show_approx       = isset( $advanced_settings['eccw_show_approximate_amount'] ) ? $advanced_settings['eccw_show_approximate_amount'] : '';

        if ( ! in_array( $show_approx, array( 'yes', '1', 1 ), true ) ) {
            return $price_html;
        }

        $geo_currency_data = $this->eccw_get_geoip_currency_data();
        if ( empty( $geo_currency_data ) || empty( $geo_currency_data['code'] ) ) {
            return $price_html;
        }

        $geo_currency_code = $geo_currency_data['code'];
        $geo_currency_rate = isset( $geo_currency_data['rate'] ) ? (float) $geo_currency_data['rate'] : 0;
        if ( ! $geo_currency_rate ) {
            return $price_html;
        }

        $current_currency = eccw_get_user_currency() ?: ( isset( $this->plugin_settings['default_currency'] ) ? $this->plugin_settings['default_currency'] : '' );
        if ( $current_currency === $geo_currency_code ) {
            return $price_html;
        }

        $regular_price = (float) $product->get_regular_price();
        $sale_price    = (float) $product->get_sale_price();
        $display_price = (float) $product->get_price();

        if ( $regular_price <= 0 && $display_price <= 0 ) {
            return $price_html;
        }

        $current_rate = $this->currency_server->eccw_get_currency_rate() ?: 1;

        $all_symbols = get_woocommerce_currency_symbols();
        $geo_symbol  = ! empty( $geo_currency_data['custom_symbol'] )
            ? $geo_currency_data['custom_symbol']
            : ( isset( $all_symbols[ $geo_currency_code ] ) ? $all_symbols[ $geo_currency_code ] : $geo_currency_code );

        $decimals        = isset( $geo_currency_data['decimal'] ) && $geo_currency_data['decimal'] !== '' ? (int) $geo_currency_data['decimal'] : 2;
        $decimal_sep     = ! empty( $geo_currency_data['decimal_separator'] )  ? $geo_currency_data['decimal_separator']  : '.';
        $thousand_sep    = ! empty( $geo_currency_data['thousand_separator'] ) ? $geo_currency_data['thousand_separator'] : ',';
        $symbol_position = ! empty( $geo_currency_data['symbol_position'] )    ? $geo_currency_data['symbol_position']    : 'left';

        $convert = function ( $price ) use ( $current_rate, $geo_currency_rate ) {
            $base = ( $current_rate > 0 ) ? ( $price / $current_rate ) : $price;
            return $base * $geo_currency_rate;
        };

        $format = function ( $price ) use ( $decimals, $decimal_sep, $thousand_sep, $geo_symbol, $symbol_position ) {
            $num = number_format( $price, $decimals, $decimal_sep, $thousand_sep );
            switch ( $symbol_position ) {
                case 'right':
                    return $num . $geo_symbol;
                case 'right_space':
                    return $num . ' ' . $geo_symbol;
                case 'left_space':
                    return $geo_symbol . ' ' . $num;
                default:
                    return $geo_symbol . $num;
            }
        };

        $is_on_sale = ( $regular_price > 0 && $sale_price > 0 && $sale_price < $regular_price );

        if ( $is_on_sale ) {
            $reg_str  = $format( $convert( $regular_price ) );
            $sale_str = $format( $convert( $sale_price ) );

            $approx_inner = sprintf(
                '<del aria-hidden="true">%1$s</del><span class="screen-reader-text">%2$s</span><ins aria-hidden="true">%3$s</ins><span class="screen-reader-text">%4$s</span>',
                esc_html( $reg_str ),
                esc_html( sprintf( /* translators: %s: original price */ __( 'Original price was: %s.', 'easy-currency' ), $reg_str ) ),
                esc_html( $sale_str ),
                esc_html( sprintf( /* translators: %s: current price */ __( 'Current price is: %s.', 'easy-currency' ), $sale_str ) )
            );
        } else {
            $single_price = $display_price > 0 ? $display_price : $regular_price;
            $approx_inner = '<bdi>' . esc_html( $format( $convert( $single_price ) ) ) . '</bdi>';
        }

        $approx_html = sprintf(
            '<span class="eccw-approximately-price-by-country" style="display:block;"><span class="eccw-approximately-label">%1$s</span> ~(%2$s)</span>',
            esc_html__( 'Approximately:', 'easy-currency' ),
            $approx_inner
        );

        return $price_html . $approx_html;
    }
}

new ECCW_WOO_FUNCTIONS();