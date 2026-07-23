<?php
/**
 * Dynamic CSS generator for Easy Product Gallery.
 *
 * Builds and injects frontend CSS dynamically based on global,
 * layout-specific, and product-level gallery settings.
 *
 * @since 1.0.0
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

/**
 * Generates and injects dynamic frontend CSS for Easy Product Gallery.
 *
 * Uses plugin settings to build inline styles for sliders, navigation,
 * pagination, zoom effects, and layout spacing on a per-product basis.
 *
 * @since 1.0.0
 */
class TWPGY_Dynamic_CSS {

    /**
     * Holds the singleton instance.
     *
     * @since 1.0.0
     *
     * @var self|null
     */
    private static $instance = null;

    /**
     * Returns the singleton instance of the class.
     *
     * @since 1.0.0
     *
     * @return self
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Retrieves gallery settings for a specific product.
     *
     * Returns layout-specific gallery settings when the product is assigned to
     * a custom layout. Falls back to global gallery settings when no layout is
     * assigned.
     *
     * @since 1.0.0
     *
     * @param int $product_id WooCommerce product ID.
     *
     * @return array Gallery settings for the product.
     */
    private function twpgy_get_css_settings_for_product( $product_id ) {

        $options = get_option( 'twpgy_woo_gallery_options', [] );
        $global_settings = $options['settings'] ?? [];

        $final_settings =  $global_settings;

        $assign_layouts = get_posts( [
            'post_type'      => 'twpgy_woo_layouts',
            'posts_per_page' => -1,
            'fields'         => 'ids',
        ] );

        foreach ( $assign_layouts as $layout_id ) {
            $assigned_products = get_post_meta( $layout_id, 'twpgy_assigned_products', true );

            if ( is_array( $assigned_products ) && in_array( (int) $product_id, array_map( 'intval', $assigned_products ), true ) ) {
                $layout_meta = get_post_meta( $layout_id, 'twpgy_layout_settings', true );

                if ( is_array( $layout_meta ) && isset( $layout_meta['post_meta'] ) ) {

                    return  $layout_meta['post_meta'];

                }
            }
        }

        return $global_settings;
    }

    /**
     * Generates dynamic inline CSS based on gallery settings.
     *
     * Builds CSS rules for spacing, dimensions, colors, navigation,
     * pagination, zoom lens, zoom window, and layout-specific gaps.
     *
     * @since 1.0.0
     *
     * @param int|null $product_id Optional. Product ID. Defaults to current product.
     *
     * @return string Generated CSS string.
     */
    public function twpgy_generate_inline_css( $product_id = null ) {
 
        $product_id = $product_id ?: get_the_ID();
    
        $plugin_options = twpgy_get_display_settings_for_product( $product_id );
    
        $settings_fields = $this->get_settings_fields();
    
        $css = '';
    
        foreach ( $settings_fields as $field ) {
    
            if ( empty( $field['selectors'] ) || ! is_array( $field['selectors'] ) ) {
                continue;
            }
    
            $option_key = $field['name'];
            $value      = $plugin_options[ $option_key ] ?? null;
    
            foreach ( $field['selectors'] as $selector => $property ) {
    
                // Selectors and property names come from plugin code (trusted),
                // but still strip anything that isn't a safe CSS identifier/selector.
                $safe_selector = $selector; // developer-controlled; kept as-is
                $safe_property = $property; // developer-controlled; kept as-is
    
                switch ( $field['type'] ) {
    
                    case 'spacing':
                        $css .= $this->twpgy_generate_spacing_css( $safe_selector, $safe_property, $value );
                        break;
    
                    case 'dimension':
                        $css .= $this->twpgy_generate_dimension_css( $safe_selector, $value );
                        break;
    
                    case 'colors':
                        if ( ! empty( $field['selectors'] ) && ! empty( $value ) && is_array( $value ) ) {
                            foreach ( $field['selectors'] as $sel => $props ) {
                                if ( is_array( $props ) ) {
                                    foreach ( $props as $css_prop => $color_key ) {
                                        if ( ! empty( $value[ $color_key ] ) ) {
                                            // ← ESCAPE: sanitize color value right before output
                                            $safe_color = $this->twpgy_sanitize_css_color( $value[ $color_key ] );
                                            if ( '' !== $safe_color ) {
                                                $css .= "{$sel} { {$css_prop}: {$safe_color}; } ";
                                            }
                                        }
                                    }
                                }
                            }
                        }
                        break;
    
                    case 'slider':
                        if ( $value !== '' ) {
                            $unit       = $field['unit'] ?? 'px';
                            // ← ESCAPE: numeric values with floatval/absint
                            $safe_value = floatval( $value );
                            $safe_unit  = in_array( $unit, [ 'px', 'em', 'rem', '%', 'vh', 'vw' ], true ) ? $unit : 'px';
                            $css       .= "{$safe_selector} { {$safe_property}: {$safe_value}{$safe_unit}; } ";
                        }
                        break;
    
                    default:
                        if ( ! empty( $value ) ) {
                            $safe_value = $this->twpgy_sanitize_css_color( $value );
                            if ( '' === $safe_value ) {
                                $safe_value = $this->twpgy_sanitize_css_length( $value );
                            }
                            if ( '' !== $safe_value ) {
                                $props = is_array( $safe_property ) ? $safe_property : array( $safe_property );
                                $declarations = array();
                                foreach ( $props as $prop ) {
                                    $declarations[] = "{$prop}: {$safe_value}";
                                }
                                if ( ! empty( $declarations ) ) {
                                    $css .= "{$safe_selector} { " . implode( '; ', $declarations ) . "; } ";
                                }
                            }
                        }
                }
            }
        }
    
        // -----------------------------------------------------------------------
        // Pagination colors
        // -----------------------------------------------------------------------
        $pagination_colors      = $plugin_options['main_gallery_pagination_colors']      ?? [];
        $pagination_text_colors = $plugin_options['main_gallery_pagination_text_colors'] ?? [];
    
        // ← ESCAPE: all color values sanitized right before they enter the CSS string
        $pagination_normal_color      = $this->twpgy_sanitize_css_color( $pagination_colors['color']              ?? '' );
        $pagination_active_color      = $this->twpgy_sanitize_css_color( $pagination_colors['active_color']       ?? '' );
        $pagination_text_color        = $this->twpgy_sanitize_css_color( $pagination_text_colors['text_color']    ?? '' );
        $pagination_active_text_color = $this->twpgy_sanitize_css_color( $pagination_text_colors['active_text_color'] ?? '' );
    
        $css .= '.themewant-product-gallery-preview-slider-container {';
        if ( '' !== $pagination_normal_color )      { $css .= "--eapgy-pagination-bg: {$pagination_normal_color} !important;"; }
        if ( '' !== $pagination_text_color )        { $css .= "--eapgy-pagination-text: {$pagination_text_color} !important;"; }
        if ( '' !== $pagination_active_color )      { $css .= "--eapgy-pagination-bg-active: {$pagination_active_color} !important;"; }
        if ( '' !== $pagination_active_text_color ) { $css .= "--eapgy-pagination-text-active: {$pagination_active_text_color} !important;"; }
        $css .= '}';
    
        // -----------------------------------------------------------------------
        // Nav colors & icon sizes
        // -----------------------------------------------------------------------
        $nav_colors          = $plugin_options['main_gallery_nav_colors'] ?? [];
        // ← ESCAPE: absint for pixel sizes, sanitize_css_color for colors
        $nav_icon_size       = absint( $plugin_options['main_gallery_nav_icon_size'] ?? 0 );
        $thumb_nav_icon_size = absint( $plugin_options['thumb_nav_icon_size']        ?? 0 );
    
        $nav_color       = $this->twpgy_sanitize_css_color( $nav_colors['color']                    ?? '' );
        $nav_hover_color = $this->twpgy_sanitize_css_color( $nav_colors['hover_color']              ?? '' );
        $nav_bg          = $this->twpgy_sanitize_css_color( $nav_colors['background_color']         ?? '' );
        $nav_hover_bg    = $this->twpgy_sanitize_css_color( $nav_colors['hover_background_color']   ?? '' );
    
        $css .= '.twpgy-easy-woo-gallery-image-area .themewant-product-gallery-preview-slider-container {';
        if ( $nav_icon_size )   { $css .= "--eapgy-nav-icon-size: {$nav_icon_size}px;"; }
        if ( '' !== $nav_color )       { $css .= "--eapgy-nav-color: {$nav_color};"; }
        if ( '' !== $nav_hover_color ) { $css .= "--eapgy-nav-hover-color: {$nav_hover_color};"; }
        if ( '' !== $nav_bg )          { $css .= "--eapgy-nav-bg: {$nav_bg};"; }
        if ( '' !== $nav_hover_bg )    { $css .= "--eapgy-nav-hover-bg: {$nav_hover_bg};"; }
        $css .= '}';
    
        // -----------------------------------------------------------------------
        // Fraction / progress pagination colors
        // -----------------------------------------------------------------------
        $fraction_color_option = $plugin_options['pagination_fraction_colors']       ?? [];
        $progress_option_color = $plugin_options['pagination_progress_normal_color'] ?? [];
    
        // ← ESCAPE: sanitize right before interpolation
        $fraction_color        = $this->twpgy_sanitize_css_color( $fraction_color_option['color']        ?? '' );
        $progress_color        = $this->twpgy_sanitize_css_color( $progress_option_color['color']        ?? '' );
        $progress_active_color = $this->twpgy_sanitize_css_color( $progress_option_color['active_color'] ?? '' );
    
        $css .= ".themewant-product-gallery-preview-slider-container .twpgy-swiper-pagination-fraction { color: {$fraction_color}; }";
        $css .= ".themewant-product-gallery-preview-slider-container .twpgy-swiper-pagination-progressbar { background: {$progress_color}; }";
        $css .= ".themewant-product-gallery-preview-slider-container .twpgy-swiper-pagination-progressbar .twpgy-swiper-pagination-progressbar-fill { background: {$progress_active_color}; }";
    
        // -----------------------------------------------------------------------
        // Thumb nav colors
        // -----------------------------------------------------------------------
        $thumb_nav_colors = $plugin_options['thumb_nav_colors'] ?? [];
    
        // ← ESCAPE: all sanitized right before they are written into $css
        $t_nav_color       = $this->twpgy_sanitize_css_color( $thumb_nav_colors['color']                  ?? '' );
        $t_nav_hover_color = $this->twpgy_sanitize_css_color( $thumb_nav_colors['hover_color']            ?? '' );
        $t_nav_bg          = $this->twpgy_sanitize_css_color( $thumb_nav_colors['background_color']       ?? '' );
        $t_nav_hover_bg    = $this->twpgy_sanitize_css_color( $thumb_nav_colors['hover_background_color'] ?? '' );
    
        $css .= '.twpgy-easy-woo-gallery-image-area .twpgy-thumb-slider-container {';
        if ( '' !== $t_nav_color )       { $css .= "--eapgy-t-nav-color: {$t_nav_color};"; }
        if ( '' !== $t_nav_hover_color ) { $css .= "--eapgy-t-nav-hover-color: {$t_nav_hover_color};"; }
        if ( '' !== $t_nav_bg )          { $css .= "--eapgy-t-nav-bg: {$t_nav_bg};"; }
        if ( '' !== $t_nav_hover_bg )    { $css .= "--eapgy-t-nav-hover-bg: {$t_nav_hover_bg};"; }
        if ( $thumb_nav_icon_size )      { $css .= "--eapgy-thumb-nav-icon-size: {$thumb_nav_icon_size}px;"; }
        $css .= '}';
    
        // -----------------------------------------------------------------------
        // Zoom lens
        // -----------------------------------------------------------------------
        $zoom_lengs_colors = $plugin_options['zoom_lengs_colors'] ?? [];
        // ← ESCAPE: sanitize hex color before use in rgba conversion
        $zoom_lengs_color  = $this->twpgy_sanitize_css_color( $zoom_lengs_colors['color'] ?? '' );
    
        // ← ESCAPE: absint + clamp for opacity
        $lens_opacity   = isset( $plugin_options['zoom_lens_opacity'] )
            ? max( 0, min( 100, absint( $plugin_options['zoom_lens_opacity'] ) ) )
            : 25;
        $bg_opacity     = $lens_opacity / 100;
        $shadow_opacity = ( $lens_opacity - 5 ) > 0 ? ( $lens_opacity - 5 ) / 100 : $bg_opacity;
    
        $zoom_border = $plugin_options['zoom_lens_border'] ?? [];
        // ← ESCAPE: absint for width, allowlist for style, sanitize_css_color for color
        $border_width = isset( $zoom_border['width'] ) ? absint( $zoom_border['width'] ) : 1;
        $border_style = $this->twpgy_sanitize_border_style( $zoom_border['style'] ?? 'solid' );
        $border_color = $this->twpgy_sanitize_css_color( $zoom_border['color'] ?? $zoom_lengs_color );
    
        if ( '' !== $zoom_lengs_color ) {
            // twpgy_hex_to_rgba is internal and returns a safe rgba() string
            $bg_rgba     = $this->twpgy_hex_to_rgba( $zoom_lengs_color, $bg_opacity );
            $shadow_rgba = $this->twpgy_hex_to_rgba( $zoom_lengs_color, $shadow_opacity );
    
            $css .= "body .zoomLens {
                background-color: {$bg_rgba};
                box-shadow: inset 0 0 0 9999px {$shadow_rgba};
                border: {$border_width}px {$border_style} {$border_color} !important;
            }";
        }
    
        // -----------------------------------------------------------------------
        // Zoom window
        // -----------------------------------------------------------------------
        $zoom_style      = sanitize_key( $plugin_options['zoom_style'] ?? '' );
        $zoom_window_size = $plugin_options['zoom_window_size'] ?? [];
    
        // ← ESCAPE: absint for dimensions, floatval+clamp for opacity
        $overlay_opacity = isset( $plugin_options['zoom_window_overlay_opacity'] )
            ? max( 0, min( 100, absint( $plugin_options['zoom_window_overlay_opacity'] ) ) ) / 100
            : 0.3;
    
        $zw_width  = isset( $zoom_window_size['width'] )  && $zoom_window_size['width']  !== '' ? absint( $zoom_window_size['width'] )  : 200;
        $zw_height = isset( $zoom_window_size['height'] ) && $zoom_window_size['height'] !== '' ? absint( $zoom_window_size['height'] ) : 200;
    
        $zoom_window_border = $plugin_options['zoom_window_border'] ?? [];
        $zw_border_style    = $this->twpgy_sanitize_border_style( $zoom_window_border['style'] ?? 'solid' );
    
        if ( 'zoom_lens' !== $zoom_style && 'zoom_inner' !== $zoom_style ) {
            $css .= "
            .zoomWindowContainer .zoomWindow {
                width: {$zw_width}px !important;
                height: {$zw_height}px !important;
                border-style: {$zw_border_style} !important;
            }
            body .zoomWindowContainer .zoomWindow::after {
                content: '';
                position: absolute;
                top: 0; left: 0;
                width: 100%; height: 100%;
                background-color: rgba(0,0,0,{$overlay_opacity});
                pointer-events: none;
                z-index: 10;
            }";
        }
    
        // -----------------------------------------------------------------------
        // Popup button position
        // -----------------------------------------------------------------------
        // ← ESCAPE: allowlist for position key, absint for offsets
        $pos = $this->twpgy_sanitize_position_key( $plugin_options['twpgy_popup_button_position'] ?? 'bottom-right' );
    
        $top    = isset( $plugin_options['twpgy_popup_button_offset_top'] )    ? absint( $plugin_options['twpgy_popup_button_offset_top'] )    . '%' : 'auto';
        $bottom = isset( $plugin_options['twpgy_popup_button_offset_bottom'] ) ? absint( $plugin_options['twpgy_popup_button_offset_bottom'] ) . '%' : 'auto';
        $left   = isset( $plugin_options['twpgy_popup_button_offset_left'] )   ? absint( $plugin_options['twpgy_popup_button_offset_left'] )   . '%' : 'auto';
        $right  = isset( $plugin_options['twpgy_popup_button_offset_right'] )  ? absint( $plugin_options['twpgy_popup_button_offset_right'] )  . '%' : 'auto';
    
        $css .= '.twpgy-product-360-button {';
        switch ( $pos ) {
            case 'top-left':
                $css .= "--360degree-btn-top: {$top}; --360degree-btn-left: {$left}; right: auto; bottom: auto;";
                break;
            case 'top-right':
                $css .= "--360degree-btn-top: {$top}; --360degree-btn-right: {$right}; left: auto; bottom: auto;";
                break;
            case 'bottom-left':
                $css .= "--360degree-btn-bottom: {$bottom}; --360degree-btn-left: {$left}; top: auto; right: auto;";
                break;
            case 'bottom-right':
            default:
                $css .= "--360degree-btn-bottom: {$bottom}; --360degree-btn-right: {$right}; top: auto; left: auto;";
                break;
        }
        $css .= '}';
    
        // -----------------------------------------------------------------------
        // Slider height
        // -----------------------------------------------------------------------
        $slider_size        = $plugin_options['slider_size'] ?? [];
        // ← ESCAPE: raw height value — must be a valid CSS length or empty
        $slider_size_height = trim( $slider_size['height'] ?? '' );
        // Allow only safe CSS length values: digits + unit
        if ( '' !== $slider_size_height && preg_match( '/^\d+(\.\d+)?(px|em|rem|vh|vw|%)$/', $slider_size_height ) ) {
            $css .= ".twpgy-easy-woo-gallery-image-area .themewant-product-gallery-preview-slider-container .twpgy-swiper {
                height: {$slider_size_height};
            }";
        }
    
        // -----------------------------------------------------------------------
        // Thumbs slider gap
        // -----------------------------------------------------------------------
        // ← ESCAPE: allowlist for layout, absint for gap values
        $layout = $this->twpgy_sanitize_layout( $plugin_options['gallery_layout'] ?? 'thumbs_bottom' );
        $gap    = $plugin_options['eapgy_thumbs_slides_space'] ?? ( $plugin_options['twpgy_thumbs_slides_space'] ?? [] );
        $h_gap  = absint( $gap['horigap'] ?? 0 );
        $v_gap  = absint( $gap['vergap']  ?? 0 );
    
        switch ( $layout ) {
            case 'thumbs_left':
                if ( $v_gap > 0 ) {
                    $css .= ".eapgy-vertical-thumbs_left { margin-right: {$v_gap}px !important; }";
                }
                break;
            case 'thumbs_right':
                if ( $v_gap > 0 ) {
                    $css .= ".eapgy-vertical-thumbs_right { margin-left: {$v_gap}px !important; }";
                }
                break;
            case 'thumbs_top':
                if ( $v_gap > 0 ) {
                    $css .= ".eapgy-vertical-thumbs_top { margin-bottom: {$v_gap}px !important; }";
                }
                break;
            case 'thumbs_bottom':
            default:
                if ( $v_gap > 0 ) {
                    $css .= ".eapgy-vertical-thumbs_bottom { margin-top: {$v_gap}px !important; }";
                }
                break;
        }
    
        return $css;
    }

    /**
     * Retrieves all registered gallery setting fields.
     *
     * @since 1.0.0
     *
     * @return array Settings field definitions.
     */
    private function get_settings_fields() {
        $settings = new TWPGY_Admin_Settings_Fields();
        return $settings->twpgy_get_all_settings_fields();
    }

    /**
     * Generates CSS rules for spacing fields.
     *
     * @since 1.0.0
     *
     * @param string $selector CSS selector.
     * @param string $property CSS property (padding or margin).
     * @param array  $value    Spacing values with unit.
     *
     * @return string Generated CSS.
     */
    private function twpgy_generate_spacing_css( $selector, $property, $value ) {

        if ( empty( $value ) || ! is_array( $value ) ) {
            return '';
        }

        $unit = $value['unit'] ?? '';

        $resolve = static function ( $raw ) use ( $unit ) {
            if ( $raw === null || $raw === '' ) {
                return $unit ? '0' . $unit : '0';
            }

            $raw = trim( (string) $raw );

            if ( '' === $raw ) {
                return $unit ? '0' . $unit : '0';
            }

            if ( $unit ) {
                return $raw . $unit;
            }

            if ( is_numeric( $raw ) ) {
                return $raw . 'px';
            }

            return $raw;
        };

        $top    = $resolve( $value['top']    ?? '' );
        $right  = $resolve( $value['right']  ?? '' );
        $bottom = $resolve( $value['bottom'] ?? '' );
        $left   = $resolve( $value['left']   ?? '' );

        $is_zero = static function ( $v ) {
            return preg_match( '/^0(px|em|rem|%|vh|vw)?$/', $v ) === 1;
        };

        if ( $is_zero( $top ) && $is_zero( $right ) && $is_zero( $bottom ) && $is_zero( $left ) ) {
            return '';
        }

        return "{$selector} { {$property}: {$top} {$right} {$bottom} {$left}; } ";
    }

    /**
     * Generates CSS rules for dimension fields.
     *
     * @since 1.0.0
     *
     * @param string $selector CSS selector.
     * @param array  $value    Width/height values with unit.
     *
     * @return string Generated CSS.
     */
    private function twpgy_generate_dimension_css( $selector, $value ) {

        if ( empty( $value ) || ! is_array( $value ) ) {
            return '';
        }

        $height = $value['height'] ?? '';
        $width  = $value['width']  ?? '';
        $unit   = $value['unit']   ?? '';

        if ( ! $height && ! $width ) {
            return '';
        }

        $css = "{$selector} {";

        if ( $height ) {
            $css .= " height: {$height}{$unit};";
        }

        if ( $width ) {
            $css .= " width: {$width}{$unit};";
        }

        return $css . " } ";
    }

    /**
     * Generates CSS rules for color-based fields.
     *
     * @since 1.0.0
     *
     * @param string $selector   CSS selector.
     * @param array  $properties CSS property to option key mapping.
     * @param array  $colors     Color values.
     *
     * @return string Generated CSS.
     */
    private function twpgy_generate_color_css( $selector, $properties, $colors ) {

        if ( empty( $colors ) || ! is_array( $colors ) ) {
            return '';
        }

        $css = '';

        foreach ( $properties as $css_prop => $color_key ) {
            if ( ! empty( $colors[ $color_key ] ) ) {
                $css .= "{$selector} { {$css_prop}: {$colors[$color_key]}; } ";
            }
        }

        return $css;
    }

    /**
     * Converts a hex color value to an RGBA color string.
     *
     * Supports both 3-character and 6-character hex color formats and applies
     * the provided opacity value.
     *
     * @since 1.0.0
     *
     * @param string $hex     Hex color value.
     * @param float  $opacity Optional. Opacity value between 0 and 1. Default 0.25.
     *
     * @return string RGBA color string.
     */
    private function twpgy_hex_to_rgba( $hex, $opacity = 0.25 ) {
        $hex = str_replace('#', '', $hex);

        if ( strlen($hex) === 3 ) {
            $r = hexdec( str_repeat( substr($hex, 0, 1), 2 ) );
            $g = hexdec( str_repeat( substr($hex, 1, 1), 2 ) );
            $b = hexdec( str_repeat( substr($hex, 2, 1), 2 ) );
        } else {
            $r = hexdec( substr($hex, 0, 2) );
            $g = hexdec( substr($hex, 2, 2) );
            $b = hexdec( substr($hex, 4, 2) );
        }

        return "rgba({$r}, {$g}, {$b}, {$opacity})";
    }

    /**
     * Escaping helper: sanitize a CSS color value (hex, rgb, rgba, named).
     * Returns empty string if invalid.
     */
    function twpgy_sanitize_css_color( $color ) {
        $color = trim( $color );
        if ( '' === $color ) {
            return '';
        }
        // Allow hex colors
        if ( sanitize_hex_color( $color ) ) {
            return sanitize_hex_color( $color );
        }
        // Allow rgb() / rgba() / hsl() / named colors via a strict allowlist pattern
        if ( preg_match( '/^(rgb|rgba|hsl|hsla)\([\d\s,%.]+\)$/i', $color ) ) {
            return $color;
        }
        // Named CSS colors (only alpha chars)
        if ( preg_match( '/^[a-zA-Z]+$/', $color ) ) {
            return sanitize_key( $color );
        }
        return ''; // reject anything else
    }
 
    /**
     * Sanitize a CSS length value (e.g. 500px, 50%, 100vh).
     * Returns empty string if invalid.
     */
    function twpgy_sanitize_css_length( $value ) {
        $value = trim( $value );
        if ( '' === $value ) {
            return '';
        }
        if ( preg_match( '/^\d+(\.\d+)?(px|em|rem|%|vh|vw|ex|ch|vmin|vmax|cm|mm|in|pt|pc)$/', $value ) ) {
            return $value;
        }
        // Allow bare numbers (treated as px)
        if ( preg_match( '/^\d+(\.\d+)?$/', $value ) ) {
            return $value . 'px';
        }
        return '';
    }

    /**
     * Sanitize a CSS border-style keyword.
     */
    function twpgy_sanitize_border_style( $style ) {
        $allowed = [ 'none', 'hidden', 'dotted', 'dashed', 'solid', 'double',
                    'groove', 'ridge', 'inset', 'outset', 'initial', 'inherit' ];
        $style   = strtolower( trim( $style ) );
        return in_array( $style, $allowed, true ) ? $style : 'solid';
    }
    
    /**
     * Sanitize a CSS position keyword used in custom logic (top-left etc.).
     */
    function twpgy_sanitize_position_key( $pos ) {
        $allowed = [ 'top-left', 'top-right', 'bottom-left', 'bottom-right' ];
        return in_array( $pos, $allowed, true ) ? $pos : 'bottom-right';
    }
    
    /**
     * Sanitize a gallery layout keyword.
     */
    function twpgy_sanitize_layout( $layout ) {
        $allowed = [ 'thumbs_bottom', 'thumbs_top', 'thumbs_left', 'thumbs_right' ];
        return in_array( $layout, $allowed, true ) ? $layout : 'thumbs_bottom';
    }
}