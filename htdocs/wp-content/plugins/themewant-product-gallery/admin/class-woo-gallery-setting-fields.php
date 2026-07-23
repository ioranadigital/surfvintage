<?php
/**
 * Admin Settings Fields Configuration
 *
 * This file contains the class responsible for defining the admin settings fields
 * for the Easy Product Gallery plugin.
 *
 * @package Themewant_Product_Gallery
 * @since 1.0.0
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

/**
 * Class TWPGY_Admin_Settings_Fields.
 *
 * Handles all the admin settings fields for Easy Product Gallery plugin.
 * This class provides methods to retrieve configuration arrays for various
 * settings sections like general gallery and slider settings.
 *
 * @since 1.0.0
 */
class TWPGY_Admin_Settings_Fields {
    /**
     * Get general gallery settings fields.
     *
     * Defines the configuration for the general settings section, including
     * layout options, width, and visibility toggles.
     *
     * @since 1.0.0
     *
     * @return array Array of general gallery settings fields.
     */
    public function twpgy_woo_gallery_get_settings_fields() {

        $twpgy_woo_gallery_settings_fields = array();

        $layout_style = array(
            'thumbs_bottom' => array(
                'label' => 'Thumbs Bottom',
                'image' => TWPGY_GALLERY_DIR_URL . 'admin/assets/img/thumb-bottom.png',
                'demo'  => '#',
            ),
            'thumbs_left' => array(
                'label' => 'Thumbs Left',
                'image' => TWPGY_GALLERY_DIR_URL . 'admin/assets/img/thumbnail-left.png',
                'demo'  => '#',
            ),
            'thumbs_right' => array(
                'label' => 'Thumbs Right',
                'image' => TWPGY_GALLERY_DIR_URL . 'admin/assets/img/thumbnail-right.png',
                'demo'  => '#',
            ),
            'thumbs_top' => array(
                'label' => 'Thumbs Top',
                'image' => TWPGY_GALLERY_DIR_URL . 'admin/assets/img/thumbnail-top.png',
                'demo'  => '#',
            ),
            'slider' => array(
                'label' => 'Product Slider',
                'image' => TWPGY_GALLERY_DIR_URL . 'admin/assets/img/slider-layout.png',
                'demo'  => '#',
            ), 
            'carousel_two' => array(
                'label' => 'Carousel 2 Column',
                'image' => TWPGY_GALLERY_DIR_URL . 'admin/assets/img/carousel-two-column.png',
                'demo'  => '#',
            ),
        );

        $layout_options = apply_filters( 'twpgy_gallery_layout_options', $layout_style );
       

        $settings_fields = array(
            array(
                'id'    => 'label_sections_start',
                'name'  => 'label_sections_start',
                'type'  => 'section_start',
                'label' => 'General Settings',
            ),
            array(
                'id'    => 'enable_gallery',
                'name'  => 'enable_gallery',
                'type'  => 'checkbox',
                'label' => 'Enable Product Gallery',
            ),
            array(
                'id'    => 'gallery_layout',
                'name'  => 'gallery_layout',
                'type'  => 'image_select',
                'label' => 'Gallery Layout',
                'options' => $layout_options,
            ),
            array(
                'id'    => 'easyel_grid_large_image_size',
                'name'  => 'easyel_grid_large_image_size',
                'type'  => 'select',
                'label' => 'Grid Large Thumbnail Size',
                'options' => twpgy_get_image_sizes_options( true, true ),
                'condition' => 'eapgy-grid-large-image-size-select'
            ),
            array(
                'id'    => 'grid_preview_large_image_size',
                'name'  => 'grid_preview_large_image_size',
                'type'  => 'dimension',
                'label' => 'Grid Large Image Size',
                'desc'  => 'Enter number width unit. for ex: 400px . You need to <a href="https://wordpress.org/plugins/regenerate-thumbnails/">regenerate</a> image after change sizes.',
                'options' => array(
                    'type' => 'text'
                ),
                'condition' => 'eapgy-grid-large-image-size'
            ),
            array(
                'id'    => 'gallery_for_variation',
                'name'  => 'gallery_for_variation',
                'type'  => 'checkbox',
                'label' => 'Enable Product Gallery for Variations',
            ),
            array(
                'id'    => 'slide_adaptive_height',
                'name'  => 'slide_adaptive_height',
                'type'  => 'checkbox',
                'label' => 'Slide Adaptive Height',
                'desc'  => 'Resize the Gallery Section Height to Match the Image Height',
            ),
            array(
                'id'    => 'hide_feature_image',
                'name'  => 'hide_feature_image',
                'type'  => 'checkbox',
                'label' => 'Hide Feature Image',
            ),
            array(
                'id'    => 'hide_feature_image_vgallery',
                'name'  => 'hide_feature_image_vgallery',
                'type'  => 'checkbox',
                'label' => 'Hide Featured Image on Variations',
            ),
        );

        $twpgy_woo_gallery_settings_fields = $settings_fields;
        return $twpgy_woo_gallery_settings_fields;

    }

    /**
     * Get gallery slider settings fields.
     *
     * Provides the settings configuration for the product gallery slider, 
     * including effects, orientation, speed, and navigation styling.
     *
     * @since 1.0.0
     *
     * @return array Array of gallery slider settings fields.
     */
    public function twpgy_easy_woo_gallery_slider_fields() {

        $twpgy_woo_gallery_settings_fields = array();

        $twpgy_slider_effect = array(
            'slide'      => 'Slide',
            'fade'       => 'Fade',
            'cube'       => 'Cube',
        );

        $twpgy_slider_effect = apply_filters( 'twpgy_slider_effect', $twpgy_slider_effect );


        $twpgy_pagination_layout = array(
            'dot_style' => array(
                'label' => 'Dot Style',
                'image' => TWPGY_GALLERY_DIR_URL . 'admin/assets/img/dot_style_1.png',
                'demo'  => '#',
            ),
            'number_dynamic_bullet' => array(
                'label' => 'Dynamic bullet Style',
                'image' => TWPGY_GALLERY_DIR_URL . 'admin/assets/img/dynamic_dots.png',
                'demo'  => '#',
            ), 
            'number_fraction' => array(
                'label' => 'fraction Style',
                'image' => TWPGY_GALLERY_DIR_URL . 'admin/assets/img/dot_fraction.png',
                'demo'  => '#',
            ),
        );

        $twpgy_pagination_layout = apply_filters( 'twpgy_pagination_layout', $twpgy_pagination_layout );

        $twpgy_pagination_position = array(
            'bullet-bottom'      => 'Vertical Bottom',
            'bullet-right'    => 'Horizontal Right ',
        );

        $twpgy_pagination_position = apply_filters( 'twpgy_pagination_position', $twpgy_pagination_position );

        $settings_fields = array(
            array(
              'id'    => 'slider_sections_start',
              'name'  => 'slider_sections_start',
              'type'  => 'section_start',
              'label' => 'Gallery Slider Settings:',
            ),
            array(
                'id'    => 'easyel_slider_large_image_size',
                'name'  => 'easyel_slider_large_image_size',
                'type'  => 'select',
                'label' => 'Slider Image Size',
                'options' => twpgy_get_image_sizes_options( true, true ),
                'condition' => 'eapgy-slider-large-image-size-select'
            ),
            array(
                'id'    => 'preview_image_size',
                'name'  => 'preview_image_size',
                'type'  => 'dimension',
                'label' => 'Slider Image Size',
                'desc'  => 'Enter number width unit. for ex: 400px . You need to <a href="https://wordpress.org/plugins/regenerate-thumbnails/">regenerate</a> image after change sizes.',
                'options' => array(
                    'type' => 'text'
                ),
                'condition' => 'eapgy-slider-large-image-size-custom'
            ),
            array(
                'id'    => 'slide_effect',
                'name'  => 'slide_effect',
                'type'  => 'select',
                'label' => 'Slider Effect',
                'options' => $twpgy_slider_effect,
                
            ),
            array(
                'id'    => 'slider_autoplay',
                'name'  => 'slider_autoplay',
                'type'  => 'checkbox',
                'label' => 'Autoplay',
            ),
            array(
                'id'    => 'slider_infinite',
                'name'  => 'slider_infinite',
                'type'  => 'checkbox',
                'label' => 'Infinite Loop?',
            ),
            array(
                'id'    => 'slider_rtl',
                'name'  => 'slider_rtl',
                'type'  => 'checkbox',
                'label' => 'RTL Enable?',
            ),
            array(
                'id'    => 'slider_free_mode_enable',
                'name'  => 'slider_free_mode_enable',
                'type'  => 'checkbox',
                'label' => 'Free Mode Enable?',
            ),
            array(
                'id'      => 'twpgy_slider_speed',
                'name'    => 'twpgy_slider_speed',
                'type'    => 'slider',
                'label'   => 'Slider Speed (ms)',
                'default' => 500,
                'min'     => 0,
                'max'     => 2500,
                'step'    => 1,
                'unit'    => 'ms',
            ),
            array(
                'id'    => 'slider_mouse_wheel',
                'name'  => 'slider_mouse_wheel',
                'type'  => 'checkbox',
                'label' => 'Mouse Wheel',
            ),
            array(
                'id'    => 'slider_size',
                'name'  => 'slider_size',
                'type'  => 'dimension',
                'label' => 'Main Slider Size',
                'desc'  => 'Enter number width unit. for ex: 400px.',
                'options' => array(
                    'type' => 'text'
                ),
                'selectors' => array(
                    '.twpgy-easy-woo-gallery-image-area.layout-thumbs_left .themewant-product-gallery-preview-slider-container,
                    .twpgy-easy-woo-gallery-image-area.layout-thumbs_top .themewant-product-gallery-preview-slider-container,
                    .twpgy-easy-woo-gallery-image-area.layout-thumbs_right .themewant-product-gallery-preview-slider-container,
                    .twpgy-easy-woo-gallery-image-area.layout-thumbs_bottom .themewant-product-gallery-preview-slider-container,
                    .twpgy-easy-woo-gallery-image-area.layout-slider .themewant-product-gallery-preview-slider-container
                    ' => 'width'
                )
            ),
            array(
                'id'    => 'slider_padding',
                'name'  => 'slider_padding',
                'type'  => 'spacing',
                'label' => 'Padding',
                'desc'  => 'Enter number width unit. for ex: 10px.',
                'options' => array(
                    'type' => 'text'
                ),
                'selectors' => array(
                    '.twpgy-easy-woo-gallery-image-area .themewant-product-gallery-preview-slider-container' => 'padding'
                )
            ),
            array(
                'id'    => 'slider_margin',
                'name'  => 'slider_margin',
                'type'  => 'spacing',
                'label' => 'Margin',
                'desc'  => 'Enter number width unit. for ex: 10px.',
                'options' => array(
                    'type' => 'text'
                ),
                'selectors' => array(
                    '.twpgy-easy-woo-gallery-image-area .themewant-product-gallery-preview-slider-container' => 'margin'
                )
            ),
            array(
                'id'    => 'label_sections_end',
                'name'  => 'label_sections_end',
                'type'  => 'sub_section_end',
            ),
            array(
                'id'    => 'label_sections_start',
                'name'  => 'label_sections_start',
                'type'  => 'sub_section_start',
                'label' => 'Main Product Navigation',
            ),
            array(
                'id'    => 'enable_main_product_nav',
                'name'  => 'enable_main_product_nav',
                'type'  => 'checkbox',
                'label' => 'Enable Main Product Navigation',
            ),
            array(
                'id'    => 'main_product_nav_visibility',
                'name'  => 'main_product_nav_visibility',
                'type'  => 'select',
                'label' => 'Thumbnail Nav Visibility',
                'options' => array(
                'onhover' => 'Hover',
                  'always' => 'Always',
                )
            ),
            array(
                'id'    => 'main_gallery_nav_colors',
                'name'  => 'main_gallery_nav_colors',
                'type'  => 'colors',
                'label' => 'Thumbnail Nav Color',
                'multiple' => true,
                'fields' => array(
                    array( 'name' => 'color', 'label' => 'Color' ),
                    array( 'name' => 'hover_color', 'label' => 'Hover Color' ),
                    array( 'name' => 'background_color', 'label' => 'Background' ),
                    array( 'name' => 'hover_background_color', 'label' => 'Hover Background' ),
                ),
            ),
            array(
                'id'      => 'main_gallery_nav_icon_size',
                'name'    => 'main_gallery_nav_icon_size',
                'type'    => 'slider',
                'label'   => 'Nav Icon Size (px)',
                'default' => 18,
                'min'     => 0,
                'max'     => 40,
                'step'    => 1,
                'unit'    => 'px',
            ),
            array(
                'id'    => 'label_sections_end',
                'name'  => 'label_sections_end',
                'type'  => 'sub_section_end',
            ),

            array(
                'id'    => 'label_sections_start',
                'name'  => 'label_sections_start',
                'type'  => 'sub_section_start',
                'label' => 'Main Product Pagination',
            ),
            array(
                'id'    => 'enable_main_product_pagination',
                'name'  => 'enable_main_product_pagination',
                'type'  => 'checkbox',
                'label' => 'Enable Main Product Pagination',
            ),
            array(
                'id'    => 'pagination_layout',
                'name'  => 'pagination_layout',
                'type'  => 'image_select',
                'label' => 'Pagination Design View',
                'options' => $twpgy_pagination_layout,
                'condition' => 'eapgy-pagination-layout-view'
            ),
            array(
                'id'    => 'main_product_pagination_visibility',
                'name'  => 'main_product_pagination_visibility',
                'type'  => 'select',
                'label' => 'Pagination Visibility',
                'options' => array(
                  'pagination-always' => 'Always',
                  'pagination-onhover' => 'Hover',
                )
            ),
            array(
                'id'    => 'main_gallery_pagination_colors',
                'name'  => 'main_gallery_pagination_colors',
                'type'  => 'colors',
                'label' => 'Pagination Background Color',
                'multiple' => true,
                'fields' => array(
                    array( 'name' => 'color', 'label' => 'Background' ),
                    array( 'name' => 'active_color', 'label' => 'Active Background' ),
                ),
                'condition' => 'eapgy-pagination-background-color',
            ),
            array(
                'id'    => 'pagination_progress_normal_color',
                'name'  => 'pagination_progress_normal_color',
                'type'  => 'colors',
                'label' => 'Pagination Progress Color',
                'multiple' => true,
                'fields' => array(
                    array( 'name' => 'color', 'label' => 'Background' ),
                    array( 'name' => 'active_color', 'label' => 'Active Background' ),
                ),
                'condition' => 'eapgy-pagination-progress-color',
            ),
            array(
                'id'    => 'pagination_fraction_colors',
                'name'  => 'pagination_fraction_colors',
                'type'  => 'colors',
                'label' => 'Pagination Fraction Color',
                'multiple' => true,
                'fields' => array(
                    array( 'name' => 'color', 'label' => 'Color' ),
                ),
                'condition' => 'eapgy-pagination-fraction-color',
            ),
            array(
                'id'    => 'main_gallery_pagination_text_colors',
                'name'  => 'main_gallery_pagination_text_colors',
                'type'  => 'colors',
                'label' => 'Pagination Number Color',
                'multiple' => true,
                'fields' => array(
                    array( 'name' => 'text_color', 'label' => 'Color' ),
                    array( 'name' => 'active_text_color', 'label' => 'Active Color' ),
                ),
                'condition' => 'eapgy-pagination-number-color',
            ),
            array(
                'id'      => 'twpgy_bullet_position',
                'name'    => 'twpgy_bullet_position',
                'type'    => 'select', 
                'label'   => 'Pagination Position',
                'default' => '',
                'options' => $twpgy_pagination_position,
            ),
            array(
                'id'    => 'label_sections_end',
                'name'  => 'label_sections_end',
                'type'  => 'sub_section_end',
            ),
        );

        $twpgy_woo_gallery_settings_fields = $settings_fields;
        return $twpgy_woo_gallery_settings_fields;
    }

    /**
     * Get general slider settings fields (General inner tab).
     *
     * @since 1.0.0
     * @return array
     */
    public function twpgy_slider_general_fields() {

        $settings_fields = array(
            array(
                'id'    => 'slider_sections_start',
                'name'  => 'slider_sections_start',
                'type'  => 'section_start',
                'label' => 'Gallery Slider Settings:',
            ),
            array(
                'id'        => 'easyel_slider_large_image_size',
                'name'      => 'easyel_slider_large_image_size',
                'type'      => 'select',
                'label'     => 'Slider Image Size',
                'options'   => twpgy_get_image_sizes_options( true, true ),
                'condition' => 'eapgy-slider-large-image-size-select',
            ),
            array(
                'id'        => 'preview_image_size',
                'name'      => 'preview_image_size',
                'type'      => 'dimension',
                'label'     => 'Slider Image Size',
                'desc'      => 'Enter number width unit. for ex: 400px . You need to <a href="https://wordpress.org/plugins/regenerate-thumbnails/">regenerate</a> image after change sizes.',
                'options'   => array( 'type' => 'text' ),
                'condition' => 'eapgy-slider-large-image-size-custom',
            ),
            array(
                'id'      => 'slide_effect',
                'name'    => 'slide_effect',
                'type'    => 'select',
                'label'   => 'Slider Effect',
                'options' => apply_filters( 'twpgy_slider_effect', array(
                    'slide' => 'Slide',
                    'fade'  => 'Fade',
                    'cube'  => 'Cube',
                ) ),
            ),
            array(
                'id'      => 'slider_orientaiton',
                'name'    => 'slider_orientaiton',
                'type'    => 'select',
                'label'   => 'Slider Orientation',
                'options' => array(
                    'horizontal' => 'Horizontal',
                    'vertical'   => 'Vertical',
                ),
            ),
            array(
                'id'    => 'slider_autoplay',
                'name'  => 'slider_autoplay',
                'type'  => 'checkbox',
                'label' => 'Autoplay',
            ),
            array(
                'id'    => 'slider_infinite',
                'name'  => 'slider_infinite',
                'type'  => 'checkbox',
                'label' => 'Infinite Loop?',
            ),
            array(
                'id'    => 'slider_rtl',
                'name'  => 'slider_rtl',
                'type'  => 'checkbox',
                'label' => 'RTL Enable?',
            ),
            array(
                'id'    => 'slider_free_mode_enable',
                'name'  => 'slider_free_mode_enable',
                'type'  => 'checkbox',
                'label' => 'Free Mode Enable?',
            ),
            array(
                'id'      => 'twpgy_slider_speed',
                'name'    => 'twpgy_slider_speed',
                'type'    => 'slider',
                'label'   => 'Slider Speed (ms)',
                'default' => 500,
                'min'     => 0,
                'max'     => 2500,
                'step'    => 1,
                'unit'    => 'ms',
            ),
            array(
                'id'    => 'slider_mouse_wheel',
                'name'  => 'slider_mouse_wheel',
                'type'  => 'checkbox',
                'label' => 'Mouse Wheel',
            ),
            array(
                'id'        => 'slider_padding',
                'name'      => 'slider_padding',
                'type'      => 'spacing',
                'label'     => 'Padding',
                'desc'      => 'Enter number width unit. for ex: 10px.',
                'options'   => array( 'type' => 'text' ),
                'selectors' => array(
                    '.twpgy-easy-woo-gallery-image-area .themewant-product-gallery-preview-slider-container' => 'padding',
                ),
            ),
            array(
                'id'        => 'slider_margin',
                'name'      => 'slider_margin',
                'type'      => 'spacing',
                'label'     => 'Margin',
                'desc'      => 'Enter number width unit. for ex: 10px.',
                'options'   => array( 'type' => 'text' ),
                'selectors' => array(
                    '.twpgy-easy-woo-gallery-image-area .themewant-product-gallery-preview-slider-container' => 'margin',
                ),
            ),
        );

        return $settings_fields;
    }

    /**
     * Get product navigation settings fields (Product Navigation inner tab).
     *
     * @since 1.0.0
     * @return array
     */
    public function twpgy_slider_navigation_fields() {

        $settings_fields = array(
            array(
                'id'    => 'slider_nav_section_start',
                'name'  => 'slider_nav_section_start',
                'type'  => 'section_start',
                'label' => 'Product Navigation Settings:',
            ),
            array(
                'id'    => 'enable_main_product_nav',
                'name'  => 'enable_main_product_nav',
                'type'  => 'checkbox',
                'label' => 'Enable Main Product Navigation',
            ),
            array(
                'id'      => 'main_product_nav_visibility',
                'name'    => 'main_product_nav_visibility',
                'type'    => 'select',
                'label'   => 'Thumbnail Nav Visibility',
                'condition' => 'twpgy-main-nav-dependent',
                'options' => array(
                    'onhover' => 'Hover',
                    'always'  => 'Always',
                ),
            ),
            array(
                'id'       => 'main_gallery_nav_colors',
                'name'     => 'main_gallery_nav_colors',
                'type'     => 'colors',
                'label'    => 'Thumbnail Nav Color',
                'condition' => 'twpgy-main-nav-dependent',
                'multiple' => true,
                'fields'   => array(
                    array( 'name' => 'color',                    'label' => 'Color' ),
                    array( 'name' => 'hover_color',              'label' => 'Hover Color' ),
                    array( 'name' => 'background_color',         'label' => 'Background' ),
                    array( 'name' => 'hover_background_color',   'label' => 'Hover Background' ),
                ),
            ),
            array(
                'id'      => 'main_gallery_nav_icon_size',
                'name'    => 'main_gallery_nav_icon_size',
                'type'    => 'slider',
                'label'   => 'Nav Icon Size (px)',
                'condition' => 'twpgy-main-nav-dependent',
                'default' => 18,
                'min'     => 0,
                'max'     => 40,
                'step'    => 1,
                'unit'    => 'px',
            ),
        );

        return $settings_fields;
    }

    /**
     * Get product pagination settings fields (Product Pagination inner tab).
     *
     * @since 1.0.0
     * @return array
     */
    public function twpgy_slider_pagination_fields() {

        $twpgy_pagination_layout = apply_filters( 'twpgy_pagination_layout', array(
            'dot_style' => array(
                'label' => 'Dot Style',
                'image' => TWPGY_GALLERY_DIR_URL . 'admin/assets/img/dot_style_1.png',
                'demo'  => '#',
            ),
            'number_dynamic_bullet' => array(
                'label' => 'Dynamic bullet Style',
                'image' => TWPGY_GALLERY_DIR_URL . 'admin/assets/img/dynamic_dots.png',
                'demo'  => '#',
            ),
            'number_fraction' => array(
                'label' => 'fraction Style',
                'image' => TWPGY_GALLERY_DIR_URL . 'admin/assets/img/dot_fraction.png',
                'demo'  => '#',
            ),
        ) );

        $twpgy_pagination_position = apply_filters( 'twpgy_pagination_position', array(
            'bullet-bottom' => 'Vertical Bottom',
            'bullet-right'  => 'Horizontal Right',
        ) );

        $settings_fields = array(
            array(
                'id'    => 'slider_pagination_section_start',
                'name'  => 'slider_pagination_section_start',
                'type'  => 'section_start',
                'label' => 'Product Pagination Settings:',
            ),
            array(
                'id'    => 'enable_main_product_pagination',
                'name'  => 'enable_main_product_pagination',
                'type'  => 'checkbox',
                'label' => 'Enable Main Product Pagination',
            ),
            array(
                'id'        => 'pagination_layout',
                'name'      => 'pagination_layout',
                'type'      => 'image_select',
                'label'     => 'Pagination Design View',
                'options'   => $twpgy_pagination_layout,
                'condition' => 'eapgy-pagination-layout-view twpgy-main-pagination-dependent',
            ),
            array(
                'id'      => 'main_product_pagination_visibility',
                'name'    => 'main_product_pagination_visibility',
                'type'    => 'select',
                'label'   => 'Pagination Visibility',
                'condition' => 'twpgy-main-pagination-dependent',
                'options' => array(
                    'pagination-always'  => 'Always',
                    'pagination-onhover' => 'Hover',
                ),
            ),
            array(
                'id'        => 'main_gallery_pagination_colors',
                'name'      => 'main_gallery_pagination_colors',
                'type'      => 'colors',
                'label'     => 'Pagination Background Color',
                'multiple'  => true,
                'fields'    => array(
                    array( 'name' => 'color',        'label' => 'Background' ),
                    array( 'name' => 'active_color', 'label' => 'Active Background' ),
                ),
                'condition' => 'eapgy-pagination-background-color twpgy-main-pagination-dependent',
            ),
            array(
                'id'        => 'pagination_progress_normal_color',
                'name'      => 'pagination_progress_normal_color',
                'type'      => 'colors',
                'label'     => 'Pagination Progress Color',
                'multiple'  => true,
                'fields'    => array(
                    array( 'name' => 'color',        'label' => 'Background' ),
                    array( 'name' => 'active_color', 'label' => 'Active Background' ),
                ),
                'condition' => 'eapgy-pagination-progress-color twpgy-main-pagination-dependent',
            ),
            array(
                'id'        => 'pagination_fraction_colors',
                'name'      => 'pagination_fraction_colors',
                'type'      => 'colors',
                'label'     => 'Pagination Fraction Color',
                'multiple'  => true,
                'fields'    => array(
                    array( 'name' => 'color', 'label' => 'Color' ),
                ),
                'condition' => 'eapgy-pagination-fraction-color twpgy-main-pagination-dependent',
            ),
            array(
                'id'        => 'main_gallery_pagination_text_colors',
                'name'      => 'main_gallery_pagination_text_colors',
                'type'      => 'colors',
                'label'     => 'Pagination Number Color',
                'multiple'  => true,
                'fields'    => array(
                    array( 'name' => 'text_color',        'label' => 'Color' ),
                    array( 'name' => 'active_text_color', 'label' => 'Active Color' ),
                ),
                'condition' => 'eapgy-pagination-number-color twpgy-main-pagination-dependent',
            ),
            array(
                'id'      => 'twpgy_bullet_position',
                'name'    => 'twpgy_bullet_position',
                'type'    => 'select',
                'label'   => 'Pagination Position',
                'condition' => 'twpgy-main-pagination-dependent',
                'default' => '',
                'options' => $twpgy_pagination_position,
            ),
        );

        return $settings_fields;
    }

    /**
     * Get thumbnail slider settings fields.
     *
     * Defines the configuration for the thumbnail navigation slider, including
     * spacing, image sizes, navigation visibility, and color styling.
     *
     * @since 1.0.0
     *
     * @return array Array of thumbnail slider settings fields.
     */
    public function twpgy_easy_woo_gallery_thumb_fields() {

        $twpgy_woo_gallery_settings_fields = array();

        $settings_fields = array(
            array(
              'id'    => 'slider_sections_start',
              'name'  => 'slider_sections_start',
              'type'  => 'section_start',
              'label' => 'Thumb Slider Settings:',
            ),
            array(
                'id'    => 'enable_thumbs_slider',
                'name'  => 'enable_thumbs_slider',
                'type'  => 'checkbox',
                'label' => 'Enable Slider',
            ),
            array(
                'id'    => 'thumbs_slider_mouse_wheel',
                'name'  => 'thumbs_slider_mouse_wheel',
                'type'  => 'checkbox',
                'label' => 'Mouse Wheel',
            ),
            array(
                'id'    => 'thumbs_slides_per_view',
                'name'  => 'thumbs_slides_per_view',
                'type'  => 'text',
                'label' => 'Slides Per View',
                'default' => '3'
            ),
            array(
                'id'    => 'eapgy_thumbs_slides_space',
                'name'  => 'eapgy_thumbs_slides_space',
                'type'  => 'dimensionsgap',
                'label' => 'Slides Gap',
                'desc'  => 'Set horizontal and vertical gap between slides.',
                'options' => array(
                    'horigap'  => array(
                        'label' => 'Horizontal Gap',
                        'icon'  => 'fa-arrows-left-right',
                        'unit'  => 'px',
                    ),
                    'vergap' => array(
                        'label' => 'Vertical Gap',
                        'icon'  => 'fa-arrows-up-down',
                        'unit'  => 'px',
                    ),
                ),
            ),

            array(
                'id'    => 'thumbs_slider_image_size',
                'name'  => 'thumbs_slider_image_size',
                'type'  => 'select',
                'label' => 'Thumbnail Size',
                'options' => twpgy_get_image_sizes_options_small( true, true ),
            ),
            array(
                'id'    => 'thumbs_slider_padding',
                'name'  => 'thumbs_slider_padding',
                'type'  => 'spacing',
                'label' => 'Padding',
                'desc'  => 'Enter number width unit. for ex: 10px.',
                'options' => array(
                    'type' => 'text',
                ),
                'selectors' => array(
                   '.twpgy-easy-woo-gallery-image-area.layout-thumbs_left .twpgy-thumb-slider-container,
                    .twpgy-easy-woo-gallery-image-area.layout-thumbs_right .twpgy-thumb-slider-container,
                    .twpgy-easy-woo-gallery-image-area.layout-thumbs_top .twpgy-thumb-slider-container,
                    .twpgy-easy-woo-gallery-image-area.layout-thumbs_bottom .twpgy-thumb-slider-container' => 'padding',
                )
            ),
            array(
                'id'    => 'thumbs_slider_margin',
                'name'  => 'thumbs_slider_margin',
                'type'  => 'spacing',
                'label' => 'Margin',
                'desc'  => 'Enter number width unit. for ex: 10px.',
                'options' => array(
                    'type' => 'text'
                ),
                'selectors' => array(
                    '.twpgy-easy-woo-gallery-image-area.layout-thumbs_left .twpgy-thumb-slider-container,
                    .twpgy-easy-woo-gallery-image-area.layout-thumbs_right .twpgy-thumb-slider-container,
                    .twpgy-easy-woo-gallery-image-area.layout-thumbs_top .twpgy-thumb-slider-container,
                    .twpgy-easy-woo-gallery-image-area.layout-thumbs_bottom .twpgy-thumb-slider-container' => 'margin',
                )
            ),
            array(
                'id'    => 'label_sections_end',
                'name'  => 'label_sections_end',
                'type'  => 'sub_section_end',
            ),
        );

        $twpgy_woo_gallery_settings_fields = $settings_fields;
        return $twpgy_woo_gallery_settings_fields;
    }

    /**
     * Get thumbnail navigation settings fields (Thumbnail Navigation inner tab).
     *
     * @since 1.0.0
     * @return array
     */
    public function twpgy_easy_woo_gallery_thumb_nav_fields() {

        $settings_fields = array(
            array(
                'id'    => 'thumb_nav_section_start',
                'name'  => 'thumb_nav_section_start',
                'type'  => 'section_start',
                'label' => 'Thumb Navigation Settings:',
            ),
            array(
                'id'    => 'enable_thumbs_nav',
                'name'  => 'enable_thumbs_nav',
                'type'  => 'checkbox',
                'label' => 'Enable Thumbnails Navigation',
            ),
            array(
                'id'    => 'thumbs_nav_visibility',
                'name'  => 'thumbs_nav_visibility',
                'type'  => 'select',
                'label' => 'Thumb Nav Visibility',
                'condition' => 'twpgy-thumbs-nav-dependent',
                'options' => array(
                  'always' => 'Always',
                  'onhover' => 'Hover',
                )
            ),
            array(
                'id'    => 'thumb_nav_colors',
                'name'  => 'thumb_nav_colors',
                'type'  => 'colors',
                'label' => 'Thumb Nav Color',
                'condition' => 'twpgy-thumbs-nav-dependent',
                'multiple' => true,
                'fields' => array(
                    array( 'name' => 'color', 'label' => 'Color' ),
                    array( 'name' => 'hover_color', 'label' => 'Hover Color' ),
                    array( 'name' => 'background_color', 'label' => 'Background' ),
                    array( 'name' => 'hover_background_color', 'label' => 'Hover Background' ),
                ),
            ),
            array(
                'id'      => 'thumb_nav_icon_size',
                'name'    => 'thumb_nav_icon_size',
                'type'    => 'slider',
                'label'   => 'Nav Icon Size (px)',
                'condition' => 'twpgy-thumbs-nav-dependent',
                'default' => 18,
                'min'     => 0,
                'max'     => 40,
                'step'    => 1,
                'unit'    => 'px',
            ),
            array(
                'id'    => 'thumb_nav_section_end',
                'name'  => 'thumb_nav_section_end',
                'type'  => 'sub_section_end',
            ),
        );

        return $settings_fields;
    }

    /**
     * Get lightbox and zoom settings fields.
     *
     * Returns all configuration fields related to the product gallery
     * lightbox and zoom features, including icon position, effects,
     * captions, counters, and close icon colors.
     *
     * @since 1.0.0
     *
     * @return array Array of lightbox and zoom settings fields.
     */
    public function twpgy_woo_gallery_lightbox_fields() {

        $twpgy_woo_gallery_settings_fields = array();

        $settings_fields = array(
            array(
              'id'    => 'slider_sections_start',
              'name'  => 'slider_sections_start',
              'type'  => 'section_start',
              'label' => 'Lightbox Settings:',
            ),
            array(
                'id'    => 'gallery_lightbox',
                'name'  => 'gallery_lightbox',
                'type'  => 'checkbox',
                'label' => 'Enable Lightbox',
            ),
            array(
                'id'    => 'lightbox_slide_effect',
                'name'  => 'lightbox_slide_effect',
                'type'  => 'select',
                'label' => 'Lightbox Slide Effect',
                'condition' => 'twpgy-lightbox-dependent',
                'options' => array(
                  'slide' => 'Slide',

                ),
            ),
            array(
                'id'    => 'lightbox_icon_position',
                'name'  => 'lightbox_icon_position',
                'type'  => 'select',
                'label' => 'Lightbox Icon Display Position',
                'condition' => 'twpgy-lightbox-dependent',
                'options' => array(
                  'top_right' => 'Top Right',
                  'top_left' => 'Top Left',
                  'bottom_right' => 'Bottom Right',
                  'bottom_left' => 'Bottom Left',
                  'middle' => 'Middle',

                )
            ),
            array(
                'id'    => 'lightbox_caption',
                'name'  => 'lightbox_caption',
                'type'  => 'checkbox',
                'label' => 'Enable Lightbox Caption',
                'condition' => 'twpgy-lightbox-dependent',
            ),
            array(
                'id'    => 'lightbox_counter',
                'name'  => 'lightbox_counter',
                'type'  => 'checkbox',
                'label' => 'Lightbox Image Counter',
                'condition' => 'twpgy-lightbox-dependent',
            ),
            array(
                'id'    => 'label_sections_end',
                'name'  => 'label_sections_end',
                'type'  => 'sub_section_end',
            ),
            array(
                'id'    => 'close_icon_colors',
                'name'  => 'close_icon_colors',
                'type'  => 'colors',
                'label' => 'Close Icon Color',
                'condition' => 'twpgy-lightbox-dependent',
                'multiple' => true,
                'fields' => array(
                    array( 'name' => 'color', 'label' => 'Color' ),
                    array( 'name' => 'hover_color', 'label' => 'Hover Color' ),
                    array( 'name' => 'background_color', 'label' => 'Background' ),
                    array( 'name' => 'hover_background_color', 'label' => 'Hover Background' ),
                )
            ),
           
            array(
                'id'    => 'slider_sections_end',
                'name'  => 'slider_sections_end',
                'type'  => 'sub_section_end',
            ),
        );

        $twpgy_woo_gallery_settings_fields = $settings_fields;
        return $twpgy_woo_gallery_settings_fields;

    }

    /**
     * Get gallery zoom settings fields.
     *
     * Defines configuration for the image zoom functionality, including zoom styles
     * (window or lens), lens shapes, colors, borders, and opacity settings.
     *
     * @since 1.0.0
     *
     * @return array Array of gallery zoom settings fields.
     */
    public function twpgy_woo_gallery_zoom_fields() {

        $twpgy_woo_gallery_settings_fields = array();

        $zoom_style = array(
            'default' => 'Default',
        );

        $twpgy_zoom_style_filter = apply_filters( 'twpgy_zoom_style_filter', $zoom_style );

        $settings_fields = array(
            array(
              'id'    => 'slider_sections_start',
              'name'  => 'slider_sections_start',
              'type'  => 'section_start',
              'label' => 'Zoom Settings:',
            ),
            array(
                'id'    => 'gallery_image_zoom',
                'name'  => 'gallery_image_zoom',
                'type'  => 'checkbox',
                'label' => 'Enable Image Zoom',
            ),
            array(
                'id'    => 'zoom_style',
                'name'  => 'zoom_style',
                'type'  => 'select',
                'label' => 'Zoom Style',
                'condition' => 'twpgy-zoom-dependent',
                'options' => $twpgy_zoom_style_filter,
            ),
            array(
                'id'    => 'zoom_sections_end',
                'name'  => 'zoom_sections_end',
                'type'  => 'sub_section_end',
            ),
        );

        $settings_fields = apply_filters( 'twpgy_zoom_settings_fields', $settings_fields );

        $twpgy_woo_gallery_settings_fields = $settings_fields;
        return $twpgy_woo_gallery_settings_fields;

    }

    /**
     * Get video gallery settings fields.
     *
     * Returns all configuration fields related to product gallery
     * video support, including play mode, icon styling, autoplay,
     * looping, aspect ratio, and playback behavior.
     *
     * @since 1.0.0
     *
     * @return array Array of video settings fields.
     */
    public function tapgy_woo_gallery_get_video_fields() {

        $twpgy_woo_gallery_settings_fields = array();

        $tapgy_icon_position = array(
            'middle'       => 'Middle',
        );

        $tapgy_icon_position = apply_filters( 'twpgy_video_icon_position', $tapgy_icon_position );

        $settings_fields = array(
            array(
                'id'    => 'label_sections_start',
                'name'  => 'label_sections_start',
                'type'  => 'section_start',
                'label' => 'Video Settings',
            ),
            array(
                'id'    => 'gallery_video',
                'name'  => 'gallery_video',
                'type'  => 'checkbox',
                'label' => 'Enable Product Gallery Video',
            ),
            array(
                'id'    => 'video_play_mode',
                'name'  => 'video_play_mode',
                'type'  => 'select',
                'label' => 'Video Play Mode',
                'options' => array(
                  'inline' => 'Inline',
                  'popup' => 'Popup',
                ),
                'condition' => 'twpgy-video-dependent',
            ),
            array(
                'id'    => 'video_play_icon_size',
                'name'  => 'video_play_icon_size',
                'type'  => 'text',
                'label' => 'Video Play Icon Size',
                'default' => '25px',
                'desc'  => 'Enter value with unit. Example: 85px',
                'selectors' => array(
                    '.twpgy-easy-woo-gallery-image-area' => '--twpgy-play-icon-size',
                ),
                'condition' => 'twpgy-video-dependent',
            ),
            array(
                'id'    => 'video_play_icon_colors',
                'name'  => 'video_play_icon_colors',
                'type'  => 'colors',
                'label' => 'Video Icon Color',
                'multiple' => true,
                'fields' => array(
                    array( 'name' => 'color', 'label' => 'Color' ),
                    array( 'name' => 'hover_color', 'label' => 'Hover Color' ),
                    array( 'name' => 'background_color', 'label' => 'Background' ),
                    array( 'name' => 'hover_background_color', 'label' => 'Hover Background' ),
                ),
                'selectors' => array(
                    '.twpgy-easy-woo-gallery-image-area .play-icon svg circle, .twpgy-easy-woo-gallery-image-area .themewant-product-gallery-preview-slider-container .play-icon svg circle' => array(
                        'fill' => 'background_color'
                    ),
                    '.twpgy-easy-woo-gallery-image-area .play-icon:hover svg circle, .twpgy-easy-woo-gallery-image-area .themewant-product-gallery-preview-slider-container .play-icon:hover svg circle' => array(
                        'fill' => 'hover_background_color'
                    ),
                    '.twpgy-easy-woo-gallery-image-area .play-icon svg path, .twpgy-easy-woo-gallery-image-area .themewant-product-gallery-preview-slider-container .play-icon svg path' => array(
                        'fill' => 'color'
                    ),
                    '.twpgy-easy-woo-gallery-image-area .play-icon:hover svg path, .twpgy-easy-woo-gallery-image-area .themewant-product-gallery-preview-slider-container .play-icon:hover svg path' => array(
                        'fill' => 'hover_color'
                    ),

                ),
                'condition' => 'twpgy-video-dependent',
            ),
            array(
                'id'    => 'video_play_icon_position',
                'name'  => 'video_play_icon_position',
                'type'  => 'select',
                'label' => 'Video Icon Position',
                'options' => $tapgy_icon_position,
                'default' => 'middle',
                'condition' => 'twpgy-video-dependent',
            ),
            array(
                'id'    => 'autoplay_video',
                'name'  => 'autoplay_video',
                'type'  => 'checkbox',
                'label' => 'Autoplay Video',
                'condition' => 'twpgy-video-dependent',
            ),
            array(
                'id'    => 'loop_video',
                'name'  => 'loop_video',
                'type'  => 'checkbox',
                'label' => 'Video Loop',
                'condition' => 'twpgy-video-dependent',
            ),
            array(
                'id'    => 'video_preloader',
                'name'  => 'video_preloader',
                'type'  => 'checkbox',
                'label' => 'Video Preloader',
                'condition' => 'twpgy-video-dependent',
            ),

        );

        $settings_fields = apply_filters( 'twpgy_video_settings_fields', $settings_fields );

        $twpgy_woo_gallery_settings_fields = $settings_fields;

        return $twpgy_woo_gallery_settings_fields;

    }

    /**
     * Get 360-degree view settings fields.
     *
     * This method defines the configuration fields for the 360-degree product gallery.
     * It includes settings for popup triggers, button positioning with custom offsets,
     * layout selection (Nav View vs Drag), autoplay speed, and navigation styling.
     *
     * @since 1.0.0
     *
     * @return array Array of 360-degree gallery settings fields.
     */
    public function twpgy_woo_gallery_get_360_degree_fields() {

        $twpgy_woo_gallery_settings_fields = array();

        $popup_button_position = array(
            'bottom-left'=>'Bottom Left',
        );

        $popup_button_position = apply_filters( 'twpgy_popup_button_position_filter', $popup_button_position );

        $popup_360degree_layout = array(
            'nav_view'=>'Nav View',
        );

        $popup_360degree_layout = apply_filters( 'twpgy_popup_360degree_layout_filter', $popup_360degree_layout );

        $settings_fields = array(
            array(
                'id'    => 'label_sections_start',
                'name'  => 'label_sections_start',
                'type'  => 'section_start',
                'label' => '360 Degree View Settings',
            ),
            array(
                'id'    => 'enable_360degree_gallery',
                'name'  => 'enable_360degree_gallery',
                'type'  => 'checkbox',
                'label' => 'Enable 360 Degree Popup',
            ),
            array(
                'id'    => 'twpgy_popup_button_position',
                'name'  => 'twpgy_popup_button_position',
                'type'  => 'select',
                'label' => 'Popup Button Position',
                'options' => $popup_button_position,
                'condition' => 'twpgy-360degree-dependent',
            ),
            // Top Offset
            array(
                'id'      => 'twpgy_popup_button_offset_top',
                'name'    => 'twpgy_popup_button_offset_top',
                'type'    => 'slider',
                'label'   => 'Top Offset (%)',
                'default' => 10,
                'min'     => 0,
                'max'     => 100,
                'step'    => 1,
                'unit'    => '%',
                'offset_type' => 'top',
                'condition' => 'twpgy-360degree-dependent',
            ),

            // Right Offset
            array(
                'id'      => 'twpgy_popup_button_offset_right',
                'name'    => 'twpgy_popup_button_offset_right',
                'type'    => 'slider',
                'label'   => 'Right Offset (%)',
                'default' => 10,
                'min'     => 0,
                'max'     => 100,
                'step'    => 1,
                'unit'    => '%',
                'offset_type' => 'right',
                'condition' => 'twpgy-360degree-dependent',
            ),

            // Bottom Offset
            array(
                'id'      => 'twpgy_popup_button_offset_bottom',
                'name'    => 'twpgy_popup_button_offset_bottom',
                'type'    => 'slider',
                'label'   => 'Bottom Offset (%)',
                'default' => 10,
                'min'     => 0,
                'max'     => 100,
                'step'    => 1,
                'unit'    => '%',
                'offset_type' => 'bottom',
                'condition' => 'twpgy-360degree-dependent',
            ),

            // Left Offset
            array(
                'id'      => 'twpgy_popup_button_offset_left',
                'name'    => 'twpgy_popup_button_offset_left',
                'type'    => 'slider',
                'label'   => 'Left Offset (%)',
                'default' => 10,
                'min'     => 0,
                'max'     => 100,
                'step'    => 1,
                'unit'    => '%',
                'offset_type' => 'left',
                'condition' => 'twpgy-360degree-dependent',
            ),
             array(
                'id'    => 'view360degree_layout',
                'name'  => 'view360degree_layout',
                'type'  => 'select',
                'label' => '360Degree Layout',
                'options' => $popup_360degree_layout,
                'condition' => 'twpgy-360degree-dependent',
            ),
            array(
                'id'    => 'popup_360degree_width',
                'name'  => 'popup_360degree_width',
                'type'  => 'text',
                'label' => 'Popup Content Width',
                'desc'  => 'Enter number width unit. for ex: 600px.',
                'selectors' => array(
                    '.eapgy-360-popup-content' => 'max-width'
                ),
                'condition' => 'twpgy-360degree-dependent',
            ),
            array(
                'id'    => 'popup_360degree_height',
                'name'  => 'popup_360degree_height',
                'type'  => 'text',
                'label' => 'Popup Content Height',
                'desc'  => 'Enter height with unit (ex: 400px, 60%).',
                'selectors' => array(
                    '.eapgy-360-popup-content' => 'max-height'
                ),
                'condition' => 'twpgy-360degree-dependent',
            ),
        );

        $settings_fields = apply_filters( 'twpgy_360_degree_settings_field_filter', $settings_fields );

        $twpgy_woo_gallery_settings_fields = $settings_fields;
        return $twpgy_woo_gallery_settings_fields;

    }

    /**
     * Get all settings fields for the gallery.
     * * This is the master method that aggregates all settings fields by merging 
     * various configuration arrays including general settings, slider, lightbox, 
     * video, 360-degree view, thumbnails, and zoom settings.
     *
     * @since 1.0.0
     *
     * @return array Combined array of all available settings fields.
     */
    public function twpgy_get_all_settings_fields(){

        $twpgy_woo_gallery_get_settings_fields     = $this->twpgy_woo_gallery_get_settings_fields();
        $twpgy_easy_woo_gallery_slider_fields      = $this->twpgy_easy_woo_gallery_slider_fields();
        $twpgy_woo_gallery_lightbox_fields         = $this->twpgy_woo_gallery_lightbox_fields();
        $tapgy_woo_gallery_get_video_fields        = $this->tapgy_woo_gallery_get_video_fields();
        $twpgy_woo_gallery_get_360degree_fields    = $this->twpgy_woo_gallery_get_360_degree_fields();
        $twpgy_easy_woo_gallery_thumb_fields       = $this->twpgy_easy_woo_gallery_thumb_fields();
        $twpgy_easy_woo_gallery_thumb_nav_fields   = $this->twpgy_easy_woo_gallery_thumb_nav_fields();
        $twpgy_woo_gallery_zoom_fields             = $this->twpgy_woo_gallery_zoom_fields();

        $all_settings = array_merge(
            $twpgy_woo_gallery_get_settings_fields,
            $twpgy_easy_woo_gallery_slider_fields,
            $twpgy_woo_gallery_lightbox_fields,
            $tapgy_woo_gallery_get_video_fields,
            $twpgy_woo_gallery_get_360degree_fields,
            $twpgy_easy_woo_gallery_thumb_fields,
            $twpgy_easy_woo_gallery_thumb_nav_fields,
            $twpgy_woo_gallery_zoom_fields,
        );

        return $all_settings;
    }
}