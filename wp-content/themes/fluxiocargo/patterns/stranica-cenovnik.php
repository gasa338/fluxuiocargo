<?php
/**
 * Title: Stranica – Cenovnik (paketi, plaćanje, obaveštenja, uloge, česta pitanja)
 * Slug: fluxiocargo/stranica-cenovnik
 * Categories: fc-sekcije
 * Post Types: page
 * Keywords: cenovnik, paketi, pretplata
 * Viewport Width: 1400
 * Description: Ceo sadržaj stranice Cenovnik. Paketi i cene su živi blok (fc_paketi) – menjaju se u podešavanjima.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_paketi = '<!-- wp:group {"align":"wide","layout":{"type":"default"}} --><div class="wp-block-group alignwide"><!-- wp:fc/ekran {"ekran":"fc_paketi"} /--></div><!-- /wp:group -->';

$fc_ukljuceno = '<!-- wp:columns {"align":"wide"} --><div class="wp-block-columns alignwide"><!-- wp:column --><div class="wp-block-column"><!-- wp:group {"className":"is-style-fc-kartica","layout":{"type":"default"}} --><div class="wp-block-group is-style-fc-kartica">'
	. '<!-- wp:heading {"level":3,"fontSize":"large"} --><h3 class="wp-block-heading has-large-font-size">Pretplata na berzu</h3><!-- /wp:heading -->'
	. '<!-- wp:list {"className":"is-style-fc-cekirano","fontSize":"small"} --><ul class="wp-block-list is-style-fc-cekirano has-small-font-size">'
	. implode(
		'',
		array_map(
			fn( $t ) => '<!-- wp:list-item --><li>' . esc_html( $t ) . '</li><!-- /wp:list-item -->',
			array( 'Objava i pregled utovara (domaćih i međunarodnih)', 'Objava slobodnih kamiona, skladišta i ostalih usluga', 'Detalji oglasa, kontakt oglašivača, mapa rute i distanca', 'Prijave na oglase i ekskluzivno preuzimanje', 'Profili firmi i vozača, praćenje partnera', 'Neograničen broj korisnika u firmi + 1 administrator naloga', 'Vozni park, istorija naloga i izvoz podataka' )
		)
	)
	. '</ul><!-- /wp:list --></div><!-- /wp:group --></div><!-- /wp:column -->'
	. '<!-- wp:column --><div class="wp-block-column"><!-- wp:group {"className":"is-style-fc-kartica","layout":{"type":"default"}} --><div class="wp-block-group is-style-fc-kartica">'
	. '<!-- wp:heading {"level":3,"fontSize":"large"} --><h3 class="wp-block-heading has-large-font-size">WhatsApp obaveštenja (dodatak)</h3><!-- /wp:heading -->'
	. '<!-- wp:list {"className":"is-style-fc-cekirano","fontSize":"small"} --><ul class="wp-block-list is-style-fc-cekirano has-small-font-size">'
	. implode(
		'',
		array_map(
			fn( $t ) => '<!-- wp:list-item --><li>' . esc_html( $t ) . '</li><!-- /wp:list-item -->',
			array( 'Odmah: poruka čim se pojavi utovar za vašu rutu', 'Dnevni pregled: jedna poruka dnevno sa brojem novih utovara', 'Više puta dnevno: pregled u više termina tokom dana', 'Ruta po državama utovara i istovara i tipu vozila', 'Link vodi pravo na filtriranu listu utovara', 'Pauzirate i menjate rutu kad god hoćete' )
		)
	)
	. '</ul><!-- /wp:list --></div><!-- /wp:group --></div><!-- /wp:column --></div><!-- /wp:columns -->';

echo fc_b_zaglavlje_stranice( 'Cenovnik', 'Jasni paketi, <strong>bez skrivenih troškova</strong>', 'Jedna mesečna pretplata za celu firmu i, po želji, obaveštenja o novim utovarima na WhatsApp. Plaćanje isključivo online.' ); // phpcs:ignore WordPress.Security.EscapeOutput

echo fc_b_sekcija_centar( 'Paketi', 'Paketi i cene', 'Sve aktuelne cene na jednom mestu – pretplata i dodaci.', $fc_paketi, 'base' ); // phpcs:ignore WordPress.Security.EscapeOutput

echo fc_b_sekcija_centar( 'Šta je uključeno', 'Šta dobijate', '', $fc_ukljuceno, 'white' ); // phpcs:ignore WordPress.Security.EscapeOutput

echo fc_b_sekcija_centar( // phpcs:ignore WordPress.Security.EscapeOutput
	'Plaćanje',
	'Kako funkcioniše plaćanje',
	'Bez ugovora i bez iznenađenja – o svemu dobijate obaveštenje mejlom.',
	fc_b_koraci(
		array(
			array( 'Registracija i probni period', 'Otvorite nalog za firmu ili kao vozač. Nova firma dobija besplatan probni period sa punim pristupom berzi.' ),
			array( 'Plaćanje online', 'Pretplatu plaćate karticom preko sajta. Pretplata se aktivira odmah po uplati i važi mesec dana.' ),
			array( 'Podsetnici i 2 dana gratis', 'Pre isteka stiže podsetnik mejlom. Ako uplata kasni, nalog radi još 2 dana (uz mejl svakog dana), pa se pristup obustavlja do uplate.' ),
			array( 'Automatska obnova – po izboru', 'Vlasnik firme bira da li se pretplata obnavlja sama. Svaka promena se potvrđuje zvaničnim mejlom.' ),
		)
	),
	'base'
);

echo fc_b_sekcija_centar( 'Dodatak', 'Kad koji WhatsApp paket ima smisla', '', fc_b_kartice( // phpcs:ignore WordPress.Security.EscapeOutput
	array(
		array( 'bell', 'Odmah', 'Za prevoznike kojima je bitna brzina: prvi saznate za utovar na svojoj ruti i prvi se javite.' ),
		array( 'clock', 'Dnevni pregled', 'Za one koji planiraju unapred: jedna jutarnja poruka sa brojem novih utovara i linkom na listu.' ),
		array( 'chart', 'Više puta dnevno', 'Kompromis: pregled ujutru, u podne i popodne – bez poruke za svaki utovar.' ),
	)
), 'white' );

echo fc_b_sekcija_centar( 'Firma', 'Jedna pretplata – cela firma', 'Pretplata se vodi na firmi i važi za sve njene korisnike.', fc_b_kartice( // phpcs:ignore WordPress.Security.EscapeOutput
	array(
		array( 'shield', 'Vlasnik firme', 'Plaća, menja podatke firme, dodeljuje uloge i bira automatsku obnovu pretplate.' ),
		array( 'users', 'Administrator naloga', 'Jedan po firmi: vodi sve oglase, prijave, zaposlene i plaćanje – bez izmene podataka firme.' ),
		array( 'truck', 'Zaposleni i vozači', 'Neograničen broj korisnika: objavljuju i vode svoje oglase, prate partnere.' ),
	)
), 'base' );

echo fc_b_sekcija_centar( // phpcs:ignore WordPress.Security.EscapeOutput
	'Pitanja',
	'Česta pitanja o plaćanju',
	'',
	fc_b_pitanja(
		array(
			'Da li moram da platim odmah posle registracije?'       => 'Ne. Nova firma dobija probni period sa punim pristupom. Pre njegovog isteka dobićete podsetnik mejlom.',
			'Šta se dešava kad pretplata istekne?'                  => 'Nalog radi još 2 dana (gratis period) i svakog dana dobijate mejl. Posle toga pristup detaljima oglasa i objavi se obustavlja dok ne platite – podaci i oglasi ostaju sačuvani.',
			'Da li gubim dane ako platim ranije?'                   => 'Ne. Uplata pre isteka ili u gratis periodu nastavlja se na postojeći datum isteka.',
			'Kako radi automatska obnova?'                          => 'Ako je vlasnik uključi, nekoliko dana pre isteka pripremamo račun za sledeći mesec: sačuvana kartica se naplaćuje automatski ili dobijate link za plaćanje jednim klikom. Isključuje se u Moj nalog → Pretplata, uz potvrdu mejlom.',
			'Da li svaki korisnik u firmi plaća posebno?'           => 'Ne. Pretplata je na firmi i važi za sve korisnike te firme, bez ograničenja broja.',
			'Da li su WhatsApp obaveštenja obavezna?'               => 'Nisu. To je dodatak: plaćate ga samo ako želite nove utovare na telefonu. Bez njega i dalje dobijate obaveštenja mejlom o firmama koje pratite.',
			'Kako dobijam račun?'                                   => 'Račun za svaku uplatu je dostupan u Moj nalog → Pretplata (istorija uplata) i stiže mejlom posle plaćanja.',
		)
	),
	'white'
);
?>
<!-- wp:pattern {"slug":"fluxiocargo/poziv"} /-->
