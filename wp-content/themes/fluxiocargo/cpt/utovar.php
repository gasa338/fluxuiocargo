<?php
/**
 * CPT UTOVAR (fc_load) – ponuda tereta. URL: /utovar/{grad-grad-sifra}/, šablon single-fc_load.php.
 *
 * Taksonomije: fc_tip_vozila (traženi tipovi vozila, više), fc_nadogradnja (tražene nadgradnje, više).
 * Dodatna mesta utovara/istovara: meta _fc_stops (niz).
 * Meta polja: spisak ispod + zajednička polja oglasa (cpt/oglasi.php).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Meta polja utovara.
 *
 * @return array
 */
function fc_utovar_polja() {
	$u = __( 'Utovar', 'fluxiocargo' );
	$i = __( 'Istovar', 'fluxiocargo' );
	$t = __( 'Teret i cena', 'fluxiocargo' );
	return array(
		'_fc_from_country'  => array( 'label' => __( 'Država', 'fluxiocargo' ), 'type' => 'select', 'options' => fc_countries(), 'default' => 'RS', 'grupa' => $u ),
		'_fc_from_city'     => array( 'label' => __( 'Grad', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $u ),
		'_fc_from_zip'      => array( 'label' => __( 'Poštanski broj', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $u ),
		'_fc_from_address'  => array( 'label' => __( 'Adresa (ulica i broj)', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $u ),
		'_fc_from_date'     => array( 'label' => __( 'Datum od', 'fluxiocargo' ), 'type' => 'date', 'grupa' => $u ),
		'_fc_from_date_to'  => array( 'label' => __( 'Datum do', 'fluxiocargo' ), 'type' => 'date', 'grupa' => $u ),
		'_fc_from_lat'      => array( 'label' => __( 'Geografska širina', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $u ),
		'_fc_from_lng'      => array( 'label' => __( 'Geografska dužina', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $u ),
		'_fc_to_country'    => array( 'label' => __( 'Država', 'fluxiocargo' ), 'type' => 'select', 'options' => fc_countries(), 'default' => 'RS', 'grupa' => $i ),
		'_fc_to_city'       => array( 'label' => __( 'Grad', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $i ),
		'_fc_to_zip'        => array( 'label' => __( 'Poštanski broj', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $i ),
		'_fc_to_address'    => array( 'label' => __( 'Adresa (ulica i broj)', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $i ),
		'_fc_to_date'       => array( 'label' => __( 'Datum od', 'fluxiocargo' ), 'type' => 'date', 'grupa' => $i ),
		'_fc_to_date_to'    => array( 'label' => __( 'Datum do', 'fluxiocargo' ), 'type' => 'date', 'grupa' => $i ),
		'_fc_to_lat'        => array( 'label' => __( 'Geografska širina', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $i ),
		'_fc_to_lng'        => array( 'label' => __( 'Geografska dužina', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $i ),
		'_fc_weight_t'      => array( 'label' => __( 'Težina (t)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $t ),
		'_fc_length_m'      => array( 'label' => __( 'Dužina / LDM (m)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $t ),
		'_fc_height_m'      => array( 'label' => __( 'Visina (m)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $t ),
		'_fc_volume_m3'     => array( 'label' => __( 'Zapremina (m³)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $t ),
		'_fc_pallets'       => array( 'label' => __( 'Broj paleta', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $t ),
		'_fc_price'         => array( 'label' => __( 'Cena (0 = po dogovoru)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $t ),
		'_fc_currency'      => array( 'label' => __( 'Valuta', 'fluxiocargo' ), 'type' => 'select', 'options' => fc_currencies(), 'default' => 'EUR', 'grupa' => $t ),
		'_fc_distance_km'   => array( 'label' => __( 'Kilometraža', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $t, 'opis' => __( 'Računa se automatski (Google).', 'fluxiocargo' ) ),
		'_fc_active_until'  => array( 'label' => __( 'Aktivan do', 'fluxiocargo' ), 'type' => 'date', 'grupa' => $t, 'opis' => __( 'Kraj perioda utovara – posle toga oglas izlazi iz javne liste.', 'fluxiocargo' ) ),
		'_fc_stops'         => array( 'label' => __( 'Dodatna mesta', 'fluxiocargo' ), 'type' => 'hidden' ),
	);
}

add_action( 'init', fn() => fc_oglas_registruj_cpt( 'load' ) );
