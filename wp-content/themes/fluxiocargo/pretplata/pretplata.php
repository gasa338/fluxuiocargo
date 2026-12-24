<?php
/**
 * Modul PRETPLATA (folder pretplata/): pravila pretplate, naplata preko WooCommerce-a,
 * podsetnici mejlom i ekran "Cenovnik / Pretplata".
 *
 *   pretplata/pretplata.php        – ovaj fajl
 *   pretplata/inc/promo.php        – generalni promo period (efektivni kraj pretplate = max(pretplata, kraj promo-a))
 *   pretplata/inc/pravila.php      – statusi (trial/active/promo/grace/expired), produženje, istorija uplata
 *   pretplata/inc/woocommerce.php  – proizvod pretplate, checkout, primena plaćene porudžbine
 *   pretplata/inc/podsetnici.php   – dnevni cron: 7/3/1 dan pre, na dan isteka, gratis dani, blokada
 *   pretplata/inc/obnova.php       – automatska obnova (izbor firme, potvrda mejlom, porudžbina X dana pre isteka)
 *   pretplata/views/cenovnik.php   – ekran [fc_pretplata]: javni cenovnik ili status za člana
 *   pretplata/views/status.php     – status pretplate, plaćanje, istorija uplata
 *   pretplata/views/baner.php      – upozorenje (ističe / gratis / isteklo)
 *   pretplata/views/oznaka.php     – mala oznaka statusa u gornjoj traci
 *   pretplata/README.md            – dokumentacija (pravila, WooCommerce podešavanje, cron)
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

foreach ( array( 'promo', 'pravila', 'woocommerce', 'podsetnici', 'obnova' ) as $fc_pretplata_deo ) {
	require_once FC_DIR . '/pretplata/inc/' . $fc_pretplata_deo . '.php';
}

add_filter(
	'fc_shortcodes',
	function ( $kodovi ) {
		$kodovi['fc_pretplata'] = array( 'pretplata/views/cenovnik', array() );
		return $kodovi;
	}
);
