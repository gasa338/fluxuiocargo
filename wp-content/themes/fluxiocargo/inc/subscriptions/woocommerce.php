<?php
/**
 * WooCommerce integracija - naplata pretplate isključivo preko sajta.
 *
 * Podešavanje (jednom):
 *   1. Napraviti proizvod u WooCommerce-u (virtuelan), npr. "Pretplata - 1 mesec", cena 2.500 RSD.
 *   2. U proizvodu, tab "Opšte", popuniti "Pretplata - broj meseci" = 1.
 *   3. U Opcijama teme > Pretplata izabrati taj proizvod.
 *
 * Tok:
 *   - Dugme "Plati / Produži" vodi na fc_renew_url() -> korpa se prazni, dodaje se proizvod, ide se na checkout.
 *   - Na checkout-u porudžbina dobija meta _fc_company_id (firma ulogovanog korisnika).
 *   - Kada porudžbina pređe u "processing" ili "completed" (plaćeno), poziva se
 *     fc_extend_subscription() - TAČNO JEDNOM po porudžbini (meta _fc_subscription_applied).
 *   - Ako se porudžbina refundira/otkaže nakon primene, administrator ručno koriguje datum u Berza > Firme.
 *
 * Hook: do_action( 'fc_wc_subscription_applied', $order, $company_id, $new_until )
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Da li je WooCommerce aktivan.
 *
 * @return bool
 */
function fc_wc_active() {
	return class_exists( 'WooCommerce' );
}

/**
 * ID proizvoda za pretplatu iz opcija.
 *
 * @return int
 */
function fc_subscription_product_id() {
	return (int) fc_option( 'subscription_product' );
}

/**
 * URL za plaćanje/produženje pretplate (direktno na checkout).
 *
 * @return string
 */
function fc_renew_url() {
	$product_id = fc_subscription_product_id();
	if ( ! fc_wc_active() || ! $product_id ) {
		return fc_page_url( 'contact' );
	}
	return add_query_arg( 'fc_renew', $product_id, wc_get_checkout_url() );
}

/**
 * Cena pretplate za prikaz (iz proizvoda ili iz opcije "price_label").
 *
 * @return string HTML
 */
function fc_subscription_price_html() {
	if ( fc_wc_active() && fc_subscription_product_id() ) {
		$product = wc_get_product( fc_subscription_product_id() );
		if ( $product ) {
			return $product->get_price_html();
		}
	}
	return esc_html( fc_option( 'price_label' ) );
}

/**
 * ?fc_renew=ID - prazni korpu i dodaje proizvod pretplate.
 */
add_action(
	'template_redirect',
	function () {
		if ( ! fc_wc_active() || empty( $_GET['fc_renew'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		if ( ! is_user_logged_in() ) {
			fc_redirect( fc_page_url( 'login', array( 'redirect_to' => rawurlencode( fc_renew_url() ) ) ), 'login_required' );
		}
		$product_id = absint( $_GET['fc_renew'] ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( $product_id !== fc_subscription_product_id() || ! WC()->cart ) {
			return;
		}
		WC()->cart->empty_cart();
		WC()->cart->add_to_cart( $product_id, 1 );
		wp_safe_redirect( wc_get_checkout_url() );
		exit;
	},
	5
);

/**
 * Polje "Pretplata - broj meseci" u proizvodu (tab Opšte).
 */
add_action(
	'woocommerce_product_options_general_product_data',
	function () {
		woocommerce_wp_text_input(
			array(
				'id'                => '_fc_subscription_months',
				'label'             => __( 'Pretplata - broj meseci', 'fluxiocargo' ),
				'description'       => __( 'Ako je popunjeno, kupovina ovog proizvoda produžava pretplatu firme na berzi.', 'fluxiocargo' ),
				'desc_tip'          => true,
				'type'              => 'number',
				'custom_attributes' => array( 'min' => 0, 'step' => 1 ),
			)
		);
	}
);

add_action(
	'woocommerce_admin_process_product_object',
	function ( $product ) {
		if ( isset( $_POST['_fc_subscription_months'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$product->update_meta_data( '_fc_subscription_months', absint( $_POST['_fc_subscription_months'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
	}
);

/**
 * Proizvod pretplate se može kupiti samo kada je korisnik ulogovan i član firme.
 */
add_filter(
	'woocommerce_add_to_cart_validation',
	function ( $passed, $product_id ) {
		$months = (int) get_post_meta( $product_id, '_fc_subscription_months', true );
		if ( $months > 0 && ! fc_get_user_company_id() ) {
			wc_add_notice( __( 'Pretplatu može kupiti samo registrovana firma. Prijavite se.', 'fluxiocargo' ), 'error' );
			return false;
		}
		return $passed;
	},
	10,
	2
);

/**
 * Na checkout-u: veži porudžbinu za firmu i popuni podatke firme za račun.
 */
add_action(
	'woocommerce_checkout_create_order',
	function ( $order ) {
		$company_id = fc_get_user_company_id();
		if ( $company_id ) {
			$order->update_meta_data( '_fc_company_id', $company_id );
		}
	}
);

add_filter(
	'woocommerce_checkout_get_value',
	function ( $value, $input ) {
		if ( null !== $value && '' !== $value ) {
			return $value;
		}
		$company = fc_current_company();
		if ( ! $company ) {
			return $value;
		}
		$map = array(
			'billing_company'   => $company->name,
			'billing_address_1' => $company->address,
			'billing_city'      => $company->city,
			'billing_postcode'  => $company->zip,
			'billing_country'   => $company->country,
			'billing_phone'     => $company->phone,
		);
		return $map[ $input ] ?? $value;
	},
	10,
	2
);

/**
 * Plaćena porudžbina -> produži pretplatu.
 */
add_action( 'woocommerce_order_status_processing', 'fc_wc_apply_subscription' );
add_action( 'woocommerce_order_status_completed', 'fc_wc_apply_subscription' );

/**
 * Primeni pretplatu iz porudžbine (samo jednom).
 *
 * @param int $order_id Porudžbina.
 */
function fc_wc_apply_subscription( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || $order->get_meta( '_fc_subscription_applied' ) ) {
		return;
	}

	$months = 0;
	foreach ( $order->get_items() as $item ) {
		$product_months = (int) get_post_meta( $item->get_product_id(), '_fc_subscription_months', true );
		$months        += $product_months * max( 1, (int) $item->get_quantity() );
	}
	if ( $months < 1 ) {
		return;
	}

	$company_id = (int) $order->get_meta( '_fc_company_id' );
	if ( ! $company_id ) {
		$company_id = fc_get_user_company_id( $order->get_customer_id() );
	}
	if ( ! $company_id ) {
		$order->add_order_note( __( 'Berza: porudžbina nije povezana ni sa jednom firmom - pretplata NIJE produžena.', 'fluxiocargo' ) );
		return;
	}

	$until = fc_extend_subscription(
		$company_id,
		$months,
		array(
			'order_id' => $order->get_id(),
			'user_id'  => $order->get_customer_id(),
			'amount'   => $order->get_total(),
			'currency' => $order->get_currency(),
			'source'   => 'woocommerce',
		)
	);

	$order->update_meta_data( '_fc_subscription_applied', $until );
	/* translators: %s: datum */
	$order->add_order_note( sprintf( __( 'Berza: pretplata produžena do %s.', 'fluxiocargo' ), fc_date( $until ) ) );
	$order->save();

	do_action( 'fc_wc_subscription_applied', $order, $company_id, $until );
}

/**
 * Nakon plaćanja ("Hvala" strana) - dugme za povratak na berzu.
 */
add_action(
	'woocommerce_thankyou',
	function ( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || ! $order->get_meta( '_fc_company_id' ) ) {
			return;
		}
		printf(
			'<p class="mt-6"><a class="fc-btn" href="%s">%s</a></p>',
			esc_url( fc_dashboard_url( 'billing' ) ),
			esc_html__( 'Nazad na Moj nalog', 'fluxiocargo' )
		);
	}
);
