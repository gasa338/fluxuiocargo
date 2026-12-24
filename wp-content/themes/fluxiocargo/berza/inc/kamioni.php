<?php
/**
 * SLOBODNI KAMIONI (ponuda tovarnog prostora) - CPT fc_truck.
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
		'allow_claim'     => empty( $data['allow_claim'] ) ? 0 : 1,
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

	$clean['distance_km']  = $clean['to_city'] ? fc_calculate_distance( $clean['from_city'], $clean['from_country'], $clean['to_city'], $clean['to_country'] ) : 0;
	$clean['active_until'] = $clean['date_to'] ? $clean['date_to'] : $clean['date_from'];
	$clean                 = apply_filters( 'fc_truck_data', $clean, $data, $id );

	$result = fc_store_listing(
		'truck',
		$clean,
		$id,
		array(
			'company_id' => $data['company_id'] ?? 0,
			'user_id'    => $data['user_id'] ?? 0,
		)
	);

	if ( ! is_wp_error( $result ) ) {
		do_action( 'fc_truck_saved', $result, $clean, ! $id );
	}
	return $result;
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
	$mq = array(
		fc_mq_in( 'from_country', $filters['from'] ?? array() ),
		fc_mq_in( 'to_country', $filters['to'] ?? array() ),
		fc_mq_like( 'from_city', $filters['from_city'] ?? '' ),
		fc_mq_like( 'to_city', $filters['to_city'] ?? '' ),
		fc_mq_in( 'vehicle_type_id', $filters['vehicle'] ?? array(), 'NUMERIC' ),
		fc_mq_in( 'trailer_type_id', $filters['trailer'] ?? array(), 'NUMERIC' ),
		fc_mq_cmp( 'weight_t', ( $filters['weight_min'] ?? '' ) === '' ? '' : fc_num( $filters['weight_min'] ), '>=' ),
	);
	if ( ! empty( $filters['date'] ) ) {
		$mq[] = fc_mq_cmp( 'active_until', $filters['date'], '>=', 'DATE' );
		$mq[] = fc_mq_cmp( 'date_from', $filters['date'], '<=', 'DATE' );
	}

	return fc_run_listing_query(
		'truck',
		apply_filters( 'fc_query_trucks_where', $mq, $filters ),
		array(
			'page'       => $page,
			'per_page'   => $per_page,
			'company_id' => $filters['company_id'] ?? 0,
			'sort_meta'  => 'date' === ( $filters['sort'] ?? '' ) ? '_fc_date_from' : '',
		)
	);
}
