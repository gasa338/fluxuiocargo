<?php
/**
 * PRETPLATA - pravila i produžavanje.
 *
 * Pravila (vrednosti su u Opcijama teme > Pretplata):
 *   - Pretplata se vodi na FIRMI (fc_companies.subscription_until = poslednji dan važenja).
 *   - Jedna uplata = 1 mesec (ili broj meseci podešen na WooCommerce proizvodu).
 *   - Nakon isteka postoji "grace period" (podrazumevano 2 dana) - nalog i dalje radi.
 *   - Nakon grace perioda nalog je "expired": korisnik može da se prijavi samo da bi platio.
 *   - Uplata u toku grace perioda produžava od datuma isteka (ne od dana uplate),
 *     uplata nakon isteka produžava od danas.
 *
 * Statusi (fc_subscription_status()):
 *   trial    probni period posle registracije (nema nijedne uplate)
 *   promo    pristup zahvaljujući generalnom promo periodu (inc/promo/general.php)
 *   active   plaćeno, nije isteklo
 *   grace    isteklo, ali je u gratis danima
 *   expired  isteklo i prošao grace period (ili nikad nije plaćeno)
 *
 * "Kraj pretplate" je uvek fc_subscription_until( $company ) = MAX(subscription_until, kraj promo perioda).
 *
 * Funkcije:
 *   fc_subscription_status( $company )
 *   fc_subscription_days_left( $company )    dana do isteka (negativno = isteklo)
 *   fc_grace_until( $company )               poslednji dan grace perioda
 *   fc_extend_subscription( $company_id, $months, $args )
 *   fc_subscription_status_label( $status )
 *   fc_get_company_payments( $company_id )
 *
 * Hook: do_action( 'fc_subscription_extended', $company_id, $new_until, $payment_id, $args )
 *
 * Dokumentacija: docs/NAPLATA.md
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Broj gratis dana nakon isteka.
 *
 * @return int
 */
function fc_grace_days() {
	return max( 0, (int) fc_option( 'grace_days' ) );
}

/**
 * Status pretplate firme.
 *
 * @param object|int $company Firma ili ID.
 * @return string trial|active|grace|expired
 */
function fc_subscription_status( $company ) {
	$company = is_object( $company ) ? $company : fc_get_company( $company );
	$until   = fc_subscription_until( $company );
	if ( ! $company || ! $until ) {
		return 'expired';
	}

	$today = wp_date( 'Y-m-d' );

	if ( $today <= $until ) {
		if ( fc_company_in_promo( $company ) ) {
			$status = 'promo';
		} else {
			$status = fc_company_has_payments( $company->id ) ? 'active' : 'trial';
		}
	} elseif ( $today <= fc_grace_until( $company ) ) {
		$status = 'grace';
	} else {
		$status = 'expired';
	}

	return apply_filters( 'fc_subscription_status', $status, $company );
}

/**
 * Poslednji dan grace perioda (Y-m-d).
 *
 * @param object $company Firma.
 * @return string
 */
function fc_grace_until( $company ) {
	$until = fc_subscription_until( $company );
	if ( ! $until ) {
		return '';
	}
	return wp_date( 'Y-m-d', strtotime( $until . ' +' . fc_grace_days() . ' days' ) );
}

/**
 * Dana do isteka (0 = ističe danas, negativno = isteklo pre X dana).
 *
 * @param object $company Firma.
 * @return int|null null ako nema datuma.
 */
function fc_subscription_days_left( $company ) {
	$until = fc_subscription_until( $company );
	if ( ! $until ) {
		return null;
	}
	$today = new DateTime( wp_date( 'Y-m-d' ) );
	$until = new DateTime( $until );
	return (int) $today->diff( $until )->format( '%r%a' );
}

/**
 * Naziv statusa za prikaz.
 *
 * @param string $status Status.
 * @return string
 */
function fc_subscription_status_label( $status ) {
	$labels = array(
		'trial'   => __( 'Probni period', 'fluxiocargo' ),
		'promo'   => __( 'Promo period', 'fluxiocargo' ),
		'active'  => __( 'Aktivna', 'fluxiocargo' ),
		'grace'   => __( 'Istekla - gratis period', 'fluxiocargo' ),
		'expired' => __( 'Istekla', 'fluxiocargo' ),
	);
	return $labels[ $status ] ?? $status;
}

/**
 * Da li firma ima bar jednu uplatu.
 *
 * @param int $company_id Firma.
 * @return bool
 */
function fc_company_has_payments( $company_id ) {
	global $wpdb;
	static $cache = array();
	if ( ! isset( $cache[ $company_id ] ) ) {
		$cache[ $company_id ] = (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . fc_table( 'payments' ) . ' WHERE company_id = %d LIMIT 1', $company_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	}
	return $cache[ $company_id ];
}

/**
 * Produžava pretplatu firme i upisuje uplatu u istoriju.
 *
 * Od kog datuma se računa:
 *   - ako je pretplata aktivna ili u grace periodu  -> od dana posle isteka (subscription_until + 1)
 *   - ako je istekla ili ne postoji                 -> od danas
 *
 * @param int   $company_id Firma.
 * @param int   $months     Broj meseci.
 * @param array $args       order_id, user_id, amount, currency, source, note.
 * @return string Novi datum isteka (Y-m-d).
 */
function fc_extend_subscription( $company_id, $months = 1, $args = array() ) {
	global $wpdb;
	$company = fc_get_company( $company_id );
	if ( ! $company ) {
		return '';
	}

	$today  = wp_date( 'Y-m-d' );
	$status = fc_subscription_status( $company );

	$current = fc_subscription_until( $company ); // Uključuje i kraj promo perioda.
	if ( in_array( $status, array( 'active', 'trial', 'promo', 'grace' ), true ) && $current ) {
		$start = wp_date( 'Y-m-d', strtotime( $current . ' +1 day' ) );
	} else {
		$start = $today;
	}

	// Kraj = start + X meseci - 1 dan (npr. 15.03. -> 14.04.).
	$until = fc_add_months( $start, max( 1, (int) $months ) );
	$until = wp_date( 'Y-m-d', strtotime( $until . ' -1 day' ) );
	$until = apply_filters( 'fc_subscription_new_until', $until, $company, $months, $args );

	fc_update_company( $company_id, array( 'subscription_until' => $until ) );

	$wpdb->insert(
		fc_table( 'payments' ),
		array(
			'company_id'  => $company_id,
			'user_id'     => absint( $args['user_id'] ?? 0 ),
			'order_id'    => absint( $args['order_id'] ?? 0 ),
			'source'      => sanitize_key( $args['source'] ?? 'woocommerce' ),
			'months'      => max( 1, (int) $months ),
			'amount'      => (float) ( $args['amount'] ?? 0 ),
			'currency'    => sanitize_text_field( $args['currency'] ?? 'RSD' ),
			'period_from' => $start,
			'period_to'   => $until,
			'note'        => sanitize_text_field( $args['note'] ?? '' ),
			'created_at'  => current_time( 'mysql' ),
		)
	);
	$payment_id = (int) $wpdb->insert_id;

	// Potvrda mejlom.
	fc_send_email(
		fc_company_emails( $company_id ),
		'subscription-extended',
		array(
			'company' => fc_get_company( $company_id ),
			'from'    => $start,
			'until'   => $until,
		)
	);

	do_action( 'fc_subscription_extended', $company_id, $until, $payment_id, $args );
	return $until;
}

/**
 * Istorija uplata firme.
 *
 * @param int $company_id Firma.
 * @return array
 */
function fc_get_company_payments( $company_id ) {
	global $wpdb;
	return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . fc_table( 'payments' ) . ' WHERE company_id = %d ORDER BY id DESC', $company_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/**
 * Dodaje mesece bez "prelivanja" (31.01. + 1 mesec = 28.02., a ne 03.03.).
 *
 * @param string $date   Y-m-d.
 * @param int    $months Broj meseci.
 * @return string Y-m-d
 */
function fc_add_months( $date, $months ) {
	$d     = new DateTime( $date );
	$day   = (int) $d->format( 'j' );
	$first = ( clone $d )->modify( 'first day of this month' )->modify( '+' . (int) $months . ' months' );
	$last  = (int) $first->format( 't' );
	return $first->setDate( (int) $first->format( 'Y' ), (int) $first->format( 'n' ), min( $day, $last ) )->format( 'Y-m-d' );
}

/**
 * Član sa isteklom pretplatom koji pokuša da otvori formu za novi oglas
 * preusmerava se na tab "Pretplata" (lista oglasa ostaje vidljiva kao gostima).
 */
add_action(
	'template_redirect',
	function () {
		if ( ! is_user_logged_in() || fc_user_has_access() ) {
			return;
		}
		if ( in_array( fc_current_page_key(), array( 'my_loads', 'my_trucks', 'my_warehouses', 'my_services' ), true ) && in_array( fc_request( 'action' ), array( 'new', 'edit' ), true ) ) {
			fc_redirect( fc_dashboard_url( 'billing' ), 'subscription_req' );
		}
	}
);
