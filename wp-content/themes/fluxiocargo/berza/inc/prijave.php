<?php
/**
 * PRIJAVE NA OGLASE i EKSKLUZIVNO PREUZIMANJE.
 *
 * Prijava (apply):   član šalje ponudu (poruka + cena) na tuđi oglas. Vlasnik oglasa je prihvata ili odbija.
 *                    Prihvatanjem se oglas ZATVARA za ostale (ostale prijave se automatski odbijaju).
 * Preuzimanje (claim): član jednim klikom preuzima oglas - oglas ostaje VIDLJIV na berzi,
 *                    ali je označen kao "Preuzeto" i niko drugi više ne može da se prijavi niti vidi kontakt.
 *
 * Kontrola (Berza > Promocije i pravila):
 *   applications_enabled   prijave uključene/isključene za celu berzu
 *   claims_mode            off      = niko ne može da preuzme oglas
 *                          all      = svi mogu, osim firmi kojima je zabranjeno u tabeli
 *                          selected = samo firme kojima je dozvoljeno u tabeli
 *   fc_companies.can_claim -1 = podrazumevano (po claims_mode), 1 = dozvoljeno, 0 = zabranjeno
 *   Vlasnik oglasa u formi može da isključi preuzimanje za svoj oglas (_fc_allow_claim).
 *   Admin i vlasnik oglasa mogu da "ponovo otvore" zatvoren oglas.
 *
 * Tabela fc_applications: post_id, kind, owner_company_id, company_id, user_id, type (apply|claim),
 *                          message, price, currency, status (pending|accepted|rejected|withdrawn).
 * Oglas: _fc_claim_company, _fc_claim_type (claim|accepted), _fc_claim_at.
 *
 * Akcije (admin-post.php): fc_apply, fc_claim, fc_application_decide, fc_application_withdraw, fc_listing_reopen.
 * Hookovi: fc_application_created, fc_application_status_changed, fc_listing_claimed, fc_listing_reopened.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Da li su prijave na oglase uključene.
 *
 * @return bool
 */
function fc_applications_enabled() {
	return (bool) apply_filters( 'fc_applications_enabled', (bool) fc_option( 'applications_enabled' ) );
}

/**
 * Režim preuzimanja: off | all | selected.
 *
 * @return string
 */
function fc_claims_mode() {
	$mode = (string) fc_option( 'claims_mode' );
	return in_array( $mode, array( 'off', 'all', 'selected' ), true ) ? $mode : 'off';
}

/**
 * Da li firma sme da preuzima oglase.
 *
 * @param object|null $company Firma.
 * @return bool
 */
function fc_company_can_claim( $company ) {
	$mode = fc_claims_mode();
	if ( ! $company || 'off' === $mode ) {
		$can = false;
	} elseif ( isset( $company->can_claim ) && (int) $company->can_claim >= 0 ) {
		$can = (bool) $company->can_claim;
	} else {
		$can = 'all' === $mode;
	}
	return (bool) apply_filters( 'fc_company_can_claim', $can, $company );
}

/**
 * Stanje zatvorenosti oglasa.
 *
 * @param object $row Oglas.
 * @return array|null [company_id, type (claim|accepted), at] ili null ako je otvoren.
 */
function fc_listing_claim( $row ) {
	$company_id = (int) ( $row->claim_company ?? 0 );
	if ( ! $company_id ) {
		return null;
	}
	return array(
		'company_id' => $company_id,
		'type'       => (string) ( $row->claim_type ?? 'claim' ),
		'at'         => (string) ( $row->claim_at ?? '' ),
	);
}

/**
 * Da li ulogovani korisnik vidi kontakt na zatvorenom oglasu (vlasnik, onaj ko je preuzeo, admin).
 *
 * @param object $row Oglas.
 * @return bool
 */
function fc_user_sees_closed_listing( $row ) {
	$claim = fc_listing_claim( $row );
	if ( ! $claim || fc_is_admin_user() ) {
		return true;
	}
	$my = fc_get_user_company_id();
	return $my && ( $my === (int) $row->company_id || $my === $claim['company_id'] );
}

/**
 * Osnovni uslovi za prijavu ili preuzimanje (tuđi, otvoren oglas, član sa pristupom).
 *
 * @param object $row Oglas.
 * @return bool
 */
function fc_user_can_interact( $row ) {
	if ( ! $row || ! is_user_logged_in() || ! fc_user_has_access() || fc_listing_claim( $row ) ) {
		return false;
	}
	$my = fc_get_user_company_id();
	return $my && $my !== (int) $row->company_id;
}

/**
 * Da li ulogovani korisnik može da se prijavi na oglas.
 *
 * @param object $row Oglas.
 * @return bool
 */
function fc_user_can_apply( $row ) {
	$existing = fc_get_company_application( $row->id, fc_get_user_company_id() );
	$can      = fc_applications_enabled() && fc_user_can_interact( $row ) && ( ! $existing || 'withdrawn' === $existing->status );
	return (bool) apply_filters( 'fc_user_can_apply', $can, $row );
}

/**
 * Da li ulogovani korisnik može da preuzme oglas (ekskluzivno).
 *
 * @param object $row Oglas.
 * @return bool
 */
function fc_user_can_claim( $row ) {
	$allowed_on_listing = ! isset( $row->allow_claim ) || '0' !== (string) $row->allow_claim;
	$can                = $allowed_on_listing && fc_user_can_interact( $row ) && fc_company_can_claim( fc_current_company() );
	return (bool) apply_filters( 'fc_user_can_claim', $can, $row );
}

/**
 * Prijava firme na oglas (ako postoji).
 *
 * @param int $post_id    Oglas.
 * @param int $company_id Firma.
 * @return object|null
 */
function fc_get_company_application( $post_id, $company_id ) {
	global $wpdb;
	if ( ! $company_id ) {
		return null;
	}
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . fc_table( 'applications' ) . ' WHERE post_id = %d AND company_id = %d', $post_id, $company_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/**
 * Jedna prijava.
 *
 * @param int $id ID.
 * @return object|null
 */
function fc_get_application( $id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . fc_table( 'applications' ) . ' WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/**
 * Prijave - lista sa nazivom firme i oglasa.
 *
 * @param array $where_args post_id | company_id (poslate) | owner_company_id (primljene).
 * @param int   $limit      Max.
 * @return array
 */
function fc_get_applications( $where_args, $limit = 100 ) {
	global $wpdb;
	$where = array( '1=1' );
	foreach ( array( 'post_id', 'company_id', 'owner_company_id' ) as $col ) {
		if ( ! empty( $where_args[ $col ] ) ) {
			$where[] = $wpdb->prepare( "a.$col = %d", $where_args[ $col ] ); // phpcs:ignore WordPress.DB.PreparedSQL
		}
	}
	return $wpdb->get_results(
		'SELECT a.*, c.name AS company_name, p.post_title AS listing_title, p.post_status AS listing_status
		FROM ' . fc_table( 'applications' ) . ' a
		LEFT JOIN ' . fc_table( 'companies' ) . " c ON c.id = a.company_id
		LEFT JOIN {$wpdb->posts} p ON p.ID = a.post_id
		WHERE " . implode( ' AND ', $where ) . ' ORDER BY a.id DESC LIMIT ' . (int) $limit // phpcs:ignore WordPress.DB.PreparedSQL
	);
}

/**
 * Broj prijava na čekanju za firmu (primljene).
 *
 * @param int $company_id Firma vlasnik oglasa.
 * @return int
 */
function fc_count_pending_applications( $company_id ) {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . fc_table( 'applications' ) . " WHERE owner_company_id = %d AND status = 'pending'", $company_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/**
 * Nazivi statusa prijave.
 *
 * @return array
 */
function fc_application_statuses() {
	return array(
		'pending'   => __( 'Na čekanju', 'fluxiocargo' ),
		'accepted'  => __( 'Prihvaćena', 'fluxiocargo' ),
		'rejected'  => __( 'Odbijena', 'fluxiocargo' ),
		'withdrawn' => __( 'Povučena', 'fluxiocargo' ),
	);
}

/**
 * Upisuje prijavu.
 *
 * @param object $row  Oglas.
 * @param string $type apply|claim.
 * @param array  $data message, price, currency.
 * @return int ID prijave.
 */
function fc_create_application( $row, $type, $data = array() ) {
	global $wpdb;
	$fields = array(
		'post_id'          => (int) $row->id,
		'kind'             => $row->kind,
		'owner_company_id' => (int) $row->company_id,
		'company_id'       => fc_get_user_company_id(),
		'user_id'          => get_current_user_id(),
		'type'             => 'claim' === $type ? 'claim' : 'apply',
		'message'          => sanitize_textarea_field( $data['message'] ?? '' ),
		'price'            => fc_num( $data['price'] ?? 0 ),
		'currency'         => isset( fc_currencies()[ $data['currency'] ?? '' ] ) ? $data['currency'] : 'EUR',
		'status'           => 'claim' === $type ? 'accepted' : 'pending',
		'created_at'       => current_time( 'mysql' ),
	);

	// Firma koja je povukla prijavu može ponovo da se prijavi - isti red se ažurira (UNIQUE oglas+firma).
	$existing = fc_get_company_application( $row->id, $fields['company_id'] );
	if ( $existing ) {
		$fields['updated_at'] = $fields['created_at'];
		unset( $fields['created_at'] );
		if ( '' === $fields['message'] ) { // Preuzimanje posle prijave: zadrži poruku i cenu iz prijave.
			unset( $fields['message'], $fields['price'], $fields['currency'] );
		}
		$wpdb->update( fc_table( 'applications' ), $fields, array( 'id' => $existing->id ) );
		$id = (int) $existing->id;
	} else {
		$wpdb->insert( fc_table( 'applications' ), $fields );
		$id = (int) $wpdb->insert_id;
	}
	do_action( 'fc_application_created', $id, $row, $type );
	return $id;
}

/**
 * Menja status prijave.
 *
 * @param int    $id     Prijava.
 * @param string $status Status.
 */
function fc_set_application_status( $id, $status ) {
	global $wpdb;
	$wpdb->update(
		fc_table( 'applications' ),
		array(
			'status'     => $status,
			'updated_at' => current_time( 'mysql' ),
		),
		array( 'id' => (int) $id )
	);
	do_action( 'fc_application_status_changed', (int) $id, $status );
}

/**
 * Zatvara oglas za ostale.
 *
 * @param int    $post_id    Oglas.
 * @param int    $company_id Firma kojoj je oglas pripao.
 * @param string $type       claim (preuzeto jednim klikom) | accepted (vlasnik prihvatio prijavu).
 */
function fc_close_listing( $post_id, $company_id, $type ) {
	global $wpdb;
	fc_listing_update(
		$post_id,
		array(
			'claim_company' => (int) $company_id,
			'claim_type'    => $type,
			'claim_at'      => current_time( 'mysql' ),
		)
	);

	// Ostale prijave na čekanju se odbijaju.
	$others = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . fc_table( 'applications' ) . " WHERE post_id = %d AND company_id <> %d AND status = 'pending'", $post_id, $company_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	foreach ( $others as $other_id ) {
		fc_set_application_status( $other_id, 'rejected' );
		fc_notify_application_status( $other_id );
	}
	do_action( 'fc_listing_claimed', (int) $post_id, (int) $company_id, $type );
}

/**
 * Ponovo otvara oglas (uklanja preuzimanje).
 *
 * @param int $post_id Oglas.
 */
function fc_reopen_listing( $post_id ) {
	global $wpdb;
	$company_id = (int) fc_listing_field( $post_id, 'claim_company' );
	fc_listing_update(
		$post_id,
		array(
			'claim_company' => 0,
			'claim_type'    => '',
			'claim_at'      => null,
		)
	);
	if ( $company_id ) {
		// Preuzimanje/prihvaćena prijava te firme postaje "povučena" da bi mogla ponovo da se prijavi.
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . fc_table( 'applications' ) . " SET status = 'withdrawn', updated_at = %s WHERE post_id = %d AND company_id = %d AND status = 'accepted'", current_time( 'mysql' ), $post_id, $company_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	}
	do_action( 'fc_listing_reopened', (int) $post_id, $company_id );
}

/* --------------------------------------------------------------------------
 * Mejlovi
 * ------------------------------------------------------------------------ */

/**
 * Obaveštava vlasnika oglasa o novoj prijavi / preuzimanju.
 *
 * @param int $application_id Prijava.
 */
function fc_notify_application_owner( $application_id ) {
	$app = fc_get_application( $application_id );
	$row = $app ? fc_listing_row( $app->post_id ) : null;
	if ( ! $row ) {
		return;
	}
	$to   = array_filter( array( get_userdata( $row->user_id ) ? get_userdata( $row->user_id )->user_email : '' ) );
	$to   = $to ? $to : fc_company_emails( $row->company_id );
	$from = fc_get_company( $app->company_id );
	fc_send_email(
		$to,
		'claim' === $app->type ? 'listing-claimed' : 'application-new',
		array(
			'app'     => $app,
			'row'     => $row,
			'company' => $from,
			'user'    => get_userdata( $app->user_id ),
			'link'    => fc_dashboard_url( 'applications' ),
		)
	);
}

/**
 * Obaveštava firmu koja se prijavila o promeni statusa (prihvaćena/odbijena/potvrda preuzimanja).
 *
 * @param int $application_id Prijava.
 */
function fc_notify_application_status( $application_id ) {
	$app = fc_get_application( $application_id );
	$row = $app ? fc_listing_row( $app->post_id ) : null;
	$usr = $app ? get_userdata( $app->user_id ) : null;
	if ( ! $row || ! $usr ) {
		return;
	}
	fc_send_email(
		$usr->user_email,
		'application-status',
		array(
			'app'  => $app,
			'row'  => $row,
			'link' => fc_listing_url( $row ),
		)
	);
}

/* --------------------------------------------------------------------------
 * Obrada formi
 * ------------------------------------------------------------------------ */

/**
 * Zajednička provera: nonce + oglas.
 *
 * @param string $action Nonce.
 * @return object Oglas (row).
 */
function fc_application_request_listing( $action ) {
	$id   = absint( $_POST['post_id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	$post = get_post( $id );
	$row  = $post ? fc_get_listing( fc_listing_kind_by_post_type( $post->post_type ), $id ) : null;
	$back = $row ? fc_listing_url( $row ) : home_url( '/' );

	if ( ! is_user_logged_in() ) {
		fc_redirect( fc_page_url( 'login' ), 'login_required' );
	}
	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_wpnonce'] ), $action ) || ! $row ) {
		fc_redirect( $back, 'invalid_request' );
	}
	return $row;
}

add_action( 'admin_post_fc_apply', 'fc_handle_apply' );

/**
 * Prijava na oglas.
 */
function fc_handle_apply() {
	$row = fc_application_request_listing( 'fc_apply' );
	if ( ! fc_user_can_apply( $row ) ) {
		fc_redirect( fc_listing_url( $row ), fc_listing_claim( $row ) ? 'listing_closed' : 'no_access' );
	}
	$id = fc_create_application( $row, 'apply', wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification
	fc_notify_application_owner( $id );
	fc_redirect( fc_listing_url( $row ), 'application_sent' );
}

add_action( 'admin_post_fc_claim', 'fc_handle_claim' );

/**
 * Ekskluzivno preuzimanje oglasa.
 */
function fc_handle_claim() {
	$row = fc_application_request_listing( 'fc_claim' );

	// Zaštita od dva istovremena klika (dve firme u istoj sekundi): atomski UPDATE ... WHERE claim_company = 0.
	if ( ! fc_user_can_claim( $row ) || ! fc_listing_claim_lock( $row->id, fc_get_user_company_id() ) ) {
		fc_redirect( fc_listing_url( $row ), fc_listing_claim( fc_listing_row( $row->id ) ) ? 'listing_closed' : 'no_access' );
	}

	$app_id = fc_create_application( $row, 'claim', wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification

	fc_close_listing( $row->id, fc_get_user_company_id(), 'claim' );
	fc_notify_application_owner( $app_id );
	fc_notify_application_status( $app_id );
	fc_redirect( fc_listing_url( $row ), 'listing_claimed' );
}

add_action( 'admin_post_fc_application_decide', 'fc_handle_application_decide' );

/**
 * Vlasnik oglasa prihvata ili odbija prijavu.
 */
function fc_handle_application_decide() {
	$back = fc_dashboard_url( 'applications' );
	$app  = fc_get_application( absint( $_POST['application_id'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! is_user_logged_in() || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_wpnonce'] ), 'fc_application_decide' ) || ! $app ) {
		fc_redirect( $back, 'invalid_request' );
	}
	$row = fc_listing_row( $app->post_id );
	if ( ! $row || ! fc_user_can_manage_listing( $row ) || 'pending' !== $app->status ) {
		fc_redirect( $back, 'no_access' );
	}

	if ( 'accept' === sanitize_key( $_POST['decision'] ?? '' ) ) {
		// Samo JEDNA ponuda može biti prihvaćena: atomski UPDATE ... WHERE claim_company = 0
		// (dva klika / dva korisnika iste firme u istoj sekundi – drugi dobija "oglas je već dodeljen").
		if ( fc_listing_claim( $row ) || ! fc_listing_claim_lock( $row->id, (int) $app->company_id ) ) {
			fc_redirect( $back, 'listing_closed' );
		}
		fc_set_application_status( $app->id, 'accepted' );
		fc_close_listing( $row->id, (int) $app->company_id, 'accepted' );
	} else {
		fc_set_application_status( $app->id, 'rejected' );
	}
	fc_notify_application_status( $app->id );
	fc_redirect( $back, 'application_updated' );
}

add_action( 'admin_post_fc_application_withdraw', 'fc_handle_application_withdraw' );

/**
 * Firma povlači svoju prijavu (samo dok je na čekanju).
 */
function fc_handle_application_withdraw() {
	$back = fc_dashboard_url( 'applications' );
	$app  = fc_get_application( absint( $_POST['application_id'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! is_user_logged_in() || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_wpnonce'] ), 'fc_application_withdraw' ) || ! $app ) {
		fc_redirect( $back, 'invalid_request' );
	}
	if ( (int) $app->company_id !== fc_get_user_company_id() || 'pending' !== $app->status ) {
		fc_redirect( $back, 'no_access' );
	}
	fc_set_application_status( $app->id, 'withdrawn' );
	fc_redirect( $back, 'application_updated' );
}

add_action( 'admin_post_fc_listing_reopen', 'fc_handle_listing_reopen' );

/**
 * Vlasnik oglasa (ili admin) ponovo otvara zatvoren oglas.
 */
function fc_handle_listing_reopen() {
	$row = fc_application_request_listing( 'fc_listing_reopen' );
	if ( ! fc_user_can_manage_listing( $row ) ) {
		fc_redirect( fc_listing_url( $row ), 'no_access' );
	}
	fc_reopen_listing( $row->id );
	$back = fc_back_url( fc_listing_url( $row ) );
	fc_redirect( $back, 'listing_reopened' );
}
