<?php
/**
 * KOORDINATE I ADRESE UTOVARA – priprema za mapu utovara.
 *
 * Svaki utovar (i svako dodatno mesto) ima pored države/grada/PTT-a i:
 *   from_address / to_address   ulica i broj (opciono)
 *   from_lat, from_lng / to_lat, to_lng   koordinate (decimal 10,7; NULL = nepoznato)
 *   listing_stops.address, lat, lng       isto za dodatna mesta
 *
 * Odakle dolaze koordinate (redom):
 *   1. polje "Koordinate" u formi – popunjava ga Google Places autocomplete adrese (assets/js initPlacesIn),
 *      a korisnik može i ručno da nalepi "44.8125, 20.4612" iz Google mapa
 *   2. geokodiranje adrese/grada preko Google Geocoding API-ja (ako je unet ključ) – keš 180 dana po adresi
 *   3. JSON uvoz (docs/JSON-UVOZ.md – place.address, place.lat, place.lng)
 *
 * Funkcije:
 *   fc_parse_coords( $text )                         "lat, lng" → [lat, lng] ili null
 *   fc_geocode( $address, $city, $zip, $country )   [lat, lng] ili null (Google, keš)
 *   fc_coords_for_place( $coords, $address, $city, $zip, $country )   1. pa 2.
 *   fc_load_map_points( $args )                      tačke za mapu utovara (aktivni utovari sa koordinatama)
 *   fc_koordinate_popuni( $limit )                   dopunjava koordinate postojećih utovara (WP-CLI: wp fc koordinate)
 *
 * AJAX: fc_mapa_utovara → GeoJSON FeatureCollection aktivnih utovara (samo članovi sa pristupom) – za buduću mapu.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Parsira koordinate iz teksta "44.8125, 20.4612" (ili "44.8125 20.4612").
 *
 * @param string $text Tekst.
 * @return float[]|null [lat, lng]
 */
function fc_parse_coords( $text ) {
	if ( ! preg_match( '/^\s*(-?\d{1,2}(?:\.\d+)?)\s*[,; ]\s*(-?\d{1,3}(?:\.\d+)?)\s*$/', (string) $text, $m ) ) {
		return null;
	}
	$lat = (float) $m[1];
	$lng = (float) $m[2];
	if ( $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || ( 0.0 === $lat && 0.0 === $lng ) ) {
		return null;
	}
	return array( round( $lat, 7 ), round( $lng, 7 ) );
}

/**
 * Geokodiranje preko Google Geocoding API-ja (isti ključ kao za mape). Keš 180 dana po adresi.
 *
 * @param string $address Ulica i broj.
 * @param string $city    Grad.
 * @param string $zip     PTT.
 * @param string $country ISO2.
 * @return float[]|null
 */
function fc_geocode( $address, $city, $zip, $country ) {
	$key = (string) fc_option( 'google_maps_key' );
	if ( ! $key || ! $city || ! apply_filters( 'fc_geocode_enabled', true ) ) {
		return null;
	}
	$upit  = trim( implode( ', ', array_filter( array( $address, trim( $zip . ' ' . $city ), fc_country_name( $country ) ) ) ) );
	$kes   = 'fc_geo_' . md5( strtolower( $upit ) );
	$tacka = get_transient( $kes );
	if ( false !== $tacka ) {
		return $tacka ? $tacka : null;
	}

	$odgovor = wp_remote_get(
		add_query_arg(
			array(
				'address'    => rawurlencode( $upit ),
				'components' => 'country:' . $country,
				'key'        => $key,
			),
			'https://maps.googleapis.com/maps/api/geocode/json'
		),
		array( 'timeout' => 6 )
	);
	$telo  = is_wp_error( $odgovor ) ? null : json_decode( wp_remote_retrieve_body( $odgovor ), true );
	$loc   = $telo['results'][0]['geometry']['location'] ?? null;
	$tacka = $loc ? array( round( (float) $loc['lat'], 7 ), round( (float) $loc['lng'], 7 ) ) : array();

	// Greška mreže se ne kešira dugo (pokušaj ponovo za sat), "nema rezultata" se kešira kao prazno.
	set_transient( $kes, $tacka, is_wp_error( $odgovor ) ? HOUR_IN_SECONDS : 180 * DAY_IN_SECONDS );
	return $tacka ? $tacka : null;
}

/**
 * Koordinate jednog mesta: iz unetog teksta ili geokodiranjem.
 *
 * @param string $coords  Tekst "lat, lng" iz forme (može prazno).
 * @param string $address Adresa.
 * @param string $city    Grad.
 * @param string $zip     PTT.
 * @param string $country ISO2.
 * @return float[]|null
 */
function fc_coords_for_place( $coords, $address, $city, $zip, $country ) {
	$tacka = fc_parse_coords( $coords );
	if ( ! $tacka ) {
		$tacka = fc_geocode( $address, $city, $zip, $country );
	}
	return apply_filters( 'fc_coords_for_place', $tacka, compact( 'address', 'city', 'zip', 'country' ) );
}

/**
 * Tekst koordinata za polje forme.
 *
 * @param mixed $lat Lat.
 * @param mixed $lng Lng.
 * @return string
 */
function fc_coords_text( $lat, $lng ) {
	return ( null === $lat || '' === (string) $lat || null === $lng ) ? '' : rtrim( rtrim( (string) $lat, '0' ), '.' ) . ', ' . rtrim( rtrim( (string) $lng, '0' ), '.' );
}

/**
 * Tačke za mapu utovara: aktivni utovari sa koordinatama mesta utovara.
 *
 * @param array $args limit (default 500), country (ISO2 utovara, opciono).
 * @return array[] [ id, code, lat, lng, to_lat, to_lng, from, to, date, url ]
 */
function fc_load_map_points( $args = array() ) {
	global $wpdb;
	$t     = fc_listing_table( 'load' );
	$where = array(
		"p.post_status = 'publish'",
		'l.from_lat IS NOT NULL',
		$wpdb->prepare( 'l.active_until >= %s', wp_date( 'Y-m-d', strtotime( '-' . max( 0, (int) fc_option( 'loads_days_back' ) ) . ' days' ) ) ),
	);
	if ( ! empty( $args['country'] ) ) {
		$where[] = $wpdb->prepare( 'l.from_country = %s', strtoupper( $args['country'] ) );
	}
	$rows = $wpdb->get_results( "SELECT l.post_id, l.code, l.from_lat, l.from_lng, l.to_lat, l.to_lng, l.from_city, l.from_country, l.to_city, l.to_country, l.from_date FROM {$wpdb->posts} p INNER JOIN $t l ON l.post_id = p.ID WHERE " . implode( ' AND ', $where ) . ' ORDER BY p.post_date DESC LIMIT ' . (int) ( $args['limit'] ?? 500 ) ); // phpcs:ignore WordPress.DB.PreparedSQL

	$tacke = array();
	foreach ( (array) $rows as $r ) {
		$tacke[] = array(
			'id'     => (int) $r->post_id,
			'code'   => $r->code,
			'lat'    => (float) $r->from_lat,
			'lng'    => (float) $r->from_lng,
			'to_lat' => null === $r->to_lat ? null : (float) $r->to_lat,
			'to_lng' => null === $r->to_lng ? null : (float) $r->to_lng,
			'from'   => $r->from_city . ' (' . $r->from_country . ')',
			'to'     => $r->to_city . ' (' . $r->to_country . ')',
			'date'   => $r->from_date,
			'url'    => get_permalink( (int) $r->post_id ),
		);
	}
	return apply_filters( 'fc_load_map_points', $tacke, $args );
}

add_action( 'wp_ajax_fc_mapa_utovara', 'fc_ajax_mapa_utovara' );

/**
 * GeoJSON aktivnih utovara (za buduću mapu utovara – Google Maps Data layer / Leaflet).
 */
function fc_ajax_mapa_utovara() {
	if ( ! fc_user_can_view_details() ) {
		wp_send_json_error( null, 403 );
	}
	$features = array();
	foreach ( fc_load_map_points( array( 'country' => sanitize_text_field( wp_unslash( $_GET['country'] ?? '' ) ) ) ) as $t ) { // phpcs:ignore WordPress.Security.NonceVerification
		$features[] = array(
			'type'       => 'Feature',
			'geometry'   => array(
				'type'        => 'Point',
				'coordinates' => array( $t['lng'], $t['lat'] ),
			),
			'properties' => array_diff_key( $t, array_flip( array( 'lat', 'lng' ) ) ),
		);
	}
	wp_send_json(
		array(
			'type'     => 'FeatureCollection',
			'features' => $features,
		)
	);
}

/**
 * Dopunjava koordinate postojećih utovara geokodiranjem grada (potreban Google ključ; keš po gradu,
 * pa isti grad košta jedan poziv). Pokretanje: wp fc koordinate [--limit=500].
 *
 * @param int $limit Max. utovara.
 * @return int Broj dopunjenih.
 */
function fc_koordinate_popuni( $limit = 500 ) {
	global $wpdb;
	$t    = fc_listing_table( 'load' );
	$rows = $wpdb->get_results( "SELECT post_id, from_address, from_city, from_zip, from_country, to_address, to_city, to_zip, to_country FROM $t WHERE from_lat IS NULL AND from_city <> '' ORDER BY post_id DESC LIMIT " . (int) $limit ); // phpcs:ignore WordPress.DB.PreparedSQL
	$n    = 0;
	foreach ( (array) $rows as $r ) {
		$od = fc_geocode( $r->from_address, $r->from_city, $r->from_zip, $r->from_country );
		$do = fc_geocode( $r->to_address, $r->to_city, $r->to_zip, $r->to_country );
		if ( $od ) {
			$wpdb->update(
				$t,
				array(
					'from_lat' => $od[0],
					'from_lng' => $od[1],
					'to_lat'   => $do ? $do[0] : null,
					'to_lng'   => $do ? $do[1] : null,
				),
				array( 'post_id' => (int) $r->post_id )
			);
			fc_listing_cache_clear( (int) $r->post_id );
			++$n;
		}
	}
	return $n;
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'fc koordinate',
		function ( $args, $assoc ) {
			$n = fc_koordinate_popuni( (int) ( $assoc['limit'] ?? 500 ) );
			WP_CLI::success( sprintf( 'Dopunjeno koordinata: %d', $n ) );
		}
	);
}
