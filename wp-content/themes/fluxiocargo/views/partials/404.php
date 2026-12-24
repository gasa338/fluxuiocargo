<?php
/**
 * Stranica nije pronađena ([fc_404] u templates/404.html).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="fc-container py-24 text-center">
	<p class="text-7xl font-extrabold text-primary">404</p>
	<h1 class="mt-4 text-3xl"><?php esc_html_e( 'Stranica nije pronađena', 'fluxiocargo' ); ?></h1>
	<p class="mt-3 text-muted-foreground"><?php esc_html_e( 'Stranica koju tražite ne postoji ili je premeštena.', 'fluxiocargo' ); ?></p>
	<div class="mt-8 flex justify-center gap-3">
		<a class="fc-btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Početna', 'fluxiocargo' ); ?></a>
		<a class="fc-btn-outline" href="<?php echo esc_url( fc_page_url( 'loads' ) ); ?>"><?php esc_html_e( 'Pogledaj utovare', 'fluxiocargo' ); ?></a>
	</div>
</div>
