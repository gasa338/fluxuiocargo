<?php
/**
 * Modul KONTROLNA TABLA (folder dashboard/) – "Moj nalog" člana berze:
 *
 *   dashboard/dashboard.php        – ovaj fajl: učitavanje, stranice, ekrani, okvir oko ekrana, zaštita
 *   dashboard/inc/tabovi.php       – TABOVI (bočni meni) – ovde se dodaju/menjaju stavke
 *   dashboard/inc/nalog.php        – forme: firma, korisnici firme, profil, lozinka
 *   dashboard/inc/vozni-park.php   – vozni park (kamioni/prikolice firme)
 *   dashboard/views/okvir.php      – naslov + bočni meni oko svakog ekrana kontrolne table
 *   dashboard/views/pregled.php    – Pregled (pretplata, broj oglasa, brze akcije)
 *   dashboard/views/oglasi.php     – Moji utovari / kamioni / skladišta (+ forma ?action=new|edit)
 *   dashboard/views/vozni-park.php, firma.php, korisnici.php, profil.php, istorija.php
 *   dashboard/README.md            – dokumentacija
 *
 * Ekrani ne znaju za okvir: okvir se dodaje automatski filterom fc_ekran_html (inc/shortcodes.php).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

foreach ( array( 'tabovi', 'nalog', 'vozni-park' ) as $fc_dash_deo ) {
	require_once FC_DIR . '/dashboard/inc/' . $fc_dash_deo . '.php';
}

/**
 * Stranice kontrolne table (prave se kao i ostale stranice aplikacije).
 */
add_filter(
	'fc_system_pages',
	function ( $stranice ) {
		return array_merge( $stranice, fc_dash_stranice() );
	}
);

/**
 * Ekrani tabova.
 */
add_filter(
	'fc_shortcodes',
	function ( $kodovi ) {
		foreach ( fc_dashboard_tabs() as $tab ) {
			if ( $tab[4] ) {
				$kodovi[ $tab[4] ] = array( $tab[5], $tab[6] );
			}
		}
		return $kodovi;
	}
);

// Stranice kontrolne table traže prijavu i ne indeksiraju se (Cenovnik ostaje javan).
add_filter( 'fc_zasticene_stranice', fn( $s ) => array_merge( $s, array_keys( fc_dash_stranice() ) ) );
add_filter( 'fc_seo_noindex_stranice', fn( $s ) => array_merge( $s, array_keys( fc_dash_stranice() ) ) );

/**
 * Stari linkovi iz v1.0/v1.1 (moj-nalog/?tab=loads&action=new) -> nova stranica taba (301).
 */
add_action(
	'template_redirect',
	function () {
		$tab = fc_request( 'tab' );
		if ( 'dashboard' !== fc_current_page_key() || ! $tab || 'overview' === $tab || ! isset( fc_dashboard_tabs()[ $tab ] ) ) {
			return;
		}
		$args = array_diff_key( wp_unslash( $_GET ), array( 'tab' => 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( fc_dashboard_url( $tab, array_map( 'sanitize_text_field', $args ) ), 301 );
		exit;
	},
	5
);

/**
 * Tab samo za vlasnika firme (npr. Korisnici) – ostali idu na Pregled.
 */
add_action(
	'template_redirect',
	function () {
		$tab  = fc_dash_trenutni_tab();
		$tabs = fc_dashboard_tabs();
		if ( $tab && is_user_logged_in() && $tabs[ $tab ][3] && ! fc_can_manage_account() ) {
			fc_redirect( fc_dashboard_url(), 'no_access' );
		}
	}
);

/**
 * Okvir kontrolne table (naslov + bočni meni) oko ekrana taba – samo za ulogovane.
 */
add_filter(
	'fc_ekran_html',
	function ( $html, $view ) {
		$tab = fc_dash_trenutni_tab();
		if ( ! $tab || ! is_user_logged_in() ) {
			return $html;
		}
		return fc_view_html(
			'dashboard/views/okvir',
			array(
				'tab'  => $tab,
				'html' => $html,
			)
		);
	},
	10,
	2
);
