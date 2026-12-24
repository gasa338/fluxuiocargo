<?php
/**
 * Title: Stranica usluge firme
 * Slug: fluxiocargo/usluga-firme
 * Categories: fc-sekcije
 * Post Types: fc_service, page
 * Keywords: usluga, firma, špedicija, carinjenje
 * Viewport Width: 1400
 * Description: Šablon prezentacije dodatne usluge firme: zaglavlje, šta je uključeno, prednosti, koraci, područje rada, pitanja i poziv na upit. Tekstove zamenite podacima koje je poslala firma.
 *
 * Isti raspored pravi fc_usluga_stranica_html() (berza/inc/stranice-usluga.php) za primere usluga.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

echo fc_usluga_stranica_html( // phpcs:ignore WordPress.Security.EscapeOutput
	array(
		'nadnaslov' => 'Vrsta usluge · Naziv firme',
		'naziv'     => 'Naziv usluge <strong>u jednoj rečenici</strong>',
		'uvod'      => 'Dve-tri rečenice: šta firma radi, za koga i po čemu se razlikuje.',
		'slika'     => fc_img( 'warehouse.jpg' ),
		'opis'      => 'Kratak opis usluge – kako izgleda saradnja i šta klijent dobija.',
		'ukljuceno' => array( 'Prva stavka usluge', 'Druga stavka usluge', 'Treća stavka usluge', 'Četvrta stavka usluge', 'Peta stavka usluge' ),
		'prednosti' => array(
			array( 'clock', 'Prednost 1', 'Kratko objašnjenje prednosti.' ),
			array( 'shield', 'Prednost 2', 'Kratko objašnjenje prednosti.' ),
			array( 'route', 'Prednost 3', 'Kratko objašnjenje prednosti.' ),
		),
		'koraci'    => array(
			array( 'Upit', 'Šta klijent šalje u upitu.' ),
			array( 'Ponuda', 'Kako i kada stiže ponuda.' ),
			array( 'Realizacija', 'Kako se usluga izvršava.' ),
		),
		'podrucje'  => 'Države, gradovi i granični prelazi na kojima firma radi.',
		'pitanja'   => array( 'Često pitanje klijenata?' => 'Kratak odgovor.' ),
	)
);
