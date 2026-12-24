<?php
/**
 * TABOVI kontrolne table ("Moj nalog") – bočni meni. Ovde se dodaju/menjaju stavke.
 *
 * Svaki tab je posebna stranica aplikacije (pravi se pri aktivaciji teme) sa svojim shortcode-om:
 *
 *   tab          => [ naziv, ikonica, ključ stranice, samo ko vodi nalog (vlasnik ili administrator naloga), shortcode, view, argumenti ]
 *
 * Tab "billing" (Pretplata) je posebna stranica "Moja pretplata" (status, plaćanje, automatska obnova, uplate);
 * javna stranica Cenovnik je obična WordPress stranica od sekcija (paketi uživo – blok fc_paketi).
 *
 * Funkcije:
 *   fc_dashboard_tabs()                  svi tabovi (filter 'fc_dashboard_tabs')
 *   fc_dashboard_url( $tab, $args )      URL taba (npr. fc_dashboard_url( 'loads', [ 'action' => 'new' ] ))
 *   fc_dash_trenutni_tab()               ključ taba za trenutnu stranicu ('' ako nije tab)
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tabovi kontrolne table.
 *
 * @return array
 */
function fc_dashboard_tabs() {
	return apply_filters(
		'fc_dashboard_tabs',
		array(
			'overview'   => array( __( 'Pregled', 'fluxiocargo' ), 'home', 'dashboard', false, 'fc_kontrolna_tabla', 'dashboard/views/pregled', array() ),
			'loads'      => array( __( 'Moji utovari', 'fluxiocargo' ), 'box', 'my_loads', false, 'fc_moji_utovari', 'dashboard/views/oglasi', array( 'tab' => 'loads' ) ),
			'trucks'     => array( __( 'Moji kamioni', 'fluxiocargo' ), 'truck', 'my_trucks', false, 'fc_moji_kamioni', 'dashboard/views/oglasi', array( 'tab' => 'trucks' ) ),
			'warehouses' => array( __( 'Moja skladišta', 'fluxiocargo' ), 'building', 'my_warehouses', false, 'fc_moja_skladista', 'dashboard/views/oglasi', array( 'tab' => 'warehouses' ) ),
			'services'   => array( __( 'Moje usluge', 'fluxiocargo' ), 'key', 'my_services', false, 'fc_moje_usluge', 'dashboard/views/oglasi', array( 'tab' => 'services' ) ),
			'applications' => array( __( 'Prijave', 'fluxiocargo' ), 'mail', 'applications', false, 'fc_prijave', 'dashboard/views/prijave', array() ),
			'vehicles'   => array( __( 'Vozni park', 'fluxiocargo' ), 'truck', 'vehicles', false, 'fc_vozni_park', 'dashboard/views/vozni-park', array() ),
			'company'    => array( __( 'Firma', 'fluxiocargo' ), 'building', 'company', false, 'fc_firma', 'dashboard/views/firma', array() ),
			'users'      => array( __( 'Korisnici', 'fluxiocargo' ), 'user', 'users', true, 'fc_korisnici', 'dashboard/views/korisnici', array() ),
			'history'    => array( __( 'Istorija i podaci', 'fluxiocargo' ), 'calendar', 'history', false, 'fc_istorija', 'dashboard/views/istorija', array() ),
			'profile'    => array( __( 'Profil i lozinka', 'fluxiocargo' ), 'key', 'profile', false, 'fc_profil', 'dashboard/views/profil', array() ),
			'billing'    => array( __( 'Pretplata', 'fluxiocargo' ), 'card', 'billing', false, 'fc_moja_pretplata', 'pretplata/views/status', array() ),
		)
	);
}

/**
 * Stranice kontrolne table: ključ stranice => [ naslov, slug, shortcode ] (za fc_system_pages).
 *
 * @return array
 */
function fc_dash_stranice() {
	$slugovi = array(
		'dashboard'     => 'moj-nalog',
		'my_loads'      => 'moji-utovari',
		'my_trucks'     => 'moji-kamioni',
		'my_warehouses' => 'moja-skladista',
		'my_services'   => 'moje-usluge',
		'applications'  => 'prijave',
		'vehicles'      => 'vozni-park',
		'company'       => 'moja-firma',
		'users'         => 'korisnici',
		'history'       => 'istorija',
		'profile'       => 'profil',
		'billing'       => 'moja-pretplata',
	);
	$stranice = array();
	foreach ( fc_dashboard_tabs() as $tab ) {
		if ( $tab[4] && isset( $slugovi[ $tab[2] ] ) ) {
			$stranice[ $tab[2] ] = array( 'dashboard' === $tab[2] ? __( 'Moj nalog', 'fluxiocargo' ) : $tab[0], $slugovi[ $tab[2] ], $tab[4] );
		}
	}
	return $stranice;
}

/**
 * URL taba.
 *
 * @param string $tab  Ključ taba.
 * @param array  $args Query argumenti.
 * @return string
 */
function fc_dashboard_url( $tab = 'overview', $args = array() ) {
	$tabs = fc_dashboard_tabs();
	$page = isset( $tabs[ $tab ] ) ? $tabs[ $tab ][2] : 'dashboard';
	return fc_page_url( $page, $args );
}

/**
 * Ključ taba za trenutnu stranicu.
 *
 * @return string
 */
function fc_dash_trenutni_tab() {
	$page = fc_current_page_key();
	if ( ! $page ) {
		return '';
	}
	foreach ( fc_dashboard_tabs() as $key => $tab ) {
		if ( $tab[2] === $page ) {
			return $key;
		}
	}
	return '';
}
