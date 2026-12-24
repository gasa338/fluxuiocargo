<?php
/**
 * Pravila pristupa - KO šta sme da vidi i radi. Sve provere na jednom mestu.
 *
 *   Gost                      vidi listu oglasa (bez firme i detalja), ako je uključeno u opcijama
 *   Član sa aktivnom pretplatom (ili u grace periodu)
 *                             vidi detalje i kontakte, objavljuje oglase
 *   Član sa isteklom pretplatom
 *                             može da se prijavi, vidi "Moj nalog" i plati - ništa drugo
 *   Blokirana firma           isto kao istekla pretplata
 *   Administrator (manage_options)  sve
 *
 * Funkcije:
 *   fc_is_admin_user()
 *   fc_user_has_access( $user_id )          aktivna pretplata ili grace (osnovni uslov za berzu)
 *   fc_user_can_view_details()
 *   fc_user_can_post( $kind )               kind: load|truck|warehouse
 *   fc_user_can_manage_listing( $row )      izmena/brisanje oglasa
 *   fc_guests_can_see_list()
 *
 * Sve funkcije imaju filter sa istim imenom, npr. add_filter('fc_user_can_post', ...).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Administrator sajta.
 *
 * @return bool
 */
function fc_is_admin_user() {
	return current_user_can( 'manage_options' );
}

/**
 * Da li korisnik ima pravo korišćenja berze (aktivna pretplata ili grace period).
 *
 * @param int $user_id WP korisnik (podrazumevano ulogovani).
 * @return bool
 */
function fc_user_has_access( $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	if ( ! $user_id ) {
		return false;
	}
	if ( user_can( $user_id, 'manage_options' ) ) {
		return true;
	}
	$company = fc_get_company( fc_get_user_company_id( $user_id ) );
	$access  = $company && ! $company->blocked && in_array( fc_subscription_status( $company ), array( 'active', 'trial', 'promo', 'grace' ), true );

	return (bool) apply_filters( 'fc_user_has_access', $access, $user_id, $company );
}

/**
 * Da li ulogovani korisnik vidi detalje oglasa i kontakt podatke.
 *
 * @return bool
 */
function fc_user_can_view_details() {
	return (bool) apply_filters( 'fc_user_can_view_details', fc_user_has_access() );
}

/**
 * Da li ulogovani korisnik može da objavi oglas datog tipa.
 * Podrazumevano svi tipovi firmi mogu sve; ograničenja po tipu firme se dodaju filterom:
 *
 *   add_filter( 'fc_user_can_post', function ( $can, $kind, $company ) {
 *       return ( 'driver' === $company->type && 'load' === $kind ) ? false : $can;
 *   }, 10, 3 );
 *
 * @param string $kind load|truck|warehouse.
 * @return bool
 */
function fc_user_can_post( $kind ) {
	$company = fc_current_company();
	$can     = fc_user_has_access() && ( $company || fc_is_admin_user() );
	return (bool) apply_filters( 'fc_user_can_post', $can, $kind, $company );
}

/**
 * Da li ulogovani korisnik može da menja/briše oglas.
 * Može: administrator sajta, korisnik koji je objavio oglas, vlasnik firme i administrator naloga firme.
 *
 * @param object $row Red iz tabele oglasa (mora imati user_id i company_id).
 * @return bool
 */
function fc_user_can_manage_listing( $row ) {
	if ( ! $row || ! is_user_logged_in() ) {
		return false;
	}
	$user_id = get_current_user_id();
	$can     = fc_is_admin_user()
		|| (int) $row->user_id === $user_id
		|| ( ( fc_is_company_owner() || fc_is_company_manager() ) && (int) $row->company_id === fc_get_user_company_id() );

	return (bool) apply_filters( 'fc_user_can_manage_listing', $can, $row );
}

/**
 * Da li gosti vide listu oglasa.
 *
 * @return bool
 */
function fc_guests_can_see_list() {
	return (bool) apply_filters( 'fc_guests_can_see_list', (bool) fc_option( 'guests_see_list' ) );
}
