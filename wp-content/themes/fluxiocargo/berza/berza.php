<?php
/**
 * Modul BERZA (folder berza/): utovari, slobodni kamioni, skladišta.
 *
 *   berza/berza.php            – ovaj fajl: učitavanje i ekrani
 *   berza/inc/zajednicko.php   – vrste oglasa (fc_listing_kinds), čitanje, meko brisanje, pregledi, kontakt
 *   berza/inc/skladistenje.php – CPT + ravna tabela: registracija CPT-a, upis, čitanje, pretraga
 *   berza/inc/kilometraza.php  – kilometraža preko Google Distance Matrix (keš 30 dana)
 *   berza/inc/koordinate.php   – adresa i koordinate utovara (geokodiranje, tačke/GeoJSON za mapu utovara)
 *   berza/inc/utovari.php      – utovari: čuvanje, dodatna mesta, zahtevi, pretraga
 *   berza/inc/kamioni.php      – slobodni kamioni: čuvanje (iz voznog parka), pretraga
 *   berza/inc/skladista.php    – skladišta: čuvanje, pretraga
 *   berza/inc/usluge.php       – ostale usluge (carinjenje, špedicija, osiguranje…): čuvanje, pretraga
 *   berza/inc/stranice-usluga.php – stranica usluge firme od blokova (šablon, admin podaci, primeri)
 *   berza/inc/prijave.php      – prijave na oglase (poruka + cena) i ekskluzivno preuzimanje
 *   berza/inc/isticanje.php    – promo oglasa: istaknut na vrhu liste X sati
 *   berza/inc/forme.php        – obrada formi (admin-post: fc_save_listing, fc_delete_listing)
 *   berza/inc/ajax.php         – detalji oglasa u modalu, poštanski broj za grad
 *   berza/views/lista.php      – ekran berze (filteri + tabela; klik na red = detalj u modalu)
 *   berza/views/oglas.php      – stranica jednog oglasa (CPT, templates/single-fc_*.html)
 *   berza/views/filteri-*, tabela-*, detalj-*, forma-*.php – po vrsti (load, truck, warehouse, service)
 *   berza/views/kontakt.php, prijava-box.php, forma-opcije.php, stanica.php, modal.php
 *   berza/README.md            – dokumentacija
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

foreach ( array( 'zajednicko', 'skladistenje', 'kilometraza', 'koordinate', 'utovari', 'kamioni', 'skladista', 'usluge', 'stranice-usluga', 'prijave', 'isticanje', 'forme', 'ajax' ) as $fc_berza_deo ) {
	require_once FC_DIR . '/berza/inc/' . $fc_berza_deo . '.php';
}

/**
 * Ekrani berze. Isti view (lista.php) za sve tri vrste – razlika je argument "kind".
 */
add_filter(
	'fc_shortcodes',
	function ( $kodovi ) {
		return array_merge(
			$kodovi,
			array(
				'fc_utovari'   => array( 'berza/views/lista', array( 'kind' => 'load' ) ),
				'fc_kamioni'   => array( 'berza/views/lista', array( 'kind' => 'truck' ) ),
				'fc_skladista' => array( 'berza/views/lista', array( 'kind' => 'warehouse' ) ),
				'fc_usluge'    => array( 'berza/views/lista', array( 'kind' => 'service' ) ),
				'fc_oglas'     => array( 'berza/views/oglas', array() ),
			)
		);
	}
);
