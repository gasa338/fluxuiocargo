<?php
/**
 * SEO – Yoast SEO je glavni alat, tema dodaje samo ono što je specifično za berzu:
 *
 *  - noindex: privatni ekrani (Moj nalog i tabovi, Prijava, Registracija)
 *  - oglasi su CPT-ovi sa svojim URL-om (/utovar/beograd-rs-munchen-de-kx7qa2/) – Yoast ih vidi kao
 *    obične tipove sadržaja; stari linkovi ?view=ID se 301 preusmeravaju (berza/inc/skladistenje.php)
 *  - te stranice su izbačene i iz Yoast sitemap-a i iz WordPress sitemap-a (wp-sitemap.xml)
 *  - oglas dobija smislen <title> i meta opis ("Utovar Beograd (RS) → München (DE)")
 *  - fc_breadcrumbs() koristi Yoast breadcrumbs ako su uključeni
 *  - BEZ SEO plugina tema sama ispisuje meta opis, Open Graph i JSON-LD (Organization + WebSite
 *    na naslovnoj, FAQPage na stranicama sa blokom "Detalji" – npr. Česta pitanja)
 *
 * Dokumentacija: docs/STRANICE-I-SEO.md
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Da li je aktivan SEO plugin (tada tema ne ispisuje meta oznake ni JSON-LD).
 *
 * @return bool
 */
function fc_seo_plugin_aktivan() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

/**
 * Ključevi stranica aplikacije koje se ne indeksiraju (moduli dodaju svoje: filter fc_seo_noindex_stranice).
 *
 * @return array
 */
function fc_seo_noindex_stranice() {
	return (array) apply_filters( 'fc_seo_noindex_stranice', array( 'login', 'register' ) );
}

/**
 * Da li je trenutna stranica privatna (ne indeksira se).
 *
 * @return bool
 */
function fc_is_private_page() {
	$private = in_array( fc_current_page_key(), fc_seo_noindex_stranice(), true );
	return (bool) apply_filters( 'fc_is_private_page', $private );
}

/**
 * ID-evi stranica koje ne idu u sitemap.
 *
 * @return int[]
 */
function fc_seo_noindex_ids() {
	return array_values( array_filter( array_map( 'fc_page_id', fc_seo_noindex_stranice() ) ) );
}

/**
 * Trenutno otvoren oglas (stranica oglasa - CPT single).
 *
 * @return array|null [kind, row]
 */
function fc_current_viewed_listing() {
	static $result = false;
	if ( false !== $result ) {
		return $result;
	}
	$result = null;
	if ( is_singular( fc_listing_post_types() ) ) {
		$post   = get_queried_object();
		$kind   = fc_listing_kind_by_post_type( $post->post_type );
		$row    = fc_get_listing( $kind, $post->ID );
		$result = $row ? array( $kind, $row ) : null;
	}
	return $result;
}

/**
 * Naslov oglasa za SEO/prikaz (koristi se i kao post_title pri čuvanju).
 *
 * @param string $kind Vrsta.
 * @param object $row  Oglas (ili očišćena polja kao objekat).
 * @return string
 */
function fc_listing_title( $kind, $row ) {
	$k = fc_listing_kind( $kind );
	switch ( $kind ) {
		case 'warehouse':
			$title = $k['label'] . ' ' . $row->city . ' (' . $row->country . ')' . ( ! empty( $row->size_m2 ) ? ', ' . $row->size_m2 . ' m²' : '' );
			break;
		case 'service':
			$title = $row->headline . ' - ' . $row->city . ' (' . $row->country . ')';
			break;
		default:
			$title = $k['label'] . ' ' . fc_route_label( $row->from_city, $row->from_country, $row->to_city ?? '', $row->to_country ?? '' );
	}
	return apply_filters( 'fc_listing_title', $title, $kind, $row );
}

/**
 * Meta opis oglasa.
 */
add_filter(
	'wpseo_metadesc',
	function ( $desc ) {
		$current = fc_current_viewed_listing();
		if ( ! $current || $desc ) {
			return $desc;
		}
		$row = $current[1];
		return wp_trim_words( fc_listing_title( $current[0], $row ) . '. ' . $row->description, 30 );
	}
);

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
		return array_merge( (array) $ids, fc_seo_noindex_ids() );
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

/**
 * WordPress sitemap (wp-sitemap.xml): bez privatnih stranica; bez korisnika (autora).
 */
add_filter(
	'wp_sitemaps_posts_query_args',
	function ( $args, $post_type ) {
		if ( 'page' === $post_type ) {
			$args['post__not_in'] = array_merge( (array) ( $args['post__not_in'] ?? array() ), fc_seo_noindex_ids() );
		}
		return $args;
	},
	10,
	2
);
add_filter(
	'wp_sitemaps_add_provider',
	function ( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	},
	10,
	2
);

/*
 * ------------------------------------------------------------------
 * Meta oznake i JSON-LD – samo kada NEMA SEO plugina
 * ------------------------------------------------------------------
 */

/**
 * Opis trenutne stranice (sažetak, opis oglasa ili opšti opis sajta).
 *
 * @return string
 */
function fc_seo_opis() {
	$current = fc_current_viewed_listing();
	if ( $current ) {
		return fc_listing_title( $current[0], $current[1] );
	}
	if ( is_singular() && has_excerpt() ) {
		return wp_strip_all_tags( get_the_excerpt() );
	}
	if ( is_singular() ) {
		$text = wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content', get_queried_object_id() ) ) );
		if ( mb_strlen( trim( $text ) ) > 40 ) {
			return wp_trim_words( $text, 28, '…' );
		}
	}
	return (string) apply_filters( 'fc_seo_opis_sajta', fc_option( 'hero_text' ) );
}

add_action(
	'wp_head',
	function () {
		if ( fc_seo_plugin_aktivan() ) {
			return;
		}
		$opis  = fc_seo_opis();
		$naziv = wp_get_document_title();
		$url   = is_singular() ? get_permalink() : home_url( add_query_arg( array() ) );
		$slika = has_custom_logo() ? wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'full' ) : FC_URI . '/assets/images/banner_slider.jpg';

		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $opis ) );
		printf( '<meta property="og:type" content="website">' . "\n" );
		printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $naziv ) );
		printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $opis ) );
		printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $url ) );
		printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $slika ) );
		printf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( get_bloginfo( 'name' ) ) );
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";

		foreach ( fc_seo_json_ld() as $schema ) {
			echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
		}
	},
	5
);

/**
 * Strukturirani podaci za trenutnu stranicu.
 *
 * @return array
 */
function fc_seo_json_ld() {
	$out = array();

	if ( is_front_page() ) {
		$out[] = array(
			'@context' => 'https://schema.org',
			'@type'    => 'Organization',
			'name'     => get_bloginfo( 'name' ),
			'url'      => home_url( '/' ),
			'email'    => fc_option( 'company_email' ),
			'telephone' => fc_option( 'company_phone' ),
			'logo'     => has_custom_logo() ? wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'full' ) : FC_URI . '/assets/images/logotb8.png',
		);
		$out[] = array(
			'@context' => 'https://schema.org',
			'@type'    => 'WebSite',
			'name'     => get_bloginfo( 'name' ),
			'url'      => home_url( '/' ),
		);
	}

	// FAQPage iz blokova "Detalji" (patterns/fc-cesta-pitanja.php).
	if ( is_page() && ! fc_is_private_page() ) {
		$content = get_post_field( 'post_content', get_queried_object_id() );
		if ( preg_match_all( '#<summary>(.*?)</summary>(.*?)</details>#s', $content, $m, PREG_SET_ORDER ) ) {
			$items = array();
			foreach ( $m as $par ) {
				$items[] = array(
					'@type'          => 'Question',
					'name'           => wp_strip_all_tags( $par[1] ),
					'acceptedAnswer' => array(
						'@type' => 'Answer',
						'text'  => trim( wp_strip_all_tags( $par[2] ) ),
					),
				);
			}
			$out[] = array(
				'@context'   => 'https://schema.org',
				'@type'      => 'FAQPage',
				'mainEntity' => $items,
			);
		}
	}

	return apply_filters( 'fc_seo_json_ld', $out );
}
