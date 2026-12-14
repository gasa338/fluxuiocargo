<?php
/**
 * UTOVARI (ponuda tereta) - čuvanje, čitanje i pretraga.
 *
 * Tabele: fc_loads (glavni red), fc_load_stops (dodatni utovari/istovari),
 *         fc_load_requirements (traženi tipovi vozila i nadgradnje, više vrednosti).
 *
 * Funkcije:
 *   fc_save_load( $data, $id = 0 )        validacija + upis, vraća ID ili WP_Error
 *   fc_get_load_stops( $load_id )
 *   fc_get_load_requirements( $load_id )  ['vehicle' => [ids], 'trailer' => [ids]]
 *   fc_load_filters_from_request()        filteri iz URL-a (GET)
 *   fc_query_loads( $filters, $page )     ['items' => [...], 'total' => N]
 *
 * Hookovi:
 *   apply_filters( 'fc_load_data', $clean, $data, $id )   izmena podataka pre upisa
 *   do_action( 'fc_load_saved', $id, $clean, $is_new )
 *   apply_filters( 'fc_query_loads_where', $where, $filters )
 *
 * Dokumentacija: docs/features/listings.md
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Validira i upisuje utovar (novi ili izmena).
 *
 * Očekivani ključevi u $data (iz forme):
 *   from_country, from_city, from_zip, from_date, from_date_to,
 *   to_country, to_city, to_zip, to_date, to_date_to,
 *   weight_t, length_m, height_m, volume_m3, pallets, price, currency, description, contact_pref,
 *   vehicle_types[] , trailer_types[],
 *   stops => [ [type, country, city, zip, date_from, date_to], ... ]
 *   company_id, user_id (postavlja handler)
 *
 * @param array $data Podaci.
 * @param int   $id   ID za izmenu.
 * @return int|WP_Error
 */
function fc_save_load( $data, $id = 0 ) {
	global $wpdb;

	$clean = array(
		'from_country' => strtoupper( sanitize_text_field( $data['from_country'] ?? '' ) ),
		'from_city'    => sanitize_text_field( $data['from_city'] ?? '' ),
		'from_zip'     => sanitize_text_field( $data['from_zip'] ?? '' ),
		'from_date'    => fc_clean_date( $data['from_date'] ?? '' ),
		'from_date_to' => fc_clean_date( $data['from_date_to'] ?? '' ),
		'to_country'   => strtoupper( sanitize_text_field( $data['to_country'] ?? '' ) ),
		'to_city'      => sanitize_text_field( $data['to_city'] ?? '' ),
		'to_zip'       => sanitize_text_field( $data['to_zip'] ?? '' ),
		'to_date'      => fc_clean_date( $data['to_date'] ?? '' ),
		'to_date_to'   => fc_clean_date( $data['to_date_to'] ?? '' ),
		'weight_t'     => fc_num( $data['weight_t'] ?? 0 ),
		'length_m'     => fc_num( $data['length_m'] ?? 0 ),
		'height_m'     => fc_num( $data['height_m'] ?? 0 ),
		'volume_m3'    => fc_num( $data['volume_m3'] ?? 0 ),
		'pallets'      => absint( $data['pallets'] ?? 0 ),
		'price'        => fc_num( $data['price'] ?? 0 ),
		'currency'     => isset( fc_currencies()[ $data['currency'] ?? '' ] ) ? $data['currency'] : 'EUR',
		'description'  => sanitize_textarea_field( $data['description'] ?? '' ),
		'contact_pref' => absint( $data['contact_pref'] ?? 0 ),
	);

	// Obavezna polja.
	if ( ! fc_is_country( $clean['from_country'] ) || ! fc_is_country( $clean['to_country'] ) || ! $clean['from_city'] || ! $clean['to_city'] || ! $clean['from_date'] ) {
		return new WP_Error( 'required_fields' );
	}
	// Logični datumi: "do" ne može biti pre "od".
	if ( $clean['from_date_to'] && $clean['from_date_to'] < $clean['from_date'] ) {
		$clean['from_date_to'] = null;
	}
	if ( $clean['to_date'] && $clean['to_date'] < $clean['from_date'] ) {
		$clean['to_date'] = $clean['from_date'];
	}
	if ( $clean['to_date_to'] && ( ! $clean['to_date'] || $clean['to_date_to'] < $clean['to_date'] ) ) {
		$clean['to_date_to'] = null;
	}

	$clean['distance_km'] = fc_calculate_distance( $clean['from_city'], $clean['from_country'], $clean['to_city'], $clean['to_country'] );

	$clean = apply_filters( 'fc_load_data', $clean, $data, $id );

	$is_new = ! $id;
	if ( $is_new ) {
		$clean['code']       = fc_generate_code();
		$clean['company_id'] = absint( $data['company_id'] ?? 0 );
		$clean['user_id']    = absint( $data['user_id'] ?? 0 );
		$clean['status']     = 'active';
		$clean['created_at'] = current_time( 'mysql' );
		$wpdb->insert( fc_table( 'loads' ), $clean );
		$id = (int) $wpdb->insert_id;
	} else {
		$clean['updated_at'] = current_time( 'mysql' );
		$wpdb->update( fc_table( 'loads' ), $clean, array( 'id' => (int) $id ) );
	}

	if ( ! $id ) {
		return new WP_Error( 'db_error' );
	}

	fc_save_load_requirements( $id, 'vehicle', $data['vehicle_types'] ?? array() );
	fc_save_load_requirements( $id, 'trailer', $data['trailer_types'] ?? array() );
	fc_save_load_stops( $id, $data['stops'] ?? array() );

	do_action( 'fc_load_saved', $id, $clean, $is_new );
	return $id;
}

/**
 * Upisuje tražene tipove (briše stare pa upisuje nove).
 *
 * @param int    $load_id Teret.
 * @param string $kind    vehicle|trailer.
 * @param array  $ids     ID-evi iz šifarnika.
 */
function fc_save_load_requirements( $load_id, $kind, $ids ) {
	global $wpdb;
	$table = fc_table( 'load_requirements' );
	$wpdb->delete( $table, array( 'load_id' => $load_id, 'kind' => $kind ) );
	foreach ( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) as $lookup_id ) {
		$wpdb->insert( $table, array( 'load_id' => $load_id, 'kind' => $kind, 'lookup_id' => $lookup_id ) );
	}
}

/**
 * Upisuje dodatna mesta utovara/istovara (briše stara pa upisuje nova).
 *
 * @param int   $load_id Teret.
 * @param array $stops   Lista stanica.
 */
function fc_save_load_stops( $load_id, $stops ) {
	global $wpdb;
	$table = fc_table( 'load_stops' );
	$wpdb->delete( $table, array( 'load_id' => $load_id ) );

	$max = (int) fc_option( 'max_extra_stops' ) * 2; // Utovari + istovari.
	$i   = 0;
	foreach ( (array) $stops as $stop ) {
		$city    = sanitize_text_field( $stop['city'] ?? '' );
		$country = strtoupper( sanitize_text_field( $stop['country'] ?? '' ) );
		if ( '' === $city || ! fc_is_country( $country ) || $i >= $max ) {
			continue;
		}
		$wpdb->insert(
			$table,
			array(
				'load_id'   => $load_id,
				'stop_type' => 'delivery' === ( $stop['type'] ?? '' ) ? 'delivery' : 'pickup',
				'country'   => $country,
				'city'      => $city,
				'zip'       => sanitize_text_field( $stop['zip'] ?? '' ),
				'date_from' => fc_clean_date( $stop['date_from'] ?? '' ),
				'date_to'   => fc_clean_date( $stop['date_to'] ?? '' ),
				'sort'      => $i++,
			)
		);
	}
}

/**
 * Dodatne stanice tereta.
 *
 * @param int $load_id Teret.
 * @return array
 */
function fc_get_load_stops( $load_id ) {
	global $wpdb;
	return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . fc_table( 'load_stops' ) . ' WHERE load_id = %d ORDER BY stop_type DESC, sort', $load_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/**
 * Traženi tipovi vozila i nadgradnje.
 *
 * @param int $load_id Teret.
 * @return array ['vehicle' => [ids], 'trailer' => [ids]]
 */
function fc_get_load_requirements( $load_id ) {
	global $wpdb;
	$out  = array( 'vehicle' => array(), 'trailer' => array() );
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT kind, lookup_id FROM ' . fc_table( 'load_requirements' ) . ' WHERE load_id = %d', $load_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	foreach ( $rows as $r ) {
		$out[ $r->kind ][] = (int) $r->lookup_id;
	}
	return $out;
}

/**
 * Filteri iz URL-a. Isti ključevi se koriste u formi za filtriranje.
 *
 * @return array
 */
function fc_load_filters_from_request() {
	return array(
		'from'       => array_filter( fc_request_array( 'from' ), 'fc_is_country' ),
		'to'         => array_filter( fc_request_array( 'to' ), 'fc_is_country' ),
		'from_city'  => fc_request( 'from_city' ),
		'to_city'    => fc_request( 'to_city' ),
		'vehicle'    => array_map( 'absint', fc_request_array( 'vehicle' ) ),
		'trailer'    => array_map( 'absint', fc_request_array( 'trailer' ) ),
		'weight_min' => fc_request( 'weight_min' ),
		'weight_max' => fc_request( 'weight_max' ),
		'length_min' => fc_request( 'length_min' ),
		'length_max' => fc_request( 'length_max' ),
		'date'       => fc_clean_date( fc_request( 'date' ) ),
		'sort'       => fc_request( 'sort', 'new' ),
	);
}

/**
 * Pretraga utovara.
 *
 * Posebni ključevi u $filters:
 *   company_id  => samo oglasi firme ("Moji utovari"), uključuje i stare
 *
 * @param array $filters  Filteri (fc_load_filters_from_request()).
 * @param int   $page     Strana.
 * @param int   $per_page Po strani.
 * @return array ['items' => object[], 'total' => int]
 */
function fc_query_loads( $filters, $page = 1, $per_page = 30 ) {
	global $wpdb;
	$t     = fc_table( 'loads' );
	$req   = fc_table( 'load_requirements' );
	$where = array( "l.status = 'active'" );

	if ( ! empty( $filters['company_id'] ) ) {
		$where[] = $wpdb->prepare( 'l.company_id = %d', $filters['company_id'] );
	} else {
		$days    = max( 0, (int) fc_option( 'loads_days_back' ) );
		$where[] = $wpdb->prepare( 'COALESCE(l.from_date_to, l.from_date) >= %s', wp_date( 'Y-m-d', strtotime( '-' . $days . ' days' ) ) );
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
		$where[] = "l.id IN (SELECT load_id FROM $req WHERE kind = 'vehicle' AND lookup_id IN " . fc_sql_in( $filters['vehicle'], '%d' ) . ')';
	}
	if ( ! empty( $filters['trailer'] ) ) {
		$where[] = "l.id IN (SELECT load_id FROM $req WHERE kind = 'trailer' AND lookup_id IN " . fc_sql_in( $filters['trailer'], '%d' ) . ')';
	}
	foreach ( array( 'weight' => 'weight_t', 'length' => 'length_m' ) as $f => $col ) {
		if ( '' !== ( $filters[ $f . '_min' ] ?? '' ) ) {
			$where[] = $wpdb->prepare( "l.$col >= %f", fc_num( $filters[ $f . '_min' ] ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		}
		if ( '' !== ( $filters[ $f . '_max' ] ?? '' ) ) {
			$where[] = $wpdb->prepare( "l.$col <= %f", fc_num( $filters[ $f . '_max' ] ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		}
	}
	if ( ! empty( $filters['date'] ) ) {
		$where[] = $wpdb->prepare( 'COALESCE(l.from_date_to, l.from_date) >= %s AND l.from_date <= %s', $filters['date'], $filters['date'] );
	}

	$where = apply_filters( 'fc_query_loads_where', $where, $filters );
	$sql_w = implode( ' AND ', $where );
	$order = 'date' === ( $filters['sort'] ?? '' ) ? 'l.from_date ASC, l.id DESC' : 'l.created_at DESC, l.id DESC';

	$total  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t l WHERE $sql_w" ); // phpcs:ignore WordPress.DB.PreparedSQL
	$offset = ( max( 1, $page ) - 1 ) * $per_page;
	$items  = $wpdb->get_results(
		"SELECT l.*, c.name AS company_name FROM $t l
		LEFT JOIN " . fc_table( 'companies' ) . " c ON c.id = l.company_id
		WHERE $sql_w ORDER BY $order LIMIT " . (int) $offset . ', ' . (int) $per_page // phpcs:ignore WordPress.DB.PreparedSQL
	);

	fc_attach_load_extras( $items );

	return array(
		'items' => $items,
		'total' => $total,
	);
}

/**
 * Dodaje svakom teretu u listi: vehicle_ids, trailer_ids, pickups (broj), deliveries (broj).
 * Radi sa 2 upita za celu stranu (umesto upita po redu).
 *
 * @param array $items Tereti (menja se po referenci).
 */
function fc_attach_load_extras( &$items ) {
	global $wpdb;
	if ( ! $items ) {
		return;
	}
	$ids = wp_list_pluck( $items, 'id' );
	$in  = fc_sql_in( $ids, '%d' );

	$reqs  = $wpdb->get_results( 'SELECT load_id, kind, lookup_id FROM ' . fc_table( 'load_requirements' ) . " WHERE load_id IN $in" ); // phpcs:ignore WordPress.DB.PreparedSQL
	$stops = $wpdb->get_results( 'SELECT load_id, stop_type, COUNT(*) AS n FROM ' . fc_table( 'load_stops' ) . " WHERE load_id IN $in GROUP BY load_id, stop_type" ); // phpcs:ignore WordPress.DB.PreparedSQL

	$map = array();
	foreach ( $reqs as $r ) {
		$map[ $r->load_id ][ $r->kind ][] = (int) $r->lookup_id;
	}
	$stop_map = array();
	foreach ( $stops as $s ) {
		$stop_map[ $s->load_id ][ $s->stop_type ] = (int) $s->n;
	}

	foreach ( $items as $item ) {
		$item->vehicle_ids = $map[ $item->id ]['vehicle'] ?? array();
		$item->trailer_ids = $map[ $item->id ]['trailer'] ?? array();
		$item->pickups     = $stop_map[ $item->id ]['pickup'] ?? 0;
		$item->deliveries  = $stop_map[ $item->id ]['delivery'] ?? 0;
	}
}
