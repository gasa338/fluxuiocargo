<?php
/**
 * Title: Transportna berza – Za nalogodavce
 * Slug: fluxiocargo/fc-za-nalogodavce
 * Categories: fluxiocargo
 * Post Types: page
 * Description: Prednosti za nalogodavce i špeditere: objava tereta, više mesta utovara, slobodni kamioni.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

echo fc_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	fc_b_p( 'Za nalogodavce i špeditere', 'fc-nadnaslov' )
	. fc_b_naslov( 'Prevoznik za vaš teret – danas', 1, 'fc-display' )
	. fc_b_p( 'Objavite teret za par minuta: mesto i period utovara i istovara, tip vozila, nadgradnju i težinu. Prevoznici vas kontaktiraju telefonom ili mejlom – kako vi izaberete.', 'fc-uvod' )
	. fc_b_dugmad( array( array( 'Objavi teret', fc_b_url( 'register' ) ), array( 'Slobodni kamioni', fc_b_url( 'trucks' ), 'outline' ) ) ),
	'fc-hero'
);

echo fc_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	fc_b_naslov( 'Zašto berza', 2, 'fc-naslov-sekcije' )
	. fc_b_kolone(
		array(
			array( 'Više mesta utovara i istovara', 'Zbirni tereti sa više adresa u jednom oglasu, svaka sa svojim datumom.' ),
			array( 'Slobodni kamioni', 'Pogledajte ko je slobodan u vašem gradu i kuda ide – i javite se prvi.' ),
			array( 'Skladišta', 'Suvo, hladnjača, carinsko ili otvoreno skladište – na istom nalogu.' ),
		)
	)
);
