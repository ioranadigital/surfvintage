<?php

/*** Child Theme Function  ***/
function weiboo_theme_enqueue_scripts() {
	// get_stylesheet_uri() (used by the parent theme for the 'weiboo-style'
	// handle) resolves to THIS child theme's style.css, so the parent's own
	// wp-content/themes/weiboo/style.css (1500+ lines of base rules, e.g. the
	// ".sticky_form { display: none }" that hides the search overlay by
	// default) never loads on its own. Load it explicitly as a dependency.
	wp_enqueue_style( 'weiboo-parent-style', get_template_directory_uri() . '/style.css', array(), wp_get_theme( get_template() )->get( 'Version' ) );

	$child_style_path = get_stylesheet_directory() . '/style.css';
	wp_register_style( 'childstyle', get_stylesheet_directory_uri() . '/style.css', array( 'weiboo-parent-style' ), file_exists( $child_style_path ) ? filemtime( $child_style_path ) : false );
	wp_enqueue_style( 'childstyle' );
}
add_action('wp_enqueue_scripts', 'weiboo_theme_enqueue_scripts', 11);

/**
 * The theme's wishlist-button template calls (e.g. content-shop-thumb.php)
 * pass an old Font-Awesome-style icon slug ('fa-heart-o'). YITH WCWL 4.x's
 * icon loader only recognizes its own SVG filenames (heart-outline, heart,
 * etc. under assets/images/icons/), so that slug matches no file and the
 * rendered icon HTML ends up empty (a blank white circle, no heart at all).
 *
 * Note: filtering 'yith_wcwl_add_to_wishlist_params' doesn't work here -
 * YITH_WCWL_Add_To_Wishlist_Button::get_legacy_php_template_render_data()
 * calls that filter and then immediately overwrites $data['icon'] via
 * array_merge( $data, $this->get_icons_html() ), discarding any override.
 * 'yith_wcwl_add_to_wishlist_icon_html' fires inside get_icons_html() itself,
 * on the final (here: empty) icon HTML string, so it isn't clobbered after.
 */
add_filter( 'yith_wcwl_add_to_wishlist_icon_html', 'surfvintage_fix_wishlist_icon_html', 10, 1 );
function surfvintage_fix_wishlist_icon_html( $icon_html ) {
	return empty( $icon_html ) ? yith_wcwl_get_icon( 'heart-outline' ) : $icon_html;
}

/**
 * The parent theme's main.js hardcodes English tooltip text ("Quick View",
 * "Add to Wishlist") for the product-card icons, set 4s after window load.
 * Re-apply the same tooltips ~300ms later using Polylang's current language,
 * so ES pages show "Vista Rápida" / "Añadir Favoritos" instead.
 */
add_action( 'wp_enqueue_scripts', 'surfvintage_wishlist_tooltip_i18n', 20 );
function surfvintage_wishlist_tooltip_i18n() {
	$is_es = function_exists( 'pll_current_language' ) && 'es' === pll_current_language();

	$quick_view_text   = $is_es ? 'Vista Rápida' : 'Quick View';
	$add_wishlist_text = $is_es ? 'Añadir Favoritos' : 'Add to Wishlist';

	$js = <<<JS
jQuery(window).on('load', function () {
	setTimeout(function () {
		var texts = {
			quickView: %s,
			addWishlist: %s
		};

		function retitle(selector, text) {
			jQuery(selector).each(function () {
				var el = this;
				if (window.bootstrap && bootstrap.Tooltip) {
					var inst = bootstrap.Tooltip.getInstance(el);
					if (inst) {
						inst.dispose();
					}
				}
				jQuery(el).attr({
					'data-bs-toggle': 'tooltip',
					'data-bs-title': text,
					'title': text,
					'data-bs-original-title': text
				});
				if (window.bootstrap && bootstrap.Tooltip) {
					new bootstrap.Tooltip(el);
				}
			});
		}

		retitle('.yith-wcqv-button', texts.quickView);
		retitle('.yith-wcwl-add-button .add_to_wishlist', texts.addWishlist);

		// "Already in wishlist" state: reuse its own data-title (already
		// localized via the YITH text options) as a real tooltip.
		jQuery('.yith-wcwl-wishlistaddedbrowse a[data-title]').each(function () {
			retitle(this, jQuery(this).attr('data-title'));
		});
	}, 4300);
});
JS;

	$js = sprintf( $js, wp_json_encode( $quick_view_text ), wp_json_encode( $add_wishlist_text ) );

	wp_add_inline_script( 'weiboo-main', $js, 'after' );
}

/**
 * Replace the "Top Menu" (header language dropdown) with a dynamic Polylang
 * switcher. The header widget renders this menu by slug ("top-menu"); instead
 * of the static demo items, build one item per active Polylang language,
 * pointing at the translation of the page actually being viewed.
 */
add_filter( 'wp_nav_menu_objects', 'surfvintage_pll_top_menu_switcher', 10, 2 );
function surfvintage_pll_top_menu_switcher( $items, $args ) {
	$menu_slug = is_object( $args->menu ) ? ( $args->menu->slug ?? '' ) : (string) $args->menu;
	if ( 'top-menu' !== $menu_slug || ! function_exists( 'pll_the_languages' ) ) {
		return $items;
	}

	$languages = pll_the_languages( array( 'raw' => true ) );
	if ( empty( $languages ) ) {
		return $items;
	}

	$current = null;
	foreach ( $languages as $lang ) {
		if ( ! empty( $lang['current_lang'] ) ) {
			$current = $lang;
		}
	}
	if ( ! $current ) {
		$current = reset( $languages );
	}

	$base_id   = 900000;
	$new_items = array();

	$parent                        = new stdClass();
	$parent->ID                    = $base_id;
	$parent->db_id                 = $base_id;
	$parent->menu_item_parent      = 0;
	$parent->object_id             = $base_id;
	$parent->object                = 'custom';
	$parent->type                  = 'custom';
	$parent->type_label            = 'Custom Link';
	$parent->title                 = $current['name'];
	$parent->url                   = '#';
	$parent->target                = '';
	$parent->attr_title            = '';
	$parent->description           = '';
	$parent->classes                = array( 'menu-item', 'menu-item-type-custom', 'menu-item-object-custom', 'menu-item-has-children' );
	$parent->xfn                   = '';
	$parent->current                = false;
	$parent->current_item_ancestor  = false;
	$parent->current_item_parent    = false;
	$new_items[]                   = $parent;

	$i = 1;
	foreach ( $languages as $lang ) {
		$is_current           = ! empty( $lang['current_lang'] );
		$item                  = new stdClass();
		$item->ID              = $base_id + $i;
		$item->db_id           = $base_id + $i;
		$item->menu_item_parent = $base_id;
		$item->object_id       = $base_id + $i;
		$item->object          = 'custom';
		$item->type            = 'custom';
		$item->type_label      = 'Custom Link';
		$item->title           = $lang['name'];
		$item->url             = $lang['url'];
		$item->target          = '';
		$item->attr_title      = '';
		$item->description     = '';
		$item->classes         = array( 'menu-item', 'menu-item-type-custom', 'menu-item-object-custom' );
		if ( $is_current ) {
			$item->classes[] = 'current-menu-item';
			$item->classes[] = 'current_page_item';
		}
		$item->xfn                   = '';
		$item->current                = $is_current;
		$item->current_item_ancestor  = false;
		$item->current_item_parent    = false;
		$new_items[]                  = $item;
		++$i;
	}

	return $new_items;
}
