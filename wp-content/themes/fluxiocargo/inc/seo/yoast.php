<?php
/**
 * Yoast SEO integracija.
 *
 *  - "Moj nalog", "Prijava", "Registracija" i detalji oglasa (?view=) su noindex
 *  - Detalj oglasa dobija smislen <title> i meta opis ("Utovar Beograd → Minhen, 24t")
 *  - fc_breadcrumbs() koristi Yoast breadcrumbs ako je uključen (Yoast > Podešavanja > Breadcrumbs)
 *  - Radi i bez Yoast-a (koristi se WP filter document_title_parts i wp_robots)
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Da li je trenutna stranica privatna (ne indeksira se).
 *
 * @return bool
 */
function fc_is_private_page() {
	$private = fc_is_page( 'dashboard' ) || fc_is_page( 'login' ) || fc_is_page( 'register' ) || fc_request( 'view' );
	return (bool) apply_filters( 'fc_is_private_page', $private );
}

/**
 * Trenutno otvoren oglas (?view=ID na stranici utovara/kamiona/skladišta).
 *
 * @return array|null [kind, row]
 */
function fc_current_viewed_listing() {
	static $result = false;
	if ( false !== $result ) {
		return $result;
	}
	$result = null;
	$id     = absint( fc_request( 'view' ) );
	if ( ! $id ) {
		return $result;
	}
	foreach ( fc_listing_kinds() as $kind => $k ) {
		if ( fc_is_page( $k['page'] ) ) {
			$row    = fc_get_listing( $kind, $id );
			$result = $row ? array( $kind, $row ) : null;
		}
	}
	return $result;
}

/**
 * Naslov oglasa za SEO/prikaz.
 *
 * @param string $kind Vrsta.
 * @param object $row  Oglas.
 * @return string
 */
function fc_listing_title( $kind, $row ) {
	$k = fc_listing_kind( $kind );
	if ( 'warehouse' === $kind ) {
		return $k['label'] . ' ' . $row->city . ' (' . $row->country . ')' . ( $row->size_m2 ? ', ' . $row->size_m2 . ' m²' : '' );
	}
	return $k['label'] . ' ' . fc_route_label( $row->from_city, $row->from_country, $row->to_city, $row->to_country );
}

// Robots: Yoast.
add_filter(
	'wpseo_robots',
	function ( $robots ) {
		return fc_is_private_page() ? 'noindex, nofollow' : $robots;
	}
);

// Robots: bez Yoast-a (WP 5.7+).
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( fc_is_private_page() ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}
		return $robots;
	}
);

// Naslov detalja oglasa: Yoast i WP.
add_filter(
	'wpseo_title',
	function ( $title ) {
		$current = fc_current_viewed_listing();
		return $current ? fc_listing_title( $current[0], $current[1] ) . ' | ' . get_bloginfo( 'name' ) : $title;
	}
);
add_filter(
	'document_title_parts',
	function ( $parts ) {
		$current = fc_current_viewed_listing();
		if ( $current ) {
			$parts['title'] = fc_listing_title( $current[0], $current[1] );
		}
		return $parts;
	}
);

/**
 * Yoast sitemap: sistemske privatne stranice se izbacuju.
 */
add_filter(
	'wpseo_exclude_from_sitemap_by_post_ids',
	function ( $ids ) {
		return array_merge( (array) $ids, array_filter( array( fc_page_id( 'dashboard' ), fc_page_id( 'login' ), fc_page_id( 'register' ) ) ) );
	}
);

/**
 * Breadcrumbs (Yoast ako postoji, inače jednostavna verzija).
 */
function fc_breadcrumbs() {
	if ( function_exists( 'yoast_breadcrumb' ) ) {
		yoast_breadcrumb( '<nav class="fc-breadcrumbs text-sm text-white/70 mb-2" aria-label="breadcrumbs">', '</nav>' );
		return;
	}
	if ( is_front_page() ) {
		return;
	}
	printf(
		'<nav class="fc-breadcrumbs text-sm text-white/70 mb-2"><a href="%s" class="hover:text-white">%s</a> <span class="mx-1">/</span> <span>%s</span></nav>',
		esc_url( home_url( '/' ) ),
		esc_html__( 'Početna', 'fluxiocargo' ),
		esc_html( is_singular() ? get_the_title() : wp_strip_all_tags( get_the_archive_title() ) )
	);
}
