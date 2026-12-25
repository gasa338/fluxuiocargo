<?php
/**
 * OSVEŽAVANJE TEST PODATAKA – da preneti i demo podaci izgledaju "živo" za testiranje aplikacije.
 *
 * Migrirani oglasi sa starog sajta su iz 2023–2025, pa se ne vide u javnim listama (prikazuju se oglasi
 * do X dana unazad). fc_test_osvezi() (Berza → Uvoz → "Osveži test podatke" ili `wp fc osvezi`):
 *
 *   1. utovari: datum utovara se raspoređuje od juče do +13 dana (po ID-u), istovar/periodi i dodatna mesta
 *      zadržavaju svoj razmak (ograničen na par dana); kamioni od juče do +8 dana; skladišta "slobodna od" skoro
 *   2. vreme objave svih aktivnih oglasa se ravnomerno raspoređuje kroz poslednjih 14 dana (redosled ostaje isti)
 *   3. 6 najnovijih utovara dobija promo (istaknuto 24 h)
 *   4. pretplate: prenete firme dobijaju aktivnu pretplatu (5–50 dana), poneka ističe uskoro ili je u gratis
 *      periodu; demo firme se vraćaju u svoja stanja (aktivna, probna, ističe za 3 dana, gratis, istekla, blokirana, VIP)
 *   5. JSON uvoz: 12 prenetih firmi sa najviše oglasa dobija "odobren uvoz" i external_id TB-{stari ID}
 *   6. stranice usluga: 8 primera usluga špediterskih firmi (demo firme + prenete firme) – samo ako ne postoje
 *   7. poslovi: demo poslovi u svim fazama (ponuda, dodeljeno, nalog, potvrđeno, realizovano) – samo ako ne postoje
 *
 * NE dira: lozinke, korisnike, sadržaj oglasa, prijave, istoriju. Samo za test/razvojnu bazu.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Osvežava datume i stanja test podataka.
 *
 * @return string[] Izveštaj.
 */
function fc_test_osvezi() {
	global $wpdb;
	$out   = array();
	$sada  = current_time( 'mysql' );
	$danas = wp_date( 'Y-m-d' );
	$posts = $wpdb->posts;

	// 1. Utovari (prvo dodatna mesta – računaju se od STAROG datuma utovara).
	$lt = fc_listing_table( 'load' );
	$n  = "DATE_ADD('$danas', INTERVAL CAST(l.post_id % 14 AS SIGNED) - 1 DAY)";
	$wpdb->query( "UPDATE " . fc_table( 'listing_stops' ) . " s INNER JOIN $lt l ON l.post_id = s.post_id SET
		s.date_to   = IF(s.date_to IS NULL, NULL, DATE_ADD($n, INTERVAL LEAST(GREATEST(DATEDIFF(s.date_to, l.from_date), 0), 8) DAY)),
		s.date_from = IF(s.date_from IS NULL, NULL, DATE_ADD($n, INTERVAL LEAST(GREATEST(DATEDIFF(s.date_from, l.from_date), 0), 7) DAY))" ); // phpcs:ignore WordPress.DB.PreparedSQL
	// MySQL ne garantuje redosled dodela u UPDATE sa JOIN-om – zato kolona po kolona (sve se računa od STAROG from_date).
	$jn = "UPDATE $lt l INNER JOIN $posts p ON p.ID = l.post_id AND p.post_status = 'publish' SET ";
	$wpdb->query( $jn . "l.to_date_to = IF(l.to_date_to IS NULL OR l.to_date IS NULL, NULL, DATE_ADD($n, INTERVAL LEAST(GREATEST(DATEDIFF(l.to_date_to, l.from_date), 1), 9) DAY))" ); // phpcs:ignore WordPress.DB.PreparedSQL
	$wpdb->query( $jn . "l.to_date = IF(l.to_date IS NULL, NULL, DATE_ADD($n, INTERVAL LEAST(GREATEST(DATEDIFF(l.to_date, l.from_date), 0), 7) DAY))" ); // phpcs:ignore WordPress.DB.PreparedSQL
	$wpdb->query( $jn . "l.from_date_to = IF(l.from_date_to IS NULL, NULL, DATE_ADD($n, INTERVAL LEAST(GREATEST(DATEDIFF(l.from_date_to, l.from_date), 1), 5) DAY))" ); // phpcs:ignore WordPress.DB.PreparedSQL
	$wpdb->query( $jn . "l.from_date = $n" ); // phpcs:ignore WordPress.DB.PreparedSQL
	$out[] = sprintf( 'Utovari: %d osveženo', $wpdb->query( $jn . 'l.active_until = COALESCE(l.from_date_to, l.from_date)' ) ); // phpcs:ignore WordPress.DB.PreparedSQL

	// Kamioni i skladišta.
	$tt = fc_listing_table( 'truck' );
	$n  = "DATE_ADD('$danas', INTERVAL CAST(l.post_id % 9 AS SIGNED) - 1 DAY)";
	$jn = "UPDATE $tt l INNER JOIN $posts p ON p.ID = l.post_id AND p.post_status = 'publish' SET ";
	$wpdb->query( $jn . "l.date_to = IF(l.date_to IS NULL, NULL, DATE_ADD($n, INTERVAL LEAST(GREATEST(DATEDIFF(l.date_to, l.date_from), 0), 4) DAY))" ); // phpcs:ignore WordPress.DB.PreparedSQL
	$wpdb->query( $jn . "l.date_from = $n" ); // phpcs:ignore WordPress.DB.PreparedSQL
	$out[] = sprintf( 'Kamioni: %d osveženo', $wpdb->query( $jn . 'l.active_until = COALESCE(l.date_to, l.date_from)' ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	$wt    = fc_listing_table( 'warehouse' );
	$out[] = sprintf( 'Skladišta: %d osveženo', $wpdb->query( "UPDATE $wt l INNER JOIN $posts p ON p.ID = l.post_id AND p.post_status = 'publish' SET l.date_from = DATE_SUB('$danas', INTERVAL (l.post_id % 20) DAY)" ) ); // phpcs:ignore WordPress.DB.PreparedSQL

	// Datumi su menjani masovno u INDEKSU (brzo) – ista vrednost se prepisuje u meta polja (izvor podataka).
	$kolone = array(
		$lt => array( 'from_date', 'from_date_to', 'to_date', 'to_date_to', 'active_until' ),
		$tt => array( 'date_from', 'date_to', 'active_until' ),
		$wt => array( 'date_from' ),
	);
	foreach ( $kolone as $tabela => $lista ) {
		foreach ( $lista as $kolona ) {
			$wpdb->query( "UPDATE {$wpdb->postmeta} m INNER JOIN $tabela l ON l.post_id = m.post_id SET m.meta_value = COALESCE(l.$kolona, '') WHERE m.meta_key = '_fc_$kolona'" ); // phpcs:ignore WordPress.DB.PreparedSQL
		}
	}
	$po_oglasu = array();
	foreach ( $wpdb->get_results( 'SELECT * FROM ' . fc_table( 'listing_stops' ) . ' ORDER BY post_id, sort', ARRAY_A ) as $st ) { // phpcs:ignore WordPress.DB.PreparedSQL
		$po_oglasu[ (int) $st['post_id'] ][] = array_intersect_key( $st, array_flip( array( 'stop_type', 'country', 'city', 'zip', 'date_from', 'date_to', 'address', 'lat', 'lng' ) ) );
	}
	foreach ( $po_oglasu as $post_id => $stops ) {
		update_post_meta( $post_id, '_fc_stops', $stops );
	}

	// 2. Vreme objave: ravnomerno kroz 14 dana, najnoviji ostaje najnoviji.
	$tipovi = fc_sql_in( fc_listing_post_types() );
	$broj   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $posts WHERE post_type IN $tipovi AND post_status = 'publish'" ); // phpcs:ignore WordPress.DB.PreparedSQL
	$korak  = max( 1, (int) floor( 14 * 24 * 60 / max( 1, $broj ) ) );
	$gmt    = (int) round( ( strtotime( $sada ) - time() ) / 60 ); // Razlika lokalno – GMT u minutima.
	$wpdb->query( // phpcs:ignore WordPress.DB.PreparedSQL
		"UPDATE $posts p INNER JOIN (
			SELECT ID, ROW_NUMBER() OVER (ORDER BY post_date DESC, ID DESC) AS rn FROM $posts WHERE post_type IN $tipovi AND post_status = 'publish'
		) r ON r.ID = p.ID SET
		p.post_date         = DATE_SUB('$sada', INTERVAL (r.rn - 1) * $korak MINUTE),
		p.post_date_gmt     = DATE_SUB(DATE_SUB('$sada', INTERVAL (r.rn - 1) * $korak MINUTE), INTERVAL $gmt MINUTE),
		p.post_modified     = p.post_date,
		p.post_modified_gmt = p.post_date_gmt"
	);
	$out[] = sprintf( 'Vreme objave: %d oglasa raspoređeno kroz 14 dana', $broj );

	// 3. Promo: 6 najnovijih utovara istaknuto 24 h.
	$ids = $wpdb->get_col( "SELECT l.post_id FROM $lt l INNER JOIN $posts p ON p.ID = l.post_id AND p.post_status = 'publish' ORDER BY p.post_date DESC LIMIT 6" ); // phpcs:ignore WordPress.DB.PreparedSQL
	foreach ( $ids as $id ) {
		fc_listing_update( (int) $id, array( 'promo_until' => time() + DAY_IN_SECONDS ) );
	}
	$out[] = sprintf( 'Promo: %d utovara istaknuto 24 h', count( $ids ) );

	// 4. Pretplate prenetih firmi (meta _fc_subscription_until): aktivne 5–50 dana, svaka 9. ističe za 2 dana, svaka 13. u gratis periodu.
	$prenete = fc_company_ids(
		array(
			array( 'key' => '_fc_legacy_id', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC' ),
			array( 'key' => '_fc_blocked', 'value' => 1, 'compare' => '!=' ),
		),
		array( 'orderby' => 'ID', 'order' => 'ASC' )
	);
	foreach ( $prenete as $i => $id ) {
		$dana = ( $i % 46 ) + 5;
		if ( 0 === $i % 13 ) {
			$dana = -1;
		} elseif ( 0 === $i % 9 ) {
			$dana = 2;
		}
		update_post_meta( $id, '_fc_subscription_until', wp_date( 'Y-m-d', strtotime( ( $dana >= 0 ? '+' : '' ) . $dana . ' days' ) ) );
	}
	$out[] = sprintf( 'Pretplate prenetih firmi: %d (aktivne 5–50 dana, svaka 9. ističe za 2 dana, svaka 13. u gratis periodu)', count( $prenete ) );

	// Demo firme u svojim stanjima.
	$demo = array(
		'demo-shipper@example.com' => 30,
		'demo-carrier@example.com' => 12,
		'demo-driver@example.com'  => 3,
		'demo-grace@example.com'   => -1,
		'demo-expired@example.com' => -20,
		'demo-blocked@example.com' => 30,
		'demo-vip@example.com'     => 25,
	);
	foreach ( $demo as $email => $dana ) {
		foreach ( fc_company_ids( array( array( 'key' => '_fc_email', 'value' => $email ) ) ) as $id ) {
			update_post_meta( $id, '_fc_subscription_until', wp_date( 'Y-m-d', strtotime( ( $dana >= 0 ? '+' : '' ) . $dana . ' days' ) ) );
		}
	}
	$out[] = 'Demo firme: vraćena stanja pretplate (aktivna, probna, ističe za 3 dana, gratis, istekla, blokirana, VIP)';

	// 5. JSON uvoz – 12 prenetih firmi sa najviše utovara dobija "odobren uvoz".
	$top = $wpdb->get_col( "SELECT l.company_id FROM $lt l INNER JOIN $posts p ON p.ID = l.company_id AND p.post_type = 'fc_firma' WHERE l.company_id > 0 GROUP BY l.company_id ORDER BY COUNT(*) DESC LIMIT 12" ); // phpcs:ignore WordPress.DB.PreparedSQL
	foreach ( $top as $id ) {
		update_post_meta( (int) $id, '_fc_import_approved', 1 );
		update_post_meta( (int) $id, '_fc_external_id', 'TB-' . (int) get_post_meta( (int) $id, '_fc_legacy_id', true ) );
	}
	$out[] = sprintf( 'JSON uvoz: %d firmi odobreno (external_id TB-{stari ID})', count( $top ) );

	// 6. Stranice usluga firmi.
	if ( function_exists( 'fc_usluge_primeri_upisi' ) ) {
		$out[] = sprintf( 'Stranice usluga: %d novih primera', fc_usluge_primeri_upisi() );
	}

	// 7. Demo poslovi.
	if ( function_exists( 'fc_job_create' ) ) {
		$out[] = sprintf( 'Poslovi: %d demo poslova', fc_test_poslovi() );
	}

	wp_cache_flush();
	update_option( 'fc_test_osvezeno', $sada, false );
	return $out;
}

/**
 * Demo poslovi između demo firmi (i par prenetih firmi zbog broja saradnji). Bez mejlova.
 * Ponovljivo: ako demo poslovi postoje, ne pravi nove.
 *
 * @return int Broj napravljenih poslova.
 */
function fc_test_poslovi() {
	global $wpdb;
	if ( get_posts( array( 'post_type' => 'fc_posao', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => '_fc_import_tag', 'meta_value' => 'demo' ) ) ) { // phpcs:ignore WordPress.DB.SlowDBQuery
		return 0;
	}
	$id_po   = function ( $mejl ) {
		$ids = fc_company_ids( array( array( 'key' => '_fc_email', 'value' => $mejl ) ) );
		return $ids ? (int) $ids[0] : 0;
	};
	$shipper = $id_po( 'demo-shipper@example.com' );
	$carrier = $id_po( 'demo-carrier@example.com' );
	$driver  = $id_po( 'demo-driver@example.com' );
	$vip     = $id_po( 'demo-vip@example.com' );
	if ( ! $shipper || ! $carrier ) {
		return 0;
	}
	$lt      = fc_listing_table( 'load' );
	$utovari = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT l.post_id FROM $lt l INNER JOIN {$wpdb->posts} p ON p.ID = l.post_id AND p.post_status = 'publish' WHERE l.company_id = %d AND l.claim_company = 0 ORDER BY l.post_id DESC LIMIT 6", $shipper ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	$sada    = current_time( 'mysql' );
	$plan    = array(
		array( 'completed', $carrier ),
		array( 'confirmed', $carrier ),
		array( 'ordered', $carrier ),
		array( 'reserved', $driver ? $driver : $carrier ),
		array( 'offered', $driver ? $driver : $carrier ),
		array( 'completed', $vip ? $vip : $carrier ),
	);
	$n = 0;
	foreach ( $plan as $i => $p ) {
		if ( empty( $utovari[ $i ] ) || ! $p[1] ) {
			continue;
		}
		list( $status, $prevoznik ) = $p;
		$row = fc_listing_row( $utovari[ $i ] );
		$id  = fc_job_create(
			array(
				'post_id'            => $row->id,
				'kind'               => 'load',
				'shipper_company_id' => $shipper,
				'carrier_company_id' => $prevoznik,
				'owner_company_id'   => $shipper,
				'origin'             => 'offered' === $status ? 'offer' : ( $i % 2 ? 'claim' : 'application' ),
				'status'             => $status,
				'price'              => (float) $row->price ? (float) $row->price : 900 + 150 * $i,
				'currency'           => 'EUR',
				'message'            => 'offered' === $status ? 'Hitno – utovar sutra ujutru, potrebna cerada.' : '',
				'import_tag'         => 'demo',
			)
		);
		$job = fc_get_job( $id );
		if ( ! $job ) {
			continue; // Tabela poslova još ne postoji (baza nije nadograđena).
		}
		if ( 'offered' !== $status ) {
			fc_listing_update(
				$row->id,
				array(
					'claim_company' => $prevoznik,
					'claim_type'    => 'claim',
					'claim_at'      => $sada,
				)
			);
		}
		if ( in_array( $status, array( 'ordered', 'confirmed', 'completed' ), true ) ) {
			$nalog = array_merge(
				fc_job_order_defaults( $job ),
				array(
					'utovar_vreme'    => '07:00–10:00',
					'utovar_kontakt'  => 'Magacin, Petar +381 64 111 2222',
					'istovar_kontakt' => 'Prijem robe, +49 89 123 456',
					'dokumenta'       => 'CMR, faktura, otpremnica',
				)
			);
			$nalog['cena']   = $nalog['cena'] ? $nalog['cena'] : fc_format_num( $job->price );
			$nalog['roba']   = ! empty( $nalog['roba'] ) ? $nalog['roba'] : 'Paletizovana roba';
			fc_job_update(
				$id,
				array(
					'order_no'   => fc_job_order_number( $job ),
					'order_data' => $nalog,
					'order_at'   => $sada,
				)
			);
		}
		if ( in_array( $status, array( 'confirmed', 'completed' ), true ) ) {
			fc_job_update(
				$id,
				array(
					'confirm_data' => array(
						'kamion'    => 'NS-' . ( 100 + $i ) . '-TB',
						'prikolica' => 'NS-' . ( 500 + $i ) . '-PR',
						'vozac'     => 'Marko Jovanović',
						'telefon'   => '+381 63 555 1' . $i . '00',
						'dolazak'   => wp_date( 'd.m.Y', strtotime( '+1 day' ) ) . ' 07:00',
						'prihvatam' => '1',
					),
					'confirmed_at' => $sada,
				)
			);
		}
		if ( 'completed' === $status ) {
			fc_job_update( $id, array( 'completed_at' => $sada ) );
		}
		++$n;
	}
	return $n;
}

add_action(
	'admin_post_fc_test_osvezi',
	function () {
		fc_admin_verify( 'fc_test_osvezi' );
		set_transient( 'fc_test_osvezi_izvestaj', fc_test_osvezi(), 300 );
		wp_safe_redirect( admin_url( 'admin.php?page=fc-uvoz&fc_msg=saved#fc-osvezi' ) );
		exit;
	}
);

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'fc osvezi',
		function () {
			foreach ( fc_test_osvezi() as $red ) {
				WP_CLI::log( $red );
			}
			WP_CLI::success( 'Test podaci su osveženi.' );
		}
	);
}
