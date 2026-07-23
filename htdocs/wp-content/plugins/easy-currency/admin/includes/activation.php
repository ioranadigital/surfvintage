<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Build the base currency code for a fresh install: resolve from the
 * WooCommerce default country, then the configured WC currency, then USD.
 */
function eccw_resolve_default_base_currency() {

    $json_path = ECCW_PL_PATH . 'admin/assets/json/currency-countries.json';
    $currency_countries = [];

    if ( file_exists( $json_path ) ) {
        $json_body = file_get_contents( $json_path );
        if ( $json_body ) {
            $decoded = json_decode( $json_body, true );
            if ( is_array( $decoded ) ) {
                $currency_countries = $decoded;
            }
        }
    }

    $default_country = get_option( 'woocommerce_default_country', '' );
    $country_code    = $default_country ? explode( ':', $default_country )[0] : '';

    if ( $country_code && ! empty( $currency_countries ) ) {
        foreach ( $currency_countries as $currency_code => $data ) {
            if ( ! empty( $data['countries'] ) && in_array( $country_code, $data['countries'], true ) ) {
                return $currency_code;
            }
        }
    }

    if ( function_exists( 'get_woocommerce_currency' ) ) {
        $wc_currency = get_woocommerce_currency();
        if ( ! empty( $wc_currency ) ) {
            return $wc_currency;
        }
    }

    return 'USD';
}

function eccw_get_default_plugin_settings() {

    $base_currency = eccw_resolve_default_base_currency();

    return array(
        'default_currency' => $base_currency,
        'options' => array(
            'eccw_welcome_currency' => $base_currency,
            'currency_aggregator'   => 'yahoo',
        ),
        'design' => array(
            'eccw_show_hide_side_currency' => 'yes',
            'switcher_button' => array(
                'width' => 52,
            ),
            'switcher_dropdown' => array(
                'width' => 180,
            ),
        ),
        'eccw_currency_table' => array(
            array(
                'code'               => $base_currency,
                'rate'               => '1',
                'symbol_position'    => 'left',
                'decimal'            => '2',
                'decimal_separator'  => '.',
                'thousand_separator' => ',',
                'custom_symbol'      => '',
                'extra_fee'          => '',
                'extra_fee_type'     => 'fixed',
                'rounding'           => 'disable',
                'base_currency'      => $base_currency,
            ),
        ),
    );
}

function eccw_save_plugin_default_settings() {

    $option_name      = 'eccw_currency_settings';
    $default_settings = eccw_get_default_plugin_settings();
    $saved_options    = get_option( $option_name );

    if ( ! $saved_options || ! is_array( $saved_options ) ) {
        update_option( $option_name, $default_settings );
    } else {
        $changed = false;

        if ( empty( $saved_options['default_currency'] ) ) {
            $saved_options['default_currency'] = $default_settings['default_currency'];
            $changed = true;
        }

        if ( empty( $saved_options['eccw_currency_table'] ) ) {
            $saved_options['eccw_currency_table'] = $default_settings['eccw_currency_table'];
            $changed = true;
        }

        if ( ! isset( $saved_options['options'] ) || ! is_array( $saved_options['options'] ) ) {
            $saved_options['options'] = array();
        }
        if ( empty( $saved_options['options']['eccw_welcome_currency'] ) ) {
            $saved_options['options']['eccw_welcome_currency'] = $default_settings['options']['eccw_welcome_currency'];
            $changed = true;
        }
        if ( empty( $saved_options['options']['currency_aggregator'] ) ) {
            $saved_options['options']['currency_aggregator'] = $default_settings['options']['currency_aggregator'];
            $changed = true;
        }

        if ( ! isset( $saved_options['design'] ) || ! is_array( $saved_options['design'] ) ) {
            $saved_options['design'] = array();
        }
        if ( ! isset( $saved_options['design']['eccw_show_hide_side_currency'] ) ) {
            $saved_options['design']['eccw_show_hide_side_currency'] = $default_settings['design']['eccw_show_hide_side_currency'];
            $changed = true;
        }
        if ( ! isset( $saved_options['design']['switcher_button']['width'] ) ) {
            $saved_options['design']['switcher_button']['width'] = $default_settings['design']['switcher_button']['width'];
            $changed = true;
        }
        if ( ! isset( $saved_options['design']['switcher_dropdown']['width'] ) ) {
            $saved_options['design']['switcher_dropdown']['width'] = $default_settings['design']['switcher_dropdown']['width'];
            $changed = true;
        }

        if ( $changed ) {
            update_option( $option_name, $saved_options );
        }
    }

    include_once ECCW_PL_PATH . '/admin/includes/eccw-create-table.php';

    // Unhide the "Easy Currency Shortcode" metabox on the nav-menus screen for
    // the activating user so it shows up immediately after install.
    $user_id = get_current_user_id();
    if ( $user_id ) {
        $hidden = get_user_meta( $user_id, 'metaboxhidden_nav-menus', true );
        if ( is_array( $hidden ) && in_array( 'eccw-currency-menu-shortcode', $hidden, true ) ) {
            $hidden = array_values( array_diff( $hidden, [ 'eccw-currency-menu-shortcode' ] ) );
            update_user_meta( $user_id, 'metaboxhidden_nav-menus', $hidden );
        }
    }
}
