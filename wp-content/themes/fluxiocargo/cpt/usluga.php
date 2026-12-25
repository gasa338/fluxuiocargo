<?php
/**
 * CPT USLUGA (fc_service) – carinjenje, špedicija, osiguranje… URL: /usluga/{…}/.
 *
 * Usluga može imati i STRANICU od Gutenberg blokova (prezentacija firme) – berza/inc/stranice-usluga.php.
 * Taksonomija: fc_tip_usluge. Meta polja: spisak ispod + zajednička polja oglasa (cpt/oglasi.php).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Meta polja usluge.
 *
 * @return array
 */
function fc_usluga_polja() {
	$g = __( 'Usluga', 'fluxiocargo' );
	return array(
		'_fc_headline' => array( 'label' => __( 'Naslov u listi usluga', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $g, 'siroko' => true ),
		'_fc_country'  => array( 'label' => __( 'Država', 'fluxiocargo' ), 'type' => 'select', 'options' => fc_countries(), 'default' => 'RS', 'grupa' => $g ),
		'_fc_city'     => array( 'label' => __( 'Grad', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $g ),
		'_fc_zip'      => array( 'label' => __( 'Poštanski broj', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $g ),
		'_fc_area'     => array( 'label' => __( 'Područje rada', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $g ),
		'_fc_price'    => array( 'label' => __( 'Cena (0 = po dogovoru)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $g ),
		'_fc_currency' => array( 'label' => __( 'Valuta', 'fluxiocargo' ), 'type' => 'select', 'options' => fc_currencies(), 'default' => 'EUR', 'grupa' => $g ),
	);
}

add_action( 'init', fn() => fc_oglas_registruj_cpt( 'service' ) );
