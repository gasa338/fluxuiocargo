<?php
/**
 * Vozni park – obrada formi iz Moj nalog → Vozni park. Vozilo je CPT fc_vozilo (cpt/vozilo.php).
 *
 * Forme: admin-post.php?action=fc_vehicle_save | fc_vehicle_delete
 * Hookovi: fc_vehicle_saved ( $id, $data ), fc_vehicle_deleted ( $id )
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

// Vozilo je CPT fc_vozilo – funkcije fc_save_vehicle / fc_get_vehicle / fc_get_company_vehicles su u cpt/vozilo.php.

add_action( 'admin_post_fc_vehicle_save', 'fc_handle_vehicle_save' );

/**
 * Forma: dodavanje/izmena vozila.
 */
function fc_handle_vehicle_save() {
	$back = fc_dashboard_url( 'vehicles' );
	fc_verify_dashboard_request( 'fc_vehicle_save', false, $back );

	$company_id = fc_get_user_company_id();
	$id         = absint( $_POST['id'] ?? 0 );
	$raw        = wp_unslash( $_POST );

	if ( $id ) {
		$vehicle = fc_get_vehicle( $id );
		if ( ! $vehicle || (int) $vehicle->company_id !== $company_id ) {
			fc_redirect( $back, 'no_access' );
		}
	}
	if ( empty( $raw['vehicle_type_id'] ) ) {
		fc_redirect( $back, 'required_fields' );
	}

	$raw['company_id'] = $company_id;
	fc_save_vehicle( $raw, $id );
	fc_redirect( $back, 'vehicle_saved' );
}

add_action( 'admin_post_fc_vehicle_delete', 'fc_handle_vehicle_delete' );

/**
 * Forma: brisanje vozila.
 */
function fc_handle_vehicle_delete() {
	$back = fc_dashboard_url( 'vehicles' );
	fc_verify_dashboard_request( 'fc_vehicle_delete', false, $back );

	$vehicle = fc_get_vehicle( absint( $_POST['id'] ?? 0 ) );
	if ( ! $vehicle || (int) $vehicle->company_id !== fc_get_user_company_id() ) {
		fc_redirect( $back, 'no_access' );
	}
	fc_delete_vehicle( $vehicle->id );
	fc_redirect( $back, 'vehicle_deleted' );
}
