<?php
/**
 * Modul BAZA ZNANJA (folder baza-znanja/): uputstva za korisnike berze.
 *
 *   baza-znanja/baza-znanja.php      – ovaj fajl: učitavanje, ekrani, šabloni
 *   baza-znanja/inc/registracija.php – CPT fc_kb ("Baza znanja") + taksonomije:
 *                                       fc_kb_kategorija (hijerarhijska – oblast), fc_kb_uloga (za koga), fc_kb_oznaka (oznake)
 *                                       meta _fc_kb_kljucevi – ključevi uputstava "?" u aplikaciji (zarezom)
 *   baza-znanja/inc/pomoc.php        – fc_pomoc( 'kljuc' ) = dugme "?" pored opcije → popup sa kratkim uputstvom i linkom
 *   baza-znanja/inc/sadrzaj.php      – početni članci (sadrzaj/clanci.php) → wp_posts (ponovljivo, ne gazi izmene)
 *   baza-znanja/views/arhiva.php     – /baza-znanja/ (pretraga, oblasti, za koga) i stranice kategorija/uloga
 *   baza-znanja/views/clanak.php     – jedan članak (sadržaj iz blok editora + bočni meni + povezani članci)
 *   baza-znanja/README.md            – kako se dodaje uputstvo i ključ
 *
 * Članci se pišu i menjaju u WP adminu: Baza znanja → Dodaj (Gutenberg). U polju "Ključevi uputstava"
 * upisuje se ključ (npr. nalog-za-prevoz) – svako "?" sa tim ključem u aplikaciji otvara ovaj članak.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

foreach ( array( 'registracija', 'pomoc', 'sadrzaj' ) as $fc_kb_deo ) {
	require_once FC_DIR . '/baza-znanja/inc/' . $fc_kb_deo . '.php';
}

add_filter(
	'fc_shortcodes',
	function ( $kodovi ) {
		$kodovi['fc_kb_arhiva'] = array( 'baza-znanja/views/arhiva', array() );
		$kodovi['fc_kb_clanak'] = array( 'baza-znanja/views/clanak', array() );
		return $kodovi;
	}
);

// Šabloni blok teme: templates/archive-fc_kb.html, single-fc_kb.html, taxonomy-fc_kb_{kategorija|uloga|oznaka}.html
// (header + ekran fc_kb_arhiva / fc_kb_clanak + footer).
