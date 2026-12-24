<?php
/**
 * UVOZ PODATAKA
 *
 * 1. MIGRACIJA SA STAROG SAJTA (baza "transportnaberza", tabele dp_*) → custom tabele wp_fc_*.
 *    Radi u KORACIMA i u PAKETIMA (da ne istekne vreme izvršavanja), redom:
 *
 *      firme      dp_companies + dp_users  → fc_companies + WP korisnici + fc_members
 *                 (stare MD5 lozinke se prenose – WordPress ih prihvata i pri prvoj prijavi prebacuje u novi hash)
 *      utovari    dp_cargo (+ dp_cargo_additional, dp_cargo_type, dp_cargo_trailer, dp_views) → CPT fc_load + fc_listing_loads
 *      kamioni    dp_trucks      → CPT fc_truck + fc_listing_trucks
 *      skladista  dp_warehouses  → CPT fc_warehouse + fc_listing_warehouses
 *      ptt        dp_postal      → fc_postal_codes (≈640.000 redova)
 *
 *    + korak "postmeta": oglasi koje je tema v1.1 čuvala u wp_postmeta prepisuju se u ravne tabele (bez stare baze).
 *    Poništavanje: fc_uvoz_ponisti_migraciju() briše sve preneto (legacy_id) i korisnike koje je napravila migracija.
 *
 *    Ponovljivo: svaki prenet red dobija legacy_id (ID iz stare baze), pa se ništa ne prenosi dvaput.
 *    Stanje (dokle se stiglo po koraku) je u opciji fc_uvoz_stanje.
 *
 * 2. TEST PODACI: CSV ili JSON → firme, utovari, kamioni, skladišta, sa OZNAKOM uvoza (kolona import_tag),
 *    pa se jednim klikom brišu.
 *
 * Pokretanje:
 *   - admin:  Berza → Uvoz (dugme "Pokreni sve" sam nastavlja paket po paket dok ne završi)
 *   - WP-CLI: wp fc migracija                      (svi koraci)
 *             wp fc migracija --korak=utovari --od=2025-01-01
 *             wp fc uvoz podaci.csv --tip=load --oznaka=test1
 *             wp fc obrisi-uvoz test1
 *             wp fc ponisti-migraciju
 *             wp fc demo [--loads=60] [--purge]      demo podaci (inc/demo.php)
 *
 * Dokumentacija: docs/UVOZ-PODATAKA.md
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/*
 * ------------------------------------------------------------------
 * Podešavanja i veza sa starom bazom
 * ------------------------------------------------------------------
 */

/**
 * Koraci migracije: ključ => [ naziv, veličina paketa ].
 *
 * @return array
 */
function fc_uvoz_koraci() {
	return apply_filters(
		'fc_uvoz_koraci',
		array(
			'postmeta'  => array( __( 'Oglasi iz postmeta (v1.1 → v1.2, bez stare baze)', 'fluxiocargo' ), 500 ),
			'firme'     => array( __( 'Firme i korisnici', 'fluxiocargo' ), 150 ),
			'utovari'   => array( __( 'Utovari', 'fluxiocargo' ), 200 ),
			'kamioni'   => array( __( 'Slobodni kamioni', 'fluxiocargo' ), 200 ),
			'skladista' => array( __( 'Skladišta', 'fluxiocargo' ), 200 ),
			'ptt'       => array( __( 'Poštanski brojevi', 'fluxiocargo' ), 10000 ),
		)
	);
}

/**
 * Podešavanja izvora (stara baza). Podrazumevano: ista MySQL veza kao WordPress, baza "transportnaberza".
 *
 * @return array
 */
function fc_uvoz_izvor() {
	return array_merge(
		array(
			'host' => DB_HOST,
			'user' => DB_USER,
			'pass' => DB_PASSWORD,
			'name' => 'transportnaberza',
			'od'   => '', // Utovari/kamioni samo sa datumom od (Y-m-d), prazno = svi.
		),
		(array) get_option( 'fc_uvoz_izvor', array() )
	);
}

/**
 * Veza sa starom bazom (ili WP_Error).
 *
 * @return wpdb|WP_Error
 */
function fc_uvoz_db() {
	static $db = null;
	if ( null !== $db ) {
		return $db;
	}
	$i = fc_uvoz_izvor();

	// Prvo proba običnom mysqli vezom – wpdb bi na grešku ugasio stranu.
	mysqli_report( MYSQLI_REPORT_OFF );
	$test = @mysqli_connect( $i['host'], $i['user'], $i['pass'], $i['name'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.DB.RestrictedFunctions
	if ( ! $test ) {
		return new WP_Error( 'fc_uvoz_db', __( 'Nije moguće povezati se sa starom bazom. Proverite podešavanja.', 'fluxiocargo' ) . ' ' . mysqli_connect_error() );
	}
	mysqli_close( $test ); // phpcs:ignore WordPress.DB.RestrictedFunctions

	$db = new wpdb( $i['user'], $i['pass'], $i['name'], $i['host'] );
	$db->set_charset( $db->dbh, 'utf8mb4' );
	$db->suppress_errors( true );
	return $db;
}

/**
 * Stanje migracije: korak => poslednji obrađeni ID iz stare baze.
 *
 * @return array
 */
function fc_uvoz_stanje() {
	return (array) get_option( 'fc_uvoz_stanje', array() );
}

/**
 * Upisuje stanje koraka.
 *
 * @param string $korak Korak.
 * @param int    $id    Poslednji obrađeni ID.
 * @param bool   $gotovo Korak završen.
 */
function fc_uvoz_sacuvaj_stanje( $korak, $id, $gotovo ) {
	$stanje           = fc_uvoz_stanje();
	$stanje[ $korak ] = array(
		'id'     => (int) $id,
		'gotovo' => (bool) $gotovo,
		'vreme'  => current_time( 'mysql' ),
	);
	update_option( 'fc_uvoz_stanje', $stanje, false );
}

/*
 * ------------------------------------------------------------------
 * Migracija – jedan paket jednog koraka
 * ------------------------------------------------------------------
 */

/**
 * Obrađuje JEDAN paket koraka.
 *
 * @param string $korak Ključ koraka.
 * @return array|WP_Error [ 'obradjeno' => N, 'preneto' => N, 'gotovo' => bool, 'upozorenja' => [] ]
 */
function fc_uvoz_korak( $korak ) {
	$koraci = fc_uvoz_koraci();
	if ( ! isset( $koraci[ $korak ] ) ) {
		return new WP_Error( 'fc_uvoz', __( 'Nepoznat korak.', 'fluxiocargo' ) );
	}
	$src = 'postmeta' === $korak ? null : fc_uvoz_db();
	if ( is_wp_error( $src ) ) {
		return $src;
	}
	if ( ! defined( 'FC_IMPORTING' ) ) {
		define( 'FC_IMPORTING', true ); // Bez mejlova i istorije tokom uvoza.
	}
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	$stanje = fc_uvoz_stanje();
	$od_id  = isset( $stanje[ $korak ]['id'] ) ? (int) $stanje[ $korak ]['id'] : 0;
	$limit  = (int) $koraci[ $korak ][1];

	$rezultat = call_user_func( 'fc_uvoz_korak_' . $korak, $src, $od_id, $limit );
	if ( is_wp_error( $rezultat ) ) {
		return $rezultat;
	}

	fc_uvoz_sacuvaj_stanje( $korak, $rezultat['poslednji_id'], $rezultat['gotovo'] );
	return $rezultat;
}

/**
 * Mapa šifarnika: legacy_id (stara baza) => ID u fc_lookups.
 *
 * @param string $group Grupa.
 * @return array
 */
function fc_uvoz_lookup_mapa( $group ) {
	$mapa = array();
	foreach ( fc_all_lookups() as $row ) {
		if ( $row->group_key === $group && $row->legacy_id ) {
			$mapa[ (int) $row->legacy_id ] = (int) $row->id;
		}
	}
	return $mapa;
}

/**
 * Tip firme sa starog sajta (dp_company_types) → tip naloga.
 *
 * @param int $tip Stari tip.
 * @return string
 */
function fc_uvoz_tip_firme( $tip ) {
	// 1 Transportna, 2 Trgovinsko, 3 Transport/Špedicija, 4 Špedicija, 5 Nalogodavac, 6 Logistička, 7 Transport/Log/Špedicija.
	$mapa = array( 1 => 'carrier', 2 => 'shipper', 3 => 'carrier', 4 => 'shipper', 5 => 'shipper', 6 => 'carrier', 7 => 'carrier' );
	return $mapa[ (int) $tip ] ?? 'shipper';
}

/**
 * Datum iz stare baze ili null ("0000-00-00", prazno).
 *
 * @param string $d Datum.
 * @return string|null
 */
function fc_uvoz_datum( $d ) {
	$d = substr( (string) $d, 0, 10 );
	return fc_clean_date( $d ) && '0000-00-00' !== $d ? $d : null;
}

/**
 * Država iz stare baze (stari sajt je numeričke vrednosti tretirao kao Italiju).
 *
 * @param string $c Kod.
 * @return string
 */
function fc_uvoz_drzava( $c ) {
	$c = strtoupper( trim( (string) $c ) );
	if ( is_numeric( $c ) ) {
		return 'IT';
	}
	return preg_match( '/^[A-Z]{2}$/', $c ) ? $c : '';
}

/**
 * Mapa starih korisnika i firmi u nove: [ 'users' => [stari => novi], 'firme' => [stari user => company_id] ].
 *
 * @param array $stari_user_ids Stari ID-evi korisnika.
 * @return array
 */
function fc_uvoz_mapa_korisnika( $stari_user_ids ) {
	global $wpdb;
	$out = array(
		'users' => array(),
		'firme' => array(),
	);
	$ids = array_values( array_unique( array_filter( array_map( 'intval', $stari_user_ids ) ) ) );
	if ( ! $ids ) {
		return $out;
	}
	$rows = $wpdb->get_results(
		"SELECT um.user_id, um.meta_value AS stari, m.company_id FROM {$wpdb->usermeta} um
		LEFT JOIN " . fc_table( 'members' ) . " m ON m.user_id = um.user_id
		WHERE um.meta_key = 'fc_legacy_user_id' AND um.meta_value IN " . fc_sql_in( $ids, '%d' ) // phpcs:ignore WordPress.DB.PreparedSQL
	);
	foreach ( $rows as $r ) {
		$out['users'][ (int) $r->stari ] = (int) $r->user_id;
		$out['firme'][ (int) $r->stari ] = (int) $r->company_id;
	}
	return $out;
}

/**
 * Već preneti legacy_id-evi u tabeli vrste oglasa (za preskakanje duplikata).
 *
 * @param string $kind load|truck|warehouse.
 * @param array  $ids  Stari ID-evi.
 * @return array legacy_id => true
 */
function fc_uvoz_vec_preneto( $kind, $ids ) {
	global $wpdb;
	if ( ! $ids ) {
		return array();
	}
	$t    = 'company' === $kind ? fc_table( 'companies' ) : fc_listing_table( $kind );
	$rows = $wpdb->get_col( "SELECT legacy_id FROM $t WHERE legacy_id IN " . fc_sql_in( $ids, '%d' ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	return array_fill_keys( array_map( 'intval', $rows ), true );
}

/**
 * Upisuje oglas iz migracije kroz zajednički fc_store_listing() (post + red u tabeli).
 *
 * @param string $kind   Vrsta.
 * @param array  $clean  Kolone.
 * @param array  $extra  company_id, user_id, code, post_date, legacy_id, views, multi.
 * @param array  $out    Rezultat koraka (po referenci).
 * @return int Post ID ili 0.
 */
function fc_uvoz_upisi_oglas( $kind, $clean, $extra, &$out ) {
	$id = fc_store_listing( $kind, $clean, 0, $extra );
	if ( is_wp_error( $id ) ) {
		$out['upozorenja'][] = sprintf( '%s #%d: %s', $kind, $extra['legacy_id'] ?? 0, $id->get_error_message() );
		return 0;
	}
	++$out['preneto'];
	return (int) $id;
}

/**
 * Korak FIRME: dp_companies + dp_users.
 *
 * @param wpdb $src   Stara baza.
 * @param int  $od_id Poslednji obrađeni ID.
 * @param int  $limit Paket.
 * @return array
 */
function fc_uvoz_korak_firme( $src, $od_id, $limit ) {
	global $wpdb;
	$firme = $src->get_results( $src->prepare( 'SELECT * FROM dp_companies WHERE id > %d ORDER BY id LIMIT %d', $od_id, $limit ) );
	$out   = array( 'obradjeno' => count( $firme ), 'preneto' => 0, 'upozorenja' => array(), 'poslednji_id' => $od_id, 'gotovo' => count( $firme ) < $limit );
	if ( ! $firme ) {
		return $out;
	}

	$vec      = fc_uvoz_vec_preneto( 'company', wp_list_pluck( $firme, 'id' ) );
	$korisnici = array();
	foreach ( $src->get_results( 'SELECT * FROM dp_users WHERE deleted = 0 AND company IN ' . fc_sql_in( wp_list_pluck( $firme, 'id' ), '%d' ) . ' ORDER BY role, id' ) as $u ) { // phpcs:ignore WordPress.DB.PreparedSQL
		$korisnici[ (int) $u->company ][] = $u;
	}

	foreach ( $firme as $f ) {
		$out['poslednji_id'] = (int) $f->id;
		if ( (int) $f->deleted || isset( $vec[ (int) $f->id ] ) ) {
			continue;
		}

		$company_id = fc_create_company(
			array(
				'type'               => fc_uvoz_tip_firme( $f->type ),
				'name'               => trim( (string) $f->company ),
				'tax_id'             => trim( (string) $f->pib ),
				'reg_number'         => trim( (string) $f->mb ),
				'address'            => (string) $f->address,
				'city'               => (string) $f->city,
				'country'            => 'RS',
				'email'              => (string) $f->email,
				'subscription_until' => fc_uvoz_datum( $f->licence ),
				'legacy_id'          => (int) $f->id,
			)
		);
		if ( ! $company_id ) {
			$out['upozorenja'][] = sprintf( 'Firma #%d (%s) nije upisana.', $f->id, $f->company );
			continue;
		}
		++$out['preneto'];

		$owner = 0;
		foreach ( $korisnici[ (int) $f->id ] ?? array() as $u ) {
			if ( 1 === (int) $u->role ) {
				continue; // Administrator starog sistema – ne prenosi se kao član firme.
			}
			$user_id = fc_uvoz_korisnik( $u, $out['upozorenja'] );
			if ( ! $user_id || fc_get_member( $user_id ) ) {
				continue;
			}
			$role = ( ! $owner && 3 !== (int) $u->role ) ? 'owner' : 'employee';
			fc_add_member( $user_id, $company_id, $role, array( 'phone' => (string) $u->phone ) );
			if ( 'owner' === $role ) {
				$owner = $user_id;
			}
		}
		// Ako nema korisnika uloge 2, prvi zaposleni postaje vlasnik.
		if ( ! $owner ) {
			$prvi = $wpdb->get_var( $wpdb->prepare( 'SELECT user_id FROM ' . fc_table( 'members' ) . ' WHERE company_id = %d ORDER BY user_id LIMIT 1', $company_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
			if ( $prvi ) {
				$owner = (int) $prvi;
				fc_update_member( $owner, array( 'member_role' => 'owner' ) );
			}
		}
		if ( $owner ) {
			fc_update_company( $company_id, array( 'owner_user_id' => $owner ) );
		}
	}
	return $out;
}

/**
 * Pravi (ili pronalazi) WP korisnika za starog korisnika. Lozinka: stari MD5 hash.
 *
 * @param object $u          Red iz dp_users.
 * @param array  $upozorenja Lista upozorenja (po referenci).
 * @return int User ID ili 0.
 */
function fc_uvoz_korisnik( $u, &$upozorenja ) {
	global $wpdb;
	$email = sanitize_email( trim( (string) $u->email ) );
	if ( ! is_email( $email ) ) {
		$upozorenja[] = sprintf( 'Korisnik #%d: neispravan email "%s" – preskočen.', $u->id, $u->email );
		return 0;
	}

	$postojeci = email_exists( $email );
	if ( $postojeci ) {
		update_user_meta( $postojeci, 'fc_legacy_user_id', (int) $u->id );
		return (int) $postojeci;
	}

	$ime     = trim( (string) $u->name );
	$delovi  = preg_split( '/\s+/', $ime, 2 );
	$user_id = wp_insert_user(
		array(
			'user_login'   => $email,
			'user_email'   => $email,
			'user_pass'    => wp_generate_password( 24 ),
			'display_name' => $ime ? $ime : $email,
			'first_name'   => $delovi[0] ?? '',
			'last_name'    => $delovi[1] ?? '',
			'role'         => 'fc_member',
		)
	);
	if ( is_wp_error( $user_id ) ) {
		$upozorenja[] = sprintf( 'Korisnik #%d (%s): %s', $u->id, $email, $user_id->get_error_message() );
		return 0;
	}

	// Stara lozinka je MD5 (32 hex znaka) – WordPress je prihvata i pri prvoj prijavi pravi novi hash.
	if ( preg_match( '/^[a-f0-9]{32}$/i', (string) $u->password ) ) {
		$wpdb->update( $wpdb->users, array( 'user_pass' => strtolower( $u->password ) ), array( 'ID' => $user_id ) );
		clean_user_cache( $user_id );
	}
	update_user_meta( $user_id, 'fc_legacy_user_id', (int) $u->id );
	update_user_meta( $user_id, 'fc_created_by_migration', 1 ); // Za poništavanje migracije.
	return (int) $user_id;
}

/**
 * Korak UTOVARI: dp_cargo + dodatna mesta, zahtevi, pregledi → CPT fc_load + fc_listing_loads.
 *
 * @param wpdb $src   Stara baza.
 * @param int  $od_id Poslednji obrađeni ID.
 * @param int  $limit Paket.
 * @return array
 */
function fc_uvoz_korak_utovari( $src, $od_id, $limit ) {
	$od   = fc_uvoz_izvor()['od'];
	$sql  = 'SELECT * FROM dp_cargo WHERE id > %d AND deleted = 0' . ( fc_clean_date( $od ) ? $src->prepare( ' AND datefrom >= %s', $od ) : '' ) . ' ORDER BY id LIMIT %d';
	$rows = $src->get_results( $src->prepare( $sql, $od_id, $limit ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	$out  = array( 'obradjeno' => count( $rows ), 'preneto' => 0, 'upozorenja' => array(), 'poslednji_id' => $od_id, 'gotovo' => count( $rows ) < $limit );
	if ( ! $rows ) {
		return $out;
	}

	$ids      = array_map( 'intval', wp_list_pluck( $rows, 'id' ) );
	$in       = fc_sql_in( $ids, '%d' );
	$vec      = fc_uvoz_vec_preneto( 'load', $ids );
	$mapa     = fc_uvoz_mapa_korisnika( wp_list_pluck( $rows, 'user' ) );
	$vozila   = fc_uvoz_lookup_mapa( 'vehicle_type' );
	$nadgr    = fc_uvoz_lookup_mapa( 'trailer_type' );
	$tipovi   = array();
	$trejleri = array();
	$stanice  = array();
	$pregledi = array();
	foreach ( $src->get_results( "SELECT cargo, type FROM dp_cargo_type WHERE cargo IN $in" ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL
		$tipovi[ (int) $r->cargo ][] = (int) $r->type;
	}
	foreach ( $src->get_results( "SELECT cargo, trailer FROM dp_cargo_trailer WHERE cargo IN $in" ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL
		$trejleri[ (int) $r->cargo ][] = (int) $r->trailer;
	}
	foreach ( $src->get_results( "SELECT * FROM dp_cargo_additional WHERE cargo IN $in ORDER BY id" ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL
		$stanice[ (int) $r->cargo ][] = $r;
	}
	foreach ( $src->get_results( "SELECT typeid, no FROM dp_views WHERE type = 1 AND typeid IN $in" ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL
		$pregledi[ (int) $r->typeid ] = (int) $r->no;
	}

	foreach ( $rows as $c ) {
		$out['poslednji_id'] = (int) $c->id;
		$company_id          = $mapa['firme'][ (int) $c->user ] ?? 0;
		$from_date           = fc_uvoz_datum( $c->datefrom );
		if ( isset( $vec[ (int) $c->id ] ) || ! $company_id || ! $from_date ) {
			continue; // Već preneto, oglas obrisane firme ili bez datuma.
		}
		$from_plus = fc_uvoz_datum( $c->datefromPlus );
		$to_date   = fc_uvoz_datum( $c->dateto );
		$to_plus   = fc_uvoz_datum( $c->datetoPlus );
		$from_to   = ( $from_plus && $from_plus > $from_date ) ? $from_plus : null;

		// Dodatna mesta (stari sajt nije čuvao državu – uzima se država glavnog utovara/istovara).
		$stops = array();
		foreach ( $stanice[ (int) $c->id ] ?? array() as $s ) {
			$pickup  = 1 === (int) $s->type;
			$stops[] = array(
				'stop_type' => $pickup ? 'pickup' : 'delivery',
				'country'   => fc_uvoz_drzava( $pickup ? $c->countryfrom : $c->countryto ),
				'city'      => mb_substr( trim( (string) $s->name ), 0, 100 ),
				'zip'       => mb_substr( (string) $s->zip, 0, 20 ),
				'date_from' => fc_uvoz_datum( $s->datefrom ),
				'date_to'   => fc_uvoz_datum( $s->dateto ),
			);
		}
		// Zahtevi: nove veze (dp_cargo_type/trailer) ili stare kolone vehicletype/trailer.
		$v = $tipovi[ (int) $c->id ] ?? ( $c->vehicletype ? array( (int) $c->vehicletype ) : array() );
		$t = $trejleri[ (int) $c->id ] ?? ( $c->trailer ? array( (int) $c->trailer ) : array() );

		fc_uvoz_upisi_oglas(
			'load',
			array(
				'from_country' => fc_uvoz_drzava( $c->countryfrom ),
				'from_city'    => mb_substr( trim( (string) $c->locationfrom ), 0, 100 ),
				'from_zip'     => mb_substr( (string) $c->zipfrom, 0, 20 ),
				'from_date'    => $from_date,
				'from_date_to' => $from_to,
				'to_country'   => fc_uvoz_drzava( $c->countryto ),
				'to_city'      => mb_substr( trim( (string) $c->locationto ), 0, 100 ),
				'to_zip'       => mb_substr( (string) $c->zipto, 0, 20 ),
				'to_date'      => $to_date,
				'to_date_to'   => ( $to_plus && $to_date && $to_plus > $to_date ) ? $to_plus : null,
				'active_until' => $from_to ? $from_to : $from_date,
				'distance_km'  => (int) preg_replace( '/\D/', '', (string) $c->distance ),
				'weight_t'     => (float) $c->weight,
				'length_m'     => (float) $c->length,
				'height_m'     => (float) $c->height,
				'price'        => (float) $c->price,
				'currency'     => 'EUR',
				'description'  => (string) $c->description,
				'contact_pref' => min( 2, max( 0, (int) $c->contact ) ),
				'stops'        => $stops,
			),
			array(
				'company_id' => $company_id,
				'user_id'    => $mapa['users'][ (int) $c->user ] ?? 0,
				'code'       => substr( (string) $c->code, 0, 12 ),
				'post_date'  => $c->created ? $c->created : current_time( 'mysql' ),
				'legacy_id'  => (int) $c->id,
				'views'      => $pregledi[ (int) $c->id ] ?? 0,
				'multi'      => array(
					'vehicle_req' => array_values( array_filter( array_map( static fn( $x ) => $vozila[ $x ] ?? 0, array_unique( $v ) ) ) ),
					'trailer_req' => array_values( array_filter( array_map( static fn( $x ) => $nadgr[ $x ] ?? 0, array_unique( $t ) ) ) ),
				),
			),
			$out
		);
	}
	return $out;
}

/**
 * Korak KAMIONI: dp_trucks → CPT fc_truck + fc_listing_trucks.
 *
 * @param wpdb $src   Stara baza.
 * @param int  $od_id Poslednji obrađeni ID.
 * @param int  $limit Paket.
 * @return array
 */
function fc_uvoz_korak_kamioni( $src, $od_id, $limit ) {
	$od   = fc_uvoz_izvor()['od'];
	$sql  = 'SELECT * FROM dp_trucks WHERE id > %d AND deleted = 0' . ( fc_clean_date( $od ) ? $src->prepare( ' AND datefrom >= %s', $od ) : '' ) . ' ORDER BY id LIMIT %d';
	$rows = $src->get_results( $src->prepare( $sql, $od_id, $limit ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	$out  = array( 'obradjeno' => count( $rows ), 'preneto' => 0, 'upozorenja' => array(), 'poslednji_id' => $od_id, 'gotovo' => count( $rows ) < $limit );
	if ( ! $rows ) {
		return $out;
	}
	$ids      = array_map( 'intval', wp_list_pluck( $rows, 'id' ) );
	$vec      = fc_uvoz_vec_preneto( 'truck', $ids );
	$mapa     = fc_uvoz_mapa_korisnika( wp_list_pluck( $rows, 'user' ) );
	$vozila   = fc_uvoz_lookup_mapa( 'vehicle_type' );
	$nadgr    = fc_uvoz_lookup_mapa( 'trailer_type' );
	$pregledi = array();
	foreach ( $src->get_results( 'SELECT typeid, no FROM dp_views WHERE type = 2 AND typeid IN ' . fc_sql_in( $ids, '%d' ) ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL
		$pregledi[ (int) $r->typeid ] = (int) $r->no;
	}

	foreach ( $rows as $t ) {
		$out['poslednji_id'] = (int) $t->id;
		$company_id          = $mapa['firme'][ (int) $t->user ] ?? 0;
		$date                = fc_uvoz_datum( $t->datefrom );
		if ( isset( $vec[ (int) $t->id ] ) || ! $company_id || ! $date ) {
			continue;
		}
		fc_uvoz_upisi_oglas(
			'truck',
			array(
				'vehicle_type_id' => $vozila[ (int) $t->vehicletype ] ?? 0,
				'trailer_type_id' => $nadgr[ (int) $t->trailer ] ?? 0,
				'from_country'    => fc_uvoz_drzava( $t->countryfrom ),
				'from_city'       => mb_substr( trim( (string) $t->locationfrom ), 0, 100 ),
				'from_zip'        => mb_substr( (string) $t->zipfrom, 0, 20 ),
				'to_country'      => fc_uvoz_drzava( $t->countryto ),
				'to_city'         => mb_substr( trim( (string) $t->locationto ), 0, 100 ),
				'to_zip'          => mb_substr( (string) $t->zipto, 0, 20 ),
				'date_from'       => $date,
				'active_until'    => $date,
				'distance_km'     => (int) preg_replace( '/\D/', '', (string) $t->distance ),
				'weight_t'        => (float) $t->weight,
				'length_m'        => (float) $t->length,
				'height_m'        => (float) $t->height,
				'description'     => (string) $t->description,
				'contact_pref'    => min( 2, max( 0, (int) $t->contact ) ),
			),
			array(
				'company_id' => $company_id,
				'user_id'    => $mapa['users'][ (int) $t->user ] ?? 0,
				'code'       => substr( (string) $t->code, 0, 12 ),
				'post_date'  => $t->created ? $t->created : current_time( 'mysql' ),
				'legacy_id'  => (int) $t->id,
				'views'      => $pregledi[ (int) $t->id ] ?? 0,
			),
			$out
		);
	}
	return $out;
}

/**
 * Korak SKLADIŠTA: dp_warehouses → CPT fc_warehouse + fc_listing_warehouses.
 *
 * @param wpdb $src   Stara baza.
 * @param int  $od_id Poslednji obrađeni ID.
 * @param int  $limit Paket.
 * @return array
 */
function fc_uvoz_korak_skladista( $src, $od_id, $limit ) {
	$rows = $src->get_results( $src->prepare( 'SELECT * FROM dp_warehouses WHERE id > %d AND deleted = 0 ORDER BY id LIMIT %d', $od_id, $limit ) );
	$out  = array( 'obradjeno' => count( $rows ), 'preneto' => 0, 'upozorenja' => array(), 'poslednji_id' => $od_id, 'gotovo' => count( $rows ) < $limit );
	if ( ! $rows ) {
		return $out;
	}
	$vec    = fc_uvoz_vec_preneto( 'warehouse', wp_list_pluck( $rows, 'id' ) );
	$mapa   = fc_uvoz_mapa_korisnika( wp_list_pluck( $rows, 'user' ) );
	$tipovi = fc_uvoz_lookup_mapa( 'warehouse_type' );

	foreach ( $rows as $w ) {
		$out['poslednji_id'] = (int) $w->id;
		$company_id          = $mapa['firme'][ (int) $w->user ] ?? 0;
		if ( isset( $vec[ (int) $w->id ] ) || ! $company_id ) {
			continue;
		}
		fc_uvoz_upisi_oglas(
			'warehouse',
			array(
				'warehouse_type_id' => $tipovi[ (int) $w->warehousetype ] ?? 0,
				'country'           => fc_uvoz_drzava( $w->countryfrom ),
				'city'              => mb_substr( trim( (string) $w->locationfrom ), 0, 100 ),
				'zip'               => mb_substr( (string) $w->zipfrom, 0, 20 ),
				'size_m2'           => (int) preg_replace( '/\D/', '', (string) $w->size ),
				'price'             => (float) $w->price,
				'currency'          => 'EUR',
				'date_from'         => fc_uvoz_datum( $w->datefrom ) ? fc_uvoz_datum( $w->datefrom ) : wp_date( 'Y-m-d' ),
				'description'       => (string) $w->description,
				'contact_pref'      => min( 2, max( 0, (int) $w->contact ) ),
			),
			array(
				'company_id' => $company_id,
				'user_id'    => $mapa['users'][ (int) $w->user ] ?? 0,
				'code'       => substr( (string) $w->code, 0, 12 ),
				'post_date'  => $w->created ? $w->created : current_time( 'mysql' ),
				'legacy_id'  => (int) $w->id,
			),
			$out
		);
	}
	return $out;
}

/**
 * Korak POSTMETA (v1.1 → v1.2): oglasi koje je tema v1.1 čuvala u wp_postmeta (_fc_*) prepisuju se
 * u ravne tabele. Post (naslov, URL, datum, autor) ostaje isti – menja se samo gde stoje polja.
 * Ne treba stara baza. Postmeta ostaje netaknuta (može se obrisati kasnije).
 *
 * @param mixed $src   Ne koristi se.
 * @param int   $od_id Poslednji obrađeni post ID.
 * @param int   $limit Paket.
 * @return array
 */
function fc_uvoz_korak_postmeta( $src, $od_id, $limit ) {
	global $wpdb;
	$types = fc_sql_in( fc_listing_post_types() );
	$ids   = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN $types AND ID > %d ORDER BY ID LIMIT %d", $od_id, $limit ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	$out   = array( 'obradjeno' => count( $ids ), 'preneto' => 0, 'upozorenja' => array(), 'poslednji_id' => $od_id, 'gotovo' => count( $ids ) < $limit );

	foreach ( $ids as $id ) {
		$id                  = (int) $id;
		$out['poslednji_id'] = $id;
		$kind                = fc_listing_kind_by_post_type( get_post_type( $id ) );
		$table               = fc_listing_table( $kind );
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM $table WHERE post_id = %d", $id ) ) ) { // phpcs:ignore WordPress.DB.PreparedSQL
			continue; // Već preneto.
		}
		$meta = get_post_meta( $id );
		$red  = array( 'post_id' => $id );
		foreach ( fc_listing_columns( $kind ) as $col ) {
			if ( isset( $meta[ '_fc_' . $col ][0] ) ) {
				$red[ $col ] = maybe_unserialize( $meta[ '_fc_' . $col ][0] );
				if ( '' === $red[ $col ] && preg_match( '/date|until|_at$/', $col ) ) {
					$red[ $col ] = null;
				}
			}
		}
		if ( ! $wpdb->insert( $table, $red ) ) {
			$out['upozorenja'][] = sprintf( 'Oglas #%d: %s', $id, $wpdb->last_error );
			continue;
		}
		if ( 'load' === $kind ) {
			foreach ( fc_listing_multi_meta() as $polje => $req_kind ) {
				foreach ( array_unique( array_map( 'intval', (array) ( $meta[ '_fc_' . $polje ] ?? array() ) ) ) as $lookup_id ) {
					if ( $lookup_id ) {
						$wpdb->replace( fc_table( 'listing_requirements' ), array( 'post_id' => $id, 'kind' => $req_kind, 'lookup_id' => $lookup_id ) );
					}
				}
			}
			foreach ( array_values( (array) maybe_unserialize( $meta['_fc_stops'][0] ?? '' ) ) as $i => $s ) {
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
						'sort'      => $i,
					)
				);
			}
		}
		++$out['preneto'];
	}
	return $out;
}

/**
 * Broj oglasa (CPT) bez reda u ravnoj tabeli – za obaveštenje u adminu posle nadogradnje na v1.2.
 *
 * @return int
 */
function fc_uvoz_neprenet_postmeta() {
	global $wpdb;
	$ukupno = 0;
	foreach ( fc_listing_kinds() as $kind => $k ) {
		$ukupno += (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->posts} p LEFT JOIN " . fc_listing_table( $kind ) . " l ON l.post_id = p.ID WHERE p.post_type = %s AND p.post_status <> 'auto-draft' AND l.post_id IS NULL", // phpcs:ignore WordPress.DB.PreparedSQL
				$k['post_type']
			)
		);
	}
	return $ukupno;
}

/**
 * Poništava migraciju: briše sve prenete oglase (legacy_id), firme (legacy_id) i korisnike
 * koje je napravila migracija (user meta fc_created_by_migration). Postojeći korisnici ostaju.
 *
 * @return string Izveštaj.
 */
function fc_uvoz_ponisti_migraciju() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/user.php';
	if ( ! defined( 'FC_IMPORTING' ) ) {
		define( 'FC_IMPORTING', true );
	}
	$oglasi = 0;
	foreach ( array_keys( fc_listing_kinds() ) as $kind ) {
		foreach ( $wpdb->get_col( 'SELECT post_id FROM ' . fc_listing_table( $kind ) . ' WHERE legacy_id > 0' ) as $id ) { // phpcs:ignore WordPress.DB.PreparedSQL
			wp_delete_post( (int) $id, true );
			++$oglasi;
		}
	}
	$firme = $wpdb->get_col( 'SELECT id FROM ' . fc_table( 'companies' ) . ' WHERE legacy_id > 0' ); // phpcs:ignore WordPress.DB.PreparedSQL
	foreach ( $firme as $id ) {
		$wpdb->delete( fc_table( 'members' ), array( 'company_id' => (int) $id ) );
		$wpdb->delete( fc_table( 'companies' ), array( 'id' => (int) $id ) );
	}
	$korisnici = $wpdb->get_col( "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = 'fc_created_by_migration'" );
	foreach ( $korisnici as $id ) {
		wp_delete_user( (int) $id );
	}
	$wpdb->query( "DELETE FROM {$wpdb->usermeta} WHERE meta_key = 'fc_legacy_user_id'" );
	delete_option( 'fc_uvoz_stanje' );
	return sprintf( 'Poništeno: %d oglasa, %d firmi, %d korisnika (poštanski brojevi ostaju).', $oglasi, count( $firme ), count( $korisnici ) );
}

/**
 * Korak PTT: dp_postal → fc_postal_codes (višeredni INSERT po paketu).
 *
 * @param wpdb $src   Stara baza.
 * @param int  $od_id Poslednji obrađeni ID.
 * @param int  $limit Paket.
 * @return array
 */
function fc_uvoz_korak_ptt( $src, $od_id, $limit ) {
	global $wpdb;
	$rows = $src->get_results( $src->prepare( 'SELECT id, country, code, city FROM dp_postal WHERE id > %d ORDER BY id LIMIT %d', $od_id, $limit ) );
	$out  = array( 'obradjeno' => count( $rows ), 'preneto' => 0, 'upozorenja' => array(), 'poslednji_id' => $od_id, 'gotovo' => count( $rows ) < $limit );
	if ( ! $rows ) {
		return $out;
	}
	foreach ( array_chunk( $rows, 1000 ) as $deo ) {
		$vrednosti = array();
		foreach ( $deo as $r ) {
			$out['poslednji_id'] = (int) $r->id;
			$drzava              = fc_uvoz_drzava( $r->country );
			if ( '' === $drzava || '' === trim( (string) $r->city ) ) {
				continue;
			}
			$vrednosti[] = $wpdb->prepare( '(%s,%s,%s)', $drzava, mb_substr( (string) $r->code, 0, 20 ), mb_substr( trim( (string) $r->city ), 0, 100 ) );
		}
		if ( $vrednosti ) {
			$wpdb->query( 'INSERT INTO ' . fc_table( 'postal_codes' ) . ' (country, code, city) VALUES ' . implode( ',', $vrednosti ) ); // phpcs:ignore WordPress.DB.PreparedSQL
			$out['preneto'] += count( $vrednosti );
		}
	}
	return $out;
}

/*
 * ------------------------------------------------------------------
 * Test podaci (CSV / JSON) sa oznakom uvoza
 * ------------------------------------------------------------------
 */

/**
 * Tipovi za test uvoz: tip => [ naziv, tabela ].
 *
 * @return array
 */
function fc_uvoz_test_tipovi() {
	return array(
		'company'   => array( __( 'Firme', 'fluxiocargo' ), 'companies' ),
		'load'      => array( __( 'Utovari', 'fluxiocargo' ), 'loads' ),
		'truck'     => array( __( 'Slobodni kamioni', 'fluxiocargo' ), 'trucks' ),
		'warehouse' => array( __( 'Skladišta', 'fluxiocargo' ), 'warehouses' ),
		'service'   => array( __( 'Ostale usluge', 'fluxiocargo' ), 'services' ),
	);
}

/**
 * Uvoz redova (CSV/JSON već pretvoren u niz nizova).
 *
 * Kolone su iste kao polja formi (vidi docs/UVOZ-PODATAKA.md), plus:
 *   firma_pib   – PIB firme kojoj oglas pripada (prazno = prva firma u bazi)
 *   vehicle_types / trailer_types – nazivi iz šifarnika odvojeni sa | (npr. "Šleper|Prikoličar")
 *
 * @param string $tip    company|load|truck|warehouse.
 * @param array  $redovi Redovi (asocijativni nizovi).
 * @param string $oznaka Oznaka uvoza (za brisanje).
 * @return array [ 'uvezeno' => N, 'greske' => [] ]
 */
function fc_uvoz( $tip, $redovi, $oznaka = 'test' ) {
	global $wpdb;
	$tipovi = fc_uvoz_test_tipovi();
	$out    = array( 'uvezeno' => 0, 'greske' => array() );
	if ( ! isset( $tipovi[ $tip ] ) ) {
		$out['greske'][] = __( 'Nepoznat tip.', 'fluxiocargo' );
		return $out;
	}
	if ( ! defined( 'FC_IMPORTING' ) ) {
		define( 'FC_IMPORTING', true );
	}
	$oznaka = substr( sanitize_key( $oznaka ), 0, 30 );

	foreach ( array_values( $redovi ) as $i => $red ) {
		$red = array_map( static fn( $v ) => is_string( $v ) ? trim( $v ) : $v, (array) $red );

		if ( 'company' === $tip ) {
			$id = fc_create_company( $red );
		} else {
			$firma = ! empty( $red['firma_pib'] ) ? fc_find_company_by_tax_id( $red['firma_pib'] ) : null;
			if ( ! $firma ) {
				$firma = $wpdb->get_row( 'SELECT * FROM ' . fc_table( 'companies' ) . ' ORDER BY id LIMIT 1' ); // phpcs:ignore WordPress.DB.PreparedSQL
			}
			if ( ! $firma ) {
				$out['greske'][] = __( 'U bazi nema nijedne firme – prvo uvezite firme.', 'fluxiocargo' );
				break;
			}
			$red['company_id'] = $firma->id;
			$red['user_id']    = $firma->owner_user_id;
			foreach ( array( 'vehicle_types' => 'vehicle_type', 'trailer_types' => 'trailer_type' ) as $kolona => $grupa ) {
				if ( isset( $red[ $kolona ] ) && ! is_array( $red[ $kolona ] ) ) {
					$red[ $kolona ] = fc_uvoz_lookup_po_nazivu( $grupa, explode( '|', (string) $red[ $kolona ] ) );
				}
			}
			foreach ( array( 'vehicle_type_id' => 'vehicle_type', 'trailer_type_id' => 'trailer_type', 'warehouse_type_id' => 'warehouse_type' ) as $kolona => $grupa ) {
				if ( isset( $red[ $kolona ] ) && ! is_numeric( $red[ $kolona ] ) ) {
					$red[ $kolona ] = current( fc_uvoz_lookup_po_nazivu( $grupa, array( $red[ $kolona ] ) ) );
				}
			}
			$id = call_user_func( 'fc_save_' . $tip, $red );
		}

		if ( ! $id || is_wp_error( $id ) ) {
			/* translators: %d: red */
			$out['greske'][] = sprintf( __( 'Red %d: nedostaju obavezna polja.', 'fluxiocargo' ), $i + 2 );
			continue;
		}
		if ( 'company' === $tip ) {
			$wpdb->update( fc_table( 'companies' ), array( 'import_tag' => $oznaka ), array( 'id' => $id ) );
		} else {
			fc_listing_update( $id, array( 'import_tag' => $oznaka ) );
		}
		++$out['uvezeno'];
	}
	return $out;
}

/**
 * ID-evi šifarnika po nazivu (sr ili en, bez razlike velikih slova).
 *
 * @param string $grupa  Grupa.
 * @param array  $nazivi Nazivi.
 * @return array
 */
function fc_uvoz_lookup_po_nazivu( $grupa, $nazivi ) {
	$ids    = array();
	$nazivi = array_map( static fn( $n ) => mb_strtolower( trim( $n ) ), $nazivi );
	foreach ( fc_all_lookups() as $row ) {
		if ( $row->group_key === $grupa && ( in_array( mb_strtolower( $row->name ), $nazivi, true ) || in_array( mb_strtolower( $row->name_en ), $nazivi, true ) ) ) {
			$ids[] = (int) $row->id;
		}
	}
	return $ids;
}

/**
 * Čita CSV (separator ; ili , – prepoznaje se sam; prvi red su nazivi kolona).
 *
 * @param string $putanja Fajl.
 * @return array
 */
function fc_uvoz_procitaj_csv( $putanja ) {
	$redovi = array();
	$fh     = fopen( $putanja, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! $fh ) {
		return $redovi;
	}
	$prvi = fgets( $fh );
	$sep  = substr_count( $prvi, ';' ) > substr_count( $prvi, ',' ) ? ';' : ',';
	$prvi = preg_replace( '/^\xEF\xBB\xBF/', '', $prvi );
	$kol  = array_map( 'trim', str_getcsv( trim( $prvi ), $sep ) );
	while ( ( $red = fgetcsv( $fh, 0, $sep ) ) !== false ) {
		if ( array( null ) === $red ) {
			continue;
		}
		$redovi[] = array_combine( $kol, array_pad( array_slice( $red, 0, count( $kol ) ), count( $kol ), '' ) );
	}
	fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	return $redovi;
}

/**
 * Briše sve zapise sa oznakom uvoza (oglasi sa dodatnim mestima/zahtevima, pa firme).
 *
 * @param string $oznaka Oznaka.
 * @return int Broj obrisanih redova.
 */
function fc_uvoz_obrisi( $oznaka ) {
	global $wpdb;
	$oznaka = sanitize_key( $oznaka );
	if ( '' === $oznaka ) {
		return 0;
	}
	$ukupno = 0;
	foreach ( array_keys( fc_listing_kinds() ) as $kind ) {
		foreach ( $wpdb->get_col( $wpdb->prepare( 'SELECT post_id FROM ' . fc_listing_table( $kind ) . ' WHERE import_tag = %s', $oznaka ) ) as $id ) { // phpcs:ignore WordPress.DB.PreparedSQL
			wp_delete_post( (int) $id, true ); // Briše i red u tabeli, zahteve i stanice.
			++$ukupno;
		}
	}
	$ukupno += (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . fc_table( 'companies' ) . ' WHERE import_tag = %s', $oznaka ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	return $ukupno;
}

/**
 * Postojeće oznake uvoza sa brojem zapisa.
 *
 * @return array oznaka => broj
 */
function fc_uvoz_oznake() {
	global $wpdb;
	$out    = array();
	$tabele = array( fc_table( 'companies' ) );
	foreach ( array_keys( fc_listing_kinds() ) as $kind ) {
		$tabele[] = fc_listing_table( $kind );
	}
	foreach ( $tabele as $t ) {
		foreach ( $wpdb->get_results( "SELECT import_tag, COUNT(*) n FROM $t WHERE import_tag <> '' GROUP BY import_tag" ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL
			$out[ $r->import_tag ] = ( $out[ $r->import_tag ] ?? 0 ) + (int) $r->n;
		}
	}
	return $out;
}

/*
 * ------------------------------------------------------------------
 * WP-CLI
 * ------------------------------------------------------------------
 */
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Migracija: wp fc migracija [--korak=<korak>] [--od=<Y-m-d>] [--ispocetka]
	 */
	WP_CLI::add_command(
		'fc migracija',
		function ( $args, $assoc ) {
			if ( ! empty( $assoc['od'] ) ) {
				update_option( 'fc_uvoz_izvor', array_merge( (array) get_option( 'fc_uvoz_izvor', array() ), array( 'od' => $assoc['od'] ) ) );
			}
			if ( ! empty( $assoc['ispocetka'] ) ) {
				delete_option( 'fc_uvoz_stanje' );
			}
			$koraci = ! empty( $assoc['korak'] ) ? array( $assoc['korak'] ) : array_keys( fc_uvoz_koraci() );
			foreach ( $koraci as $korak ) {
				do {
					$r = fc_uvoz_korak( $korak );
					if ( is_wp_error( $r ) ) {
						WP_CLI::error( $r->get_error_message() );
					}
					WP_CLI::log( sprintf( '%s: obrađeno %d, preneto %d, do ID %d', $korak, $r['obradjeno'], $r['preneto'], $r['poslednji_id'] ) );
					foreach ( $r['upozorenja'] as $u ) {
						WP_CLI::warning( $u );
					}
				} while ( ! $r['gotovo'] );
			}
			WP_CLI::success( 'Migracija završena.' );
		}
	);

	/**
	 * Test uvoz: wp fc uvoz <fajl.csv|json> --tip=<load|truck|warehouse|company> [--oznaka=<oznaka>]
	 */
	WP_CLI::add_command(
		'fc uvoz',
		function ( $args, $assoc ) {
			$fajl   = $args[0] ?? '';
			$redovi = str_ends_with( strtolower( $fajl ), '.json' ) ? (array) json_decode( (string) file_get_contents( $fajl ), true ) : fc_uvoz_procitaj_csv( $fajl ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$r      = fc_uvoz( $assoc['tip'] ?? 'load', $redovi, $assoc['oznaka'] ?? 'test' );
			foreach ( $r['greske'] as $g ) {
				WP_CLI::warning( $g );
			}
			WP_CLI::success( sprintf( 'Uvezeno: %d', $r['uvezeno'] ) );
		}
	);

	WP_CLI::add_command(
		'fc ponisti-migraciju',
		function () {
			WP_CLI::success( fc_uvoz_ponisti_migraciju() );
		}
	);

	WP_CLI::add_command(
		'fc obrisi-uvoz',
		function ( $args ) {
			WP_CLI::success( sprintf( 'Obrisano redova: %d', fc_uvoz_obrisi( $args[0] ?? '' ) ) );
		}
	);
}
