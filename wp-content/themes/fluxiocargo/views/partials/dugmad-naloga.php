<?php
/**
 * Dugmad u headeru: gost (Prijava / Registracija) ili ulogovan (Moj nalog / Odjava).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
?>
<?php if ( is_user_logged_in() ) : ?>
	<a class="fc-btn-outline" href="<?php echo esc_url( fc_page_url( 'dashboard' ) ); ?>"><?php echo fc_icon( 'user', 'w-4 h-4' ); // phpcs:ignore ?> <span class="max-sm:sr-only"><?php esc_html_e( 'Moj nalog', 'fluxiocargo' ); ?></span></a>
	<a class="fc-btn-outline" href="<?php echo esc_url( fc_logout_url() ); ?>" title="<?php esc_attr_e( 'Odjava', 'fluxiocargo' ); ?>"><?php echo fc_icon( 'logout', 'w-4 h-4' ); // phpcs:ignore ?><span class="sr-only"><?php esc_html_e( 'Odjava', 'fluxiocargo' ); ?></span></a>
<?php else : ?>
	<a class="fc-btn-outline" href="<?php echo esc_url( fc_page_url( 'login' ) ); ?>"><?php esc_html_e( 'Prijava', 'fluxiocargo' ); ?></a>
	<a class="fc-btn" href="<?php echo esc_url( fc_page_url( 'register' ) ); ?>"><?php esc_html_e( 'Otvori nalog', 'fluxiocargo' ); ?></a>
<?php endif; ?>
