<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly.

if(! is_admin())  add_action('wp_enqueue_scripts', 'eccw_wp_enqueue_scripts');

function eccw_wp_enqueue_scripts (){

    $currency_server = new ECCW_CURRENCY_SERVER();
    $preferred_currency_data = $currency_server->eccw_get_user_preferred_currency_data();

    $saved_settings = get_option( 'eccw_currency_settings' );
    $saved_options  = isset( $saved_settings['options'] ) && is_array( $saved_settings['options'] ) ? $saved_settings['options'] : [];
    $remove_currency_from_url = isset( $saved_options['eccw_remove_currency_from_url'] ) && $saved_options['eccw_remove_currency_from_url'] === 'yes' ? 'yes' : 'no';

    // Enqueue Dashicons
    $public_css_path = ECCW_PL_PATH . 'public/assets/css/public.css';
    $public_js_path  = ECCW_PL_PATH . 'public/assets/js/public-script.js';
    $public_css_ver  = file_exists( $public_css_path ) ? filemtime( $public_css_path ) : ECCW_VERSION;
    $public_js_ver   = file_exists( $public_js_path ) ? filemtime( $public_js_path ) : ECCW_VERSION;

    wp_register_style( 'eccw-style', ECCW_PL_URL . 'public/assets/css/public.css', array(), $public_css_ver );
    wp_register_script( 'eccw-public', ECCW_PL_URL . 'public/assets/js/public-script.js', array('jquery', 'wp-hooks'), $public_js_ver, true );

    wp_enqueue_style( 'eccw-style' );
    wp_enqueue_script( 'eccw-public'  );

    $popup_css_path = ECCW_PL_PATH . 'public/assets/css/popup.css';
    $popup_js_path  = ECCW_PL_PATH . 'public/assets/js/popup.js';
    $popup_css_ver  = file_exists( $popup_css_path ) ? filemtime( $popup_css_path ) : ECCW_VERSION;
    $popup_js_ver   = file_exists( $popup_js_path )  ? filemtime( $popup_js_path )  : ECCW_VERSION;

    wp_register_style( 'eccw-popup-style', ECCW_PL_URL . 'public/assets/css/popup.css', array(), $popup_css_ver );
    wp_register_script( 'eccw-popup', ECCW_PL_URL . 'public/assets/js/popup.js', array( 'jquery' ), $popup_js_ver, true );

    if ( eccw_popup_shortcode_in_use() ) {
        wp_enqueue_style( 'eccw-popup-style' );
        wp_enqueue_script( 'eccw-popup' );
    }

    wp_localize_script(
        'eccw-public',
        'eccw_vars',
            [
                'ajaxurl'                  => admin_url( 'admin-ajax.php' ),
                'adminURL'                 => admin_url(),
                'version'                  => ECCW_VERSION,
                'pluginURL'                => ECCW_DIR_URL,
                'remove_currency_from_url' => $remove_currency_from_url,
            ]
    );
}

/**
 * Detect whether the [easy_currency_dropdown_popup] shortcode is used on the
 * current request, checking the main post content, page-builder data and
 * widget areas. Lets us enqueue the popup assets in the <head> (no FOUC) and
 * only on pages that actually need them.
 *
 * @return bool
 */
function eccw_popup_shortcode_in_use() {

    static $in_use = null;
    if ( null !== $in_use ) {
        return $in_use;
    }

    $tag = 'easy_currency_dropdown_popup';

    if ( is_singular() ) {
        $post = get_post();

        if ( $post instanceof WP_Post ) {
            if ( has_shortcode( (string) $post->post_content, $tag ) ) {
                return $in_use = true;
            }

            foreach ( get_post_meta( $post->ID ) as $meta_values ) {
                foreach ( (array) $meta_values as $meta_value ) {
                    if ( is_string( $meta_value ) && false !== strpos( $meta_value, $tag ) ) {
                        return $in_use = true;
                    }
                }
            }
        }
    }

    $widget_blocks = get_option( 'widget_block', array() );
    if ( is_array( $widget_blocks ) ) {
        foreach ( $widget_blocks as $widget ) {
            if ( isset( $widget['content'] ) && false !== strpos( $widget['content'], $tag ) ) {
                return $in_use = true;
            }
        }
    }

    $widget_text = get_option( 'widget_text', array() );
    if ( is_array( $widget_text ) ) {
        foreach ( $widget_text as $widget ) {
            if ( isset( $widget['text'] ) && false !== strpos( $widget['text'], $tag ) ) {
                return $in_use = true;
            }
        }
    }

    return $in_use = false;
}
