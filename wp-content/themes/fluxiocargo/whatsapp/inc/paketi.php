<?php
/**
 * PAKETI WhatsApp obaveštenja, pretplate firmi i slanje.
 *
 * Pretplata je u META POLJIMA FIRME (cpt/firma.php): _fc_wa_package (instant|daily|multi), _fc_wa_phone,
 * _fc_wa_filters (JSON: from[], to[], vehicle[]), _fc_wa_active, _fc_wa_paid_until, _fc_wa_last_sent, _fc_wa_last_post.
 *
 * Tok:
 *   1. firma kupi paket → WooCommerce proizvod sa poljem "WhatsApp paket" → plaćeno → paid_until + N meseci
 *   2. instant: nov utovar (fc_listing_saved) koji odgovara ruti → poruka odmah (najviše max_dnevno dnevno)
 *   3. daily/multi: cron svakog sata (fc_wa_cron) – u terminima paketa šalje broj novih utovara za rutu
 *      od prethodnog slanja + link na filtriranu listu utovara
 *   Isteklo (paid_until < danas) ili isključeno = ništa se ne šalje.
 *
 * Hookovi: fc_wa_paketi (filter), fc_wa_package_applied ( $company_id, $package, $until, $order ).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Paketi (podrazumevano + izmene iz Berza → WhatsApp → Paketi).
 *
 * @return array key => [ aktivan, naziv, opis, cena_tekst, product_id, termini (H:i, zarezom), stavke[] ]
 */
function fc_wa_paketi() {
	$podrazumevano = array(
		'instant' => array(
			'aktivan'    => 1,
			'naziv'      => __( 'WhatsApp – odmah', 'fluxiocargo' ),
			'opis'       => __( 'Poruka čim se pojavi utovar za vašu rutu.', 'fluxiocargo' ),
			'cena_tekst' => '1.500 RSD',
			'product_id' => 0,
			'termini'    => '',
			'stavke'     => "Poruka odmah po objavi utovara\nRuta po državama utovara i istovara\nFilter po tipu vozila\nDo 30 poruka dnevno",
		),
		'daily'   => array(
			'aktivan'    => 1,
			'naziv'      => __( 'WhatsApp – dnevni pregled', 'fluxiocargo' ),
			'opis'       => __( 'Jedna poruka dnevno sa brojem novih utovara za rutu.', 'fluxiocargo' ),
			'cena_tekst' => '600 RSD',
			'product_id' => 0,
			'termini'    => '08:00',
			'stavke'     => "Jedna poruka dnevno (08 h)\nBroj novih utovara za rutu\nLink na filtriranu listu\nRuta i tip vozila po izboru",
		),
		'multi'   => array(
			'aktivan'    => 1,
			'naziv'      => __( 'WhatsApp – više puta dnevno', 'fluxiocargo' ),
			'opis'       => __( 'Pregled novih utovara u više termina tokom dana.', 'fluxiocargo' ),
			'cena_tekst' => '1.000 RSD',
			'product_id' => 0,
			'termini'    => '08:00,13:00,18:00',
			'stavke'     => "Tri poruke dnevno (08, 13 i 18 h)\nBroj novih utovara za rutu\nLink na filtriranu listu\nRuta i tip vozila po izboru",
		),
	);
	$sacuvano = (array) get_option( 'fc_wa_paketi', array() );
	$out      = array();
	foreach ( $podrazumevano as $k => $p ) {
		$p             = wp_parse_args( (array) ( $sacuvano[ $k ] ?? array() ), $p );
		$p['stavke']   = array_values( array_filter( array_map( 'trim', explode( "\n", (string) $p['stavke'] ) ) ) );
		$p['termini']  = array_values( array_filter( array_map( 'trim', explode( ',', (string) $p['termini'] ) ), fn( $t ) => preg_match( '/^\d{1,2}:\d{2}$/', $t ) ) );
		$p['key']      = $k;
		// Cena iz WooCommerce proizvoda ako je izabran.
		if ( $p['product_id'] && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( (int) $p['product_id'] );
			if ( $product ) {
				$p['cena_tekst'] = wp_strip_all_tags( wc_price( $product->get_price() ) );
			}
		}
		$out[ $k ] = $p;
	}
	return apply_filters( 'fc_wa_paketi', $out );
}

/**
 * Pretplata firme na obaveštenja (iz meta polja firme) ili null ako firma nema paket.
 *
 * @param int $company_id Firma.
 * @return object|null id, company_id, package, phone, filters, active, paid_until, last_sent_at, last_post_id
 */
function fc_wa_pretplata( $company_id ) {
	$company_id = (int) $company_id;
	$paket      = $company_id ? (string) get_post_meta( $company_id, '_fc_wa_package', true ) : '';
	if ( '' === $paket ) {
		return null;
	}
	return (object) array(
		'id'           => $company_id,
		'company_id'   => $company_id,
		'package'      => $paket,
		'phone'        => (string) get_post_meta( $company_id, '_fc_wa_phone', true ),
		'filters'      => wp_parse_args( (array) json_decode( (string) get_post_meta( $company_id, '_fc_wa_filters', true ), true ), array( 'from' => array(), 'to' => array(), 'vehicle' => array() ) ),
		'active'       => (int) get_post_meta( $company_id, '_fc_wa_active', true ),
		'paid_until'   => (string) get_post_meta( $company_id, '_fc_wa_paid_until', true ),
		'last_sent_at' => (string) get_post_meta( $company_id, '_fc_wa_last_sent', true ),
		'last_post_id' => (int) get_post_meta( $company_id, '_fc_wa_last_post', true ),
	);
}

/**
 * Aktivne plaćene pretplate za pakete.
 *
 * @param string[] $paketi        Paketi (instant, daily, multi).
 * @param int      $osim_firme    Firma koja se preskače (npr. ona koja je objavila oglas).
 * @return object[]
 */
function fc_wa_pretplate( $paketi, $osim_firme = 0 ) {
	$ids = fc_company_ids(
		array(
			array( 'key' => '_fc_wa_package', 'value' => (array) $paketi, 'compare' => 'IN' ),
			array( 'key' => '_fc_wa_active', 'value' => 1 ),
			array( 'key' => '_fc_wa_paid_until', 'value' => wp_date( 'Y-m-d' ), 'compare' => '>=', 'type' => 'DATE' ),
		),
		array( 'post__not_in' => array_filter( array( (int) $osim_firme ) ) )
	);
	return array_values( array_filter( array_map( 'fc_wa_pretplata', $ids ) ) );
}

/**
 * Da li je pretplata plaćena (važi danas).
 *
 * @param object|null $sub Pretplata.
 * @return bool
 */
function fc_wa_placeno( $sub ) {
	return $sub && $sub->paid_until && $sub->paid_until >= wp_date( 'Y-m-d' );
}

/**
 * Upis/izmena pretplate firme.
 *
 * @param int   $company_id Firma.
 * @param array $data       Kolone.
 */
function fc_wa_sacuvaj( $company_id, $data ) {
	$mapa = array(
		'package'      => '_fc_wa_package',
		'phone'        => '_fc_wa_phone',
		'filters'      => '_fc_wa_filters',
		'active'       => '_fc_wa_active',
		'paid_until'   => '_fc_wa_paid_until',
		'last_sent_at' => '_fc_wa_last_sent',
		'last_post_id' => '_fc_wa_last_post',
	);
	if ( ! fc_wa_pretplata( $company_id ) ) {
		$data = array_merge( array( 'package' => 'daily', 'active' => 1 ), $data );
	}
	if ( isset( $data['filters'] ) && is_array( $data['filters'] ) ) {
		$data['filters'] = wp_json_encode( $data['filters'] );
	}
	foreach ( $data as $kljuc => $vrednost ) {
		if ( isset( $mapa[ $kljuc ] ) ) {
			update_post_meta( (int) $company_id, $mapa[ $kljuc ], $vrednost );
		}
	}
}

/**
 * Opis rute za poruku i ekran ("RS, HR → DE · Šleper").
 *
 * @param array $f Filteri.
 * @return string
 */
function fc_wa_ruta_tekst( $f ) {
	$od  = $f['from'] ? implode( ', ', $f['from'] ) : __( 'sve države', 'fluxiocargo' );
	$do  = $f['to'] ? implode( ', ', $f['to'] ) : __( 'sve države', 'fluxiocargo' );
	$voz = $f['vehicle'] ? ' · ' . fc_lookup_names( $f['vehicle'] ) : '';
	return $od . ' → ' . $do . $voz;
}

/**
 * Da li utovar odgovara ruti pretplate.
 *
 * @param object $row Utovar (fc_listing_row).
 * @param array  $f   Filteri.
 * @return bool
 */
function fc_wa_poklapa( $row, $f ) {
	if ( $f['from'] && ! in_array( $row->from_country, $f['from'], true ) ) {
		return false;
	}
	if ( $f['to'] && ! in_array( $row->to_country, $f['to'], true ) ) {
		return false;
	}
	if ( $f['vehicle'] && ! array_intersect( array_map( 'intval', $f['vehicle'] ), array_map( 'intval', (array) $row->vehicle_ids ) ) ) {
		return false;
	}
	return true;
}

/**
 * Link na listu utovara sa filterima rute.
 *
 * @param array $f Filteri.
 * @return string
 */
function fc_wa_lista_url( $f ) {
	return add_query_arg(
		array_filter(
			array(
				'from'    => $f['from'],
				'to'      => $f['to'],
				'vehicle' => $f['vehicle'],
			)
		),
		fc_page_url( 'loads' )
	);
}

/* -------------------------------------------------------------------------
 * Paket "odmah": nov utovar → poruka
 * ---------------------------------------------------------------------- */

add_action(
	'fc_listing_saved',
	function ( $id, $kind, $is_new ) {
		if ( 'load' !== $kind || ! $is_new || defined( 'FC_IMPORTING' ) || ! fc_wa_aktivan() ) {
			return;
		}
		fc_wa_posalji_odmah( (int) $id );
	},
	30,
	3
);

/**
 * Šalje instant poruke za jedan utovar svim firmama sa paketom "odmah" čija ruta odgovara.
 *
 * @param int $post_id Utovar.
 * @return int Broj poslatih.
 */
function fc_wa_posalji_odmah( $post_id ) {
	global $wpdb;
	$row = fc_listing_row( $post_id );
	if ( ! $row ) {
		return 0;
	}
	$p    = fc_wa_podesavanja();
	$max  = max( 1, (int) $p['max_dnevno'] );
	$subs = fc_wa_pretplate( array( 'instant' ), (int) $row->company_id );
	$sent = 0;
	foreach ( $subs as $sub ) {
		$f = $sub->filters;
		if ( ! fc_wa_poklapa( $row, $f ) ) {
			continue;
		}
		$kljuc = 'fc_wa_dan_' . $sub->company_id . '_' . wp_date( 'Ymd' );
		$broj  = (int) get_transient( $kljuc );
		if ( $broj >= $max ) {
			continue;
		}
		$teret = trim( fc_date_range( $row->from_date, $row->from_date_to ) . ( (float) $row->weight_t ? ', ' . fc_format_num( $row->weight_t ) . ' t' : '' ) );
		$ok    = fc_wa_posalji( $sub->phone, $p['sablon_odmah'], array( fc_route_label( $row->from_city, $row->from_country, $row->to_city, $row->to_country ), $teret, fc_listing_url( $row ) ), 'Utovar odmah: ' . $row->code );
		if ( true === $ok ) {
			set_transient( $kljuc, $broj + 1, DAY_IN_SECONDS );
			fc_wa_sacuvaj(
				$sub->company_id,
				array(
					'last_sent_at' => current_time( 'mysql' ),
					'last_post_id' => (int) $row->id,
				)
			);
			++$sent;
		}
	}
	return $sent;
}

/* -------------------------------------------------------------------------
 * Paketi "dnevni pregled" i "više puta dnevno": cron svakog sata
 * ---------------------------------------------------------------------- */

add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'fc_wa_cron' ) ) {
			wp_schedule_event( strtotime( wp_date( 'Y-m-d H:00:00' ) . ' ' . wp_timezone_string() ) + HOUR_IN_SECONDS, 'hourly', 'fc_wa_cron' );
		}
	}
);
add_action( 'switch_theme', fn() => wp_clear_scheduled_hook( 'fc_wa_cron' ) );
add_action( 'fc_wa_cron', 'fc_wa_posalji_preglede' );

/**
 * Šalje preglede (broj novih utovara) u terminima paketa.
 *
 * @return int Broj poslatih.
 */
function fc_wa_posalji_preglede() {
	global $wpdb;
	if ( ! fc_wa_aktivan() ) {
		return 0;
	}
	$p      = fc_wa_podesavanja();
	$paketi = fc_wa_paketi();
	$sada   = current_time( 'mysql' );
	$danas  = wp_date( 'Y-m-d' );
	$subs   = fc_wa_pretplate( array( 'daily', 'multi' ) );
	$sent   = 0;

	foreach ( $subs as $sub ) {
		$termini = $paketi[ $sub->package ]['termini'] ?? array();
		// Poslednji termin koji je prošao danas.
		$termin = '';
		foreach ( $termini as $t ) {
			$vreme = $danas . ' ' . str_pad( $t, 5, '0', STR_PAD_LEFT ) . ':00';
			if ( $vreme <= $sada ) {
				$termin = $vreme;
			}
		}
		if ( ! $termin || ( $sub->last_sent_at && $sub->last_sent_at >= $termin ) ) {
			continue;
		}
		$od = $sub->last_sent_at ? $sub->last_sent_at : wp_date( 'Y-m-d H:i:s', strtotime( $termin ) - DAY_IN_SECONDS );
		$f  = $sub->filters;
		$n  = fc_wa_broj_novih( $f, $od, (int) $sub->company_id );

		// Termin se beleži i kad nema novih (da se ne proverava ponovo), poruka ide samo ako ih ima.
		fc_wa_sacuvaj( $sub->company_id, array( 'last_sent_at' => $sada ) );
		if ( $n < 1 ) {
			continue;
		}
		if ( true === fc_wa_posalji( $sub->phone, $p['sablon_pregled'], array( (string) $n, fc_wa_ruta_tekst( $f ), fc_wa_lista_url( $f ) ), 'Pregled (' . $sub->package . '): ' . $n ) ) {
			++$sent;
		}
	}
	return $sent;
}

/**
 * Broj novih utovara za rutu od datog trenutka (bez utovara same firme).
 *
 * @param array  $f          Filteri.
 * @param string $od         Datum i vreme (Y-m-d H:i:s).
 * @param int    $company_id Firma (izuzima se).
 * @return int
 */
function fc_wa_broj_novih( $f, $od, $company_id = 0 ) {
	global $wpdb;
	$t     = fc_listing_table( 'load' );
	$where = array( "p.post_status = 'publish'", $wpdb->prepare( 'p.post_date > %s', $od ), $wpdb->prepare( 'l.company_id <> %d', $company_id ) );
	if ( $f['from'] ) {
		$where[] = 'l.from_country IN ' . fc_sql_in( $f['from'] );
	}
	if ( $f['to'] ) {
		$where[] = 'l.to_country IN ' . fc_sql_in( $f['to'] );
	}
	if ( $f['vehicle'] ) {
		$where[] = 'l.post_id IN (SELECT post_id FROM ' . fc_table( 'listing_requirements' ) . " WHERE kind = 'vehicle' AND lookup_id IN " . fc_sql_in( array_map( 'intval', $f['vehicle'] ), '%d' ) . ')';
	}
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t l INNER JOIN {$wpdb->posts} p ON p.ID = l.post_id WHERE " . implode( ' AND ', $where ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/* -------------------------------------------------------------------------
 * Podešavanja firme (Moj nalog → Obaveštenja)
 * ---------------------------------------------------------------------- */

add_action( 'admin_post_fc_wa_sacuvaj', 'fc_handle_wa_sacuvaj' );

/**
 * Čuva broj, rutu, paket i uključeno/isključeno (vlasnik ili administrator naloga).
 */
function fc_handle_wa_sacuvaj() {
	$back = fc_dashboard_url( 'notifications' );
	if ( ! is_user_logged_in() ) {
		fc_redirect( fc_page_url( 'login' ), 'login_required' );
	}
	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_wpnonce'] ), 'fc_wa_sacuvaj' ) || ! fc_can_manage_account() || ! fc_get_user_company_id() ) {
		fc_redirect( $back, 'no_access' );
	}
	$raw   = wp_unslash( $_POST );
	$phone = sanitize_text_field( $raw['phone'] ?? '' );
	if ( ! fc_wa_broj( $phone ) ) {
		fc_redirect_with_input( $back, 'wa_phone', $raw );
	}
	$paket = sanitize_key( $raw['package'] ?? 'daily' );
	$sub   = fc_wa_pretplata( fc_get_user_company_id() );
	$data  = array(
		'phone'   => $phone,
		'active'  => empty( $raw['active'] ) ? 0 : 1,
		'user_id' => get_current_user_id(),
		'filters' => array(
			'from'    => array_values( array_filter( array_map( 'strtoupper', (array) ( $raw['from'] ?? array() ) ), 'fc_is_country' ) ),
			'to'      => array_values( array_filter( array_map( 'strtoupper', (array) ( $raw['to'] ?? array() ) ), 'fc_is_country' ) ),
			'vehicle' => array_values( array_filter( array_map( 'absint', (array) ( $raw['vehicle'] ?? array() ) ) ) ),
		),
	);
	// Paket se bira slobodno dok ništa nije plaćeno; plaćeni paket se menja kupovinom drugog paketa.
	if ( isset( fc_wa_paketi()[ $paket ] ) && ! fc_wa_placeno( $sub ) ) {
		$data['package'] = $paket;
	}
	fc_wa_sacuvaj( fc_get_user_company_id(), $data );
	fc_istorija_dodaj( fc_get_user_company_id(), 'wa_settings', __( 'Izmenjena WhatsApp obaveštenja (ruta / broj)', 'fluxiocargo' ) );
	fc_redirect( $back, 'wa_saved' );
}

/* -------------------------------------------------------------------------
 * WooCommerce: kupovina paketa
 * ---------------------------------------------------------------------- */

/**
 * URL za kupovinu paketa (direktno na checkout).
 *
 * @param string $paket Ključ paketa.
 * @return string
 */
function fc_wa_kupi_url( $paket ) {
	$p = fc_wa_paketi()[ $paket ] ?? null;
	if ( ! $p || ! $p['product_id'] || ! function_exists( 'wc_get_checkout_url' ) ) {
		return fc_page_url( 'contact' );
	}
	return add_query_arg( 'fc_wa_kupi', $paket, wc_get_checkout_url() );
}

add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['fc_wa_kupi'] ) || ! function_exists( 'WC' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		if ( ! is_user_logged_in() ) {
			fc_redirect( fc_page_url( 'login' ), 'login_required' );
		}
		$p = fc_wa_paketi()[ sanitize_key( $_GET['fc_wa_kupi'] ) ] ?? null; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $p || ! $p['product_id'] || ! WC()->cart ) {
			return;
		}
		WC()->cart->empty_cart();
		WC()->cart->add_to_cart( (int) $p['product_id'], 1 );
		wp_safe_redirect( wc_get_checkout_url() );
		exit;
	},
	5
);

/**
 * Polje "WhatsApp paket" u proizvodu (tab Opšte).
 */
add_action(
	'woocommerce_product_options_general_product_data',
	function () {
		$opcije = array( '' => __( '— nije paket obaveštenja —', 'fluxiocargo' ) );
		foreach ( fc_wa_paketi() as $k => $p ) {
			$opcije[ $k ] = $p['naziv'];
		}
		woocommerce_wp_select(
			array(
				'id'          => '_fc_wa_package',
				'label'       => __( 'WhatsApp paket', 'fluxiocargo' ),
				'options'     => $opcije,
				'description' => __( 'Kupovina ovog proizvoda aktivira/produžava paket obaveštenja za broj meseci iz polja "Pretplata - broj meseci" (prazno = 1).', 'fluxiocargo' ),
				'desc_tip'    => true,
			)
		);
	}
);
add_action(
	'woocommerce_admin_process_product_object',
	function ( $product ) {
		if ( isset( $_POST['_fc_wa_package'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$product->update_meta_data( '_fc_wa_package', sanitize_key( wp_unslash( $_POST['_fc_wa_package'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
	}
);

add_action( 'woocommerce_order_status_processing', 'fc_wa_primeni_porudzbinu' );
add_action( 'woocommerce_order_status_completed', 'fc_wa_primeni_porudzbinu' );

/**
 * Plaćena porudžbina sa proizvodom paketa → aktivira/produžava paket firme (samo jednom).
 *
 * @param int $order_id Porudžbina.
 */
function fc_wa_primeni_porudzbinu( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || $order->get_meta( '_fc_wa_applied' ) ) {
		return;
	}
	foreach ( $order->get_items() as $item ) {
		$paket = (string) get_post_meta( $item->get_product_id(), '_fc_wa_package', true );
		if ( ! $paket || ! isset( fc_wa_paketi()[ $paket ] ) ) {
			continue;
		}
		$company_id = (int) $order->get_meta( '_fc_company_id' );
		$company_id = $company_id ? $company_id : fc_get_user_company_id( $order->get_customer_id() );
		if ( ! $company_id ) {
			$order->add_order_note( __( 'Berza: porudžbina nije povezana sa firmom – WhatsApp paket NIJE aktiviran.', 'fluxiocargo' ) );
			return;
		}
		$meseci = max( 1, (int) get_post_meta( $item->get_product_id(), '_fc_subscription_months', true ) ) * max( 1, (int) $item->get_quantity() );
		$until  = fc_wa_produzi( $company_id, $paket, $meseci );
		$order->update_meta_data( '_fc_wa_applied', $until );
		/* translators: 1: paket 2: datum */
		$order->add_order_note( sprintf( __( 'Berza: WhatsApp paket "%1$s" važi do %2$s.', 'fluxiocargo' ), fc_wa_paketi()[ $paket ]['naziv'], fc_date( $until ) ) );
		$order->save();
		do_action( 'fc_wa_package_applied', $company_id, $paket, $until, $order );
		return;
	}
}

/**
 * Produžava paket firme (nastavlja se na postojeći datum ako još važi i paket je isti).
 *
 * @param int    $company_id Firma.
 * @param string $paket      Paket.
 * @param int    $meseci     Broj meseci.
 * @return string Novi datum isteka.
 */
function fc_wa_produzi( $company_id, $paket, $meseci = 1 ) {
	$sub   = fc_wa_pretplata( $company_id );
	$start = ( $sub && fc_wa_placeno( $sub ) && $sub->package === $paket ) ? wp_date( 'Y-m-d', strtotime( $sub->paid_until . ' +1 day' ) ) : wp_date( 'Y-m-d' );
	$until = wp_date( 'Y-m-d', strtotime( fc_add_months( $start, $meseci ) . ' -1 day' ) );
	fc_wa_sacuvaj(
		$company_id,
		array(
			'package'    => $paket,
			'paid_until' => $until,
			'active'     => 1,
		)
	);
	fc_istorija_dodaj( $company_id, 'wa_package', sprintf( __( 'WhatsApp paket "%1$s" aktiviran do %2$s', 'fluxiocargo' ), fc_wa_paketi()[ $paket ]['naziv'], fc_date( $until ) ) );
	fc_send_email(
		fc_company_emails( $company_id ),
		'wa-package',
		array(
			'company' => fc_get_company( $company_id ),
			'paket'   => fc_wa_paketi()[ $paket ]['naziv'],
			'until'   => $until,
			'link'    => fc_dashboard_url( 'notifications' ),
		)
	);
	return $until;
}
