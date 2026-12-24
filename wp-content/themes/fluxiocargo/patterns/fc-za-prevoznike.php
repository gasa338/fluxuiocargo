<?php
/**
 * Title: Transportna berza – Za prevoznike
 * Slug: fluxiocargo/fc-za-prevoznike
 * Categories: fluxiocargo
 * Post Types: page
 * Description: Prednosti za transportne firme i vozače sa kamionom: tereti, vozni park, slobodni kamioni.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

echo fc_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	fc_b_p( 'Za prevoznike i vozače', 'fc-nadnaslov' )
	. fc_b_naslov( 'Manje praznih tura, više posla', 1, 'fc-display' )
	. fc_b_p( 'Hiljade utovara iz Srbije i Evrope na jednom mestu. Pronađite teret za povratnu turu ili objavite gde vam je kamion slobodan – nalogodavci vas zovu direktno.', 'fc-uvod' )
	. fc_b_dugmad( array( array( 'Pogledaj utovare', fc_b_url( 'loads' ) ), array( 'Registruj se', fc_b_url( 'register' ), 'outline' ) ) ),
	'fc-hero'
);

echo fc_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	fc_b_naslov( 'Šta dobijate', 2, 'fc-naslov-sekcije' )
	. fc_b_kolone(
		array(
			array( 'Pretraga utovara', 'Filteri po državi i gradu utovara i istovara, tipu vozila, nadgradnji, težini, dužini (LDM) i datumu. Kilometraža i mapa rute uz svaki teret.' ),
			array( 'Vozni park', 'Unesite kamione i prikolice jednom – pri objavi slobodnog kamiona samo izaberete vozilo.' ),
			array( 'Ceo tim na jednom nalogu', 'Dispečeri i vozači dobijaju svoje naloge pod istom firmom i istom pretplatom.' ),
		)
	)
);

echo fc_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	fc_b_naslov( 'Vozač sa sopstvenim kamionom?', 2, 'fc-naslov-sekcije' )
	. fc_b_p( 'Registrujte se kao <strong>vozač sa kamionom (preduzetnik)</strong> – PIB nije obavezan, a kamion unosite odmah pri registraciji.' )
	. fc_b_dugmad( array( array( 'Otvori nalog', fc_b_url( 'register' ) ) ) ),
	'fc-sekcija fc-sekcija-siva'
);
