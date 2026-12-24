<?php
/**
 * SKLADIŠTA - CPT fc_warehouse.
 *
 * Funkcije:
 *   fc_save_warehouse( $data, $id = 0 )   vraća ID ili WP_Error
 *   fc_warehouse_filters_from_request()
 *   fc_query_warehouses( $filters, $page, $per_page )
 *
 * Hookovi: fc_warehouse_data (filter), fc_warehouse_saved (action), fc_query_warehouses_where (filter)
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Validira i upisuje skladište.
 *
 * @param array $data Podaci iz forme (+ company_id, user_id).
 * @param int   $id   ID za izmenu.
 * @return int|WP_Error
 */
function fc_save_warehouse( $data, $id = 0 ) {
	$clean = array(
		'warehouse_type_id' => absint( $data['warehouse_type_id'] ?? 0 ),
		'country'           => strtoupper( sanitize_text_field( $data['country'] ?? '' ) ),
		'city'              => sanitize_text_field( $data['city'] ?? '' ),
		'zip'               => sanitize_text_field( $data['zip'] ?? '' ),
		'address'           => sanitize_text_field( $data['address'] ?? '' ),
		'size_m2'           => absint( $data['size_m2'] ?? 0 ),
		'price'             => fc_num( $data['price'] ?? 0 ),
		'currency'          => isset( fc_currencies()[ $data['currency'] ?? '' ] ) ? $data['currency'] : 'EUR',
		'date_from'         => fc_clean_date( $data['date_from'] ?? '' ),
		'description'       => sanitize_textarea_field( $data['description'] ?? '' ),
		'contact_pref'      => absint( $data['contact_pref'] ?? 0 ),
		'allow_claim'       => empty( $data['allow_claim'] ) ? 0 : 1,
	);

	if ( ! fc_is_country( $clean['country'] ) || ! $clean['city'] || ! $clean['date_from'] || ! $clean['warehouse_type_id'] ) {
		return new WP_Error( 'required_fields' );
	}

	$clean  = apply_filters( 'fc_warehouse_data', $clean, $data, $id );
	$result = fc_store_listing(
		'warehouse',
		$clean,
		$id,
		array(
			'company_id' => $data['company_id'] ?? 0,
			'user_id'    => $data['user_id'] ?? 0,
		)
	);

	if ( ! is_wp_error( $result ) ) {
		do_action( 'fc_warehouse_saved', $result, $clean, ! $id );
	}
	return $result;
}

/**
 * Filteri iz URL-a.
 *
 * @return array
 */
function fc_warehouse_filters_from_request() {
	return array(
		'country'  => array_filter( fc_request_array( 'country' ), 'fc_is_country' ),
		'city'     => fc_request( 'city' ),
		'type'     => array_map( 'absint', fc_request_array( 'type' ) ),
		'size_min' => fc_request( 'size_min' ),
		'sort'     => fc_request( 'sort', 'new' ),
	);
}

/**
 * Pretraga skladišta.
 *
 * @param array $filters  Filteri (+ company_id za "Moja skladišta").
 * @param int   $page     Strana.
 * @param int   $per_page Po strani.
 * @return array
 */
function fc_query_warehouses( $filters, $page = 1, $per_page = 30 ) {
	$mq = array(
		fc_mq_in( 'country', $filters['country'] ?? array() ),
		fc_mq_like( 'city', $filters['city'] ?? '' ),
		fc_mq_in( 'warehouse_type_id', $filters['type'] ?? array(), 'NUMERIC' ),
		fc_mq_cmp( 'size_m2', ( $filters['size_min'] ?? '' ) === '' ? '' : absint( $filters['size_min'] ), '>=', 'NUMERIC' ),
	);

	$size = 'size' === ( $filters['sort'] ?? '' );
	return fc_run_listing_query(
		'warehouse',
		apply_filters( 'fc_query_warehouses_where', $mq, $filters ),
		array(
			'page'         => $page,
			'per_page'     => $per_page,
			'company_id'   => $filters['company_id'] ?? 0,
			'sort_meta'    => $size ? '_fc_size_m2' : '',
			'sort_dir'     => 'DESC',
			'sort_numeric' => true,
		)
	);
}
