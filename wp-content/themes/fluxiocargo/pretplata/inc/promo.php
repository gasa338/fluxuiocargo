<?php
/**
 * GENERALNI PROMO PERIOD - besplatan pun pristup berzi u periodu od-do.
 *
 * Podešava se u: Berza > Promocije (opcije promo_enabled, promo_from, promo_to, promo_scope, promo_label).
 *
 *   promo_scope = all   važi za sve firme
 *   promo_scope = new   važi samo za firme registrovane u toku promo perioda
 *
 * Kako radi sa pretplatom:
 *   "Efektivni" kraj pretplate firme = MAX( subscription_until, poslednji dan promo perioda ).
 *   Sve ostalo (gratis 2 dana, podsetnici mejlom pre isteka i u gratis periodu, blokada)
 *   računa se od tog datuma - pa i kad promo period istekne, klijent dobija iste mejlove
 *   i iste 2 gratis dane kao kod obične pretplate.
 *   Uplata u toku promo perioda se nastavlja na kraj promo perioda (klijent ne gubi plaćene dane).
 *
 * Funkcije:
 *   fc_general_promo()                     podešavanja [enabled, from, to, scope, label]
 *   fc_general_promo_active()              promo traje danas
 *   fc_promo_applies_to( $company )        promo važi za firmu (bez obzira na datum)
 *   fc_subscription_until( $company )      efektivni poslednji dan pretplate (Y-m-d ili '')
 *   fc_company_in_promo( $company )        firma danas koristi berzu zahvaljujući promo periodu
 *
 * Filter: fc_promo_applies_to ( $applies, $company )
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Podešavanja generalnog promo perioda.
 *
 * @return array
 */
function fc_general_promo() {
	return array(
		'enabled' => (bool) fc_option( 'promo_enabled' ),
		'from'    => (string) fc_clean_date( fc_option( 'promo_from' ) ),
		'to'      => (string) fc_clean_date( fc_option( 'promo_to' ) ),
		'scope'   => 'new' === fc_option( 'promo_scope' ) ? 'new' : 'all',
		'label'   => (string) fc_option( 'promo_label' ),
	);
}

/**
 * Da li generalni promo traje danas.
 *
 * @return bool
 */
function fc_general_promo_active() {
	$p     = fc_general_promo();
	$today = wp_date( 'Y-m-d' );
	return $p['enabled'] && $p['from'] && $p['to'] && $p['from'] <= $today && $today <= $p['to'];
}

/**
 * Da li promo period važi za firmu (i da li je uopšte počeo).
 *
 * @param object $company Firma.
 * @return bool
 */
function fc_promo_applies_to( $company ) {
	$p       = fc_general_promo();
	$applies = $company && $p['enabled'] && $p['from'] && $p['to'] && $p['from'] <= wp_date( 'Y-m-d' );

	if ( $applies && 'new' === $p['scope'] ) {
		$created = substr( (string) $company->created_at, 0, 10 );
		$applies = $created >= $p['from'] && $created <= $p['to'];
	}
	return (bool) apply_filters( 'fc_promo_applies_to', $applies, $company );
}

/**
 * Efektivni poslednji dan pretplate: veći od plaćenog/probnog datuma i kraja promo perioda.
 *
 * @param object $company Firma.
 * @return string Y-m-d ili ''.
 */
function fc_subscription_until( $company ) {
	if ( ! $company ) {
		return '';
	}
	$until = (string) $company->subscription_until;
	if ( fc_promo_applies_to( $company ) ) {
		$promo_to = fc_general_promo()['to'];
		$until    = ( ! $until || $promo_to > $until ) ? $promo_to : $until;
	}
	return $until;
}

/**
 * Da li firma danas ima pristup zahvaljujući promo periodu (a ne plaćenoj/probnoj pretplati).
 *
 * @param object $company Firma.
 * @return bool
 */
function fc_company_in_promo( $company ) {
	if ( ! $company || ! fc_general_promo_active() || ! fc_promo_applies_to( $company ) ) {
		return false;
	}
	return empty( $company->subscription_until ) || $company->subscription_until < wp_date( 'Y-m-d' );
}

/**
 * Tekst promo banera (prazno = nema banera).
 *
 * @return string
 */
function fc_general_promo_message() {
	if ( ! fc_general_promo_active() ) {
		return '';
	}
	$p = fc_general_promo();
	/* translators: %s: datum */
	return $p['label'] ? str_replace( '{do}', fc_date( $p['to'] ), $p['label'] ) : sprintf( __( 'PROMO: besplatno korišćenje berze do %s.', 'fluxiocargo' ), fc_date( $p['to'] ) );
}
