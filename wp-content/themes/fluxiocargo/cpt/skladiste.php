<?php
/**
 * CPT SKLADIŠTE (fc_warehouse) – slobodan skladišni prostor. URL: /skladiste/{…}/.
 *
 * Taksonomija: fc_tip_skladista. Meta polja: spisak ispod + zajednička polja oglasa (cpt/oglasi.php).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Meta polja skladišta.
 *
 * @return array
 */
function fc_skladiste_polja() {
	$g = __( 'Skladište', 'fluxiocargo' );
	return array(
		'_fc_country'   => array( 'label' => __( 'Država', 'fluxiocargo' ), 'type' => 'select', 'options' => fc_countries(), 'default' => 'RS', 'grupa' => $g ),
		'_fc_city'      => array( 'label' => __( 'Grad', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $g ),
		'_fc_zip'       => array( 'label' => __( 'Poštanski broj', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $g ),
		'_fc_address'   => array( 'label' => __( 'Adresa', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $g ),
		'_fc_size_m2'   => array( 'label' => __( 'Površina (m²)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $g ),
		'_fc_date_from' => array( 'label' => __( 'Slobodno od', 'fluxiocargo' ), 'type' => 'date', 'grupa' => $g ),
		'_fc_price'     => array( 'label' => __( 'Cena (0 = po dogovoru)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $g ),
		'_fc_currency'  => array( 'label' => __( 'Valuta', 'fluxiocargo' ), 'type' => 'select', 'options' => fc_currencies(), 'default' => 'EUR', 'grupa' => $g ),
	);
}

add_action( 'init', fn() => fc_oglas_registruj_cpt( 'warehouse' ) );
