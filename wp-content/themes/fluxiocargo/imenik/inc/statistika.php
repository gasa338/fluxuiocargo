<?php
/**
 * Brojke firme za profil i listu (jedan upit po vrsti podatka za celu stranu firmi).
 *
 *   active        aktivni oglasi (objavljeni, svih vrsta)
 *   published     ukupno objavljenih oglasa (i obrisani)
 *   realized      realizovani oglasi KAO OGLAŠIVAČ – oglas firme koji je preuzet ili je prihvaćena prijava
 *   taken         realizovano KAO PREVOZNIK – prihvaćene prijave i ekskluzivna preuzimanja tuđih oglasa
 *   followers     broj pratilaca
 *   viewed        broj različitih oglasa koje je firma pregledala (vidi samo sama firma)
 *   loads_*       isto samo za utovare (active / realized / taken / viewed)
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Brojke za više firmi odjednom.
 *
 * @param int[] $ids Firme.
 * @return array company_id => [ active, published, realized, taken, followers, viewed, loads_active, loads_realized, loads_taken, loads_viewed ]
 */
function fc_company_stats_batch( $ids ) {
	global $wpdb;
	$ids = array_values( array_unique( array_filter( array_map( 'intval', (array) $ids ) ) ) );
	$out = array();
	foreach ( $ids as $id ) {
		$out[ $id ] = array_fill_keys( array( 'active', 'published', 'realized', 'taken', 'followers', 'viewed', 'loads_active', 'loads_realized', 'loads_taken', 'loads_viewed' ), 0 );
	}
	if ( ! $ids ) {
		return $out;
	}
	$in = fc_sql_in( $ids, '%d' );

	foreach ( fc_listing_kinds() as $kind => $k ) {
		$table = fc_listing_table( $kind );
		$rows  = $wpdb->get_results(
			"SELECT l.company_id,
				SUM(p.post_status = 'publish') AS active,
				COUNT(*) AS published,
				SUM(l.claim_company > 0) AS realized
			FROM $table l INNER JOIN {$wpdb->posts} p ON p.ID = l.post_id
			WHERE l.company_id IN $in AND p.post_status IN ('publish','trash')
			GROUP BY l.company_id" // phpcs:ignore WordPress.DB.PreparedSQL
		);
		foreach ( $rows as $r ) {
			$c = (int) $r->company_id;
			$out[ $c ]['active']    += (int) $r->active;
			$out[ $c ]['published'] += (int) $r->published;
			$out[ $c ]['realized']  += (int) $r->realized;
			if ( 'load' === $kind ) {
				$out[ $c ]['loads_active']   = (int) $r->active;
				$out[ $c ]['loads_realized'] = (int) $r->realized;
			}
		}
	}

	// Preuzeto / prihvaćeno kao prevoznik: prijave (CPT fc_prijava) sa statusom accepted.
	foreach ( $wpdb->get_results(
		"SELECT c.meta_value AS company_id, COUNT(*) n, SUM(k.meta_value = 'load') loads FROM {$wpdb->posts} p
		INNER JOIN {$wpdb->postmeta} st ON st.post_id = p.ID AND st.meta_key = '_fc_status' AND st.meta_value = 'accepted'
		INNER JOIN {$wpdb->postmeta} c ON c.post_id = p.ID AND c.meta_key = '_fc_company_id'
		LEFT JOIN {$wpdb->postmeta} k ON k.post_id = p.ID AND k.meta_key = '_fc_kind'
		WHERE p.post_type = 'fc_prijava' AND p.post_status = 'publish' AND c.meta_value IN $in GROUP BY c.meta_value" // phpcs:ignore WordPress.DB.PreparedSQL
	) as $r ) {
		$out[ (int) $r->company_id ]['taken']       = (int) $r->n;
		$out[ (int) $r->company_id ]['loads_taken'] = (int) $r->loads;
	}
	// Pratioci: user meta _fc_prati.
	foreach ( $wpdb->get_results( "SELECT meta_value AS company_id, COUNT(*) n FROM {$wpdb->usermeta} WHERE meta_key = '_fc_prati' AND meta_value IN $in GROUP BY meta_value" ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL
		$out[ (int) $r->company_id ]['followers'] = (int) $r->n;
	}
	foreach ( $wpdb->get_results( 'SELECT company_id, COUNT(*) n, SUM(kind = \'load\') loads FROM ' . fc_table( 'listing_views' ) . " WHERE company_id IN $in GROUP BY company_id" ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL
		$out[ (int) $r->company_id ]['viewed']       = (int) $r->n;
		$out[ (int) $r->company_id ]['loads_viewed'] = (int) $r->loads;
	}
	return $out;
}

/**
 * Brojke jedne firme.
 *
 * @param int $company_id Firma.
 * @return array
 */
function fc_company_stats( $company_id ) {
	$all = fc_company_stats_batch( array( $company_id ) );
	return $all[ (int) $company_id ] ?? array();
}
