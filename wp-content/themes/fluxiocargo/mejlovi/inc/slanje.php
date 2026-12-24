<?php
/**
 * Primena podešavanja iz "Berza → Mejlovi" na svaki mejl aplikacije + dnevnik poslatih.
 *
 * Svi mejlovi idu kroz fc_send_email() (inc/mejlovi.php), koja ovde:
 *   1. proverava da li je mejl uključen                    fc_mejl_ukljucen()
 *   2. menja naslov / zaglavlje / tekst ako ih je admin uneo fc_mejl_primeni()
 *   3. upisuje rezultat u dnevnik                           fc_mejl_dnevnik_upis()
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Da li je mejl uključen.
 *
 * @param string $tip Ključ (ime šablona).
 * @return bool
 */
function fc_mejl_ukljucen( $tip ) {
	return ! empty( fc_mejl_tip_podesavanja( $tip )['ukljucen'] );
}

/**
 * Primenjuje admin izmene na naslov i sadržaj.
 *
 * @param string $tip      Ključ.
 * @param string $naslov   Naslov iz šablona.
 * @param string $sadrzaj  HTML sadržaj iz šablona.
 * @param array  $args     Promenljive šablona (za {ime}, {firma}).
 * @param string $za       Primalac (prvi).
 * @return array [predmet, zaglavlje, html_sadrzaj]
 */
function fc_mejl_primeni( $tip, $naslov, $sadrzaj, $args = array(), $za = '' ) {
	$p        = fc_mejl_tip_podesavanja( $tip );
	$korisnik = is_email( $za ) ? get_user_by( 'email', $za ) : false;
	$firma    = isset( $args['company'] ) && is_object( $args['company'] ) ? $args['company']->name : '';
	$zamene   = array(
		'{naslov}' => $naslov,
		'{ime}'    => $korisnik ? $korisnik->display_name : ( $args['name'] ?? '' ),
		'{firma}'  => $firma,
		'{sajt}'   => FC_NAZIV,
		'{url}'    => home_url( '/' ),
	);

	$predmet   = trim( strtr( '' !== trim( $p['naslov'] ) ? $p['naslov'] : '{naslov}', $zamene ) );
	$zaglavlje = trim( strtr( '' !== trim( $p['zaglavlje'] ) ? $p['zaglavlje'] : '', $zamene ) );

	if ( '' !== trim( $p['tekst'] ) ) {
		// Sopstveni tekst: običan tekst (linkovi klikabilni), {sadrzaj} = sadržaj iz šablona.
		$delovi  = explode( '{sadrzaj}', strtr( $p['tekst'], $zamene ) );
		$delovi  = array_map( fn( $d ) => nl2br( make_clickable( esc_html( $d ) ) ), $delovi );
		$sadrzaj = implode( $sadrzaj, $delovi );
	}
	return array( $predmet, $zaglavlje, $sadrzaj );
}

/* -------------------------------------------------------------------------
 * Dnevnik poslatih mejlova (poslednjih 300, vidi samo administrator)
 * ---------------------------------------------------------------------- */

/**
 * Dnevnik.
 *
 * @return array
 */
function fc_mejl_dnevnik() {
	return (array) get_option( 'fc_mejl_dnevnik', array() );
}

/**
 * Upis u dnevnik.
 *
 * @param string $tip    Ključ.
 * @param string $za     Primaoci.
 * @param string $naslov Naslov.
 * @param string $status poslat | greška | isključen.
 */
function fc_mejl_dnevnik_upis( $tip, $za, $naslov, $status ) {
	$d = fc_mejl_dnevnik();
	array_unshift(
		$d,
		array(
			'vreme'  => current_time( 'mysql' ),
			'tip'    => $tip,
			'za'     => is_array( $za ) ? implode( ', ', $za ) : (string) $za,
			'naslov' => mb_substr( wp_strip_all_tags( (string) $naslov ), 0, 200 ),
			'status' => $status,
		)
	);
	update_option( 'fc_mejl_dnevnik', array_slice( $d, 0, (int) apply_filters( 'fc_mejl_dnevnik_broj', 300 ) ), false );
}

/**
 * Broj poslatih po vrsti (iz dnevnika).
 *
 * @return array
 */
function fc_mejl_dnevnik_brojevi() {
	$out = array();
	foreach ( fc_mejl_dnevnik() as $r ) {
		if ( 'poslat' === $r['status'] ) {
			$out[ $r['tip'] ] = ( $out[ $r['tip'] ] ?? 0 ) + 1;
		}
	}
	return $out;
}
