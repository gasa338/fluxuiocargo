<?php
/**
 * "Moj nalog" - akcije nad profilom i firmom:
 *
 *   fc_save_company     izmena podataka firme (samo vlasnik)
 *   fc_add_member       dodavanje korisnika u firmu (samo vlasnik) - korisnik dobija mejl za postavljanje lozinke
 *   fc_remove_member    uklanjanje korisnika (samo vlasnik, ne može sebe)
 *   fc_change_password  promena lozinke ulogovanog korisnika
 *   fc_save_profile     ime, telefon, pozicija ulogovanog korisnika
 *
 * Sve forme šalju POST na admin-post.php sa action=<ime iznad> i nonce-om istog imena.
 *
 * Tabovi "Moj nalog" stranice: fc_dashboard_tabs() (filter 'fc_dashboard_tabs').
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tabovi na stranici "Moj nalog": ključ => [naziv, ikonica, template part, samo za vlasnika].
 *
 * @return array
 */
function fc_dashboard_tabs() {
	return apply_filters(
		'fc_dashboard_tabs',
		array(
			'overview'   => array( __( 'Pregled', 'fluxiocargo' ), 'home', 'dashboard/overview', false ),
			'loads'      => array( __( 'Moji utovari', 'fluxiocargo' ), 'box', 'dashboard/listings', false ),
			'trucks'     => array( __( 'Moji kamioni', 'fluxiocargo' ), 'truck', 'dashboard/listings', false ),
			'warehouses' => array( __( 'Moja skladišta', 'fluxiocargo' ), 'building', 'dashboard/listings', false ),
			'vehicles'   => array( __( 'Vozni park', 'fluxiocargo' ), 'truck', 'dashboard/vehicles', false ),
			'company'    => array( __( 'Firma', 'fluxiocargo' ), 'building', 'dashboard/company', false ),
			'users'      => array( __( 'Korisnici', 'fluxiocargo' ), 'user', 'dashboard/users', true ),
			'profile'    => array( __( 'Profil i lozinka', 'fluxiocargo' ), 'key', 'dashboard/profile', false ),
			'billing'    => array( __( 'Pretplata', 'fluxiocargo' ), 'card', 'dashboard/billing', false ),
		)
	);
}

/**
 * URL taba na "Moj nalog".
 *
 * @param string $tab  Ključ taba.
 * @param array  $args Dodatni query argumenti.
 * @return string
 */
function fc_dashboard_url( $tab = 'overview', $args = array() ) {
	return fc_page_url( 'dashboard', array_merge( array( 'tab' => $tab ), $args ) );
}

/**
 * Zajednička provera za sve forme na "Moj nalog": nonce + ulogovan + (opciono) vlasnik.
 *
 * @param string $action      Ime akcije/nonce-a.
 * @param bool   $owner_only  Samo vlasnik firme.
 * @param string $back        URL za povratak.
 */
function fc_verify_dashboard_request( $action, $owner_only, $back ) {
	if ( ! is_user_logged_in() ) {
		fc_redirect( fc_page_url( 'login' ), 'login_required' );
	}
	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_wpnonce'] ), $action ) ) {
		fc_redirect( $back, 'invalid_request' );
	}
	if ( $owner_only && ! fc_is_company_owner() && ! fc_is_admin_user() ) {
		fc_redirect( $back, 'no_access' );
	}
}

/*
 * ------------------------------------------------------------------
 * Izmena firme
 * ------------------------------------------------------------------
 */
add_action( 'admin_post_fc_save_company', 'fc_handle_save_company' );

/**
 * Čuva podatke firme. Tip firme, PIB i pretplatu menja samo administrator sajta.
 */
function fc_handle_save_company() {
	$back = fc_dashboard_url( 'company' );
	fc_verify_dashboard_request( 'fc_save_company', true, $back );

	$raw  = wp_unslash( $_POST );
	$data = array(
		'name'        => $raw['name'] ?? '',
		'reg_number'  => $raw['reg_number'] ?? '',
		'address'     => $raw['address'] ?? '',
		'city'        => $raw['city'] ?? '',
		'zip'         => $raw['zip'] ?? '',
		'country'     => $raw['country'] ?? 'RS',
		'phone'       => $raw['phone'] ?? '',
		'email'       => $raw['email'] ?? '',
		'website'     => $raw['website'] ?? '',
		'description' => $raw['description'] ?? '',
	);
	if ( '' === trim( $data['name'] ) || '' === trim( $data['city'] ) ) {
		fc_redirect( $back, 'required_fields' );
	}

	fc_update_company( fc_get_user_company_id(), $data );
	fc_redirect( $back, 'company_saved' );
}

/*
 * ------------------------------------------------------------------
 * Korisnici firme
 * ------------------------------------------------------------------
 */
add_action( 'admin_post_fc_add_member', 'fc_handle_add_member' );

/**
 * Vlasnik dodaje korisnika. Novi korisnik dobija mejl sa linkom da postavi lozinku
 * (standardni WP reset password link) - lozinka se nikada ne šalje mejlom.
 */
function fc_handle_add_member() {
	$back = fc_dashboard_url( 'users' );
	fc_verify_dashboard_request( 'fc_add_member', true, $back );

	$raw   = wp_unslash( $_POST );
	$email = sanitize_email( $raw['email'] ?? '' );
	$first = sanitize_text_field( $raw['first_name'] ?? '' );
	$last  = sanitize_text_field( $raw['last_name'] ?? '' );

	if ( ! is_email( $email ) || '' === $first ) {
		fc_redirect( $back, 'required_fields' );
	}
	if ( email_exists( $email ) || username_exists( $email ) ) {
		fc_redirect( $back, 'email_exists' );
	}

	$user_id = wp_insert_user(
		array(
			'user_login'   => $email,
			'user_email'   => $email,
			'user_pass'    => wp_generate_password( 20 ),
			'first_name'   => $first,
			'last_name'    => $last,
			'display_name' => trim( $first . ' ' . $last ),
			'role'         => 'fc_member',
		)
	);
	if ( is_wp_error( $user_id ) ) {
		fc_redirect( $back, 'email_exists' );
	}

	$company_id = fc_get_user_company_id();
	fc_add_member(
		$user_id,
		$company_id,
		'employee',
		array(
			'phone'    => $raw['phone'] ?? '',
			'position' => $raw['position'] ?? '',
		)
	);

	$user = get_userdata( $user_id );
	$key  = get_password_reset_key( $user );
	fc_send_email(
		$email,
		'member-invite',
		array(
			'name'    => $first,
			'company' => fc_get_company( $company_id ),
			'link'    => network_site_url( 'wp-login.php?action=rp&key=' . $key . '&login=' . rawurlencode( $user->user_login ), 'login' ),
		)
	);

	fc_redirect( $back, 'member_added' );
}

add_action( 'admin_post_fc_remove_member', 'fc_handle_remove_member' );

/**
 * Vlasnik uklanja korisnika iz svoje firme.
 */
function fc_handle_remove_member() {
	$back = fc_dashboard_url( 'users' );
	fc_verify_dashboard_request( 'fc_remove_member', true, $back );

	$user_id = absint( $_POST['user_id'] ?? 0 );
	$member  = fc_get_member( $user_id );

	// Može samo član iste firme i ne može sam sebe.
	if ( ! $member || (int) $member->company_id !== fc_get_user_company_id() || get_current_user_id() === $user_id || 'owner' === $member->member_role ) {
		fc_redirect( $back, 'no_access' );
	}

	fc_remove_member( $user_id );
	fc_redirect( $back, 'member_removed' );
}

/*
 * ------------------------------------------------------------------
 * Profil i lozinka
 * ------------------------------------------------------------------
 */
add_action( 'admin_post_fc_save_profile', 'fc_handle_save_profile' );

/**
 * Ime, telefon i pozicija ulogovanog korisnika.
 */
function fc_handle_save_profile() {
	$back = fc_dashboard_url( 'profile' );
	fc_verify_dashboard_request( 'fc_save_profile', false, $back );

	$raw     = wp_unslash( $_POST );
	$user_id = get_current_user_id();
	$first   = sanitize_text_field( $raw['first_name'] ?? '' );
	$last    = sanitize_text_field( $raw['last_name'] ?? '' );

	wp_update_user(
		array(
			'ID'           => $user_id,
			'first_name'   => $first,
			'last_name'    => $last,
			'display_name' => trim( $first . ' ' . $last ),
		)
	);
	fc_update_member(
		$user_id,
		array(
			'phone'    => $raw['phone'] ?? '',
			'position' => $raw['position'] ?? '',
		)
	);

	fc_redirect( $back, 'company_saved' );
}

add_action( 'admin_post_fc_change_password', 'fc_handle_change_password' );

/**
 * Promena lozinke (traži staru lozinku).
 */
function fc_handle_change_password() {
	$back = fc_dashboard_url( 'profile' );
	fc_verify_dashboard_request( 'fc_change_password', false, $back );

	$user    = wp_get_current_user();
	$current = (string) wp_unslash( $_POST['current_password'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$new     = (string) wp_unslash( $_POST['password'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$new2    = (string) wp_unslash( $_POST['password2'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

	if ( ! wp_check_password( $current, $user->user_pass, $user->ID ) ) {
		fc_redirect( $back, 'password_wrong' );
	}
	if ( $new !== $new2 ) {
		fc_redirect( $back, 'password_mismatch' );
	}
	if ( strlen( $new ) < 8 ) {
		fc_redirect( $back, 'password_short' );
	}

	wp_set_password( $new, $user->ID );
	// wp_set_password odjavljuje korisnika - ponovo ga prijavljujemo.
	wp_set_auth_cookie( $user->ID, true );

	fc_redirect( $back, 'password_changed' );
}
