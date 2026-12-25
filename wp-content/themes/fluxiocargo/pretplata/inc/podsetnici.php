<?php
/**
 * PODSETNICI ZA PRETPLATU - dnevni WP cron (fc_daily_cron).
 *
 * Svakog dana se proveravaju firme kojima pretplata ističe uskoro ili je istekla:
 *
 *   X dana pre isteka   (X iz opcije "reminder_days", npr. 7,3,1)  -> "subscription-reminder"
 *   na dan isteka                                                   -> "subscription-reminder" (0 dana)
 *   svaki dan grace perioda (npr. 1. i 2. dan)                      -> "subscription-grace"
 *   prvi dan posle grace perioda (nalog blokiran)                   -> "subscription-expired"
 *
 * Datum isteka je "efektivni" (fc_subscription_until) - uključuje i kraj generalnog promo perioda,
 * pa klijenti koji koriste promo dobijaju iste podsetnike pre kraja promo-a i u 2 gratis dana.
 *
 * Svaki mejl se šalje NAJVIŠE JEDNOM po firmi/tipu/datumu isteka (tabela fc_email_log),
 * pa nije problem ako se cron pokrene više puta dnevno.
 *
 * NAPOMENA: WP cron se pokreće pri posetama sajtu. Za tačno vreme na produkciji podesiti
 * pravi cron na serveru:   *\/15 * * * * wget -q -O - https://sajt.com/wp-cron.php?doing_wp_cron
 * i u wp-config.php:       define( 'DISABLE_WP_CRON', true );
 *
 * Ručno pokretanje (testiranje): Berza > Firme > dugme "Pokreni podsetnike sada".
 *
 * Hook: do_action( 'fc_subscription_email_sent', $company, $type, $days_left )
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Zakazuje dnevni cron (poziva se pri aktivaciji teme, a proverava se i na svakom učitavanju admina).
 */
function fc_schedule_cron() {
	if ( ! wp_next_scheduled( 'fc_daily_cron' ) ) {
		// Svaki dan u 07:00 po vremenu sajta.
		$first = strtotime( wp_date( 'Y-m-d' ) . ' 07:00:00 ' . wp_timezone_string() );
		if ( $first < time() ) {
			$first += DAY_IN_SECONDS;
		}
		wp_schedule_event( $first, 'daily', 'fc_daily_cron' );
	}
}
add_action( 'admin_init', 'fc_schedule_cron' );

add_action( 'fc_daily_cron', 'fc_run_subscription_reminders' );

/**
 * Dani pre isteka za podsetnik (iz opcija), npr. [7, 3, 1].
 *
 * @return int[]
 */
function fc_reminder_days() {
	$days = array_map( 'absint', explode( ',', (string) fc_option( 'reminder_days' ) ) );
	return array_values( array_unique( array_filter( $days ) ) );
}

/**
 * Glavna funkcija - prolazi kroz firme i šalje potrebne mejlove.
 *
 * @return int Broj poslatih mejlova.
 */
function fc_run_subscription_reminders() {

	$grace    = fc_grace_days();
	$remind   = fc_reminder_days();
	$max_days = $remind ? max( $remind ) : 0;
	$today    = wp_date( 'Y-m-d' );

	// Samo firme kojima je datum isteka u relevantnom opsegu.
	$from = wp_date( 'Y-m-d', strtotime( $today . ' -' . ( $grace + 1 ) . ' days' ) );
	$to   = wp_date( 'Y-m-d', strtotime( $today . ' +' . $max_days . ' days' ) );

	// Firme kojima je datum isteka u opsegu (meta _fc_subscription_until).
	$ids = fc_company_ids( array( array( 'key' => '_fc_subscription_until', 'value' => array( $from, $to ), 'compare' => 'BETWEEN', 'type' => 'DATE' ) ) );

	// Generalni promo period: firme kojima je kraj promo-a "efektivni" kraj pretplate.
	$promo = fc_general_promo();
	if ( $promo['enabled'] && $promo['from'] && $promo['to'] >= $from && $promo['to'] <= $to ) {
		$promo_args = array();
		if ( 'new' === $promo['scope'] ) {
			$promo_args['date_query'] = array( array( 'after' => $promo['from'] . ' 00:00:00', 'before' => $promo['to'] . ' 23:59:59', 'inclusive' => true ) );
		}
		$promo_ids = fc_company_ids(
			array(
				'relation' => 'OR',
				array( 'key' => '_fc_subscription_until', 'value' => $promo['to'], 'compare' => '<', 'type' => 'DATE' ),
				array( 'key' => '_fc_subscription_until', 'value' => '' ),
				array( 'key' => '_fc_subscription_until', 'compare' => 'NOT EXISTS' ),
			),
			$promo_args
		);
		$ids = array_unique( array_merge( $ids, $promo_ids ) );
	}

	$companies = array();
	foreach ( $ids as $id ) {
		$c = fc_get_company( $id );
		if ( $c && ! $c->blocked ) {
			$companies[] = $c;
		}
	}

	$sent = 0;
	foreach ( $companies as $company ) {
		$days_left = fc_subscription_days_left( $company );
		$type      = fc_reminder_type_for( $days_left, $remind, $grace );
		if ( ! $type ) {
			continue;
		}
		if ( fc_send_subscription_email( $company, $type, $days_left ) ) {
			++$sent;
		}
	}

	update_option( 'fc_reminders_last_run', current_time( 'mysql' ) );
	return $sent;
}

/**
 * Koji mejl (ako ijedan) treba poslati za dati broj dana do isteka.
 *
 * @param int   $days_left Dana do isteka (negativno = isteklo).
 * @param array $remind    Dani za podsetnik.
 * @param int   $grace     Gratis dana.
 * @return string Tip mejla za log ili ''.
 */
function fc_reminder_type_for( $days_left, $remind, $grace ) {
	if ( null === $days_left ) {
		return '';
	}
	if ( $days_left > 0 && in_array( $days_left, $remind, true ) ) {
		return 'reminder_' . $days_left;
	}
	if ( 0 === $days_left ) {
		return 'reminder_0';
	}
	if ( $days_left < 0 && abs( $days_left ) <= $grace ) {
		return 'grace_' . abs( $days_left );
	}
	if ( $days_left === -( $grace + 1 ) ) {
		return 'expired';
	}
	return '';
}

/**
 * Šalje mejl o pretplati ako već nije poslat (upis u fc_email_log ide PRE slanja).
 *
 * @param object $company   Firma.
 * @param string $type      reminder_X | grace_X | expired.
 * @param int    $days_left Dana do isteka.
 * @return bool Poslato.
 */
function fc_send_subscription_email( $company, $type, $days_left ) {
	global $wpdb;

	$emails = fc_company_emails( $company->id );
	if ( ! $emails ) {
		return false;
	}

	// INSERT IGNORE - ako je red već tu (UNIQUE company+type+datum), mejl je već poslat.
	$inserted = $wpdb->query(
		$wpdb->prepare(
			'INSERT IGNORE INTO ' . fc_table( 'email_log' ) . ' (company_id, email_type, ref_date, sent_to, created_at) VALUES (%d, %s, %s, %s, %s)', // phpcs:ignore WordPress.DB.PreparedSQL
			$company->id,
			$type,
			fc_subscription_until( $company ),
			implode( ',', $emails ),
			current_time( 'mysql' )
		)
	);
	if ( ! $inserted ) {
		return false;
	}

	if ( str_starts_with( $type, 'reminder_' ) ) {
		$template = 'subscription-reminder';
	} elseif ( str_starts_with( $type, 'grace_' ) ) {
		$template = 'subscription-grace';
	} else {
		$template = 'subscription-expired';
	}

	fc_send_email(
		$emails,
		$template,
		array(
			'company'     => $company,
			'days_left'   => $days_left,
			'until'       => fc_subscription_until( $company ),
			'is_promo'    => fc_promo_applies_to( $company ) && fc_subscription_until( $company ) === fc_general_promo()['to'] && (string) $company->subscription_until < fc_general_promo()['to'],
			'grace_until' => fc_grace_until( $company ),
			'renew_url'   => fc_renew_url(),
		)
	);

	do_action( 'fc_subscription_email_sent', $company, $type, $days_left );
	return true;
}
