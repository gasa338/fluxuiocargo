<?php
/**
 * AJAX endpointi (admin-ajax.php). JS poziva preko fcData.ajaxUrl + fcData.nonce.
 *
 *   fc_listing_detail   HTML detalja oglasa za modal (kind, id) - samo članovi sa pristupom
 *   fc_zip_lookup       poštanski broj za grad (country, city) iz tabele fc_postal_codes
 *   fc_listing_edit_form  forma za izmenu oglasa koja se otvara ISPOD reda u "Moj nalog" (kind, id)
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_ajax_fc_listing_detail', 'fc_ajax_listing_detail' );
add_action( 'wp_ajax_nopriv_fc_listing_detail', 'fc_ajax_listing_detail' );

/**
 * Vraća HTML detalja oglasa.
 */
function fc_ajax_listing_detail() {
	check_ajax_referer( 'fc_ajax', 'nonce' );

	$kind = sanitize_key( $_GET['kind'] ?? '' );
	$id   = absint( $_GET['id'] ?? 0 );
	$row  = fc_get_listing( $kind, $id );

	if ( ! $row ) {
		wp_send_json_error( array( 'html' => '<p>' . esc_html__( 'Oglas nije pronađen.', 'fluxiocargo' ) . '</p>' ), 404 );
	}
	if ( ! fc_user_can_view_details() ) {
		wp_send_json_error( array( 'html' => fc_view_html( 'partials/zakljucano' ) ), 403 );
	}

	fc_count_view( $kind, $row );

	// Brzi pregled + link na stranicu oglasa (detaljan pregled sa mapom).
	$link = '<div class="mb-4 flex justify-end"><a class="fc-btn-outline fc-btn-sm" href="' . esc_url( fc_listing_url( $row ) ) . '">' . esc_html__( 'Otvori celu stranicu oglasa', 'fluxiocargo' ) . ' →</a></div>';
	wp_send_json_success( array( 'html' => $link . fc_view_html( 'berza/views/detalj-' . $kind, array( 'row' => $row ) ) ) );
}

add_action( 'wp_ajax_fc_zip_lookup', 'fc_ajax_zip_lookup' );
add_action( 'wp_ajax_nopriv_fc_zip_lookup', 'fc_ajax_zip_lookup' );

/**
 * Poštanski broj za grad.
 */
function fc_ajax_zip_lookup() {
	check_ajax_referer( 'fc_ajax', 'nonce' );
	global $wpdb;

	$country = strtoupper( sanitize_text_field( wp_unslash( $_GET['country'] ?? '' ) ) );
	$city    = sanitize_text_field( wp_unslash( $_GET['city'] ?? '' ) );

	$zip = $wpdb->get_var(
		$wpdb->prepare(
			'SELECT code FROM ' . fc_table( 'postal_codes' ) . ' WHERE country = %s AND city = %s LIMIT 1', // phpcs:ignore WordPress.DB.PreparedSQL
			$country,
			$city
		)
	);
	wp_send_json_success( array( 'zip' => (string) $zip ) );
}

add_action( 'wp_ajax_fc_listing_edit_form', 'fc_ajax_listing_edit_form' );

/**
 * Forma za izmenu oglasa (umetak ispod reda tabele u "Moj nalog").
 */
function fc_ajax_listing_edit_form() {
	check_ajax_referer( 'fc_ajax', 'nonce' );
	$kind = sanitize_key( $_GET['kind'] ?? '' );
	$row  = fc_get_listing( $kind, absint( $_GET['id'] ?? 0 ) );
	if ( ! $row || ! fc_user_can_manage_listing( $row ) ) {
		wp_send_json_error( array( 'html' => '<p class="p-4">' . esc_html__( 'Oglas ne postoji ili nemate pravo izmene.', 'fluxiocargo' ) . '</p>' ), 403 );
	}
	wp_send_json_success(
		array(
			'html' => fc_view_html(
				'berza/views/forma-' . $kind,
				array(
					'row'    => $row,
					'inline' => true,
				)
			),
		)
	);
}
