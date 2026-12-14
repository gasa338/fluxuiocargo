<?php
/**
 * Vozni park - kamioni/prikolice firme ili vozača (tabela fc_vehicles).
 * Vozilo iz voznog parka se može izabrati pri objavi slobodnog kamiona
 * (podaci se tada automatski popunjavaju).
 *
 * Funkcije:
 *   fc_save_vehicle( $data, $id = 0 )     dodaje/menja vozilo, vraća ID
 *   fc_get_vehicle( $id )
 *   fc_get_company_vehicles( $company_id )
 *   fc_delete_vehicle( $id )
 *
 * Forme: admin-post.php?action=fc_vehicle_save | fc_vehicle_delete
 * Hookovi: fc_vehicle_saved ( $id, $data ), fc_vehicle_deleted ( $id )
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Dodaje ili menja vozilo.
 *
 * @param array $data Podaci vozila.
 * @param int   $id   ID za izmenu (0 = novo).
 * @return int
 */
function fc_save_vehicle( $data, $id = 0 ) {
	global $wpdb;
	$clean = array(
		'company_id'      => absint( $data['company_id'] ?? 0 ),
		'plate'           => strtoupper( sanitize_text_field( $data['plate'] ?? '' ) ),
		'vehicle_type_id' => absint( $data['vehicle_type_id'] ?? 0 ),
		'trailer_type_id' => absint( $data['trailer_type_id'] ?? 0 ),
		'capacity_t'      => fc_num( $data['capacity_t'] ?? 0 ),
		'length_m'        => fc_num( $data['length_m'] ?? 0 ),
		'height_m'        => fc_num( $data['height_m'] ?? 0 ),
		'volume_m3'       => fc_num( $data['volume_m3'] ?? 0 ),
		'pallets'         => absint( $data['pallets'] ?? 0 ),
		'adr'             => empty( $data['adr'] ) ? 0 : 1,
		'notes'           => sanitize_text_field( $data['notes'] ?? '' ),
	);

	if ( $id ) {
		unset( $clean['company_id'] ); // Vozilo ne menja firmu.
		$wpdb->update( fc_table( 'vehicles' ), $clean, array( 'id' => (int) $id ) );
	} else {
		$clean['created_at'] = current_time( 'mysql' );
		$wpdb->insert( fc_table( 'vehicles' ), $clean );
		$id = (int) $wpdb->insert_id;
	}

	do_action( 'fc_vehicle_saved', $id, $clean );
	return $id;
}

/**
 * Vozilo po ID-u.
 *
 * @param int $id ID.
 * @return object|null
 */
function fc_get_vehicle( $id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . fc_table( 'vehicles' ) . ' WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/**
 * Sva aktivna vozila firme.
 *
 * @param int $company_id Firma.
 * @return array
 */
function fc_get_company_vehicles( $company_id ) {
	global $wpdb;
	return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . fc_table( 'vehicles' ) . ' WHERE company_id = %d AND active = 1 ORDER BY id DESC', $company_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/**
 * Briše vozilo.
 *
 * @param int $id ID.
 */
function fc_delete_vehicle( $id ) {
	global $wpdb;
	$wpdb->delete( fc_table( 'vehicles' ), array( 'id' => (int) $id ) );
	do_action( 'fc_vehicle_deleted', (int) $id );
}

/**
 * Kratak opis vozila za prikaz (npr. "BG123AA · Šleper · Cerada · 24t").
 *
 * @param object $v Vozilo.
 * @return string
 */
function fc_vehicle_label( $v ) {
	$parts = array_filter(
		array(
			$v->plate,
			fc_lookup_name( $v->vehicle_type_id ),
			fc_lookup_name( $v->trailer_type_id ),
			(float) $v->capacity_t ? fc_format_num( $v->capacity_t ) . 't' : '',
		)
	);
	return implode( ' · ', $parts );
}

add_action( 'admin_post_fc_vehicle_save', 'fc_handle_vehicle_save' );

/**
 * Forma: dodavanje/izmena vozila.
 */
function fc_handle_vehicle_save() {
	$back = fc_dashboard_url( 'vehicles' );
	fc_verify_dashboard_request( 'fc_vehicle_save', false, $back );

	$company_id = fc_get_user_company_id();
	$id         = absint( $_POST['id'] ?? 0 );
	$raw        = wp_unslash( $_POST );

	if ( $id ) {
		$vehicle = fc_get_vehicle( $id );
		if ( ! $vehicle || (int) $vehicle->company_id !== $company_id ) {
			fc_redirect( $back, 'no_access' );
		}
	}
	if ( empty( $raw['vehicle_type_id'] ) ) {
		fc_redirect( $back, 'required_fields' );
	}

	$raw['company_id'] = $company_id;
	fc_save_vehicle( $raw, $id );
	fc_redirect( $back, 'vehicle_saved' );
}

add_action( 'admin_post_fc_vehicle_delete', 'fc_handle_vehicle_delete' );

/**
 * Forma: brisanje vozila.
 */
function fc_handle_vehicle_delete() {
	$back = fc_dashboard_url( 'vehicles' );
	fc_verify_dashboard_request( 'fc_vehicle_delete', false, $back );

	$vehicle = fc_get_vehicle( absint( $_POST['id'] ?? 0 ) );
	if ( ! $vehicle || (int) $vehicle->company_id !== fc_get_user_company_id() ) {
		fc_redirect( $back, 'no_access' );
	}
	fc_delete_vehicle( $vehicle->id );
	fc_redirect( $back, 'vehicle_deleted' );
}
