<?php
/**
 * Title: Transportna berza – O nama
 * Slug: fluxiocargo/fc-o-nama
 * Categories: fluxiocargo
 * Post Types: page
 * Description: Ko stoji iza berze i misija.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

echo fc_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	fc_b_p( 'O nama', 'fc-nadnaslov' )
	. fc_b_naslov( 'Iskustvo iz transporta, alat za transport', 1, 'fc-display' )
	. fc_b_p( 'Transportna berza je projekat kompanije sa dugogodišnjim iskustvom u transportu i logistici. Napravili smo alat kakav nam je i samima trebao: brz, jednostavan i bez posrednika.', 'fc-uvod' ),
	'fc-hero'
);

echo fc_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	fc_b_naslov( 'Naša misija', 2, 'fc-naslov-sekcije' )
	. fc_b_p( 'Da svaka tura bude puna. Povezujemo nalogodavce, transportne firme i vozače i dajemo im informacije koje su im potrebne za brzu odluku – rutu, kilometražu, vozilo i direktan kontakt.' )
	. fc_b_naslov( 'Podrška', 2, 'fc-naslov-sekcije' )
	. fc_b_p( 'Tu smo za sva pitanja oko naloga, pretplate i oglasa. <a href="' . esc_url( fc_b_url( 'contact' ) ) . '">Kontaktirajte nas</a>.' )
);
