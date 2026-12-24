<?php
/**
 * OSTALE USLUGE - CPT fc_service (carinjenje, špedicija, osiguranje robe, servis vozila ...).
 * Tip usluge je šifarnik "service_type" (Berza > Šifarnici).
 *
 * Funkcije:
 *   fc_save_service( $data, $id = 0 )   vraća ID ili WP_Error
 *   fc_service_filters_from_request()
 *   fc_query_services( $filters, $page, $per_page )
 *
 * Hookovi: fc_service_data (filter), fc_service_saved (action), fc_query_services_where (filter)
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Validira i upisuje uslugu.
 *
 * @param array $data Podaci iz forme (+ company_id, user_id).
 * @param int   $id   ID za izmenu.
 * @return int|WP_Error
 */
function fc_save_service( $data, $id = 0 ) {
	$clean = array(
		'service_type_id' => absint( $data['service_type_id'] ?? 0 ),
		'headline'        => sanitize_text_field( $data['headline'] ?? '' ),
		'country'         => strtoupper( sanitize_text_field( $data['country'] ?? '' ) ),
		'city'            => sanitize_text_field( $data['city'] ?? '' ),
		'zip'             => sanitize_text_field( $data['zip'] ?? '' ),
		'area'            => sanitize_text_field( $data['area'] ?? '' ),
		'price'           => fc_num( $data['price'] ?? 0 ),
		'currency'        => isset( fc_currencies()[ $data['currency'] ?? '' ] ) ? $data['currency'] : 'EUR',
		'description'     => sanitize_textarea_field( $data['description'] ?? '' ),
		'contact_pref'    => absint( $data['contact_pref'] ?? 0 ),
		'allow_claim'     => empty( $data['allow_claim'] ) ? 0 : 1,
	);

	if ( ! fc_is_country( $clean['country'] ) || ! $clean['city'] || ! $clean['service_type_id'] || ! $clean['headline'] ) {
		return new WP_Error( 'required_fields' );
	}

	$clean  = apply_filters( 'fc_service_data', $clean, $data, $id );
	$result = fc_store_listing(
		'service',
		$clean,
		$id,
		array(
			'company_id' => $data['company_id'] ?? 0,
			'user_id'    => $data['user_id'] ?? 0,
		)
	);

	if ( ! is_wp_error( $result ) ) {
		do_action( 'fc_service_saved', $result, $clean, ! $id );
	}
	return $result;
}

/**
 * Filteri iz URL-a.
 *
 * @return array
 */
function fc_service_filters_from_request() {
	return array(
		'country' => array_filter( fc_request_array( 'country' ), 'fc_is_country' ),
		'city'    => fc_request( 'city' ),
		'type'    => array_map( 'absint', fc_request_array( 'type' ) ),
		'sort'    => fc_request( 'sort', 'new' ),
	);
}

/**
 * Pretraga usluga.
 *
 * @param array $filters  Filteri (+ company_id za "Moje usluge").
 * @param int   $page     Strana.
 * @param int   $per_page Po strani.
 * @return array
 */
function fc_query_services( $filters, $page = 1, $per_page = 30 ) {
	$mq = array(
		fc_mq_in( 'country', $filters['country'] ?? array() ),
		fc_mq_like( 'city', $filters['city'] ?? '' ),
		fc_mq_in( 'service_type_id', $filters['type'] ?? array(), 'NUMERIC' ),
	);

	return fc_run_listing_query(
		'service',
		apply_filters( 'fc_query_services_where', $mq, $filters ),
		array(
			'page'       => $page,
			'per_page'   => $per_page,
			'company_id' => $filters['company_id'] ?? 0,
		)
	);
}
