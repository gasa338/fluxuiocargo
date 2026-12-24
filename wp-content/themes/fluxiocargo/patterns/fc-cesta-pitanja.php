<?php
/**
 * Title: Transportna berza – Česta pitanja
 * Slug: fluxiocargo/fc-cesta-pitanja
 * Categories: fluxiocargo
 * Post Types: page
 * Description: FAQ po grupama. Svaki blok Detalji ide u FAQPage strukturirane podatke.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

echo fc_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	fc_b_p( 'Pomoć', 'fc-nadnaslov' )
	. fc_b_naslov( 'Česta pitanja', 1, 'fc-display' )
	. fc_b_p( 'Odgovori na najčešća pitanja o nalogu, oglasima i pretplati. Ne vidite odgovor? <a href="' . esc_url( fc_b_url( 'contact' ) ) . '">Pišite nam</a>.', 'fc-uvod' ),
	'fc-hero'
);

echo fc_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	fc_b_naslov( 'Nalog', 2, 'fc-naslov-sekcije' )
	. fc_b_faq( 'Ko može da se registruje?', 'Nalogodavci i špediteri, transportne firme i vozači sa sopstvenim kamionom (preduzetnici). Vozaču PIB nije obavezan.' )
	. fc_b_faq( 'Može li više ljudi iz firme da koristi isti nalog?', 'Da. Administrator firme dodaje korisnike u „Moj nalog → Korisnici", a svako se prijavljuje svojim emailom. Pretplata važi za celu firmu.' )
	. fc_b_faq( 'Nisam dobio mejl za aktivaciju.', 'Proverite spam folder. Ako mejl ne stigne za nekoliko minuta, javite nam se preko stranice Kontakt.' )
);

echo fc_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	fc_b_naslov( 'Oglasi', 2, 'fc-naslov-sekcije' )
	. fc_b_faq( 'Ko vidi moje kontakt podatke?', 'Samo registrovani članovi sa aktivnom pretplatom. Gosti vide samo rutu i osnovne podatke, bez naziva firme i kontakta.' )
	. fc_b_faq( 'Mogu li da objavim teret sa više mesta utovara?', 'Da. U formi tereta dodajte dodatna mesta utovara i istovara, svako sa svojim datumom.' )
	. fc_b_faq( 'Koliko dugo se oglas prikazuje?', 'Utovar se prikazuje dok ne prođe datum utovara (uz kratak period posle). Oglas možete i sami da izmenite ili obrišete.' )
);

echo fc_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	fc_b_naslov( 'Pretplata', 2, 'fc-naslov-sekcije' )
	. fc_b_faq( 'Kako se plaća pretplata?', 'Isključivo online, preko sajta. Pretplata se aktivira odmah po plaćanju i važi mesec dana.' )
	. fc_b_faq( 'Šta ako zaboravim da platim?', 'Pre isteka stiže podsetnik mejlom. Posle isteka nalog radi još 2 dana gratis, a uplata u tom periodu se nastavlja na datum isteka – ne gubite dane.' )
	. fc_b_faq( 'Da li se pretplata sama obnavlja?', 'Ne. Nema automatskog skidanja novca – svaki mesec plaćate sami, kada vama odgovara.' ),
	'fc-sekcija fc-sekcija-siva'
);
