<?php
/**
 * SLOBODNI KAMIONI (ponuda tovarnog prostora) - čuvanje i pretraga.
 *
 * Kamion se objavljuje sa mestom gde je slobodan (from_*) i, opciono, pravcem kuda ide (to_*).
 * Ako je izabrano vozilo iz voznog parka (vehicle_id), tip/nadgradnja/nosivost se preuzimaju odatle.
 *
 * Funkcije:
 *   fc_save_truck( $data, $id = 0 )     vraća ID ili WP_Error
 *   fc_truck_filters_from_request()
 *   fc_query_trucks( $filters, $page, $per_page )
 *
 * Hookovi: fc_truck_data (filter), fc_truck_saved (action), fc_query_trucks_where (filter)
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Validira i upisuje slobodan kamion.
 *
 * @param array $data Podaci iz forme (+ company_id, user_id).
 * @param int   $id   ID za izmenu.
 * @return int|WP_Error
 */
function fc_save_truck( $data, $id = 0 ) {
	global $wpdb;

	// Popuna iz voznog parka.
	$vehicle_id = absint( $data['vehicle_id'] ?? 0 );
	if ( $vehicle_id ) {
		$vehicle = fc_get_vehicle( $vehicle_id );
		if ( $vehicle && (int) $vehicle->company_id === absint( $data['company_id'] ?? fc_get_user_company_id() ) ) {
			$data['vehicle_type_id'] = ! empty( $data['vehicle_type_id'] ) ? $data['vehicle_type_id'] : $vehicle->vehicle_type_id;
			$data['trailer_type_id'] = ! empty( $data['trailer_type_id'] ) ? $data['trailer_type_id'] : $vehicle->trailer_type_id;
			$data['weight_t']        = ! empty( $data['weight_t'] ) ? $data['weight_t'] : $vehicle->capacity_t;
			$data['length_m']        = ! empty( $data['length_m'] ) ? $data['length_m'] : $vehicle->length_m;
			$data['height_m']        = ! empty( $data['height_m'] ) ? $data['height_m'] : $vehicle->height_m;
		} else {
			$vehicle_id = 0;
		}
	}

	$clean = array(
		'vehicle_id'      => $vehicle_id,
		'vehicle_type_id' => absint( $data['vehicle_type_id'] ?? 0 ),
		'trailer_type_id' => absint( $data['trailer_type_id'] ?? 0 ),
		'from_country'    => strtoupper( sanitize_text_field( $data['from_country'] ?? '' ) ),
		'from_city'       => sanitize_text_field( $data['from_city'] ?? '' ),
		'from_zip'        => sanitize_text_field( $data['from_zip'] ?? '' ),
		'to_country'      => strtoupper( sanitize_text_field( $data['to_country'] ?? '' ) ),
		'to_city'         => sanitize_text_field( $data['to_city'] ?? '' ),
		'to_zip'          => sanitize_text_field( $data['to_zip'] ?? '' ),
		'date_from'       => fc_clean_date( $data['date_from'] ?? '' ),
		'date_to'         => fc_clean_date( $data['date_to'] ?? '' ),
		'weight_t'        => fc_num( $data['weight_t'] ?? 0 ),
		'length_m'        => fc_num( $data['length_m'] ?? 0 ),
		'height_m'        => fc_num( $data['height_m'] ?? 0 ),
		'description'     => sanitize_textarea_field( $data['description'] ?? '' ),
		'contact_pref'    => absint( $data['contact_pref'] ?? 0 ),
	);

	if ( ! fc_is_country( $clean['from_country'] ) || ! $clean['from_city'] || ! $clean['date_from'] || ! $clean['vehicle_type_id'] ) {
		return new WP_Error( 'required_fields' );
	}
	if ( $clean['to_country'] && ! fc_is_country( $clean['to_country'] ) ) {
		$clean['to_country'] = '';
	}
	if ( $clean['date_to'] && $clean['date_to'] < $clean['date_from'] ) {
		$clean['date_to'] = null;
	}

	$clean['distance_km'] = $clean['to_city'] ? fc_calculate_distance( $clean['from_city'], $clean['from_country'], $clean['to_city'], $clean['to_country'] ) : 0;
	$clean                = apply_filters( 'fc_truck_data', $clean, $data, $id );

	$is_new = ! $id;
	if ( $is_new ) {
		$clean['code']       = fc_generate_code();
		$clean['company_id'] = absint( $data['company_id'] ?? 0 );
		$clean['user_id']    = absint( $data['user_id'] ?? 0 );
		$clean['status']     = 'active';
		$clean['created_at'] = current_time( 'mysql' );
		$wpdb->insert( fc_table( 'trucks' ), $clean );
		$id = (int) $wpdb->insert_id;
	} else {
		$clean['updated_at'] = current_time( 'mysql' );
		$wpdb->update( fc_table( 'trucks' ), $clean, array( 'id' => (int) $id ) );
	}

	if ( ! $id ) {
		return new WP_Error( 'db_error' );
	}

	do_action( 'fc_truck_saved', $id, $clean, $is_new );
	return $id;
}

/**
 * Filteri iz URL-a.
 *
 * @return array
 */
function fc_truck_filters_from_request() {
	return array(
		'from'       => array_filter( fc_request_array( 'from' ), 'fc_is_country' ),
		'to'         => array_filter( fc_request_array( 'to' ), 'fc_is_country' ),
		'from_city'  => fc_request( 'from_city' ),
		'to_city'    => fc_request( 'to_city' ),
		'vehicle'    => array_map( 'absint', fc_request_array( 'vehicle' ) ),
		'trailer'    => array_map( 'absint', fc_request_array( 'trailer' ) ),
		'weight_min' => fc_request( 'weight_min' ),
		'date'       => fc_clean_date( fc_request( 'date' ) ),
		'sort'       => fc_request( 'sort', 'new' ),
	);
}

/**
 * Pretraga slobodnih kamiona.
 *
 * @param array $filters  Filteri (+ company_id za "Moji kamioni").
 * @param int   $page     Strana.
 * @param int   $per_page Po strani.
 * @return array ['items' => object[], 'total' => int]
 */
function fc_query_trucks( $filters, $page = 1, $per_page = 30 ) {
	global $wpdb;
	$t     = fc_table( 'trucks' );
	$where = array( "l.status = 'active'" );

	if ( ! empty( $filters['company_id'] ) ) {
		$where[] = $wpdb->prepare( 'l.company_id = %d', $filters['company_id'] );
	} else {
		$days    = max( 0, (int) fc_option( 'trucks_days_back' ) );
		$where[] = $wpdb->prepare( 'COALESCE(l.date_to, l.date_from) >= %s', wp_date( 'Y-m-d', strtotime( '-' . $days . ' days' ) ) );
	}
	if ( ! empty( $filters['from'] ) ) {
		$where[] = 'l.from_country IN ' . fc_sql_in( $filters['from'] );
	}
	if ( ! empty( $filters['to'] ) ) {
		$where[] = 'l.to_country IN ' . fc_sql_in( $filters['to'] );
	}
	if ( ! empty( $filters['from_city'] ) ) {
		$where[] = $wpdb->prepare( 'l.from_city LIKE %s', '%' . $wpdb->esc_like( $filters['from_city'] ) . '%' );
	}
	if ( ! empty( $filters['to_city'] ) ) {
		$where[] = $wpdb->prepare( 'l.to_city LIKE %s', '%' . $wpdb->esc_like( $filters['to_city'] ) . '%' );
	}
	if ( ! empty( $filters['vehicle'] ) ) {
		$where[] = 'l.vehicle_type_id IN ' . fc_sql_in( $filters['vehicle'], '%d' );
	}
	if ( ! empty( $filters['trailer'] ) ) {
		$where[] = 'l.trailer_type_id IN ' . fc_sql_in( $filters['trailer'], '%d' );
	}
	if ( '' !== ( $filters['weight_min'] ?? '' ) ) {
		$where[] = $wpdb->prepare( 'l.weight_t >= %f', fc_num( $filters['weight_min'] ) );
	}
	if ( ! empty( $filters['date'] ) ) {
		$where[] = $wpdb->prepare( 'COALESCE(l.date_to, l.date_from) >= %s AND l.date_from <= %s', $filters['date'], $filters['date'] );
	}

	$where = apply_filters( 'fc_query_trucks_where', $where, $filters );
	$sql_w = implode( ' AND ', $where );
	$order = 'date' === ( $filters['sort'] ?? '' ) ? 'l.date_from ASC, l.id DESC' : 'l.created_at DESC, l.id DESC';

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
