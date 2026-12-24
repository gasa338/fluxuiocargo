<?php
/**
 * Poruke korisniku nakon akcija (flash poruke).
 *
 * Princip: handler forme uradi posao i preusmeri na stranicu sa ?fc_notice=kod.
 * Šablon pozove fc_render_notices() koji kod prevede u tekst iz fc_notice_messages().
 *
 *   fc_redirect( $url, 'load_saved' );          // uspeh
 *   fc_redirect( $url, 'required_fields' );     // greška (tip je u definiciji poruke)
 *
 * Dodavanje nove poruke: filter 'fc_notice_messages' ili novi red u nizu ispod.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sve poruke: kod => [tip (success|error|info), tekst].
 *
 * @return array
 */
function fc_notice_messages() {
	return apply_filters(
		'fc_notice_messages',
		array(
			// Opšte.
			'invalid_request'   => array( 'error', __( 'Zahtev nije validan. Osvežite stranu i pokušajte ponovo.', 'fluxiocargo' ) ),
			'required_fields'   => array( 'error', __( 'Popunite sva obavezna polja.', 'fluxiocargo' ) ),
			'no_access'         => array( 'error', __( 'Nemate pravo pristupa ovoj akciji.', 'fluxiocargo' ) ),
			'subscription_req'  => array( 'info', __( 'Vaša pretplata je istekla. Produžite pretplatu da biste nastavili da koristite berzu.', 'fluxiocargo' ) ),
			'login_required'    => array( 'info', __( 'Prijavite se da biste nastavili.', 'fluxiocargo' ) ),

			// Nalog.
			'registered'        => array( 'success', __( 'Uspešno ste se registrovali! Proverite email i potvrdite nalog klikom na link.', 'fluxiocargo' ) ),
			'email_exists'      => array( 'error', __( 'Korisnik sa ovom email adresom već postoji.', 'fluxiocargo' ) ),
			'tax_id_exists'     => array( 'error', __( 'Firma sa ovim PIB-om je već registrovana. Obratite se administratoru firme da vas doda kao korisnika.', 'fluxiocargo' ) ),
			'password_short'    => array( 'error', __( 'Lozinka mora imati najmanje 8 karaktera.', 'fluxiocargo' ) ),
			'terms_required'    => array( 'error', __( 'Morate prihvatiti uslove korišćenja.', 'fluxiocargo' ) ),
			'activated'         => array( 'success', __( 'Nalog je aktiviran. Možete se prijaviti.', 'fluxiocargo' ) ),
			'activation_failed' => array( 'error', __( 'Link za aktivaciju nije ispravan ili je već iskorišćen.', 'fluxiocargo' ) ),
			'login_failed'      => array( 'error', __( 'Pogrešan email ili lozinka.', 'fluxiocargo' ) ),
			'not_activated'     => array( 'error', __( 'Nalog još nije aktiviran. Proverite email (i spam folder).', 'fluxiocargo' ) ),
			'logged_out'        => array( 'info', __( 'Uspešno ste se odjavili.', 'fluxiocargo' ) ),
			'company_saved'     => array( 'success', __( 'Podaci o firmi su sačuvani.', 'fluxiocargo' ) ),
			'member_added'      => array( 'success', __( 'Korisnik je dodat i dobio je email za postavljanje lozinke.', 'fluxiocargo' ) ),
			'member_removed'    => array( 'success', __( 'Korisnik je uklonjen.', 'fluxiocargo' ) ),
			'member_role_saved' => array( 'success', __( 'Uloga je promenjena. Korisnik je obavešten mejlom.', 'fluxiocargo' ) ),
			'manager_exists'    => array( 'error', __( 'Firma već ima administratora naloga. Prvo njega vratite na „Zaposleni”.', 'fluxiocargo' ) ),
			'auto_renew_on'     => array( 'success', __( 'Automatska obnova pretplate je uključena. Potvrda je poslata mejlom.', 'fluxiocargo' ) ),
			'auto_renew_off'    => array( 'success', __( 'Automatska obnova pretplate je isključena. Potvrda je poslata mejlom.', 'fluxiocargo' ) ),
			'followed'          => array( 'success', __( 'Pratite ovu firmu – javićemo vam kad objavi novi oglas.', 'fluxiocargo' ) ),
			'unfollowed'        => array( 'success', __( 'Više ne pratite ovu firmu.', 'fluxiocargo' ) ),
			'wa_saved'          => array( 'success', __( 'Podešavanja obaveštenja su sačuvana.', 'fluxiocargo' ) ),
			'wa_phone'          => array( 'error', __( 'Unesite ispravan broj mobilnog telefona (npr. 064 123 4567).', 'fluxiocargo' ) ),
			'password_changed'  => array( 'success', __( 'Lozinka je promenjena.', 'fluxiocargo' ) ),
			'password_wrong'    => array( 'error', __( 'Trenutna lozinka nije tačna.', 'fluxiocargo' ) ),
			'password_mismatch' => array( 'error', __( 'Nove lozinke se ne podudaraju.', 'fluxiocargo' ) ),
			'vehicle_saved'     => array( 'success', __( 'Vozilo je sačuvano.', 'fluxiocargo' ) ),
			'vehicle_deleted'   => array( 'success', __( 'Vozilo je obrisano.', 'fluxiocargo' ) ),

			// Oglasi.
			'load_saved'        => array( 'success', __( 'Teret je sačuvan i objavljen.', 'fluxiocargo' ) ),
			'load_deleted'      => array( 'success', __( 'Teret je obrisan.', 'fluxiocargo' ) ),
			'truck_saved'       => array( 'success', __( 'Slobodan kamion je objavljen.', 'fluxiocargo' ) ),
			'truck_deleted'     => array( 'success', __( 'Oglas za kamion je obrisan.', 'fluxiocargo' ) ),
			'warehouse_saved'   => array( 'success', __( 'Skladište je objavljeno.', 'fluxiocargo' ) ),
			'warehouse_deleted' => array( 'success', __( 'Skladište je obrisano.', 'fluxiocargo' ) ),

			'service_saved'     => array( 'success', __( 'Usluga je objavljena.', 'fluxiocargo' ) ),
			'service_deleted'   => array( 'success', __( 'Usluga je obrisana.', 'fluxiocargo' ) ),

			// Prijave i preuzimanje.
			'application_sent'    => array( 'success', __( 'Prijava je poslata. Oglašivač je dobio obaveštenje mejlom.', 'fluxiocargo' ) ),
			'application_updated' => array( 'success', __( 'Prijava je ažurirana.', 'fluxiocargo' ) ),
			'listing_claimed'     => array( 'success', __( 'Oglas je preuzet - zatvoren je za ostale. Kontakt oglašivača je ispod.', 'fluxiocargo' ) ),
			'listing_closed'      => array( 'error', __( 'Ovaj oglas je već preuzet i zatvoren za nove prijave.', 'fluxiocargo' ) ),
			'listing_reopened'    => array( 'success', __( 'Oglas je ponovo otvoren za prijave.', 'fluxiocargo' ) ),

			// Pretplata.
			'subscription_paid' => array( 'success', __( 'Hvala! Pretplata je produžena.', 'fluxiocargo' ) ),
		)
	);
}

/**
 * Preusmerava na URL sa kodom poruke i prekida izvršavanje.
 *
 * @param string $url  Odredište.
 * @param string $code Kod poruke (ključ iz fc_notice_messages()).
 */
function fc_redirect( $url, $code = '' ) {
	$url = remove_query_arg( array( 'fc_notice' ), $url );
	if ( $code ) {
		$url = add_query_arg( 'fc_notice', $code, $url );
	}
	wp_safe_redirect( $url );
	exit;
}

/**
 * URL sa kog je došla forma (za vraćanje nakon greške).
 *
 * @param string $fallback Ako nema referera.
 * @return string
 */
function fc_back_url( $fallback = '' ) {
	$ref = wp_get_referer();
	return $ref ? $ref : ( $fallback ? $fallback : home_url( '/' ) );
}

/**
 * Preusmerava nazad na formu uz grešku i čuva unete vrednosti (da korisnik ne kuca ponovo).
 * Vrednosti se čuvaju 10 minuta u transient-u, a forma ih čita sa fc_old( 'polje' ).
 *
 * @param string $url  Odredište.
 * @param string $code Kod greške.
 * @param array  $data Uneti podaci ($_POST bez lozinki).
 */
function fc_redirect_with_input( $url, $code, $data ) {
	unset( $data['password'], $data['password2'], $data['current_password'], $data['_wpnonce'] );
	$token = wp_generate_password( 12, false );
	set_transient( 'fc_old_' . $token, $data, 10 * MINUTE_IN_SECONDS );
	fc_redirect( add_query_arg( 'fc_form', $token, $url ), $code );
}

/**
 * Prethodno uneta vrednost polja (nakon greške u formi).
 *
 * @param string $key     Ime polja.
 * @param mixed  $default Podrazumevano (npr. vrednost iz baze kod izmene).
 * @return mixed
 */
function fc_old( $key, $default = '' ) {
	static $data = null;
	if ( null === $data ) {
		$token = fc_request( 'fc_form' );
		$data  = $token ? (array) get_transient( 'fc_old_' . preg_replace( '/[^A-Za-z0-9]/', '', $token ) ) : array();
	}
	return $data[ $key ] ?? $default;
}

/**
 * HTML poruke iz ?fc_notice= (prazno ako je nema). Okvir ekrana (inc/shortcodes.php) je ispisuje sam.
 *
 * @return string
 */
function fc_notice_html() {
	$code     = fc_request( 'fc_notice' );
	$messages = fc_notice_messages();
	if ( ! $code || empty( $messages[ $code ] ) ) {
		return '';
	}
	return fc_view_html(
		'partials/poruka',
		array(
			'type'    => $messages[ $code ][0],
			'message' => $messages[ $code ][1],
		)
	);
}

/**
 * Ispisuje poruku (za ekrane van okvira, npr. forme u modalu).
 */
function fc_render_notices() {
	echo fc_notice_html(); // phpcs:ignore WordPress.Security.EscapeOutput
}
