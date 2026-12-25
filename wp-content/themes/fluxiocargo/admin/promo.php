<?php
/**
 * Admin: Berza > Promocije i pravila
 *
 *  1. Opšta podešavanja (opcije teme, tab "promo"):
 *       generalni promo period (od-do, za koga), promo oglasa (sati, automatski),
 *       prijave na oglase, režim ekskluzivnog preuzimanja
 *  2. GENERALNA TABELA FIRMI - pravila po korisniku/firmi u jednom ekranu:
 *       promo sati za oglase (-1 = podrazumevano), automatski promo (podrazumevano/da/ne),
 *       ekskluzivno preuzimanje (podrazumevano/dozvoljeno/zabranjeno) + status pretplate i aktivni promo oglasi.
 *     Sve izmene u tabeli se čuvaju jednim klikom (fc_admin_save_company_rules).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stranica.
 */
function fc_admin_promo_page() {
	$fields = fc_option_fields()['promo']['fields'];
	$values = fc_options_values();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Promocije i pravila', 'fluxiocargo' ); ?></h1>

		<?php fc_admin_promo_status(); ?>

		<form method="post" action="options.php" class="card" style="max-width:none;padding:8px 20px 0;">
			<?php settings_fields( 'fc_options_group' ); ?>
			<table class="form-table" role="presentation">
				<?php
				$groups = array(
					__( 'Generalni promo period', 'fluxiocargo' ) => array( 'promo_enabled', 'promo_from', 'promo_to', 'promo_scope', 'promo_label' ),
					__( 'Promo oglasa (istaknut X sati)', 'fluxiocargo' ) => array( 'listing_promo_hours', 'listing_promo_auto' ),
					__( 'Prijave i ekskluzivno preuzimanje', 'fluxiocargo' ) => array( 'applications_enabled', 'claims_mode' ),
					__( 'Status oglasa: slobodan / preuzet', 'fluxiocargo' ) => array( 'taken_status_show', 'taken_listings_list' ),
					__( 'Poslovi (nalog za prevoz i potvrda)', 'fluxiocargo' ) => array( 'jobs_enabled', 'direct_offers', 'jobs_payment_days' ),
				);
				foreach ( $groups as $title => $keys ) :
					?>
					<tr><th colspan="2" style="padding-bottom:0;"><h2 style="margin:16px 0 0;"><?php echo esc_html( $title ); ?></h2></th></tr>
					<?php foreach ( $keys as $key ) : ?>
						<?php $field = $fields[ $key ]; ?>
						<tr>
							<th scope="row"><label for="fc_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field['label'] ); ?></label></th>
							<td>
								<?php fc_render_option_field( $key, $field, $values[ $key ] ?? $field['default'] ); ?>
								<?php if ( ! empty( $field['desc'] ) ) : ?>
									<p class="description"><?php echo esc_html( $field['desc'] ); ?></p>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endforeach; ?>
			</table>
			<?php submit_button( __( 'Sačuvaj podešavanja', 'fluxiocargo' ) ); ?>
		</form>

		<?php fc_admin_company_rules_table(); ?>
	</div>
	<?php
}

/**
 * Kratak pregled trenutnog stanja.
 */
function fc_admin_promo_status() {
	$p    = fc_general_promo();
	$mode = array(
		'off'      => __( 'isključeno', 'fluxiocargo' ),
		'all'      => __( 'svi (osim zabranjenih)', 'fluxiocargo' ),
		'selected' => __( 'samo izabrane firme', 'fluxiocargo' ),
	);
	$promoted = fc_count_promoted_listings();
	?>
	<div class="notice notice-info inline" style="margin:12px 0;">
		<p>
			<strong><?php esc_html_e( 'Generalni promo:', 'fluxiocargo' ); ?></strong>
			<?php
			if ( fc_general_promo_active() ) {
				/* translators: 1: od 2: do */
				printf( esc_html__( 'TRAJE (%1$s – %2$s)', 'fluxiocargo' ), esc_html( fc_date( $p['from'] ) ), esc_html( fc_date( $p['to'] ) ) );
			} elseif ( $p['enabled'] && $p['from'] > wp_date( 'Y-m-d' ) ) {
				/* translators: %s: datum */
				printf( esc_html__( 'zakazan od %s', 'fluxiocargo' ), esc_html( fc_date( $p['from'] ) ) );
			} else {
				esc_html_e( 'ne traje', 'fluxiocargo' );
			}
			?>
			&nbsp;·&nbsp; <strong><?php esc_html_e( 'Istaknutih oglasa sada:', 'fluxiocargo' ); ?></strong> <?php echo (int) $promoted; ?>
			&nbsp;·&nbsp; <strong><?php esc_html_e( 'Prijave:', 'fluxiocargo' ); ?></strong> <?php echo fc_applications_enabled() ? esc_html__( 'uključene', 'fluxiocargo' ) : esc_html__( 'isključene', 'fluxiocargo' ); ?>
			&nbsp;·&nbsp; <strong><?php esc_html_e( 'Preuzimanje:', 'fluxiocargo' ); ?></strong> <?php echo esc_html( $mode[ fc_claims_mode() ] ); ?>
		</p>
	</div>
	<?php
}

/**
 * Generalna tabela pravila po firmi.
 */
function fc_admin_company_rules_table() {
	$search   = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$only     = sanitize_key( $_GET['only'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
	$paged    = max( 1, absint( $_GET['paged'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$per_page = 50;

	$args = array(
		'post_type'      => 'fc_firma',
		'post_status'    => 'publish',
		'posts_per_page' => $per_page,
		'paged'          => $paged,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'fields'         => 'ids',
	);
	if ( $search ) {
		$args['s'] = $search;
	}
	if ( 'custom' === $only ) {
		$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			'relation' => 'OR',
			array( 'key' => '_fc_promo_hours', 'value' => 0, 'compare' => '>=', 'type' => 'NUMERIC' ),
			array( 'key' => '_fc_promo_auto', 'value' => 0, 'compare' => '>=', 'type' => 'NUMERIC' ),
			array( 'key' => '_fc_can_claim', 'value' => 0, 'compare' => '>=', 'type' => 'NUMERIC' ),
		);
	}
	$q     = new WP_Query( $args );
	$total = (int) $q->found_posts;
	$rows  = array_filter( array_map( 'fc_get_company', $q->posts ) );
	$types = fc_company_types();
	$base  = admin_url( 'admin.php?page=fc-promo&s=' . rawurlencode( $search ) . '&only=' . $only );

	$default_hours = (int) fc_option( 'listing_promo_hours' );
	$default_auto  = fc_option( 'listing_promo_auto' ) ? __( 'da', 'fluxiocargo' ) : __( 'ne', 'fluxiocargo' );
	$default_claim = 'all' === fc_claims_mode() ? __( 'dozvoljeno', 'fluxiocargo' ) : __( 'zabranjeno', 'fluxiocargo' );
	?>
	<h2 style="margin-top:32px;"><?php esc_html_e( 'Pravila po firmi / korisniku', 'fluxiocargo' ); ?> <span class="count">(<?php echo (int) $total; ?>)</span></h2>
	<p class="description">
		<?php esc_html_e( '„Podrazumevano” znači da firma prati opšta podešavanja iznad. Promena u tabeli važi samo za tu firmu i za oglase koje objavi od sada (promo već objavljenih oglasa menja se u listi oglasa).', 'fluxiocargo' ); ?>
	</p>

	<form method="get" style="margin:12px 0;">
		<input type="hidden" name="page" value="fc-promo">
		<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Naziv, PIB, email', 'fluxiocargo' ); ?>">
		<select name="only">
			<option value=""><?php esc_html_e( 'Sve firme', 'fluxiocargo' ); ?></option>
			<option value="custom" <?php selected( $only, 'custom' ); ?>><?php esc_html_e( 'Samo sa posebnim pravilima', 'fluxiocargo' ); ?></option>
		</select>
		<button class="button"><?php esc_html_e( 'Filtriraj', 'fluxiocargo' ); ?></button>
	</form>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'fc_admin_save_company_rules' ); ?>
		<input type="hidden" name="action" value="fc_admin_save_company_rules">
		<input type="hidden" name="back" value="<?php echo esc_attr( add_query_arg( 'paged', $paged, $base ) ); ?>">
		<table class="wp-list-table widefat fixed striped">
			<thead><tr>
				<th><?php esc_html_e( 'Firma', 'fluxiocargo' ); ?></th>
				<th style="width:150px"><?php esc_html_e( 'Tip', 'fluxiocargo' ); ?></th>
				<th style="width:150px"><?php esc_html_e( 'Pretplata', 'fluxiocargo' ); ?></th>
				<th style="width:170px"><?php esc_html_e( 'Promo sati za oglase', 'fluxiocargo' ); ?><br><small><?php printf( esc_html__( 'prazno = podrazumevano (%d)', 'fluxiocargo' ), (int) $default_hours ); ?></small></th>
				<th style="width:190px"><?php esc_html_e( 'Automatski promo novih oglasa', 'fluxiocargo' ); ?></th>
				<th style="width:190px"><?php esc_html_e( 'Ekskluzivno preuzimanje', 'fluxiocargo' ); ?></th>
				<th style="width:90px"><?php esc_html_e( 'Istaknuto sada', 'fluxiocargo' ); ?></th>
			</tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="7"><?php esc_html_e( 'Nema firmi.', 'fluxiocargo' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $rows as $row ) : ?>
				<?php
				$id     = (int) $row->id;
				$status = $row->blocked ? __( 'Blokirana', 'fluxiocargo' ) : fc_subscription_status_label( fc_subscription_status( $row ) );
				?>
				<tr>
					<td>
						<input type="hidden" name="rules[<?php echo $id; // phpcs:ignore ?>][id]" value="<?php echo $id; // phpcs:ignore ?>">
						<strong><a href="<?php echo esc_url( get_edit_post_link( $id ) ); ?>"><?php echo esc_html( $row->name ); ?></a></strong>
						<div class="row-actions" style="position:static;"><?php echo esc_html( $row->email ); ?></div>
					</td>
					<td><?php echo esc_html( $types[ $row->type ] ?? $row->type ); ?></td>
					<td><?php echo esc_html( $status ); ?><br><small><?php echo esc_html( fc_date( fc_subscription_until( $row ) ) ); ?></small></td>
					<td><input type="number" min="0" max="8760" style="width:90px" name="rules[<?php echo $id; // phpcs:ignore ?>][promo_hours]" value="<?php echo (int) $row->promo_hours >= 0 ? (int) $row->promo_hours : ''; ?>" placeholder="<?php echo (int) $default_hours; ?>"> h</td>
					<td>
						<select name="rules[<?php echo $id; // phpcs:ignore ?>][promo_auto]">
							<option value="-1" <?php selected( (int) $row->promo_auto, -1 ); ?>><?php printf( esc_html__( 'Podrazumevano (%s)', 'fluxiocargo' ), esc_html( $default_auto ) ); ?></option>
							<option value="1" <?php selected( (int) $row->promo_auto, 1 ); ?>><?php esc_html_e( 'Da', 'fluxiocargo' ); ?></option>
							<option value="0" <?php selected( (int) $row->promo_auto, 0 ); ?>><?php esc_html_e( 'Ne', 'fluxiocargo' ); ?></option>
						</select>
					</td>
					<td>
						<select name="rules[<?php echo $id; // phpcs:ignore ?>][can_claim]" <?php disabled( 'off', fc_claims_mode() ); ?>>
							<option value="-1" <?php selected( (int) $row->can_claim, -1 ); ?>><?php printf( esc_html__( 'Podrazumevano (%s)', 'fluxiocargo' ), esc_html( $default_claim ) ); ?></option>
							<option value="1" <?php selected( (int) $row->can_claim, 1 ); ?>><?php esc_html_e( 'Dozvoljeno', 'fluxiocargo' ); ?></option>
							<option value="0" <?php selected( (int) $row->can_claim, 0 ); ?>><?php esc_html_e( 'Zabranjeno', 'fluxiocargo' ); ?></option>
						</select>
						<?php if ( 'off' === fc_claims_mode() ) : ?>
							<input type="hidden" name="rules[<?php echo $id; // phpcs:ignore ?>][can_claim]" value="<?php echo (int) $row->can_claim; ?>">
						<?php endif; ?>
					</td>
					<td><?php echo (int) fc_count_company_promoted( $id ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php if ( $rows ) : ?>
			<?php submit_button( __( 'Sačuvaj pravila za firme', 'fluxiocargo' ) ); ?>
		<?php endif; ?>
	</form>
	<?php
	fc_admin_pagination( $total, $per_page, $paged, $base );
}

/**
 * Broj trenutno istaknutih oglasa firme.
 *
 * @param int $company_id Firma.
 * @return int
 */
function fc_count_company_promoted( $company_id ) {
	return fc_count_promoted_listings( (int) $company_id );
}

add_action( 'admin_post_fc_admin_save_company_rules', 'fc_admin_handle_save_company_rules' );

/**
 * Čuvanje tabele pravila (samo izmenjene vrednosti se upisuju).
 */
function fc_admin_handle_save_company_rules() {
	fc_admin_verify( 'fc_admin_save_company_rules' );
	$rules = (array) wp_unslash( $_POST['rules'] ?? array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

	foreach ( $rules as $rule ) {
		$id      = absint( $rule['id'] ?? 0 );
		$company = $id ? fc_get_company( $id ) : null;
		if ( ! $company ) {
			continue;
		}
		$new = array(
			'promo_hours' => fc_clean_override( $rule['promo_hours'] ?? '' ),
			'promo_auto'  => fc_clean_override( $rule['promo_auto'] ?? -1 ),
			'can_claim'   => fc_clean_override( $rule['can_claim'] ?? -1 ),
		);
		$changed = false;
		foreach ( $new as $key => $value ) {
			if ( (int) $company->$key !== $value ) {
				$changed = true;
			}
		}
		if ( $changed ) {
			fc_update_company( $id, $new );
		}
	}

	$back = esc_url_raw( wp_unslash( $_POST['back'] ?? admin_url( 'admin.php?page=fc-promo' ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	wp_safe_redirect( add_query_arg( 'fc_msg', 'saved', $back ) );
	exit;
}
