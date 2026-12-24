<?php
/**
 * Slanje HTML mejlova preko wp_mail() i šablona iz views/mejlovi/.
 *
 *   fc_send_email( $to, 'activation', [ 'name' => 'Marko', 'link' => '...' ] );
 *
 * Šablon views/mejlovi/{ime}.php MORA da postavi promenljivu $subject i ispiše telo mejla.
 * Spisak svih mejlova, uključivanje/isključivanje, izmena naslova i teksta, pregled i dnevnik:
 * modul mejlovi/ (Berza → Mejlovi).
 * Telo se automatski umotava u views/mejlovi/layout.php (logo, boje, futer).
 * Child tema može da pregazi šablon tako što napravi isti fajl u svom views/mejlovi/.
 *
 * Postojeći šabloni:
 *   activation             link za aktivaciju naloga
 *   welcome                dobrodošlica nakon aktivacije
 *   member-invite          dodat novi korisnik u firmu (link za postavljanje lozinke)
 *   admin-new-company      obaveštenje administratoru o novoj registraciji
 *   subscription-reminder  pretplata ističe za X dana / danas
 *   subscription-grace     pretplata istekla - gratis period traje
 *   subscription-expired   gratis period prošao, nalog blokiran
 *   subscription-extended  potvrda uplate
 *
 * Filteri: fc_email_args ( $args, $template ), fc_email_headers ( $headers, $template )
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pravi naslov i telo mejla iz šablona (sa izmenama iz Berza → Mejlovi), bez slanja.
 * Koristi se za slanje, pregled i probni mejl.
 *
 * @param string $template Ime šablona (bez .php).
 * @param array  $args     Promenljive za šablon.
 * @param string $to       Primalac (za {ime}).
 * @return array|null [subject, body, html (bool)]
 */
function fc_email_render( $template, $args = array(), $to = '' ) {
	$args = apply_filters( 'fc_email_args', $args, $template );
	$file = locate_template( 'views/mejlovi/' . sanitize_file_name( $template ) . '.php' );
	if ( ! $file ) {
		return null;
	}

	$subject = '';
	ob_start();
	extract( $args, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract
	include $file;
	$content = ob_get_clean();

	list( $subject, $heading, $content ) = function_exists( 'fc_mejl_primeni' ) ? fc_mejl_primeni( $template, $subject, $content, $args, $to ) : array( $subject, '', $content );

	$opste = function_exists( 'fc_mejl_podesavanja' ) ? fc_mejl_podesavanja() : array( 'format' => 'html', 'podnozje' => '' );
	if ( 'tekst' === $opste['format'] ) {
		$text = wp_strip_all_tags( preg_replace( array( '#<br\s*/?>#i', '#</p>#i', '#<a [^>]*href="([^"]+)"[^>]*>(.*?)</a>#i' ), array( "\n", "\n\n", '$2 ($1)' ), $content ) );
		return array(
			'subject' => $subject,
			'body'    => trim( html_entity_decode( $text ) ) . "\n\n—\n" . $opste['podnozje'],
			'html'    => false,
		);
	}
	return array(
		'subject' => $subject,
		'body'    => fc_email_wrap( $content, $subject, $heading, $opste['podnozje'] ),
		'html'    => true,
	);
}

/**
 * Šalje mejl iz šablona. Mejl koji je isključen u Berza → Mejlovi se ne šalje (beleži se u dnevnik).
 * NAČIN slanja (SMTP/API) nije deo teme – wp_mail() predaje mejl serveru ili servisu (npr. Brevo).
 *
 * @param string|array $to       Primaoci.
 * @param string       $template Ime šablona (bez .php) = ključ u fc_mejl_tipovi().
 * @param array        $args     Promenljive za šablon (dostupne kao $args['...'] i kao promenljive).
 * @return bool
 */
function fc_send_email( $to, $template, $args = array() ) {
	$to = array_values( array_unique( array_filter( (array) $to, 'is_email' ) ) );
	if ( ! $to ) {
		return false;
	}
	if ( function_exists( 'fc_mejl_ukljucen' ) && ! fc_mejl_ukljucen( $template ) && empty( $GLOBALS['fc_mejl_probni'] ) ) {
		fc_mejl_dnevnik_upis( $template, $to, $template, 'isključen' );
		return false;
	}

	$poruka = fc_email_render( $template, $args, $to[0] );
	if ( ! $poruka ) {
		return false;
	}

	$headers = array( 'From: ' . fc_email_from_name() . ' <' . fc_email_from_address() . '>' );
	if ( $poruka['html'] ) {
		$headers[] = 'Content-Type: text/html; charset=UTF-8';
	}
	$headers = apply_filters( 'fc_email_headers', $headers, $template );

	$ok = wp_mail( $to, $poruka['subject'], $poruka['body'], $headers );
	if ( function_exists( 'fc_mejl_dnevnik_upis' ) ) {
		fc_mejl_dnevnik_upis( $template, $to, $poruka['subject'], $ok ? 'poslat' : 'greška' );
	}
	return $ok;
}

/**
 * Umotava sadržaj u layout (views/mejlovi/layout.php).
 *
 * @param string $content  Telo.
 * @param string $subject  Naslov.
 * @param string $heading  Zaglavlje u mejlu (opciono).
 * @param string $podnozje Tekst podnožja (opciono).
 * @return string
 */
function fc_email_wrap( $content, $subject, $heading = '', $podnozje = '' ) {
	ob_start();
	include locate_template( 'views/mejlovi/layout.php' );
	return ob_get_clean();
}

/**
 * Ime pošiljaoca.
 *
 * @return string
 */
function fc_email_from_name() {
	$ime = function_exists( 'fc_mejl_podesavanja' ) ? fc_mejl_podesavanja()['od_ime'] : '';
	return apply_filters( 'fc_email_from_name', $ime ? $ime : get_bloginfo( 'name' ) );
}

/**
 * Adresa pošiljaoca (noreply@domen).
 *
 * @return string
 */
function fc_email_from_address() {
	$adresa = function_exists( 'fc_mejl_podesavanja' ) ? fc_mejl_podesavanja()['od_adresa'] : '';
	if ( is_email( $adresa ) ) {
		return apply_filters( 'fc_email_from_address', $adresa );
	}
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	$host = preg_replace( '/^www\./', '', (string) $host );
	return apply_filters( 'fc_email_from_address', 'noreply@' . $host );
}

/**
 * Dugme za mejl (inline stilovi - mejl klijenti ne čitaju CSS fajlove).
 *
 * @param string $url   Link.
 * @param string $label Tekst.
 * @return string
 */
function fc_email_button( $url, $label ) {
	return sprintf(
		'<p style="margin:28px 0;"><a href="%s" style="background:%s;color:#ffffff;text-decoration:none;padding:13px 26px;border-radius:999px;font-weight:600;display:inline-block;">%s</a></p>',
		esc_url( $url ),
		esc_attr( fc_brand_color( 'primary' ) ),
		esc_html( $label )
	);
}
