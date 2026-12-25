<?php
/**
 * CPT SLOBODAN KAMION (fc_truck) – ponuda slobodnog tovarnog prostora. URL: /slobodan-kamion/{…}/.
 *
 * Taksonomije: fc_tip_vozila, fc_nadogradnja (po jedan termin, iz voznog parka).
 * Meta polja: spisak ispod + zajednička polja oglasa (cpt/oglasi.php).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Meta polja slobodnog kamiona.
 *
 * @return array
 */
function fc_kamion_polja() {
	$g = __( 'Gde i kada', 'fluxiocargo' );
	$k = __( 'Kapacitet', 'fluxiocargo' );
	return array(
		'_fc_vehicle_id'   => array( 'label' => __( 'Vozilo iz voznog parka (ID)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $k ),
		'_fc_from_country' => array( 'label' => __( 'Država (gde je kamion)', 'fluxiocargo' ), 'type' => 'select', 'options' => fc_countries(), 'default' => 'RS', 'grupa' => $g ),
		'_fc_from_city'    => array( 'label' => __( 'Grad', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $g ),
		'_fc_from_zip'     => array( 'label' => __( 'Poštanski broj', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $g ),
		'_fc_to_country'   => array( 'label' => __( 'Željena država odredišta', 'fluxiocargo' ), 'type' => 'select', 'options' => array( '' => '—' ) + fc_countries(), 'grupa' => $g ),
		'_fc_to_city'      => array( 'label' => __( 'Željeni grad odredišta', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $g ),
		'_fc_to_zip'       => array( 'label' => __( 'Poštanski broj odredišta', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $g ),
		'_fc_date_from'    => array( 'label' => __( 'Slobodan od', 'fluxiocargo' ), 'type' => 'date', 'grupa' => $g ),
		'_fc_date_to'      => array( 'label' => __( 'Slobodan do', 'fluxiocargo' ), 'type' => 'date', 'grupa' => $g ),
		'_fc_active_until' => array( 'label' => __( 'Aktivan do', 'fluxiocargo' ), 'type' => 'date', 'grupa' => $g ),
		'_fc_distance_km'  => array( 'label' => __( 'Kilometraža', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $g ),
		'_fc_weight_t'     => array( 'label' => __( 'Nosivost (t)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $k ),
		'_fc_length_m'     => array( 'label' => __( 'Dužina (m)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $k ),
		'_fc_height_m'     => array( 'label' => __( 'Visina (m)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $k ),
	);
}

add_action( 'init', fn() => fc_oglas_registruj_cpt( 'truck' ) );
