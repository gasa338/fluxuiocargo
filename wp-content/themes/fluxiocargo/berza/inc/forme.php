<?php
/**
 * Obrada formi za oglase (admin-post.php):
 *
 *   action=fc_save_listing    kind=load|truck|warehouse, id=0 (novi) ili ID (izmena)
 *   action=fc_delete_listing  kind, id
 *
 * Forme su u template-parts/listings/form-{kind}.php i prikazuju se na "Moj nalog".
 * Svaka vrsta ima svoju funkciju za upis: fc_save_load / fc_save_truck / fc_save_warehouse.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_post_fc_save_listing', 'fc_handle_save_listing' );
add_action( 'admin_post_nopriv_fc_save_listing', 'fc_handle_save_listing' );

/**
 * Čuvanje oglasa (bilo koje vrste).
 */
function fc_handle_save_listing() {
	$kind = sanitize_key( $_POST['kind'] ?? '' );
	$k    = fc_listing_kind( $kind );
	if ( ! $k ) {
		fc_redirect( home_url( '/' ), 'invalid_request' );
	}

	$id   = absint( $_POST['id'] ?? 0 );
	$back = fc_dashboard_url( $k['tab'], array( 'action' => $id ? 'edit' : 'new', 'id' => $id ) );

	if ( ! is_user_logged_in() ) {
		fc_redirect( fc_page_url( 'login' ), 'login_required' );
	}
	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_wpnonce'] ), 'fc_save_listing' ) ) {
		fc_redirect( $back, 'invalid_request' );
	}
	if ( ! fc_user_can_post( $kind ) ) {
		fc_redirect( fc_dashboard_url( 'billing' ), 'subscription_req' );
	}

	// Izmena: proveri da li korisnik sme da menja ovaj oglas.
	if ( $id && ! fc_user_can_manage_listing( fc_get_listing( $kind, $id ) ) ) {
		fc_redirect( $back, 'no_access' );
	}

	$raw               = wp_unslash( $_POST );
	$raw['company_id'] = fc_get_user_company_id();
	$raw['user_id']    = get_current_user_id();
	$raw['stops']      = fc_collect_stops_from_post( $raw );

	$save_fn = apply_filters( 'fc_listing_save_callback', 'fc_save_' . $kind, $kind );
	$result  = call_user_func( $save_fn, $raw, $id );

	if ( is_wp_error( $result ) ) {
		fc_redirect_with_input( $back, 'required_fields', $raw );
	}

	fc_redirect( fc_dashboard_url( $k['tab'] ), $k['saved'] );
}

/**
 * Dodatne stanice iz forme: polja stop_type[], stop_country[], stop_city[], stop_zip[], stop_date_from[], stop_date_to[].
 *
 * @param array $raw POST podaci.
 * @return array
 */
function fc_collect_stops_from_post( $raw ) {
	$stops = array();
	foreach ( (array) ( $raw['stop_city'] ?? array() ) as $i => $city ) {
		$stops[] = array(
			'type'      => $raw['stop_type'][ $i ] ?? 'pickup',
			'country'   => $raw['stop_country'][ $i ] ?? '',
			'city'      => $city,
			'zip'       => $raw['stop_zip'][ $i ] ?? '',
			'date_from' => $raw['stop_date_from'][ $i ] ?? '',
			'date_to'   => $raw['stop_date_to'][ $i ] ?? '',
			'address'   => $raw['stop_address'][ $i ] ?? '',
			'coords'    => $raw['stop_coords'][ $i ] ?? '',
		);
	}
	return $stops;
}

add_action( 'admin_post_fc_delete_listing', 'fc_handle_delete_listing' );

/**
 * Brisanje oglasa.
 */
function fc_handle_delete_listing() {
	$kind = sanitize_key( $_POST['kind'] ?? '' );
	$k    = fc_listing_kind( $kind );
	$id   = absint( $_POST['id'] ?? 0 );
	$back = fc_back_url( fc_dashboard_url() );

	if ( ! $k || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_wpnonce'] ), 'fc_delete_listing' ) ) {
		fc_redirect( $back, 'invalid_request' );
	}
	if ( ! fc_user_can_manage_listing( fc_get_listing( $kind, $id ) ) ) {
		fc_redirect( $back, 'no_access' );
	}

	// Brisanje sa stranice samog oglasa: ta stranica posle brisanja ne postoji -> "Moji ..." na nalogu.
	$permalink = fc_listing_url( $id );
	if ( $permalink && 0 === strpos( $back, $permalink ) ) {
		$back = fc_dashboard_url( $k['tab'] );
	}

	fc_delete_listing( $kind, $id );
	fc_redirect( remove_query_arg( array( 'view', 'action', 'id' ), $back ), $k['deleted'] );
}

/**
 * Forma za brisanje oglasa (dugme). Koristi se u detaljima i na listi "Moji ...".
 *
 * @param string $kind Vrsta.
 * @param int    $id   ID.
 * @param string $class CSS klase dugmeta.
 */
function fc_delete_listing_button( $kind, $id, $class = 'fc-btn-danger', $samo_ikona = false ) {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="inline" data-confirm>
		<?php wp_nonce_field( 'fc_delete_listing' ); ?>
		<input type="hidden" name="action" value="fc_delete_listing">
		<input type="hidden" name="kind" value="<?php echo esc_attr( $kind ); ?>">
		<input type="hidden" name="id" value="<?php echo esc_attr( $id ); ?>">
		<button type="submit" class="<?php echo esc_attr( $class ); ?>" title="<?php esc_attr_e( 'Obriši', 'fluxiocargo' ); ?>"><?php echo fc_icon( 'trash', $samo_ikona ? 'w-5 h-5' : 'w-4 h-4' ); // phpcs:ignore ?> <span class="<?php echo $samo_ikona ? 'sr-only' : ''; ?>"><?php esc_html_e( 'Obriši', 'fluxiocargo' ); ?></span></button>
	</form>
	<?php
}
