<?php
/**
 * Forma za prijavu (admin-post.php?action=fc_login -> inc/accounts/login.php).
 * Opcioni ?redirect_to= iz URL-a se prosleđuje (npr. nakon klika na "Plati" kao gost).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="space-y-4">
	<?php wp_nonce_field( 'fc_login' ); ?>
	<input type="hidden" name="action" value="fc_login">
	<input type="hidden" name="redirect_to" value="<?php echo esc_attr( esc_url_raw( wp_unslash( $_GET['redirect_to'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification ?>">
	<div>
		<label class="fc-label" for="fc-login-email">Email</label>
		<input id="fc-login-email" type="text" name="email" class="fc-input" required autocomplete="username" autofocus>
	</div>
	<div>
		<div class="flex items-center justify-between">
			<label class="fc-label" for="fc-login-pass"><?php esc_html_e( 'Lozinka', 'fluxiocargo' ); ?></label>
			<a class="text-xs font-medium text-primary" href="<?php echo esc_url( wp_lostpassword_url( fc_page_url( 'login' ) ) ); ?>"><?php esc_html_e( 'Zaboravljena lozinka?', 'fluxiocargo' ); ?></a>
		</div>
		<input id="fc-login-pass" type="password" name="password" class="fc-input" required autocomplete="current-password">
	</div>
	<label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" value="1" checked> <?php esc_html_e( 'Zapamti me', 'fluxiocargo' ); ?></label>
	<button type="submit" class="fc-btn w-full py-3"><?php esc_html_e( 'Prijava', 'fluxiocargo' ); ?></button>
	<p class="text-center text-sm text-slate-500"><?php esc_html_e( 'Nemate nalog?', 'fluxiocargo' ); ?> <a class="font-semibold text-primary" href="<?php echo esc_url( fc_page_url( 'register' ) ); ?>"><?php esc_html_e( 'Otvorite ga', 'fluxiocargo' ); ?></a></p>
</form>
