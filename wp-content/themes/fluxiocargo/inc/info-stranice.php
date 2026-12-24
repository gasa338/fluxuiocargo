<?php
/**
 * Informativne (marketinške / SEO) stranice i obični WordPress meniji.
 *
 *  - Dve lokacije menija: "fc_glavni" (zaglavlje) i "fc_futer" (podnožje). Uređuju se u Izgled → Meniji.
 *    Pri aktivaciji teme meniji se prave automatski (ako ne postoje).
 *  - Stranice: Kako funkcioniše, Za prevoznike, Za nalogodavce, O nama, Česta pitanja.
 *    Sadržaj dolazi iz šablona u patterns/ (fc-*.php) – obični blokovi, menjaju se u editoru,
 *    a stranica koristi šablon "Informativna stranica (SEO)" (templates/page-info.html).
 *  - "Česta pitanja" koristi blok Detalji (details) → inc/seo.php pravi FAQPage JSON-LD.
 *
 * Dokumentacija: docs/STRANICE-I-SEO.md
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Informativne stranice: slug => [ naslov, šablon (patterns/{fajl}.php) ].
 *
 * @return array
 */
function fc_info_stranice() {
	return apply_filters(
		'fc_info_stranice',
		array(
			'kako-funkcionise' => array( __( 'Kako funkcioniše', 'fluxiocargo' ), 'fc-kako-funkcionise' ),
			'za-prevoznike'    => array( __( 'Za prevoznike i vozače', 'fluxiocargo' ), 'fc-za-prevoznike' ),
			'za-nalogodavce'   => array( __( 'Za nalogodavce i špeditere', 'fluxiocargo' ), 'fc-za-nalogodavce' ),
			'o-nama'           => array( __( 'O nama', 'fluxiocargo' ), 'stranica-o-nama', 'page-sekcije' ),
			'servisi'          => array( __( 'Naše usluge', 'fluxiocargo' ), 'stranica-usluge', 'page-sekcije' ),
			'cesta-pitanja'    => array( __( 'Česta pitanja', 'fluxiocargo' ), 'fc-cesta-pitanja' ),
		)
	);
}

/**
 * Sadržaj šablona (blok markup) iz patterns/{fajl}.php.
 *
 * @param string $fajl Ime fajla bez .php.
 * @return string
 */
function fc_pattern_sadrzaj( $fajl ) {
	$path = FC_DIR . '/patterns/' . sanitize_file_name( $fajl ) . '.php';
	if ( ! file_exists( $path ) ) {
		return '';
	}
	ob_start();
	include $path;
	return trim( ob_get_clean() );
}

/**
 * Pravi informativne stranice i menije (ako ne postoje). Poziva se pri aktivaciji teme.
 */
function fc_napravi_info_stranice() {
	foreach ( fc_info_stranice() as $slug => $stranica ) {
		if ( get_page_by_path( $slug ) ) {
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => $slug,
				'post_title'   => $stranica[0],
				'post_content' => fc_pattern_sadrzaj( $stranica[1] ),
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			update_post_meta( $id, '_wp_page_template', $stranica[2] ?? 'page-info' );
		}
	}

	fc_napravi_meni( 'fc_glavni', __( 'Glavni meni', 'fluxiocargo' ), array( 'loads', 'trucks', 'warehouses', 'pricing', 'kako-funkcionise', 'contact' ) );
	fc_napravi_meni( 'fc_futer', __( 'Podnožje', 'fluxiocargo' ), array( 'loads', 'trucks', 'warehouses', 'pricing', 'za-prevoznike', 'za-nalogodavce', 'cesta-pitanja', 'o-nama' ) );
}

/**
 * Pravi meni sa stranicama i dodeljuje ga lokaciji (ako lokacija već ima meni – ne dira ga).
 *
 * @param string $lokacija Lokacija.
 * @param string $naziv    Naziv menija.
 * @param array  $stavke   Ključevi stranica aplikacije ili slugovi info stranica.
 */
function fc_napravi_meni( $lokacija, $naziv, $stavke ) {
	$lokacije = get_nav_menu_locations();
	if ( ! empty( $lokacije[ $lokacija ] ) && wp_get_nav_menu_object( $lokacije[ $lokacija ] ) ) {
		return;
	}
	$menu = wp_get_nav_menu_object( $naziv );
	$id   = $menu ? $menu->term_id : wp_create_nav_menu( $naziv );
	if ( is_wp_error( $id ) ) {
		return;
	}
	if ( ! $menu ) {
		foreach ( $stavke as $stavka ) {
			$page_id = fc_page_id( $stavka );
			if ( ! $page_id ) {
				$page    = get_page_by_path( $stavka );
				$page_id = $page ? $page->ID : 0;
			}
			if ( $page_id ) {
				wp_update_nav_menu_item(
					$id,
					0,
					array(
						'menu-item-object-id' => $page_id,
						'menu-item-object'    => 'page',
						'menu-item-type'      => 'post_type',
						'menu-item-status'    => 'publish',
					)
				);
			}
		}
	}
	$lokacije[ $lokacija ] = $id;
	set_theme_mod( 'nav_menu_locations', $lokacije );
}

/**
 * Stavke menija za lokaciju kao jednostavan niz: [ [ naslov, url, aktivna ], … ].
 * Samo prvi nivo (mobilni prikaz ostaje jednostavan). Bez menija: stranice berze.
 *
 * @param string $lokacija fc_glavni|fc_futer.
 * @return array
 */
function fc_meni_stavke( $lokacija ) {
	$stavke   = array();
	$trenutni = untrailingslashit( home_url( add_query_arg( array() ) ) );
	$lokacije = get_nav_menu_locations();

	if ( ! empty( $lokacije[ $lokacija ] ) ) {
		foreach ( (array) wp_get_nav_menu_items( $lokacije[ $lokacija ] ) as $item ) {
			if ( empty( $item->menu_item_parent ) ) {
				$stavke[] = array( $item->title, $item->url, untrailingslashit( $item->url ) === strtok( $trenutni, '?' ) );
			}
		}
		return $stavke;
	}

	foreach ( array( 'loads', 'trucks', 'warehouses', 'pricing', 'contact' ) as $key ) {
		$id = fc_page_id( $key );
		if ( $id ) {
			$stavke[] = array( get_the_title( $id ), get_permalink( $id ), is_page( $id ) );
		}
	}
	return $stavke;
}

/*
 * ------------------------------------------------------------------
 * Pomoćne funkcije za šablone stranica (patterns/fc-*.php) – vraćaju ispravan blok markup,
 * da bi šabloni bili kratki i čitljivi, a sadržaj posle ostao izmenljiv u editoru.
 * ------------------------------------------------------------------
 */

/**
 * Sekcija (core/group) sa unutrašnjim blokovima.
 *
 * @param string $unutra Blokovi.
 * @param string $klasa  CSS klasa (fc-hero, fc-sekcija-siva…).
 * @return string
 */
function fc_b_sekcija( $unutra, $klasa = 'fc-sekcija' ) {
	return '<!-- wp:group {"className":"' . esc_attr( $klasa ) . '","layout":{"type":"constrained"}} -->' . "\n"
		. '<div class="wp-block-group ' . esc_attr( $klasa ) . '">' . $unutra . '</div>' . "\n"
		. '<!-- /wp:group -->' . "\n\n";
}

/**
 * Naslov (core/heading).
 *
 * @param string $tekst Tekst.
 * @param int    $nivo  1–4.
 * @param string $klasa CSS klasa.
 * @return string
 */
function fc_b_naslov( $tekst, $nivo = 2, $klasa = '' ) {
	$attrs = 2 === $nivo ? array() : array( 'level' => $nivo );
	if ( $klasa ) {
		$attrs['className'] = $klasa;
	}
	$json = $attrs ? ' ' . wp_json_encode( $attrs ) : '';
	return '<!-- wp:heading' . $json . ' -->' . "\n"
		. '<h' . $nivo . ' class="wp-block-heading' . ( $klasa ? ' ' . esc_attr( $klasa ) : '' ) . '">' . esc_html( $tekst ) . '</h' . $nivo . '>' . "\n"
		. '<!-- /wp:heading -->' . "\n";
}

/**
 * Pasus (core/paragraph). Tekst može da sadrži linkove (<a>, <strong>).
 *
 * @param string $html  Tekst.
 * @param string $klasa CSS klasa.
 * @return string
 */
function fc_b_p( $html, $klasa = '' ) {
	$json = $klasa ? ' {"className":"' . esc_attr( $klasa ) . '"}' : '';
	return '<!-- wp:paragraph' . $json . ' -->' . "\n"
		. '<p' . ( $klasa ? ' class="' . esc_attr( $klasa ) . '"' : '' ) . '>' . wp_kses( $html, array( 'a' => array( 'href' => array() ), 'strong' => array(), 'em' => array() ) ) . '</p>' . "\n"
		. '<!-- /wp:paragraph -->' . "\n";
}

/**
 * Lista (core/list).
 *
 * @param array $stavke Tekstovi.
 * @return string
 */
function fc_b_lista( $stavke ) {
	$out = '<!-- wp:list -->' . "\n" . '<ul class="wp-block-list">';
	foreach ( $stavke as $stavka ) {
		$out .= '<!-- wp:list-item --><li>' . wp_kses( $stavka, array( 'strong' => array(), 'a' => array( 'href' => array() ) ) ) . '</li><!-- /wp:list-item -->';
	}
	return $out . '</ul>' . "\n" . '<!-- /wp:list -->' . "\n";
}

/**
 * Pitanje i odgovor (core/details) – ide u FAQPage JSON-LD (inc/seo.php).
 *
 * @param string $pitanje Pitanje.
 * @param string $odgovor Odgovor.
 * @return string
 */
function fc_b_faq( $pitanje, $odgovor ) {
	return '<!-- wp:details {"className":"fc-faq"} -->' . "\n"
		. '<details class="wp-block-details fc-faq"><summary>' . esc_html( $pitanje ) . '</summary>'
		. fc_b_p( $odgovor )
		. '</details>' . "\n" . '<!-- /wp:details -->' . "\n";
}

/**
 * Dugmad (core/buttons).
 *
 * @param array $dugmad [ [ tekst, url, 'outline' (opciono) ], … ].
 * @return string
 */
function fc_b_dugmad( $dugmad ) {
	$out = '<!-- wp:buttons -->' . "\n" . '<div class="wp-block-buttons">';
	foreach ( $dugmad as $d ) {
		$outline = ! empty( $d[2] );
		$out    .= '<!-- wp:button' . ( $outline ? ' {"className":"is-style-outline"}' : '' ) . ' -->'
			. '<div class="wp-block-button' . ( $outline ? ' is-style-outline' : '' ) . '"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $d[1] ) . '">' . esc_html( $d[0] ) . '</a></div>'
			. '<!-- /wp:button -->';
	}
	return $out . '</div>' . "\n" . '<!-- /wp:buttons -->' . "\n";
}

/**
 * Kolone sa naslovom i tekstom (core/columns).
 *
 * @param array $kolone [ [ naslov, tekst ], … ].
 * @return string
 */
function fc_b_kolone( $kolone ) {
	$out = '<!-- wp:columns {"className":"fc-kolone"} -->' . "\n" . '<div class="wp-block-columns fc-kolone">';
	foreach ( $kolone as $k ) {
		$out .= '<!-- wp:column --><div class="wp-block-column">' . fc_b_naslov( $k[0], 3 ) . fc_b_p( $k[1] ) . '</div><!-- /wp:column -->';
	}
	return $out . '</div>' . "\n" . '<!-- /wp:columns -->' . "\n";
}

/**
 * URL stranice aplikacije (ključ iz fc_system_pages) ili info stranice (slug).
 *
 * @param string $kljuc Ključ ili slug.
 * @return string
 */
function fc_b_url( $kljuc ) {
	if ( fc_page_id( $kljuc ) ) {
		return fc_page_url( $kljuc );
	}
	$page = get_page_by_path( $kljuc );
	return $page ? get_permalink( $page ) : home_url( '/' . $kljuc . '/' );
}


/**
 * Stranice aplikacije čiji sadržaj NIJE [shortcode] nego sekcije od blokova (ne dodaje im se shortcode).
 *
 * @return string[] Ključevi iz fc_system_pages().
 */
function fc_stranice_od_sekcija() {
	return (array) apply_filters( 'fc_stranice_od_sekcija', array( 'pricing' ) );
}

/**
 * Nadogradnja 1.3.1: Cenovnik, O nama i Naše usluge postaju stranice od sekcija.
 * Stari sadržaj se čuva u meta polju _fc_stari_sadrzaj (vraća se iz istorije revizija ili odatle).
 * Stranica se prepisuje samo ako je sadržaj i dalje onaj koji je napravila tema (shortcode ili stari šablon).
 */
function fc_stranice_od_sekcija_nadogradnja() {
	$cilj = array(
		fc_page_id( 'pricing' )                       => 'stranica-cenovnik',
		(int) ( get_page_by_path( 'o-nama' )->ID ?? 0 ) => 'stranica-o-nama',
	);
	foreach ( $cilj as $id => $pattern ) {
		$post = $id ? get_post( $id ) : null;
		if ( ! $post || get_post_meta( $id, '_fc_sekcije_v131', true ) ) {
			continue;
		}
		$staro      = (string) $post->post_content;
		$od_teme    = false !== strpos( $staro, '[fc_pretplata]' ) || false !== strpos( $staro, 'fc-hero' ) || '' === trim( $staro );
		if ( ! $od_teme ) {
			continue; // Ručno menjana stranica – ne diramo je.
		}
		update_post_meta( $id, '_fc_stari_sadrzaj', $staro );
		wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => fc_pattern_sadrzaj( $pattern ),
			)
		);
		update_post_meta( $id, '_wp_page_template', 'page-sekcije' );
		update_post_meta( $id, '_fc_sekcije_v131', 1 );
	}
	fc_napravi_info_stranice(); // Pravi "Naše usluge" (servisi) ako ne postoji.
}
add_action( 'fc_db_installed', 'fc_stranice_od_sekcija_nadogradnja', 20 );
