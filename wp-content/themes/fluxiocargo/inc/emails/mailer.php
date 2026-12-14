<?php
/**
 * Slanje HTML mejlova preko wp_mail() i šablona iz templates/emails/.
 *
 *   fc_send_email( $to, 'activation', [ 'name' => 'Marko', 'link' => '...' ] );
 *
 * Šablon templates/emails/{ime}.php MORA da postavi promenljivu $subject i ispiše telo mejla.
 * Telo se automatski umotava u templates/emails/layout.php (logo, boje, futer).
 * Child tema može da pregazi šablon tako što napravi isti fajl u svom templates/emails/.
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
 * Šalje mejl iz šablona.
 *
 * @param string|array $to       Primaoci.
 * @param string       $template Ime šablona (bez .php).
 * @param array        $args     Promenljive za šablon (dostupne kao $args['...'] i kao promenljive).
 * @return bool
 */
function fc_send_email( $to, $template, $args = array() ) {
	$to = array_filter( (array) $to, 'is_email' );
	if ( ! $to ) {
		return false;
	}

	$args = apply_filters( 'fc_email_args', $args, $template );
	$file = locate_template( 'templates/emails/' . sanitize_file_name( $template ) . '.php' );
	if ( ! $file ) {
		return false;
	}

	$subject = '';
	ob_start();
	extract( $args, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract
	include $file;
	$content = ob_get_clean();

	$html = fc_email_wrap( $content, $subject );

	$headers = apply_filters(
		'fc_email_headers',
		array(
			'Content-Type: text/html; charset=UTF-8',
			'From: ' . fc_email_from_name() . ' <' . fc_email_from_address() . '>',
		),
		$template
	);

	return wp_mail( $to, $subject, $html, $headers );
}

/**
 * Umotava sadržaj u layout.
 *
 * @param string $content Telo.
 * @param string $subject Naslov.
 * @return string
 */
function fc_email_wrap( $content, $subject ) {
	ob_start();
	include locate_template( 'templates/emails/layout.php' );
	return ob_get_clean();
}

/**
 * Ime pošiljaoca.
 *
 * @return string
 */
function fc_email_from_name() {
	return apply_filters( 'fc_email_from_name', get_bloginfo( 'name' ) );
}

/**
 * Adresa pošiljaoca (noreply@domen).
 *
 * @return string
 */
function fc_email_from_address() {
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
		'<p style="margin:28px 0;"><a href="%s" style="background:%s;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:8px;font-weight:600;display:inline-block;">%s</a></p>',
		esc_url( $url ),
		esc_attr( fc_option( 'color_primary' ) ),
		esc_html( $label )
	);
}
