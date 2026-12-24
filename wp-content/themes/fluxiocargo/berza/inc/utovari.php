<?php
/**
 * UTOVARI (ponuda tereta) - CPT fc_load: čuvanje, čitanje i pretraga.
 *
 * Meta: _fc_from_*, _fc_to_*, _fc_weight_t ... (vidi fc_save_load()),
 *       from_/to_address + from_/to_lat/lng (adresa i koordinate – mapa utovara, berza/inc/koordinate.php),
 *       _fc_vehicle_req / _fc_trailer_req (više redova - traženi tipovi vozila i nadgradnje),
 *       _fc_stops (niz dodatnih utovara/istovara).
 *
 * Funkcije:
 *   fc_save_load( $data, $id = 0 )        validacija + upis, vraća ID ili WP_Error
 *   fc_get_load_stops( $load_id )         lista objekata (stop_type, country, city, zip, date_from, date_to)
 *   fc_get_load_requirements( $load_id )  ['vehicle' => [ids], 'trailer' => [ids]]
 *   fc_load_filters_from_request()        filteri iz URL-a (GET)
 *   fc_query_loads( $filters, $page )     ['items' => [...], 'total' => N]
 *
 * Hookovi:
 *   apply_filters( 'fc_load_data', $clean, $data, $id )   izmena podataka pre upisa
 *   do_action( 'fc_load_saved', $id, $clean, $is_new )
 *   apply_filters( 'fc_query_loads_where', $where, $filters )   SQL uslovi nad tabelom (alias l)
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Validira i upisuje utovar (novi ili izmena).
 *
 * @param array $data Podaci iz forme (+ company_id, user_id, stops).
 * @param int   $id   ID za izmenu.
 * @return int|WP_Error
 */
function fc_save_load( $data, $id = 0 ) {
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
		'from_address' => sanitize_text_field( $data['from_address'] ?? '' ),
		'to_address'   => sanitize_text_field( $data['to_address'] ?? '' ),
		'weight_t'     => fc_num( $data['weight_t'] ?? 0 ),
		'length_m'     => fc_num( $data['length_m'] ?? 0 ),
		'height_m'     => fc_num( $data['height_m'] ?? 0 ),
		'volume_m3'    => fc_num( $data['volume_m3'] ?? 0 ),
		'pallets'      => absint( $data['pallets'] ?? 0 ),
		'price'        => fc_num( $data['price'] ?? 0 ),
		'currency'     => isset( fc_currencies()[ $data['currency'] ?? '' ] ) ? $data['currency'] : 'EUR',
		'description'  => sanitize_textarea_field( $data['description'] ?? '' ),
		'contact_pref' => absint( $data['contact_pref'] ?? 0 ),
		'allow_claim'  => empty( $data['allow_claim'] ) ? 0 : 1,
	);

	if ( ! fc_is_country( $clean['from_country'] ) || ! fc_is_country( $clean['to_country'] ) || ! $clean['from_city'] || ! $clean['to_city'] || ! $clean['from_date'] ) {
		return new WP_Error( 'required_fields' );
	}
	if ( $clean['from_date_to'] && $clean['from_date_to'] < $clean['from_date'] ) {
		$clean['from_date_to'] = null;
	}
	if ( $clean['to_date'] && $clean['to_date'] < $clean['from_date'] ) {
		$clean['to_date'] = $clean['from_date'];
	}
	if ( $clean['to_date_to'] && ( ! $clean['to_date'] || $clean['to_date_to'] < $clean['to_date'] ) ) {
		$clean['to_date_to'] = null;
	}

	$clean['distance_km']  = fc_calculate_distance( $clean['from_city'], $clean['from_country'], $clean['to_city'], $clean['to_country'] );
	$clean['active_until'] = $clean['from_date_to'] ? $clean['from_date_to'] : $clean['from_date'];
	$clean['stops']        = fc_clean_load_stops( $data['stops'] ?? array() );

	// Koordinate: iz polja "Koordinate" (Google autocomplete ih popuni) ili geokodiranjem adrese (berza/inc/koordinate.php).
	foreach ( array( 'from', 'to' ) as $strana ) {
		$tacka = fc_coords_for_place( $data[ $strana . '_coords' ] ?? '', $clean[ $strana . '_address' ], $clean[ $strana . '_city' ], $clean[ $strana . '_zip' ], $clean[ $strana . '_country' ] );
		$clean[ $strana . '_lat' ] = $tacka ? $tacka[0] : null;
		$clean[ $strana . '_lng' ] = $tacka ? $tacka[1] : null;
	}

	$clean = apply_filters( 'fc_load_data', $clean, $data, $id );

	$result = fc_store_listing(
		'load',
		$clean,
		$id,
		array(
			'company_id' => $data['company_id'] ?? 0,
			'user_id'    => $data['user_id'] ?? 0,
			'multi'      => array(
				'vehicle_req' => $data['vehicle_types'] ?? array(),
				'trailer_req' => $data['trailer_types'] ?? array(),
			),
		)
	);

	if ( ! is_wp_error( $result ) ) {
		do_action( 'fc_load_saved', $result, $clean, ! $id );
	}
	return $result;
}

/**
 * Čisti dodatna mesta utovara/istovara.
 *
 * @param array $stops Lista stanica iz forme.
 * @return array
 */
function fc_clean_load_stops( $stops ) {
	$max   = (int) fc_option( 'max_extra_stops' ) * 2; // Utovari + istovari.
	$clean = array();
	foreach ( (array) $stops as $stop ) {
		$city    = sanitize_text_field( $stop['city'] ?? '' );
		$country = strtoupper( sanitize_text_field( $stop['country'] ?? '' ) );
		if ( '' === $city || ! fc_is_country( $country ) || count( $clean ) >= $max ) {
			continue;
		}
		$zip     = sanitize_text_field( $stop['zip'] ?? '' );
		$address = sanitize_text_field( $stop['address'] ?? '' );
		$coords  = $stop['coords'] ?? ( isset( $stop['lat'], $stop['lng'] ) ? $stop['lat'] . ',' . $stop['lng'] : '' );
		$tacka   = fc_coords_for_place( $coords, $address, $city, $zip, $country );
		$clean[] = array(
			'stop_type' => 'delivery' === ( $stop['type'] ?? '' ) ? 'delivery' : 'pickup',
			'country'   => $country,
			'city'      => $city,
			'zip'       => $zip,
			'date_from' => (string) fc_clean_date( $stop['date_from'] ?? '' ),
			'date_to'   => (string) fc_clean_date( $stop['date_to'] ?? '' ),
			'address'   => $address,
			'lat'       => $tacka ? $tacka[0] : null,
			'lng'       => $tacka ? $tacka[1] : null,
		);
	}
	return $clean;
}

/**
 * Dodatne stanice tereta (prvo utovari pa istovari).
 *
 * @param int $load_id Teret.
 * @return object[]
 */
function fc_get_load_stops( $load_id ) {
	$row = fc_listing_row( $load_id );
	// Tabela fc_listing_stops je već sortirana: prvo utovari (pickup), pa istovari.
	return $row ? array_map(
		function ( $s ) {
			return (object) $s;
		},
		(array) $row->stops
	) : array();
}

/**
 * Traženi tipovi vozila i nadgradnje.
 *
 * @param int $load_id Teret.
 * @return array ['vehicle' => [ids], 'trailer' => [ids]]
 */
function fc_get_load_requirements( $load_id ) {
	$row = fc_listing_row( $load_id );
	return array(
		'vehicle' => $row ? array_map( 'intval', (array) $row->vehicle_req ) : array(),
		'trailer' => $row ? array_map( 'intval', (array) $row->trailer_req ) : array(),
	);
}

/**
 * Dodaje svakom teretu: vehicle_ids, trailer_ids, pickups (broj), deliveries (broj).
 */
add_filter(
	'fc_listing_row',
	function ( $row ) {
		if ( 'load' !== $row->kind ) {
			return $row;
		}
		$row->vehicle_ids = $row->vehicle_req;
		$row->trailer_ids = $row->trailer_req;
		$row->pickups     = 0;
		$row->deliveries  = 0;
		foreach ( (array) ( $row->stops ?? array() ) as $stop ) {
			if ( 'delivery' === ( $stop['stop_type'] ?? '' ) ) {
				++$row->deliveries;
			} else {
				++$row->pickups;
			}
		}
		return $row;
	}
);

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
 * @param array $filters  Filteri (+ company_id za "Moji utovari").
 * @param int   $page     Strana.
 * @param int   $per_page Po strani.
 * @return array ['items' => object[], 'total' => int]
 */
function fc_query_loads( $filters, $page = 1, $per_page = 30 ) {
	$mq = array(
		fc_mq_in( 'from_country', $filters['from'] ?? array() ),
		fc_mq_in( 'to_country', $filters['to'] ?? array() ),
		fc_mq_like( 'from_city', $filters['from_city'] ?? '' ),
		fc_mq_like( 'to_city', $filters['to_city'] ?? '' ),
		fc_mq_in( 'vehicle_req', $filters['vehicle'] ?? array(), 'NUMERIC' ),
		fc_mq_in( 'trailer_req', $filters['trailer'] ?? array(), 'NUMERIC' ),
		fc_mq_cmp( 'weight_t', ( $filters['weight_min'] ?? '' ) === '' ? '' : fc_num( $filters['weight_min'] ), '>=' ),
		fc_mq_cmp( 'weight_t', ( $filters['weight_max'] ?? '' ) === '' ? '' : fc_num( $filters['weight_max'] ), '<=' ),
		fc_mq_cmp( 'length_m', ( $filters['length_min'] ?? '' ) === '' ? '' : fc_num( $filters['length_min'] ), '>=' ),
		fc_mq_cmp( 'length_m', ( $filters['length_max'] ?? '' ) === '' ? '' : fc_num( $filters['length_max'] ), '<=' ),
	);
	if ( ! empty( $filters['date'] ) ) {
		$mq[] = fc_mq_cmp( 'active_until', $filters['date'], '>=', 'DATE' );
		$mq[] = fc_mq_cmp( 'from_date', $filters['date'], '<=', 'DATE' );
	}

	return fc_run_listing_query(
		'load',
		apply_filters( 'fc_query_loads_where', $mq, $filters ),
		array(
			'page'       => $page,
			'per_page'   => $per_page,
			'company_id' => $filters['company_id'] ?? 0,
			'sort_meta'  => 'date' === ( $filters['sort'] ?? '' ) ? '_fc_from_date' : '',
		)
	);
}
