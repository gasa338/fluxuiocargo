<?php
/**
 * Poruka kada korisnik nema pristup detaljima (gost ili istekla pretplata).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="py-6 text-center">
	<div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-primary/10 text-primary"><?php echo fc_icon( 'lock', 'w-7 h-7' ); // phpcs:ignore ?></div>
	<?php if ( is_user_logged_in() ) : ?>
		<h3 class="text-xl"><?php esc_html_e( 'Pretplata je istekla', 'fluxiocargo' ); ?></h3>
		<p class="mx-auto mt-2 max-w-md text-slate-600"><?php esc_html_e( 'Produžite pretplatu da biste videli detalje oglasa i kontakt podatke.', 'fluxiocargo' ); ?></p>
		<a class="fc-btn mt-5" href="<?php echo esc_url( fc_renew_url() ); ?>"><?php esc_html_e( 'Plati pretplatu', 'fluxiocargo' ); ?></a>
	<?php else : ?>
		<h3 class="text-xl"><?php esc_html_e( 'Detalji su dostupni članovima', 'fluxiocargo' ); ?></h3>
		<p class="mx-auto mt-2 max-w-md text-slate-600"><?php esc_html_e( 'Prijavite se ili otvorite nalog da biste videli detalje, firmu i kontakt.', 'fluxiocargo' ); ?></p>
		<div class="mt-5 flex justify-center gap-3">
			<a class="fc-btn-outline" href="<?php echo esc_url( fc_page_url( 'login' ) ); ?>"><?php esc_html_e( 'Prijava', 'fluxiocargo' ); ?></a>
			<a class="fc-btn" href="<?php echo esc_url( fc_page_url( 'register' ) ); ?>"><?php esc_html_e( 'Otvori nalog', 'fluxiocargo' ); ?></a>
		</div>
	<?php endif; ?>
</div>
