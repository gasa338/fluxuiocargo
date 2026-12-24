<?php
/**
 * OBRADA FORMI POSLOVA (admin-post.php). Svaka akcija proverava nonce, ulogu firme i trenutni status.
 *
 *   fc_job_offer          nalogodavac nudi svoj utovar izabranom prevozniku (status offered)
 *   fc_job_offer_answer   prevoznik prihvata (atomski – samo prvi) ili odbija ponudu; nalogodavac može da je povuče
 *   fc_job_order          nalogodavac šalje nalog za prevoz (reserved → ordered; može da ga ispravi dok nije potvrđen)
 *   fc_job_confirm        prevoznik šalje potvrdu prevoza (ordered → confirmed)
 *   fc_job_complete       bilo koja strana: realizovano (confirmed → completed)
 *   fc_job_cancel         bilo koja strana otkazuje posao u toku (oglas se ponovo otvara)
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Zajednička provera za akcije nad postojećim poslom.
 *
 * @param string $nonce Akcija nonce-a.
 * @return object Posao.
 */
function fc_job_request( $nonce ) {
	$job  = fc_get_job( absint( $_POST['job_id'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$back = $job ? fc_job_url( $job ) : fc_page_url( 'jobs' );
	if ( ! is_user_logged_in() ) {
		fc_redirect( fc_page_url( 'login' ), 'login_required' );
	}
	if ( ! $job || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_wpnonce'] ), $nonce ) ) {
		fc_redirect( $back, 'invalid_request' );
	}
	if ( ! fc_user_can_act_on_job( $job ) ) {
		fc_redirect( $back, 'no_access' );
	}
	return $job;
}

/**
 * URL posla u tabu Poslovi.
 *
 * @param object $job Posao.
 * @return string
 */
function fc_job_url( $job ) {
	return fc_page_url( 'jobs', array( 'id' => (int) $job->id ) );
}

/**
 * Da li firma sme da dobije ponudu (postoji, nije blokirana, nije moja).
 *
 * @param int $company_id Firma.
 * @return bool
 */
function fc_job_can_offer_to( $company_id ) {
	$c = fc_get_company( $company_id );
	return $c && ! (int) $c->blocked && (int) $c->id !== fc_get_user_company_id() && 'shipper' !== $c->type;
}

add_action( 'admin_post_fc_job_offer', 'fc_handle_job_offer' );

/**
 * Nalogodavac nudi utovar izabranom prevozniku.
 */
function fc_handle_job_offer() {
	$back = fc_back_url( fc_page_url( 'jobs' ) );
	if ( ! is_user_logged_in() ) {
		fc_redirect( fc_page_url( 'login' ), 'login_required' );
	}
	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_wpnonce'] ), 'fc_job_offer' ) ) {
		fc_redirect( $back, 'invalid_request' );
	}
	$row        = fc_get_listing( 'load', absint( $_POST['post_id'] ?? 0 ) );
	$carrier_id = absint( $_POST['company_id'] ?? 0 );
	if ( ! fc_direct_offers_enabled() || ! $row || ! fc_user_can_manage_listing( $row ) || ! fc_job_can_offer_to( $carrier_id ) ) {
		fc_redirect( $back, 'no_access' );
	}
	if ( fc_listing_claim( $row ) ) {
		fc_redirect( $back, 'job_taken' );
	}
	// Ista ponuda istom prevozniku samo jednom (dok čeka odgovor).
	foreach ( fc_get_jobs( array( 'post_id' => $row->id, 'status' => 'offered' ) ) as $postojeci ) {
		if ( (int) $postojeci->carrier_company_id === $carrier_id ) {
			fc_redirect( fc_job_url( $postojeci ), 'job_offered' );
		}
	}

	$id = fc_job_create(
		array(
			'post_id'            => (int) $row->id,
			'kind'               => 'load',
			'shipper_company_id' => (int) $row->company_id,
			'carrier_company_id' => $carrier_id,
			'owner_company_id'   => (int) $row->company_id,
			'origin'             => 'offer',
			'status'             => 'offered',
			'price'              => '' !== trim( (string) ( $_POST['price'] ?? '' ) ) ? fc_num( wp_unslash( $_POST['price'] ) ) : (float) $row->price,
			'currency'           => isset( fc_currencies()[ $_POST['currency'] ?? '' ] ) ? sanitize_key( $_POST['currency'] ) : $row->currency,
			'message'            => sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) ),
		)
	);
	fc_job_notify( $id, 'posao-ponuda' );
	fc_istorija_dodaj( (int) $row->company_id, 'job_offered', sprintf( 'Teret %s ponuđen firmi %s', $row->code, fc_get_company( $carrier_id )->name ), 'load', (int) $row->id );
	fc_redirect( fc_job_url( fc_get_job( $id ) ), 'job_offered' );
}

add_action( 'admin_post_fc_job_offer_answer', 'fc_handle_job_offer_answer' );

/**
 * Odgovor na ponudu: prevoznik prihvata/odbija, nalogodavac povlači.
 */
function fc_handle_job_offer_answer() {
	$job      = fc_job_request( 'fc_job_offer_answer' );
	$odgovor  = sanitize_key( $_POST['answer'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
	$uloga    = fc_job_role( $job );
	$back     = fc_job_url( $job );
	if ( 'offered' !== $job->status ) {
		fc_redirect( $back, 'job_invalid' );
	}

	if ( 'withdraw' === $odgovor && 'shipper' === $uloga ) {
		fc_job_set_status( $job->id, 'withdrawn' );
		fc_redirect( $back, 'job_withdrawn' );
	}
	if ( 'carrier' !== $uloga ) {
		fc_redirect( $back, 'no_access' );
	}
	if ( 'decline' === $odgovor ) {
		fc_job_set_status( $job->id, 'declined' );
		fc_job_notify( $job->id, 'posao-status' );
		fc_redirect( $back, 'job_declined' );
	}

	// Prihvatanje: atomsko zaključavanje oglasa – ako je u međuvremenu dodeljen drugome, ne prolazi.
	if ( ! fc_listing_claim_lock( (int) $job->post_id, (int) $job->carrier_company_id ) ) {
		fc_job_set_status( $job->id, 'withdrawn' );
		fc_redirect( $back, 'job_taken' );
	}
	fc_close_listing( (int) $job->post_id, (int) $job->carrier_company_id, 'offer' ); // → fc_listing_claimed → posao "reserved".
	fc_redirect( $back, 'job_accepted' );
}

add_action( 'admin_post_fc_job_order', 'fc_handle_job_order' );

/**
 * Nalogodavac šalje (ili ispravlja) nalog za prevoz.
 */
function fc_handle_job_order() {
	$job  = fc_job_request( 'fc_job_order' );
	$back = fc_job_url( $job );
	if ( 'shipper' !== fc_job_role( $job ) || ! in_array( $job->status, array( 'reserved', 'ordered' ), true ) ) {
		fc_redirect( $back, 'job_invalid' );
	}
	$raw   = wp_unslash( $_POST['nalog'] ?? array() ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$nalog = fc_job_clean_fields( fc_job_order_fields(), (array) $raw );
	if ( is_wp_error( $nalog ) ) {
		fc_redirect( $back, 'required_fields' );
	}
	$ispravka = 'ordered' === $job->status;
	fc_job_update(
		$job->id,
		array(
			'order_no'      => $job->order_no ? $job->order_no : fc_job_order_number( $job ),
			'order_data'    => $nalog,
			'order_at'      => current_time( 'mysql' ),
			'order_user_id' => get_current_user_id(),
			'price'         => fc_num( $nalog['cena'] ),
			'currency'      => $nalog['valuta'],
		)
	);
	if ( ! $ispravka ) {
		fc_job_set_status( $job->id, 'ordered' );
	}
	fc_job_notify( $job->id, 'posao-nalog' );
	fc_redirect( $back, 'job_order_sent' );
}

add_action( 'admin_post_fc_job_confirm', 'fc_handle_job_confirm' );

/**
 * Prevoznik šalje potvrdu prevoza.
 */
function fc_handle_job_confirm() {
	$job  = fc_job_request( 'fc_job_confirm' );
	$back = fc_job_url( $job );
	if ( 'carrier' !== fc_job_role( $job ) || 'ordered' !== $job->status ) {
		fc_redirect( $back, 'job_invalid' );
	}
	$raw     = wp_unslash( $_POST['potvrda'] ?? array() ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$potvrda = fc_job_clean_fields( fc_job_confirm_fields(), (array) $raw );
	if ( is_wp_error( $potvrda ) ) {
		fc_redirect( $back, 'required_fields' );
	}
	fc_job_set_status(
		$job->id,
		'confirmed',
		array(
			'confirm_data'    => $potvrda,
			'confirmed_at'    => current_time( 'mysql' ),
			'confirm_user_id' => get_current_user_id(),
		)
	);
	fc_job_notify( $job->id, 'posao-potvrda' );
	fc_redirect( $back, 'job_confirmed' );
}

add_action( 'admin_post_fc_job_complete', 'fc_handle_job_complete' );

/**
 * Realizovano.
 */
function fc_handle_job_complete() {
	$job  = fc_job_request( 'fc_job_complete' );
	$back = fc_job_url( $job );
	if ( 'confirmed' !== $job->status ) {
		fc_redirect( $back, 'job_invalid' );
	}
	fc_job_set_status( $job->id, 'completed', array( 'completed_at' => current_time( 'mysql' ) ) );
	fc_job_notify( $job->id, 'posao-status' );
	fc_redirect( $back, 'job_completed' );
}

add_action( 'admin_post_fc_job_cancel', 'fc_handle_job_cancel' );

/**
 * Otkazivanje posla u toku – oglas se ponovo otvara za ostale.
 */
function fc_handle_job_cancel() {
	$job  = fc_job_request( 'fc_job_cancel' );
	$back = fc_job_url( $job );
	if ( ! in_array( $job->status, fc_job_active_statuses(), true ) ) {
		fc_redirect( $back, 'job_invalid' );
	}
	fc_job_set_status(
		$job->id,
		'cancelled',
		array(
			'cancelled_at'  => current_time( 'mysql' ),
			'cancelled_by'  => fc_get_user_company_id(),
			'cancel_reason' => sanitize_text_field( wp_unslash( $_POST['reason'] ?? '' ) ), // phpcs:ignore WordPress.Security.NonceVerification
		)
	);
	if ( (int) fc_listing_field( (int) $job->post_id, 'claim_company' ) === (int) ( 'truck' === $job->kind ? $job->shipper_company_id : $job->carrier_company_id ) ) {
		fc_reopen_listing( (int) $job->post_id );
	}
	fc_job_notify( $job->id, 'posao-status' );
	fc_redirect( $back, 'job_cancelled' );
}

/**
 * Mejl drugoj strani (ili obema) o promeni u poslu.
 *
 * @param int    $job_id   Posao.
 * @param string $template posao-ponuda | posao-dodeljen | posao-nalog | posao-potvrda | posao-status.
 */
function fc_job_notify( $job_id, $template ) {
	$job = fc_get_job( $job_id );
	if ( ! $job ) {
		return;
	}
	$moja = fc_get_user_company_id();
	// Primalac: druga strana (za "dodeljen" obe strane).
	$firme = 'posao-dodeljen' === $template ? array( $job->shipper_company_id, $job->carrier_company_id ) : array( $moja && (int) $job->shipper_company_id === $moja ? $job->carrier_company_id : $job->shipper_company_id );
	foreach ( array_unique( array_map( 'intval', $firme ) ) as $firma_id ) {
		fc_send_email(
			fc_company_emails( $firma_id ),
			$template,
			array(
				'job'     => $job,
				'row'     => fc_listing_row( (int) $job->post_id ),
				'shipper' => fc_get_company( (int) $job->shipper_company_id ),
				'carrier' => fc_get_company( (int) $job->carrier_company_id ),
				'za'      => (int) $firma_id,
				'link'    => fc_job_url( $job ),
			)
		);
	}
}
