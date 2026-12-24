<?php
/**
 * Title: Transportna berza – Kako funkcioniše
 * Slug: fluxiocargo/fc-kako-funkcionise
 * Categories: fluxiocargo
 * Post Types: page
 * Description: Tri koraka: nalog, objava/pretraga, dogovor. Pretplata i gratis period.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

echo fc_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	fc_b_p( 'Vodič', 'fc-nadnaslov' )
	. fc_b_naslov( 'Kako funkcioniše Transportna berza', 1, 'fc-display' )
	. fc_b_p( 'Berza povezuje one koji imaju robu za prevoz sa prevoznicima i vozačima koji imaju slobodan kamion. Objava oglasa traje par minuta, a kontakt je direktan – bez posrednika i provizije.', 'fc-uvod' ),
	'fc-hero'
);

echo fc_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	fc_b_naslov( 'Tri koraka do sledeće ture', 2, 'fc-naslov-sekcije' )
	. fc_b_kolone(
		array(
			array( '1. Otvorite nalog', 'Registrujte firmu, transportnu kompaniju ili sebe kao vozača sa kamionom. Nalog aktivirate klikom na link iz mejla.' ),
			array( '2. Objavite ili pretražite', 'Objavite utovar, slobodan kamion ili skladište. Filtrirajte ponude po državi, gradu, tipu vozila, nadgradnji, težini i datumu.' ),
			array( '3. Dogovorite posao', 'Kontakt podaci oglašivača su odmah vidljivi članovima – pozovite ili pošaljite email direktno.' ),
		)
	)
);

echo fc_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	fc_b_naslov( 'Pretplata', 2, 'fc-naslov-sekcije' )
	. fc_b_lista(
		array(
			'Plaćanje je <strong>isključivo online</strong> i pretplata se aktivira odmah.',
			'Jedna uplata važi <strong>mesec dana</strong> za celu firmu i sve njene korisnike.',
			'Posle isteka nalog radi još <strong>2 dana gratis</strong>, a podsetnik stiže mejlom pre isteka i tokom gratis perioda.',
			'Novi nalozi dobijaju probni period.',
		)
	)
	. fc_b_dugmad( array( array( 'Otvori nalog', fc_b_url( 'register' ) ), array( 'Cenovnik', fc_b_url( 'pricing' ), 'outline' ) ) ),
	'fc-sekcija fc-sekcija-siva'
);
