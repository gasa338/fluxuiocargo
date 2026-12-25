<?php
/**
 * FIRME I KORISNICI FIRMI – funkcije nad CPT-om fc_firma (cpt/firma.php) i user meta (inc/korisnik-meta.php).
 *
 * Model:
 *   - Firma = post tipa fc_firma (naziv = naslov, opis = sadržaj, vlasnik = autor, polja = post meta _fc_*).
 *   - Vozač sa kamionom (preduzetnik) je firma tipa "driver" sa jednim korisnikom.
 *   - WP korisnik je vezan za firmu preko user meta _fc_firma_id i _fc_uloga:
 *       owner    vlasnik – sve, uključujući podatke firme, uloge i automatsku obnovu
 *       manager  ADMINISTRATOR NALOGA (najviše 1) – oglasi, prijave, poslovi, zaposleni; NE menja podatke firme
 *       employee zaposleni – svoji oglasi
 *   - Pretplata (_fc_subscription_until) je na nivou firme.
 *
 * fc_get_company() vraća običan objekat sa poljima kao ranije (id, name, type, tax_id, city, …) da šabloni
 * ne moraju da znaju kako se firma čuva.
 *
 * Funkcije:
 *   fc_company_types(), fc_member_roles()
 *   fc_get_company( $id ), fc_create_company( $data ), fc_update_company( $id, $data ), fc_find_company_by_tax_id( $pib )
 *   fc_add_member(), fc_update_member(), fc_remove_member(), fc_get_member( $user_id )
 *   fc_get_user_company_id(), fc_current_company(), fc_is_company_owner(), fc_is_company_manager(), fc_can_manage_account()
 *   fc_company_manager( $company_id ), fc_get_company_members( $company_id ), fc_company_emails( $company_id )
 *   fc_company_ids( $meta_query, $args )  ID-evi firmi po uslovima (WP_Query)
 *
 * Hookovi: fc_company_created, fc_company_updated, fc_member_added, fc_member_removed
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tipovi naloga/firmi.
 *
 * @return array
 */
function fc_company_types() {
	return apply_filters(
		'fc_company_types',
		array(
			'shipper' => __( 'Nalogodavac / Špediter', 'fluxiocargo' ),
			'carrier' => __( 'Transportna firma (prevoznik)', 'fluxiocargo' ),
			'driver'  => __( 'Vozač sa kamionom (preduzetnik)', 'fluxiocargo' ),
		)
	);
}

/**
 * Uloge u firmi.
 *
 * @return array
 */
function fc_member_roles() {
	return apply_filters(
		'fc_member_roles',
		array(
			'owner'    => __( 'Vlasnik firme', 'fluxiocargo' ),
			'manager'  => __( 'Administrator naloga', 'fluxiocargo' ),
			'employee' => __( 'Zaposleni', 'fluxiocargo' ),
		)
	);
}

/**
 * Firma kao objekat (keš u toku zahteva).
 *
 * @param int $id ID firme (post ID).
 * @return object|null
 */
function fc_get_company( $id ) {
	$id = (int) $id;
	if ( ! $id ) {
		return null;
	}
	$kes = wp_cache_get( $id, 'fc_firme' );
	if ( false !== $kes ) {
		return $kes ? $kes : null;
	}
	$post = get_post( $id );
	if ( ! $post || 'fc_firma' !== $post->post_type || 'trash' === $post->post_status ) {
		wp_cache_set( $id, 0, 'fc_firme' );
		return null;
	}
	$firma = array(
		'id'            => (int) $post->ID,
		'name'          => $post->post_title,
		'description'   => $post->post_content,
		'owner_user_id' => (int) $post->post_author,
		'created_at'    => $post->post_date,
		'updated_at'    => $post->post_modified,
		'url'           => get_permalink( $post ),
	);
	foreach ( fc_firma_polja() as $kljuc => $polje ) {
		$vrednost = get_post_meta( $post->ID, $kljuc, true );
		if ( '' === $vrednost && ! metadata_exists( 'post', $post->ID, $kljuc ) ) {
			$vrednost = $polje['default'] ?? '';
		}
		$firma[ substr( $kljuc, 4 ) ] = $vrednost;
	}
	foreach ( array( 'verified', 'blocked', 'auto_renew', 'import_approved', 'legacy_id' ) as $broj ) {
		$firma[ $broj ] = (int) $firma[ $broj ];
	}
	foreach ( array( 'promo_hours', 'promo_auto', 'can_claim' ) as $broj ) {
		$firma[ $broj ] = '' === (string) $firma[ $broj ] ? -1 : (int) $firma[ $broj ];
	}
	$firma['subscription_until'] = $firma['subscription_until'] ? $firma['subscription_until'] : null;
	$firma                       = (object) $firma;
	wp_cache_set( $id, $firma, 'fc_firme' );
	return $firma;
}

/**
 * Briše keš firme posle izmene.
 *
 * @param int $id Firma.
 */
function fc_company_cache_clear( $id ) {
	wp_cache_delete( (int) $id, 'fc_firme' );
}
add_action( 'save_post_fc_firma', 'fc_company_cache_clear', 1 );
add_action(
	'updated_post_meta',
	function ( $meta_id, $post_id ) {
		if ( 'fc_firma' === get_post_type( $post_id ) ) {
			fc_company_cache_clear( $post_id );
		}
	},
	10,
	2
);
add_action(
	'added_post_meta',
	function ( $meta_id, $post_id ) {
		if ( 'fc_firma' === get_post_type( $post_id ) ) {
			fc_company_cache_clear( $post_id );
		}
	},
	10,
	2
);

/**
 * Vrednost "po firmi" koja može biti -1 (= podrazumevano iz opcija) ili broj >= 0.
 *
 * @param mixed $value Ulaz.
 * @return int
 */
function fc_clean_override( $value ) {
	return ( '' === $value || null === $value || (int) $value < 0 ) ? -1 : (int) $value;
}

/**
 * Upisuje podatke firme: name/description/owner_user_id u post, ostalo u meta.
 *
 * @param int   $id   Firma.
 * @param array $data Polja (kao u objektu firme).
 */
function fc_company_save_fields( $id, $data ) {
	$polja = fc_firma_polja();
	foreach ( $data as $kljuc => $vrednost ) {
		$meta = '_fc_' . $kljuc;
		if ( ! isset( $polja[ $meta ] ) ) {
			continue;
		}
		if ( in_array( $kljuc, array( 'promo_hours', 'promo_auto', 'can_claim' ), true ) ) {
			$vrednost = fc_clean_override( $vrednost );
		} elseif ( 'country' === $kljuc ) {
			$vrednost = fc_is_country( (string) $vrednost ) ? strtoupper( $vrednost ) : 'RS';
		} elseif ( 'type' === $kljuc ) {
			$vrednost = isset( fc_company_types()[ $vrednost ] ) ? $vrednost : 'shipper';
		} elseif ( 'hidden' !== $polja[ $meta ]['type'] ) {
			$vrednost = fc_meta_ocisti( $polja[ $meta ], $vrednost );
		}
		update_post_meta( $id, $meta, null === $vrednost ? '' : $vrednost );
	}
	fc_company_cache_clear( $id );
}

/**
 * Kreira firmu.
 *
 * @param array $data name, description, owner_user_id + meta polja (type, tax_id, city …).
 * @return int ID firme (0 ako nije uspelo).
 */
function fc_create_company( $data ) {
	$id = wp_insert_post(
		wp_slash(
			array(
				'post_type'    => 'fc_firma',
				'post_status'  => 'publish',
				'post_title'   => sanitize_text_field( $data['name'] ?? '' ),
				'post_content' => sanitize_textarea_field( $data['description'] ?? '' ),
				'post_author'  => absint( $data['owner_user_id'] ?? 0 ),
				'post_date'    => $data['created_at'] ?? current_time( 'mysql' ),
			)
		),
		true
	);
	if ( is_wp_error( $id ) || ! $id ) {
		return 0;
	}
	fc_company_save_fields( $id, $data );
	do_action( 'fc_company_created', (int) $id, $data );
	return (int) $id;
}

/**
 * Menja podatke firme.
 *
 * @param int   $id   ID firme.
 * @param array $data Polja.
 * @return bool
 */
function fc_update_company( $id, $data ) {
	$post = array( 'ID' => (int) $id );
	if ( isset( $data['name'] ) ) {
		$post['post_title'] = sanitize_text_field( $data['name'] );
	}
	if ( isset( $data['description'] ) ) {
		$post['post_content'] = sanitize_textarea_field( $data['description'] );
	}
	if ( isset( $data['owner_user_id'] ) ) {
		$post['post_author'] = absint( $data['owner_user_id'] );
	}
	if ( count( $post ) > 1 ) {
		wp_update_post( wp_slash( $post ) );
	}
	fc_company_save_fields( $id, $data );
	do_action( 'fc_company_updated', (int) $id, $data );
	return true;
}

/**
 * ID-evi firmi po meta uslovima (standardni WP_Query).
 *
 * @param array $meta_query meta_query.
 * @param array $args       Dodatni WP_Query argumenti (orderby, posts_per_page …).
 * @return int[]
 */
function fc_company_ids( $meta_query = array(), $args = array() ) {
	$q = new WP_Query(
		array_merge(
			array(
				'post_type'      => 'fc_firma',
				'post_status'    => 'publish',
				'fields'         => 'ids',
				'posts_per_page' => -1,
				'no_found_rows'  => true,
				'meta_query'     => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery
			),
			$args
		)
	);
	return array_map( 'intval', $q->posts );
}

/**
 * Firma po PIB-u.
 *
 * @param string $tax_id PIB.
 * @return object|null
 */
function fc_find_company_by_tax_id( $tax_id ) {
	$tax_id = trim( (string) $tax_id );
	if ( '' === $tax_id ) {
		return null;
	}
	$ids = fc_company_ids( array( array( 'key' => '_fc_tax_id', 'value' => $tax_id ) ), array( 'posts_per_page' => 1, 'post_status' => 'any' ) );
	return $ids ? fc_get_company( $ids[0] ) : null;
}

/**
 * Povezuje WP korisnika sa firmom (user meta).
 *
 * @param int    $user_id    WP korisnik.
 * @param int    $company_id Firma.
 * @param string $role       owner|manager|employee.
 * @param array  $extra      phone, position, activation_key.
 */
function fc_add_member( $user_id, $company_id, $role = 'employee', $extra = array() ) {
	$role = in_array( $role, array( 'owner', 'manager' ), true ) ? $role : 'employee';
	update_user_meta( $user_id, '_fc_firma_id', (int) $company_id );
	update_user_meta( $user_id, '_fc_uloga', $role );
	update_user_meta( $user_id, '_fc_telefon', sanitize_text_field( $extra['phone'] ?? '' ) );
	update_user_meta( $user_id, '_fc_pozicija', sanitize_text_field( $extra['position'] ?? '' ) );
	update_user_meta( $user_id, '_fc_aktivacija', sanitize_text_field( $extra['activation_key'] ?? '' ) );
	wp_cache_delete( (int) $user_id, 'fc_members' );
	do_action( 'fc_member_added', (int) $user_id, (int) $company_id, $role );
}

/**
 * Menja podatke člana (phone, position, activation_key, member_role).
 *
 * @param int   $user_id WP korisnik.
 * @param array $data    Polja.
 */
function fc_update_member( $user_id, $data ) {
	$mapa = array(
		'phone'          => '_fc_telefon',
		'position'       => '_fc_pozicija',
		'activation_key' => '_fc_aktivacija',
		'member_role'    => '_fc_uloga',
	);
	foreach ( $mapa as $polje => $kljuc ) {
		if ( array_key_exists( $polje, $data ) ) {
			update_user_meta( $user_id, $kljuc, sanitize_text_field( $data[ $polje ] ) );
		}
	}
	wp_cache_delete( (int) $user_id, 'fc_members' );
}

/**
 * Uklanja člana iz firme i briše njegov WP nalog (sadržaj prelazi na vlasnika firme).
 *
 * @param int $user_id WP korisnik.
 */
function fc_remove_member( $user_id ) {
	$member = fc_get_member( $user_id );
	if ( ! $member ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/user.php';
	$company = fc_get_company( $member->company_id );
	wp_delete_user( (int) $user_id, $company ? (int) $company->owner_user_id : null );
	wp_cache_delete( (int) $user_id, 'fc_members' );
	do_action( 'fc_member_removed', (int) $user_id, (int) $member->company_id );
}

/**
 * Član firme (podaci iz user meta) ili null.
 *
 * @param int $user_id WP korisnik.
 * @return object|null user_id, company_id, member_role, phone, position, activation_key, created_at
 */
function fc_get_member( $user_id ) {
	$user_id = (int) $user_id;
	if ( ! $user_id ) {
		return null;
	}
	$found  = false;
	$member = wp_cache_get( $user_id, 'fc_members', false, $found );
	if ( ! $found ) {
		$company_id = (int) get_user_meta( $user_id, '_fc_firma_id', true );
		$user       = $company_id ? get_userdata( $user_id ) : null;
		$member     = $user ? (object) array(
			'user_id'        => $user_id,
			'company_id'     => $company_id,
			'member_role'    => (string) get_user_meta( $user_id, '_fc_uloga', true ),
			'phone'          => (string) get_user_meta( $user_id, '_fc_telefon', true ),
			'position'       => (string) get_user_meta( $user_id, '_fc_pozicija', true ),
			'activation_key' => (string) get_user_meta( $user_id, '_fc_aktivacija', true ),
			'created_at'     => $user->user_registered,
			'display_name'   => $user->display_name,
			'user_email'     => $user->user_email,
		) : null;
		wp_cache_set( $user_id, $member, 'fc_members' );
	}
	return $member;
}

/**
 * ID firme korisnika.
 *
 * @param int $user_id WP korisnik (podrazumevano ulogovani).
 * @return int
 */
function fc_get_user_company_id( $user_id = 0 ) {
	$member = fc_get_member( $user_id ? $user_id : get_current_user_id() );
	return $member ? (int) $member->company_id : 0;
}

/**
 * Firma ulogovanog korisnika.
 *
 * @return object|null
 */
function fc_current_company() {
	return fc_get_company( fc_get_user_company_id() );
}

/**
 * Da li je korisnik vlasnik svoje firme.
 *
 * @param int $user_id WP korisnik.
 * @return bool
 */
function fc_is_company_owner( $user_id = 0 ) {
	$member = fc_get_member( $user_id ? $user_id : get_current_user_id() );
	return $member && 'owner' === $member->member_role;
}

/**
 * Da li je korisnik administrator naloga (manager) svoje firme.
 *
 * @param int $user_id WP korisnik.
 * @return bool
 */
function fc_is_company_manager( $user_id = 0 ) {
	$member = fc_get_member( $user_id ? $user_id : get_current_user_id() );
	return $member && 'manager' === $member->member_role;
}

/**
 * Da li korisnik VODI NALOG firme: vlasnik, administrator naloga ili administrator sajta.
 *
 * @param int $user_id WP korisnik.
 * @return bool
 */
function fc_can_manage_account( $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	$can     = user_can( $user_id, 'manage_options' ) || fc_is_company_owner( $user_id ) || fc_is_company_manager( $user_id );
	return (bool) apply_filters( 'fc_can_manage_account', $can, $user_id );
}

/**
 * Članovi firme (WP korisnici sa _fc_firma_id = firma), vlasnik prvi.
 *
 * @param int $company_id Firma.
 * @return object[] (isti oblik kao fc_get_member)
 */
function fc_get_company_members( $company_id ) {
	if ( ! $company_id ) {
		return array();
	}
	$ids     = get_users(
		array(
			'meta_key'   => '_fc_firma_id', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value' => (int) $company_id, // phpcs:ignore WordPress.DB.SlowDBQuery
			'fields'     => 'ID',
			'orderby'    => 'display_name',
		)
	);
	$clanovi = array_filter( array_map( 'fc_get_member', array_map( 'intval', $ids ) ) );
	$red     = array( 'owner' => 0, 'manager' => 1, 'employee' => 2 );
	usort( $clanovi, fn( $a, $b ) => ( $red[ $a->member_role ] ?? 3 ) <=> ( $red[ $b->member_role ] ?? 3 ) );
	return array_values( $clanovi );
}

/**
 * Administrator naloga firme ili null.
 *
 * @param int $company_id Firma.
 * @return object|null
 */
function fc_company_manager( $company_id ) {
	foreach ( fc_get_company_members( $company_id ) as $m ) {
		if ( 'manager' === $m->member_role ) {
			return $m;
		}
	}
	return null;
}

/**
 * Email adrese za obaveštenja: email firme + email vlasnika.
 *
 * @param int $company_id Firma.
 * @return array
 */
function fc_company_emails( $company_id ) {
	$company = fc_get_company( $company_id );
	if ( ! $company ) {
		return array();
	}
	$emails = array();
	if ( is_email( $company->email ) ) {
		$emails[] = $company->email;
	}
	$owner = get_userdata( (int) $company->owner_user_id );
	if ( $owner && is_email( $owner->user_email ) ) {
		$emails[] = $owner->user_email;
	}
	return apply_filters( 'fc_company_emails', array_values( array_unique( array_map( 'strtolower', $emails ) ) ), $company );
}

/**
 * URL profila firme.
 *
 * @param int|object $company_id Firma ili ID.
 * @return string
 */
function fc_company_url( $company_id ) {
	$company_id = is_object( $company_id ) ? (int) $company_id->id : (int) $company_id;
	return $company_id ? (string) get_permalink( $company_id ) : '';
}
