<?php
/**
 * Modul IMENIK (folder imenik/): lista firmi, lista vozača, profili, praćenje, pregledani oglasi.
 *
 *   imenik/imenik.php          – ovaj fajl: učitavanje, stranice, ekrani, pretraga firmi (WP_Query nad CPT fc_firma)
 *   imenik/inc/statistika.php  – brojke firme: aktivni i realizovani oglasi, preuzeti oglasi, pratioci, pregledi
 *   imenik/inc/pregledi.php    – evidencija ko je pregledao koji oglas (tabela fc_listing_views)
 *   imenik/inc/pracenje.php    – praćenje firme/prevoznika (user meta _fc_prati) + mejl kad objavi oglas
 *   imenik/views/lista.php     – ekran "Firme" i "Vozači" (filteri + kartice firmi)
 *   imenik/views/profil.php    – profil firme ili vozača (šablon single-fc_firma.php, URL /firma/{naziv}/)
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
				'companies' => array( __( 'Firme', 'fluxiocargo' ), 'firme', 'fc_firme' ),
				'drivers'   => array( __( 'Vozači', 'fluxiocargo' ), 'vozaci', 'fc_vozaci' ),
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
				'fc_firme'  => array( 'imenik/views/lista', array( 'lista' => 'companies' ) ),
				'fc_vozaci' => array( 'imenik/views/lista', array( 'lista' => 'drivers' ) ),
				// Profil firme – koristi ga šablon single-fc_firma.php.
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
add_filter( 'fc_seo_noindex_stranice', fn( $s ) => array_merge( $s, array( 'viewed', 'following', 'companies', 'drivers' ) ) );

/**
 * ID firme na stranici profila (CPT fc_firma – šablon single-fc_firma.php).
 *
 * @return int
 */
function fc_imenik_trenutna_firma() {
	return is_singular( 'fc_firma' ) ? (int) get_queried_object_id() : 0;
}

/**
 * Profil firme je samo za prijavljene članove i ne indeksira se.
 */
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( is_singular( 'fc_firma' ) ) {
			$robots['noindex'] = true;
		}
		return $robots;
	}
);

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
	$mq = array(
		'relation' => 'AND',
		array( 'key' => '_fc_type', 'value' => $types, 'compare' => 'IN' ),
		array(
			'relation' => 'OR',
			array( 'key' => '_fc_blocked', 'value' => 0 ),
			array( 'key' => '_fc_blocked', 'compare' => 'NOT EXISTS' ),
		),
		'proverena' => array(
			'relation' => 'OR',
			'proverena_da' => array( 'key' => '_fc_verified', 'type' => 'NUMERIC' ),
			array( 'key' => '_fc_verified', 'compare' => 'NOT EXISTS' ),
		),
	);
	if ( ! empty( $filters['country'] ) && fc_is_country( $filters['country'] ) ) {
		$mq[] = array( 'key' => '_fc_country', 'value' => strtoupper( $filters['country'] ) );
	}
	if ( ! empty( $filters['verified'] ) ) {
		$mq[] = array( 'key' => '_fc_verified', 'value' => 1 );
	}
	if ( ! empty( $filters['type'] ) && in_array( $filters['type'], $types, true ) ) {
		$mq[] = array( 'key' => '_fc_type', 'value' => $filters['type'] );
	}
	$redosled = array(
		'new'  => array( 'date' => 'DESC' ),
		'name' => array( 'title' => 'ASC' ),
	);
	$args = array(
		'post_type'      => 'fc_firma',
		'post_status'    => 'publish',
		'posts_per_page' => $per,
		'paged'          => max( 1, $page ),
		'fields'         => 'ids',
		'meta_query'     => $mq, // phpcs:ignore WordPress.DB.SlowDBQuery
		'orderby'        => $redosled[ $filters['sort'] ?? '' ] ?? array( 'proverena_da' => 'DESC', 'title' => 'ASC' ),
	);
	if ( ! empty( $filters['q'] ) ) {
		$args['s'] = $filters['q']; // Naziv firme (grad: filter "Država" + naziv).
	}
	$q = new WP_Query( $args );
	return array(
		'items' => array_values( array_filter( array_map( 'fc_get_company', $q->posts ) ) ),
		'total' => (int) $q->found_posts,
	);
}
