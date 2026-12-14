<?php
/**
 * Zajedničke funkcije za sve vrste oglasa: utovari (load), slobodni kamioni (truck), skladišta (warehouse).
 *
 *   fc_listing_kinds()                    opis vrsta oglasa (tabela, stranica, nazivi)
 *   fc_get_listing( $kind, $id )          jedan oglas (bilo koje vrste)
 *   fc_delete_listing( $kind, $id )       "meko" brisanje (status = deleted)
 *   fc_count_view( $kind, $row )          +1 pregled (ne računa vlasnika)
 *   fc_listing_contact( $row )            podaci o firmi i korisniku koji je objavio oglas
 *   fc_contact_prefs() / fc_currencies()
 *   fc_sql_in( $values, $format )         pripremljen "IN (...)" za $wpdb->prepare
 *   fc_current_page_num()                 broj strane iz ?pg=
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Vrste oglasa.
 *
 * @return array kind => [table, page, label, label_plural, notice_saved, notice_deleted]
 */
function fc_listing_kinds() {
	return apply_filters(
		'fc_listing_kinds',
		array(
			'load'      => array(
				'table'    => 'loads',
				'page'     => 'loads',
				'tab'      => 'loads',
				'label'    => __( 'Utovar', 'fluxiocargo' ),
				'plural'   => __( 'Utovari', 'fluxiocargo' ),
				'add'      => __( 'Objavi teret', 'fluxiocargo' ),
				'saved'    => 'load_saved',
				'deleted'  => 'load_deleted',
			),
			'truck'     => array(
				'table'    => 'trucks',
				'page'     => 'trucks',
				'tab'      => 'trucks',
				'label'    => __( 'Slobodan kamion', 'fluxiocargo' ),
				'plural'   => __( 'Slobodni kamioni', 'fluxiocargo' ),
				'add'      => __( 'Objavi slobodan kamion', 'fluxiocargo' ),
				'saved'    => 'truck_saved',
				'deleted'  => 'truck_deleted',
			),
			'warehouse' => array(
				'table'    => 'warehouses',
				'page'     => 'warehouses',
				'tab'      => 'warehouses',
				'label'    => __( 'Skladište', 'fluxiocargo' ),
				'plural'   => __( 'Skladišta', 'fluxiocargo' ),
				'add'      => __( 'Objavi skladište', 'fluxiocargo' ),
				'saved'    => 'warehouse_saved',
				'deleted'  => 'warehouse_deleted',
			),
		)
	);
}

/**
 * Podaci o vrsti oglasa.
 *
 * @param string $kind load|truck|warehouse.
 * @return array|null
 */
function fc_listing_kind( $kind ) {
	$kinds = fc_listing_kinds();
	return $kinds[ $kind ] ?? null;
}

/**
 * Jedan oglas po ID-u (sa nazivom firme).
 *
 * @param string $kind Vrsta.
 * @param int    $id   ID.
 * @return object|null
 */
function fc_get_listing( $kind, $id ) {
	global $wpdb;
	$k = fc_listing_kind( $kind );
	if ( ! $k || ! $id ) {
		return null;
	}
	return $wpdb->get_row(
		$wpdb->prepare(
			'SELECT l.*, c.name AS company_name FROM ' . fc_table( $k['table'] ) . ' l
			LEFT JOIN ' . fc_table( 'companies' ) . " c ON c.id = l.company_id
			WHERE l.id = %d AND l.status <> 'deleted'", // phpcs:ignore WordPress.DB.PreparedSQL
			$id
		)
	);
}

/**
 * Meko brisanje oglasa - ostaje u bazi radi statistike, ne prikazuje se.
 *
 * @param string $kind Vrsta.
 * @param int    $id   ID.
 */
function fc_delete_listing( $kind, $id ) {
	global $wpdb;
	$k = fc_listing_kind( $kind );
	if ( ! $k ) {
		return;
	}
	$wpdb->update(
		fc_table( $k['table'] ),
		array(
			'status'     => 'deleted',
			'updated_at' => current_time( 'mysql' ),
		),
		array( 'id' => (int) $id )
	);
	do_action( 'fc_listing_deleted', $kind, (int) $id );
}

/**
 * Broji pregled oglasa (ne računa pregled firme koja je objavila oglas).
 *
 * @param string $kind Vrsta.
 * @param object $row  Oglas.
 */
function fc_count_view( $kind, $row ) {
	global $wpdb;
	$k = fc_listing_kind( $kind );
	if ( ! $k || ! $row || (int) $row->company_id === fc_get_user_company_id() ) {
		return;
	}
	$wpdb->query( $wpdb->prepare( 'UPDATE ' . fc_table( $k['table'] ) . ' SET views = views + 1 WHERE id = %d', $row->id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/**
 * Kontakt podaci za oglas: firma + korisnik koji je objavio.
 *
 * @param object $row Oglas.
 * @return array [company => object|null, user => WP_User|false, member => object|null]
 */
function fc_listing_contact( $row ) {
	return array(
		'company' => fc_get_company( $row->company_id ),
		'user'    => get_userdata( (int) $row->user_id ),
		'member'  => fc_get_member( (int) $row->user_id ),
	);
}

/**
 * Način kontakta.
 *
 * @return array
 */
function fc_contact_prefs() {
	return apply_filters(
		'fc_contact_prefs',
		array(
			0 => __( 'Telefon ili email', 'fluxiocargo' ),
			1 => __( 'Samo telefon', 'fluxiocargo' ),
			2 => __( 'Samo email', 'fluxiocargo' ),
		)
	);
}

/**
 * Valute.
 *
 * @return array
 */
function fc_currencies() {
	return apply_filters( 'fc_currencies', array( 'EUR' => 'EUR', 'RSD' => 'RSD', 'BAM' => 'KM', 'USD' => 'USD' ) );
}

/**
 * Pravi "%s,%s,%s" listu za IN() i vraća [placeholders, values].
 *
 * @param array  $values Vrednosti.
 * @param string $format %s ili %d.
 * @return string Pripremljen SQL fragment, npr. "('RS','DE')".
 */
function fc_sql_in( $values, $format = '%s' ) {
	global $wpdb;
	$values = array_values( (array) $values );
	if ( ! $values ) {
		return '(NULL)';
	}
	$placeholders = implode( ',', array_fill( 0, count( $values ), $format ) );
	return $wpdb->prepare( "($placeholders)", $values ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/**
 * Trenutna strana paginacije (?pg=2).
 *
 * @return int
 */
function fc_current_page_num() {
	return max( 1, absint( fc_request( 'pg', 1 ) ) );
}

/**
 * Broj oglasa po strani iz opcija.
 *
 * @return int
 */
function fc_per_page() {
	return max( 5, (int) fc_option( 'per_page' ) );
}

/**
 * Prikaz rute "Beograd (RS) → München (DE)".
 *
 * @param string $from_city    Grad.
 * @param string $from_country Država.
 * @param string $to_city      Grad.
 * @param string $to_country   Država.
 * @return string
 */
function fc_route_label( $from_city, $from_country, $to_city = '', $to_country = '' ) {
	$label = $from_city . ' (' . $from_country . ')';
	if ( $to_city || $to_country ) {
		$label .= ' → ' . ( $to_city ? $to_city : fc_country_name( $to_country ) ) . ' (' . $to_country . ')';
	}
	return $label;
}

/**
 * Raspon datuma "12.03." ili "12.03. – 14.03.".
 *
 * @param string $from Datum od.
 * @param string $to   Datum do.
 * @param string $format Format.
 * @return string
 */
function fc_date_range( $from, $to = '', $format = 'd.m.' ) {
	$a = fc_date( $from, $format );
	$b = fc_date( $to, $format );
	return ( $b && $b !== $a ) ? $a . ' – ' . $b : $a;
}
