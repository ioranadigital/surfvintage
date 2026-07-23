<?php
/**
 * Plugin Name: SurfVintage - Campos de Producto Segunda Mano
 * Description: Meta-campos de medidas exactas y régimen fiscal para piezas únicas de segunda mano, más valores por defecto de inventario (stock=1, vendido individualmente). No usa taxonomías: son datos no filtrables (medidas continuas, dato legal/contable).
 * Author: SurfVintage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SV_TAX_REGIMES', array(
	'rebu'         => 'REBU (Régimen Especial de Bienes Usados)',
	'iva_general'  => 'IVA General (desglosado)',
	'exento'       => 'Exento de IVA',
) );

add_filter( 'woocommerce_product_data_tabs', function ( $tabs ) {
	$tabs['segunda_mano'] = array(
		'label'    => __( 'Segunda Mano', 'surfvintage' ),
		'target'   => 'sv_segunda_mano_data',
		'class'    => array(),
		'priority' => 25,
	);
	return $tabs;
} );

add_action( 'woocommerce_product_data_panels', function () {
	global $post;
	?>
	<div id="sv_segunda_mano_data" class="panel woocommerce_options_panel">
		<div class="options_group">
			<p class="form-field"><strong><?php esc_html_e( 'Medidas exactas de la pieza (cm)', 'surfvintage' ); ?></strong></p>
			<?php
			woocommerce_wp_text_input( array(
				'id'                => '_measurement_chest',
				'label'             => __( 'Pecho (cm)', 'surfvintage' ),
				'type'              => 'number',
				'custom_attributes' => array( 'step' => '0.5', 'min' => '0' ),
			) );
			woocommerce_wp_text_input( array(
				'id'                => '_measurement_length',
				'label'             => __( 'Largo (cm)', 'surfvintage' ),
				'type'              => 'number',
				'custom_attributes' => array( 'step' => '0.5', 'min' => '0' ),
			) );
			woocommerce_wp_text_input( array(
				'id'                => '_measurement_sleeve',
				'label'             => __( 'Manga (cm)', 'surfvintage' ),
				'type'              => 'number',
				'custom_attributes' => array( 'step' => '0.5', 'min' => '0' ),
			) );
			woocommerce_wp_textarea_input( array(
				'id'          => '_measurement_other',
				'label'       => __( 'Otras medidas', 'surfvintage' ),
				'desc_tip'    => true,
				'description' => __( 'Para prendas donde pecho/largo/manga no aplican: cintura, tiro, contorno, etc.', 'surfvintage' ),
			) );
			?>
		</div>
		<div class="options_group">
			<?php
			woocommerce_wp_select( array(
				'id'          => '_tax_regime',
				'label'       => __( 'Régimen fiscal', 'surfvintage' ),
				'options'     => array( '' => __( '— Selecciona —', 'surfvintage' ) ) + SV_TAX_REGIMES,
				'desc_tip'    => true,
				'description' => __( 'Determina cómo se factura la pieza. Consultar con gestoría ante cualquier duda: REBU no desglosa IVA en factura.', 'surfvintage' ),
			) );
			?>
		</div>
	</div>
	<?php
} );

add_action( 'woocommerce_process_product_meta', function ( $post_id ) {
	$fields = array( '_measurement_chest', '_measurement_length', '_measurement_sleeve' );
	foreach ( $fields as $field ) {
		if ( isset( $_POST[ $field ] ) && $_POST[ $field ] !== '' ) {
			update_post_meta( $post_id, $field, wc_format_decimal( wp_unslash( $_POST[ $field ] ) ) );
		} else {
			delete_post_meta( $post_id, $field );
		}
	}

	if ( isset( $_POST['_measurement_other'] ) ) {
		update_post_meta( $post_id, '_measurement_other', sanitize_textarea_field( wp_unslash( $_POST['_measurement_other'] ) ) );
	}

	if ( isset( $_POST['_tax_regime'] ) && array_key_exists( $_POST['_tax_regime'], SV_TAX_REGIMES ) ) {
		update_post_meta( $post_id, '_tax_regime', sanitize_key( wp_unslash( $_POST['_tax_regime'] ) ) );
	} else {
		delete_post_meta( $post_id, '_tax_regime' );
	}
} );

foreach ( array( '_measurement_chest', '_measurement_length', '_measurement_sleeve', '_measurement_other', '_tax_regime' ) as $meta_key ) {
	register_post_meta( 'product', $meta_key, array(
		'single'            => true,
		'type'              => 'string',
		'show_in_rest'      => true,
		'auth_callback'     => function () {
			return current_user_can( 'edit_products' );
		},
	) );
}

/**
 * Precarga stock=1 y "vendido individualmente" en productos nuevos que aún no
 * tienen meta guardada. No escribe en BD hasta que se guarda el producto:
 * solo cambia lo que ve el editor al abrir "Añadir producto".
 */
add_filter( 'default_post_metadata', function ( $value, $object_id, $meta_key, $single, $meta_type ) {
	if ( 'post' !== $meta_type ) {
		return $value;
	}
	if ( ! in_array( $meta_key, array( '_manage_stock', '_stock', '_sold_individually', '_stock_status' ), true ) ) {
		return $value;
	}
	if ( 'product' !== get_post_field( 'post_type', $object_id ) ) {
		return $value;
	}

	switch ( $meta_key ) {
		case '_manage_stock':
			return $single ? 'yes' : array( 'yes' );
		case '_stock':
			return $single ? '1' : array( '1' );
		case '_sold_individually':
			return $single ? 'yes' : array( 'yes' );
		case '_stock_status':
			return $single ? 'instock' : array( 'instock' );
	}

	return $value;
}, 10, 5 );
