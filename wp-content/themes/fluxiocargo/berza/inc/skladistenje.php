<?php
/**
 * SKLADIŠTENJE OGLASA – Custom Post Type + RAVNA TABELA (hibrid).
 *
 * Svaka vrsta oglasa (fc_listing_kinds()) je nezavisan CPT i ima svoju tabelu sa kolonama:
 *
 *   wp_posts                         jedan oglas
 *     post_type                      fc_load | fc_truck | fc_warehouse | fc_service
 *     post_title / post_name         generisan naslov i URL ("Utovar Beograd (RS) → München (DE)")
 *     post_content                   opis
 *     post_author                    korisnik koji je objavio
 *     post_status                    publish = aktivan, trash = obrisan (meko brisanje, može da se vrati)
 *     post_date                      vreme objave
 *   wp_fc_listing_{loads|trucks|warehouses|services}   (ključ post_id) – SVA polja kao kolone:
 *     code, company_id, contact_pref, views, promo_until, allow_claim, claim_*, legacy_id, import_tag
 *     + polja vrste (from_country, from_city, from_date, weight_t ... – vidi inc/baza.php)
 *   wp_fc_listing_requirements       više vrednosti: traženi tipovi vozila / nadgradnje (utovar)
 *   wp_fc_listing_stops              dodatna mesta utovara/istovara (utovar)
 *
 * Zašto hibrid: post daje URL, Yoast, sitemap i WP admin listu; tabela daje brzu pretragu
 * (jedan JOIN umesto po jednog wp_postmeta spoja za svaki filter) – važno za desetine hiljada utovara.
 *
 * Funkcije (iste kao u v1.1 – ostatak koda ne zna kako se čuva):
 *   fc_listing_row( $post )                          post -> objekat sa svim poljima ($row->from_city ...)
 *   fc_listing_rows( $post_ids )                     više oglasa odjednom (2–4 upita za celu stranu)
 *   fc_store_listing( $kind, $clean, $id, $extra )   upis posta + reda u tabeli, vraća ID ili WP_Error
 *   fc_listing_update( $id, $fields )                izmena pojedinih kolona (promo, preuzimanje, pregledi)
 *   fc_listing_field( $id, $field )                  jedna kolona
 *   fc_run_listing_query( $kind, $where, $args )     ['items' => rows, 'total' => N]
 *   fc_mq_in / fc_mq_like / fc_mq_cmp                delovi WHERE uslova za pretragu (vidi ispod)
 *   fc_count_company_listings( $kind, $company_id )
 *
 * Hookovi: fc_listing_saved( $id, $kind, $is_new, $clean ), filter fc_listing_row( $row, $post ),
 *          filter fc_listing_query_where( $where, $kind, $args )
 *
 * Dokumentacija: berza/README.md, docs/BAZA-PODATAKA.md
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ime tabele vrste oglasa (wp_fc_listing_loads ...).
 *
 * @param string $kind Vrsta.
 * @return string
 */
function fc_listing_table( $kind ) {
	$k = fc_listing_kind( $kind );
	return $k ? fc_table( 'listing_' . $k['table'] ) : '';
}

/**
 * Kolone tabele vrste (keš u toku zahteva) – upisuju se samo polja koja postoje kao kolone.
 *
 * @param string $kind Vrsta.
 * @return string[]
 */
function fc_listing_columns( $kind ) {
	global $wpdb;
	static $cache = array();
	if ( ! isset( $cache[ $kind ] ) ) {
		$cache[ $kind ] = (array) $wpdb->get_col( 'SHOW COLUMNS FROM ' . fc_listing_table( $kind ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	}
	return $cache[ $kind ];
}

/**
 * Polja sa više vrednosti (tabela fc_listing_requirements) – ključ => kind u tabeli.
 *
 * @return array
 */
function fc_listing_multi_meta() {
	return apply_filters(
		'fc_listing_multi_meta',
		array(
			'vehicle_req' => 'vehicle',
			'trailer_req' => 'trailer',
		)
	);
}

/*
 * ------------------------------------------------------------------
 * Registracija CPT-ova
 * ------------------------------------------------------------------
 */
add_action(
	'init',
	function () {
		foreach ( fc_listing_kinds() as $kind => $k ) {
			register_post_type(
				$k['post_type'],
				apply_filters(
					'fc_listing_post_type_args',
					array(
						'labels'              => array(
							'name'               => $k['plural'],
							'singular_name'      => $k['label'],
							'menu_name'          => $k['plural'],
							'all_items'          => $k['plural'],
							'add_new_item'       => $k['add'],
							'edit_item'          => $k['label'],
							'search_items'       => __( 'Pretraga', 'fluxiocargo' ),
							'not_found'          => __( 'Nema oglasa.', 'fluxiocargo' ),
							'not_found_in_trash' => __( 'Nema oglasa u otpadu.', 'fluxiocargo' ),
						),
						'public'              => true,
						'publicly_queryable'  => true,
						'exclude_from_search' => true,
						'show_ui'             => true,
						'show_in_menu'        => 'fc-companies',
						'show_in_nav_menus'   => false,
						'show_in_rest'        => false,
						'has_archive'         => false,
						'hierarchical'        => false,
						'rewrite'             => array(
							'slug'       => $k['slug'],
							'with_front' => false,
						),
						'supports'            => array( 'title', 'editor', 'author' ),
						'capability_type'     => 'post',
						'map_meta_cap'        => true,
					),
					$kind
				)
			);
		}
	}
);

/**
 * Vrsta oglasa po post type-u (fc_load -> load).
 *
 * @param string $post_type Post type.
 * @return string
 */
function fc_listing_kind_by_post_type( $post_type ) {
	foreach ( fc_listing_kinds() as $kind => $k ) {
		if ( $k['post_type'] === $post_type ) {
			return $kind;
		}
	}
	return '';
}

/**
 * Lista svih post type-ova oglasa.
 *
 * @return string[]
 */
function fc_listing_post_types() {
	return array_values( wp_list_pluck( fc_listing_kinds(), 'post_type' ) );
}

/*
 * ------------------------------------------------------------------
 * Čitanje
 * ------------------------------------------------------------------
 */

/**
 * Keš redova iz tabela (post_id => red) u toku jednog zahteva.
 *
 * @return array
 */
function &fc_listing_cache() {
	static $cache = array();
	return $cache;
}

/**
 * Učitava redove tabela (i zahteve/stanice utovara) za više postova jednim upitom po vrsti.
 *
 * @param int[] $post_ids Postovi.
 */
function fc_prime_listing_rows( $post_ids ) {
	global $wpdb;
	$cache = &fc_listing_cache();
	$ids   = array_diff( array_unique( array_map( 'intval', (array) $post_ids ) ), array_keys( $cache ) );
	if ( ! $ids ) {
		return;
	}
	_prime_post_caches( $ids, false, false );

	$po_vrsti = array();
	foreach ( $ids as $id ) {
		$kind = fc_listing_kind_by_post_type( get_post_type( $id ) );
		if ( $kind ) {
			$po_vrsti[ $kind ][] = $id;
		}
		$cache[ $id ] = null;
	}

	foreach ( $po_vrsti as $kind => $kind_ids ) {
		$in = fc_sql_in( $kind_ids, '%d' );
		foreach ( (array) $wpdb->get_results( 'SELECT * FROM ' . fc_listing_table( $kind ) . " WHERE post_id IN $in", ARRAY_A ) as $red ) { // phpcs:ignore WordPress.DB.PreparedSQL
			$cache[ (int) $red['post_id'] ] = $red;
		}
		if ( 'load' === $kind ) {
			fc_prime_load_extras( $kind_ids );
		}
	}
}

/**
 * Zahtevi (tipovi vozila/nadgradnje) i dodatna mesta za utovare – 2 upita za celu listu.
 *
 * @param int[] $ids Utovari.
 */
function fc_prime_load_extras( $ids ) {
	global $wpdb;
	$cache = &fc_listing_cache();
	$in    = fc_sql_in( $ids, '%d' );
	$multi = array_flip( fc_listing_multi_meta() ); // vehicle => vehicle_req.

	foreach ( $ids as $id ) {
		if ( is_array( $cache[ $id ] ?? null ) ) {
			foreach ( $multi as $polje ) {
				$cache[ $id ][ $polje ] = array();
			}
			$cache[ $id ]['stops'] = array();
		}
	}
	foreach ( (array) $wpdb->get_results( 'SELECT post_id, kind, lookup_id FROM ' . fc_table( 'listing_requirements' ) . " WHERE post_id IN $in" ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL
		if ( isset( $multi[ $r->kind ] ) && is_array( $cache[ (int) $r->post_id ] ?? null ) ) {
			$cache[ (int) $r->post_id ][ $multi[ $r->kind ] ][] = (int) $r->lookup_id;
		}
	}
	foreach ( (array) $wpdb->get_results( 'SELECT * FROM ' . fc_table( 'listing_stops' ) . " WHERE post_id IN $in ORDER BY stop_type DESC, sort", ARRAY_A ) as $s ) { // phpcs:ignore WordPress.DB.PreparedSQL
		if ( is_array( $cache[ (int) $s['post_id'] ] ?? null ) ) {
			$cache[ (int) $s['post_id'] ]['stops'][] = $s;
		}
	}
}

/**
 * Pretvara post u "row" objekat koji koriste šabloni.
 * Polja: id, kind, title, description, user_id, status, created_at, updated_at + sve kolone tabele
 * (code, company_id, from_city …) + company_name; utovar još vehicle_req, trailer_req, stops.
 *
 * @param WP_Post|int $post Post.
 * @return object|null
 */
function fc_listing_row( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return null;
	}
	$kind = fc_listing_kind_by_post_type( $post->post_type );
	if ( ! $kind ) {
		return null;
	}
	fc_prime_listing_rows( array( $post->ID ) );
	$cache = &fc_listing_cache();
	$red   = $cache[ $post->ID ] ?? null;

	$row = (object) array_merge(
		array(
			'code'        => '',
			'company_id'  => 0,
			'views'       => 0,
			'promo_until' => 0,
		),
		is_array( $red ) ? $red : array(),
		array(
			'id'          => (int) $post->ID,
			'kind'        => $kind,
			'user_id'     => (int) $post->post_author,
			'title'       => $post->post_title,
			// Usluga sa stranicom od blokova (berza/inc/stranice-usluga.php): kratak opis je u izvodu.
			'description' => has_blocks( $post->post_content ) ? $post->post_excerpt : $post->post_content,
			'has_page'    => has_blocks( $post->post_content ),
			'status'      => 'publish' === $post->post_status ? 'active' : $post->post_status,
			'created_at'  => $post->post_date,
			'updated_at'  => $post->post_modified,
		)
	);
	if ( 'load' === $kind ) {
		foreach ( array_keys( fc_listing_multi_meta() ) as $polje ) {
			$row->{$polje} = isset( $row->{$polje} ) ? $row->{$polje} : array();
		}
		$row->stops = isset( $row->stops ) ? $row->stops : array();
	}
	$row->company_id   = (int) $row->company_id;
	$row->views        = (int) $row->views;
	$row->company_name = fc_company_name_cached( $row->company_id );

	return apply_filters( 'fc_listing_row', $row, $post );
}

/**
 * Više redova odjednom (redosled kao u $post_ids).
 *
 * @param int[] $post_ids Postovi.
 * @return object[]
 */
function fc_listing_rows( $post_ids ) {
	fc_prime_listing_rows( $post_ids );
	fc_prime_company_names( $post_ids );
	return array_values( array_filter( array_map( 'fc_listing_row', (array) $post_ids ) ) );
}

/**
 * Jedna kolona oglasa.
 *
 * @param int    $id    Oglas.
 * @param string $field Kolona.
 * @return mixed
 */
function fc_listing_field( $id, $field ) {
	fc_prime_listing_rows( array( $id ) );
	$cache = &fc_listing_cache();
	return $cache[ (int) $id ][ $field ] ?? null;
}

/**
 * Naziv firme (keš u toku jednog zahteva; fc_prime_company_names() puni ceo spisak jednim upitom).
 *
 * @param int $company_id Firma.
 * @return string
 */
function fc_company_name_cached( $company_id ) {
	global $fc_company_names;
	$company_id = (int) $company_id;
	if ( ! $company_id ) {
		return '';
	}
	if ( ! isset( $fc_company_names[ $company_id ] ) ) {
		$company                         = fc_get_company( $company_id );
		$fc_company_names[ $company_id ] = $company ? $company->name : '';
	}
	return $fc_company_names[ $company_id ];
}

/**
 * Učitava nazive firmi za listu oglasa jednim upitom.
 *
 * @param int[] $post_ids Postovi.
 */
function fc_prime_company_names( $post_ids ) {
	global $wpdb, $fc_company_names;
	$ids = array();
	foreach ( (array) $post_ids as $post_id ) {
		$ids[] = (int) fc_listing_field( $post_id, 'company_id' );
	}
	$ids = array_diff( array_unique( array_filter( $ids ) ), array_keys( (array) $fc_company_names ) );
	if ( ! $ids ) {
		return;
	}
	foreach ( $wpdb->get_results( 'SELECT id, name FROM ' . fc_table( 'companies' ) . ' WHERE id IN ' . fc_sql_in( $ids, '%d' ) ) as $c ) { // phpcs:ignore WordPress.DB.PreparedSQL
		$fc_company_names[ (int) $c->id ] = $c->name;
	}
}

/*
 * ------------------------------------------------------------------
 * Upis
 * ------------------------------------------------------------------
 */

/**
 * Upisuje oglas (novi ili izmena) – zajedničko za sve vrste.
 *
 * @param string $kind  Vrsta.
 * @param array  $clean Očišćena polja (postaju kolone tabele). 'description' ide u post_content,
 *                      'stops' (utovar) u fc_listing_stops.
 * @param int    $id    ID za izmenu (0 = novi).
 * @param array  $extra company_id, user_id (za novi oglas), multi => [ vehicle_req => [ids], … ],
 *                      code, post_date, legacy_id, views, import_tag (opciono – koristi uvoz).
 * @return int|WP_Error
 */
function fc_store_listing( $kind, $clean, $id = 0, $extra = array() ) {
	global $wpdb;
	$k = fc_listing_kind( $kind );
	if ( ! $k ) {
		return new WP_Error( 'invalid_kind' );
	}

	$is_new      = ! $id;
	$description = (string) ( $clean['description'] ?? '' );
	$stops       = $clean['stops'] ?? null;
	unset( $clean['description'], $clean['stops'] );

	if ( $is_new ) {
		$clean['code']       = ! empty( $extra['code'] ) ? sanitize_text_field( $extra['code'] ) : fc_generate_code();
		$clean['company_id'] = absint( $extra['company_id'] ?? 0 );
		foreach ( array( 'legacy_id', 'views', 'import_tag' ) as $polje ) {
			if ( isset( $extra[ $polje ] ) ) {
				$clean[ $polje ] = $extra[ $polje ];
			}
		}
	} else {
		$clean['code']       = (string) fc_listing_field( $id, 'code' );
		$clean['company_id'] = (int) fc_listing_field( $id, 'company_id' );
	}

	$title   = fc_listing_title( $kind, (object) $clean );
	$postarr = array(
		'post_type'    => $k['post_type'],
		'post_title'   => $title,
		'post_name'    => fc_listing_slug( $kind, $title, $clean['code'] ),
		'post_content' => $description,
		'post_status'  => 'publish',
	);
	// Oglas sa stranicom od blokova (npr. stranica usluge koju uređuje administrator): stranica ostaje,
	// opis iz forme ide u izvod, a naslov stranice se ne menja.
	if ( ! $is_new && has_blocks( (string) get_post_field( 'post_content', $id ) ) ) {
		unset( $postarr['post_content'], $postarr['post_title'], $postarr['post_name'] );
		$postarr['post_excerpt'] = $description;
	}

	if ( $is_new ) {
		$postarr['post_author'] = absint( $extra['user_id'] ?? 0 );
		if ( ! empty( $extra['post_date'] ) ) {
			$postarr['post_date']     = $extra['post_date'];
			$postarr['post_date_gmt'] = get_gmt_from_date( $extra['post_date'] );
		}
		$id = wp_insert_post( wp_slash( $postarr ), true );
	} else {
		$postarr['ID'] = (int) $id;
		$id            = wp_update_post( wp_slash( $postarr ), true );
	}

	if ( is_wp_error( $id ) || ! $id ) {
		return is_wp_error( $id ) ? $id : new WP_Error( 'db_error' );
	}

	// Red u tabeli: samo polja koja postoje kao kolone.
	$red = array_intersect_key( $clean, array_flip( fc_listing_columns( $kind ) ) );
	$red['post_id'] = (int) $id;
	if ( $is_new || ! $wpdb->get_var( $wpdb->prepare( 'SELECT post_id FROM ' . fc_listing_table( $kind ) . ' WHERE post_id = %d', $id ) ) ) { // phpcs:ignore WordPress.DB.PreparedSQL
		$wpdb->insert( fc_listing_table( $kind ), $red );
	} else {
		$wpdb->update( fc_listing_table( $kind ), $red, array( 'post_id' => (int) $id ) );
	}

	// Više vrednosti (tipovi vozila / nadgradnje).
	foreach ( fc_listing_multi_meta() as $polje => $req_kind ) {
		if ( ! array_key_exists( $polje, (array) ( $extra['multi'] ?? array() ) ) ) {
			continue;
		}
		$wpdb->delete( fc_table( 'listing_requirements' ), array( 'post_id' => $id, 'kind' => $req_kind ) );
		foreach ( array_unique( array_filter( array_map( 'absint', (array) $extra['multi'][ $polje ] ) ) ) as $lookup_id ) {
			$wpdb->insert( fc_table( 'listing_requirements' ), array( 'post_id' => $id, 'kind' => $req_kind, 'lookup_id' => $lookup_id ) );
		}
	}

	// Dodatna mesta utovara/istovara.
	if ( null !== $stops ) {
		$wpdb->delete( fc_table( 'listing_stops' ), array( 'post_id' => $id ) );
		foreach ( array_values( (array) $stops ) as $i => $s ) {
			$wpdb->insert(
				fc_table( 'listing_stops' ),
				array(
					'post_id'   => $id,
					'stop_type' => 'delivery' === ( $s['stop_type'] ?? '' ) ? 'delivery' : 'pickup',
					'country'   => (string) ( $s['country'] ?? '' ),
					'city'      => (string) ( $s['city'] ?? '' ),
					'zip'       => (string) ( $s['zip'] ?? '' ),
					'date_from' => fc_clean_date( $s['date_from'] ?? '' ),
					'date_to'   => fc_clean_date( $s['date_to'] ?? '' ),
					'address'   => (string) ( $s['address'] ?? '' ),
					'lat'       => isset( $s['lat'] ) && '' !== (string) $s['lat'] ? (float) $s['lat'] : null,
					'lng'       => isset( $s['lng'] ) && '' !== (string) $s['lng'] ? (float) $s['lng'] : null,
					'sort'      => $i,
				)
			);
		}
	}

	fc_listing_cache_clear( $id );
	do_action( 'fc_listing_saved', (int) $id, $kind, $is_new, $clean );
	return (int) $id;
}

/**
 * Izmena pojedinih kolona (promo_until, claim_company, views …).
 *
 * @param int   $id     Oglas.
 * @param array $fields kolona => vrednost.
 * @return bool
 */
function fc_listing_update( $id, $fields ) {
	global $wpdb;
	$kind = fc_listing_kind_by_post_type( get_post_type( $id ) );
	if ( ! $kind ) {
		return false;
	}
	$fields = array_intersect_key( (array) $fields, array_flip( fc_listing_columns( $kind ) ) );
	unset( $fields['post_id'] );
	if ( ! $fields ) {
		return false;
	}
	$ok = false !== $wpdb->update( fc_listing_table( $kind ), $fields, array( 'post_id' => (int) $id ) );
	fc_listing_cache_clear( $id );
	return $ok;
}

/**
 * Briše keš reda (posle izmene).
 *
 * @param int $id Oglas.
 */
function fc_listing_cache_clear( $id ) {
	$cache = &fc_listing_cache();
	unset( $cache[ (int) $id ] );
}

/**
 * Trajno brisanje posta (iz otpada) briše i red, zahteve i stanice.
 */
add_action(
	'before_delete_post',
	function ( $post_id, $post ) {
		global $wpdb;
		$kind = $post ? fc_listing_kind_by_post_type( $post->post_type ) : '';
		if ( ! $kind ) {
			return;
		}
		$wpdb->delete( fc_listing_table( $kind ), array( 'post_id' => (int) $post_id ) );
		$wpdb->delete( fc_table( 'listing_requirements' ), array( 'post_id' => (int) $post_id ) );
		$wpdb->delete( fc_table( 'listing_stops' ), array( 'post_id' => (int) $post_id ) );
	},
	10,
	2
);

/**
 * URL slug oglasa: /utovar/beograd-rs-munchen-de-kx7qa2/ (bez naziva vrste i specijalnih znakova).
 *
 * @param string $kind  Vrsta.
 * @param string $title Naslov.
 * @param string $code  Šifra.
 * @return string
 */
function fc_listing_slug( $kind, $title, $code ) {
	$k     = fc_listing_kind( $kind );
	$title = preg_replace( '/^' . preg_quote( $k['label'], '/' ) . '\s+/u', '', $title );
	$title = str_replace( array( '→', '(', ')', '²' ), array( ' ', ' ', ' ', '2' ), $title );
	return sanitize_title( remove_accents( $title . ' ' . $code ) );
}

/*
 * ------------------------------------------------------------------
 * Pretraga
 * ------------------------------------------------------------------
 */

/**
 * Pretraga oglasa jedne vrste.
 *
 * Redosled: 1) istaknuti (promo) oglasi, 2) traženo sortiranje, 3) najnoviji.
 *
 * @param string $kind  Vrsta.
 * @param array  $where SQL uslovi nad tabelom (alias l) – prave ih fc_mq_in/like/cmp; null se preskače.
 * @param array  $args  page, per_page, company_id (samo oglasi firme), sort_meta (kolona), sort_dir.
 * @return array ['items' => object[], 'total' => int]
 */
function fc_run_listing_query( $kind, $where, $args = array() ) {
	global $wpdb;
	$k        = fc_listing_kind( $kind );
	$page     = max( 1, (int) ( $args['page'] ?? 1 ) );
	$per_page = max( 1, (int) ( $args['per_page'] ?? 30 ) );
	$t        = fc_listing_table( $kind );

	$where   = array_values( array_filter( (array) $where ) );
	$where[] = $wpdb->prepare( 'p.post_type = %s', $k['post_type'] );
	$where[] = "p.post_status = 'publish'";

	if ( ! empty( $args['company_id'] ) ) {
		$where[] = $wpdb->prepare( 'l.company_id = %d', $args['company_id'] );
	} elseif ( ! empty( $k['days_back'] ) ) {
		// Stari oglasi (datum važenja stariji od X dana) se ne prikazuju u javnoj listi.
		$days    = max( 0, (int) fc_option( $k['days_back'] ) );
		$where[] = $wpdb->prepare( 'l.active_until >= %s', wp_date( 'Y-m-d', strtotime( '-' . $days . ' days' ) ) );
	}
	// Preuzeti oglasi u javnoj listi (Berza → Promocije i pravila → "Preuzeti oglasi u javnoj listi").
	$preuzeti = empty( $args['company_id'] ) ? (string) fc_option( 'taken_listings_list', 'show' ) : 'show';
	if ( 'hide' === $preuzeti ) {
		$where[] = 'l.claim_company = 0';
	}
	$where = apply_filters( 'fc_listing_query_where', $where, $kind, $args );
	$sql_w = implode( ' AND ', $where );

	$order = array();
	if ( 'bottom' === $preuzeti ) {
		$order[] = '(l.claim_company > 0) ASC';
	}
	if ( empty( $args['company_id'] ) ) {
		$order[] = $wpdb->prepare( '(l.promo_until > %d) DESC', time() );
	}
	$sort = preg_replace( '/[^a-z0-9_]/', '', str_replace( '_fc_', '', (string) ( $args['sort_meta'] ?? '' ) ) );
	if ( $sort && in_array( $sort, fc_listing_columns( $kind ), true ) ) {
		$order[] = 'l.' . $sort . ( 'DESC' === strtoupper( (string) ( $args['sort_dir'] ?? 'ASC' ) ) ? ' DESC' : ' ASC' );
	}
	$order[] = 'p.post_date DESC';
	$order[] = 'p.ID DESC';

	$from  = "FROM {$wpdb->posts} p INNER JOIN $t l ON l.post_id = p.ID";
	$total = (int) $wpdb->get_var( "SELECT COUNT(*) $from WHERE $sql_w" ); // phpcs:ignore WordPress.DB.PreparedSQL
	$ids   = $wpdb->get_col( "SELECT p.ID $from WHERE $sql_w ORDER BY " . implode( ', ', $order ) . ' LIMIT ' . (int) ( ( $page - 1 ) * $per_page ) . ', ' . (int) $per_page ); // phpcs:ignore WordPress.DB.PreparedSQL

	return array(
		'items' => fc_listing_rows( array_map( 'intval', $ids ) ),
		'total' => $total,
	);
}

/**
 * Uslov "IN" nad kolonom. Za polja sa više vrednosti (vehicle_req, trailer_req) – podupit nad zahtevima.
 *
 * @param string $key    Kolona (može i sa prefiksom _fc_).
 * @param array  $values Vrednosti.
 * @param string $type   CHAR|NUMERIC.
 * @return string|null
 */
function fc_mq_in( $key, $values, $type = 'CHAR' ) {
	$key    = str_replace( '_fc_', '', $key );
	$values = array_values( array_filter( (array) $values ) );
	if ( ! $values ) {
		return null;
	}
	$format = 'NUMERIC' === $type ? '%d' : '%s';
	$multi  = fc_listing_multi_meta();
	if ( isset( $multi[ $key ] ) ) {
		global $wpdb;
		return $wpdb->prepare( 'l.post_id IN (SELECT post_id FROM ' . fc_table( 'listing_requirements' ) . ' WHERE kind = %s AND lookup_id IN ', $multi[ $key ] ) . fc_sql_in( $values, '%d' ) . ')'; // phpcs:ignore WordPress.DB.PreparedSQL
	}
	return 'l.' . preg_replace( '/[^a-z0-9_]/', '', $key ) . ' IN ' . fc_sql_in( $values, $format );
}

/**
 * Uslov "LIKE" (npr. grad).
 *
 * @param string $key   Kolona.
 * @param string $value Tekst.
 * @return string|null
 */
function fc_mq_like( $key, $value ) {
	global $wpdb;
	if ( '' === (string) $value ) {
		return null;
	}
	return $wpdb->prepare( 'l.' . preg_replace( '/[^a-z0-9_]/', '', str_replace( '_fc_', '', $key ) ) . ' LIKE %s', '%' . $wpdb->esc_like( $value ) . '%' ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/**
 * Uslov poređenja (>=, <=, =, >, <).
 *
 * @param string $key     Kolona.
 * @param mixed  $value   Vrednost ('' = bez filtera).
 * @param string $compare Operator.
 * @param string $type    DECIMAL…|DATE|NUMERIC.
 * @return string|null
 */
function fc_mq_cmp( $key, $value, $compare, $type = 'DECIMAL(10,2)' ) {
	global $wpdb;
	if ( '' === (string) $value || ! in_array( $compare, array( '>=', '<=', '=', '>', '<' ), true ) ) {
		return null;
	}
	$col    = 'l.' . preg_replace( '/[^a-z0-9_]/', '', str_replace( '_fc_', '', $key ) );
	$format = 'DATE' === $type ? '%s' : ( 'NUMERIC' === $type ? '%d' : '%f' );
	return $wpdb->prepare( "$col $compare $format", $value ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/**
 * Broj aktivnih oglasa firme.
 *
 * @param string $kind       Vrsta.
 * @param int    $company_id Firma.
 * @return int
 */
function fc_count_company_listings( $kind, $company_id ) {
	global $wpdb;
	$k = fc_listing_kind( $kind );
	return (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->posts} p INNER JOIN " . fc_listing_table( $kind ) . " l ON l.post_id = p.ID WHERE p.post_type = %s AND p.post_status = 'publish' AND l.company_id = %d", // phpcs:ignore WordPress.DB.PreparedSQL
			$k['post_type'],
			$company_id
		)
	);
}

/*
 * ------------------------------------------------------------------
 * Adrese
 * ------------------------------------------------------------------
 */

/**
 * Stari linkovi "?view=ID" na stranici liste -> 301 na stranicu oglasa.
 */
add_action(
	'template_redirect',
	function () {
		$id = absint( fc_request( 'view' ) );
		if ( ! $id || ! is_page() ) {
			return;
		}
		$post = get_post( $id );
		if ( $post && in_array( $post->post_type, fc_listing_post_types(), true ) && 'publish' === $post->post_status ) {
			wp_safe_redirect( get_permalink( $post ), 301 );
			exit;
		}
	}
);

/**
 * Flush rewrite pravila jednom posle promene vrsta oglasa (nove CPT adrese).
 */
add_action(
	'init',
	function () {
		$hash = md5( wp_json_encode( wp_list_pluck( fc_listing_kinds(), 'slug' ) ) );
		if ( get_option( 'fc_rewrite_hash' ) !== $hash ) {
			flush_rewrite_rules( false );
			update_option( 'fc_rewrite_hash', $hash );
		}
	},
	99
);

/**
 * Atomsko uvećanje brojača (npr. pregledi) – bez gubitka kad dva korisnika otvore oglas istovremeno.
 *
 * @param int    $id    Oglas.
 * @param string $field Kolona (views).
 */
function fc_listing_increment( $id, $field = 'views' ) {
	global $wpdb;
	$kind = fc_listing_kind_by_post_type( get_post_type( $id ) );
	if ( $kind && in_array( $field, fc_listing_columns( $kind ), true ) ) {
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . fc_listing_table( $kind ) . " SET `$field` = `$field` + 1 WHERE post_id = %d", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		fc_listing_cache_clear( $id );
	}
}

/**
 * Atomsko zauzimanje oglasa (ekskluzivno preuzimanje): uspeva samo ako ga niko nije preuzeo.
 * Dve firme koje kliknu u istoj sekundi – samo jedna dobija true.
 *
 * @param int $id         Oglas.
 * @param int $company_id Firma.
 * @return bool
 */
function fc_listing_claim_lock( $id, $company_id ) {
	global $wpdb;
	$kind = fc_listing_kind_by_post_type( get_post_type( $id ) );
	if ( ! $kind ) {
		return false;
	}
	$n = $wpdb->query( $wpdb->prepare( 'UPDATE ' . fc_listing_table( $kind ) . ' SET claim_company = %d WHERE post_id = %d AND claim_company = 0', $company_id, $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	fc_listing_cache_clear( $id );
	return 1 === (int) $n;
}

/**
 * Broj aktivnih istaknutih (promo) oglasa – svih ili jedne firme.
 *
 * @param int $company_id Firma (0 = sve).
 * @return int
 */
function fc_count_promoted_listings( $company_id = 0 ) {
	global $wpdb;
	$ukupno = 0;
	foreach ( array_keys( fc_listing_kinds() ) as $kind ) {
		$sql = "SELECT COUNT(*) FROM {$wpdb->posts} p INNER JOIN " . fc_listing_table( $kind ) . " l ON l.post_id = p.ID WHERE p.post_status = 'publish' AND l.promo_until > %d";
		$ukupno += (int) ( $company_id
			? $wpdb->get_var( $wpdb->prepare( $sql . ' AND l.company_id = %d', time(), $company_id ) ) // phpcs:ignore WordPress.DB.PreparedSQL
			: $wpdb->get_var( $wpdb->prepare( $sql, time() ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	}
	return $ukupno;
}

/**
 * Admin lista oglasa (wp-admin): sortiranje po promo i pregledima iz ravne tabele.
 */
add_filter(
	'posts_clauses',
	function ( $clauses, $query ) {
		global $wpdb;
		$by   = $query->get( 'orderby' );
		$kind = fc_listing_kind_by_post_type( (string) $query->get( 'post_type' ) );
		if ( ! is_admin() || ! $query->is_main_query() || ! $kind || ! in_array( $by, array( 'fc_promo', 'fc_views' ), true ) ) {
			return $clauses;
		}
		$clauses['join']   .= ' LEFT JOIN ' . fc_listing_table( $kind ) . " fcl ON fcl.post_id = {$wpdb->posts}.ID";
		$dir                = 'ASC' === strtoupper( (string) $query->get( 'order' ) ) ? 'ASC' : 'DESC';
		$clauses['orderby'] = ( 'fc_promo' === $by ? 'fcl.promo_until' : 'fcl.views' ) . " $dir";
		return $clauses;
	},
	10,
	2
);
