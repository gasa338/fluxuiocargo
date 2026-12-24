<?php
/**
 * Računanje kilometraže između dva grada preko Google Distance Matrix API-ja.
 * Radi samo ako je unet Google Maps API ključ u opcijama teme (tab Berza).
 * Rezultat se kešira 30 dana (ista ruta se ne plaća dvaput).
 *
 *   fc_calculate_distance( 'Beograd', 'RS', 'München', 'DE' )  => 820 (km) ili 0
 *
 * Filter 'fc_calculate_distance' omogućava drugi servis (npr. OSRM) bez menjanja koda.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Kilometraža rute.
 *
 * @param string $from_city    Grad polaska.
 * @param string $from_country ISO2.
 * @param string $to_city      Grad dolaska.
 * @param string $to_country   ISO2.
 * @return int Kilometri (0 ako nije moguće izračunati).
 */
function fc_calculate_distance( $from_city, $from_country, $to_city, $to_country ) {
	$pre = apply_filters( 'fc_calculate_distance', null, $from_city, $from_country, $to_city, $to_country );
	if ( null !== $pre ) {
		return (int) $pre;
	}

	$key = fc_option( 'google_maps_key' );
	if ( ! $key || ! $from_city || ! $to_city ) {
		return 0;
	}

	$origin      = $from_city . ', ' . fc_country_name( $from_country );
	$destination = $to_city . ', ' . fc_country_name( $to_country );
	$cache_key   = 'fc_dist_' . md5( strtolower( $origin . '|' . $destination ) );

	$cached = get_transient( $cache_key );
	if ( false !== $cached ) {
		return (int) $cached;
	}

	$url = add_query_arg(
		array(
			'origins'      => rawurlencode( $origin ),
			'destinations' => rawurlencode( $destination ),
			'units'        => 'metric',
			'key'          => rawurlencode( $key ),
		),
		'https://maps.googleapis.com/maps/api/distancematrix/json'
	);

	$response = wp_remote_get( $url, array( 'timeout' => 6 ) );
	if ( is_wp_error( $response ) ) {
		return 0;
	}

	$body   = json_decode( wp_remote_retrieve_body( $response ), true );
	$meters = $body['rows'][0]['elements'][0]['distance']['value'] ?? 0;
	$km     = (int) round( $meters / 1000 );

	set_transient( $cache_key, $km, 30 * DAY_IN_SECONDS );
	return $km;
}
