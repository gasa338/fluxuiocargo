<?php
/**
 * "Moj nalog" > Korisnici (samo vlasnik firme): lista, dodavanje, uklanjanje.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

if ( ! fc_is_company_owner() ) {
	echo '<div class="fc-card">' . esc_html__( 'Samo administrator firme upravlja korisnicima.', 'fluxiocargo' ) . '</div>';
	return;
}
$fc_members = fc_get_company_members( fc_get_user_company_id() );
?>
<h2 class="mb-4 text-2xl"><?php esc_html_e( 'Korisnici firme', 'fluxiocargo' ); ?></h2>
<div class="grid gap-6 xl:grid-cols-5">
	<div class="overflow-x-auto rounded-lg border border-slate-200 bg-white xl:col-span-3">
		<table class="fc-table">
			<thead><tr><th><?php esc_html_e( 'Ime', 'fluxiocargo' ); ?></th><th>Email</th><th><?php esc_html_e( 'Telefon', 'fluxiocargo' ); ?></th><th><?php esc_html_e( 'Uloga', 'fluxiocargo' ); ?></th><th></th></tr></thead>
			<tbody>
			<?php foreach ( $fc_members as $fc_m ) : ?>
				<tr>
					<td class="font-medium"><?php echo esc_html( $fc_m->display_name ); ?><div class="text-xs text-slate-500"><?php echo esc_html( $fc_m->position ); ?></div></td>
					<td><?php echo esc_html( $fc_m->user_email ); ?></td>
					<td><?php echo esc_html( $fc_m->phone ); ?></td>
					<td><?php echo 'owner' === $fc_m->member_role ? '<span class="fc-badge bg-primary/10 text-primary">' . esc_html__( 'Administrator', 'fluxiocargo' ) . '</span>' : esc_html__( 'Zaposleni', 'fluxiocargo' ); ?></td>
					<td class="text-right">
						<?php if ( 'owner' !== $fc_m->member_role ) : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-confirm>
								<?php wp_nonce_field( 'fc_remove_member' ); ?>
								<input type="hidden" name="action" value="fc_remove_member">
								<input type="hidden" name="user_id" value="<?php echo (int) $fc_m->user_id; ?>">
								<button class="inline-flex text-slate-400 hover:text-red-600" type="submit" aria-label="<?php esc_attr_e( 'Ukloni', 'fluxiocargo' ); ?>"><?php echo fc_icon( 'trash', 'w-5 h-5' ); // phpcs:ignore ?></button>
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
		</div>
		<p class="fc-help"><?php esc_html_e( 'Korisnik dobija email sa linkom za postavljanje lozinke.', 'fluxiocargo' ); ?></p>
		<button class="fc-btn" type="submit"><?php esc_html_e( 'Dodaj korisnika', 'fluxiocargo' ); ?></button>
	</form>
</div>
