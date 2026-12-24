<?php
/**
 * EVIDENCIJA PREGLEDA: ko je pregledao koji oglas.
 *
 * Svaki oglas ima brojač pregleda (views u ravnoj tabeli, berza/ – fc_count_view). Pored toga ovde se
 * beleži KOJA FIRMA je pregledala oglas (tabela fc_listing_views: jedan red po oglasu i firmi,
 * broj pregleda te firme i poslednje vreme). Iz toga:
 *   - "Moj nalog → Pregledani oglasi": oglasi koje je moja firma otvarala
 *   - profil firme: broj pregledanih utovara (vidi samo sama firma)
 *
 * Poziva se iz fc_count_view() preko akcije fc_listing_viewed.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

add_action( 'fc_listing_viewed', 'fc_log_listing_view', 10, 2 );

/**
 * Upisuje pregled oglasa za firmu ulogovanog korisnika.
 *
 * @param string $kind Vrsta oglasa.
 * @param object $row  Oglas.
 */
function fc_log_listing_view( $kind, $row ) {
	global $wpdb;
	$company_id = fc_get_user_company_id();
	if ( ! $company_id || ! $row || (int) $row->company_id === $company_id ) {
		return;
	}
	$wpdb->query(
		$wpdb->prepare(
			'INSERT INTO ' . fc_table( 'listing_views' ) . ' (post_id, company_id, user_id, kind, views, viewed_at) VALUES (%d, %d, %d, %s, 1, %s)
			ON DUPLICATE KEY UPDATE views = views + 1, user_id = VALUES(user_id), viewed_at = VALUES(viewed_at)', // phpcs:ignore WordPress.DB.PreparedSQL
			$row->id,
			$company_id,
			get_current_user_id(),
			$kind,
			current_time( 'mysql' )
		)
	);
}

/**
 * Oglasi koje je firma pregledala (najnoviji prvi).
 *
 * @param int    $company_id Firma.
 * @param string $kind       Vrsta ('' = sve).
 * @param int    $page       Strana.
 * @param int    $per        Po strani.
 * @return array ['items' => [ [row, views, viewed_at, user_id] ], 'total' => int]
 */
function fc_company_viewed_listings( $company_id, $kind = '', $page = 1, $per = 20 ) {
	global $wpdb;
	$t     = fc_table( 'listing_views' );
	$where = $wpdb->prepare( 'v.company_id = %d', $company_id ) . ( $kind ? $wpdb->prepare( ' AND v.kind = %s', $kind ) : '' );
	$join  = "INNER JOIN {$wpdb->posts} p ON p.ID = v.post_id AND p.post_status = 'publish'";
	$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t v $join WHERE $where" ); // phpcs:ignore WordPress.DB.PreparedSQL
	$rows  = $wpdb->get_results( "SELECT v.* FROM $t v $join WHERE $where ORDER BY v.viewed_at DESC LIMIT " . (int) ( ( max( 1, $page ) - 1 ) * $per ) . ', ' . (int) $per ); // phpcs:ignore WordPress.DB.PreparedSQL

	$listings = $rows ? fc_listing_rows( wp_list_pluck( $rows, 'post_id' ) ) : array();
	$by_id    = array();
	foreach ( $listings as $l ) {
		$by_id[ (int) $l->id ] = $l;
	}
	$items = array();
	foreach ( $rows as $r ) {
		if ( isset( $by_id[ (int) $r->post_id ] ) ) {
			$items[] = array(
				'row'       => $by_id[ (int) $r->post_id ],
				'views'     => (int) $r->views,
				'viewed_at' => $r->viewed_at,
				'user_id'   => (int) $r->user_id,
			);
		}
	}
	return array(
		'items' => $items,
		'total' => $total,
	);
}

/**
 * Broj firmi koje su pregledale oglas (za vlasnika oglasa).
 *
 * @param int $post_id Oglas.
 * @return int
 */
function fc_listing_viewers_count( $post_id ) {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . fc_table( 'listing_views' ) . ' WHERE post_id = %d', $post_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}
