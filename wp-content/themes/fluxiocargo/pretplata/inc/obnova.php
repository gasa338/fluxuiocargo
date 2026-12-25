<?php
/**
 * AUTOMATSKA OBNOVA PRETPLATE – firma bira da li se mesečna pretplata obnavlja sama ili ne.
 *
 * Ko menja: SAMO VLASNIK firme (Moj nalog → Pretplata), administrator naloga i zaposleni vide stanje.
 * Svaka promena (uključeno/isključeno) šalje ZVANIČNU POTVRDU mejlom (vlasnik + zvanični mejl firme),
 * sa datumom isteka i šta će se desiti, i upisuje se u istoriju naloga – da kasnije ne bude nesporazuma.
 *
 * Kako se obnavlja (dnevni cron fc_daily_cron → fc_run_auto_renewals):
 *   X dana pre isteka (opcija auto_renew_days, podrazumevano 3) za firmu sa uključenom obnovom:
 *     1. napravi se WooCommerce porudžbina za proizvod pretplate (na vlasnika, _fc_auto_renew = 1)
 *     2. akcija 'fc_auto_renew_charge' ( $order, $company ) – ovde se kači naplata sačuvane kartice
 *        (gateway sa tokenizacijom, npr. Stripe/WooPayments/banka); kad porudžbina pređe u plaćeno,
 *        postojeća logika (woocommerce.php) produžava pretplatu
 *     3. ako porudžbina nije odmah plaćena → mejl "auto-renew-invoice" sa linkom za plaćanje jednim klikom
 *   Jedna porudžbina po isteku (tabela fc_email_log, tip "autorenew_order"), pa višestruko pokretanje cron-a ne pravi duplikate.
 *   Ako uplata ne stigne, važe uobičajena pravila: 2 gratis dana sa mejlom, pa blokada.
 *
 * Bez WooCommerce-a (ili bez proizvoda) šalje se samo podsetnik sa linkom ka cenovniku.
 *
 * Hookovi: fc_auto_renew_changed ( $company_id, $on, $user_id ), fc_auto_renew_charge ( $order, $company ),
 *          fc_auto_renew_order_created ( $order, $company ).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Da li firma ima uključenu automatsku obnovu.
 *
 * @param object|null $company Firma.
 * @return bool
 */
function fc_auto_renew_on( $company ) {
	return $company && ! empty( $company->auto_renew );
}

/**
 * Koliko dana pre isteka se pravi porudžbina za obnovu.
 *
 * @return int
 */
function fc_auto_renew_days() {
	return max( 0, (int) fc_option( 'auto_renew_days', 3 ) );
}

add_action( 'admin_post_fc_auto_renew', 'fc_handle_auto_renew' );

/**
 * Vlasnik uključuje/isključuje automatsku obnovu.
 */
function fc_handle_auto_renew() {
	$back = fc_dashboard_url( 'billing' );
	if ( ! is_user_logged_in() ) {
		fc_redirect( fc_page_url( 'login' ), 'login_required' );
	}
	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_wpnonce'] ), 'fc_auto_renew' ) ) {
		fc_redirect( $back, 'invalid_request' );
	}
	if ( ! fc_is_company_owner() ) {
		fc_redirect( $back, 'no_access' );
	}
	$company = fc_current_company();
	if ( ! $company ) {
		fc_redirect( $back, 'no_access' );
	}
	$on = ! empty( $_POST['auto_renew'] );
	if ( (bool) $company->auto_renew === $on ) {
		fc_redirect( $back, $on ? 'auto_renew_on' : 'auto_renew_off' );
	}
	fc_set_auto_renew( (int) $company->id, $on, get_current_user_id() );
	fc_redirect( $back, $on ? 'auto_renew_on' : 'auto_renew_off' );
}

/**
 * Menja stanje automatske obnove + potvrda mejlom + istorija.
 *
 * @param int  $company_id Firma.
 * @param bool $on         Uključeno.
 * @param int  $user_id    Ko je promenio.
 */
function fc_set_auto_renew( $company_id, $on, $user_id = 0 ) {
	fc_update_company(
		$company_id,
		array(
			'auto_renew'         => $on ? 1 : 0,
			'auto_renew_changed' => current_time( 'mysql' ),
		)
	);
	$company = fc_get_company( $company_id );
	$user    = get_userdata( $user_id );

	fc_istorija_dodaj(
		$company_id,
		'auto_renew',
		$on ? __( 'Uključena automatska obnova pretplate', 'fluxiocargo' ) : __( 'Isključena automatska obnova pretplate', 'fluxiocargo' ),
		'',
		0,
		$user_id
	);

	fc_send_email(
		fc_company_emails( $company_id ),
		'auto-renew-changed',
		array(
			'company'  => $company,
			'on'       => $on,
			'until'    => fc_subscription_until( $company ),
			'days'     => fc_auto_renew_days(),
			'by'       => $user ? $user->display_name : '',
			'when'     => current_time( 'mysql' ),
			'link'     => fc_dashboard_url( 'billing' ),
		)
	);
	do_action( 'fc_auto_renew_changed', (int) $company_id, (bool) $on, (int) $user_id );
}

add_action( 'fc_daily_cron', 'fc_run_auto_renewals', 5 );

/**
 * Pravi porudžbine za obnovu (X dana pre isteka) i šalje link za plaćanje.
 *
 * @return int Broj obrađenih firmi.
 */
function fc_run_auto_renewals() {
	global $wpdb;
	$today = wp_date( 'Y-m-d' );
	$to    = wp_date( 'Y-m-d', strtotime( '+' . fc_auto_renew_days() . ' days' ) );

	$companies = array_filter(
		array_map(
			'fc_get_company',
			fc_company_ids(
				array(
					array( 'key' => '_fc_auto_renew', 'value' => 1 ),
					array( 'key' => '_fc_blocked', 'value' => 1, 'compare' => '!=' ),
				)
			)
		)
	);
	$done      = 0;
	foreach ( $companies as $company ) {
		$until = fc_subscription_until( $company );
		// Obnova kreće X dana pre isteka, a važi i za gratis dane (ako uplata još nije stigla).
		if ( ! $until || $until > $to || $today > fc_grace_until( $company ) ) {
			continue;
		}
		// Jednom po datumu isteka.
		$inserted = $wpdb->query(
			$wpdb->prepare(
				'INSERT IGNORE INTO ' . fc_table( 'email_log' ) . ' (company_id, email_type, ref_date, sent_to, created_at) VALUES (%d, %s, %s, %s, %s)', // phpcs:ignore WordPress.DB.PreparedSQL
				$company->id,
				'autorenew_order',
				$until,
				'',
				current_time( 'mysql' )
			)
		);
		if ( ! $inserted ) {
			continue;
		}
		fc_auto_renew_company( $company, $until );
		++$done;
	}
	return $done;
}

/**
 * Obnova jedne firme: porudžbina + pokušaj naplate + mejl sa linkom.
 *
 * @param object $company Firma.
 * @param string $until   Trenutni kraj pretplate.
 */
function fc_auto_renew_company( $company, $until ) {
	$pay_url = fc_renew_url();
	$order   = null;

	if ( fc_wc_active() && fc_subscription_product_id() && function_exists( 'wc_create_order' ) ) {
		$product = wc_get_product( fc_subscription_product_id() );
		if ( $product ) {
			$order = wc_create_order( array( 'customer_id' => (int) $company->owner_user_id ) );
			$order->add_product( $product, 1 );
			$order->set_billing_company( $company->name );
			$order->set_billing_email( $company->email ? $company->email : ( get_userdata( $company->owner_user_id ) ? get_userdata( $company->owner_user_id )->user_email : '' ) );
			$order->set_billing_city( $company->city );
			$order->set_billing_address_1( $company->address );
			$order->set_billing_postcode( $company->zip );
			$order->set_billing_country( $company->country );
			$order->update_meta_data( '_fc_company_id', (int) $company->id );
			$order->update_meta_data( '_fc_auto_renew', 1 );
			$order->calculate_totals();
			$order->set_status( 'pending' );
			$order->add_order_note( sprintf( __( 'Berza: automatska obnova pretplate (ističe %s).', 'fluxiocargo' ), fc_date( $until ) ) );
			$order->save();
			do_action( 'fc_auto_renew_order_created', $order, $company );

			// Naplata sačuvane kartice (gateway sa tokenizacijom se kači ovde).
			do_action( 'fc_auto_renew_charge', $order, $company );
			$order = wc_get_order( $order->get_id() );
			if ( $order->is_paid() ) {
				return; // Plaćeno – pretplata je već produžena, kupac dobija WooCommerce potvrdu i "subscription-extended".
			}
			$pay_url = $order->get_checkout_payment_url();
		}
	}

	fc_send_email(
		fc_company_emails( $company->id ),
		'auto-renew-invoice',
		array(
			'company' => $company,
			'until'   => $until,
			'order'   => $order,
			'pay_url' => $pay_url,
			'grace'   => fc_grace_until( $company ),
		)
	);
}

/**
 * Kad je automatska obnova uključena, i postojeći podsetnici to pominju (pretplata/inc/podsetnici.php).
 */
add_filter(
	'fc_email_args',
	function ( $args, $template ) {
		if ( 0 === strpos( $template, 'subscription-' ) && ! empty( $args['company'] ) && ! isset( $args['auto_renew'] ) ) {
			$args['auto_renew'] = fc_auto_renew_on( $args['company'] );
		}
		return $args;
	},
	10,
	2
);
