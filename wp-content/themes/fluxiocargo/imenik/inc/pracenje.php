<?php
/**
 * PRAĆENJE firme ili prevoznika.
 *
 * Član klikne "Prati" na profilu firme → user meta _fc_prati (jedan red po firmi, add_user_meta). Kada ta firma objavi
 * NOV oglas, svaki pratilac dobija mejl "pracenje_oglas" (i ništa ako je oglas uvezen migracijom).
 * Lista praćenih: Moj nalog → Praćenje.
 *
 * Akcija: admin-post.php?action=fc_follow (company_id, follow=1|0).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Da li korisnik prati firmu.
 *
 * @param int $company_id Firma.
 * @param int $user_id    Korisnik (podrazumevano ulogovani).
 * @return bool
 */
function fc_is_following( $company_id, $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	return $user_id && in_array( (int) $company_id, array_map( 'intval', (array) get_user_meta( $user_id, '_fc_prati' ) ), true );
}

/**
 * Firme koje korisnik prati (najnovije praćenje prvo).
 *
 * @param int $user_id Korisnik.
 * @return object[] Firme.
 */
function fc_followed_companies( $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	$ids     = array_reverse( array_map( 'intval', (array) get_user_meta( $user_id, '_fc_prati' ) ) );
	return array_values( array_filter( array_map( 'fc_get_company', $ids ) ) );
}

/**
 * Pratioci firme.
 *
 * @param int $company_id Firma.
 * @return WP_User[]
 */
function fc_company_followers( $company_id ) {
	return get_users(
		array(
			'meta_key'   => '_fc_prati', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value' => (int) $company_id, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
}

/**
 * Broj pratilaca firme.
 *
 * @param int $company_id Firma.
 * @return int
 */
function fc_company_followers_count( $company_id ) {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key = '_fc_prati' AND meta_value = %d", $company_id ) );
}

add_action( 'admin_post_fc_follow', 'fc_handle_follow' );

/**
 * Prati / prestani da pratiš.
 */
function fc_handle_follow() {
	$company_id = absint( $_POST['company_id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	$back       = fc_back_url( fc_company_url( $company_id ) );
	if ( ! is_user_logged_in() ) {
		fc_redirect( fc_page_url( 'login' ), 'login_required' );
	}
	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_wpnonce'] ), 'fc_follow' ) || ! fc_get_company( $company_id ) || fc_get_user_company_id() === $company_id ) {
		fc_redirect( $back, 'invalid_request' );
	}
	if ( ! empty( $_POST['follow'] ) ) {
		if ( ! fc_is_following( $company_id ) ) {
			add_user_meta( get_current_user_id(), '_fc_prati', $company_id );
		}
		fc_redirect( $back, 'followed' );
	}
	delete_user_meta( get_current_user_id(), '_fc_prati', $company_id );
	fc_redirect( $back, 'unfollowed' );
}

/**
 * Nov oglas firme → mejl pratiocima (ne za uvoz/migraciju).
 */
add_action(
	'fc_listing_saved',
	function ( $id, $kind, $is_new, $clean ) {
		if ( ! $is_new || defined( 'FC_IMPORTING' ) ) {
			return;
		}
		$company = fc_get_company( (int) ( $clean['company_id'] ?? 0 ) );
		if ( ! $company ) {
			return;
		}
		$row = fc_listing_row( $id );
		foreach ( fc_company_followers( $company->id ) as $user ) {
			fc_send_email(
				$user->user_email,
				'follow-new-listing',
				array(
					'name'    => $user->display_name,
					'company' => $company,
					'row'     => $row,
					'kind'    => fc_listing_kind( $kind ),
					'link'    => fc_listing_url( $row ),
				)
			);
		}
	},
	20,
	4
);
