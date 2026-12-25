<?php
/**
 * DEMO PODACI za testiranje berze – sveži datumi, sve situacije na jednom mestu.
 *
 * Pokretanje:
 *   - admin:  Berza → Uvoz → "Napravi demo podatke" / "Obriši demo podatke"
 *   - WP-CLI: wp fc demo [--loads=60]      napravi (prethodni demo se prvo briše)
 *             wp fc demo --purge           obriši SVE demo podatke
 *
 * Pravi 7 firmi (svi tipovi naloga i svi statusi pretplate) – jedan korisnik po firmi + zaposleni:
 *   demo-shipper@example.com     Nalogodavac, plaćena pretplata (istorija uplata)
 *   demo-carrier@example.com     Transportna firma, probni period (+ zaposleni demo-dispecer@example.com)
 *   demo-driver@example.com      Vozač sa kamionom, pretplata ističe za 3 dana (baner + podsetnik)
 *   demo-grace@example.com       Prevoznik u 2 gratis dana (crveni baner)
 *   demo-expired@example.com     Istekla pretplata (zaključani detalji, poziv na plaćanje)
 *   demo-blocked@example.com     Blokirana firma
 *   demo-vip@example.com         Posebna pravila: promo 72 h + automatski promo + dozvoljeno preuzimanje
 *   Lozinka svih: Demo12345!
 * + utovari (sa dodatnim mestima i traženim vozilima), slobodni kamioni, skladišta, usluge, vozila,
 *   istaknuti oglasi, prijave (na čekanju, prihvaćena, odbijena) i jedan preuzet (zatvoren) oglas.
 *
 * Oznake: oglasi import_tag = 'demo' (kolona tabele), korisnici user meta _fc_demo,
 * firme email demo-*@example.com. Brisanje briše samo njih. Mejlovi se ne šalju.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Briše demo podatke.
 *
 * @param bool $quiet Bez ispisa.
 */
function fc_demo_purge( $quiet = false ) {
	global $wpdb;
	$posts = array();
	foreach ( array_keys( fc_listing_kinds() ) as $kind ) {
		$posts = array_merge( $posts, $wpdb->get_col( "SELECT post_id FROM " . fc_listing_table( $kind ) . " WHERE import_tag = 'demo'" ) ); // phpcs:ignore
	}
	foreach ( $posts as $id ) {
		wp_delete_post( (int) $id, true );
	}
	$companies = fc_company_ids( array( array( 'key' => '_fc_email', 'value' => 'demo-%@example.com', 'compare' => 'LIKE' ) ), array( 'post_status' => 'any' ) );
	foreach ( $companies as $id ) {
		foreach ( array( 'payments', 'email_log' ) as $t ) {
			$wpdb->delete( fc_table( $t ), array( 'company_id' => (int) $id ) );
		}
		// Vozila, prijave i poslovi firme (CPT-ovi).
		foreach ( array( 'fc_vozilo' => '_fc_company_id', 'fc_prijava' => '_fc_company_id', 'fc_posao' => '_fc_shipper_company_id' ) as $post_type => $kljuc ) {
			foreach ( get_posts( array( 'post_type' => $post_type, 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => $kljuc, 'meta_value' => (int) $id ) ) as $post_id ) { // phpcs:ignore WordPress.DB.SlowDBQuery
				wp_delete_post( $post_id, true );
			}
		}
		wp_delete_post( (int) $id, true );
	}
	$users = $wpdb->get_col( "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = '_fc_demo'" );
	foreach ( $users as $id ) {
		wp_delete_user( (int) $id );
	}
	$poruka = sprintf( 'Obrisano: %d oglasa, %d firmi, %d korisnika.', count( $posts ), count( $companies ), count( $users ) );
	if ( ! $quiet && defined( 'WP_CLI' ) && WP_CLI ) {
		WP_CLI::log( $poruka );
	}
	return $poruka;
}

/**
 * Demo korisnik + firma.
 *
 * @param string $key   Ključ (deo email-a).
 * @param array  $c     Podaci firme.
 * @param string $name  Ime korisnika.
 * @return array [user_id, company_id]
 */
function fc_demo_account( $key, $c, $name ) {
	$email   = 'demo-' . $key . '@example.com';
	$user_id = wp_insert_user(
		array(
			'user_login'   => $email,
			'user_email'   => $email,
			'user_pass'    => 'Demo12345!',
			'display_name' => $name,
			'first_name'   => $name,
			'role'         => 'fc_member',
		)
	);
	update_user_meta( $user_id, '_fc_demo', 1 );
	update_user_meta( $user_id, 'show_admin_bar_front', 'false' );
	$company_id = fc_create_company(
		array_merge(
			array(
				'owner_user_id' => $user_id,
				'country'       => 'RS',
				'email'         => $email,
				'phone'         => '+381 64 ' . wp_rand( 100, 999 ) . ' ' . wp_rand( 1000, 9999 ),
				'tax_id'        => (string) wp_rand( 100000000, 999999999 ),
				'reg_number'    => (string) wp_rand( 10000000, 99999999 ),
			),
			$c
		)
	);
	fc_add_member( $user_id, $company_id, 'owner', array( 'phone' => '+381 63 ' . wp_rand( 100, 999 ) . ' ' . wp_rand( 1000, 9999 ), 'position' => 'Direktor' ) );
	return array( $user_id, $company_id );
}

/**
 * Datum od danas (+/- dana).
 *
 * @param int $days Dana.
 * @return string
 */
function fc_demo_day( $days ) {
	return wp_date( 'Y-m-d', strtotime( ( $days >= 0 ? '+' : '' ) . $days . ' days' ) );
}

/**
 * Nasumičan element.
 *
 * @param array $a Niz.
 * @return mixed
 */
function fc_demo_pick( $a ) {
	return $a[ array_rand( $a ) ];
}

/**
 * Označava oglas kao demo i postavlja vreme objave (unazad do X sati).
 *
 * @param int $id    Oglas.
 * @param int $hours Koliko sati unazad je "objavljen".
 */
function fc_demo_mark( $id, $hours ) {
	global $wpdb;
	if ( is_wp_error( $id ) || ! $id ) {
		return;
	}
	fc_listing_update(
		$id,
		array(
			'import_tag' => 'demo',
			'views'      => wp_rand( 0, 140 ),
		)
	);
	$date = wp_date( 'Y-m-d H:i:s', time() - $hours * HOUR_IN_SECONDS - wp_rand( 0, 3599 ) );
	$wpdb->update( $wpdb->posts, array( 'post_date' => $date, 'post_date_gmt' => get_gmt_from_date( $date ) ), array( 'ID' => $id ) );
	clean_post_cache( $id );
}

/**
 * Pravi demo podatke.
 *
 * @param int $n_loads Broj utovara.
 */
function fc_demo_seed( $n_loads = 60 ) {
	global $wpdb;
	if ( ! defined( 'FC_IMPORTING' ) ) {
		define( 'FC_IMPORTING', true ); // Bez automatskog promo-a i istorije.
	}
	add_filter( 'pre_wp_mail', '__return_true' ); // Bez mejlova.
	require_once ABSPATH . 'wp-admin/includes/user.php';
	fc_demo_purge( true );
	$n_loads = max( 10, (int) $n_loads );
	$out     = array();
	$types = fc_company_types();

	// --- Firme u svim stanjima pretplate.
	$acc = array(
		'shipper' => fc_demo_account( 'shipper', array( 'name' => 'Demo Špedicija d.o.o.', 'type' => 'shipper', 'city' => 'Beograd', 'address' => 'Bulevar Mihajla Pupina 10', 'verified' => 1 ), 'Marko Demo' ),
		'carrier' => fc_demo_account( 'carrier', array( 'name' => 'Demo Trans d.o.o.', 'type' => 'carrier', 'city' => 'Novi Sad', 'address' => 'Industrijska 5', 'subscription_until' => fc_demo_day( 12 ), 'verified' => 1 ), 'Jelena Demo' ),
		'driver'  => fc_demo_account( 'driver', array( 'name' => 'Demo Prevoz - Petar Petrović PR', 'type' => 'driver', 'city' => 'Niš', 'subscription_until' => fc_demo_day( 3 ) ), 'Petar Demo' ),
		'grace'   => fc_demo_account( 'grace', array( 'name' => 'Demo Kasni Plaćanje d.o.o.', 'type' => 'carrier', 'city' => 'Kragujevac', 'subscription_until' => fc_demo_day( -1 ) ), 'Ivan Demo' ),
		'expired' => fc_demo_account( 'expired', array( 'name' => 'Demo Istekla d.o.o.', 'type' => 'shipper', 'city' => 'Subotica', 'subscription_until' => fc_demo_day( -20 ) ), 'Ana Demo' ),
		'blocked' => fc_demo_account( 'blocked', array( 'name' => 'Demo Blokirana d.o.o.', 'type' => 'carrier', 'city' => 'Čačak', 'subscription_until' => fc_demo_day( 30 ), 'blocked' => 1 ), 'Milan Demo' ),
		'vip'     => fc_demo_account( 'vip', array( 'name' => 'Demo VIP Logistika d.o.o.', 'type' => 'carrier', 'city' => 'Beograd', 'subscription_until' => fc_demo_day( 25 ), 'verified' => 1, 'promo_hours' => 72, 'promo_auto' => 1, 'can_claim' => 1 ), 'Nikola Demo' ),
	);

	// Plaćena pretplata (istorija uplata) za nalogodavca i VIP.
	fc_extend_subscription( $acc['shipper'][1], 1, array( 'source' => 'manual', 'amount' => 2500, 'currency' => 'RSD', 'note' => 'Demo uplata' ) );
	fc_extend_subscription( $acc['vip'][1], 1, array( 'source' => 'manual', 'amount' => 2500, 'currency' => 'RSD', 'note' => 'Demo uplata' ) );

	// Zaposleni u transportnoj firmi.
	$emp = wp_insert_user( array( 'user_login' => 'demo-dispecer@example.com', 'user_email' => 'demo-dispecer@example.com', 'user_pass' => 'Demo12345!', 'display_name' => 'Dragana Dispečer', 'role' => 'fc_member' ) );
	update_user_meta( $emp, '_fc_demo', 1 );
	fc_add_member( $emp, $acc['carrier'][1], 'employee', array( 'phone' => '+381 65 111 2233', 'position' => 'Dispečer' ) );

	// --- Šifarnici.
	$vt = array_keys( fc_get_lookups( 'vehicle_type' ) );
	$tt = array_keys( fc_get_lookups( 'trailer_type' ) );
	$wt = array_keys( fc_get_lookups( 'warehouse_type' ) );
	$st = array_keys( fc_get_lookups( 'service_type' ) );

	// --- Vozni park.
	$vehicles = array();
	foreach ( array( 'carrier', 'driver', 'vip' ) as $k ) {
		for ( $i = 0; $i < 2; $i++ ) {
			$vehicles[ $k ][] = fc_save_vehicle(
				array(
					'company_id'      => $acc[ $k ][1],
					'plate'           => fc_demo_pick( array( 'BG', 'NS', 'NI', 'KG' ) ) . '-' . wp_rand( 100, 999 ) . '-' . fc_demo_pick( array( 'AA', 'TR', 'KX', 'ZD' ) ),
					'vehicle_type_id' => fc_demo_pick( $vt ),
					'trailer_type_id' => fc_demo_pick( $tt ),
					'capacity_t'      => fc_demo_pick( array( 3.5, 7.5, 12, 24 ) ),
					'length_m'        => fc_demo_pick( array( 4.2, 7.2, 13.6 ) ),
					'height_m'        => 2.7,
				)
			);
		}
	}

	$places = array(
		array( 'RS', 'Beograd', '11000' ), array( 'RS', 'Novi Sad', '21000' ), array( 'RS', 'Niš', '18000' ), array( 'RS', 'Kragujevac', '34000' ),
		array( 'RS', 'Subotica', '24000' ), array( 'RS', 'Čačak', '32000' ), array( 'HR', 'Zagreb', '10000' ), array( 'BA', 'Sarajevo', '71000' ),
		array( 'HU', 'Budapest', '1051' ), array( 'AT', 'Wien', '1010' ), array( 'DE', 'München', '80331' ), array( 'DE', 'Hamburg', '20095' ),
		array( 'IT', 'Milano', '20121' ), array( 'SI', 'Ljubljana', '1000' ), array( 'PL', 'Warszawa', '00-001' ), array( 'RO', 'Timișoara', '300001' ),
		array( 'BG', 'Sofia', '1000' ), array( 'MK', 'Skopje', '1000' ), array( 'ME', 'Podgorica', '81000' ), array( 'GR', 'Thessaloniki', '546 21' ),
	);
	$goods   = array( 'Paletizovana roba, 33 EUR palete', 'Građevinski materijal', 'Prehrambeni proizvodi, temperaturni režim +2/+6°C', 'Mašine i delovi', 'Rasuti teret - žitarice', 'Nameštaj', 'Tekstil u kutijama', 'Čelični profili', 'ADR roba klase 3', 'Kućni aparati', '' );
	$posters = array( 'shipper', 'shipper', 'shipper', 'carrier', 'vip', 'driver' );
	$loads   = array();

	// --- Utovari.
	for ( $i = 0; $i < $n_loads; $i++ ) {
		$k     = fc_demo_pick( $posters );
		$from  = fc_demo_pick( $places );
		$to    = fc_demo_pick( $places );
		$day   = wp_rand( 0, 10 );
		$stops = array();
		if ( 0 === $i % 5 ) {
			$p       = fc_demo_pick( $places );
			$stops[] = array( 'type' => 'pickup', 'country' => $p[0], 'city' => $p[1], 'zip' => $p[2], 'date_from' => fc_demo_day( $day ) );
		}
		if ( 0 === $i % 7 ) {
			$p       = fc_demo_pick( $places );
			$stops[] = array( 'type' => 'delivery', 'country' => $p[0], 'city' => $p[1], 'zip' => $p[2], 'date_from' => fc_demo_day( $day + 2 ) );
		}
		$id = fc_save_load(
			array(
				'from_country'  => $from[0],
				'from_city'     => $from[1],
				'from_zip'      => $from[2],
				'from_date'     => fc_demo_day( $day ),
				'from_date_to'  => 0 === $i % 3 ? fc_demo_day( $day + 1 ) : '',
				'to_country'    => $to[0],
				'to_city'       => $to[1],
				'to_zip'        => $to[2],
				'to_date'       => fc_demo_day( $day + wp_rand( 1, 3 ) ),
				'weight_t'      => fc_demo_pick( array( 1, 3.5, 7, 12, 20, 24 ) ),
				'length_m'      => fc_demo_pick( array( 2.4, 4.8, 7.2, 13.6 ) ),
				'pallets'       => wp_rand( 0, 33 ),
				'price'         => 0 === $i % 4 ? '' : wp_rand( 15, 250 ) * 10,
				'currency'      => fc_demo_pick( array( 'EUR', 'EUR', 'RSD' ) ),
				'description'   => fc_demo_pick( $goods ),
				'contact_pref'  => fc_demo_pick( array( 0, 0, 1, 2 ) ),
				'allow_claim'   => 0 === $i % 6 ? 0 : 1,
				'vehicle_types' => array_slice( (array) array_rand( array_flip( $vt ), 2 ), 0, wp_rand( 1, 2 ) ),
				'trailer_types' => array_slice( (array) array_rand( array_flip( $tt ), 3 ), 0, wp_rand( 1, 3 ) ),
				'stops'         => $stops,
				'company_id'    => $acc[ $k ][1],
				'user_id'       => $acc[ $k ][0],
			)
		);
		fc_demo_mark( $id, wp_rand( 0, 72 ) );
		$loads[] = array( $id, $k );
	}

	// --- Slobodni kamioni.
	$trucks = array();
	for ( $i = 0; $i < 20; $i++ ) {
		$k        = fc_demo_pick( array( 'carrier', 'driver', 'vip' ) );
		$from     = fc_demo_pick( $places );
		$to       = 0 === $i % 3 ? array( '', '', '' ) : fc_demo_pick( $places );
		$day      = wp_rand( 0, 7 );
		$id       = fc_save_truck(
			array(
				'vehicle_id'   => fc_demo_pick( $vehicles[ $k ] ),
				'from_country' => $from[0],
				'from_city'    => $from[1],
				'from_zip'     => $from[2],
				'to_country'   => $to[0],
				'to_city'      => $to[1],
				'date_from'    => fc_demo_day( $day ),
				'date_to'      => fc_demo_day( $day + wp_rand( 0, 3 ) ),
				'description'  => fc_demo_pick( array( 'Slobodan za povratnu turu.', 'Može i zbirni teret.', 'ADR, pokretni pod.', '' ) ),
				'allow_claim'  => 1,
				'company_id'   => $acc[ $k ][1],
				'user_id'      => $acc[ $k ][0],
			)
		);
		fc_demo_mark( $id, wp_rand( 0, 48 ) );
		$trucks[] = array( $id, $k );
	}

	// --- Skladišta.
	$whs = array();
	foreach ( array( 'Beograd', 'Novi Sad', 'Niš', 'Šimanovci', 'Kragujevac', 'Subotica', 'Pančevo', 'Inđija' ) as $i => $city ) {
		$k     = fc_demo_pick( array( 'shipper', 'vip' ) );
		$id    = fc_save_warehouse(
			array(
				'warehouse_type_id' => fc_demo_pick( $wt ),
				'country'           => 'RS',
				'city'              => $city,
				'address'           => 'Industrijska zona bb',
				'size_m2'           => fc_demo_pick( array( 200, 500, 1200, 3000, 8000 ) ),
				'price'             => 0 === $i % 3 ? '' : fc_demo_pick( array( 3, 4.5, 6 ) ),
				'currency'          => 'EUR',
				'date_from'         => fc_demo_day( wp_rand( 0, 30 ) ),
				'description'       => 'Rampa za kamione, viljuškar, video nadzor 24/7.',
				'allow_claim'       => 1,
				'company_id'        => $acc[ $k ][1],
				'user_id'           => $acc[ $k ][0],
			)
		);
		fc_demo_mark( $id, wp_rand( 0, 200 ) );
		$whs[] = array( $id, $k );
	}

	// --- Usluge.
	$services = array( 'Carinjenje robe - terminal Beograd', 'Međunarodna špedicija EU/CEFTA', 'CMR osiguranje robe u transportu', 'Pretovar i skladištenje paleta', 'Šlep služba 0-24 Koridor 10', 'Iznajmljivanje kombija do 3,5t' );
	foreach ( $services as $i => $headline ) {
		$k  = fc_demo_pick( array( 'shipper', 'vip', 'carrier' ) );
		$id = fc_save_service(
			array(
				'service_type_id' => $st[ $i % count( $st ) ],
				'headline'        => $headline,
				'country'         => 'RS',
				'city'            => fc_demo_pick( array( 'Beograd', 'Novi Sad', 'Niš' ) ),
				'area'            => fc_demo_pick( array( 'cela Srbija', 'Srbija i region', 'EU' ) ),
				'price'           => 0 === $i % 2 ? '' : wp_rand( 20, 150 ),
				'currency'        => 'EUR',
				'description'     => 'Brzo, pouzdano, sa iskustvom od preko 10 godina. Pozovite za ponudu.',
				'allow_claim'     => 0,
				'company_id'      => $acc[ $k ][1],
				'user_id'         => $acc[ $k ][0],
			)
		);
		fc_demo_mark( $id, wp_rand( 0, 300 ) );
	}

	// --- Istaknuti oglasi (promo).
	foreach ( array_slice( $loads, 0, 3 ) as $l ) {
		fc_promote_listing( $l[0], 24 );
	}
	fc_promote_listing( $trucks[0][0], 12 );
	fc_promote_listing( $whs[0][0], 48 );

	// --- Prijave i preuzimanje (kao da su ih poslali drugi korisnici).
	$as = function ( $key ) use ( $acc ) {
		wp_set_current_user( $acc[ $key ][0] );
	};
	$shipper_loads = array_values( array_filter( $loads, fn( $l ) => 'shipper' === $l[1] ) );
	$n_apps        = 0;
	foreach ( array_slice( $shipper_loads, 0, 6 ) as $i => $l ) {
		$row = fc_listing_row( $l[0] );
		$as( 0 === $i % 2 ? 'carrier' : 'driver' );
		$app = fc_create_application( $row, 'apply', array( 'message' => 'Imamo slobodno vozilo u tom terminu. Šleper cerada, 24t.', 'price' => wp_rand( 40, 200 ) * 10, 'currency' => 'EUR' ) );
		++$n_apps;
		if ( 1 === $i ) {
			fc_set_application_status( $app, 'rejected' );
		}
		if ( 2 === $i ) { // Prihvaćena prijava -> oglas zatvoren.
			fc_set_application_status( $app, 'accepted' );
			fc_close_listing( $l[0], fc_get_user_company_id(), 'accepted' );
		}
	}
	// VIP firma ekskluzivno preuzima jedan utovar.
	if ( isset( $shipper_loads[6] ) ) {
		$as( 'vip' );
		$row = fc_listing_row( $shipper_loads[6][0] );
		fc_create_application( $row, 'claim', array() );
		fc_close_listing( $row->id, $acc['vip'][1], 'claim' );
	}
	wp_set_current_user( 0 );

	// --- Izveštaj.
	$out[] = 'Demo podaci su napravljeni. Lozinka svih naloga: Demo12345!';
	$notes = array(
		'shipper' => 'plaćeno, ima prijave na oglase',
		'carrier' => 'probni + zaposleni demo-dispecer@',
		'driver'  => 'ističe za 3 dana',
		'grace'   => 'gratis period',
		'expired' => 'nema pristup detaljima',
		'blocked' => 'blokirana od admina',
		'vip'     => 'promo 72h auto, preuzimanje',
	);
	foreach ( $acc as $k => $a ) {
		$c = fc_get_company( $a[1] );
		$out[] = sprintf( '%-28s %-22s %-18s %s', 'demo-' . $k . '@example.com', mb_substr( $types[ $c->type ], 0, 22 ), $c->blocked ? 'Blokirana' : fc_subscription_status_label( fc_subscription_status( $c ) ), $notes[ $k ] );
	}
	$out[] = sprintf( 'Utovara: %d, kamiona: %d, skladišta: %d, usluga: %d, prijava: %d (+1 preuzimanje), istaknuto: 5', count( $loads ), count( $trucks ), count( $whs ), count( $services ), $n_apps );
	return $out;
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * wp fc demo [--loads=<broj>] [--purge]
	 */
	WP_CLI::add_command(
		'fc demo',
		function ( $args, $assoc ) {
			if ( isset( $assoc['purge'] ) ) {
				require_once ABSPATH . 'wp-admin/includes/user.php';
				WP_CLI::success( fc_demo_purge( true ) );
				return;
			}
			foreach ( fc_demo_seed( $assoc['loads'] ?? 60 ) as $red ) {
				WP_CLI::log( $red );
			}
		}
	);
}
