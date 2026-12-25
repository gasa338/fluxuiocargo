<?php
/**
 * CPT VOZILO (fc_vozilo) – vozni park firme (Moj nalog → Vozni park). Nije javan.
 *
 *   post_title   registracija (ili opis vozila)
 *   post_parent  — (firma je u meta _fc_company_id)
 *   taksonomije  fc_tip_vozila, fc_nadogradnja (po jedan termin)
 *   meta         spisak u fc_vozilo_polja()
 *
 * Funkcije: fc_save_vehicle( $data, $id ), fc_get_vehicle( $id ), fc_get_company_vehicles( $company_id ),
 *           fc_delete_vehicle( $id ), fc_vehicle_label( $v )
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Meta polja vozila.
 *
 * @return array
 */
function fc_vozilo_polja() {
	return array(
		'_fc_company_id' => array( 'label' => __( 'Firma (ID)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => __( 'Vozilo', 'fluxiocargo' ) ),
		'_fc_plate'      => array( 'label' => __( 'Registracija', 'fluxiocargo' ), 'type' => 'text', 'grupa' => __( 'Vozilo', 'fluxiocargo' ) ),
		'_fc_capacity_t' => array( 'label' => __( 'Nosivost (t)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => __( 'Kapacitet', 'fluxiocargo' ) ),
		'_fc_length_m'   => array( 'label' => __( 'Dužina (m)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => __( 'Kapacitet', 'fluxiocargo' ) ),
		'_fc_height_m'   => array( 'label' => __( 'Visina (m)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => __( 'Kapacitet', 'fluxiocargo' ) ),
		'_fc_volume_m3'  => array( 'label' => __( 'Zapremina (m³)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => __( 'Kapacitet', 'fluxiocargo' ) ),
		'_fc_pallets'    => array( 'label' => __( 'Broj paleta', 'fluxiocargo' ), 'type' => 'number', 'grupa' => __( 'Kapacitet', 'fluxiocargo' ) ),
		'_fc_adr'        => array( 'label' => 'ADR', 'type' => 'checkbox', 'grupa' => __( 'Kapacitet', 'fluxiocargo' ) ),
		'_fc_notes'      => array( 'label' => __( 'Napomena', 'fluxiocargo' ), 'type' => 'textarea', 'grupa' => __( 'Kapacitet', 'fluxiocargo' ) ),
	);
}

add_action(
	'init',
	function () {
		register_post_type(
			'fc_vozilo',
			array(
				'labels'       => array(
					'name'          => __( 'Vozni park', 'fluxiocargo' ),
					'singular_name' => __( 'Vozilo', 'fluxiocargo' ),
					'menu_name'     => __( 'Vozni park', 'fluxiocargo' ),
					'all_items'     => __( 'Vozni park', 'fluxiocargo' ),
					'add_new_item'  => __( 'Novo vozilo', 'fluxiocargo' ),
					'edit_item'     => __( 'Izmena vozila', 'fluxiocargo' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => 'fc-companies',
				'supports'     => array( 'title', 'author' ),
			)
		);
		fc_meta_registruj( 'fc_vozilo', fc_vozilo_polja() );
	}
);

add_action(
	'add_meta_boxes_fc_vozilo',
	function () {
		add_meta_box( 'fc_vozilo_podaci', __( 'Podaci vozila', 'fluxiocargo' ), fn( $post ) => fc_meta_box( $post, fc_vozilo_polja() ), 'fc_vozilo', 'normal', 'high' );
	}
);
add_action( 'save_post_fc_vozilo', fn( $id ) => fc_meta_sacuvaj( $id, fc_vozilo_polja() ) );

/**
 * Vozilo kao objekat (id, company_id, plate, vehicle_type_id, trailer_type_id, capacity_t, …).
 *
 * @param int|WP_Post $id Vozilo.
 * @return object|null
 */
function fc_get_vehicle( $id ) {
	$post = get_post( $id );
	if ( ! $post || 'fc_vozilo' !== $post->post_type || 'trash' === $post->post_status ) {
		return null;
	}
	$m       = fc_meta_sve( $post->ID );
	$vozilo  = wp_get_object_terms( $post->ID, 'fc_tip_vozila', array( 'fields' => 'ids' ) );
	$nadgr   = wp_get_object_terms( $post->ID, 'fc_nadogradnja', array( 'fields' => 'ids' ) );
	return (object) array(
		'id'              => (int) $post->ID,
		'company_id'      => (int) ( $m['company_id'] ?? 0 ),
		'plate'           => (string) ( $m['plate'] ?? $post->post_title ),
		'vehicle_type_id' => is_wp_error( $vozilo ) || ! $vozilo ? 0 : (int) $vozilo[0],
		'trailer_type_id' => is_wp_error( $nadgr ) || ! $nadgr ? 0 : (int) $nadgr[0],
		'capacity_t'      => (float) ( $m['capacity_t'] ?? 0 ),
		'length_m'        => (float) ( $m['length_m'] ?? 0 ),
		'height_m'        => (float) ( $m['height_m'] ?? 0 ),
		'volume_m3'       => (float) ( $m['volume_m3'] ?? 0 ),
		'pallets'         => (int) ( $m['pallets'] ?? 0 ),
		'adr'             => (int) ( $m['adr'] ?? 0 ),
		'notes'           => (string) ( $m['notes'] ?? '' ),
		'active'          => 'publish' === $post->post_status ? 1 : 0,
		'created_at'      => $post->post_date,
	);
}

/**
 * Vozila firme (najnovija prva).
 *
 * @param int $company_id Firma.
 * @return object[]
 */
function fc_get_company_vehicles( $company_id ) {
	if ( ! $company_id ) {
		return array();
	}
	$ids = get_posts(
		array(
			'post_type'      => 'fc_vozilo',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => '_fc_company_id', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => (int) $company_id, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	return array_values( array_filter( array_map( 'fc_get_vehicle', $ids ) ) );
}

/**
 * Čuva vozilo (novo ili izmena).
 *
 * @param array $data Podaci (company_id, plate, vehicle_type_id, trailer_type_id, capacity_t …).
 * @param int   $id   ID za izmenu.
 * @return int
 */
function fc_save_vehicle( $data, $id = 0 ) {
	$plate   = strtoupper( sanitize_text_field( $data['plate'] ?? '' ) );
	$postarr = array(
		'post_type'   => 'fc_vozilo',
		'post_status' => 'publish',
		'post_title'  => $plate ? $plate : __( 'Vozilo', 'fluxiocargo' ),
	);
	if ( $id ) {
		$postarr['ID'] = (int) $id;
		wp_update_post( wp_slash( $postarr ) );
	} else {
		$postarr['post_author'] = get_current_user_id();
		$id                     = (int) wp_insert_post( wp_slash( $postarr ) );
		update_post_meta( $id, '_fc_company_id', absint( $data['company_id'] ?? 0 ) );
	}
	fc_meta_upisi(
		$id,
		array(
			'plate'      => $plate,
			'capacity_t' => fc_num( $data['capacity_t'] ?? 0 ),
			'length_m'   => fc_num( $data['length_m'] ?? 0 ),
			'height_m'   => fc_num( $data['height_m'] ?? 0 ),
			'volume_m3'  => fc_num( $data['volume_m3'] ?? 0 ),
			'pallets'    => absint( $data['pallets'] ?? 0 ),
			'adr'        => empty( $data['adr'] ) ? 0 : 1,
			'notes'      => sanitize_text_field( $data['notes'] ?? '' ),
		)
	);
	wp_set_object_terms( $id, array_filter( array( absint( $data['vehicle_type_id'] ?? 0 ) ) ), 'fc_tip_vozila' );
	wp_set_object_terms( $id, array_filter( array( absint( $data['trailer_type_id'] ?? 0 ) ) ), 'fc_nadogradnja' );
	do_action( 'fc_vehicle_saved', $id, $data );
	return $id;
}

/**
 * Briše vozilo (u otpad).
 *
 * @param int $id Vozilo.
 */
function fc_delete_vehicle( $id ) {
	wp_trash_post( (int) $id );
	do_action( 'fc_vehicle_deleted', (int) $id );
}

/**
 * Kratak opis vozila: "NS-123-AB · Šleper · Cerada · 24t".
 *
 * @param object $v Vozilo.
 * @return string
 */
function fc_vehicle_label( $v ) {
	return implode(
		' · ',
		array_filter(
			array(
				$v->plate,
				fc_lookup_name( $v->vehicle_type_id ),
				fc_lookup_name( $v->trailer_type_id ),
				(float) $v->capacity_t ? fc_format_num( $v->capacity_t ) . 't' : '',
			)
		)
	);
}
