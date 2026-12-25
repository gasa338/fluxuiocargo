<?php
/**
 * MIGRACIJA v2.0 – prenos podataka iz starih tabela u standardne WordPress strukture (jednom).
 *
 *   wp_fc_lookups          → taksonomije fc_tip_vozila, fc_nadogradnja, fc_tip_skladista, fc_tip_usluge
 *   wp_fc_companies        → CPT fc_firma + post meta (_fc_*)
 *   wp_fc_members          → user meta _fc_firma_id, _fc_uloga, _fc_telefon, _fc_pozicija, _fc_aktivacija
 *   wp_fc_follows          → user meta _fc_prati (jedan red po firmi)
 *   wp_fc_vehicles         → CPT fc_vozilo
 *   wp_fc_applications     → CPT fc_prijava
 *   wp_fc_jobs             → CPT fc_posao (polja naloga i potvrde kao _fc_nalog_* / _fc_potvrda_*)
 *   wp_fc_wa_subscriptions → meta firme _fc_wa_*
 *   tabele oglasa          → post meta _fc_* (tabele ostaju kao INDEKS za pretragu)
 *
 * ID-evi firmi, vozila i prijava se menjaju (postaju ID-evi postova) – sve reference se prepisuju preko mapa.
 * Stare tabele se ne brišu (rezerva); nova instalacija ih ni ne pravi.
 *
 * Pokretanje: automatski posle nadogradnje baze (fc_db_installed) ili `wp fc migracija-cpt`.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Da li tabela postoji.
 *
 * @param string $tabela Ime bez prefiksa (npr. 'companies').
 * @return bool
 */
function fc_migracija_tabela_postoji( $tabela ) {
	global $wpdb;
	return (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', fc_table( $tabela ) ) );
}

/**
 * Pokreće celu migraciju.
 *
 * @return string[] Izveštaj.
 */
function fc_migracija_cpt() {
	global $wpdb;
	if ( get_option( 'fc_cpt_migracija' ) ) {
		return array( 'Migracija je već urađena.' );
	}
	if ( ! defined( 'FC_IMPORTING' ) ) {
		define( 'FC_IMPORTING', true ); // Bez mejlova i istorije tokom prenosa.
	}
	wp_defer_term_counting( true );
	wp_suspend_cache_invalidation( true );
	$out = array();

	/* 1. Šifarnici → taksonomije ------------------------------------------------------------------ */
	$mapa_sifarnik = array();
	if ( fc_migracija_tabela_postoji( 'lookups' ) ) {
		foreach ( $wpdb->get_results( 'SELECT * FROM ' . fc_table( 'lookups' ) . ' ORDER BY group_key, sort, id' ) as $l ) { // phpcs:ignore WordPress.DB.PreparedSQL
			$taksonomija = fc_lookup_taxonomy( $l->group_key );
			if ( ! $taksonomija ) {
				continue;
			}
			$term = term_exists( $l->name, $taksonomija );
			if ( ! $term ) {
				$term = wp_insert_term( $l->name, $taksonomija, array( 'slug' => sanitize_title( remove_accents( $l->name ) ) ) );
			}
			if ( is_wp_error( $term ) ) {
				continue;
			}
			$term_id = (int) $term['term_id'];
			update_term_meta( $term_id, 'fc_naziv_en', $l->name_en );
			update_term_meta( $term_id, 'fc_legacy_id', (int) $l->legacy_id );
			update_term_meta( $term_id, 'fc_redosled', (int) $l->sort );
			$mapa_sifarnik[ (int) $l->id ] = array( $term_id, (int) $term['term_taxonomy_id'] );
		}
		$out[] = 'Šifarnici → taksonomije: ' . count( $mapa_sifarnik );
	}
	$termin = function ( $stari ) use ( $mapa_sifarnik ) {
		return $mapa_sifarnik[ (int) $stari ][0] ?? 0;
	};

	// Kolone indeksa sa ID-em šifarnika → ID terma (jedan UPDATE po vrednosti).
	$kolone = array(
		array( fc_listing_table( 'truck' ), 'vehicle_type_id' ),
		array( fc_listing_table( 'truck' ), 'trailer_type_id' ),
		array( fc_listing_table( 'warehouse' ), 'warehouse_type_id' ),
		array( fc_listing_table( 'service' ), 'service_type_id' ),
		array( fc_table( 'listing_requirements' ), 'lookup_id' ),
	);
	if ( $mapa_sifarnik ) {
		$case = 'CASE %s ';
		foreach ( $mapa_sifarnik as $stari => $novi ) {
			$case .= 'WHEN ' . (int) $stari . ' THEN ' . (int) $novi[0] . ' ';
		}
		$case .= 'ELSE 0 END';
		foreach ( $kolone as $k ) {
			$wpdb->query( "UPDATE {$k[0]} SET {$k[1]} = " . sprintf( $case, $k[1] ) . " WHERE {$k[1]} > 0" ); // phpcs:ignore WordPress.DB.PreparedSQL
		}
		// Veze oglas ↔ termin (term_relationships) iz indeksa.
		$tt = array();
		foreach ( $mapa_sifarnik as $novi ) {
			$tt[ $novi[0] ] = $novi[1];
		}
		$veze = array();
		foreach ( $wpdb->get_results( 'SELECT post_id, lookup_id FROM ' . fc_table( 'listing_requirements' ) ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL
			$veze[] = array( (int) $r->post_id, $tt[ (int) $r->lookup_id ] ?? 0 );
		}
		foreach ( array( array( 'truck', 'vehicle_type_id' ), array( 'truck', 'trailer_type_id' ), array( 'warehouse', 'warehouse_type_id' ), array( 'service', 'service_type_id' ) ) as $k ) {
			foreach ( $wpdb->get_results( "SELECT post_id, {$k[1]} AS t FROM " . fc_listing_table( $k[0] ) . " WHERE {$k[1]} > 0" ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL
				$veze[] = array( (int) $r->post_id, $tt[ (int) $r->t ] ?? 0 );
			}
		}
		foreach ( array_chunk( array_filter( $veze, fn( $v ) => $v[1] > 0 ), 500 ) as $deo ) {
			$wpdb->query( "INSERT IGNORE INTO {$wpdb->term_relationships} (object_id, term_taxonomy_id) VALUES " . implode( ',', array_map( fn( $v ) => '(' . $v[0] . ',' . $v[1] . ')', $deo ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		}
		$out[] = 'Veze oglas–šifarnik: ' . count( $veze );
	}

	/* 2. Firme → CPT fc_firma --------------------------------------------------------------------- */
	$mapa_firme = array();
	if ( fc_migracija_tabela_postoji( 'companies' ) ) {
		$polja = array_keys( fc_firma_polja() );
		foreach ( $wpdb->get_results( 'SELECT * FROM ' . fc_table( 'companies' ) . ' ORDER BY id' ) as $c ) { // phpcs:ignore WordPress.DB.PreparedSQL
			$id = wp_insert_post(
				wp_slash(
					array(
						'post_type'     => 'fc_firma',
						'post_status'   => 'publish',
						'post_title'    => $c->name,
						'post_content'  => (string) $c->description,
						'post_author'   => (int) $c->owner_user_id,
						'post_date'     => $c->created_at,
						'post_modified' => $c->updated_at ? $c->updated_at : $c->created_at,
					)
				)
			);
			if ( ! $id ) {
				continue;
			}
			$mapa_firme[ (int) $c->id ] = (int) $id;
			foreach ( $polja as $kljuc ) {
				$kolona = substr( $kljuc, 4 );
				if ( property_exists( $c, $kolona ) ) {
					update_post_meta( $id, $kljuc, null === $c->$kolona ? '' : $c->$kolona );
				}
			}
		}
		$out[] = 'Firme → fc_firma: ' . count( $mapa_firme );
	}
	$firma = function ( $stari ) use ( $mapa_firme ) {
		return $mapa_firme[ (int) $stari ] ?? 0;
	};

	// Reference na firme u tabelama (indeks oglasa, istorija, mejlovi, uplate, pregledi).
	if ( $mapa_firme ) {
		$case = 'CASE %s ';
		foreach ( $mapa_firme as $stari => $novi ) {
			$case .= 'WHEN ' . (int) $stari . ' THEN ' . (int) $novi . ' ';
		}
		$case .= 'ELSE 0 END';
		$ref = array();
		foreach ( array_keys( fc_listing_kinds() ) as $kind ) {
			$ref[] = array( fc_listing_table( $kind ), 'company_id' );
			$ref[] = array( fc_listing_table( $kind ), 'claim_company' );
		}
		foreach ( array( 'history', 'email_log', 'payments', 'listing_views' ) as $t ) {
			if ( fc_migracija_tabela_postoji( $t ) ) {
				$ref[] = array( fc_table( $t ), 'company_id' );
			}
		}
		foreach ( $ref as $r ) {
			$wpdb->query( "UPDATE {$r[0]} SET {$r[1]} = " . sprintf( $case, $r[1] ) . " WHERE {$r[1]} > 0" ); // phpcs:ignore WordPress.DB.PreparedSQL
		}
	}

	/* 3. Članovi → user meta, praćenje → user meta ------------------------------------------------ */
	if ( fc_migracija_tabela_postoji( 'members' ) ) {
		$n = 0;
		foreach ( $wpdb->get_results( 'SELECT * FROM ' . fc_table( 'members' ) ) as $m ) { // phpcs:ignore WordPress.DB.PreparedSQL
			update_user_meta( $m->user_id, '_fc_firma_id', $firma( $m->company_id ) );
			update_user_meta( $m->user_id, '_fc_uloga', $m->member_role );
			update_user_meta( $m->user_id, '_fc_telefon', $m->phone );
			update_user_meta( $m->user_id, '_fc_pozicija', $m->position );
			update_user_meta( $m->user_id, '_fc_aktivacija', $m->activation_key );
			++$n;
		}
		$out[] = 'Korisnici firmi → user meta: ' . $n;
	}
	if ( fc_migracija_tabela_postoji( 'follows' ) ) {
		foreach ( $wpdb->get_results( 'SELECT * FROM ' . fc_table( 'follows' ) ) as $f ) { // phpcs:ignore WordPress.DB.PreparedSQL
			if ( $firma( $f->company_id ) ) {
				add_user_meta( $f->user_id, '_fc_prati', $firma( $f->company_id ) );
			}
		}
	}

	/* 4. Vozni park → CPT fc_vozilo ---------------------------------------------------------------- */
	$mapa_vozila = array();
	if ( fc_migracija_tabela_postoji( 'vehicles' ) ) {
		foreach ( $wpdb->get_results( 'SELECT * FROM ' . fc_table( 'vehicles' ) ) as $v ) { // phpcs:ignore WordPress.DB.PreparedSQL
			$id = wp_insert_post( wp_slash( array( 'post_type' => 'fc_vozilo', 'post_status' => $v->active ? 'publish' : 'draft', 'post_title' => $v->plate ? $v->plate : 'Vozilo', 'post_date' => $v->created_at ) ) );
			if ( ! $id ) {
				continue;
			}
			$mapa_vozila[ (int) $v->id ] = (int) $id;
			fc_meta_upisi( $id, array( 'company_id' => $firma( $v->company_id ), 'plate' => $v->plate, 'capacity_t' => $v->capacity_t, 'length_m' => $v->length_m, 'height_m' => $v->height_m, 'volume_m3' => $v->volume_m3, 'pallets' => $v->pallets, 'adr' => $v->adr, 'notes' => $v->notes ) );
			wp_set_object_terms( $id, array_filter( array( $termin( $v->vehicle_type_id ) ) ), 'fc_tip_vozila' );
			wp_set_object_terms( $id, array_filter( array( $termin( $v->trailer_type_id ) ) ), 'fc_nadogradnja' );
		}
		foreach ( $mapa_vozila as $stari => $novi ) {
			$wpdb->update( fc_listing_table( 'truck' ), array( 'vehicle_id' => $novi ), array( 'vehicle_id' => $stari ) );
		}
		$out[] = 'Vozila → fc_vozilo: ' . count( $mapa_vozila );
	}

	/* 5. Prijave → CPT fc_prijava ------------------------------------------------------------------ */
	$mapa_prijava = array();
	if ( fc_migracija_tabela_postoji( 'applications' ) ) {
		foreach ( $wpdb->get_results( 'SELECT * FROM ' . fc_table( 'applications' ) . ' ORDER BY id' ) as $a ) { // phpcs:ignore WordPress.DB.PreparedSQL
			$id = wp_insert_post( wp_slash( array( 'post_type' => 'fc_prijava', 'post_status' => 'publish', 'post_parent' => (int) $a->post_id, 'post_author' => (int) $a->user_id, 'post_title' => get_the_title( (int) $a->post_id ), 'post_content' => (string) $a->message, 'post_date' => $a->created_at, 'post_modified' => $a->updated_at ? $a->updated_at : $a->created_at ) ) );
			if ( $id ) {
				$mapa_prijava[ (int) $a->id ] = (int) $id;
				fc_meta_upisi( $id, array( 'kind' => $a->kind, 'owner_company_id' => $firma( $a->owner_company_id ), 'company_id' => $firma( $a->company_id ), 'type' => $a->type, 'price' => $a->price, 'currency' => $a->currency, 'status' => $a->status ) );
			}
		}
		$out[] = 'Prijave → fc_prijava: ' . count( $mapa_prijava );
	}

	/* 6. Poslovi → CPT fc_posao -------------------------------------------------------------------- */
	if ( fc_migracija_tabela_postoji( 'jobs' ) ) {
		$n = 0;
		foreach ( $wpdb->get_results( 'SELECT * FROM ' . fc_table( 'jobs' ) . ' ORDER BY id' ) as $j ) { // phpcs:ignore WordPress.DB.PreparedSQL
			$id = wp_insert_post( wp_slash( array( 'post_type' => 'fc_posao', 'post_status' => 'publish', 'post_parent' => (int) $j->post_id, 'post_author' => (int) $j->created_by, 'post_title' => get_the_title( (int) $j->post_id ), 'post_content' => (string) $j->message, 'post_date' => $j->created_at, 'post_modified' => $j->updated_at ? $j->updated_at : $j->created_at ) ) );
			if ( ! $id ) {
				continue;
			}
			fc_meta_upisi(
				$id,
				array(
					'kind'               => $j->kind,
					'status'             => $j->status,
					'origin'             => $j->origin,
					'shipper_company_id' => $firma( $j->shipper_company_id ),
					'carrier_company_id' => $firma( $j->carrier_company_id ),
					'owner_company_id'   => $firma( $j->owner_company_id ),
					'application_id'     => $mapa_prijava[ (int) $j->application_id ] ?? 0,
					'price'              => $j->price,
					'currency'           => $j->currency,
					'order_no'           => $j->order_no,
					'order_at'           => (string) $j->order_at,
					'order_user_id'      => $j->order_user_id,
					'confirmed_at'       => (string) $j->confirmed_at,
					'confirm_user_id'    => $j->confirm_user_id,
					'completed_at'       => (string) $j->completed_at,
					'cancelled_at'       => (string) $j->cancelled_at,
					'cancelled_by'       => $firma( $j->cancelled_by ),
					'cancel_reason'      => $j->cancel_reason,
					'import_tag'         => $j->import_tag,
				)
			);
			foreach ( (array) json_decode( (string) $j->order_data, true ) as $k => $v ) {
				update_post_meta( $id, '_fc_nalog_' . $k, $v );
			}
			foreach ( (array) json_decode( (string) $j->confirm_data, true ) as $k => $v ) {
				update_post_meta( $id, '_fc_potvrda_' . $k, $v );
			}
			++$n;
		}
		$out[] = 'Poslovi → fc_posao: ' . $n;
	}

	/* 7. WhatsApp pretplate → meta firme ------------------------------------------------------------ */
	if ( fc_migracija_tabela_postoji( 'wa_subscriptions' ) ) {
		foreach ( $wpdb->get_results( 'SELECT * FROM ' . fc_table( 'wa_subscriptions' ) ) as $w ) { // phpcs:ignore WordPress.DB.PreparedSQL
			$c = $firma( $w->company_id );
			if ( ! $c ) {
				continue;
			}
			$filteri = (array) json_decode( (string) $w->filters, true );
			if ( ! empty( $filteri['vehicle'] ) ) {
				$filteri['vehicle'] = array_values( array_filter( array_map( $termin, (array) $filteri['vehicle'] ) ) );
			}
			fc_meta_upisi( $c, array( 'wa_package' => $w->package, 'wa_phone' => $w->phone, 'wa_filters' => wp_json_encode( $filteri ), 'wa_active' => $w->active, 'wa_paid_until' => (string) $w->paid_until, 'wa_last_sent' => (string) $w->last_sent_at, 'wa_last_post' => $w->last_post_id ) );
		}
	}

	/* 8. Oglasi: kolone indeksa → post meta (masovni INSERT … SELECT) ------------------------------- */
	foreach ( fc_listing_kinds() as $kind => $k ) {
		$t      = fc_listing_table( $kind );
		$polja  = fc_listing_meta_polja( $kind );
		$kolone = array_intersect( fc_listing_columns( $kind ), array_map( fn( $kljuc ) => substr( $kljuc, 4 ), array_keys( $polja ) ) );
		// Brišu se stara _fc_ meta polja oglasa (iz v1.1), osim oznake primera usluge.
		$wpdb->query( "DELETE m FROM {$wpdb->postmeta} m INNER JOIN $t l ON l.post_id = m.post_id WHERE m.meta_key LIKE '\\_fc\\_%' AND m.meta_key NOT IN ('_fc_usluga_primer','_fc_stops')" ); // phpcs:ignore WordPress.DB.PreparedSQL
		foreach ( $kolone as $kolona ) {
			$wpdb->query( "INSERT INTO {$wpdb->postmeta} (post_id, meta_key, meta_value) SELECT post_id, '_fc_$kolona', COALESCE($kolona, '') FROM $t" ); // phpcs:ignore WordPress.DB.PreparedSQL
		}
		$out[] = $k['plural'] . ': ' . (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t" ) . ' oglasa × ' . count( $kolone ) . ' meta polja'; // phpcs:ignore WordPress.DB.PreparedSQL
	}
	// Dodatna mesta utovara → _fc_stops.
	$po_oglasu = array();
	foreach ( $wpdb->get_results( 'SELECT * FROM ' . fc_table( 'listing_stops' ) . ' ORDER BY post_id, sort', ARRAY_A ) as $st ) { // phpcs:ignore WordPress.DB.PreparedSQL
		$po_oglasu[ (int) $st['post_id'] ][] = array_intersect_key( $st, array_flip( array( 'stop_type', 'country', 'city', 'zip', 'date_from', 'date_to', 'address', 'lat', 'lng' ) ) );
	}
	foreach ( $po_oglasu as $post_id => $stops ) {
		update_post_meta( $post_id, '_fc_stops', $stops );
	}

	wp_suspend_cache_invalidation( false );
	wp_defer_term_counting( false );
	foreach ( array( 'fc_tip_vozila', 'fc_nadogradnja', 'fc_tip_skladista', 'fc_tip_usluge' ) as $taksonomija ) {
		$tt_ids = get_terms( array( 'taxonomy' => $taksonomija, 'hide_empty' => false, 'fields' => 'tt_ids' ) );
		if ( ! is_wp_error( $tt_ids ) ) {
			wp_update_term_count_now( $tt_ids, $taksonomija );
		}
	}
	// Stara stranica "Profil firme" (/firma/?fc_firma=ID) više ne treba – profil je CPT fc_firma (/firma/{naziv}/).
	$stranice = (array) get_option( 'fc_pages', array() );
	if ( ! empty( $stranice['company_profile'] ) ) {
		wp_trash_post( (int) $stranice['company_profile'] );
		unset( $stranice['company_profile'] );
		update_option( 'fc_pages', $stranice );
	}

	wp_cache_flush();
	update_option( 'fc_cpt_migracija', array( 'vreme' => current_time( 'mysql' ), 'firme' => $mapa_firme ), false );
	$out[] = 'Gotovo. Stare tabele (companies, members, vehicles, applications, jobs, follows, wa_subscriptions, lookups) ostaju kao rezerva.';
	return $out;
}

/**
 * Ponovo gradi INDEKS pretrage iz meta polja (svi oglasi). `wp fc indeks`
 *
 * @return int Broj oglasa.
 */
function fc_indeks_obnovi() {
	$n = 0;
	foreach ( fc_listing_post_types() as $post_type ) {
		$ids = get_posts( array( 'post_type' => $post_type, 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids' ) );
		foreach ( $ids as $id ) {
			fc_listing_index_sync( $id );
			++$n;
		}
	}
	return $n;
}

// Posle nadogradnje baze na 2.0 (CPT-ovi su već registrovani jer se ovo dešava na admin_init).
add_action(
	'fc_db_installed',
	function () {
		if ( ! get_option( 'fc_cpt_migracija' ) && post_type_exists( 'fc_firma' ) ) {
			fc_migracija_cpt();
		}
	},
	5
);

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'fc migracija-cpt',
		function () {
			foreach ( fc_migracija_cpt() as $red ) {
				WP_CLI::log( $red );
			}
		}
	);
	WP_CLI::add_command(
		'fc indeks',
		function () {
			WP_CLI::success( sprintf( 'Indeks obnovljen: %d oglasa', fc_indeks_obnovi() ) );
		}
	);
}
