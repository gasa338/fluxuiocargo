<?php
/**
 * Prijava i odjava preko stranice "Prijava" (bez wp-login.php izgleda).
 *
 *  - Forma: template-parts/account/login-form.php -> admin-post.php?action=fc_login
 *  - Prijava se radi WordPress funkcijom wp_signon() (sve WP zaštite i hookovi rade)
 *  - Zaboravljena lozinka: standardni WP tok (wp_lostpassword_url)
 *  - Nakon prijave: korisnik ide na "Moj nalog" (ili na redirect_to ako je zadat)
 *
 * Hook: do_action( 'fc_logged_in', $user )
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_post_nopriv_fc_login', 'fc_handle_login' );
add_action( 'admin_post_fc_login', 'fc_handle_login' );

/**
 * Obrada forme za prijavu.
 */
function fc_handle_login() {
	$back = fc_page_url( 'login' );

	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_wpnonce'] ), 'fc_login' ) ) {
		fc_redirect( $back, 'invalid_request' );
	}

	$email    = sanitize_text_field( wp_unslash( $_POST['email'] ?? '' ) );
	$password = (string) wp_unslash( $_POST['password'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$redirect = esc_url_raw( wp_unslash( $_POST['redirect_to'] ?? '' ) );

	if ( '' === $email || '' === $password ) {
		fc_redirect( $back, 'required_fields' );
	}

	$user = wp_signon(
		array(
			'user_login'    => $email,
			'user_password' => $password,
			'remember'      => ! empty( $_POST['remember'] ),
		),
		is_ssl()
	);

	if ( is_wp_error( $user ) ) {
		$code = 'fc_not_activated' === $user->get_error_code() ? 'not_activated' : 'login_failed';
		fc_redirect( $back, $code );
	}

	do_action( 'fc_logged_in', $user );

	$target = $redirect ? wp_validate_redirect( $redirect, fc_page_url( 'dashboard' ) ) : fc_login_redirect_url( $user );
	wp_safe_redirect( $target );
	exit;
}

/**
 * Gde ide korisnik nakon prijave: administrator u wp-admin, član na "Moj nalog".
 *
 * @param WP_User $user Korisnik.
 * @return string
 */
function fc_login_redirect_url( $user ) {
	$url = user_can( $user, 'edit_posts' ) ? admin_url() : fc_page_url( 'dashboard' );
	return apply_filters( 'fc_login_redirect_url', $url, $user );
}

/**
 * I standardni wp-login.php šalje članove na "Moj nalog".
 */
add_filter(
	'login_redirect',
	function ( $redirect_to, $requested, $user ) {
		if ( $user instanceof WP_User && ! user_can( $user, 'edit_posts' ) ) {
			return fc_page_url( 'dashboard' );
		}
		return $redirect_to;
	},
	10,
	3
);

/**
 * URL za odjavu (vraća na stranicu za prijavu sa porukom).
 *
 * @return string
 */
function fc_logout_url() {
	return wp_logout_url( fc_page_url( 'login', array( 'fc_notice' => 'logged_out' ) ) );
}

/**
 * Ulogovan korisnik koji otvori stranicu "Prijava" ili "Registracija" ide na "Moj nalog".
 */
add_action(
	'template_redirect',
	function () {
		if ( is_user_logged_in() && ( fc_is_page( 'login' ) || fc_is_page( 'register' ) ) ) {
			wp_safe_redirect( fc_page_url( 'dashboard' ) );
			exit;
		}
	}
);
