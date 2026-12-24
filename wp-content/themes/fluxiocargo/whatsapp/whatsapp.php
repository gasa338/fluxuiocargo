<?php
/**
 * Modul WHATSAPP (folder whatsapp/) – PLAĆENA obaveštenja o novim utovarima na WhatsApp.
 *
 * Firma (vlasnik ili administrator naloga) u "Moj nalog → Obaveštenja" izabere paket, broj telefona i rutu
 * (države utovara/istovara, tip vozila) i plati paket online. Paketi (Berza → WhatsApp → Paketi):
 *
 *   instant  "Odmah"            poruka čim se pojavi utovar za rutu (najviše N poruka dnevno)
 *   daily    "Dnevni pregled"   jednom dnevno: broj novih utovara za rutu + link na filtriranu listu
 *   multi    "Više puta dnevno" isto, u više termina (npr. 08, 13 i 18 h)
 *
 * Svaki paket ima svoju cenu = svoj WooCommerce proizvod (polje "WhatsApp paket" u proizvodu).
 * Plaćena porudžbina produžava paket za broj meseci iz proizvoda (kao pretplata).
 *
 *   whatsapp/whatsapp.php       – ovaj fajl: učitavanje, stranica i tab "Obaveštenja"
 *   whatsapp/inc/slanje.php     – Meta WhatsApp Cloud API: slanje šablona, broj u međunarodnom obliku, dnevnik
 *   whatsapp/inc/paketi.php     – paketi, pretplate firmi, poklapanje utovara sa rutom, cron, WooCommerce
 *   whatsapp/inc/admin.php      – Berza → WhatsApp: Meta podaci, šabloni, paketi i cene, probna poruka, dnevnik
 *   whatsapp/views/obavestenja.php – ekran za firmu
 *   whatsapp/README.md          – dokumentacija i podešavanje u Meta Business-u
 *
 * Šabloni poruka moraju biti odobreni u Meta WhatsApp Manager-u (kategorija Utility, jezik sr).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

foreach ( array( 'slanje', 'paketi', 'admin' ) as $fc_wa_deo ) {
	require_once FC_DIR . '/whatsapp/inc/' . $fc_wa_deo . '.php';
}

/**
 * Stranica i ekran "Obaveštenja" (tab kontrolne table).
 */
add_filter(
	'fc_dashboard_tabs',
	function ( $tabs ) {
		$tabs['notifications'] = array( __( 'Obaveštenja (WhatsApp)', 'fluxiocargo' ), 'mail', 'notifications', false, 'fc_obavestenja', 'whatsapp/views/obavestenja', array() );
		// "Pretplata" ostaje poslednja.
		if ( isset( $tabs['billing'] ) ) {
			$billing = $tabs['billing'];
			unset( $tabs['billing'] );
			$tabs['billing'] = $billing;
		}
		return $tabs;
	}
);
add_filter(
	'fc_system_pages',
	function ( $stranice ) {
		$stranice['notifications'] = array( __( 'Obaveštenja', 'fluxiocargo' ), 'obavestenja', 'fc_obavestenja' );
		return $stranice;
	},
	20
);
add_filter( 'fc_zasticene_stranice', fn( $s ) => array_merge( $s, array( 'notifications' ) ) );
add_filter( 'fc_seo_noindex_stranice', fn( $s ) => array_merge( $s, array( 'notifications' ) ) );
