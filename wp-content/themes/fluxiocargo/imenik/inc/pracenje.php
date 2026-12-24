<?php
/**
 * PRAĆENJE firme ili prevoznika.
 *
 * Član klikne "Prati" na profilu firme → red u fc_follows (korisnik, firma). Kada ta firma objavi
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
	global $wpdb;
	$user_id = $user_id ? $user_id : get_current_user_id();
	if ( ! $user_id ) {
		return false;
	}
	return (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT 1 FROM ' . fc_table( 'follows' ) . ' WHERE user_id = %d AND company_id = %d', $user_id, $company_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/**
 * Firme koje korisnik prati.
 *
 * @param int $user_id Korisnik.
 * @return object[] Firme (+ followed_at).
 */
function fc_followed_companies( $user_id = 0 ) {
	global $wpdb;
	$user_id = $user_id ? $user_id : get_current_user_id();
	return $wpdb->get_results(
		$wpdb->prepare(
			'SELECT c.*, f.created_at AS followed_at FROM ' . fc_table( 'follows' ) . ' f INNER JOIN ' . fc_table( 'companies' ) . ' c ON c.id = f.company_id WHERE f.user_id = %d ORDER BY f.created_at DESC', // phpcs:ignore WordPress.DB.PreparedSQL
			$user_id
		)
	);
}

/**
 * Pratioci firme (korisnici sa email adresom).
 *
 * @param int $company_id Firma.
 * @return WP_User[]
 */
function fc_company_followers( $company_id ) {
	global $wpdb;
	$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT user_id FROM ' . fc_table( 'follows' ) . ' WHERE company_id = %d', $company_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	return $ids ? get_users( array( 'include' => array_map( 'intval', $ids ) ) ) : array();
}

add_action( 'admin_post_fc_follow', 'fc_handle_follow' );

/**
 * Prati / prestani da pratiš.
 */
function fc_handle_follow() {
	global $wpdb;
	$company_id = absint( $_POST['company_id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	$back       = fc_back_url( fc_company_url( $company_id ) );
	if ( ! is_user_logged_in() ) {
		fc_redirect( fc_page_url( 'login' ), 'login_required' );
	}
	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_wpnonce'] ), 'fc_follow' ) || ! fc_get_company( $company_id ) || fc_get_user_company_id() === $company_id ) {
		fc_redirect( $back, 'invalid_request' );
	}
	if ( ! empty( $_POST['follow'] ) ) {
		$wpdb->replace(
			fc_table( 'follows' ),
			array(
				'user_id'             => get_current_user_id(),
				'company_id'          => $company_id,
				'follower_company_id' => fc_get_user_company_id(),
				'created_at'          => current_time( 'mysql' ),
			)
		);
		fc_redirect( $back, 'followed' );
	}
	$wpdb->delete(
		fc_table( 'follows' ),
		array(
			'user_id'    => get_current_user_id(),
			'company_id' => $company_id,
		)
	);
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
