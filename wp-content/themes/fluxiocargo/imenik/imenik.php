<?php
/**
 * Modul IMENIK (folder imenik/): lista firmi, lista vozača, profili, praćenje, pregledani oglasi.
 *
 *   imenik/imenik.php          – ovaj fajl: učitavanje, stranice, ekrani, lepi URL profila (/firma/12-naziv/)
 *   imenik/inc/statistika.php  – brojke firme: aktivni i realizovani oglasi, preuzeti oglasi, pratioci, pregledi
 *   imenik/inc/pregledi.php    – evidencija ko je pregledao koji oglas (tabela fc_listing_views)
 *   imenik/inc/pracenje.php    – praćenje firme/prevoznika (tabela fc_follows) + mejl kad objavi oglas
 *   imenik/views/lista.php     – ekran "Firme" i "Vozači" (filteri + kartice firmi)
 *   imenik/views/profil.php    – profil firme ili vozača
 *   imenik/views/pregledano.php, pracenje.php – tabovi kontrolne table
 *   imenik/README.md           – dokumentacija
 *
 * PRAVA: liste i profili se vide tek posle prijave (gost vidi samo broj i poziv na registraciju);
 * kontakt podaci firme samo uz aktivnu pretplatu (fc_user_can_view_details); "koje oglase je pregledao"
 * vidi samo sama firma.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

foreach ( array( 'statistika', 'pregledi', 'pracenje' ) as $fc_imenik_deo ) {
	require_once FC_DIR . '/imenik/inc/' . $fc_imenik_deo . '.php';
}

/**
 * Tipovi firmi po listi: firme (nalogodavci i transportne firme) i vozači sa sopstvenim kamionom.
 *
 * @return array lista => tipovi
 */
function fc_imenik_liste() {
	return apply_filters(
		'fc_imenik_liste',
		array(
			'companies' => array( 'shipper', 'carrier' ),
			'drivers'   => array( 'driver' ),
		)
	);
}

/**
 * Stranice imenika.
 */
add_filter(
	'fc_system_pages',
	function ( $stranice ) {
		return array_merge(
			$stranice,
			array(
				'companies'       => array( __( 'Firme', 'fluxiocargo' ), 'firme', 'fc_firme' ),
				'drivers'         => array( __( 'Vozači', 'fluxiocargo' ), 'vozaci', 'fc_vozaci' ),
				'company_profile' => array( __( 'Profil firme', 'fluxiocargo' ), 'firma', 'fc_profil_firme' ),
			)
		);
	}
);

/**
 * Ekrani.
 */
add_filter(
	'fc_shortcodes',
	function ( $kodovi ) {
		return array_merge(
			$kodovi,
			array(
				'fc_firme'        => array( 'imenik/views/lista', array( 'lista' => 'companies' ) ),
				'fc_vozaci'       => array( 'imenik/views/lista', array( 'lista' => 'drivers' ) ),
				'fc_profil_firme' => array( 'imenik/views/profil', array() ),
			)
		);
	}
);

/**
 * Tabovi kontrolne table: pregledani oglasi i praćenje.
 */
add_filter(
	'fc_dashboard_tabs',
	function ( $tabs ) {
		$novi = array(
			'viewed'    => array( __( 'Pregledani oglasi', 'fluxiocargo' ), 'eye', 'viewed', false, 'fc_pregledano', 'imenik/views/pregledano', array() ),
			'following' => array( __( 'Praćenje', 'fluxiocargo' ), 'user', 'following', false, 'fc_pracenje', 'imenik/views/pracenje', array() ),
		);
		// Posle taba "Prijave".
		$out = array();
		foreach ( $tabs as $k => $t ) {
			$out[ $k ] = $t;
			if ( 'applications' === $k ) {
				$out = array_merge( $out, $novi );
			}
		}
		return isset( $out['viewed'] ) ? $out : array_merge( $tabs, $novi );
	}
);

/**
 * Slugovi stranica tabova (dashboard/inc/tabovi.php ih ne zna).
 */
add_filter(
	'fc_system_pages',
	function ( $stranice ) {
		$stranice['viewed']    = array( __( 'Pregledani oglasi', 'fluxiocargo' ), 'pregledani-oglasi', 'fc_pregledano' );
		$stranice['following'] = array( __( 'Praćenje', 'fluxiocargo' ), 'pracenje', 'fc_pracenje' );
		return $stranice;
	},
	20
);
add_filter( 'fc_zasticene_stranice', fn( $s ) => array_merge( $s, array( 'viewed', 'following' ) ) );
add_filter( 'fc_seo_noindex_stranice', fn( $s ) => array_merge( $s, array( 'viewed', 'following', 'companies', 'drivers', 'company_profile' ) ) );

/**
 * Lep URL profila: /firma/12-naziv-firme/  →  stranica "Profil firme" sa ?fc_firma=12.
 */
add_action(
	'init',
	function () {
		add_rewrite_tag( '%fc_firma%', '([0-9]+)' );
		$page = get_post( fc_page_id( 'company_profile' ) );
		if ( $page ) {
			add_rewrite_rule( '^' . $page->post_name . '/([0-9]+)(?:-[^/]*)?/?$', 'index.php?page_id=' . $page->ID . '&fc_firma=$matches[1]', 'top' );
		}
		$hash = md5( $page ? $page->post_name . $page->ID : '' );
		if ( get_option( 'fc_imenik_rewrite' ) !== $hash ) {
			flush_rewrite_rules( false );
			update_option( 'fc_imenik_rewrite', $hash );
		}
	},
	30
);

/**
 * URL profila firme.
 *
 * @param object|int $company Firma ili ID.
 * @return string
 */
function fc_company_url( $company ) {
	$company = is_object( $company ) ? $company : fc_get_company( (int) $company );
	if ( ! $company ) {
		return '';
	}
	$base = fc_page_url( 'company_profile' );
	if ( get_option( 'permalink_structure' ) ) {
		return trailingslashit( $base ) . (int) $company->id . '-' . sanitize_title( remove_accents( $company->name ) ) . '/';
	}
	return add_query_arg( 'fc_firma', (int) $company->id, $base );
}

/**
 * ID firme sa trenutne stranice profila.
 *
 * @return int
 */
function fc_imenik_trenutna_firma() {
	$id = (int) get_query_var( 'fc_firma' );
	return $id ? $id : absint( fc_request( 'fc_firma' ) );
}

/**
 * Pretraga firmi za listu.
 *
 * @param array $types   Tipovi firmi.
 * @param array $filters q, country, verified, sort (name|new|active).
 * @param int   $page    Strana.
 * @param int   $per     Po strani.
 * @return array ['items' => object[], 'total' => int]
 */
function fc_imenik_pretraga( $types, $filters, $page = 1, $per = 24 ) {
	global $wpdb;
	$t     = fc_table( 'companies' );
	$where = array( 'c.blocked = 0', 'c.type IN ' . fc_sql_in( $types ) );
	if ( ! empty( $filters['q'] ) ) {
		$like    = '%' . $wpdb->esc_like( $filters['q'] ) . '%';
		$where[] = $wpdb->prepare( '(c.name LIKE %s OR c.city LIKE %s)', $like, $like );
	}
	if ( ! empty( $filters['country'] ) && fc_is_country( $filters['country'] ) ) {
		$where[] = $wpdb->prepare( 'c.country = %s', strtoupper( $filters['country'] ) );
	}
	if ( ! empty( $filters['verified'] ) ) {
		$where[] = 'c.verified = 1';
	}
	if ( ! empty( $filters['type'] ) && in_array( $filters['type'], $types, true ) ) {
		$where[] = $wpdb->prepare( 'c.type = %s', $filters['type'] );
	}
	// Samo firme koje imaju bar jednog člana (ne prazne/obrisane).
	$where[] = 'EXISTS (SELECT 1 FROM ' . fc_table( 'members' ) . ' m WHERE m.company_id = c.id)';

	$order = array(
		'new'  => 'c.created_at DESC',
		'name' => 'c.name ASC',
	);
	$sql_order = $order[ $filters['sort'] ?? '' ] ?? 'c.verified DESC, c.name ASC';
	$sql_where = implode( ' AND ', $where );

	$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t c WHERE $sql_where" ); // phpcs:ignore WordPress.DB.PreparedSQL
	$items = $wpdb->get_results( "SELECT c.* FROM $t c WHERE $sql_where ORDER BY $sql_order LIMIT " . (int) ( ( max( 1, $page ) - 1 ) * $per ) . ', ' . (int) $per ); // phpcs:ignore WordPress.DB.PreparedSQL

	return array(
		'items' => $items,
		'total' => $total,
	);
}
