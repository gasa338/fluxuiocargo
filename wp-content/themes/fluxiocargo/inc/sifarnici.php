<?php
/**
 * Šifarnici (lookups) - tipovi vozila, nadgradnje/prikolice, tipovi skladišta.
 * Svi su u jednoj tabeli wp_fc_lookups, razdvojeni kolonom group_key.
 * Administracija: Berza > Šifarnici (inc/admin/lookups.php).
 *
 * Funkcije:
 *   fc_lookup_groups()                 lista grupa (ključ => naziv)
 *   fc_get_lookups( $group )           [id => naziv] za grupu (samo aktivni)
 *   fc_lookup_name( $id )              naziv po ID-u
 *   fc_lookup_names( $ids )            nazivi za više ID-eva, spojeni zarezom
 *   fc_insert_lookup / fc_update_lookup / fc_delete_lookup
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Grupe šifarnika.
 *
 * @return array
 */
function fc_lookup_groups() {
	return apply_filters(
		'fc_lookup_groups',
		array(
			'vehicle_type'   => __( 'Tip vozila', 'fluxiocargo' ),
			'trailer_type'   => __( 'Nadgradnja / prikolica', 'fluxiocargo' ),
			'warehouse_type' => __( 'Tip skladišta', 'fluxiocargo' ),
			'service_type'   => __( 'Tip usluge', 'fluxiocargo' ),
		)
	);
}

/**
 * Svi redovi šifarnika (keširano u toku jednog zahteva).
 *
 * @param bool $refresh Ponovo učitaj iz baze.
 * @return array id => object
 */
function fc_all_lookups( $refresh = false ) {
	static $rows = null;
	if ( null === $rows || $refresh ) {
		global $wpdb;
		$rows = array();
		$res  = $wpdb->get_results( 'SELECT * FROM ' . fc_table( 'lookups' ) . ' ORDER BY group_key, sort, name' ); // phpcs:ignore WordPress.DB.PreparedSQL
		foreach ( (array) $res as $row ) {
			$rows[ (int) $row->id ] = $row;
		}
	}
	return $rows;
}

/**
 * Šifarnik za jednu grupu kao [id => naziv].
 *
 * @param string $group       Ključ grupe.
 * @param bool   $active_only Samo aktivni.
 * @return array
 */
function fc_get_lookups( $group, $active_only = true ) {
	$list = array();
	$lang = fc_lookup_lang();
	foreach ( fc_all_lookups() as $id => $row ) {
		if ( $row->group_key !== $group || ( $active_only && ! $row->active ) ) {
			continue;
		}
		$list[ $id ] = ( 'en' === $lang && $row->name_en ) ? $row->name_en : $row->name;
	}
	return $list;
}

/**
 * Jezik za nazive šifarnika (sr/en) - na osnovu WP jezika sajta/korisnika.
 *
 * @return string
 */
function fc_lookup_lang() {
	// Sajt je na srpskom; engleski nazivi (name_en) samo ako se uključe filterom (npr. engleska verzija sajta):
	//   add_filter( 'fc_lookup_lang', fn() => str_starts_with( determine_locale(), 'en' ) ? 'en' : 'sr' );
	return apply_filters( 'fc_lookup_lang', 'sr' );
}

/**
 * Naziv jedne stavke.
 *
 * @param int $id ID stavke.
 * @return string
 */
function fc_lookup_name( $id ) {
	$all = fc_all_lookups();
	$id  = (int) $id;
	if ( empty( $all[ $id ] ) ) {
		return '';
	}
	return ( 'en' === fc_lookup_lang() && $all[ $id ]->name_en ) ? $all[ $id ]->name_en : $all[ $id ]->name;
}

/**
 * Nazivi za više ID-eva.
 *
 * @param array  $ids ID-evi.
 * @param string $sep Separator.
 * @return string
 */
function fc_lookup_names( $ids, $sep = ', ' ) {
	return implode( $sep, array_filter( array_map( 'fc_lookup_name', (array) $ids ) ) );
}

/**
 * Dodaje stavku.
 *
 * @param string $group Grupa.
 * @param string $name  Naziv (sr).
 * @param string $name_en Naziv (en).
 * @param int    $sort  Redosled.
 * @return int ID
 */
function fc_insert_lookup( $group, $name, $name_en = '', $sort = 0 ) {
	global $wpdb;
	$wpdb->insert(
		fc_table( 'lookups' ),
		array(
			'group_key' => sanitize_key( $group ),
			'name'      => sanitize_text_field( $name ),
			'name_en'   => sanitize_text_field( $name_en ),
			'sort'      => (int) $sort,
			'active'    => 1,
		)
	);
	fc_all_lookups( true );
	return (int) $wpdb->insert_id;
}

/**
 * Menja stavku.
 *
 * @param int   $id   ID.
 * @param array $data name, name_en, sort, active.
 */
function fc_update_lookup( $id, $data ) {
	global $wpdb;
	$allowed = array_intersect_key( $data, array_flip( array( 'name', 'name_en', 'sort', 'active' ) ) );
	$wpdb->update( fc_table( 'lookups' ), $allowed, array( 'id' => (int) $id ) );
	fc_all_lookups( true );
}

/**
 * Briše stavku. Ako je stavka korišćena u oglasima, bolje je samo deaktivirati je.
 *
 * @param int $id ID.
 */
function fc_delete_lookup( $id ) {
	global $wpdb;
	$wpdb->delete( fc_table( 'lookups' ), array( 'id' => (int) $id ) );
	fc_all_lookups( true );
}


/**
 * Upisuje podrazumevane šifarnike.
 */
function fc_seed_lookups() {
	global $wpdb;

	$defaults = apply_filters(
		'fc_default_lookups',
		array(
			// [ naziv sr, naziv en, legacy_id ].
			'vehicle_type'   => array(
				array( 'Vozilo do 3,5t', 'Vehicle up to 3.5t', 1 ),
				array( 'Kamion do 7,5t', 'Truck up to 7.5t', 2 ),
				array( 'Kamion do 12t', 'Truck up to 12t', 3 ),
				array( 'Prikoličar', 'Truck with trailer', 4 ),
				array( 'Šleper', 'Semi-trailer truck', 5 ),
			),
			'trailer_type'   => array(
				array( 'Autopodizač', 'Forklift', 1 ),
				array( 'Autotransporter', 'Car transporter', 2 ),
				array( 'Cerada', 'Tarpaulin', 3 ),
				array( 'Cisterna', 'Tank', 4 ),
				array( 'Coil korito', 'Coil trough', 5 ),
				array( 'Hladnjača', 'Frigo', 6 ),
				array( 'Jumbo', 'Jumbo', 7 ),
				array( 'Kiper', 'Dump truck', 8 ),
				array( 'Kontejner', 'Container', 10 ),
				array( 'Labudica', 'Low loader', 11 ),
				array( 'Mega', 'Mega', 12 ),
				array( 'Otvoren kamion', 'Open truck', 13 ),
				array( 'Platforma', 'Platform', 14 ),
				array( 'Pokretni pod', 'Walking floor', 15 ),
				array( 'Sandučar', 'Box', 17 ),
				array( 'Silos', 'Silo', 18 ),
				array( 'Specijalan kamion', 'Special truck', 19 ),
				array( 'Tautlajner', 'Tautliner', 20 ),
				array( 'Tegljač', 'Towing truck', 21 ),
				array( 'Termo', 'Thermo', 23 ),
				array( 'Tandem', 'Tandem', 24 ),
			),
			'warehouse_type' => array(
				array( 'Blokovno skladište', 'Block storage', 1 ),
				array( 'Grejano skladište', 'Heated warehouse', 2 ),
				array( 'Otvoreno carinsko skladište', 'Open customs warehouse', 3 ),
				array( 'Silos', 'Silo', 4 ),
				array( 'Skladište za opasnu robu', 'Warehouse for dangerous goods', 5 ),
				array( 'Skladište za smrznutu robu', 'Warehouse for frozen goods', 6 ),
				array( 'Slobodno skladište', 'Open storage space', 7 ),
			),
			'service_type'   => array(
				array( 'Carinjenje', 'Customs clearance', 0 ),
				array( 'Špedicija', 'Freight forwarding', 0 ),
				array( 'Osiguranje robe', 'Cargo insurance', 0 ),
				array( 'Pretovar i manipulacija', 'Transshipment and handling', 0 ),
				array( 'Servis i šlep služba', 'Truck service and towing', 0 ),
				array( 'Iznajmljivanje vozila', 'Vehicle rental', 0 ),
				array( 'Ostalo', 'Other', 0 ),
			),
		)
	);

	foreach ( $defaults as $group => $items ) {
		$count = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . fc_table( 'lookups' ) . ' WHERE group_key = %s', $group ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		if ( $count > 0 ) {
			continue;
		}
		foreach ( $items as $i => $item ) {
			$id = fc_insert_lookup( $group, $item[0], $item[1], $i + 1 );
			if ( ! empty( $item[2] ) ) {
				$wpdb->update( fc_table( 'lookups' ), array( 'legacy_id' => (int) $item[2] ), array( 'id' => $id ) );
			}
		}
	}
}
