<?php
/**
 * Registracija naloga (firma, prevoznik ili vozač sa kamionom) i aktivacija emailom.
 *
 * Tok:
 *  1. Forma (views/registracija.php) šalje POST na admin-post.php?action=fc_register
 *  2. fc_handle_register() proverava podatke, pravi:
 *       - WP korisnika (uloga fc_member, login = email)
 *       - firmu (fc_companies) sa probnim periodom iz opcija
 *       - vezu korisnik-firma (fc_members, uloga owner) sa aktivacionim ključem
 *       - vozilo (fc_vehicles) ako je tip naloga "driver" (ili ako je carrier uneo vozilo)
 *  3. Šalje mejl sa linkom za aktivaciju i obaveštava administratora
 *  4. Klik na link (?fc_activate=KLJUČ&u=ID) aktivira nalog i prijavljuje korisnika
 *  5. Dok nalog nije aktiviran, prijava je blokirana (filter 'authenticate')
 *
 * Hookovi:
 *   do_action( 'fc_registered', $user_id, $company_id, $data )
 *   do_action( 'fc_account_activated', $user_id )
 *   apply_filters( 'fc_register_validate', $error_code, $data )   vrati kod greške da prekineš registraciju
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_post_nopriv_fc_register', 'fc_handle_register' );
add_action( 'admin_post_fc_register', 'fc_handle_register' );

/**
 * Obrada forme za registraciju.
 */
function fc_handle_register() {
	$back = fc_page_url( 'register' );

	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_wpnonce'] ), 'fc_register' ) ) {
		fc_redirect( $back, 'invalid_request' );
	}

	// Honeypot polje - botovi ga popune, ljudi ga ne vide.
	if ( ! empty( $_POST['website_hp'] ) ) {
		fc_redirect( $back, 'invalid_request' );
	}

	$raw  = wp_unslash( $_POST );
	$data = array(
		'type'          => sanitize_key( $raw['type'] ?? 'shipper' ),
		'company_name'  => sanitize_text_field( $raw['company_name'] ?? '' ),
		'tax_id'        => sanitize_text_field( $raw['tax_id'] ?? '' ),
		'reg_number'    => sanitize_text_field( $raw['reg_number'] ?? '' ),
		'address'       => sanitize_text_field( $raw['address'] ?? '' ),
		'city'          => sanitize_text_field( $raw['city'] ?? '' ),
		'zip'           => sanitize_text_field( $raw['zip'] ?? '' ),
		'country'       => sanitize_text_field( $raw['country'] ?? 'RS' ),
		'company_phone' => sanitize_text_field( $raw['company_phone'] ?? '' ),
		'company_email' => sanitize_email( $raw['company_email'] ?? '' ),
		'first_name'    => sanitize_text_field( $raw['first_name'] ?? '' ),
		'last_name'     => sanitize_text_field( $raw['last_name'] ?? '' ),
		'phone'         => sanitize_text_field( $raw['phone'] ?? '' ),
		'email'         => sanitize_email( $raw['email'] ?? '' ),
		'password'      => (string) ( $raw['password'] ?? '' ),
		'terms'         => ! empty( $raw['terms'] ),
		// Vozilo (vozač / prevoznik).
		'plate'           => sanitize_text_field( $raw['plate'] ?? '' ),
		'vehicle_type_id' => absint( $raw['vehicle_type_id'] ?? 0 ),
		'trailer_type_id' => absint( $raw['trailer_type_id'] ?? 0 ),
		'capacity_t'      => fc_num( $raw['capacity_t'] ?? 0 ),
		'length_m'        => fc_num( $raw['length_m'] ?? 0 ),
	);

	if ( ! isset( fc_company_types()[ $data['type'] ] ) ) {
		$data['type'] = 'shipper';
	}

	// Za vozača je naziv firme opcion - koristi se ime i prezime.
	if ( 'driver' === $data['type'] && '' === $data['company_name'] ) {
		$data['company_name'] = trim( $data['first_name'] . ' ' . $data['last_name'] );
	}

	$error = fc_validate_registration( $data );
	$error = apply_filters( 'fc_register_validate', $error, $data );
	if ( $error ) {
		fc_redirect_with_input( $back, $error, $raw );
	}

	// 1. WP korisnik.
	$user_id = wp_insert_user(
		array(
			'user_login'   => $data['email'],
			'user_email'   => $data['email'],
			'user_pass'    => $data['password'],
			'first_name'   => $data['first_name'],
			'last_name'    => $data['last_name'],
			'display_name' => trim( $data['first_name'] . ' ' . $data['last_name'] ),
			'role'         => 'fc_member',
		)
	);
	if ( is_wp_error( $user_id ) ) {
		fc_redirect_with_input( $back, 'email_exists', $raw );
	}

	// 2. Firma sa probnim periodom.
	$trial      = (int) fc_option( 'trial_days' );
	$company_id = fc_create_company(
		array(
			'owner_user_id'      => $user_id,
			'type'               => $data['type'],
			'name'               => $data['company_name'],
			'tax_id'             => $data['tax_id'],
			'reg_number'         => $data['reg_number'],
			'address'            => $data['address'],
			'city'               => $data['city'],
			'zip'                => $data['zip'],
			'country'            => $data['country'],
			'phone'              => $data['company_phone'] ? $data['company_phone'] : $data['phone'],
			'email'              => $data['company_email'] ? $data['company_email'] : $data['email'],
			'subscription_until' => $trial > 0 ? wp_date( 'Y-m-d', strtotime( '+' . $trial . ' days' ) ) : null,
		)
	);

	// 3. Veza korisnik-firma + aktivacioni ključ.
	$key = wp_generate_password( 32, false );
	fc_add_member( $user_id, $company_id, 'owner', array( 'phone' => $data['phone'], 'activation_key' => $key ) );

	// 4. Vozilo (obavezno za vozača, opciono za prevoznika).
	if ( in_array( $data['type'], array( 'driver', 'carrier' ), true ) && $data['vehicle_type_id'] ) {
		fc_save_vehicle(
			array(
				'company_id'      => $company_id,
				'plate'           => $data['plate'],
				'vehicle_type_id' => $data['vehicle_type_id'],
				'trailer_type_id' => $data['trailer_type_id'],
				'capacity_t'      => $data['capacity_t'],
				'length_m'        => $data['length_m'],
			)
		);
	}

	// 5. Mejlovi.
	fc_send_activation_email( $user_id, $key );
	fc_send_email(
		get_option( 'admin_email' ),
		'admin-new-company',
		array(
			'company' => fc_get_company( $company_id ),
			'user'    => get_userdata( $user_id ),
		)
	);

	do_action( 'fc_registered', $user_id, $company_id, $data );

	fc_redirect( fc_page_url( 'login' ), 'registered' );
}

/**
 * Provera podataka sa registracije.
 *
 * @param array $data Očišćeni podaci.
 * @return string Kod greške ili '' ako je sve u redu.
 */
function fc_validate_registration( $data ) {
	$required = array( 'company_name', 'city', 'first_name', 'last_name', 'phone', 'email', 'password' );
	if ( 'driver' !== $data['type'] ) {
		$required[] = 'tax_id';
		$required[] = 'address';
	} else {
		$required[] = 'vehicle_type_id';
	}
	foreach ( $required as $field ) {
		if ( empty( $data[ $field ] ) ) {
			return 'required_fields';
		}
	}
	if ( ! is_email( $data['email'] ) ) {
		return 'required_fields';
	}
	if ( strlen( $data['password'] ) < 8 ) {
		return 'password_short';
	}
	if ( ! $data['terms'] ) {
		return 'terms_required';
	}
	if ( email_exists( $data['email'] ) || username_exists( $data['email'] ) ) {
		return 'email_exists';
	}
	if ( $data['tax_id'] && fc_find_company_by_tax_id( $data['tax_id'] ) ) {
		return 'tax_id_exists';
	}
	return '';
}

/**
 * Šalje mejl sa linkom za aktivaciju.
 *
 * @param int    $user_id WP korisnik.
 * @param string $key     Aktivacioni ključ.
 */
function fc_send_activation_email( $user_id, $key ) {
	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return;
	}
	fc_send_email(
		$user->user_email,
		'activation',
		array(
			'name' => $user->first_name ? $user->first_name : $user->display_name,
			'link' => add_query_arg(
				array(
					'fc_activate' => $key,
					'u'           => $user_id,
				),
				home_url( '/' )
			),
		)
	);
}

/**
 * Klik na aktivacioni link.
 */
add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['fc_activate'] ) || empty( $_GET['u'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$key     = sanitize_text_field( wp_unslash( $_GET['fc_activate'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$user_id = absint( $_GET['u'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$member  = fc_get_member( $user_id );

		if ( ! $member || '' === $member->activation_key || ! hash_equals( $member->activation_key, $key ) ) {
			fc_redirect( fc_page_url( 'login' ), 'activation_failed' );
		}

		fc_update_member( $user_id, array( 'activation_key' => '' ) );

		// Automatska prijava nakon aktivacije.
		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true );

		fc_send_email( get_userdata( $user_id )->user_email, 'welcome', array( 'company' => fc_get_company( $member->company_id ) ) );

		do_action( 'fc_account_activated', $user_id );

		fc_redirect( fc_page_url( 'dashboard' ), 'activated' );
	}
);

/**
 * Blokira prijavu dok nalog nije aktiviran.
 */
add_filter(
	'authenticate',
	function ( $user ) {
		if ( $user instanceof WP_User ) {
			$member = fc_get_member( $user->ID );
			if ( $member && '' !== $member->activation_key ) {
				return new WP_Error( 'fc_not_activated', __( 'Nalog još nije aktiviran. Proverite email.', 'fluxiocargo' ) );
			}
		}
		return $user;
	},
	30
);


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
