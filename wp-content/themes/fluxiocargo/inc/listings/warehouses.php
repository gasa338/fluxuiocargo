<?php
/**
 * SKLADIŠTA - čuvanje i pretraga.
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
	global $wpdb;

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
	);

	if ( ! fc_is_country( $clean['country'] ) || ! $clean['city'] || ! $clean['date_from'] || ! $clean['warehouse_type_id'] ) {
		return new WP_Error( 'required_fields' );
	}

	$clean  = apply_filters( 'fc_warehouse_data', $clean, $data, $id );
	$is_new = ! $id;

	if ( $is_new ) {
		$clean['code']       = fc_generate_code();
		$clean['company_id'] = absint( $data['company_id'] ?? 0 );
		$clean['user_id']    = absint( $data['user_id'] ?? 0 );
		$clean['status']     = 'active';
		$clean['created_at'] = current_time( 'mysql' );
		$wpdb->insert( fc_table( 'warehouses' ), $clean );
		$id = (int) $wpdb->insert_id;
	} else {
		$clean['updated_at'] = current_time( 'mysql' );
		$wpdb->update( fc_table( 'warehouses' ), $clean, array( 'id' => (int) $id ) );
	}

	if ( ! $id ) {
		return new WP_Error( 'db_error' );
	}

	do_action( 'fc_warehouse_saved', $id, $clean, $is_new );
	return $id;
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
	global $wpdb;
	$t     = fc_table( 'warehouses' );
	$where = array( "l.status = 'active'" );

	if ( ! empty( $filters['company_id'] ) ) {
		$where[] = $wpdb->prepare( 'l.company_id = %d', $filters['company_id'] );
	}
	if ( ! empty( $filters['country'] ) ) {
		$where[] = 'l.country IN ' . fc_sql_in( $filters['country'] );
	}
	if ( ! empty( $filters['city'] ) ) {
		$where[] = $wpdb->prepare( 'l.city LIKE %s', '%' . $wpdb->esc_like( $filters['city'] ) . '%' );
	}
	if ( ! empty( $filters['type'] ) ) {
		$where[] = 'l.warehouse_type_id IN ' . fc_sql_in( $filters['type'], '%d' );
	}
	if ( '' !== ( $filters['size_min'] ?? '' ) ) {
		$where[] = $wpdb->prepare( 'l.size_m2 >= %d', absint( $filters['size_min'] ) );
	}

	$where = apply_filters( 'fc_query_warehouses_where', $where, $filters );
	$sql_w = implode( ' AND ', $where );
	$order = 'size' === ( $filters['sort'] ?? '' ) ? 'l.size_m2 DESC' : 'l.created_at DESC, l.id DESC';

	$total  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t l WHERE $sql_w" ); // phpcs:ignore WordPress.DB.PreparedSQL
	$offset = ( max( 1, $page ) - 1 ) * $per_page;
	$items  = $wpdb->get_results(
		"SELECT l.*, c.name AS company_name FROM $t l
		LEFT JOIN " . fc_table( 'companies' ) . " c ON c.id = l.company_id
		WHERE $sql_w ORDER BY $order LIMIT " . (int) $offset . ', ' . (int) $per_page // phpcs:ignore WordPress.DB.PreparedSQL
	);

	return array(
		'items' => $items,
		'total' => $total,
	);
}
