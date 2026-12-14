<?php
/**
 * "Moj nalog" > Profil i lozinka.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_user   = wp_get_current_user();
$fc_member = fc_get_member( $fc_user->ID );
?>
<h2 class="mb-4 text-2xl"><?php esc_html_e( 'Profil i lozinka', 'fluxiocargo' ); ?></h2>
<div class="grid gap-6 lg:grid-cols-2">
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fc-card space-y-3">
		<?php wp_nonce_field( 'fc_save_profile' ); ?>
		<input type="hidden" name="action" value="fc_save_profile">
		<h3 class="text-lg"><?php esc_html_e( 'Moji podaci', 'fluxiocargo' ); ?></h3>
		<div class="grid grid-cols-2 gap-3">
			<div><label class="fc-label"><?php esc_html_e( 'Ime', 'fluxiocargo' ); ?></label><input class="fc-input" name="first_name" value="<?php echo esc_attr( $fc_user->first_name ); ?>"></div>
			<div><label class="fc-label"><?php esc_html_e( 'Prezime', 'fluxiocargo' ); ?></label><input class="fc-input" name="last_name" value="<?php echo esc_attr( $fc_user->last_name ); ?>"></div>
			<div><label class="fc-label"><?php esc_html_e( 'Telefon', 'fluxiocargo' ); ?></label><input class="fc-input" name="phone" value="<?php echo esc_attr( $fc_member ? $fc_member->phone : '' ); ?>"></div>
			<div><label class="fc-label"><?php esc_html_e( 'Pozicija', 'fluxiocargo' ); ?></label><input class="fc-input" name="position" value="<?php echo esc_attr( $fc_member ? $fc_member->position : '' ); ?>"></div>
			<div class="col-span-2"><label class="fc-label">Email</label><input class="fc-input bg-slate-50" value="<?php echo esc_attr( $fc_user->user_email ); ?>" disabled></div>
		</div>
		<button class="fc-btn" type="submit"><?php esc_html_e( 'Sačuvaj', 'fluxiocargo' ); ?></button>
	</form>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fc-card space-y-3">
		<?php wp_nonce_field( 'fc_change_password' ); ?>
		<input type="hidden" name="action" value="fc_change_password">
		<h3 class="text-lg"><?php esc_html_e( 'Promena lozinke', 'fluxiocargo' ); ?></h3>
		<div><label class="fc-label"><?php esc_html_e( 'Trenutna lozinka', 'fluxiocargo' ); ?></label><input class="fc-input" type="password" name="current_password" required autocomplete="current-password"></div>
		<div><label class="fc-label"><?php esc_html_e( 'Nova lozinka', 'fluxiocargo' ); ?></label><input class="fc-input" type="password" name="password" minlength="8" required autocomplete="new-password"></div>
		<div><label class="fc-label"><?php esc_html_e( 'Ponovite novu lozinku', 'fluxiocargo' ); ?></label><input class="fc-input" type="password" name="password2" minlength="8" required autocomplete="new-password"></div>
		<button class="fc-btn" type="submit"><?php esc_html_e( 'Promeni lozinku', 'fluxiocargo' ); ?></button>
	</form>
</div>
