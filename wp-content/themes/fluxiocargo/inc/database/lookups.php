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
	return str_starts_with( determine_locale(), 'en' ) ? 'en' : 'sr';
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
