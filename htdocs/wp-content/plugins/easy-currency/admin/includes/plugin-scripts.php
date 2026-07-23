<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly.
add_action('admin_enqueue_scripts', 'eccw_admin_enqueue_scripts');
function eccw_admin_enqueue_scripts (){

    wp_register_style( 'eccw-rangeslider', ECCW_PL_URL . 'admin/assets/lib/rangeslider/css/ion.rangeSlider.min.css', array(), ECCW_VERSION, false);
    wp_register_style( 'eccw-select2', ECCW_PL_URL . 'admin/assets/css/select2.min.css', array(), ECCW_VERSION );
    wp_register_style( 'eccw-admin', ECCW_PL_URL . 'admin/assets/css/admin.css', array(), ECCW_VERSION );
    wp_register_style( 'eccw-admin-preview', ECCW_PL_URL . 'admin/assets/css/admin-preview.css', array( 'eccw-admin' ), ECCW_VERSION );
    wp_register_script( 'eccw-rangeslider', ECCW_PL_URL . 'admin/assets/lib/rangeslider/js/ion.rangeSlider.min.js', array('jquery'), ECCW_VERSION, false );
    wp_register_script( 'eccw-select2-min', ECCW_PL_URL . 'admin/assets/js/select2.min.js', array('jquery'), ECCW_VERSION, TRUE );
    wp_register_script( 'eccw-admin', ECCW_PL_URL . 'admin/assets/js/admin.js', array('jquery', 'jquery-ui-sortable'), ECCW_VERSION, TRUE );

    wp_enqueue_style( 'eccw-rangeslider' );
    wp_enqueue_style( 'eccw-select2' );
    wp_enqueue_style( 'eccw-admin' );

    // Admin-only live preview stylesheet — load only on the Easy Currency
    // settings tab so it never touches other admin pages.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : '';
    if ( 'eccw_settings_tab' === $current_tab ) {
        wp_enqueue_style( 'eccw-admin-preview' );
    }

    
    wp_enqueue_style('wp-color-picker');
    wp_enqueue_script('wp-color-picker');

    wp_enqueue_script( 'eccw-rangeslider' );
    wp_enqueue_script( 'eccw-select2-min' );
    wp_enqueue_script( 'eccw-admin' );

    $countries = eccw_get_available_countries();

    global $wp_roles;
    $user_roles = [];
    if ( isset( $wp_roles ) ) {
        foreach ( $wp_roles->get_names() as $role_key => $role_name ) {
            $user_roles[ $role_key ] = translate_user_role( $role_name );
        }
    }

    wp_localize_script(
        'eccw-admin',
        'eccw_vars',
        [
            'ajaxurl'          => admin_url( 'admin-ajax.php' ),
            'adminURL'         => admin_url(),
            'nonce'            => wp_create_nonce('eccw_nonce'),
            'version'          => ECCW_VERSION,
            'pluginURL'        => ECCW_DIR_URL,
            'countries'        => $countries,
            'user_roles'       => $user_roles,
        ]
    );


    wp_enqueue_style( 'woocommerce_admin_styles' );
    wp_enqueue_script( 'wc-admin' );

}