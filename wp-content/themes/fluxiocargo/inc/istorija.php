<?php
/**
 * Istorija naloga – šta se kada desilo u firmi. Prikaz: "Moj nalog" → Istorija i podaci.
 *
 * Tabela wp_fc_history: id | company_id | user_id | event | message | object_kind | object_id | created_at
 *
 * Događaji se upisuju AUTOMATSKI preko hookova teme (ništa ne treba pozivati ručno):
 *   registracija, aktivacija naloga, prijava
 *   objava / izmena / brisanje oglasa (utovar, kamion, skladište, usluga), isticanje (promo) oglasa
 *   prijava na oglas / preuzimanje (upisuje se i kod firme koja šalje i kod vlasnika oglasa)
 *   dodat / uklonjen korisnik, sačuvano vozilo, izmena podataka firme
 *   uplata / produženje pretplate, poslat podsetnik o pretplati
 *
 * Novi događaj iz drugog koda:  fc_istorija_dodaj( $company_id, 'moj_dogadjaj', 'Tekst…' );
 * Izvoz: CSV (istorija + aktivni oglasi firme) – admin-post.php?action=fc_istorija_izvoz
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Upisuje događaj.
 *
 * @param int    $company_id  Firma.
 * @param string $event       Kratak ključ (npr. 'load_saved').
 * @param string $message     Tekst za prikaz.
 * @param string $object_kind load|truck|warehouse|payment|… (opciono).
 * @param int    $object_id   ID objekta (opciono).
 * @param int    $user_id     Ko je uradio (podrazumevano ulogovani).
 */
function fc_istorija_dodaj( $company_id, $event, $message, $object_kind = '', $object_id = 0, $user_id = null ) {
	global $wpdb;
	// Bez upisa za nepostojeću firmu i tokom uvoza/migracije (inc/uvoz.php definiše FC_IMPORTING).
	if ( ! $company_id || defined( 'FC_IMPORTING' ) ) {
		return;
	}
	$wpdb->insert(
		fc_table( 'history' ),
		array(
			'company_id'  => (int) $company_id,
			'user_id'     => null === $user_id ? get_current_user_id() : (int) $user_id,
			'event'       => sanitize_key( $event ),
			'message'     => mb_substr( wp_strip_all_tags( $message ), 0, 255 ),
			'object_kind' => sanitize_key( $object_kind ),
			'object_id'   => (int) $object_id,
			'created_at'  => current_time( 'mysql' ),
		)
	);
}

/**
 * Istorija firme (najnovije prvo).
 *
 * @param int $company_id Firma.
 * @param int $page       Strana.
 * @param int $per_page   Po strani.
 * @return array ['items' => [...], 'total' => N]
 */
function fc_istorija( $company_id, $page = 1, $per_page = 50 ) {
	global $wpdb;
	$t     = fc_table( 'history' );
	$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE company_id = %d", $company_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	$items = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT h.*, u.display_name FROM $t h LEFT JOIN {$wpdb->users} u ON u.ID = h.user_id WHERE h.company_id = %d ORDER BY h.id DESC LIMIT %d, %d", // phpcs:ignore WordPress.DB.PreparedSQL
			$company_id,
			( max( 1, $page ) - 1 ) * $per_page,
			$per_page
		)
	);
	return array(
		'items' => $items,
		'total' => $total,
	);
}

/*
 * ------------------------------------------------------------------
 * Automatski upis (hookovi teme)
 * ------------------------------------------------------------------
 */

add_action(
	'fc_registered',
	function ( $user_id, $company_id ) {
		fc_istorija_dodaj( $company_id, 'registered', __( 'Nalog je napravljen (registracija).', 'fluxiocargo' ), '', 0, $user_id );
	},
	10,
	2
);

add_action(
	'fc_account_activated',
	function ( $user_id ) {
		fc_istorija_dodaj( fc_get_user_company_id( $user_id ), 'activated', __( 'Email adresa je potvrđena, nalog aktiviran.', 'fluxiocargo' ), '', 0, $user_id );
	}
);

add_action(
	'fc_logged_in',
	function ( $user ) {
		/* translators: %s: ime korisnika */
		fc_istorija_dodaj( fc_get_user_company_id( $user->ID ), 'login', sprintf( __( 'Prijava: %s', 'fluxiocargo' ), $user->display_name ), '', 0, $user->ID );
	}
);

// Vrste oglasa su u modulu berza/ (učitava se posle inc/) – zato tek na fc_loaded.
add_action(
	'fc_loaded',
	function () {
		foreach ( array_keys( fc_listing_kinds() ) as $fc_kind ) {
			add_action(
				'fc_' . $fc_kind . '_saved',
				function ( $id, $data, $is_new ) use ( $fc_kind ) {
					$row = fc_get_listing( $fc_kind, $id );
					if ( ! $row || ! empty( $row->import_tag ) || ! empty( $row->legacy_id ) ) {
						return; // Uvoz/migracija ne puni istoriju.
					}
					$k = fc_listing_kind( $fc_kind );
					/* translators: 1: vrsta oglasa 2: šifra */
					$msg = sprintf( $is_new ? __( 'Objavljen oglas: %1$s %2$s', 'fluxiocargo' ) : __( 'Izmenjen oglas: %1$s %2$s', 'fluxiocargo' ), $k['label'], $row->code );
					fc_istorija_dodaj( $row->company_id, $is_new ? 'listing_new' : 'listing_edit', $msg . ' – ' . fc_istorija_oglas_opis( $fc_kind, $row ), $fc_kind, $id );
				},
				10,
				3
			);
		}
	}
);

add_action(
	'fc_listing_deleted',
	function ( $kind, $id ) {
		$row = fc_listing_row( $id ); // Post je u otpadu, red u tabeli i dalje postoji.
		$k   = fc_listing_kind( $kind );
		if ( $row && $k ) {
			/* translators: 1: vrsta 2: šifra */
			fc_istorija_dodaj( $row->company_id, 'listing_deleted', sprintf( __( 'Obrisan oglas: %1$s %2$s', 'fluxiocargo' ), $k['label'], $row->code ), $kind, $id );
		}
	},
	10,
	2
);

add_action(
	'fc_application_created',
	function ( $app_id, $row, $type ) {
		$moja = fc_get_user_company_id();
		/* translators: 1: šifra oglasa */
		fc_istorija_dodaj( $moja, 'application_sent', sprintf( 'claim' === $type ? __( 'Preuzet oglas %1$s.', 'fluxiocargo' ) : __( 'Poslata prijava na oglas %1$s.', 'fluxiocargo' ), $row->code ), $row->kind, $row->id );
		/* translators: 1: šifra oglasa 2: firma */
		fc_istorija_dodaj( $row->company_id, 'application_received', sprintf( __( 'Primljena prijava na oglas %1$s (%2$s).', 'fluxiocargo' ), $row->code, fc_company_name_cached( $moja ) ), $row->kind, $row->id );
	},
	10,
	3
);

add_action(
	'fc_listing_promoted',
	function ( $id, $until ) {
		$row = fc_listing_row( $id );
		if ( $row ) {
			/* translators: 1: šifra 2: vreme */
			fc_istorija_dodaj( $row->company_id, 'listing_promoted', sprintf( __( 'Oglas %1$s je istaknut do %2$s.', 'fluxiocargo' ), $row->code, wp_date( 'd.m.Y H:i', $until ) ), $row->kind, $id );
		}
	},
	10,
	2
);

add_action(
	'fc_member_added',
	function ( $user_id, $company_id, $role ) {
		$user = get_userdata( $user_id );
		if ( $user && 'employee' === $role ) {
			/* translators: %s: ime i email */
			fc_istorija_dodaj( $company_id, 'member_added', sprintf( __( 'Dodat korisnik: %s', 'fluxiocargo' ), $user->display_name . ' <' . $user->user_email . '>' ) );
		}
	},
	10,
	3
);

add_action(
	'fc_member_removed',
	function ( $user_id, $company_id ) {
		/* translators: %d: ID korisnika */
		fc_istorija_dodaj( $company_id, 'member_removed', sprintf( __( 'Uklonjen korisnik #%d', 'fluxiocargo' ), $user_id ) );
	},
	10,
	2
);

add_action(
	'fc_vehicle_saved',
	function ( $id, $data ) {
		$vehicle = fc_get_vehicle( $id );
		if ( $vehicle ) {
			/* translators: %s: opis vozila */
			fc_istorija_dodaj( $vehicle->company_id, 'vehicle_saved', sprintf( __( 'Vozni park: sačuvano vozilo %s', 'fluxiocargo' ), fc_vehicle_label( $vehicle ) ), 'vehicle', $id );
		}
	},
	10,
	2
);

add_action(
	'fc_subscription_extended',
	function ( $company_id, $until, $payment_id, $args ) {
		$izvor = 'manual' === ( $args['source'] ?? '' ) ? __( 'ručna uplata', 'fluxiocargo' ) : __( 'online plaćanje', 'fluxiocargo' );
		/* translators: 1: datum 2: izvor */
		fc_istorija_dodaj( $company_id, 'subscription', sprintf( __( 'Pretplata produžena do %1$s (%2$s).', 'fluxiocargo' ), fc_date( $until ), $izvor ), 'payment', $payment_id );
	},
	10,
	4
);

add_action(
	'fc_subscription_email_sent',
	function ( $company, $type ) {
		/* translators: %s: tip podsetnika */
		fc_istorija_dodaj( $company->id, 'reminder', sprintf( __( 'Poslat mejl o pretplati (%s).', 'fluxiocargo' ), $type ), '', 0, 0 );
	},
	10,
	2
);

/**
 * Kratak opis oglasa za istoriju i CSV.
 *
 * @param string $kind Vrsta.
 * @param object $row  Oglas.
 * @return string
 */
function fc_istorija_oglas_opis( $kind, $row ) {
	if ( in_array( $kind, array( 'warehouse', 'service' ), true ) ) {
		return $row->city . ' (' . $row->country . ')';
	}
	return fc_route_label( $row->from_city, $row->from_country, $row->to_city, $row->to_country );
}

/*
 * ------------------------------------------------------------------
 * Izvoz CSV
 * ------------------------------------------------------------------
 */
add_action( 'admin_post_fc_istorija_izvoz', 'fc_handle_istorija_izvoz' );

/**
 * Preuzimanje istorije i aktivnih oglasa firme kao CSV (Excel, UTF-8 sa BOM).
 */
function fc_handle_istorija_izvoz() {
	if ( ! is_user_logged_in() || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'fc_istorija_izvoz' ) ) {
		wp_die( esc_html__( 'Zahtev nije validan.', 'fluxiocargo' ) );
	}
	$company_id = fc_get_user_company_id();
	if ( ! $company_id ) {
		wp_die( esc_html__( 'Nalog nije povezan sa firmom.', 'fluxiocargo' ) );
	}

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=istorija-' . wp_date( 'Y-m-d' ) . '.csv' );

	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" ); // BOM da Excel prepozna UTF-8.

	fputcsv( $out, array( __( 'ISTORIJA', 'fluxiocargo' ) ), ';' );
	fputcsv( $out, array( __( 'Datum', 'fluxiocargo' ), __( 'Korisnik', 'fluxiocargo' ), __( 'Događaj', 'fluxiocargo' ) ), ';' );
	$data = fc_istorija( $company_id, 1, 5000 );
	foreach ( $data['items'] as $h ) {
		fputcsv( $out, array( fc_date( $h->created_at, 'd.m.Y H:i' ), (string) $h->display_name, $h->message ), ';' );
	}

	fputcsv( $out, array(), ';' );
	fputcsv( $out, array( __( 'AKTIVNI OGLASI', 'fluxiocargo' ) ), ';' );
	fputcsv( $out, array( __( 'Vrsta', 'fluxiocargo' ), __( 'Šifra', 'fluxiocargo' ), __( 'Ruta / lokacija', 'fluxiocargo' ), __( 'Objavljeno', 'fluxiocargo' ), __( 'Pregleda', 'fluxiocargo' ) ), ';' );
	foreach ( fc_listing_kinds() as $kind => $k ) {
		$query = call_user_func( 'fc_query_' . $k['table'], array( 'company_id' => $company_id ), 1, 1000 );
		foreach ( $query['items'] as $row ) {
			fputcsv( $out, array( $k['label'], $row->code, fc_istorija_oglas_opis( $kind, $row ), fc_date( $row->created_at, 'd.m.Y H:i' ), (int) $row->views ), ';' );
		}
	}
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	exit;
}
