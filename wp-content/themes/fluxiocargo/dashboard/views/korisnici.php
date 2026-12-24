<?php
/**
 * "Moj nalog" > Korisnici (vlasnik firme i administrator naloga): lista, uloge, dodavanje, uklanjanje.
 *
 * Uloge (inc/firme.php – fc_member_roles):
 *   Vlasnik firme         sve, uključujući podatke firme, uloge i automatsku obnovu
 *   Administrator naloga  najviše 1 po firmi – vodi oglase, prijave, zaposlene, plaćanje; ne menja podatke firme
 *   Zaposleni             svoji oglasi
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

if ( ! fc_can_manage_account() ) {
	echo '<div class="fc-card">' . esc_html__( 'Korisnicima upravljaju vlasnik firme i administrator naloga.', 'fluxiocargo' ) . '</div>';
	return;
}
$fc_company_id = fc_get_user_company_id();
$fc_members    = fc_get_company_members( $fc_company_id );
$fc_roles      = fc_member_roles();
$fc_owner      = fc_is_company_owner();
$fc_manager    = fc_company_manager( $fc_company_id );
$fc_boje       = array(
	'owner'    => 'bg-secondary text-white',
	'manager'  => 'bg-primary text-white',
	'employee' => 'bg-muted text-secondary',
);
?>
<h2 class="flex items-center gap-2 mb-2 text-2xl"><?php esc_html_e( 'Korisnici firme', 'fluxiocargo' ); ?> <?php echo fc_pomoc( 'korisnici-uloge' ); // phpcs:ignore ?></h2>
<p class="mb-6 max-w-3xl text-sm text-muted-foreground"><?php esc_html_e( 'Firma može da ima jednog administratora naloga: on vodi sve oglase, prijave, zaposlene i plaćanje, ali ne može da menja podatke firme, uloge niti automatsku obnovu pretplate.', 'fluxiocargo' ); ?></p>

<div class="grid gap-6 xl:grid-cols-5">
	<div class="overflow-x-auto rounded-2xl border border-border bg-white xl:col-span-3">
		<table class="fc-table">
			<thead><tr><th><?php esc_html_e( 'Ime', 'fluxiocargo' ); ?></th><th>Email</th><th><?php esc_html_e( 'Uloga', 'fluxiocargo' ); ?></th><th></th></tr></thead>
			<tbody>
			<?php foreach ( $fc_members as $fc_m ) : ?>
				<tr>
					<td class="font-medium"><?php echo esc_html( $fc_m->display_name ); ?><div class="text-xs text-muted-foreground"><?php echo esc_html( trim( $fc_m->position . ' ' . $fc_m->phone ) ); ?></div></td>
					<td><?php echo esc_html( $fc_m->user_email ); ?></td>
					<td>
						<?php if ( $fc_owner && 'owner' !== $fc_m->member_role ) : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="flex items-center gap-1">
								<?php wp_nonce_field( 'fc_member_role' ); ?>
								<input type="hidden" name="action" value="fc_member_role">
								<input type="hidden" name="user_id" value="<?php echo (int) $fc_m->user_id; ?>">
								<select name="member_role" class="fc-input py-1.5! text-xs!" onchange="this.form.submit()" aria-label="<?php esc_attr_e( 'Uloga', 'fluxiocargo' ); ?>">
									<option value="employee" <?php selected( $fc_m->member_role, 'employee' ); ?>><?php echo esc_html( $fc_roles['employee'] ); ?></option>
									<option value="manager" <?php selected( $fc_m->member_role, 'manager' ); ?> <?php disabled( $fc_manager && (int) $fc_manager->user_id !== (int) $fc_m->user_id ); ?>><?php echo esc_html( $fc_roles['manager'] ); ?></option>
								</select>
								<noscript><button class="fc-btn fc-btn-sm" type="submit"><?php esc_html_e( 'Sačuvaj', 'fluxiocargo' ); ?></button></noscript>
							</form>
						<?php else : ?>
							<span class="fc-badge <?php echo esc_attr( $fc_boje[ $fc_m->member_role ] ?? '' ); ?>"><?php echo esc_html( $fc_roles[ $fc_m->member_role ] ?? $fc_m->member_role ); ?></span>
						<?php endif; ?>
					</td>
					<td class="text-right">
						<?php if ( 'owner' !== $fc_m->member_role && get_current_user_id() !== (int) $fc_m->user_id && ( $fc_owner || 'manager' !== $fc_m->member_role ) ) : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-confirm>
								<?php wp_nonce_field( 'fc_remove_member' ); ?>
								<input type="hidden" name="action" value="fc_remove_member">
								<input type="hidden" name="user_id" value="<?php echo (int) $fc_m->user_id; ?>">
								<button class="inline-flex text-muted-foreground hover:text-danger" type="submit" aria-label="<?php esc_attr_e( 'Ukloni', 'fluxiocargo' ); ?>"><?php echo fc_icon( 'trash', 'w-5 h-5' ); // phpcs:ignore ?></button>
							</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fc-card space-y-3 xl:col-span-2">
		<?php wp_nonce_field( 'fc_add_member' ); ?>
		<input type="hidden" name="action" value="fc_add_member">
		<h3 class="text-lg"><?php esc_html_e( 'Dodaj korisnika', 'fluxiocargo' ); ?></h3>
		<div class="grid grid-cols-2 gap-3">
			<div><label class="fc-label fc-required"><?php esc_html_e( 'Ime', 'fluxiocargo' ); ?></label><input class="fc-input" name="first_name" required></div>
			<div><label class="fc-label"><?php esc_html_e( 'Prezime', 'fluxiocargo' ); ?></label><input class="fc-input" name="last_name"></div>
			<div class="col-span-2"><label class="fc-label fc-required">Email</label><input class="fc-input" type="email" name="email" required></div>
			<div><label class="fc-label"><?php esc_html_e( 'Telefon', 'fluxiocargo' ); ?></label><input class="fc-input" name="phone"></div>
			<div><label class="fc-label"><?php esc_html_e( 'Pozicija', 'fluxiocargo' ); ?></label><input class="fc-input" name="position" placeholder="<?php esc_attr_e( 'npr. dispečer', 'fluxiocargo' ); ?>"></div>
			<?php if ( $fc_owner && ! $fc_manager ) : ?>
				<div class="col-span-2">
					<label class="fc-label"><?php esc_html_e( 'Uloga', 'fluxiocargo' ); ?></label>
					<select class="fc-input" name="member_role">
						<option value="employee"><?php echo esc_html( $fc_roles['employee'] ); ?></option>
						<option value="manager"><?php echo esc_html( $fc_roles['manager'] ); ?></option>
					</select>
				</div>
			<?php endif; ?>
		</div>
		<p class="fc-help"><?php esc_html_e( 'Korisnik dobija email sa linkom za postavljanje lozinke.', 'fluxiocargo' ); ?></p>
		<button class="fc-btn" type="submit"><?php esc_html_e( 'Dodaj korisnika', 'fluxiocargo' ); ?></button>
	</form>
</div>
