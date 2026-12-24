<?php
/**
 * Gutenberg: stilovi blokova (block style variations) i kategorije sekcija (patterns).
 *
 * IZGLED SE PODEŠAVA SAMO U theme.json:
 *   - boje, fontovi, veličine, razmaci, senke             settings.*
 *   - dugmad, naslovi, linkovi                            styles.elements.*
 *   - stilovi blokova ispod ("Kartica", "Nadnaslov"…)    styles.blocks.{blok}.variations.{ime}
 * Ovde se stilovi samo REGISTRUJU (naziv u editoru) – bez CSS-a, sav CSS je u theme.json.
 * Isto važi i za ekrane aplikacije: Tailwind tokeni (src/tokeni.css) čitaju boje iz theme.json
 * (var(--wp--preset--color--primary) …), pa izmena palete u theme.json ili u Izgled → Editor → Stilovi
 * menja ceo sajt – i sekcije i aplikaciju.
 *
 * Sekcije (patterns/*.php) se registruju automatski iz foldera patterns/ (zaglavlje fajla).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stilovi blokova: blok => [ ime => naziv u editoru ].
 *
 * @return array
 */
function fc_block_styles() {
	return apply_filters(
		'fc_block_styles',
		array(
			'core/paragraph' => array(
				'fc-nadnaslov' => __( 'Nadnaslov (oznaka)', 'fluxiocargo' ),
				'fc-uvod'      => __( 'Uvodni tekst', 'fluxiocargo' ),
				'fc-broj'      => __( 'Veliki broj (statistika)', 'fluxiocargo' ),
			),
			'core/heading'   => array(
				'fc-istaknuto' => __( 'Istaknuta reč (plava)', 'fluxiocargo' ),
			),
			'core/button'    => array(
				'fc-strelica' => __( 'Sa strelicom', 'fluxiocargo' ),
				'fc-zuto'     => __( 'Žuto', 'fluxiocargo' ),
			),
			'core/group'     => array(
				'fc-kartica'       => __( 'Kartica', 'fluxiocargo' ),
				'fc-kartica-siva'  => __( 'Siva kartica', 'fluxiocargo' ),
				'fc-istaknuto'     => __( 'Istaknut citat (plava ivica)', 'fluxiocargo' ),
				'fc-stat'          => __( 'Plava statistika', 'fluxiocargo' ),
				'fc-sekcija-tamna' => __( 'Tamna sekcija', 'fluxiocargo' ),
				'fc-gornja-traka'  => __( 'Gornja traka (kontakt)', 'fluxiocargo' ),
				'fc-zaglavlje'     => __( 'Zaglavlje – zaobljena traka', 'fluxiocargo' ),
			),
			'core/image'     => array(
				'fc-ikonica' => __( 'Ikonica u krugu', 'fluxiocargo' ),
				'fc-okvir'   => __( 'Bela ivica i senka', 'fluxiocargo' ),
			),
			'core/list'      => array(
				'fc-cekirano' => __( 'Čekirana lista', 'fluxiocargo' ),
			),
		)
	);
}

add_action(
	'init',
	function () {
		foreach ( fc_block_styles() as $block => $styles ) {
			foreach ( $styles as $name => $label ) {
				register_block_style(
					$block,
					array(
						'name'  => $name,
						'label' => $label,
					)
				);
			}
		}

		register_block_pattern_category( 'fc-sekcije', array( 'label' => __( 'Transportna berza – sekcije', 'fluxiocargo' ) ) );
		register_block_pattern_category( 'fc-zaglavlje', array( 'label' => __( 'Transportna berza – zaglavlje i podnožje', 'fluxiocargo' ) ) );
	}
);

/**
 * URL slike iz teme (za sekcije).
 *
 * @param string $file Fajl u assets/images/.
 * @return string
 */
function fc_img( $file ) {
	return esc_url( FC_URI . '/assets/images/' . $file );
}

/**
 * Ikonice za sekcije – SVG fajlovi u assets/images/ikonice/ (pravi fajlovi, ne data: URI,
 * jer WordPress pri čuvanju stranice uklanja data: slike). Fajl se pravi automatski ako ne postoji.
 *
 * @param string $name truck|box|warehouse|route|shield|globe|clock|chart|users|cash|map|bell.
 * @return string URL.
 */
function fc_ikonica_uri( $name ) {
	$paths = fc_ikonice_putanje();
	$name  = isset( $paths[ $name ] ) ? $name : 'box';
	$file  = FC_DIR . '/assets/images/ikonice/' . $name . '.svg';
	if ( ! file_exists( $file ) ) {
		wp_mkdir_p( dirname( $file ) );
		file_put_contents( $file, '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#4262FF" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $paths[ $name ] . '</svg>' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	return esc_url( FC_URI . '/assets/images/ikonice/' . $name . '.svg' );
}

/**
 * SVG putanje ikonica.
 *
 * @return array
 */
function fc_ikonice_putanje() {
	return array(
		'truck'     => '<path d="M3 6h11v9H3z"/><path d="M14 9h4l3 3v3h-7z"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/>',
		'box'       => '<path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="m3 8 9 5 9-5M12 13v8"/>',
		'warehouse' => '<path d="M3 21V8l9-5 9 5v13"/><path d="M7 21v-8h10v8M7 17h10"/>',
		'route'     => '<circle cx="6" cy="19" r="2"/><circle cx="18" cy="5" r="2"/><path d="M8 19h8a3 3 0 0 0 0-6H8a3 3 0 0 1 0-6h8"/>',
		'shield'    => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
		'globe'     => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
		'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'chart'     => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
		'users'     => '<circle cx="9" cy="8" r="3"/><path d="M3 20a6 6 0 0 1 12 0"/><circle cx="17" cy="9" r="2.5"/><path d="M15.5 14.2A5 5 0 0 1 21 19"/>',
		'cash'      => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 10v4M18 10v4"/>',
		'map'       => '<path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2z"/><path d="M9 4v14M15 6v14"/>',
		'bell'      => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/>',
	);
}

/* -------------------------------------------------------------------------
 * Gradivni delovi za sekcije stranica (vraćaju čist blok markup – core blokovi)
 * ---------------------------------------------------------------------- */

/**
 * Zaglavlje stranice: tamna traka sa nadnaslovom, naslovom (H1) i uvodom.
 *
 * @param string $nadnaslov Nadnaslov.
 * @param string $naslov    Naslov (H1).
 * @param string $uvod      Uvodni tekst.
 * @return string
 */
function fc_b_zaglavlje_stranice( $nadnaslov, $naslov, $uvod ) {
	return '<!-- wp:group {"align":"full","className":"is-style-fc-sekcija-tamna","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained","contentSize":"820px"}} -->'
		. '<div class="wp-block-group alignfull is-style-fc-sekcija-tamna" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">'
		. '<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|30"}},"layout":{"type":"flex","orientation":"vertical"}} --><div class="wp-block-group">'
		. '<!-- wp:paragraph {"className":"is-style-fc-nadnaslov"} --><p class="is-style-fc-nadnaslov">' . esc_html( $nadnaslov ) . '</p><!-- /wp:paragraph -->'
		. '<!-- wp:heading {"level":1,"className":"is-style-fc-istaknuto","fontSize":"xx-large"} --><h1 class="wp-block-heading is-style-fc-istaknuto has-xx-large-font-size">' . wp_kses( $naslov, array( 'strong' => array() ) ) . '</h1><!-- /wp:heading -->'
		. '<!-- wp:paragraph {"style":{"color":{"text":"#ffffffcc"}},"fontSize":"large"} --><p class="has-text-color has-large-font-size" style="color:#ffffffcc">' . esc_html( $uvod ) . '</p><!-- /wp:paragraph -->'
		. '</div><!-- /wp:group --></div><!-- /wp:group -->';
}

/**
 * Sekcija sa centriranim nadnaslovom, naslovom i uvodom + proizvoljan sadržaj ispod.
 *
 * @param string $nadnaslov Nadnaslov.
 * @param string $naslov    Naslov (H2).
 * @param string $uvod      Uvod ('' = bez).
 * @param string $sadrzaj   Blok markup ispod naslova.
 * @param string $pozadina  base|white.
 * @return string
 */
function fc_b_sekcija_centar( $nadnaslov, $naslov, $uvod, $sadrzaj, $pozadina = 'white' ) {
	return '<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"backgroundColor":"' . $pozadina . '","layout":{"type":"constrained"}} -->'
		. '<div class="wp-block-group alignfull has-' . $pozadina . '-background-color has-background" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">'
		. '<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"flex","orientation":"vertical","justifyContent":"center"}} --><div class="wp-block-group">'
		. '<!-- wp:paragraph {"className":"is-style-fc-nadnaslov"} --><p class="is-style-fc-nadnaslov">' . esc_html( $nadnaslov ) . '</p><!-- /wp:paragraph -->'
		. '<!-- wp:heading {"textAlign":"center"} --><h2 class="wp-block-heading has-text-align-center">' . esc_html( $naslov ) . '</h2><!-- /wp:heading -->'
		. ( $uvod ? '<!-- wp:paragraph {"align":"center","className":"is-style-fc-uvod"} --><p class="has-text-align-center is-style-fc-uvod">' . esc_html( $uvod ) . '</p><!-- /wp:paragraph -->' : '' )
		. '</div><!-- /wp:group -->'
		. '<!-- wp:spacer {"height":"var:preset|spacing|50"} --><div style="height:var(--wp--preset--spacing--50)" aria-hidden="true" class="wp-block-spacer"></div><!-- /wp:spacer -->'
		. $sadrzaj
		. '</div><!-- /wp:group -->';
}

/**
 * Mreža kartica sa ikonicom, naslovom i tekstom (po 3 u redu).
 *
 * @param array $kartice [ [ikonica, naslov, tekst, (url), (link tekst)], … ].
 * @return string
 */
function fc_b_kartice( $kartice ) {
	$out = '';
	foreach ( array_chunk( $kartice, 3 ) as $red ) {
		$out .= '<!-- wp:columns {"align":"wide"} --><div class="wp-block-columns alignwide">';
		foreach ( $red as $k ) {
			$out .= '<!-- wp:column --><div class="wp-block-column"><!-- wp:group {"className":"is-style-fc-kartica","style":{"dimensions":{"minHeight":"100%"}},"layout":{"type":"flex","orientation":"vertical"}} --><div class="wp-block-group is-style-fc-kartica" style="min-height:100%">'
				. '<!-- wp:image {"className":"is-style-fc-ikonica"} --><figure class="wp-block-image is-style-fc-ikonica"><img src="' . fc_ikonica_uri( $k[0] ) . '" alt=""/></figure><!-- /wp:image -->'
				. '<!-- wp:heading {"level":3,"fontSize":"large"} --><h3 class="wp-block-heading has-large-font-size">' . esc_html( $k[1] ) . '</h3><!-- /wp:heading -->'
				. '<!-- wp:paragraph {"textColor":"muted","fontSize":"small"} --><p class="has-muted-color has-text-color has-small-font-size">' . esc_html( $k[2] ) . '</p><!-- /wp:paragraph -->'
				. ( ! empty( $k[3] ) ? '<!-- wp:paragraph {"style":{"typography":{"fontWeight":"600"}},"fontSize":"small"} --><p class="has-small-font-size" style="font-weight:600"><a href="' . esc_url( $k[3] ) . '">' . esc_html( $k[4] ?? __( 'Saznaj više', 'fluxiocargo' ) ) . ' →</a></p><!-- /wp:paragraph -->' : '' )
				. '</div><!-- /wp:group --></div><!-- /wp:column -->';
		}
		$out .= '</div><!-- /wp:columns -->';
	}
	return $out;
}

/**
 * Koraci (numerisane kartice u jednom redu).
 *
 * @param array $koraci [ [naslov, tekst], … ].
 * @return string
 */
function fc_b_koraci( $koraci ) {
	$out = '<!-- wp:columns {"align":"wide"} --><div class="wp-block-columns alignwide">';
	foreach ( array_values( $koraci ) as $i => $k ) {
		$out .= '<!-- wp:column --><div class="wp-block-column"><!-- wp:group {"className":"is-style-fc-kartica-siva","style":{"dimensions":{"minHeight":"100%"},"spacing":{"blockGap":"0.5rem"}},"layout":{"type":"flex","orientation":"vertical"}} --><div class="wp-block-group is-style-fc-kartica-siva" style="min-height:100%">'
			. '<!-- wp:paragraph {"className":"is-style-fc-broj","textColor":"primary"} --><p class="is-style-fc-broj has-primary-color has-text-color">' . sprintf( '%02d', $i + 1 ) . '</p><!-- /wp:paragraph -->'
			. '<!-- wp:heading {"level":3,"fontSize":"large"} --><h3 class="wp-block-heading has-large-font-size">' . esc_html( $k[0] ) . '</h3><!-- /wp:heading -->'
			. '<!-- wp:paragraph {"textColor":"muted","fontSize":"small"} --><p class="has-muted-color has-text-color has-small-font-size">' . esc_html( $k[1] ) . '</p><!-- /wp:paragraph -->'
			. '</div><!-- /wp:group --></div><!-- /wp:column -->';
	}
	return $out . '</div><!-- /wp:columns -->';
}

/**
 * Česta pitanja (blok Details) u užoj koloni.
 *
 * @param array $pitanja [ pitanje => odgovor ].
 * @return string
 */
function fc_b_pitanja( $pitanja ) {
	$out = '<!-- wp:group {"layout":{"type":"constrained","contentSize":"820px"}} --><div class="wp-block-group">';
	foreach ( $pitanja as $p => $o ) {
		$out .= '<!-- wp:details --><details class="wp-block-details"><summary>' . esc_html( $p ) . '</summary><!-- wp:paragraph {"textColor":"muted"} --><p class="has-muted-color has-text-color">' . esc_html( $o ) . '</p><!-- /wp:paragraph --></details><!-- /wp:details -->';
	}
	return $out . '</div><!-- /wp:group -->';
}

/**
 * Navigacija: link ka trenutnoj stranici (ili njenoj nadstranici, npr. /utovari/ za oglas utovara)
 * dobija aria-current="page" → podvučen plavo (stil u theme.json → core/navigation).
 */
add_filter(
	'render_block_core/navigation-link',
	function ( $html, $block ) {
		$url = (string) ( $block['attrs']['url'] ?? '' );
		if ( '' === $url || false !== strpos( $html, 'aria-current' ) ) {
			return $html;
		}
		$link = trailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		$sada = trailingslashit( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH ) );
		$isto = $link === $sada;
		if ( ! $isto && is_singular( function_exists( 'fc_listing_post_types' ) ? fc_listing_post_types() : array() ) ) {
			$k    = fc_listing_kind( fc_listing_kind_by_post_type( get_post_type() ) );
			$isto = $k && trailingslashit( (string) wp_parse_url( fc_page_url( $k['page'] ), PHP_URL_PATH ) ) === $link;
		}
		return $isto ? preg_replace( '/<a /', '<a aria-current="page" ', $html, 1 ) : $html;
	},
	10,
	2
);
