<?php
/**
 * PROMO OGLASA - oglas je istaknut (na vrhu liste, označen) X sati.
 *
 * Vrednost: meta _fc_promo_until (unix vreme do kada je oglas istaknut).
 *
 * Ko određuje broj sati:
 *   1. Berza > Promocije > "Promo oglasa - podrazumevano sati"  (opcija listing_promo_hours)
 *   2. Ista stranica, tabela firmi: broj sati po firmi          (fc_companies.promo_hours, -1 = podrazumevano)
 *   3. Pojedinačni oglas: admin u listi oglasa / izmeni oglasa upisuje bilo koji broj sati
 *
 * Automatski promo novog oglasa:
 *   opcija listing_promo_auto (svi) ili po firmi fc_companies.promo_auto (-1 podrazumevano, 0 ne, 1 da).
 *
 * Funkcije:
 *   fc_listing_promo_until( $id ) / fc_listing_is_promoted( $id )
 *   fc_promote_listing( $id, $hours )    produžava (ili započinje) promo za X sati
 *   fc_unpromote_listing( $id )
 *   fc_company_promo_hours( $company )   sati promo-a za firmu
 *   fc_company_promo_auto( $company )    da li novi oglasi firme automatski dobijaju promo
 *
 * Hook: do_action( 'fc_listing_promoted', $id, $until, $hours )
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Do kada je oglas istaknut (unix vreme, 0 = nije).
 *
 * @param int $id Oglas.
 * @return int
 */
function fc_listing_promo_until( $id ) {
	return (int) fc_listing_field( $id, 'promo_until' );
}

/**
 * Da li je oglas trenutno istaknut.
 *
 * @param int|object $row Oglas ili ID.
 * @return bool
 */
function fc_listing_is_promoted( $row ) {
	$until = is_object( $row ) ? (int) ( $row->promo_until ?? 0 ) : fc_listing_promo_until( (int) $row );
	return $until > time();
}

/**
 * Daje oglasu promo od X sati. Ako je oglas već istaknut, sati se dodaju na postojeći kraj.
 *
 * @param int $id    Oglas.
 * @param int $hours Broj sati.
 * @return int Novo vreme isteka promo-a.
 */
function fc_promote_listing( $id, $hours ) {
	$hours = max( 0, (int) $hours );
	if ( ! $hours ) {
		return fc_listing_promo_until( $id );
	}
	$until = max( time(), fc_listing_promo_until( $id ) ) + $hours * HOUR_IN_SECONDS;
	fc_listing_update( $id, array( 'promo_until' => $until ) );
	do_action( 'fc_listing_promoted', (int) $id, $until, $hours );
	return $until;
}

/**
 * Uklanja promo.
 *
 * @param int $id Oglas.
 */
function fc_unpromote_listing( $id ) {
	fc_listing_update( $id, array( 'promo_until' => 0 ) );
}

/**
 * Broj sati promo-a za oglase firme.
 *
 * @param object|null $company Firma.
 * @return int
 */
function fc_company_promo_hours( $company ) {
	if ( $company && isset( $company->promo_hours ) && (int) $company->promo_hours >= 0 ) {
		return (int) $company->promo_hours;
	}
	return max( 0, (int) fc_option( 'listing_promo_hours' ) );
}

/**
 * Da li novi oglasi firme automatski dobijaju promo.
 *
 * @param object|null $company Firma.
 * @return bool
 */
function fc_company_promo_auto( $company ) {
	if ( $company && isset( $company->promo_auto ) && (int) $company->promo_auto >= 0 ) {
		return (bool) $company->promo_auto;
	}
	return (bool) fc_option( 'listing_promo_auto' );
}

/**
 * Novi oglas: automatski promo ako je uključen (globalno ili za firmu).
 */
add_action(
	'fc_listing_saved',
	function ( $id, $kind, $is_new, $clean ) {
		if ( ! $is_new || defined( 'FC_IMPORTING' ) ) { // Uvoz (migracija, demo podaci) ne dobija automatski promo.
			return;
		}
		$company = fc_get_company( (int) $clean['company_id'] );
		if ( fc_company_promo_auto( $company ) ) {
			fc_promote_listing( $id, fc_company_promo_hours( $company ) );
		}
	},
	10,
	4
);

/**
 * Tekst "Istaknut još 5 h" za prikaz.
 *
 * @param object $row Oglas.
 * @return string
 */
function fc_promo_left_label( $row ) {
	$left = (int) ( $row->promo_until ?? 0 ) - time();
	if ( $left <= 0 ) {
		return '';
	}
	$hours = (int) ceil( $left / HOUR_IN_SECONDS );
	/* translators: %d: sati */
	return sprintf( _n( 'još %d sat', 'još %d sati', $hours, 'fluxiocargo' ), $hours );
}
