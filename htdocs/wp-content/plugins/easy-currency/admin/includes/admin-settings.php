<?php
if (! defined('ABSPATH')) exit; // Exit if accessed directly.

class ECCW_admin_settings
{

    private static $instance = null;

    public static function get_instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        
        return self::$instance;
    }

    public function __construct()
    {
        add_filter('woocommerce_settings_tabs_array', array($this, 'eccw_settings_tab'), 50);
        add_action('woocommerce_settings_eccw_settings_tab', array($this, 'eccw_settings_tab_settings'));
        add_action('woocommerce_update_options_eccw_settings_tab', array($this, 'save_eccw_settings_tab_settings'));
        add_action('admin_menu', array($this, 'eccw_add_easy_currency_menu'));
					
    }

    public function eccw_settings_tab($tabs)
    {
        $tabs['eccw_settings_tab'] = __('Easy Currency', 'easy-currency'); // Add the custom tab
        return $tabs;
    }
    public function get_eccw_settings_options_tab_fields()
    {
        // Retrieve saved settings
        $saved_settings = get_option('eccw_currency_settings');
        $options = isset($saved_settings['options']) ? $saved_settings['options'] : [];

        $ECCW_CURRENCY_SERVER = new ECCW_CURRENCY_SERVER();
        $aggregators = $ECCW_CURRENCY_SERVER->eccw_get_currency_rate_live_aggregators();

        $code_currency_arr = [];
        if (!empty($saved_settings) && isset($saved_settings['eccw_currency_table']) && count($saved_settings['eccw_currency_table']) > 0) {
            $eccw_currency_table = $saved_settings['eccw_currency_table'];

            foreach ($eccw_currency_table as $currency_data) {
                if (!empty($currency_data['code'])) {
                    $code_currency_arr[$currency_data['code']] = $currency_data['code'];
                }
            }
        }

        $default_country = get_option('woocommerce_default_country', '');
        $country_code    = explode(':', $default_country)[0];

        $currency_countries2 = $ECCW_CURRENCY_SERVER->eccw_get_currency_countries();

        $currency_countries = json_decode(json_encode($currency_countries2), true);

        $matched_currency = '';

        foreach ( $currency_countries as $currency_code => $data ) {
            if ( in_array( $country_code, $data['countries'], true ) ) {
                $matched_currency = $currency_code;
                break;
            }
        }

        $eccw_global_options_settings = array(
            'section_title' => array(
                'name' => __('Change currency options from here.', 'easy-currency'),
                'type' => 'title',
                'desc' => '',
                'id' => 'eccw_settings_tab_section_title'
            ),
            'eccw_ip2location_api_key' => array(
                'name'        => __( 'ip2location.io API Key', 'easy-currency' ),
                'type'        => 'text',
                'desc'        => __( 'Used to detect the visitor\'s country for "Auto select currency by countries Geo rule". Get a free key at <a href="https://www.ip2location.io/" target="_blank" rel="noopener">ip2location.io</a>. Leave empty to fall back to WooCommerce GeoIP (Geolocate mode required).', 'easy-currency' ),
                'id'          => 'options[eccw_ip2location_api_key]',
                'default'     => isset( $options['eccw_ip2location_api_key'] ) ? $options['eccw_ip2location_api_key'] : '',
                'placeholder' => 'eg. 049000E30F441582E8341518173D17E1',
                'class'       => 'eccw-input eccw-ip2location-api-key-input',
            ),
            'easy_welcome_currency' => array(
                'name' => __('Welcome Currency', 'easy-currency'),
                'type' => 'select',
                'desc' => __('The first-time visitor will see the selected "Welcome Currency" regardless of your store’s default currency.', 'easy-currency'),
                'id' => 'options[eccw_welcome_currency]',
                'options' => $code_currency_arr,
                'default' => isset($options['eccw_welcome_currency']) ? $options['eccw_welcome_currency'] : $matched_currency,
                'class' => 'eccw-welcome-currency-input',
            ),
            'eccw_remove_currency_from_url' => array(
                'title' => __('Remove Currency Data from URLs', 'easy-currency'),
                'id'    => 'options[eccw_remove_currency_from_url]',
                'type'  => 'switcher',
                'default' => isset($options['eccw_remove_currency_from_url']) ? $options['eccw_remove_currency_from_url'] : 'yes',
                'class' => 'eccw-remove-currency-from-url',
                'desc' => __('Enable this to switch currency without appending ?easy_currency=XXX to the URL.', 'easy-currency'),
            ),
            'currency_aggregator' => array(
                'name' => __('Currency aggregator', 'easy-currency'),
                'type' => 'select',
                'desc' => __('Select your Currency Aggregator.', 'easy-currency'),
                'id' => 'options[currency_aggregator]',
                'options' => $aggregators,
                'default' => isset($options['currency_aggregator']) ? $options['currency_aggregator'] : 'yahoo',
                'class' => 'eccw-currency-aggregator-input', 
            ),
            'currency_aggregator_api_key' => array(
                'name' => __('Api Key', 'easy-currency'),
                'type' => 'text',
                'desc' => __('Enter aggregator api key.', 'easy-currency'),
                'id' => 'options[currency_aggregator_api_key]',
                'default' => isset($options['currency_aggregator_api_key']) ? $options['currency_aggregator_api_key'] : '',
                'class' => 'eccw-currency-aggregator-api-key-input',
            ),
            'currency_aggregator_wise_info' => array(
                'type' => 'html',
                'html' => '<tr valign="top" class="eccw-currency-aggregator-wise-info" style="display:none;">
                    <th scope="row" class="titledesc"></th>
                    <td class="forminp">
                        <p class="description" style="margin-top:0;">'
                        . sprintf(
                            /* translators: %s: Wise sandbox link */
                            esc_html__('Go to %s, create an account, create an API Token, and paste it above.', 'easy-currency'),
                            '<a href="https://sandbox.transferwise.tech" target="_blank" rel="noopener noreferrer">Wise Sandbox</a>'
                        )
                        . '</p>
                    </td>
                </tr>',
            ),
            'currency_aggregator_custom_hook_info' => array(
                'type' => 'html',
                'html' => '<tr valign="top" class="eccw-currency-aggregator-custom-hook-info" style="display:none;">
                    <th scope="row" class="titledesc">' . esc_html__('Custom Hook', 'easy-currency') . '</th>
                    <td class="forminp">
                        <p>' . sprintf(
                            /* translators: %s: filter hook name */
                            esc_html__('Use the %s filter hook to provide custom exchange rates. The hook receives 3 parameters: rate (default 0), from_currency, and to_currency. Return the exchange rate as a numeric value.', 'easy-currency'),
                            '<code>eccw_get_currency_exchange_rates</code>'
                        ) . '</p>
                        <p><strong>' . esc_html__('Example:', 'easy-currency') . '</strong></p>
                        <pre style="background:#f0f0f0;padding:10px;margin-top:5px;border-radius:4px;font-size:12px;">add_filter(\'eccw_get_currency_exchange_rates\', function($rate, $from, $to) {
                            // Return your custom exchange rate
                            if ($from === \'USD\' && $to === \'EUR\') {
                                return 0.92;
                            }
                            return $rate;
                        }, 10, 3);</pre>
                    </td>
                </tr>',
            ),
            'currency_storage' => array(
                'name' => __('Currency storage', 'easy-currency'),
                'type' => 'select',
                'options' => [
                    'session' => __('PHP Session', 'easy-currency'),
                    'transient' => __('Transient', 'easy-currency'),
                ],
                'desc' => __('In some servers there are troubles with sessions, and after currency selecting it resets to welcome currency or GeoIP currency. In such cases use Transient storage. If it is possible on your hosting use Memcached or Redis!', 'easy-currency'),
                'id' => 'options[eccw_currency_storage]',
                'default' => isset($options['eccw_currency_storage']) ? $options['eccw_currency_storage'] : 'session',
            ),
            'section_end' => array(
                'type' => 'sectionend',
                'id' => 'eccw_settings_tab_section_end'
            )
        );

        $eccw_global_options_settings = apply_filters('eccw_global_options_settings_array', $eccw_global_options_settings);

        $switcher_location_start = array(
            array(
                'type' => 'html',
                'html' => '<div class="eccw-location-display-layout">'
            )
        );

        $single_settings = array(
            'switcher_location_title' => array(
                'name' => __('Product Single Page ', 'easy-currency'),
                'type' => 'title',
                'desc' => 'Display the currency switcher on Single product page.',
                'id' => 'eccw_settings_switcher_location_title'
            ),
            'eccw_enable_disable_location' => array(
                'title' => __('Show / Hide', 'easy-currency'),
                'id'    => 'options[eccw_show_hide_single_product_location]',
                'type'  => 'switcher',
                'default' => isset($options['eccw_show_hide_single_product_location']) ? $options['eccw_show_hide_single_product_location'] : 'yes',
                'class' => 'eccw-switcher-ui-control-show-hide',
            ),
            'eccw_shortcode_show_on_product' => array(
                'name' => __('Select Shortcode', 'easy-currency'),
                'type' => 'eccw_searchable_select',
                'desc' => __('Choose the shortcode you want to show in single product pages.Choose the shortcode you want to display on single product pages. If no shortcode is selected, the default shortcode will be applied automatically and displayed on the product page. You can also use <code>[easy_currency_switcher]</code> shortcode manually to display the switcher anywhere.', 'easy-currency'),
                'id' => 'options[eccw_shortcode_show_on_product_pages]',
                'default' => isset($options['eccw_shortcode_show_on_product_pages']) ? $options['eccw_shortcode_show_on_product_pages'] : 'List - Shortcode',
                'class' => 'eccw-searchable-select-dropdown',
            ),
            'switcher_position_in_product_single' => array(
                'name' => __('Switcher Position in Product page', 'easy-currency'),
                'type' => 'select',
                'options' => [
                    'woocommerce_after_add_to_cart_form' => 'After - Add to cart', 
                    'woocommerce_before_add_to_cart_form' => 'Before - Add to cart',
                    'woocommerce_product_meta_end' => 'After - Product Meta',
                    'woocommerce_product_meta_start' => 'Before - Product Meta',
                    'before_short_description' => 'After - After Price',
                ],
                'desc' => __('Choose the position of the switcher shrotcode in the product detail pages.', 'easy-currency'),
                'id' => 'options[eccw_shortcode_pos_product_singlepage]',
                'default' => isset($options['eccw_shortcode_pos_product_singlepage']) ? $options['eccw_shortcode_pos_product_singlepage'] : 'woocommerce_before_add_to_cart_form',
                'class' => 'eccw-switcher-single-product-hook',
            ),
            'product_single_section_end' => array(
                'type' => 'sectionend',
                'id' => 'eccw_settings_tab_section_end'
            )
        );

        $switcher_location_end = array(
            array(
                'type' => 'html',
                'html' => '</div>'
            )
        );


        if ( class_exists( 'Polylang' ) ) {

            $switcher_polylang_sec_start = array(
                array(
                    'type' => 'html',
                    'html' => '<div class="eccw-polylang-switcher">'
                )
            );

            // PRO version label message instead of notice
            $switcher_polylang_notice = array(
                'switcher_polylang_title' => array(
                    'name' => __('Polylang ', 'easy-currency'),
                    'type' => 'title',
                    'desc' => '',
                    'id' => 'eccw_settings_switcher_polylang_title'
                ),
                'polylang_pro_label' => array(
                    'title' => __( 'Polylang Switcher', 'easy-currency' ),
                    'id'    => 'advanced_settings[eccw_polylang_switcher_enable]',
                    'type'  => 'switcher',
                    'default' => isset($advanced_settings['eccw_polylang_switcher_enable']) ? $advanced_settings['eccw_polylang_switcher_enable'] : 'no',
                    'class' => 'eccw-switcher-ui-control-show-hide',
                    'eccw_pro' => true,
                    'desc_tip' => true,
                    'description' => __('Enable this option Polylang Switcher Currency Convert', 'easy-currency'),
                ),
                'product_polylang_section_end' => array(
                    'type' => 'sectionend',
                    'id' => 'eccw_settings_polylang_section_end'
                )
            );
            $switcher_polylang_sec_end = array(
                array(
                    'type' => 'html',
                    'html' => '</div>'
                )
            );

        } else {
            $switcher_polylang_sec_start = $switcher_polylang_notice = $switcher_polylang_sec_end = array();
        }

        if ( is_plugin_active( 'sitepress-multilingual-cms/sitepress.php' ) ) {

            $switcher_wpml_sec_start = array(
                array(
                    'type' => 'html',
                    'html' => '<div class="eccw-wpml-switcher">'
                )
            );

            // PRO version label message instead of notice
            $switcher_wpml_notice = array(
                'switcher_wpml_title' => array(
                    'name' => __('Wpml Languages ', 'easy-currency'),
                    'type' => 'title',
                    'desc' => '',
                    'id' => 'eccw_settings_switcher_polylang_title'
                ),
                'wpml_pro_label' => array(
                    'title' => __( 'WPML Switcher', 'easy-currency' ),
                    'id'    => 'advanced_settings[eccw_wpml_switcher_enable]',
                    'type'  => 'switcher',
                    'default' => isset($advanced_settings['eccw_wpml_switcher_enable']) ? $advanced_settings['eccw_wpml_switcher_enable'] : 'no',
                    'class' => 'eccw-switcher-ui-control-show-hide',
                    'eccw_pro' => true,
                    'desc_tip' => true,
                    'description' => __('Enable this option WPML Switcher Currency Convert', 'easy-currency'),
                ),
                'product_wpml_section_end' => array(
                    'type' => 'sectionend',
                    'id' => 'eccw_settings_wpml_section_end'
                )
            );
            $switcher_wpml_sec_end = array(
                array(
                    'type' => 'html',
                    'html' => '</div>'
                )
            );

        } else {
            $switcher_wpml_sec_start = $switcher_wpml_notice = $switcher_wpml_sec_end = array();
        }

        $all_settings = array_merge(
            $eccw_global_options_settings,
            $switcher_location_start,
            $single_settings,
            $switcher_location_end,
            $switcher_polylang_sec_start,
            $switcher_polylang_notice,
            $switcher_polylang_sec_end,
            $switcher_wpml_sec_start,
            $switcher_wpml_notice,
            $switcher_wpml_sec_end
        );


        return $all_settings;
    }


    public function get_eccw_settings_modal_switcher_tab_fields($current_shortcodeId = null)
    {
        // Retrieve saved settings
        $saved_settings = get_option('eccw_switcher_styles');

        $design = isset($saved_settings[$current_shortcodeId]) ? $saved_settings[$current_shortcodeId] : [];


        global $wpdb;

        $template = isset( $design['switcher_dropdown_option_edit']['template'] ) ? $design['switcher_dropdown_option_edit']['template'] : 'eccw_template_1';

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->query(
            $wpdb->prepare("UPDATE {$wpdb->prefix}eccw_shortcodes SET template = %s WHERE id = %d", $template, $current_shortcodeId)
        );

        $cache_key = 'eccw_shortcode_' . $current_shortcodeId;

        $results = wp_cache_get($cache_key, 'eccw_shortcodes');

        if ($results === false) {
            global $wpdb;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $results = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM {$wpdb->prefix}eccw_shortcodes WHERE id = %d ORDER BY id DESC",
                    $current_shortcodeId
                ),
                ARRAY_A
            );

            // Set results in object cache for 5 minutes
            wp_cache_set($cache_key, $results, 'eccw_shortcodes', 5 * MINUTE_IN_SECONDS);
        }

        $template_style = isset( $results['0']['template'] ) ? $results['0']['template'] : 'eccw_template_1';


        $switcher_layout_style_start = array(
            array(
                'type' => 'html',
                'html' => '<div class="eccw-style-section eccw-layout-style-display">'
            )
        );

        $layout_style = array(
            'section_title_edit_layout_style' => array(
                'name' => '',
                'type' => 'title',
                'desc' => '',
                'id' => 'eccw_settings_tab_layout_section_title_update'
            ),
            'switcher_template_edit' => array(
                'name'     => __('Template', 'easy-currency'),
                'type'     => 'template_preview',
                'id'       => 'design[switcher_dropdown_option_edit][template]',
                'default'  => $template_style,
                'value'    => $template_style,
                'desc'     => __('Edit your currency switcher template', 'easy-currency'),
                'templates' => array(
                    'eccw_template_1' => ECCW_PL_URL . 'admin/assets/img/eccw-template-1.png',
                    'eccw_template_2' => ECCW_PL_URL . 'admin/assets/img/eccw-template-2.png',
                ),
                'class' => 'eccw-switcher-ui-control'
            ),
            'layout_section_edit_end' => array(
                'type' => 'sectionend',
                'id' => 'eccw_settings_tab_layout_section_edit_end'
            )
        );

        $switcher_layout_style_end = array(
            array(
                'type' => 'html',
                'html' => '</div>'
            )
        );

        $switcher_button_style_start = array(
            array(
                'type' => 'html',
                'html' => '<div class="eccw-style-section eccw-button-style-display">'
            )
        );

        $settings = array(
            'section_title' => array(
                'name' => __('Switcher Toggle Style', 'easy-currency'),
                'type' => 'title',
                'desc' => '',
                'id' => 'eccw_settings_tab_section_title'
            ),
             'switcher_button_option_alignment' => array(
                'name'   => 'Alignment',
                'id' => 'design[switcher_button][justify-content]',
                'type'    => 'tabswitch',
                'default' => isset($design['switcher_button']['justify-content']) ? $design['switcher_button']['justify-content'] : 'center',
                'options' => array(
                    'left'   => 'Left',
                    'center' => 'Center',
                    'right'  => 'Right'
                )
            ),
            'switcher_button_width' => array(
                'name' => __('Width', 'easy-currency'),
                'type' => 'number',
                'id' => 'design[switcher_button][width]',
                'default' => isset($design['switcher_button']['width']) ? str_replace('px', '', $design['switcher_button']['width']) : '218',
                'class' => 'eccw-currency-switcher-button-width eccw-rang-input', 
                'custom_attributes' => array(
                    'unit' => 'px',
                )
            ),
            'switcher_button_bg' => array(
                'name' => __('Background Color', 'easy-currency'),
                'type' => 'text',
                'id' => 'design[switcher_button][background]',
                'default' => isset($design['switcher_button']['background']) ? $design['switcher_button']['background'] : '',
                'class' => 'eccw-color-input ', 
            ),
            'switcher_style_option_color' => array(
                'name' => __('Color', 'easy-currency'),
                'type' => 'text',
                'id' => 'design[switcher_button][color]',
                'default' => isset($design['switcher_button']['color']) ? $design['switcher_button']['color'] : '',
                'class' => 'eccw-color-input ', 
            ),
            'switcher_button_border_control_style' => array(
                'name' => 'Border Control',
                'type'  => 'eccw_border_control',
                'id' => 'design[switcher_button][border_control]',
                'default' => isset($design['switcher_button']['border_control']) ? $design['switcher_button']['border_control'] : '',
                'desc'  => 'Set border width for each side, style and color.'
            ),
            'switcher_button_font_size' => array(
                'name' => __('Font Size', 'easy-currency'),
                'type' => 'text',
                'desc' => 'enter number with px. ex: 15px',
                'id' => 'design[switcher_button][font-size]',
                'default' => isset($design['switcher_button']['font-size']) ? $design['switcher_button']['font-size'] : '',
                'placeholder' => '15px',
                'class' => 'eccw-input'
            ),
            'section_end' => array(
                'type' => 'sectionend',
                'id' => 'eccw_settings_tab_section_end'
            )
        );


        $switcher_button_style_end = array(
            array(
                'type' => 'html',
                'html' => '</div>'
            )
        );
        $switcher_elements_style_start = array(
            array(
                'type' => 'html',
                'html' => '<div class="eccw-style-section eccw-elements-style-display">'
            )
        );

        $settings_dropdown = array(
            'eccw_dropdown_settings_tab_section_title' => array(
                'name' => __('Switcher Dropdown Wrapper Style', 'easy-currency'),
                'type' => 'title',
                'desc' => '',
                'id' => 'eccw_dropdown_settings_tab_section_title'
            ),
            'switcher_dropdown_width' => array(
                'name' => __('Width', 'easy-currency'),
                'type' => 'number',
                'id' => 'design[switcher_dropdown][width]',
                'default' => isset($design['switcher_dropdown']['width']) ? str_replace('px', '', $design['switcher_dropdown']['width']) : '218',
                'class' => 'eccw-currency-switcher-dropdown-width eccw-rang-input', 
                'custom_attributes' => array(
                    'unit' => 'px',
                )
            ),
            'switcher_dropdown_bg' => array(
                'name' => __('Background Color', 'easy-currency'),
                'type' => 'text',
                'id' => 'design[switcher_dropdown][background]',
                'default' => isset($design['switcher_dropdown']['background']) ? $design['switcher_dropdown']['background'] : 'transparent',
                'class' => 'eccw-color-input ', 
            ),
            'switcher_dropdown_border_color' => array(
                'name' => 'Border Control',
                'type'  => 'eccw_border_control',
                'id' => 'design[switcher_dropdown_border_control]',
                'default' => isset($design['switcher_dropdown_border_control']) ? $design['switcher_dropdown_border_control'] : '',
                'desc'  => 'Set border width for each side, style and color.'
            ),
            'eccw_dropdown_settings_tab_section_end' => array(
                'type' => 'sectionend',
                'id' => 'eccw_dropdown_settings_tab_section_end'
            )
        );
        $switcher_elements_style_end = array(
            array(
                'type' => 'html',
                'html' => '</div>'
            )
        );

        $switcher_dropdown_ele_style_start = array(
            array(
                'type' => 'html',
                'html' => '<div class="eccw-style-section eccw-dropdown-elements-style-display">'
            )
        );

        $settings_dropdown_option = array(
            'eccw_dropdown_option_settings_tab_section_title' => array(
                'name' => __('Switcher Dropdown Item Style', 'easy-currency'),
                'type' => 'title',
                'desc' => '',
                'id' => 'eccw_dropdown_option_settings_tab_section_title'
            ),
            'switcher_dropdown_option_alignment' => array(
                'name'   => 'Alignment',
                'id' => 'design[switcher_dropdown_option][justify-content]',
                'type'    => 'tabswitch',
                'default' => isset($design['switcher_dropdown_option']['justify-content']) ? $design['switcher_dropdown_option']['justify-content'] : 'center',
                'options' => array(
                    'left'   => 'Left',
                    'center' => 'Center',
                    'right'  => 'Right'
                )
            ),
            'switcher_dropdown_option_bg' => array(
                'name' => __('Background Color', 'easy-currency'),
                'type' => 'text',
                'id' => 'design[switcher_dropdown_option][background]',
                'default' => isset($design['switcher_dropdown_option']['background']) ? $design['switcher_dropdown_option']['background'] : '',
                'class' => 'eccw-color-input ', 
            ),
            'switcher_dropdown_option_hover_bg' => array(
                'name' => __('Hover Background Color', 'easy-currency'),
                'type' => 'text',
                'id' => 'design[switcher_dropdown_option_hover][background]',
                'default' => isset($design['switcher_dropdown_option_hover']['background']) ? $design['switcher_dropdown_option_hover']['background'] : '',
                'class' => 'eccw-color-input ', 
            ),
            'switcher_dropdown_option_color' => array(
                'name' => __('Color', 'easy-currency'),
                'type' => 'text',
                'id' => 'design[switcher_dropdown_option][color]',
                'default' => isset($design['switcher_dropdown_option']['color']) ? $design['switcher_dropdown_option']['color'] : '',
                'class' => 'eccw-color-input ', 
            ),
            'switcher_dropdown_option_hover_color' => array(
                'name' => __('Hover Color', 'easy-currency'),
                'type' => 'text',
                'id' => 'design[switcher_dropdown_option_hover][color]',
                'default' => isset($design['switcher_dropdown_option_hover']['color']) ? $design['switcher_dropdown_option_hover']['color'] : '',
                'class' => 'eccw-color-input ', 
            ),
            'switcher_dropdown_borderoption_style' => array(
                'name' => 'Border Control',
                'type'  => 'eccw_border_control',
                'id' => 'design[switcher_dropdown_border_style_option_control]',
                'default' => isset($design['switcher_dropdown_border_style_option_control']) ? $design['switcher_dropdown_border_style_option_control'] : '',
                'desc'  => 'Set border width for each side, style and color.'
            ),
            'switcher_dropdown_option_hover_border_color' => array(
                'name' => __('Hover Border Color', 'easy-currency'),
                'type' => 'text',
                'id' => 'design[switcher_dropdown_option_hover][border-color]',
                'default' => isset($design['switcher_dropdown_option_hover']['border-color']) ? $design['switcher_dropdown_option_hover']['border-color'] : '',
                'class' => 'eccw-color-input ', 
            ),
            'switcher_dropdown_option_font_size' => array(
                'name' => __('Font Size', 'easy-currency'),
                'type' => 'text',
                'desc' => 'enter number with px. ex: 15px',
                'id' => 'design[switcher_dropdown_option][font-size]',
                'default' => isset($design['switcher_dropdown_option']['font-size']) ? $design['switcher_dropdown_option']['font-size'] : '',
                'placeholder' => '15px',
                'class' => 'eccw-input'
            ),
            'eccw_dropdown_option_settings_tab_section_end' => array(
                'type' => 'sectionend',
                'id' => 'eccw_dropdown_option_settings_tab_section_end'
            )
        );

        $switcher_dropdown_ele_style_end = array(
            array(
                'type' => 'html',
                'html' => '</div>'
            )
        );

        $switcher_flag_style_wrapper_start = array(
            array(
                'type' => 'html',
                'html' => '<div class="eccw-style-section eccw-flag-style-display">'
            )
        );

        $flag_style = array(
            'eccw_flag_style_title' => array(
                'name' => __('Switcher Flag Style', 'easy-currency'),
                'type' => 'title',
                'desc' => '',
                'id' => 'eccw_switcher_flag_section_title'
            ),
            'switcher_dropdown_option_flag_size' => array(
                'name' => __('Flag Size (Width)', 'easy-currency'),
                'type' => 'text',
                'desc' => 'enter number with px. ex: 35px',
                'id' => 'design[switcher_option_flag][width]',
                'default' => isset($design['switcher_option_flag']['width']) ? $design['switcher_option_flag']['width'] : '30px',
                'placeholder' => '35px',
                'class' => 'eccw-input'
            ),
            'eccw_flag_tab_section_end' => array(
                'type' => 'sectionend',
                'id' => 'eccw_flag_tab_section_end'
            )
        );

        $switcher_flag_style_wrapper_end = array(
            array(
                'type' => 'html',
                'html' => '</div>'
            )
        );

        $all_settings = array_merge( $switcher_layout_style_start,$layout_style, $switcher_layout_style_end, $switcher_button_style_start, $settings, $switcher_button_style_end, $switcher_elements_style_start, $settings_dropdown, $switcher_elements_style_end, $switcher_dropdown_ele_style_start, $settings_dropdown_option, $switcher_dropdown_ele_style_end, $switcher_flag_style_wrapper_start, $flag_style, $switcher_flag_style_wrapper_end);


        return $all_settings;
    }

    public function eccw_create_switcher_shortcode_popup_field()
    {
        
        $switcher_layout_style_start = array(
            array(
                'type' => 'html',
                'html' => '<div class="eccw-style-section eccw-layout-style-display">'
            )
        );
        $layout_style = array(
            'section_title_layout_style' => array(
                'name' => '',
                'type' => 'title',
                'desc' => '',
                'id' => 'eccw_settings_tab_layout_section_title'
            ),
            'eccw_switcher_name' => array(
                'name' => __('Switcher Name', 'easy-currency'),
                'type' => 'text',
                'id' => 'eccw_switcher_name_field',
                'placeholder' => 'Switcher Name',
                'class' => 'eccw-input eccw-switcher-ui-control'
            ),
            'switcher_template' => array(
                'name'     => __('Template', 'easy-currency'),
                'type'     => 'template_preview',
                'id'       => 'design[switcher_dropdown_option][template]',
                'default'  => 'eccw_template_1',
                'value'    => 'eccw_template_1',
                'desc'     => __('Choose your currency switcher template', 'easy-currency'),
                'templates' => array(
                    'eccw_template_1' => ECCW_PL_URL . 'admin/assets/img/eccw-template-1.png',
                    'eccw_template_2' => ECCW_PL_URL . 'admin/assets/img/eccw-template-2.png',
                ),
                'class' => 'eccw-switcher-ui-control'
            ),
            'layout_section_end' => array(
                'type' => 'sectionend',
                'id' => 'eccw_settings_tab_layout_section_end'
            )
        );
        $switcher_layout_style_end = array(
            array(
                'type' => 'html',
                'html' => '</div>'
            )
        );

        $all_settings = array_merge($switcher_layout_style_start, $layout_style, $switcher_layout_style_end);


        return $all_settings;
    }

    public function get_eccw_settings_modal_switcher_display_option_fields($current_shortcodeId = null)
    {
        // Retrieve saved settings
        $saved_settings = get_option('eccw_switcher_styles');


        $design = isset($saved_settings[$current_shortcodeId]) ? $saved_settings[$current_shortcodeId] : [];

        $switcher_elements_display_wrapper_start = array(
            array(
                'type' => 'html',
                'html' => '<div class="eccw-section eccw-elements-display">'
            )
        );
        $switcher_elements_display = array(

            'eccw_elements_style_title' => array(
                'name' => __('Display Switcher', 'easy-currency'),
                'type' => 'title',
                'desc' => '',
                'id' => 'eccw_switcher_elements_settings'
            ),
            'flag_visibility' => array(
                'title' => __('Enable Flag', 'easy-currency'),
                'id'    => 'design[eccw_switcher_flag_show_hide]',
                'type'  => 'switcher',
                'default' => isset($design['eccw_switcher_flag_show_hide']) ? $design['eccw_switcher_flag_show_hide'] : 'yes',
                'class' => 'eccw-switcher-ui-control',
            ),
            'eccw_switcher_ele_currency_name' => array(
                'title' => __('Enable Currency Name', 'easy-currency'),
                'id'    => 'design[eccw_switcher_currency_name_show_hide]',
                'type'  => 'switcher',
                'default' => isset($design['eccw_switcher_currency_name_show_hide']) ? $design['eccw_switcher_currency_name_show_hide'] : '',
                'class' => 'eccw-switcher-ui-control',
            ),
            'eccw_switcher_ele_currency_symbol' => array(
                'title' => __('Enable Currency Symbol', 'easy-currency'),
                'id'    => 'design[eccw_switcher_currency_symbol_show_hide]',
                'type'  => 'switcher',
                'default' => isset($design['eccw_switcher_currency_symbol_show_hide']) ? $design['eccw_switcher_currency_symbol_show_hide'] : '',
                'class' => 'eccw-switcher-ui-control',
            ),
            'eccw_switcher_ele_currency_code' => array(
                'title' => __('Enable Currency Code', 'easy-currency'),
                'id'    => 'design[eccw_switcher_currency_code_show_hide]',
                'type'  => 'switcher',
                'default' => isset($design['eccw_switcher_currency_code_show_hide']) ? $design['eccw_switcher_currency_code_show_hide'] : 'yes',
                'class' => 'eccw-switcher-ui-control',
            ),
            'eccw_selements_tab_section_end' => array(
                'type' => 'sectionend',
                'id' => 'eccw_switcher_elements_tab_section_end'
            )
        );

        $switcher_elements_display_wrapper_end = array(
            array(
                'type' => 'html',
                'html' => '</div>'
            )
        );

        $all_settings = array_merge($switcher_elements_display_wrapper_start, $switcher_elements_display, $switcher_elements_display_wrapper_end);

        return $all_settings;
    }

    public function get_eccw_settings_modal_custom_css_func($current_shortcodeId = null) {
        
        $saved_settings = get_option('eccw_switcher_styles');
        $design = isset($saved_settings[$current_shortcodeId]) ? $saved_settings[$current_shortcodeId] : [];

       
        $settings = apply_filters("eccw_after_modal_tab_custom_css", []);

        if (empty($settings)) {
            $settings = array(
                array(
                    'type' => 'html',
                    'html' => '
                    <div class="eccw-pro-required-msg">
                        <div class="eccw-pro-icon">⚠️</div>
                        <div class="eccw-pro-content">
                            <h3>' . __('Pro Feature Required', 'easy-currency') . '</h3>
                            <p>' . __('This feature is available in the Pro version. Please upgrade to unlock custom CSS styling options for your switcher.', 'easy-currency') . '</p>
                            <a href="https://easy-currency.themewant.com/" target="_blank" class="eccw-pro-btn">' . __('Upgrade to Pro', 'easy-currency') . '</a>
                        </div>
                    </div>'
                )
            );
        }

        return $settings;
    }

    public function eccw_switcher_sticky_field()
    {

        $saved_settings = get_option('eccw_currency_settings');

        $design = isset($saved_settings['design']) ? $saved_settings['design'] : [];

        $preview_html = $this->eccw_render_side_switcher_preview( $saved_settings );

        $switcher_sticky_preview_wrap = array(
            array(
                'type' => 'html',
                'html' => $preview_html,
            ),
        );

        $switcher_sticky_layout_start = array(
            array(
                'type' => 'html',
                'html' => '<div class="eccw-sticky-layout">'
            )
        );
        $sticky_fields = array(
            'section_sticky_title_layout_style' => array(
                'name' => 'Display Side Switcher',
                'type' => 'title',
                'desc' => '',
                'id' => 'eccw_settings_sticky_layout_section_title'
            ),
            'eccw_enable_disable_side_currency' => array(
                'title' => __('Show / Hide', 'easy-currency'),
                'id'    => 'design[eccw_show_hide_side_currency]',
                'type'  => 'switcher',
                'default' => isset($design['eccw_show_hide_side_currency']) ? $design['eccw_show_hide_side_currency'] : 'yes',
                'class' => 'eccw-switcher-ui-control-show-hide',
            ),
            'switcher_sticky_template' => array(
                'name'     => __('Template', 'easy-currency'),
                'type'     => 'template_preview',
                'id'       => 'design[switcher_sticky][template]',
                'default'  => isset($design['switcher_sticky']['template']) ? $design['switcher_sticky']['template'] : 'eccw_sticky_template_1',
                'value'    => isset($design['switcher_sticky']['template']) ? $design['switcher_sticky']['template'] : 'eccw_sticky_template_1',
                'desc'     => __('Choose your currency switcher template', 'easy-currency'),
                'templates' => array(
                    'eccw_sticky_template_1' => ECCW_PL_URL . 'admin/assets/img/eccw-template-3.png',
                    'eccw_sticky_template_2' => ECCW_PL_URL . 'admin/assets/img/eccw-template-4.png',
                    'eccw_sticky_template_3' => ECCW_PL_URL . 'admin/assets/img/eccw-template-5.png',
                ),
                'class' => 'eccw-switcher-ui-control',
            ),
            'sticky_show_on_pages' => array(
                'name'    => __('Show On Pages', 'easy-currency'),
                'type'    => 'select2',
                'id'      => 'eccw_sticky_show_on_pages',
                'default'  => isset($design['eccw_sticky_show_on_pages']) ? $design['eccw_sticky_show_on_pages'] : '',
                'value'    => isset($design['eccw_sticky_show_on_pages']) ? $design['eccw_sticky_show_on_pages'] : '',
                'options' => eccw_get_pages_list_for_select(),
                'desc'    => __('Select the pages where the currency switcher will be shown. When the select field is blank then show the globally all pages', 'easy-currency'),
                'class'   => 'eccw-sticky-select2',
                'custom_attributes' => array(
                    'multiple' => 'multiple'
                ),
                'field_name' => 'design[eccw_sticky_show_on_pages][]'
            ),



            'eccw_sitcky_section_end' => array(
                'type' => 'sectionend',
                'id' => 'eccw_settings_sticky_layout_section_end'
            )
        );
        $switcher_sticky_layout_end = array(
            array(
                'type' => 'html',
                'html' => '</div>'
            )
        );

        $switcher_sticky_display_wrapper_start = array(
            array(
                'type' => 'html',
                'html' => '<div class="eccw-section eccw-sticky-elements-display">'
            )
        );
        $switcher_sticky_show_hide_display = array(

            'eccw_sticky_display_style_title' => array(
                'name' => __('Display Switcher', 'easy-currency'),
                'type' => 'title',
                'desc' => '',
                'id' => 'eccw_switcher_elements_settings'
            ),
            'eccw_sticky_flag_visibility' => array(
                'title' => __('Enable Flag', 'easy-currency'),
                'id'    => 'design[eccw_sticky_flag_show_hide]',
                'type'  => 'switcher',
                'default' => isset($design['eccw_sticky_flag_show_hide']) ? $design['eccw_sticky_flag_show_hide'] : 'yes',
                'class' => 'eccw-switcher-ui-control',
            ),
            'eccw_sticky_ele_currency_name' => array(
                'title' => __('Enable Currency Name', 'easy-currency'),
                'id'    => 'design[eccw_sticky_currency_name_show_hide]',
                'type'  => 'switcher',
                'default' => isset($design['eccw_sticky_currency_name_show_hide']) ? $design['eccw_sticky_currency_name_show_hide'] : 'no',
                'class' => 'eccw-switcher-ui-control',
            ),
            'eccw_sticky_ele_currency_symbol' => array(
                'title' => __('Enable Currency Symbol', 'easy-currency'),
                'id'    => 'design[eccw_sticky_ele_currency_symbol]',
                'type'  => 'switcher',
                'default' => isset($design['eccw_sticky_ele_currency_symbol']) ? $design['eccw_sticky_ele_currency_symbol'] : 'yes',
                'class' => 'eccw-switcher-ui-control',
            ),
            'eccw_sticky_ele_currency_code' => array(
                'title' => __('Enable Currency Code', 'easy-currency'),
                'id'    => 'design[eccw_sticky_currency_code_show_hide]',
                'type'  => 'switcher',
                'default' => isset($design['eccw_sticky_currency_code_show_hide']) ? $design['eccw_sticky_currency_code_show_hide'] : 'yes',
                'class' => 'eccw-switcher-ui-control',
            ),
            'eccw_sticky_show_hide_tab_section_end' => array(
                'type' => 'sectionend',
                'id' => 'eccw_sticky_show_hide_tab_section_end'
            )
        );

        $switcher_sticky_display_wrapper_end = array(
            array(
                'type' => 'html',
                'html' => '</div>'
            )
        );


        $switcher_position_wrapper_start = array(
            array(
                'type' => 'html',
                'html' => '<div class="eccw-section eccw-position-settings">'
            )
        );

        $switcher_position = array(
            'eccw_position_settings_title' => array(
                'title' => __('Custom Position Settings', 'easy-currency'),
                'type'  => 'title',
                'desc'  => __('Configure the custom position fields for the side currency', 'easy-currency'),
                'id'    => 'custom_position_options',
            ),
            'eccw_elemets_toggle_position' => array(
                'name'   => 'Switcher Position',
                'id'      =>  'design[eccw_position_alignment_toggle]',
                'type'    => 'tabswitch',
                'default' => isset($design['eccw_position_alignment_toggle']) ? $design['eccw_position_alignment_toggle'] : 'right',
                'options' => array(
                    'left'  => 'Left',
                    'right' => 'Right'
                ),
                'desc'    => 'Choose Left or Right alignment.',
                'class' => 'eccw-switcher-ui-control',
            ),

            'vertical' => array(
                'name'   => __('Vertical (%)', 'easy-currency'),
                'id'    => 'design[eccw_sticky_vertical]',
                'type'    => 'eccw_slider',
                'min'     => 0,
                'max'     => 100,
                'step'    => 1,
                'default' => isset($design['eccw_sticky_vertical']) ? $design['eccw_sticky_vertical'] : '',
                'desc'    => __('Set the vertical position in percentage.', 'easy-currency'),
                'class' => 'eccw-switcher-ui-control',
            ),

            'horizontal' => array(
                'name'   => __('Horizontal (PX)', 'easy-currency'),
                'id'    => 'design[eccw_sticky_horizontal]',
                'type'    => 'eccw_slider',
                'min'     => -500,
                'max'     => 500,
                'step'    => 1,
                'default' => isset($design['eccw_sticky_horizontal']) ? $design['eccw_sticky_horizontal'] : '',
                'desc'    => __('Set the horizontal position in pixels.', 'easy-currency'),
                'class' => 'eccw-switcher-ui-control',
            ),

            'horizontal_hover' => array(
                'name'   => __('Horizontal Hover (PX)', 'easy-currency'),
                'id'    => 'design[eccw_sticky_horizontal_hover]',
                'type'    => 'eccw_slider',
                'min'     => -500,
                'max'     => 500,
                'step'    => 1,
                'default' => isset($design['eccw_sticky_horizontal_hover']) ? $design['eccw_sticky_horizontal_hover'] : '',
                'desc'    => __('Set the horizontal position on hover in pixels.', 'easy-currency'),
                'class' => 'eccw-switcher-ui-control',
            ),

            'item_move_horizontal' => array(
                'name'   => __('Item Move Horizontal (PX)', 'easy-currency'),
                'id'    => 'design[eccw_sticky_item_move_horizontal]',
                'type'    => 'eccw_slider',
                'min'     => -1000,
                'max'     => 1000,
                'step'    => 1,
                'default' => isset($design['eccw_sticky_item_move_horizontal']) ? $design['eccw_sticky_item_move_horizontal'] : '',
                'desc'    => __('Set the horizontal movement of the item in pixels.', 'easy-currency'),
                'desc_tip' => '',
                'class' => 'eccw-switcher-ui-control',
            ),

            'eccw_switcher_position_tab_section_end' => array(
                'type' => 'sectionend',
                'id'   => 'eccw_switcher_position_sec_tab_section_end'
            ),

        );
        $switcher_position_wrapper_end = array(
            array(
                'type' => 'html',
                'html' => '</div>'
            )
        );

        $sticky_color_style_start = array(
            array(
                'type' => 'html',
                'html' => '<div class="eccw-style-section eccw-sticky-color-style-display">'
            )
        );

        $sticky_color_settings = array(
            'eccw_sitcky_color_section_title' => array(
                'name' => __('Sticky Global Settings', 'easy-currency'),
                'type' => 'title',
                'desc' => '',
                'id' => 'eccw_color_settings_tab_section_title'
            ),
            'eccw_sticky_color_bg' => array(
                'name' => __('Background Color', 'easy-currency'),
                'type' => 'text',
                'id' => 'design[sticky_option_color][background]',
                'default' => isset($design['sticky_option_color']['background']) ? $design['sticky_option_color']['background'] : '#EFEFEF',
                'class' => 'eccw-color-input ', 
            ),
            'eccw_sticky_color' => array(
                'name' => __('Color', 'easy-currency'),
                'type' => 'text',
                'id' => 'design[sticky_option_color][color]',
                'default' => isset($design['sticky_option_color']['color']) ? $design['sticky_option_color']['color'] : '#000',
                'class' => 'eccw-color-input ', 
            ),
            'eccw_sticky_color_hover_bg' => array(
                'name' => __('Hover Background Color', 'easy-currency'),
                'type' => 'text',
                'id' => 'design[sticky_option_hover][background]',
                'default' => isset($design['sticky_option_hover']['background']) ? $design['sticky_option_hover']['background'] : '#000',
                'class' => 'eccw-color-input ', 
            ),
            'eccw_sticky_hover_color' => array(
                'name' => __('Hover Color', 'easy-currency'),
                'type' => 'text',
                'id' => 'design[sticky_option_hover][color]',
                'default' => isset($design['sticky_option_hover']['color']) ? $design['sticky_option_hover']['color'] : '#fff',
                'class' => 'eccw-color-input ', 
            ),
            'eccw_sticky_color_active_bg' => array(
                'name' => __('Active Background Color', 'easy-currency'),
                'type' => 'text',
                'id' => 'design[sticky_option_active][background]',
                'default' => isset($design['sticky_option_active']['background']) ? $design['sticky_option_active']['background'] : '#000',
                'class' => 'eccw-color-input ', 
            ),
            'eccw_sticky_active_color' => array(
                'name' => __('Active Color', 'easy-currency'),
                'type' => 'text',
                'id' => 'design[sticky_option_active][color]',
                'default' => isset($design['sticky_option_active']['color']) ? $design['sticky_option_active']['color'] : '#fff',
                'class' => 'eccw-color-input ', 
            ),
            'switcher_sticky_option_flag_size' => array(
                'name' => __('Flag Size (Width)', 'easy-currency'),
                'type' => 'text',
                'desc' => 'enter number with px. ex: 15px',
                'id' => 'design[switcher_sticky_option_flag][width]',
                'default' => isset($design['switcher_sticky_option_flag']['width']) ? $design['switcher_sticky_option_flag']['width'] : '',
                'placeholder' => '15px',
                'class' => 'eccw-input'
            ),
            'eccw_color_sticky_section_end' => array(
                'type' => 'sectionend',
                'id' => 'eccw_sticky_color_tab_section_end'
            )
        );
        $sticky_color_style_end = array(
            array(
                'type' => 'html',
                'html' => '</div>'
            )
        );

        $sticky_ccode_color_style_start = array(
            array(
                'type' => 'html',
                'html' => '<div class="eccw-style-section eccw-sticky-ccode-color-style-display">'
            )
        );

        $sticky_ccode_color_settings = array(
            'eccw_sitcky_ccode_color_section_title' => array(
                'name' => __('Country Code Color', 'easy-currency'),
                'type' => 'title',
                'desc' => '',
                'id' => 'eccw_color_ccode_settings_title'
            ),
            'eccw_sticky_ccode_color_bg' => array(
                'name' => __('Background Color', 'easy-currency'),
                'type' => 'text',
                'id' => 'design[sticky_option_ccode_color][background]',
                'default' => isset($design['sticky_option_ccode_color']['background']) ? $design['sticky_option_ccode_color']['background'] : '',
                'class' => 'eccw-color-input ', 
            ),
            'eccw_sticky_ccode_color' => array(
                'name' => __('Color', 'easy-currency'),
                'type' => 'text',
                'id' => 'design[sticky_option_ccode_color][color]',
                'default' => isset($design['sticky_option_ccode_color']['color']) ? $design['sticky_option_ccode_color']['color'] : '#000',
                'class' => 'eccw-color-input ', 
            ),
            'eccw_sticky_color_ccode_hover_bg' => array(
                'name' => __('Hover Background Color', 'easy-currency'),
                'type' => 'text',
                'id' => 'design[sticky_option_ccode_hover][background]',
                'default' => isset($design['sticky_option_ccode_hover']['background']) ? $design['sticky_option_ccode_hover']['background'] : '#000',
                'class' => 'eccw-color-input ', 
            ),
            'eccw_sticky_ccode_hover_color' => array(
                'name' => __('Color', 'easy-currency'),
                'type' => 'text',
                'id' => 'design[sticky_option_ccode_hover][color]',
                'default' => isset($design['sticky_option_ccode_hover']['color']) ? $design['sticky_option_ccode_hover']['color'] : '#fff',
                'class' => 'eccw-color-input ', 
            ),
            'eccw_color_ccode_sticky_section_end' => array(
                'type' => 'sectionend',
                'id' => 'eccw_sticky_ccode_color_tab_section_end'
            )
        );

        $sticky_ccode_color_style_end = array(
            array(
                'type' => 'html',
                'html' => '</div>'
            )
        );

        $all_settings = array_merge( $switcher_sticky_layout_start, $sticky_fields, $switcher_sticky_layout_end, $switcher_sticky_display_wrapper_start, $switcher_sticky_preview_wrap, $switcher_sticky_show_hide_display, $switcher_sticky_display_wrapper_end, $switcher_position_wrapper_start, $switcher_position, $switcher_position_wrapper_end,  $sticky_color_style_start,  $sticky_color_settings, $sticky_color_style_end,$sticky_ccode_color_style_start, $sticky_ccode_color_settings, $sticky_ccode_color_style_end );


        return $all_settings;
    }

    /**
     * Build the HTML for the live Side Switcher preview shown on top of the
     * Display Side Switcher tab. Renders the same markup the frontend uses so
     * a single set of styles drives both surfaces, then JS hooks into the
     * settings inputs to update classes and inline CSS as the user types.
     */
    protected function eccw_render_side_switcher_preview( $saved_settings ) {

        $design = isset( $saved_settings['design'] ) ? $saved_settings['design'] : array();

        $template          = isset( $design['switcher_sticky']['template'] ) ? $design['switcher_sticky']['template'] : 'eccw_sticky_template_1';
        $template_class    = str_replace( '_', '-', $template );
        $position          = isset( $design['eccw_position_alignment_toggle'] ) ? $design['eccw_position_alignment_toggle'] : 'right';
        $vertical          = isset( $design['eccw_sticky_vertical'] ) && '' !== $design['eccw_sticky_vertical'] ? (int) $design['eccw_sticky_vertical'] : 50;
        $horizontal        = isset( $design['eccw_sticky_horizontal'] ) && '' !== $design['eccw_sticky_horizontal'] ? (int) $design['eccw_sticky_horizontal'] : 0;
        $flag_size         = isset( $design['switcher_sticky_option_flag']['width'] ) ? $design['switcher_sticky_option_flag']['width'] : '';
        $flag_show         = isset( $design['eccw_sticky_flag_show_hide'] ) ? $design['eccw_sticky_flag_show_hide'] : 'yes';
        $name_show         = isset( $design['eccw_sticky_currency_name_show_hide'] ) ? $design['eccw_sticky_currency_name_show_hide'] : 'no';
        $symbol_show       = isset( $design['eccw_sticky_ele_currency_symbol'] ) ? $design['eccw_sticky_ele_currency_symbol'] : 'yes';
        $code_show         = isset( $design['eccw_sticky_currency_code_show_hide'] ) ? $design['eccw_sticky_currency_code_show_hide'] : 'yes';
        $show_hide         = isset( $design['eccw_show_hide_side_currency'] ) ? $design['eccw_show_hide_side_currency'] : 'yes';

        $bg                = isset( $design['sticky_option_color']['background'] ) ? $design['sticky_option_color']['background'] : '#EFEFEF';
        $color             = isset( $design['sticky_option_color']['color'] ) ? $design['sticky_option_color']['color'] : '#000';
        $hover_bg          = isset( $design['sticky_option_hover']['background'] ) ? $design['sticky_option_hover']['background'] : '#000';
        $hover_color       = isset( $design['sticky_option_hover']['color'] ) ? $design['sticky_option_hover']['color'] : '#fff';
        $active_bg         = isset( $design['sticky_option_active']['background'] ) ? $design['sticky_option_active']['background'] : '#000';
        $active_color      = isset( $design['sticky_option_active']['color'] ) ? $design['sticky_option_active']['color'] : '#fff';

        $currency_table = isset( $saved_settings['eccw_currency_table'] ) && is_array( $saved_settings['eccw_currency_table'] )
            ? $saved_settings['eccw_currency_table']
            : array();

        $json_path  = ECCW_PL_PATH . 'admin/assets/json/currency-countries.json';
        $countries  = array();
        if ( file_exists( $json_path ) ) {
            $body = file_get_contents( $json_path );
            if ( $body ) {
                $decoded = json_decode( $body, true );
                if ( is_array( $decoded ) ) {
                    $countries = $decoded;
                }
            }
        }

        $sample_codes = array();
        foreach ( $currency_table as $row ) {
            if ( ! empty( $row['code'] ) ) {
                $sample_codes[] = $row['code'];
            }
            if ( count( $sample_codes ) >= 3 ) {
                break;
            }
        }
        if ( count( $sample_codes ) < 3 ) {
            foreach ( array( 'USD', 'EUR', 'GBP' ) as $fallback ) {
                if ( ! in_array( $fallback, $sample_codes, true ) ) {
                    $sample_codes[] = $fallback;
                }
                if ( count( $sample_codes ) >= 3 ) {
                    break;
                }
            }
        }

        $default_currency = isset( $saved_settings['default_currency'] ) ? $saved_settings['default_currency'] : ( isset( $sample_codes[0] ) ? $sample_codes[0] : 'USD' );

        // Initial state encoded as data-* on the wrapper. JS reads these on
        // first load (before any input change fires) and writes the dynamic
        // <style> block into <head>. We deliberately do NOT emit a <style>
        // tag inside this HTML because woocommerce_admin_fields() runs the
        // 'html' type through wp_kses_post(), which strips <style> entirely
        // and leaves the CSS visible as plain text in the page.
        ob_start();
        ?>
        <div class="eccw-side-switcher-preview-card"
             data-eccw-preview
             data-show-hide="<?php echo esc_attr( $show_hide ); ?>"
             data-bg="<?php echo esc_attr( $bg ); ?>"
             data-color="<?php echo esc_attr( $color ); ?>"
             data-hover-bg="<?php echo esc_attr( $hover_bg ); ?>"
             data-hover-color="<?php echo esc_attr( $hover_color ); ?>"
             data-active-bg="<?php echo esc_attr( $active_bg ); ?>"
             data-active-color="<?php echo esc_attr( $active_color ); ?>"
             data-flag-show="<?php echo esc_attr( $flag_show ); ?>"
             data-name-show="<?php echo esc_attr( $name_show ); ?>"
             data-symbol-show="<?php echo esc_attr( $symbol_show ); ?>"
             data-code-show="<?php echo esc_attr( $code_show ); ?>">
            <div class="eccw-preview-header">
                <span class="eccw-preview-title"><?php esc_html_e( 'Live Preview', 'easy-currency' ); ?></span>
            </div>
            <div class="eccw-preview-stage">
                <div id="eccw-side-switcher-preview"
                     class="easy-currency-switcher-auto-select <?php echo esc_attr( $template_class ); ?> eccw-position-<?php echo esc_attr( $position ); ?>"
                     data-show-hide="<?php echo esc_attr( $show_hide ); ?>"
                     style="<?php echo 'left' === $position ? 'left:' . (int) $horizontal . 'px;' : 'right:' . (int) $horizontal . 'px;'; ?> top:<?php echo (int) $vertical; ?>%;">
                    <ul class="easy-currency-switcher-select list">
                        <?php foreach ( $sample_codes as $code ) :
                            $country   = isset( $countries[ $code ]['countries'][0] ) ? strtolower( $countries[ $code ]['countries'][0] ) : '';
                            $name      = isset( $countries[ $code ]['name'] ) ? $countries[ $code ]['name'] : $code;
                            $symbol    = isset( $countries[ $code ]['symbol'] ) ? $countries[ $code ]['symbol'] : '';
                            $flag      = ECCW_PL_URL . 'public/assets/images/flags/' . $country . '.png';
                            $is_active = ( $code === $default_currency ) ? 'selected' : '';
                            ?>
                            <li class="option <?php echo esc_attr( $is_active ); ?>" data-value="<?php echo esc_attr( $code ); ?>">
                                <img class="flag" src="<?php echo esc_url( $flag ); ?>" alt="<?php echo esc_attr( $code ); ?> flag" <?php echo $flag_size ? 'style="width:' . esc_attr( $flag_size ) . ';"' : ''; ?> />
                                <span class="eccw-side-country-code"><?php echo esc_html( $code ); ?></span>
                                <span class="eccw-side-country-name"><?php echo esc_html( $name ); ?></span>
                                <span class="eccw-side-symbol-code">(<?php echo esc_html( $symbol ); ?>)</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    function eccw_pro_multi_get_country_by_currency() {

        $settings = get_option('eccw_currency_settings', []);

        $currency_countries_json = eccw_get_currency_countries_data();


        $all_countries = WC()->countries->get_countries(); 

        $eccw_currency_settings = get_option('eccw_currency_settings', []);
        $pro_class = 'easy-currency-pro-feature';
        $pro_enabled = false;
        if( class_exists( 'ECCW_CURRENCY_SWITCHER_PRO' ) ) {
            $pro_class = '';
            $pro_enabled = true;
        }
       
        if (!empty($eccw_currency_settings) && isset($eccw_currency_settings['eccw_currency_table']) && count($eccw_currency_settings['eccw_currency_table']) > 0) {
            $eccw_currency_table = $eccw_currency_settings['eccw_currency_table'];

            ?>
            <div class="eccw-geo-country-table-list <?php echo esc_attr( $pro_class ); ?>">
                
                <table class="widefat striped eccw-geo-country-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Currency', 'easy-currency'); ?></th>
                            <th><?php esc_html_e('Countries', 'easy-currency'); ?></th>
                            <th><?php esc_html_e('Actions', 'easy-currency'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php 
                    foreach ($eccw_currency_table as $index => $currency_data ): 

                        $currency_code   = isset($currency_data['code']) ? $currency_data['code'] : '';
                        $currency_symbol = isset($currency_data['symbol']) ? $currency_data['symbol'] : '';
                        $currencies      = get_woocommerce_currencies(); 
                        $currency_name   = isset($currencies[$currency_code]) ? $currencies[$currency_code] : $currency_code;

                        $geo_data = get_option('eccw_currency_table_geo', []); 
                        $geo_array = isset($geo_data[$index]) ? $geo_data[$index] : [];

                        $selected_countries = isset($geo_array['countries'][$currency_code]) ? $geo_array['countries'][$currency_code] : [];

                        $countrycode =  isset( $currency_countries_json[$currency_code]['countries'][0] ) ? $currency_countries_json[$currency_code]['countries'][0] : '';

                        $country_shortname = isset( $all_countries[$countrycode] ) ? $all_countries[$countrycode] : '';

                        ?>
                        <tr>
                            <td>
                                <?php echo esc_html($currency_code); ?> - 
                                <?php echo esc_html($currency_name); ?>
                            </td>
                            <td>
                                <select name="eccw_currency_table_geo[<?php echo esc_attr( $index ); ?>][countries][<?php echo esc_attr( $currency_code ); ?>][]"
                                        class="eccw-searchable-country-select <?php echo !$pro_enabled ? 'pro-disabled' : ''; ?>"
                                        multiple="multiple"
                                        data-placeholder="<?php esc_attr_e('Please Select countries...', 'easy-currency'); ?>"
                                        style="width:100%;" data-eccwgeo_deault_country_code="<?php echo esc_attr( $countrycode); ?>" data-eccwgeo_deault_country_name="<?php echo esc_attr( $country_shortname); ?>">
                                    <?php 

                                    $countries = WC()->countries->get_countries();

                                    foreach ( $all_countries as $currency_codeparent => $currency_data) {
                                        ?>
                                        <option value="<?php echo esc_attr($currency_codeparent); ?>" 
                                            <?php selected(in_array($currency_codeparent, (array)$selected_countries)); ?>>
                                            <?php echo esc_html($currency_data); ?>
                                        </option>
                                        <?php
                                    }
                                    ?>
                                </select>
                            </td>
                            <td>
                                <button type="button" class="button select-all-countries"><?php esc_html_e('Select all', 'easy-currency'); ?></button>
                                <button type="button" class="button button-danger remove-all-countries"><?php esc_html_e('Remove All', 'easy-currency'); ?></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    
                    </tbody>
                   
                </table>
                <div class="eccw-table-footer-actions-geo-country">
                    <button type="button" class="button button-primary apply-default-countries">
                        <?php esc_html_e('Apply Default Country', 'easy-currency'); ?>
                    </button>
                </div>
                <p class="eccw-currecny-wise-payment-desc">
                    Note: Based on Geo IP rules, the currency will automatically convert according to the visitor’s country.  Make sure WooCommerce and Auto select currency are enabled for this feature to work properly.a
                </p>


            </div>
            <?php
            
        }
    }

    function eccw_currency_select_in_different_payment() {

        $settings = get_option('eccw_currency_settings', []);

        $eccw_currency_settings = get_option('eccw_currency_settings', []);
        $pro_class = 'easy-currency-pro-feature';
        $pro_enabled = false;
        if( class_exists( 'ECCW_CURRENCY_SWITCHER_PRO' ) ) {
            $pro_class = '';
            $pro_enabled = true;
        }

        if (!empty($eccw_currency_settings) && isset($eccw_currency_settings['eccw_currency_table']) && count($eccw_currency_settings['eccw_currency_table']) > 0) {
            $eccw_currency_table = $eccw_currency_settings['eccw_currency_table'];

            // Get saved payment methods & status
            $payment_data = get_option('eccw_currency_payment_select', []);
            $payment_status_data = get_option('eccw_currency_payment_status', []);

            ?>
            <div class="eccw-currency-payment-table-list <?php echo esc_attr( $pro_class ); ?>">
                <table class="widefat striped eccw-currency-payment-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Currency', 'easy-currency'); ?></th>
                            <th><?php esc_html_e('Payment Methods', 'easy-currency'); ?></th>
                            <th><?php esc_html_e('Status', 'easy-currency'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php 
                    foreach ($eccw_currency_table as $index => $currency_data ): 

                        $currency_code = isset($currency_data['code']) ? $currency_data['code'] : '';
                        $currencies = get_woocommerce_currencies(); 
                        $currency_name = isset($currencies[$currency_code]) ? $currencies[$currency_code] : $currency_code;

                        $selected_methods = isset($payment_data[$index]['payment'][$currency_code]) ? (array)$payment_data[$index]['payment'][$currency_code] : [];

                        $checked_status = isset($payment_status_data[$index][$currency_code]) && $payment_status_data[$index][$currency_code] ? 1 : 0;

                        ?>
                        <tr>
                            <td>
                                <?php echo esc_html($currency_code); ?> - 
                                <?php echo esc_html($currency_name); ?>
                            </td>
                            <td>
                                <select name="eccw_currency_payment_select[<?php echo esc_attr( $index ); ?>][payment][<?php echo esc_attr( $currency_code ); ?>][]"
                                        class="eccw-payment-method-select <?php echo !$pro_enabled ? 'pro-disabled' : ''; ?>"
                                        multiple="multiple"
                                        data-placeholder="<?php esc_attr_e('Please select payment methods...', 'easy-currency'); ?>"
                                        style="width:100%;">
                                    <?php 
                                    $all_gateways = WC()->payment_gateways()->get_available_payment_gateways();
                                    foreach ($all_gateways as $gateway_id => $gateway_obj) {
                                        ?>
                                        <option value="<?php echo esc_attr($gateway_id); ?>" 
                                            <?php selected( in_array($gateway_id, $selected_methods) ); ?>>
                                            <?php echo esc_html($gateway_obj->get_title()); ?>
                                        </option>
                                        <?php
                                    }
                                    ?>
                                </select>
                            </td>
                            <td>
                                <label class="eccw-toggle-switch">
                                    <input type="checkbox" 
                                        name="eccw_currency_payment_status[<?php echo esc_attr( $index ); ?>][<?php echo esc_attr( $currency_code ); ?>]" 
                                        value="1" <?php checked($checked_status); ?> />
                                    <span class="eccw-payment-toggle"></span>
                                </label>
                            </td>

                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="eccw-currecny-wise-payment-desc">Note: All enabled payment methods will appear in the dropdown, but only those supported in the customer’s country will be shown on the frontend.</p>
            </div>
            <?php
        }
    }

    function eccw_payment_gateway_rule_currency() {

        $eccw_currency_settings = get_option('eccw_currency_settings', []);
        $pro_class = 'easy-currency-pro-feature';
        $pro_enabled = false;
        if( class_exists( 'ECCW_CURRENCY_SWITCHER_PRO' ) ) {
            $pro_class = '';
            $pro_enabled = true;
        }

        if (!empty($eccw_currency_settings) && isset($eccw_currency_settings['eccw_currency_table']) && count($eccw_currency_settings['eccw_currency_table']) > 0) {
            $eccw_currency_table = $eccw_currency_settings['eccw_currency_table'];

            $code_currency_arr = [];
            foreach ($eccw_currency_table as $currency_data) {
                if (!empty($currency_data['code'])) {
                    $code_currency_arr[] = $currency_data['code'];
                }
            }
       
            // Get saved payment methods & status
            $payment_data = get_option('eccw_payment_gateway_select', []);

            $saved_gateways_currency = get_option('eccw_gateway_currency_set', []);

            $payment_status_data = get_option('eccw_currency_payment_status', []);


            ?>
            <div class="eccw-payment-rule-bycurrency-table-list <?php echo esc_attr( $pro_class ); ?>">
                <table class="widefat striped eccw-currency--set-payment-rule-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Payment Methods', 'easy-currency'); ?></th>
                            <th><?php esc_html_e('Set Currency', 'easy-currency'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php 
                    
                        $all_gateways = WC()->payment_gateways()->get_available_payment_gateways();
                        foreach ($all_gateways as $gateway_id => $gateway_obj) {

                        ?>
                        <tr>
                            <td>
                                <?php echo esc_html($gateway_obj->get_title()); ?>
                            </td>
                           
                            <td>
                                <select name="eccw_gateway_currency_set[<?php echo esc_attr( $gateway_id ); ?>][]"
                                        class="eccw-payment-wise-currency-set-currency <?php echo !$pro_enabled ? 'pro-disabled' : ''; ?>"
                                        data-placeholder="<?php esc_attr_e('Please select currency...', 'easy-currency'); ?>">
                                        <?php 
                                         $saved_currencies = isset($saved_gateways_currency[$gateway_id]) 
                                            ? (array) $saved_gateways_currency[$gateway_id] 
                                            : [];
                                        ?>
                                       <option value="not_set" <?php echo empty($saved_currencies) ? 'selected' : ''; ?>>
                                            <?php echo esc_html__('Not Select', 'easy-currency'); ?>
                                        </option>
                                    <?php 
                                  
                                    foreach ( $code_currency_arr as $index => $currency_code ) {
                                       
                                        ?>
                                        <option value="<?php echo esc_attr($currency_code); ?>" 
                                            <?php selected( in_array($currency_code, $saved_currencies ) ); ?>>
                                            <?php echo esc_html( $currency_code ); ?>
                                        </option>
                                        <?php
                                    }
                                    ?>
                                </select>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
                <p>
                    <strong>Notice:</strong> When using the <em>WooCommerce Cart & Checkout Block</em>, 
                    the <span style="color: red;">payment method rules are not working</span>.
                </p>
            </div>
            <?php
        }
    }

    public function eccw_advanced_settings_field()
    {

        $saved_settings = get_option('eccw_currency_settings');

        $advanced_settings = isset($saved_settings['advanced_settings']) ? $saved_settings['advanced_settings'] : [];

        $update_settings_field_start = array(
            array(
                'type' => 'html',
                'html' => '<div class="eccw-autu-update-settings">'
            )
        );

        $update_settings_fields = array(
            'eccw_update_section_title' => array(
                'name' => '',
                'type' => 'title',
                'desc' => '',
                'id' => 'eccw_advancedupdate_settings_title'
            ),
            'eccw_enable_fixed_price_rule' => array(
                'title' => __('Enable fixed price rule', 'easy-currency'),
                'id'    => 'advanced_settings[eccw_enable_fixed_price_rule]',
                'type'  => 'switcher',
                'default' => isset($advanced_settings['eccw_enable_fixed_price_rule']) ? $advanced_settings['eccw_enable_fixed_price_rule'] : '',
                'class' => 'eccw-switcher-ui-control-show-hide',
                'eccw_pro' => '',
                'description' => __('Enable this option Fixed price rule', 'easy-currency'),
                'desc' => __('If enabled, the Fixed Price Rule will override automatic currency conversion for products where a fixed price is set.', 'easy-currency'),
            ),
            'eccw_enable_user_role_pricing' => array(
                'title' => __('Enable User Role Based Pricing', 'easy-currency'),
                'id'    => 'advanced_settings[eccw_enable_user_role_pricing]',
                'type'  => 'switcher',
                'default' => isset($advanced_settings['eccw_enable_user_role_pricing']) ? $advanced_settings['eccw_enable_user_role_pricing'] : '',
                'class' => 'eccw-switcher-ui-control-show-hide',
                'eccw_pro' => '',
                'description' => __('Enable user role based pricing', 'easy-currency'),
                'desc' => __('If enabled, you can set different Regular and Sale prices for each user role on individual products.', 'easy-currency'),
            ),
            'eccw_show_approximate_amount' => array(
                'title' => __('Show approximate amount', 'easy-currency'),
                'id'    => 'advanced_settings[eccw_show_approximate_amount]',
                'type'  => 'switcher',
                'default' => isset($advanced_settings['eccw_show_approximate_amount']) ? $advanced_settings['eccw_show_approximate_amount'] : '',
                'class' => 'eccw-switcher-ui-control-show-hide',
                'eccw_pro' => false,
                'description' => __( 'Show approximate amount on shop, product, cart and checkout', 'easy-currency' ),
                'desc'        => __( 'Shows the approximate price in the visitor\'s detected currency on shop, single product, cart &amp; checkout pages.', 'easy-currency' ),
            ),
            'eccw_enable_auto_update_exchange_rate' => array(
                'title' => __('Enable Auto Update Exchange Rate', 'easy-currency'),
                'id'    => 'advanced_settings[eccw_enable_auto_update]',
                'type'  => 'switcher',
                'default' => isset($advanced_settings['eccw_enable_auto_update']) ? $advanced_settings['eccw_enable_auto_update'] : '',
                'class' => 'eccw-switcher-ui-control-show-hide',
                'eccw_pro' => true,
                'desc_tip' => true,
                'description' => __('This sets the interval of update exchange rate automatically', 'easy-currency'),
            ),
            'eccw_auto_update_interval' => array(
                'name' => __('Auto Update Interval', 'easy-currency'),
                'type' => 'select',
                'options' => [
                    '5_min' => 'Every 5 Minutes', 
                    '30_min' => 'Every 30 Minutes', 
                    '1_hour' => 'Every 1 hour', 
                    '1_day' => 'Every 1 Day', 
                    '2_day' => 'Every 2 Day', 
                    '3_days' => 'Every 3 Days', 
                    '4_days' => 'Every 4 Days', 
                    '5_days' => 'Every 5 Days', 
                    '1_week' => 'Every 1 Week'
                ],
                'desc' => __('This sets the interval of update exchange rate automation', 'easy-currency'),
                'id' => 'advanced_settings[eccw_auto_update_exchange_rate]',
                'default' => isset($advanced_settings['eccw_auto_update_exchange_rate']) ? $advanced_settings['eccw_auto_update_exchange_rate'] : '',
            ),
           
            'eccw_send_email_on_update' => array(
                'title' => __('Send Email', 'easy-currency'),
                'id'    => 'advanced_settings[eccw_send_email_on_update]',
                'type'  => 'switcher',
                'default' => isset($advanced_settings['eccw_send_email_on_update']) ? $advanced_settings['eccw_send_email_on_update'] : '',
                'class' => 'eccw-switcher-ui-control-show-hide',
                'eccw_pro' => true,
                'desc_tip' => true,
                'description' => __('Send email to admin when exchange rate is updated.', 'easy-currency'),
            ),
            'eccw_update_settings_section_end' => array(
                'type' => 'sectionend',
                'id' => 'eccw_update_settings_advanced_section_end'
            )
        );

        $advanced_settings_field_end = array(
            array(
                'type' => 'html',
                'html' => '</div>'
            )
        );

        $advanced_settings_field_start = array(
            array(
                'type' => 'html',
                'html' => '<div class="eccw-advanced-settings">'
            )
        );

        $advanced_settings_fields = array(
            'eccw_advanced_section_title' => array(
                'name' => '',
                'type' => 'title',
                'desc' => '',
                'id' => 'eccw_advanced_settings_title'
            ),
            'eccw_indivisual_geo_ip_rule' => array(
                'title' => __('Geo Ip rule for each product', 'easy-currency'),
                'id'    => 'advanced_settings[eccw_geo_ip_rule_each_product]',
                'type'  => 'switcher',
                'default' => isset($advanced_settings['eccw_geo_ip_rule_each_product']) ? $advanced_settings['eccw_geo_ip_rule_each_product'] : 'no',
                'class' => 'eccw-switcher-ui-control-show-hide',
                'eccw_pro' => true,
                'desc_tip' => true,
                'description' => __('Enable this option geo ip rule for each product', 'easy-currency'),
            ),
           
            'eccw_autodetect_currency_geo' => array(
                'title' => __('Auto select currency by countries Geo rule', 'easy-currency'),
                'id'    => 'advanced_settings[eccw_auto_select_currency_by_country]',
                'type'  => 'switcher',
                'default' => isset($advanced_settings['eccw_auto_select_currency_by_country']) ? $advanced_settings['eccw_auto_select_currency_by_country'] : 'no',
                'class' => 'eccw-switcher-ui-control-show-hide',
                'eccw_pro' => true,
                'desc_tip' => true,
                'description' => __('Enable this to automatically select the currency based on customer’s country (GeoIP).', 'easy-currency'),
            ),
           
            'eccw_cache_compatibility' => array(
                'title'   => __('Compatible with cache plugins', 'easy-currency'),
                'id'      => 'advanced_settings[eccw_cache_compatibility]',
                'type'    => 'switcher',
                'default' => isset($advanced_settings['eccw_cache_compatibility']) ? $advanced_settings['eccw_cache_compatibility'] : 'no',
                'class'   => 'eccw-switcher-ui-control-show-hide eccw-cache-compatibility',
                'eccw_pro' => '',
                'desc_tip' => true,
                'description' => __('Cached pages are stored in your base currency and each visitor\'s browser converts prices to their own currency after load, so one cached copy stays correct for everyone. Cart and checkout bypass the cache and keep calculating on the server. "Show approximate amount" is not available in this mode.', 'easy-currency'),
                'desc'    => __('Keeps currency correct when full-page cache is on.', 'easy-currency')
                    . '<br><small>' . __('Works with: W3 Total Cache, WP Rocket, LiteSpeed Cache, WP Super Cache, WP Fastest Cache, Varnish, Nginx FastCGI cache, Cloudflare and other CDNs. Object cache (Redis / Memcached) needs no changes.', 'easy-currency') . '</small>',
            ),

            'eccw_advanced_settings_section_end' => array(
                'type' => 'sectionend',
                'id' => 'eccw_advanced_settings_section_ends'
            )
        );
       
        $advanced_settings_field_end = array(
            array(
                'type' => 'html',
                'html' => '</div>'
            )
        );

        $custom_advanced_settings_field_start = array(
            array(
                'type' => 'html',
                'html' => '<div class="eccw-custom-advanced-settings">'
            )
        );

        $custom_advanced_settings_fields = array(
            'eccw_custom_advanced_section_title' => array(
                'name' => __('Custom Currency Settings', 'easy-currency'),
                'type' => 'title',
                'desc' => '',
                'id' => 'eccw_advanced_settings_title_country'
            ),
            'eccw_advanced_curr_settings_section_end' => array(
                'type' => 'sectionend',
                'id' => 'eccw_advanced_settings_custom_section_end',
                'html' => $this->eccw_pro_multi_get_country_by_currency(),
            )
        );
       
        $advanced_custom_curr_settings_field_end = array(
            array(
                'type' => 'html',
                'html' => '</div>'
            )
        );

        $all_settings = array_merge(  $update_settings_field_start, $update_settings_fields, $advanced_settings_field_end, $advanced_settings_field_start, $advanced_settings_fields, $advanced_settings_field_end,  $custom_advanced_settings_field_start, $custom_advanced_settings_fields, $advanced_custom_curr_settings_field_end );


       return $all_settings;

    }

    public function eccw_checkout_settings_field() {

        $saved_settings = get_option('eccw_currency_settings');

        $checkout_settings = isset($saved_settings['checkout_settings']) ? $saved_settings['checkout_settings'] : [];

        $pro_active = class_exists('ECCW_CURRENCY_SWITCHER_PRO');

        $pro_missing_class = $pro_active ? '' : __('easy-currency-pro-feature', 'easy-currency');

        $checkout_currency_enable_field_start = array(
            array(
                'type' => 'html',
                'html' => '<div class="eccw-checkout-enable-settings">'
            )
        );
        $checkout_enable_settings_fields = array(
            'eccw_custom_advanced_en_section_title' => array(
                'name' => '',
                'type' => 'title',
                'desc' => '',
                'id' => 'eccw_advanced_en_settings_title_country'
            ),
            'allow_payment_with_selected_currency' => array(
                'name' => __('Payment with selected currency', 'easy-currency'),
                'type' => 'select',
                'options' => ['yes' => 'Yes', 'no' => 'No'],
                'desc' => __('Allow selected currency for payment. User can pay with selected currency if this yes (applies to checkout only).', 'easy-currency'),
                'id' => 'options[allow_payment_with_selected_currency]',
                'default' => isset($options['allow_payment_with_selected_currency']) ? $options['allow_payment_with_selected_currency'] : 'yes',
            ),
            'eccw_checkout_in_different_payment_method' => array(
                'title' => __('Enable Currency Checkout', 'easy-currency'),
                'id'    => 'checkout_settings[eccw_checkout_currency]',
                'type'  => 'switcher',
                'default' => isset($checkout_settings['eccw_checkout_currency']) ? $checkout_settings['eccw_checkout_currency'] : '',
                'class' => 'eccw-switcher-ui-control-show-hide',
                'eccw_pro' => true,
                'desc_tip' => true,
                'description' => __('Enable this option Select in different payment method in currency', 'easy-currency'),
            ),
            'eccw_curr_payment_en_section_end' => array(
                'type' => 'sectionend',
                'id' => 'eccw_currency_en_section_end',
            )
        );

        $checkout_currency_enable_field_end = array(
            array(
                'type' => 'html',
                'html' => '</div>'
            )
        );

        $checkout_currency_field_start = array(
            array(
                'type' => 'html',
                'html' => '<div class="eccw-checkout-settings">'
            )
        );

        $checkout_settings_fields = array(
            'eccw_custom_advanced_section_title' => array(
                'name' => '',
                'type' => 'title',
                'desc' => '',
                'id' => 'eccw_advanced_settings_title_country'
            ),
            'eccw_curr_payment_section_end' => array(
                'type' => 'sectionend',
                'id' => 'eccw_currency_payment_section_end',
                'html' => $this->eccw_currency_select_in_different_payment(),
            )
        );
       
        $checkout_currency_field_end = array(
            array(
                'type' => 'html',
                'html' => '</div>'
            )
        );

        $payment_rule_currency_field_start = array(
            array(
                'type' => 'html',
                'html' => '<div class="eccw-currency-by-payment-rule ' . $pro_missing_class . '">'
            )
        );

        $protext = $pro_active ? '' : __('PRO', 'easy-currency');

        $payment_gateway_rule_settings_fields = array(
            'eccw_custom_payment_gateway_section_title' => array(
                'name' => __('Currency change by payment gateway rule', 'easy-currency'),
                'type' => 'title',
                'desc' => '',
                'id' => 'eccw_advanced_payment_gateway_title_country'
            ),
           'eccw_currency_change_mode_payment_gateway' => array(
                'name'    => sprintf(
                    // translators: %s: Pro text (label for currency change mode).
                    __('Currency Change Mode (%s)', 'easy-currency'),
                    esc_html($protext)
                ),
                'type'    => 'select',
                'options' => [
                    'place_order'          => 'On Place Order',       
                    'instant'              => 'Instant Change',     
                ],
                'desc'    => __("Choose how currency updates at checkout. 'Instant Change' updates immediately when a payment method is selected, while 'On Place Order' updates only when the order is placed.", 'easy-currency'),
                'id'      => 'checkout_settings[eccw_currency_change_mode]',
                'default' => isset($checkout_settings['eccw_currency_change_mode']) ? $checkout_settings['eccw_currency_change_mode'] : 'place_order',
            ),


            'eccw_curr_payment_gateway_section_end' => array(
                'type' => 'sectionend',
                'id' => 'eccw_currency_payment_gateway_section_end',
                'html' => $this->eccw_payment_gateway_rule_currency(),
            )
        );
       
        $payment_rule_currency_field_end = array(
            array(
                'type' => 'html',
                'html' => '</div>'
            )
        );

        $shipping_billing_field_start = array(
            array(
                'type' => 'html',
                'html' => '<div class="eccw-currency-shipping-billing-rule ' . $pro_missing_class . '">'
            )
        );

        $shipping_billing_settings_fields = array(
            'eccw_shipping_billing_section_title' => array(
                'name'    => sprintf(
                    // translators: %s: Pro text (Shipping & Billing Currency Settings).
                    __('Shipping & Billing Currency Settings (%s)', 'easy-currency'),
                    esc_html($protext)
                ),
                'type' => 'title',
                'desc' => __('Select how the currency changes based on customer billing or shipping address.', 'easy-currency'),
                'id'   => 'eccw_shipping_billing_title'
            ),
            'eccw_shipping_billing_select_option' => array(
                'title'   => __('Currency on Billing', 'easy-currency'),
                'type'    => 'eccw_currency_on_billing',
                'id'      => 'checkout_settings[eccw_currency_on_billing]',
                'desc'    => '',
                'desc_tip' => 'Note: On the checkout page, the currency will automatically switch when the customer changes their billing country or selects a shipping country (if Ship to a different address is enabled). This will only work if the chosen country’s currency exists in your Currency Exchange Rate Table.', 
                'default' => isset($checkout_settings['eccw_currency_on_billing']) ? $checkout_settings['eccw_currency_on_billing'] : 'none',
            ),
            'eccw_shipping_billing_section_end' => array(
                'type' => 'sectionend',
                'id'   => 'eccw_currency_shipping_billing_section_end',
            )
        );

        $shipping_billing_field_end = array(
            array(
                'type' => 'html',
                'html' => '</div>'
            )
        );

        $all_settings = array_merge( $checkout_currency_enable_field_start, $checkout_enable_settings_fields,$checkout_currency_enable_field_end, $checkout_currency_field_start,  $checkout_settings_fields, $checkout_currency_field_end ,$payment_rule_currency_field_start, $payment_gateway_rule_settings_fields, $payment_rule_currency_field_end , $shipping_billing_field_start, $shipping_billing_settings_fields, $shipping_billing_field_end );
        
        return $all_settings;
    }

    public function eccw_settings_tab_settings()
    {

        $ECCW_CURRENCY_SERVER = new ECCW_CURRENCY_SERVER();
        $currency_countries = $ECCW_CURRENCY_SERVER->eccw_get_currency_countries();
        $eccw_currency_settings = get_option('eccw_currency_settings', []);

        $default_currency = isset($eccw_currency_settings['default_currency']) && !empty($eccw_currency_settings['default_currency']) ? $eccw_currency_settings['default_currency'] : 'USD';

        wp_nonce_field('eccw_update_settings', 'eccw_nonce');


    ?>
        <div class="eccw-settings-tabs-container">
            <div class="tabs eccw-settings-tabs">
                <div class="ajax-loader">
                    <img src="<?php echo esc_url(ECCW_PL_URL . 'admin/assets/img/ajax-loader.gif'); ?>" alt="Ajax Loader">
                </div>
                <ul id="tabs-nav">
                    <li><a href="#tab_currency"><span class="eccw-tab-icon"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg></span><span><?php esc_html_e( 'Currencies', 'easy-currency' ); ?></span></a></li>
                    <li><a href="#tab_currency_options"><span class="eccw-tab-icon"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/></svg></span><span><?php esc_html_e( 'Options', 'easy-currency' ); ?></span></a></li>
                    <li><a href="#tab_currency_switcher_shortcode"><span class="eccw-tab-icon"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg></span><span><?php esc_html_e( 'Shortcode', 'easy-currency' ); ?></span></a></li>
                    <li><a href="#tab_currency_switcher_sticky"><span class="eccw-tab-icon"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="15" y1="3" x2="15" y2="21"/></svg></span><span><?php esc_html_e( 'Side', 'easy-currency' ); ?></span></a></li>
                        <li><a href="#tab_currency_checkout_settings"><span class="eccw-tab-icon"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg></span><span><?php esc_html_e( 'Checkout', 'easy-currency' ); ?></span></a></li>
                    <li><a href="#tab_currency_advanced_settings"><span class="eccw-tab-icon"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg></span><span><?php esc_html_e( 'Advanced', 'easy-currency' ); ?></span></a></li>
                    <li><a href="#tab_currency_usage"><span class="eccw-tab-icon"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg></span><span><?php esc_html_e( 'Usage', 'easy-currency' ); ?></span></a></li>
                    <li class="eccw-tab-go-pro"><a href="#tab_currency_go_pro"><span class="eccw-tab-icon"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15 8.5 22 9.3 17 14.1 18.5 21 12 17.8 5.5 21 7 14.1 2 9.3 9 8.5 12 2"/></svg></span><span><?php esc_html_e( 'Go Pro', 'easy-currency' ); ?></span></a></li>
                </ul>
                <div class="tab-contents-wrapper">
                    <div id="tab_currency" class="tab-content">
                        <div class="alert alert-error">
                            <p class="eccw-err-msg"></p>
                        </div>
                        <div class="content-header">
                            <h2>Currencies</h2>
                            <div class="eccw-header-actions">
                                <span class="eccw-upgrade-notice">
                                    <?php echo esc_html__("You have used 3 free currency","easy-currency"); ?>
                                    <a href="https://codecanyon.net/item/easy-currency-switcher-woocommerce-multicurrency-plugin/59845282?s_rank=1" target="_blank" rel="noopener noreferrer" class="eccw-upgrade-link"><?php esc_html_e('Upgrade', 'easy-currency'); ?></a>
                                </span>
                                <button type="button" class="button button-primary update-currency-rates">
                                    <svg class="eccw-update-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                                    <span><?php esc_html_e('Update Rates', 'easy-currency'); ?></span>
                                </button>
                            </div>
                        </div>
                        <table id="eccw-repeatable-fields-table" class="widefat easy-currency-table">
                            <thead>
                                <tr>
                                    <th class="eccw-col-sort" aria-label="<?php esc_attr_e('Reorder', 'easy-currency'); ?>"></th>
                                    <th><?php esc_html_e('Default', 'easy-currency'); ?></th>
                                    <th><?php esc_html_e('Currency Code', 'easy-currency'); ?></th>
                                    <th><?php esc_html_e('Exchange Rate', 'easy-currency'); ?></th>
                                    <th><?php esc_html_e('Symbol', 'easy-currency'); ?></th>
                                    <th><?php esc_html_e('Position', 'easy-currency'); ?></th>
                                    <th><?php esc_html_e('Actions', 'easy-currency'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $default_country = get_option('woocommerce_default_country', '');
                                $country_code    = explode(':', $default_country)[0];
                                $currency_countries = json_decode(json_encode($currency_countries), true);
                                $matched_currency = '';
                                foreach ( $currency_countries as $currency_code => $data ) {
                                    if ( in_array( $country_code, $data['countries'], true ) ) {
                                        $matched_currency = $currency_code;
                                        break;
                                    }
                                }

                                $position_labels = [
                                    'left'        => __('Left', 'easy-currency'),
                                    'right'       => __('Right', 'easy-currency'),
                                    'left_space'  => __('Left (space)', 'easy-currency'),
                                    'right_space' => __('Right (space)', 'easy-currency'),
                                ];

                                $action_icons = array(
                                    'edit'   => '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>',
                                    'refresh'=> '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>',
                                    'delete' => '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>',
                                    'sort'   => '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>',
                                );

                                $eccw_svg_allowed = array(
                                    'svg'      => array(
                                        'xmlns'           => true,
                                        'width'           => true,
                                        'height'          => true,
                                        'viewbox'         => true,
                                        'fill'            => true,
                                        'stroke'          => true,
                                        'stroke-width'    => true,
                                        'stroke-linecap'  => true,
                                        'stroke-linejoin' => true,
                                    ),
                                    'path'     => array('d' => true),
                                    'polyline' => array('points' => true),
                                    'line'     => array('x1' => true, 'y1' => true, 'x2' => true, 'y2' => true),
                                );

                                if (!empty($eccw_currency_settings) && isset($eccw_currency_settings['eccw_currency_table']) && count($eccw_currency_settings['eccw_currency_table']) > 0) {
                                    $eccw_currency_table = $eccw_currency_settings['eccw_currency_table'];

                                    foreach ( $eccw_currency_table as $index => $currency_data ) {
                                        $currency_code      = isset($currency_data['code']) ? $currency_data['code'] : '';
                                        $rate               = isset($currency_data['rate']) ? $currency_data['rate'] : '';
                                        $symbol_position    = isset($currency_data['symbol_position']) ? $currency_data['symbol_position'] : 'left';
                                        $decimal            = isset($currency_data['decimal']) ? $currency_data['decimal'] : '2';
                                        $decimal_sep        = isset($currency_data['decimal_separator']) ? $currency_data['decimal_separator'] : '.';
                                        $thousand_sep       = isset($currency_data['thousand_separator']) ? $currency_data['thousand_separator'] : ',';
                                        $custom_symbol      = isset($currency_data['custom_symbol']) ? $currency_data['custom_symbol'] : '';
                                        $extra_fee          = isset($currency_data['extra_fee']) ? $currency_data['extra_fee'] : '';
                                        $extra_fee_type     = isset($currency_data['extra_fee_type']) ? $currency_data['extra_fee_type'] : 'fixed';
                                        $rounding           = isset($currency_data['rounding']) ? $currency_data['rounding'] : 'nearest';
                                        $tr_class           = ($currency_code === $default_currency) ? 'easy-base-currency' : '';
                                        $json_symbol        = isset($currency_countries[$currency_code]['symbol']) ? $currency_countries[$currency_code]['symbol'] : '';
                                        $display_symbol     = !empty($custom_symbol) ? $custom_symbol : $json_symbol;
                                        $position_label     = isset($position_labels[$symbol_position]) ? $position_labels[$symbol_position] : $symbol_position;

                                        echo '<tr class="' . esc_attr($tr_class) . '" data-index="' . esc_attr($index) . '">';
                                        echo '<td class="eccw-col-sort"><span class="eccw-sort-handle" title="' . esc_attr__('Drag to reorder', 'easy-currency') . '">' . wp_kses($action_icons['sort'], $eccw_svg_allowed) . '</span></td>';
                                        echo '<td><input type="radio" name="eccw_currency_table[default]" value="' . esc_attr($currency_code) . '"' . checked($currency_code, $default_currency, false) . ' /></td>';
                                        echo '<td>';
                                        echo '<select name="eccw_currency_table[' . esc_attr($index) . '][code]" class="easy-currency-dropdowneccw">';
                                        foreach ($currency_countries as $key => $value) {
                                            $flag_c   = isset($value['countries'][0]) ? strtolower($value['countries'][0]) : '';
                                            $cur_name = isset($value['name']) ? $value['name'] : $key;
                                            $cur_sym  = isset($value['symbol']) ? $value['symbol'] : '';
                                            echo '<option value="' . esc_attr($key) . '"'
                                                . selected($currency_code, $key, false)
                                                . ' data-flag="' . esc_attr($flag_c) . '"'
                                                . ' data-name="' . esc_attr($cur_name) . '"'
                                                . ' data-symbol="' . esc_attr($cur_sym) . '"'
                                                . '>' . esc_html($key . ' - ' . $cur_name) . '</option>';
                                        }
                                        echo '</select>';
                                        echo '<input type="hidden" class="easy-base-currency-hidden-field" name="eccw_currency_table[' . esc_attr($index) . '][base_currency]" value="' . esc_attr($default_currency) . '" />';
                                        echo '</td>';
                                        echo '<td><input type="text" name="eccw_currency_table[' . esc_attr($index) . '][rate]" value="' . esc_attr($rate) . '" class="currency-rate eccw-rate-input" /></td>';
                                        echo '<td><span class="eccw-row-symbol">' . esc_html($display_symbol) . '</span></td>';
                                        echo '<td><span class="eccw-row-position">' . esc_html($position_label) . '</span></td>';
                                        echo '<td>';
                                        echo '<div class="eccw-row-actions">';
                                        echo '<button type="button" class="eccw-action-btn eccw-edit-row" title="' . esc_attr__('Edit', 'easy-currency') . '">' . wp_kses($action_icons['edit'], $eccw_svg_allowed) . '</button>';
                                        echo '<button type="button" class="eccw-action-btn eccw-update-rate-row" title="' . esc_attr__('Update Exchange Rate', 'easy-currency') . '">' . wp_kses($action_icons['refresh'], $eccw_svg_allowed) . '</button>';
                                        echo '<button type="button" class="eccw-action-btn eccw-delete-row remove-row" title="' . esc_attr__('Delete', 'easy-currency') . '">' . wp_kses($action_icons['delete'], $eccw_svg_allowed) . '</button>';
                                        echo '</div>';
                                        echo '<input type="hidden" name="eccw_currency_table[' . esc_attr($index) . '][symbol_position]" value="' . esc_attr($symbol_position) . '" class="eccw-hidden-symbol-position" />';
                                        echo '<input type="hidden" name="eccw_currency_table[' . esc_attr($index) . '][decimal]" value="' . esc_attr($decimal) . '" class="eccw-hidden-decimal" />';
                                        echo '<input type="hidden" name="eccw_currency_table[' . esc_attr($index) . '][decimal_separator]" value="' . esc_attr($decimal_sep) . '" class="eccw-hidden-decimal-sep" />';
                                        echo '<input type="hidden" name="eccw_currency_table[' . esc_attr($index) . '][thousand_separator]" value="' . esc_attr($thousand_sep) . '" class="eccw-hidden-thousand-sep" />';
                                        echo '<input type="hidden" name="eccw_currency_table[' . esc_attr($index) . '][custom_symbol]" value="' . esc_attr($custom_symbol) . '" class="eccw-hidden-custom-symbol" />';
                                        echo '<input type="hidden" name="eccw_currency_table[' . esc_attr($index) . '][extra_fee]" value="' . esc_attr($extra_fee) . '" class="eccw-hidden-extra-fee" />';
                                        echo '<input type="hidden" name="eccw_currency_table[' . esc_attr($index) . '][extra_fee_type]" value="' . esc_attr($extra_fee_type) . '" class="eccw-hidden-extra-fee-type" />';
                                        echo '<input type="hidden" name="eccw_currency_table[' . esc_attr($index) . '][rounding]" value="' . esc_attr($rounding) . '" class="eccw-hidden-rounding" />';
                                        echo '</td>';
                                        echo '</tr>';
                                    }
                                } else {
                                    $json_symbol = isset($currency_countries[$matched_currency]['symbol']) ? $currency_countries[$matched_currency]['symbol'] : '';
                                    echo '<tr class="easy-base-currency" data-index="0">';
                                    echo '<td class="eccw-col-sort"><span class="eccw-sort-handle" title="' . esc_attr__('Drag to reorder', 'easy-currency') . '">' . wp_kses($action_icons['sort'], $eccw_svg_allowed) . '</span></td>';
                                    echo '<td><input type="radio" name="eccw_currency_table[default]" value="' . esc_attr($matched_currency) . '" checked /></td>';
                                    echo '<td>';
                                    echo '<select name="eccw_currency_table[0][code]" class="easy-currency-dropdowneccw">';
                                    foreach ( $currency_countries as $currency_code => $data ) {
                                        $flag_c   = isset($data['countries'][0]) ? strtolower($data['countries'][0]) : '';
                                        $cur_name = isset($data['name']) ? $data['name'] : $currency_code;
                                        $cur_sym  = isset($data['symbol']) ? $data['symbol'] : '';
                                        echo '<option value="' . esc_attr($currency_code) . '"'
                                            . selected($matched_currency, $currency_code, false)
                                            . ' data-flag="' . esc_attr($flag_c) . '"'
                                            . ' data-name="' . esc_attr($cur_name) . '"'
                                            . ' data-symbol="' . esc_attr($cur_sym) . '"'
                                            . '>' . esc_html($currency_code . ' - ' . $cur_name) . '</option>';
                                    }
                                    echo '</select>';
                                    echo '<input type="hidden" class="easy-base-currency-hidden-field" name="eccw_currency_table[0][base_currency]" value="' . esc_attr($default_currency) . '" />';
                                    echo '</td>';
                                    echo '<td><input type="text" name="eccw_currency_table[0][rate]" value="1" class="currency-rate eccw-rate-input" /></td>';
                                    echo '<td><span class="eccw-row-symbol">' . esc_html($json_symbol) . '</span></td>';
                                    echo '<td><span class="eccw-row-position">' . esc_html__('Left', 'easy-currency') . '</span></td>';
                                    echo '<td>';
                                    echo '<div class="eccw-row-actions">';
                                    echo '<button type="button" class="eccw-action-btn eccw-edit-row" title="' . esc_attr__('Edit', 'easy-currency') . '">' . wp_kses($action_icons['edit'], $eccw_svg_allowed) . '</button>';
                                    echo '<button type="button" class="eccw-action-btn eccw-update-rate-row" title="' . esc_attr__('Update Exchange Rate', 'easy-currency') . '">' . wp_kses($action_icons['refresh'], $eccw_svg_allowed) . '</button>';
                                    echo '<button type="button" class="eccw-action-btn eccw-delete-row remove-row" title="' . esc_attr__('Delete', 'easy-currency') . '">' . wp_kses($action_icons['delete'], $eccw_svg_allowed) . '</button>';
                                    echo '</div>';
                                    echo '<input type="hidden" name="eccw_currency_table[0][symbol_position]" value="left" class="eccw-hidden-symbol-position" />';
                                    echo '<input type="hidden" name="eccw_currency_table[0][decimal]" value="2" class="eccw-hidden-decimal" />';
                                    echo '<input type="hidden" name="eccw_currency_table[0][decimal_separator]" value="." class="eccw-hidden-decimal-sep" />';
                                    echo '<input type="hidden" name="eccw_currency_table[0][thousand_separator]" value="," class="eccw-hidden-thousand-sep" />';
                                    echo '<input type="hidden" name="eccw_currency_table[0][custom_symbol]" value="" class="eccw-hidden-custom-symbol" />';
                                    echo '<input type="hidden" name="eccw_currency_table[0][extra_fee]" value="" class="eccw-hidden-extra-fee" />';
                                    echo '<input type="hidden" name="eccw_currency_table[0][extra_fee_type]" value="fixed" class="eccw-hidden-extra-fee-type" />';
                                    echo '<input type="hidden" name="eccw_currency_table[0][rounding]" value="disable" class="eccw-hidden-rounding" />';
                                    echo '</td>';
                                    echo '</tr>';
                                }
                                ?>
                            </tbody>
                        </table>
                        <button type="button" class="button add-currency">
                            <svg class="eccw-add-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            <span><?php echo esc_html__('Add Currency', 'easy-currency') ?></span>
                        </button>

                        <!-- Currency Row Edit Panel -->
                        <div id="eccw-currency-edit-panel" class="eccw-currency-edit-panel">
                            <div class="eccw-edit-panel-inner">
                                <div class="eccw-edit-panel-header">
                                    <h3 id="eccw-panel-title"><?php echo esc_html__('Configure Currency', 'easy-currency'); ?></h3>
                                    <button type="button" class="eccw-edit-panel-close">&times;</button>
                                </div>
                                <div class="eccw-edit-panel-body">
                                    <div class="eccw-panel-field">
                                        <label><?php echo esc_html__('Currency Symbol', 'easy-currency'); ?></label>
                                        <input type="text" id="eccw-panel-custom-symbol" placeholder="<?php echo esc_attr__('e.g. $', 'easy-currency'); ?>" />
                                        <span class="eccw-panel-hint"><?php echo esc_html__('Leave empty to use default', 'easy-currency'); ?></span>
                                    </div>
                                    <div class="eccw-panel-field">
                                        <label><?php echo esc_html__('Symbol Position', 'easy-currency'); ?></label>
                                        <select id="eccw-panel-symbol-position">
                                            <option value="left"><?php echo esc_html__('Left', 'easy-currency'); ?></option>
                                            <option value="right"><?php echo esc_html__('Right', 'easy-currency'); ?></option>
                                            <option value="left_space"><?php echo esc_html__('Left with space', 'easy-currency'); ?></option>
                                            <option value="right_space"><?php echo esc_html__('Right with space', 'easy-currency'); ?></option>
                                        </select>
                                    </div>
                                    <div class="eccw-panel-field">
                                        <label><?php echo esc_html__('Number of Decimals', 'easy-currency'); ?></label>
                                        <select id="eccw-panel-decimal">
                                            <?php for ($i = 0; $i <= 8; $i++) echo '<option value="' . esc_attr($i) . '">' . esc_html($i) . '</option>'; ?>
                                        </select>
                                    </div>
                                    <div class="eccw-panel-field">
                                        <label><?php echo esc_html__('Decimal Separator', 'easy-currency'); ?></label>
                                        <input type="text" id="eccw-panel-decimal-sep" maxlength="2" />
                                    </div>
                                    <div class="eccw-panel-field">
                                        <label><?php echo esc_html__('Thousand Separator', 'easy-currency'); ?></label>
                                        <input type="text" id="eccw-panel-thousand-sep" maxlength="2" />
                                    </div>
                                    <div class="eccw-panel-field">
                                        <label><?php echo esc_html__('Extra Fee', 'easy-currency'); ?></label>
                                        <div class="eccw-panel-inline">
                                            <input type="number" id="eccw-panel-extra-fee" placeholder="0" step="0.01" min="0" />
                                            <select id="eccw-panel-extra-fee-type">
                                                <option value="fixed"><?php echo esc_html__('Fixed', 'easy-currency'); ?></option>
                                                <option value="percentage"><?php echo esc_html__('Percentage', 'easy-currency'); ?></option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="eccw-panel-field">
                                        <label><?php echo esc_html__('Rounding', 'easy-currency'); ?></label>
                                        <select id="eccw-panel-rounding">
                                            <option value="disable"><?php echo esc_html__('Disable', 'easy-currency'); ?></option>
                                            <option value="up"><?php echo esc_html__('Up', 'easy-currency'); ?></option>
                                            <option value="down"><?php echo esc_html__('Down', 'easy-currency'); ?></option>
                                            <option value="nearest"><?php echo esc_html__('Nearest', 'easy-currency'); ?></option>
                                        </select>
                                    </div>
                                </div>
                                <div class="eccw-edit-panel-footer">
                                    <button type="button" class="button eccw-panel-cancel"><?php echo esc_html__('Cancel', 'easy-currency'); ?></button>
                                    <button type="button" class="button button-primary eccw-panel-apply"><?php echo esc_html__('Apply', 'easy-currency'); ?></button>
                                </div>
                            </div>
                        </div>
                        <div id="eccw-edit-panel-overlay" class="eccw-edit-panel-overlay" style="display:none;"></div>

                    </div>

                    <div id="tab_currency_options" class="tab-content" style="display: none;">
                        <?php woocommerce_admin_fields($this->get_eccw_settings_options_tab_fields()); ?>
                    </div>
                   
                    <div id="tab_currency_usage" class="tab-content">
                        <div class="alert alert-error">
                            <p class="eccw-err-msg"></p>
                        </div>
                        <h2><?php echo esc_html__('How to use this converter?', 'easy-currency') ?></h2>
                        <p>
                            <label><?php echo esc_html__('Shortcode :', 'easy-currency'); ?></label>
                            <code>[easy_currency_switcher]</code>
                        </p>

                        <p>
                            <label><?php echo esc_html__('Popup Modal Shortcode :', 'easy-currency'); ?></label>
                            <code>[easy_currency_dropdown_popup]</code>
                        </p>

                        <p>
                            <label>
                                <?php echo esc_html__('Pro Shortcode :', 'easy-currency'); ?>
                                <span class="eccw-pro-badge-shortcode">PRO</span>
                            </label>
                            <code>[easy_currency_converter]</code>
                        </p>

                        <p>
                            <label>
                                <?php echo esc_html__('Pro Shortcode :', 'easy-currency'); ?>
                                <span class="eccw-pro-badge-shortcode">PRO</span>
                            </label>
                            <code>[easy_currency_rates_table]</code>
                        </p>

                        <p><label><?php echo esc_html__('Elementor widget :', 'easy-currency') ?> </label> Easy Currency Switcher</p>
                    </div>
                    <div id="tab_currency_switcher_shortcode" class="tab-content">
                        <div class="alert alert-error">
                            <p class="eccw-err-msg"></p>
                        </div>

                        <div class="eccw-designer-container">
                            <div class="eccw-default-shortcode-bar">
                                <div class="eccw-default-shortcode-info">
                                    <strong><?php echo esc_html__('Default Shortcode', 'easy-currency'); ?></strong>
                                    <span><?php echo esc_html__('Copy & paste anywhere to display the switcher. Generate a custom one below if you need different settings.', 'easy-currency'); ?></span>
                                </div>
                                <div class="eccw-shortcode-box">
                                    <input type="text" readonly class="eccw-shortcode-input" value="[easy_currency_switcher]" />
                                    <button type="button" class="eccw-copy-btn" title="<?php esc_attr_e('Copy shortcode', 'easy-currency'); ?>">📋</button>
                                </div>
                            </div>
                            <div class="eccw-designer-header">
                                <h2><?php echo esc_html__('Shortcode Generator', 'easy-currency') ?></h2>
                                <button class="eccw-shortcode-popup-form"><?php echo esc_html__('+ Create', 'easy-currency') ?></button>
                            </div>

                            <div class="eccw-shortcode-modal" id="eccw-shortcode-modal">
                                <span class="eccw-style-modal-switcher-close">&times;</span>
                                <h3><?php echo esc_html__('Create New Switcher', 'easy-currency'); ?></h3>
                                <div class="eccw-shortcode-form" id="eccw-shortcode-form">
                                    <?php woocommerce_admin_fields($this->eccw_create_switcher_shortcode_popup_field()); ?>
                                    <button type="submit" class="create-shortcode-submit-button button button-primary"><?php echo esc_html__('Save', 'easy-currency'); ?></button>
                                </div>
                            </div>
                            <div class="eccw-modal-overlay" id="eccw-modal-overlay"></div>
                            <div class="eccw-designer-list-header">
                                <span class="col-shortcode">Shortcode</span>
                                <span class="col-name">Name</span>
                                <span class="col-actions">Actions</span>
                            </div>

                            <div class="eccw-designer-list">
                                <?php
                                global $ECCW_Admin_Ajax;
                                $shortcodes = $ECCW_Admin_Ajax->eccw_get_all_shortcodes_cached();

                                foreach ($shortcodes as $shortcode) {

                                ?>
                                    <div class="eccw-designer-card">
                                        
                                        <div class="eccw-designer-info">
                                            <div class="eccw-shortcode-box">
                                                <input
                                                    type="text"
                                                    readonly
                                                    class="eccw-shortcode-input"
                                                    value="<?php echo esc_html($shortcode['shortcode']); ?>" />
                                                <button type="button" class="eccw-copy-btn" title="Copy shortcode">
                                                    📋
                                                </button>
                                            </div>
                                        </div>
                                        <div class="switcher-name" title="<?php echo esc_attr($shortcode['switcher_name']); ?>">
                                            <?php echo esc_html(wp_trim_words($shortcode['switcher_name'], 4, '...')); ?>
                                        </div>

                                        <div class="eccw-designer-actions">
                                            <button class="eccw-btn-edit" data-id="<?php echo esc_attr($shortcode['id']); ?>"><?php echo esc_html__('Edit', 'easy-currency') ?></button>
                                            <button class="eccw-btn-delete" data-id="<?php echo  esc_attr($shortcode['id']); ?>"><?php echo esc_html__('Delete', 'easy-currency') ?></button>
                                        </div>
                                    </div>
                                <?php }
                                ?>
                            </div>
                        </div>

                        <div id="eccw-style-modal-switcher" class="eccw-style-modal-switcher" style="display: none;">

                            <div class="eccw-style-modal-switcher-content">
                                <span class="eccw-style-modal-switcher-close">&times;</span>
                                <input type="hidden" id="eccw-style-modal-switcher-id" name="ëccw_shortcode_id" value="" />
                                <input type="hidden" id="eccw-style-modal-switcher-type" class="eccw-style-modal-switcher-type" name="ëccw_switcher_type" value="" />

                                <div class="eccw-tabs-wrapper">
                                    <button class="eccw-tab-btn active" data-tab="eccw_general_tab">General</button>
                                    <button class="eccw-tab-btn" data-tab="eccw_display_option_tab">Display Option</button>
                                </div>

                                <div class="eccw-style-modal-switcher-form" data-eccwtab="">
                                </div>

                                <div class="eccw-button-wrapper">
                                    <button type="submit" class="eccw-style-modal-switcher-save-closebtn" disabled><?php echo esc_html__('Save & Exit', 'easy-currency') ?></button>
                                    <button type="submit" class="eccw-style-modal-switcher-save-btn" disabled><?php echo esc_html__('Apply Now', 'easy-currency') ?></button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="tab_currency_switcher_sticky" class="tab-content">
                        <?php woocommerce_admin_fields($this->eccw_switcher_sticky_field()); ?>

                    </div>
                     <div id="tab_currency_checkout_settings" class="tab-content">
                        <?php woocommerce_admin_fields($this->eccw_checkout_settings_field()); ?>
                    </div>
                    <div id="tab_currency_advanced_settings" class="tab-content">
                        <?php woocommerce_admin_fields($this->eccw_advanced_settings_field()); ?>
                    </div>

                    <div id="tab_currency_go_pro" class="tab-content" style="display:none;">
                        <?php
                        $eccw_pro_upgrade_url = 'https://codecanyon.net/item/easy-currency-switcher-woocommerce-multicurrency-plugin/59845282?s_rank=1';
                        $eccw_feature_matrix = [
                            [ __( 'Currency switcher', 'easy-currency' ),                                 true,  true ],
                            [ __( 'Country flags in switcher', 'easy-currency' ),                         true,  true ],
                            [ __( 'Pre-built switcher demos', 'easy-currency' ),                          true,  true ],
                            [ __( 'Sticky side switcher', 'easy-currency' ),                              true,  true ],
                            [ __( 'Elementor widget support', 'easy-currency' ),                          true,  true ],
                            [ __( 'Currency rate aggregator', 'easy-currency' ),                          true,  true ],
                            [ __( 'Fixed product price by currency', 'easy-currency' ),                   true,  true ],
                            [ __( 'Show approximate price', 'easy-currency' ),                            true,  true ],
                            [ __( 'Approximate product, cart &amp; checkout amounts', 'easy-currency' ),  true,  true ],
                            [ __( 'Extra fee (fixed / percentage)', 'easy-currency' ),                    true,  true ],
                            [ __( 'GeoIP-based welcome currency', 'easy-currency' ),                      true,  true ],
                            [ __( 'Currency session store', 'easy-currency' ),                            true,  true ],
                            [ __( 'Cryptocurrency compatibility', 'easy-currency' ),                       true,  true ],
                            [ __( 'Unlimited number of currencies', 'easy-currency' ),                    false, true ],
                            [ __( 'WooCommerce analytics compatibility', 'easy-currency' ),               false, true ],
                            [ __( 'Auto-select currency by country', 'easy-currency' ),                   false, true ],
                            [ __( 'GeoIP rule for each product', 'easy-currency' ),                       false, true ],
                            [ __( 'User role based currency', 'easy-currency' ),                          false, true ],
                            [ __( 'Currency change by billing / shipping address', 'easy-currency' ),     false, true ],
                            [ __( 'Currency-based payment gateways', 'easy-currency' ),                   false, true ],
                            [ __( 'Currency Checkout', 'easy-currency' ),                                 false, true ],
                            [ __( 'Currency rates table shortcode', 'easy-currency' ),                    false, true ],
                            [ __( 'Currency converter shortcode', 'easy-currency' ),                      false, true ],
                            [ __( 'WPML compatible', 'easy-currency' ),                                   false, true ],
                            [ __( 'Polylang compatible', 'easy-currency' ),                               false, true ],
                            [ __( 'Exchange rate email notifications', 'easy-currency' ),                 false, true ],
                            [ __( 'Priority &amp; fast plugin updates', 'easy-currency' ),                false, true ],
                            [ __( '24/7 live chat VIP support', 'easy-currency' ),                        false, true ],
                        ];
                        ?>
                        <div class="eccw-gopro-wrap">
                            <div class="eccw-gopro-header">
                                <div class="eccw-gopro-header-text">
                                    <span class="eccw-gopro-badge"><?php esc_html_e( 'PRO', 'easy-currency' ); ?></span>
                                    <h2><?php esc_html_e( 'Unlock the full power of Easy Currency', 'easy-currency' ); ?></h2>
                                    <p><?php esc_html_e( 'Upgrade to the Premium version for unlimited currencies, live rates, geo-based pricing, sticky switchers and much more.', 'easy-currency' ); ?></p>
                                </div>
                                <a class="eccw-gopro-cta" href="<?php echo esc_url( $eccw_pro_upgrade_url ); ?>" target="_blank" rel="noopener noreferrer">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15 8.5 22 9.3 17 14.1 18.5 21 12 17.8 5.5 21 7 14.1 2 9.3 9 8.5 12 2"/></svg>
                                    <span><?php esc_html_e( 'Get Premium', 'easy-currency' ); ?></span>
                                </a>
                            </div>

                            <table class="eccw-gopro-table">
                                <thead>
                                    <tr>
                                        <th><?php esc_html_e( 'Feature', 'easy-currency' ); ?></th>
                                        <th class="eccw-gopro-col-free"><?php esc_html_e( 'Free', 'easy-currency' ); ?></th>
                                        <th class="eccw-gopro-col-pro"><?php esc_html_e( 'Pro', 'easy-currency' ); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ( $eccw_feature_matrix as $row ) :
                                        [ $label, $has_free, $has_pro ] = $row;
                                        ?>
                                        <tr>
                                            <td class="eccw-gopro-feature"><?php echo wp_kses_post( $label ); ?></td>
                                            <td class="eccw-gopro-cell eccw-gopro-col-free">
                                                <?php if ( $has_free ) : ?>
                                                    <span class="eccw-gopro-check" aria-label="<?php esc_attr_e( 'Included', 'easy-currency' ); ?>">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                                    </span>
                                                <?php else : ?>
                                                    <span class="eccw-gopro-cross" aria-label="<?php esc_attr_e( 'Not included', 'easy-currency' ); ?>">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="eccw-gopro-cell eccw-gopro-col-pro">
                                                <?php if ( $has_pro ) : ?>
                                                    <span class="eccw-gopro-check" aria-label="<?php esc_attr_e( 'Included', 'easy-currency' ); ?>">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                                    </span>
                                                <?php else : ?>
                                                    <span class="eccw-gopro-cross" aria-label="<?php esc_attr_e( 'Not included', 'easy-currency' ); ?>">—</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>

                            <div class="eccw-gopro-footer">
                                <a class="eccw-gopro-footer-cta" href="<?php echo esc_url( $eccw_pro_upgrade_url ); ?>" target="_blank" rel="noopener noreferrer">
                                    <?php esc_html_e( 'Upgrade to Pro now', 'easy-currency' ); ?>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="eccw-pro-upgrade-notice">
            <span class="eccw-pro-upgrade-icon" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15 8.5 22 9.3 17 14.1 18.5 21 12 17.8 5.5 21 7 14.1 2 9.3 9 8.5 12 2"/></svg>
            </span>
            <p>
                <?php esc_html_e( 'The free version allows 3 currencies only. Upgrade to the premium version to use more currencies & Powerful Features.', 'easy-currency' ); ?>
                <a class="eccw-pro-upgrade-link" href="https://codecanyon.net/item/easy-currency-switcher-woocommerce-multicurrency-plugin/59845282?s_rank=1" target="_blank" rel="noopener noreferrer">
                    <?php esc_html_e( 'Get Premium', 'easy-currency' ); ?>
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                </a>
            </p>
        </div>

<?php
    }


    public function save_eccw_settings_tab_settings()
    {
        // Save repeatable fields data
        if (isset($_POST['eccw_currency_table'])) {

            check_admin_referer('eccw_update_settings', 'eccw_nonce');

            $data = map_deep(wp_unslash($_POST['eccw_currency_table']), 'sanitize_text_field') ?? [];

            $default_currency = isset($data['default']) && !empty($data['default']) ? $data['default'] : 'usd';
            $currency_settings = array(
                'default_currency' => $default_currency,
            );

            if (isset($_POST['options'])) {
                $options = map_deep(wp_unslash($_POST['options']), 'sanitize_text_field') ?? [];
                $currency_settings['options'] = $options;
            }

            if (isset($_POST['design'])) {
                $design = map_deep(wp_unslash($_POST['design']), 'sanitize_text_field') ?? [];
                $currency_settings['design'] = $design;
            }

            if (isset($_POST['advanced_settings'])) {
                $design = map_deep(wp_unslash($_POST['advanced_settings']), 'sanitize_text_field') ?? [];
                $currency_settings['advanced_settings'] = $design;
            }

            if (isset($_POST['checkout_settings'])) {
                $design = map_deep(wp_unslash($_POST['checkout_settings']), 'sanitize_text_field') ?? [];
                $currency_settings['checkout_settings'] = $design;
            }


            $filtered_data = array_filter($data, function ($row) {
                return !empty($row['code']) || !empty($row['rate']) || !empty($row['symbol_position']) || !empty($row['decimal']) || !empty($row['separator']) || !empty($row['description']);
            });


            if (isset($_POST['eccw_currency_table_geo'])) {
                $geo_data = map_deep(wp_unslash($_POST['eccw_currency_table_geo']), 'sanitize_text_field') ?? [];

                update_option('eccw_currency_table_geo', $geo_data);
            }

            if (isset($_POST['eccw_currency_payment_select'])) {
                $currency_country_data = map_deep(wp_unslash($_POST['eccw_currency_payment_select']), 'sanitize_text_field') ?? [];

                update_option('eccw_currency_payment_select', $currency_country_data );
            }

            if (isset($_POST['eccw_gateway_currency_set'])) {
                $payment_method_curcy_data = map_deep(wp_unslash($_POST['eccw_gateway_currency_set']), 'sanitize_text_field') ?? [];

                update_option('eccw_gateway_currency_set', $payment_method_curcy_data );
            }
              
            $payment_status_data = isset($_POST['eccw_currency_payment_status']) 
                ? map_deep(wp_unslash($_POST['eccw_currency_payment_status']), 'sanitize_text_field') 
                : [];
            
            $eccw_currency_settings = get_option('eccw_currency_settings', []);
            $eccw_currency_table = $eccw_currency_settings['eccw_currency_table'] ?? [];

            $checkout_settings = map_deep(wp_unslash($_POST['checkout_settings'] ?? []), 'sanitize_text_field');
            $val = $checkout_settings['eccw_currency_on_billing'] ?? 'none';
            $val = in_array($val, ['none','billing','shipping'], true) ? $val : 'none';
            $currency_settings['checkout_settings']['eccw_currency_on_billing'] = $val;
            update_option('eccw_currency_on_billing', $val);



           
            foreach( $eccw_currency_table as $index => $currency_row ) {
                $currency_code = $currency_row['code'] ?? '';
                if (!isset($payment_status_data[$index][$currency_code])) {
                    $payment_status_data[$index][$currency_code] = 0;
                } else {
                    $payment_status_data[$index][$currency_code] = ($payment_status_data[$index][$currency_code] == '1') ? 1 : 0;
                }
            }

            update_option('eccw_currency_payment_status', $payment_status_data);

            $filtered_data = array_values($filtered_data);
            $currency_settings['eccw_currency_table'] = $filtered_data;

            update_option('eccw_currency_settings', $currency_settings);
        }
    }

    public function eccw_add_easy_currency_menu()
    {
        add_menu_page(
            'Easy Currency',
            'Easy Currency',
            'manage_woocommerce',
            'eccw-easy-currency',
            array($this, 'eccw_redirect_to_settings_tab'),
            'dashicons-money-alt',
            56
        );
    }

    public function eccw_redirect_to_settings_tab()
    {
        wp_safe_redirect(admin_url('admin.php?page=wc-settings&tab=eccw_settings_tab'));
        exit;
    }
}

ECCW_admin_settings::get_instance();
