<?php
/**
 * Admin: Berza > Firme
 *
 *  - Lista firmi sa pretragom (naziv, PIB, email) i filterom po statusu pretplate
 *  - Izmena firme: podaci, verifikacija, blokada, ručna izmena datuma pretplate
 *  - Ručna uplata (npr. uplata na račun): produžava pretplatu kroz fc_extend_subscription()
 *  - Lista korisnika firme i istorija uplata
 *  - Dugme "Pokreni podsetnike sada" (za testiranje cron-a)
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stranica (lista ili izmena).
 */
function fc_admin_companies_page() {
	$edit = absint( $_GET['edit'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( $edit ) {
		fc_admin_company_edit( $edit );
		return;
	}
	fc_admin_companies_list();
}

/**
 * Lista firmi.
 */
function fc_admin_companies_list() {
	global $wpdb;
	$t        = fc_table( 'companies' );
	$search   = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$status   = sanitize_key( $_GET['status'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
	$paged    = max( 1, absint( $_GET['paged'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$per_page = 50;
	$today    = wp_date( 'Y-m-d' );
	$grace    = wp_date( 'Y-m-d', strtotime( '-' . fc_grace_days() . ' days' ) );

	$where = array( '1=1' );
	if ( $search ) {
		$like    = '%' . $wpdb->esc_like( $search ) . '%';
		$where[] = $wpdb->prepare( '(name LIKE %s OR tax_id LIKE %s OR email LIKE %s OR city LIKE %s)', $like, $like, $like, $like );
	}
	switch ( $status ) {
		case 'active':
			$where[] = $wpdb->prepare( 'subscription_until >= %s', $today );
			break;
		case 'grace':
			$where[] = $wpdb->prepare( 'subscription_until < %s AND subscription_until >= %s', $today, $grace );
			break;
		case 'expired':
			$where[] = $wpdb->prepare( '(subscription_until IS NULL OR subscription_until < %s)', $grace );
			break;
		case 'blocked':
			$where[] = 'blocked = 1';
			break;
	}
	$sql_w = implode( ' AND ', $where );

	$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE $sql_w" ); // phpcs:ignore WordPress.DB.PreparedSQL
	$rows  = $wpdb->get_results( "SELECT c.*, (SELECT COUNT(*) FROM " . fc_table( 'members' ) . " m WHERE m.company_id = c.id) AS members FROM $t c WHERE $sql_w ORDER BY c.id DESC LIMIT " . (int) ( ( $paged - 1 ) * $per_page ) . ', ' . (int) $per_page ); // phpcs:ignore WordPress.DB.PreparedSQL
	$types = fc_company_types();
	$base  = admin_url( 'admin.php?page=fc-companies&s=' . rawurlencode( $search ) . '&status=' . $status );
	?>
	<div class="wrap">
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Firme', 'fluxiocargo' ); ?> <span class="count">(<?php echo (int) $total; ?>)</span></h1>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-left:10px;">
			<?php wp_nonce_field( 'fc_admin_run_reminders' ); ?>
			<input type="hidden" name="action" value="fc_admin_run_reminders">
			<button class="page-title-action"><?php esc_html_e( 'Pokreni podsetnike sada', 'fluxiocargo' ); ?></button>
		</form>
		<p class="description"><?php printf( esc_html__( 'Poslednje pokretanje podsetnika: %s', 'fluxiocargo' ), esc_html( get_option( 'fc_reminders_last_run', '—' ) ) ); ?></p>

		<form method="get" style="margin:12px 0;">
			<input type="hidden" name="page" value="fc-companies">
			<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Naziv, PIB, email, grad', 'fluxiocargo' ); ?>">
			<select name="status">
				<option value=""><?php esc_html_e( 'Svi statusi', 'fluxiocargo' ); ?></option>
				<?php foreach ( array( 'active' => __( 'Aktivne', 'fluxiocargo' ), 'grace' => __( 'Gratis period', 'fluxiocargo' ), 'expired' => __( 'Istekle', 'fluxiocargo' ), 'blocked' => __( 'Blokirane', 'fluxiocargo' ) ) as $k => $label ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $status, $k ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<button class="button"><?php esc_html_e( 'Filtriraj', 'fluxiocargo' ); ?></button>
		</form>

		<table class="wp-list-table widefat fixed striped">
			<thead><tr>
				<th style="width:50px">ID</th>
				<th><?php esc_html_e( 'Naziv', 'fluxiocargo' ); ?></th>
				<th><?php esc_html_e( 'Tip', 'fluxiocargo' ); ?></th>
				<th>PIB</th>
				<th><?php esc_html_e( 'Grad', 'fluxiocargo' ); ?></th>
				<th><?php esc_html_e( 'Kontakt', 'fluxiocargo' ); ?></th>
				<th style="width:70px"><?php esc_html_e( 'Korisnika', 'fluxiocargo' ); ?></th>
				<th><?php esc_html_e( 'Pretplata do', 'fluxiocargo' ); ?></th>
				<th><?php esc_html_e( 'Status', 'fluxiocargo' ); ?></th>
			</tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="9"><?php esc_html_e( 'Nema firmi.', 'fluxiocargo' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $rows as $row ) : ?>
				<?php $st = $row->blocked ? 'blocked' : fc_subscription_status( $row ); ?>
				<tr>
					<td><?php echo (int) $row->id; ?></td>
					<td>
						<strong><a href="<?php echo esc_url( admin_url( 'admin.php?page=fc-companies&edit=' . $row->id ) ); ?>"><?php echo esc_html( $row->name ); ?></a></strong>
						<?php echo $row->verified ? ' <span class="dashicons dashicons-yes-alt" style="color:#16a34a" title="Verifikovana"></span>' : ''; ?>
					</td>
					<td><?php echo esc_html( $types[ $row->type ] ?? $row->type ); ?></td>
					<td><?php echo esc_html( $row->tax_id ); ?></td>
					<td><?php echo esc_html( $row->city . ' (' . $row->country . ')' ); ?></td>
					<td><?php echo esc_html( $row->email ); ?><br><?php echo esc_html( $row->phone ); ?></td>
					<td><?php echo (int) $row->members; ?></td>
					<td><?php echo esc_html( fc_date( $row->subscription_until ) ); ?></td>
					<td><?php echo esc_html( 'blocked' === $st ? __( 'Blokirana', 'fluxiocargo' ) : fc_subscription_status_label( $st ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php fc_admin_pagination( $total, $per_page, $paged, $base ); ?>
	</div>
	<?php
}

/**
 * Izmena firme.
 *
 * @param int $id Firma.
 */
function fc_admin_company_edit( $id ) {
	$company = fc_get_company( $id );
	if ( ! $company ) {
		echo '<div class="wrap"><p>' . esc_html__( 'Firma ne postoji.', 'fluxiocargo' ) . '</p></div>';
		return;
	}
	$members  = fc_get_company_members( $id );
	$payments = fc_get_company_payments( $id );
	$status   = fc_subscription_status( $company );
	?>
	<div class="wrap">
		<h1><?php echo esc_html( $company->name ); ?></h1>
		<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=fc-companies' ) ); ?>">&larr; <?php esc_html_e( 'Sve firme', 'fluxiocargo' ); ?></a></p>

		<div style="display:grid;grid-template-columns:2fr 1fr;gap:24px;align-items:start;">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="card" style="max-width:none;padding:16px 20px;">
				<?php wp_nonce_field( 'fc_admin_save_company' ); ?>
				<input type="hidden" name="action" value="fc_admin_save_company">
				<input type="hidden" name="id" value="<?php echo (int) $company->id; ?>">
				<h2><?php esc_html_e( 'Podaci firme', 'fluxiocargo' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Naziv', 'fluxiocargo' ); ?></th><td><input class="regular-text" name="name" value="<?php echo esc_attr( $company->name ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Tip', 'fluxiocargo' ); ?></th><td><select name="type"><?php foreach ( fc_company_types() as $k => $label ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $company->type, $k ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></td></tr>
					<tr><th>PIB</th><td><input class="regular-text" name="tax_id" value="<?php echo esc_attr( $company->tax_id ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Matični broj', 'fluxiocargo' ); ?></th><td><input class="regular-text" name="reg_number" value="<?php echo esc_attr( $company->reg_number ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Adresa', 'fluxiocargo' ); ?></th><td><input class="regular-text" name="address" value="<?php echo esc_attr( $company->address ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Grad / PTT', 'fluxiocargo' ); ?></th><td><input name="city" value="<?php echo esc_attr( $company->city ); ?>"> <input name="zip" size="8" value="<?php echo esc_attr( $company->zip ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Država', 'fluxiocargo' ); ?></th><td><select name="country"><?php foreach ( fc_countries() as $code => $name ) : ?><option value="<?php echo esc_attr( $code ); ?>" <?php selected( $company->country, $code ); ?>><?php echo esc_html( $name ); ?></option><?php endforeach; ?></select></td></tr>
					<tr><th><?php esc_html_e( 'Telefon', 'fluxiocargo' ); ?></th><td><input class="regular-text" name="phone" value="<?php echo esc_attr( $company->phone ); ?>"></td></tr>
					<tr><th>Email</th><td><input class="regular-text" type="email" name="email" value="<?php echo esc_attr( $company->email ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Pretplata do', 'fluxiocargo' ); ?></th><td><input type="date" name="subscription_until" value="<?php echo esc_attr( (string) $company->subscription_until ); ?>"> <em><?php echo esc_html( fc_subscription_status_label( $status ) ); ?></em><p class="description"><?php esc_html_e( 'Ručna izmena ne pravi zapis o uplati. Za uplatu koristite formu "Ručna uplata".', 'fluxiocargo' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Verifikovana', 'fluxiocargo' ); ?></th><td><label><input type="checkbox" name="verified" value="1" <?php checked( $company->verified, 1 ); ?>> <?php esc_html_e( 'Firma je proverena', 'fluxiocargo' ); ?></label></td></tr>
					<tr><th><?php esc_html_e( 'Blokirana', 'fluxiocargo' ); ?></th><td><label><input type="checkbox" name="blocked" value="1" <?php checked( $company->blocked, 1 ); ?>> <?php esc_html_e( 'Zabrani pristup berzi bez obzira na pretplatu', 'fluxiocargo' ); ?></label></td></tr>
				</table>
				<?php submit_button( __( 'Sačuvaj', 'fluxiocargo' ) ); ?>
			</form>

			<div>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="card" style="padding:16px 20px;">
					<?php wp_nonce_field( 'fc_admin_manual_payment' ); ?>
					<input type="hidden" name="action" value="fc_admin_manual_payment">
					<input type="hidden" name="id" value="<?php echo (int) $company->id; ?>">
					<h2><?php esc_html_e( 'Ručna uplata', 'fluxiocargo' ); ?></h2>
					<p><label><?php esc_html_e( 'Broj meseci', 'fluxiocargo' ); ?><br><input type="number" name="months" value="1" min="1" max="24"></label></p>
					<p><label><?php esc_html_e( 'Iznos', 'fluxiocargo' ); ?><br><input type="number" step="0.01" name="amount" value=""></label></p>
					<p><label><?php esc_html_e( 'Napomena', 'fluxiocargo' ); ?><br><input class="widefat" name="note" placeholder="<?php esc_attr_e( 'npr. uplata na račun 12.03.', 'fluxiocargo' ); ?>"></label></p>
					<?php submit_button( __( 'Produži pretplatu', 'fluxiocargo' ), 'secondary' ); ?>
				</form>

				<div class="card" style="padding:16px 20px;">
					<h2><?php esc_html_e( 'Korisnici', 'fluxiocargo' ); ?></h2>
					<ul>
					<?php foreach ( $members as $m ) : ?>
						<li><a href="<?php echo esc_url( get_edit_user_link( $m->user_id ) ); ?>"><?php echo esc_html( $m->display_name ); ?></a> — <?php echo esc_html( $m->user_email ); ?> <?php echo 'owner' === $m->member_role ? '<strong>(admin)</strong>' : ''; ?> <?php echo $m->activation_key ? '<em>' . esc_html__( 'neaktiviran', 'fluxiocargo' ) . '</em>' : ''; ?></li>
					<?php endforeach; ?>
					</ul>
				</div>

				<div class="card" style="padding:16px 20px;">
					<h2><?php esc_html_e( 'Istorija uplata', 'fluxiocargo' ); ?></h2>
					<?php if ( ! $payments ) : ?>
						<p><?php esc_html_e( 'Nema uplata.', 'fluxiocargo' ); ?></p>
					<?php endif; ?>
					<ul>
					<?php foreach ( $payments as $p ) : ?>
						<li>
							<?php echo esc_html( fc_date( $p->period_from ) . ' – ' . fc_date( $p->period_to ) ); ?>
							· <?php echo esc_html( fc_format_num( $p->amount ) . ' ' . $p->currency ); ?>
							· <?php echo esc_html( $p->source ); ?>
							<?php if ( $p->order_id ) : ?>
								· <a href="<?php echo esc_url( admin_url( 'post.php?post=' . $p->order_id . '&action=edit' ) ); ?>">#<?php echo (int) $p->order_id; ?></a>
							<?php endif; ?>
							<?php echo $p->note ? '<br><em>' . esc_html( $p->note ) . '</em>' : ''; ?>
						</li>
					<?php endforeach; ?>
					</ul>
				</div>
			</div>
		</div>
	</div>
	<?php
}

add_action( 'admin_post_fc_admin_save_company', 'fc_admin_handle_save_company' );

/**
 * Čuvanje firme iz admina.
 */
function fc_admin_handle_save_company() {
	fc_admin_verify( 'fc_admin_save_company' );
	$id  = absint( $_POST['id'] ?? 0 );
	$raw = wp_unslash( $_POST );

	$data             = array_intersect_key( $raw, array_flip( array( 'name', 'type', 'tax_id', 'reg_number', 'address', 'city', 'zip', 'country', 'phone', 'email', 'subscription_until' ) ) );
	$data['verified'] = empty( $raw['verified'] ) ? 0 : 1;
	$data['blocked']  = empty( $raw['blocked'] ) ? 0 : 1;

	fc_update_company( $id, $data );
	wp_safe_redirect( admin_url( 'admin.php?page=fc-companies&edit=' . $id . '&fc_msg=saved' ) );
	exit;
}

add_action( 'admin_post_fc_admin_manual_payment', 'fc_admin_handle_manual_payment' );

/**
 * Ručna uplata.
 */
function fc_admin_handle_manual_payment() {
	fc_admin_verify( 'fc_admin_manual_payment' );
	$id = absint( $_POST['id'] ?? 0 );

	fc_extend_subscription(
		$id,
		max( 1, absint( $_POST['months'] ?? 1 ) ),
		array(
			'source'  => 'manual',
			'user_id' => get_current_user_id(),
			'amount'  => fc_num( wp_unslash( $_POST['amount'] ?? 0 ) ),
			'note'    => sanitize_text_field( wp_unslash( $_POST['note'] ?? '' ) ),
		)
	);

	wp_safe_redirect( admin_url( 'admin.php?page=fc-companies&edit=' . $id . '&fc_msg=extended' ) );
	exit;
}

add_action( 'admin_post_fc_admin_run_reminders', 'fc_admin_handle_run_reminders' );

/**
 * Ručno pokretanje podsetnika.
 */
function fc_admin_handle_run_reminders() {
	fc_admin_verify( 'fc_admin_run_reminders' );
	fc_run_subscription_reminders();
	wp_safe_redirect( admin_url( 'admin.php?page=fc-companies&fc_msg=reminders' ) );
	exit;
}
