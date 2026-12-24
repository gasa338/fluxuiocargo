<?php
/**
 * VEZA POSLOVA SA BERZOM – samo preko hookova berze (berza/inc/prijave.php ne zna za poslove).
 *
 *   fc_listing_claimed   oglas dodeljen firmi (prihvaćena prijava, preuzimanje, prihvaćena ponuda) → posao "reserved"
 *   fc_listing_reopened  vlasnik ponovo otvorio oglas → posao u toku se otkazuje
 *   fc_job_status_changed → istorija naloga obe firme
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Oglas je dodeljen → posao.
 */
add_action(
	'fc_listing_claimed',
	function ( $post_id, $company_id, $type ) {
		$row = fc_listing_row( (int) $post_id );
		if ( ! fc_jobs_enabled() || ! $row || ! in_array( $row->kind, array( 'load', 'truck' ), true ) ) {
			return;
		}
		$job_id = 0;
		foreach ( fc_get_jobs( array( 'post_id' => $post_id, 'status' => 'offered' ) ) as $ponuda ) {
			if ( (int) $ponuda->carrier_company_id === (int) $company_id && 'offer' === $type ) {
				$job_id = (int) $ponuda->id; // Prihvaćena ponuda nalogodavca.
				fc_job_set_status( $job_id, 'reserved' );
			} else {
				fc_job_set_status( (int) $ponuda->id, 'withdrawn' ); // Ostale ponude za isti teret se povlače.
			}
		}

		if ( ! $job_id ) {
			$app = function_exists( 'fc_get_company_application' ) ? fc_get_company_application( $post_id, $company_id ) : null;
			list( $shipper, $carrier ) = fc_job_sides( $row, $company_id );
			$job_id = fc_job_create(
				array(
					'post_id'            => (int) $post_id,
					'kind'               => $row->kind,
					'shipper_company_id' => $shipper,
					'carrier_company_id' => $carrier,
					'owner_company_id'   => (int) $row->company_id,
					'application_id'     => $app ? (int) $app->id : 0,
					'origin'             => 'claim' === $type ? 'claim' : 'application',
					'status'             => 'reserved',
					'price'              => $app && (float) $app->price ? (float) $app->price : (float) ( $row->price ?? 0 ),
					'currency'           => $app && (float) $app->price ? $app->currency : (string) ( $row->currency ?? 'EUR' ),
					'message'            => $app ? (string) $app->message : '',
				)
			);
		}
		fc_job_notify( $job_id, 'posao-dodeljen' );
	},
	10,
	3
);

/**
 * Oglas ponovo otvoren (dugme "Ponovo otvori oglas" u Prijavama) → posao u toku se otkazuje.
 */
add_action(
	'fc_listing_reopened',
	function ( $post_id ) {
		foreach ( fc_get_jobs( array( 'post_id' => $post_id, 'status' => fc_job_active_statuses() ) ) as $job ) {
			fc_job_set_status(
				(int) $job->id,
				'cancelled',
				array(
					'cancelled_at'  => current_time( 'mysql' ),
					'cancelled_by'  => fc_get_user_company_id(),
					'cancel_reason' => __( 'Oglas je ponovo otvoren.', 'fluxiocargo' ),
				)
			);
		}
	}
);

/**
 * Istorija naloga: svaka promena statusa kod obe firme.
 */
add_action(
	'fc_job_status_changed',
	function ( $id, $status ) {
		$job = fc_get_job( $id );
		if ( ! $job ) {
			return;
		}
		$naziv = fc_job_statuses()[ $status ] ?? $status;
		foreach ( array( $job->shipper_company_id, $job->carrier_company_id ) as $firma ) {
			/* translators: 1: broj posla, 2: status */
			fc_istorija_dodaj( (int) $firma, 'job_' . $status, sprintf( __( 'Posao #%1$d: %2$s', 'fluxiocargo' ), $job->id, $naziv ), $job->kind, (int) $job->post_id );
		}
	},
	20,
	2
);

/**
 * Broj poslova koji čekaju moju radnju – kao oznaka uz tab "Poslovi".
 */
add_filter(
	'fc_dashboard_tabs',
	function ( $tabs ) {
		if ( isset( $tabs['jobs'] ) && is_user_logged_in() && ! is_admin() ) {
			$n = fc_jobs_waiting_count( fc_get_user_company_id() );
			if ( $n ) {
				$tabs['jobs'][0] .= ' (' . $n . ')';
			}
		}
		return $tabs;
	},
	50
);

/**
 * Link "Ponudi teret" (stranica Poslovi sa formom ponude).
 *
 * @param array $args post_id i/ili company_id (unapred izabrani).
 * @return string
 */
function fc_job_offer_url( $args = array() ) {
	return fc_page_url( 'jobs', array_merge( array( 'ponudi' => 1 ), array_map( 'absint', $args ) ) );
}
