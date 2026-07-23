<?php
if (!defined('ABSPATH')) die('No direct access allowed');
class ECCW_CURRENCY_VIEW  extends ECCW_CURRENCY_SWITCHER { 

    protected $ecccw_get_plugin_settings;
    protected $plugin_settings;
    public $shortcode_id_proudct_page;
    protected $single_shortcode_onoff;
 
    public function __construct(){

        $this->ecccw_get_plugin_settings = new ECCW_Plugin_Settings();
        $this->plugin_settings = $this->ecccw_get_plugin_settings->ecccw_get_plugin_settings();

        $saved_settings = get_option('eccw_currency_settings');
        $options = isset($saved_settings['options']) ? $saved_settings['options'] : [];
        $switcher_pos = isset( $options['eccw_shortcode_pos_product_singlepage'] ) ? $options['eccw_shortcode_pos_product_singlepage'] : '';

        $this->shortcode_id_proudct_page = isset( $options['eccw_shortcode_show_on_product_pages'] ) ? $options['eccw_shortcode_show_on_product_pages'] : '';
        $this->single_shortcode_onoff = 
            ( isset( $options['eccw_show_hide_single_product_location'] ) 
            && $options['eccw_show_hide_single_product_location'] === 'yes' )
            ? 1 
            : 0;

        if( $switcher_pos == 'before_short_description') {
            add_action( "woocommerce_single_product_summary", [$this, 'eccw_single_shortcode_position'], 19 );
        }  else {
           add_action( $switcher_pos, [$this, 'eccw_single_shortcode_position']);
        }

        add_action( 'init', [$this, 'eccw_add_currency_nonce'] );
        add_action( 'init', [$this, 'ecccw_update_currency'] );
        add_action( 'wp_ajax_eccw_set_currency', [$this, 'eccw_ajax_set_currency'] );
        add_action( 'wp_ajax_nopriv_eccw_set_currency', [$this, 'eccw_ajax_set_currency'] );
        add_shortcode( 'easy_currency_switcher', [$this, 'eccw_get_currency_switcher'] );
        add_shortcode( 'easy_currency_dropdown_popup', [$this, 'eccw_get_currency_dropdown_popup'] );

    }

    /**
     * AJAX: set the user's preferred currency without adding a query string to the URL.
     */
    public function eccw_ajax_set_currency() {

        if ( ! isset( $_POST['eccw_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['eccw_nonce'] ) ), 'eccw_currency_update_nonce' ) ) {
            wp_send_json_error( [ 'message' => __( 'Invalid nonce', 'easy-currency' ) ], 403 );
        }

        $currency = isset( $_POST['easy_currency'] )
            ? strtoupper( sanitize_text_field( wp_unslash( $_POST['easy_currency'] ) ) )
            : '';

        if ( empty( $currency ) ) {
            wp_send_json_error( [ 'message' => __( 'No currency provided', 'easy-currency' ) ], 400 );
        }

        if ( class_exists( 'WooCommerce' ) && function_exists( 'WC' ) && WC()->session && ! WC()->session->has_session() ) {
            WC()->session->set_customer_session_cookie( true );
        }

        eccw_set_user_currency( $currency );

        wp_send_json_success( [ 'currency' => $currency ] );
    }

    public function eccw_set_cookie($name, $value, $duration_days) {
        $expiryTime = time() + ($duration_days * 24 * 60 * 60); 
        setcookie($name, $value, $expiryTime, "/");
    }

    public function eccw_add_currency_nonce(){

        // Nothing anywhere reads this cookie back, and the Set-Cookie header it
        // emits on a visitor's first request is by itself enough to stop
        // Varnish, Nginx FastCGI cache and most CDNs from storing the response —
        // so the page cache would never fill, for a cookie that does nothing.
        if ( eccw_is_cache_compat_enabled() ) {
            return;
        }

        if ( ! isset( $_COOKIE['eccw_currency_nonce'] ) ) {
           $this->eccw_set_cookie('eccw_currency_nonce', wp_create_nonce( 'apply_custom_currency_rate' ), 30);
        }
    }

    /**
     * Check if the "Remove Currency Data from URLs" toggle is enabled.
     */
    protected function eccw_should_remove_currency_from_url() {
        $saved   = get_option( 'eccw_currency_settings' );
        $options = isset( $saved['options'] ) && is_array( $saved['options'] ) ? $saved['options'] : [];
        return isset( $options['eccw_remove_currency_from_url'] ) && $options['eccw_remove_currency_from_url'] === 'yes';
    }

    /**
     * Update user preferred currency and handle redirect
     */
    public function ecccw_update_currency(){

        $remove_from_url = $this->eccw_should_remove_currency_from_url();

        // If the toggle is on and a legacy ?easy_currency=XXX param is in the GET,
        // apply the currency server-side and redirect to the clean URL. This also
        // handles requests coming from stale JS or cached HTML.
        if ( $remove_from_url
            && ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'GET' === strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) )
            && isset( $_GET['easy_currency'] )
            && ! headers_sent() ) {

            $get_currency = strtoupper( sanitize_text_field( wp_unslash( $_GET['easy_currency'] ) ) );
            if ( ! empty( $get_currency ) ) {
                eccw_set_user_currency( $get_currency );
            }

            if ( isset( $_SERVER['REQUEST_URI'] ) ) {
                $clean_url = remove_query_arg( 'easy_currency', sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) );
                wp_safe_redirect( $clean_url );
                exit;
            }
        }

        // Verify the nonce
        if ( ! isset( $_POST['eccw_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['eccw_nonce'] ) ), 'eccw_currency_update_nonce' ) ) {
            // Nonce verification failed
           return;
        }

         $curr_req = isset( $_REQUEST['easy_currency'] )
            ? sanitize_text_field( wp_unslash( $_REQUEST['easy_currency'] ) )
            : '';

        if(isset( $curr_req ) && !empty( $curr_req )){

            $default_currency = sanitize_text_field( wp_unslash( $_REQUEST['easy_currency'] ) );

            eccw_set_user_currency($default_currency);

            if ( $remove_from_url ) {
                if ( isset( $_SERVER['REQUEST_URI'] ) && ! headers_sent() ) {
                    $clean_url = remove_query_arg( 'easy_currency', sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) );
                    wp_safe_redirect( $clean_url );
                    exit;
                }
                return;
            }

            if (!isset($_COOKIE['eccw_has_redirected'])) {
                // Set a cookie that expires in 1 hour to prevent multiple redirects
                setcookie('eccw_has_redirected', '1', time() + 3600, '/');

                // Perform the redirect
                if(isset($_SERVER['REQUEST_URI'])){
                    wp_safe_redirect( sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) );
                    exit;
                }
            }

            // Optional: Clear the cookie after redirect happens again (if you want to allow redirect after session ends)
            if (isset($_COOKIE['eccw_has_redirected'])) {
                setcookie('eccw_has_redirected', '', time() - 3600, '/'); // Delete the cookie after one reload
            }

        }

    }

    public function eccw_get_currency_common_settings() {

        $admin_settings = new ECCW_admin_settings();
        $currency_settings = $this->plugin_settings;
        $eccw_currency_table = isset($currency_settings['eccw_currency_table']) ? $currency_settings['eccw_currency_table'] : []; 
        $user_currency = eccw_get_user_currency();
        $default_currency = !empty($user_currency)
    ? $user_currency
    : ( isset($currency_settings['default_currency']) ? $currency_settings['default_currency'] : 'USD' );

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
 
    public function eccw_render_currency_switcher($args = []) {
       
        $settings            = $this->eccw_get_currency_common_settings();
        $eccw_currency_table = $settings['eccw_currency_table'];
        $default_currency    = $settings['default_currency'];
        $currency_countries  = $settings['currency_countries'];

       
        $shortcode_id  = $args['shortcode_id'] ?? 'default';
        $style_options = $args['style_options'] ?? [];
        $wrapper_class = $args['wrapper_class'] ?? 'switcher-list-content';

        $unique_class   = 'eccw-switcher-design' . sanitize_html_class($shortcode_id);
        $template_style = $style_options['switcher_dropdown_option_edit']['template'] ?? 'eccw-template-1';

        $classes        = array_filter([$unique_class, $template_style]);
        $classes        = array_map(fn($c) => esc_attr(str_replace('_', '-', $c)), $classes);
        $wrapper_class .= ' ' . implode(' ', $classes);

        $currency_countries_json = is_array( $currency_countries ) ? $currency_countries : [];

        // Fall back to the global "Display Switcher" toggles when a per-shortcode
        // value isn't set, so the global Enable Flag / Symbol / Name / Code
        // switches actually drive the rendered output.
        $global_design = (array) ( get_option( 'eccw_currency_settings', [] )['design'] ?? [] );

        $flag_show       = $style_options['eccw_switcher_flag_show_hide']            ?? ( $global_design['eccw_switcher_flag_show_hide']            ?? 'yes' );
        $cur_name_show   = $style_options['eccw_switcher_currency_name_show_hide']   ?? ( $global_design['eccw_switcher_currency_name_show_hide']   ?? 'no' );
        $cur_symbol_show = $style_options['eccw_switcher_currency_symbol_show_hide'] ?? ( $global_design['eccw_switcher_currency_symbol_show_hide'] ?? 'yes' );
        $cur_code_show   = $style_options['eccw_switcher_currency_code_show_hide']   ?? ( $global_design['eccw_switcher_currency_code_show_hide']   ?? 'yes' );

       
        $default_country = $currency_countries_json[$default_currency]['countries'][0] ?? '';
        $default_symbol  = $currency_countries_json[$default_currency]['symbol'] ?? '';
        $default_name    = $currency_countries_json[$default_currency]['name'] ?? '';
        $default_flag    = ECCW_PL_URL . 'public/assets/images/flags/' . strtolower($default_country) . '.png';

        // If the selected currency row has a custom symbol, prefer it over the JSON default
        // so the switcher button matches the symbol shown next to converted prices.
        if ( ! empty( $eccw_currency_table ) && is_array( $eccw_currency_table ) ) {
            foreach ( $eccw_currency_table as $row ) {
                if ( isset( $row['code'] ) && $row['code'] === $default_currency && ! empty( $row['custom_symbol'] ) ) {
                    $default_symbol = $row['custom_symbol'];
                    break;
                }
            }
        }


        ob_start();
        ?>
        <div class="easy-currency-switcher <?php echo esc_attr($wrapper_class); ?>">  
            <form method="post" id="easy_currency_switcher_form" class="easy_currency_switcher_form">
                <?php wp_nonce_field('eccw_currency_update_nonce', 'eccw_nonce'); ?>
                <input type="hidden" name="easy_currency">

                <!-- Toggle Button -->
                <button type="button" class="easy-currency-switcher-toggle">
                    <div class="easy-currency-elements">
                        <?php if ($flag_show === 'yes'): ?>
                            <img src="<?php echo esc_url($default_flag); ?>" alt="flag" class="flag">
                        <?php endif; ?>

                        <?php if ($cur_code_show === 'yes'): ?>
                            <span class="easy-country-code"><?php echo esc_html($default_currency); ?></span>
                        <?php endif; ?>

                        <?php if ($cur_name_show === 'yes'): ?>
                            <span class="easy-country-name"><?php echo esc_html($default_name); ?></span>
                        <?php endif; ?>

                        <?php if ($cur_symbol_show === 'yes'): ?>
                            <span class="easy-country-symbol">(<?php echo esc_html($default_symbol); ?>)</span>
                        <?php endif; ?>
                    </div>
                    <span class="dropdown-icon"></span>
                </button>

                <!-- Dropdown List -->
                <ul class="easy-currency-switcher-select list <?php echo $flag_show === 'yes' ? 'has-flag' : ''; ?>">
                    <?php if (!empty($eccw_currency_table) && is_array($eccw_currency_table)): ?>
                        <?php foreach ($eccw_currency_table as $currency):
                            $code    = $currency['code'];
                            $country = $currency_countries_json[$code]['countries'][0] ?? '';
                            $symbol  = ! empty( $currency['custom_symbol'] )
                                ? $currency['custom_symbol']
                                : ( $currency_countries_json[$code]['symbol'] ?? '' );
                            $name    = $currency_countries_json[$code]['name'] ?? '';
                            $flag      = ECCW_PL_URL . 'public/assets/images/flags/' . strtolower($country) . '.png';
                            ?>
                            <li data-value="<?php echo esc_attr($code); ?>" 
                                class="option <?php echo $default_currency === $code ? 'selected' : ''; ?>">

                                <?php if ($flag_show === 'yes'): ?>
                                    <img src="<?php echo esc_url($flag); ?>" 
                                        alt="<?php echo esc_attr($code); ?> flag" 
                                        class="flag" data-value="<?php echo esc_attr($code); ?>">
                                <?php endif; ?>

                                <?php if ($cur_code_show === 'yes'): ?>
                                    <span class="eccw-dropdown-country-code"><?php echo esc_html($code); ?></span>
                                <?php endif; ?>

                                <?php if ($cur_name_show === 'yes'): ?>
                                    <span class="eccw-dropdown-country-name"><?php echo esc_html($name); ?></span>
                                <?php endif; ?>

                                <?php if ($cur_symbol_show === 'yes'): ?>
                                    <span class="eccw-dropdown-symbol-code">(<?php echo esc_html($symbol); ?>)</span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }


    public function eccw_get_currency_switcher($atts = []) {

        $atts = shortcode_atts([
            'wrapper_class' => 'switcher-list-content',
            'shortcode_id'  => isset($atts['id']) ? sanitize_text_field($atts['id']) : '', 
        ], $atts, 'eccw_currency_switcher');

        $wrapper_class = sanitize_text_field($atts['wrapper_class']);
        $shortcode_id  = $atts['shortcode_id'];

        $switcher_settings = get_option('eccw_switcher_styles', []);

        if (!empty($shortcode_id) && isset($switcher_settings[$shortcode_id]) && is_array($switcher_settings[$shortcode_id])) {
            $get_switcher_settings = $switcher_settings[$shortcode_id];
            $template_style = $get_switcher_settings['switcher_dropdown_option']['template'] ?? 'default_template';

        } else {
            $get_switcher_settings = [];
            $template_style = 'eccw_template_1';
        }

        return $this->eccw_render_currency_switcher([
            'wrapper_class'  => $wrapper_class,
            'shortcode_id'   => $shortcode_id,
            'template_style' => $template_style,
            'style_options'  => $get_switcher_settings, 
        ]);
    }

    /**
     * Render the currency dropdown-popup switcher (button + modal).
     */
    public function eccw_render_currency_dropdown_popup( $args = [] ) {

        $settings            = $this->eccw_get_currency_common_settings();
        $eccw_currency_table = $settings['eccw_currency_table'];
        $default_currency    = $settings['default_currency'];
        $currency_countries  = $settings['currency_countries'];

        $shortcode_id  = $args['shortcode_id'] ?? 'default';
        $style_options = $args['style_options'] ?? [];
        $wrapper_class = $args['wrapper_class'] ?? '';
        $popup_title   = $args['popup_title'] ?? __( 'Select Currency', 'easy-currency' );

        $unique_class = 'eccw-popup-' . sanitize_html_class( $shortcode_id );

        $currency_countries_json = is_array( $currency_countries ) ? $currency_countries : [];

        $global_design = (array) ( get_option( 'eccw_currency_settings', [] )['design'] ?? [] );

        $flag_show       = $style_options['eccw_switcher_flag_show_hide']            ?? ( $global_design['eccw_switcher_flag_show_hide']            ?? 'yes' );
        $cur_name_show   = $style_options['eccw_switcher_currency_name_show_hide']   ?? ( $global_design['eccw_switcher_currency_name_show_hide']   ?? 'yes' );
        $cur_symbol_show = $style_options['eccw_switcher_currency_symbol_show_hide'] ?? ( $global_design['eccw_switcher_currency_symbol_show_hide'] ?? 'yes' );
        $cur_code_show   = $style_options['eccw_switcher_currency_code_show_hide']   ?? ( $global_design['eccw_switcher_currency_code_show_hide']   ?? 'yes' );

        $default_country = $currency_countries_json[ $default_currency ]['countries'][0] ?? '';
        $default_symbol  = $currency_countries_json[ $default_currency ]['symbol']       ?? '';
        $default_name    = $currency_countries_json[ $default_currency ]['name']         ?? '';
        $default_flag    = ECCW_PL_URL . 'public/assets/images/flags/' . strtolower( $default_country ) . '.png';

        if ( ! empty( $eccw_currency_table ) && is_array( $eccw_currency_table ) ) {
            foreach ( $eccw_currency_table as $row ) {
                if ( isset( $row['code'] ) && $row['code'] === $default_currency && ! empty( $row['custom_symbol'] ) ) {
                    $default_symbol = $row['custom_symbol'];
                    break;
                }
            }
        }

        ob_start();
        ?>
        <div class="easy-currency-popup-switcher <?php echo esc_attr( trim( $wrapper_class . ' ' . $unique_class ) ); ?>">
            <button type="button" class="easy-currency-switcher-toggle" aria-haspopup="dialog" aria-expanded="false">
                <div class="easy-currency-elements">
                    <?php if ( 'yes' === $flag_show ) : ?>
                        <img src="<?php echo esc_url( $default_flag ); ?>" alt="flag" class="flag">
                    <?php endif; ?>

                    <?php if ( 'yes' === $cur_code_show ) : ?>
                        <span class="easy-country-code"><?php echo esc_html( $default_currency ); ?></span>
                    <?php endif; ?>

                    <?php if ( 'yes' === $cur_name_show ) : ?>
                        <span class="easy-country-name"><?php echo esc_html( $default_name ); ?></span>
                    <?php endif; ?>

                    <?php if ( 'yes' === $cur_symbol_show ) : ?>
                        <span class="easy-country-symbol">(<?php echo esc_html( $default_symbol ); ?>)</span>
                    <?php endif; ?>
                </div>
            </button>

            <div class="easy-currency-popup-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-label="<?php echo esc_attr( $popup_title ); ?>">
                <div class="easy-currency-popup-overlay" data-eccw-popup-close="1"></div>
                <div class="easy-currency-popup-dialog">
                    <div class="easy-currency-popup-header">
                        <h3 class="easy-currency-popup-title"><?php echo esc_html( $popup_title ); ?></h3>
                        <span class="easy-currency-popup-close" role="button" tabindex="0" aria-label="<?php esc_attr_e( 'Close', 'easy-currency' ); ?>" data-eccw-popup-close="1">&times;</span>
                    </div>
                    <div class="easy-currency-popup-search">
                        <input type="text" class="easy-currency-popup-search-input" placeholder="<?php esc_attr_e( 'Search currency...', 'easy-currency' ); ?>" autocomplete="off">
                    </div>

                    <form method="post" class="easy_currency_switcher_form easy-currency-popup-form">
                        <?php wp_nonce_field( 'eccw_currency_update_nonce', 'eccw_nonce' ); ?>
                        <input type="hidden" name="easy_currency" value="">

                        <ul class="easy-currency-popup-list <?php echo 'yes' === $flag_show ? 'has-flag' : ''; ?>">
                            <?php if ( ! empty( $eccw_currency_table ) && is_array( $eccw_currency_table ) ) : ?>
                                <?php foreach ( $eccw_currency_table as $currency ) :
                                    $code    = $currency['code'];
                                    $country = $currency_countries_json[ $code ]['countries'][0] ?? '';
                                    $symbol  = ! empty( $currency['custom_symbol'] )
                                        ? $currency['custom_symbol']
                                        : ( $currency_countries_json[ $code ]['symbol'] ?? '' );
                                    $name    = $currency_countries_json[ $code ]['name'] ?? '';
                                    $flag    = ECCW_PL_URL . 'public/assets/images/flags/' . strtolower( $country ) . '.png';
                                    $is_sel  = ( $default_currency === $code );
                                    ?>
                                    <li class="easy-currency-popup-item <?php echo $is_sel ? 'selected' : ''; ?>"
                                        data-value="<?php echo esc_attr( $code ); ?>"
                                        data-search="<?php echo esc_attr( strtolower( $code . ' ' . $name ) ); ?>"
                                        tabindex="0">

                                        <?php if ( 'yes' === $flag_show ) : ?>
                                            <img src="<?php echo esc_url( $flag ); ?>" alt="<?php echo esc_attr( $code ); ?> flag" class="flag">
                                        <?php endif; ?>

                                        <?php if ( 'yes' === $cur_code_show ) : ?>
                                            <span class="eccw-popup-code"><?php echo esc_html( $code ); ?></span>
                                        <?php endif; ?>

                                        <?php if ( 'yes' === $cur_name_show ) : ?>
                                            <span class="eccw-popup-name"><?php echo esc_html( $name ); ?></span>
                                        <?php endif; ?>

                                        <?php if ( 'yes' === $cur_symbol_show ) : ?>
                                            <span class="eccw-popup-symbol">(<?php echo esc_html( $symbol ); ?>)</span>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
                    </form>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode callback: [easy_currency_dropdown_popup]
     */
    public function eccw_get_currency_dropdown_popup( $atts = [] ) {

        // Load popup assets only when this shortcode is actually used.
        wp_enqueue_style( 'eccw-popup-style' );
        wp_enqueue_script( 'eccw-popup' );

        $atts = shortcode_atts(
            [
                'wrapper_class' => '',
                'shortcode_id'  => isset( $atts['id'] ) ? sanitize_text_field( $atts['id'] ) : '',
                'title'         => __( 'Select Currency', 'easy-currency' ),
            ],
            $atts,
            'easy_currency_dropdown_popup'
        );

        $shortcode_id      = $atts['shortcode_id'];
        $switcher_settings = get_option( 'eccw_switcher_styles', [] );
        $style_options     = ( ! empty( $shortcode_id ) && isset( $switcher_settings[ $shortcode_id ] ) && is_array( $switcher_settings[ $shortcode_id ] ) )
            ? $switcher_settings[ $shortcode_id ]
            : [];

        return $this->eccw_render_currency_dropdown_popup( [
            'wrapper_class' => sanitize_text_field( $atts['wrapper_class'] ),
            'shortcode_id'  => $shortcode_id,
            'style_options' => $style_options,
            'popup_title'   => sanitize_text_field( $atts['title'] ),
        ] );
    }

    public function eccw_single_shortcode_position() {

        if( $this->single_shortcode_onoff == '1' ) {
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo eccw_do_shortcode('easy_currency_switcher', [ 'id' => $this->shortcode_id_proudct_page ]);
        }
    }
}

new ECCW_CURRENCY_VIEW();


