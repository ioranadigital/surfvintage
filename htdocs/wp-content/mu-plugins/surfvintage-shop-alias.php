<?php
/**
 * Plugin Name: SurfVintage - Alias /en/shop/ y texto bilingue de la Tienda
 * Description: La pagina de Tienda de WooCommerce vive en /shop/ (misma base para ambos idiomas, sin addon de pago Polylang-WooCommerce). Este alias hace que /en/shop/ muestre el mismo archivo de productos. El titulo de la pagina (post 18) se guarda como "Tienda" (idioma por defecto); este filtro lo muestra como "Shop" cuando la version activa es inglesa (breadcrumbs, H1, <title>), sin tocar el texto en espanol.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SV_SHOP_PAGE_ID', 18 );

add_action( 'init', function () {
	add_rewrite_rule( '^en/shop/?$', 'index.php?post_type=product&lang=en', 'top' );
} );

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'lang';
	return $vars;
} );

add_filter( 'the_title', function ( $title, $post_id = null ) {
	$id = $post_id ?: get_the_ID();
	if ( (int) $id === SV_SHOP_PAGE_ID && function_exists( 'pll_current_language' ) && 'en' === pll_current_language() ) {
		return 'Shop';
	}
	return $title;
}, 10, 2 );
