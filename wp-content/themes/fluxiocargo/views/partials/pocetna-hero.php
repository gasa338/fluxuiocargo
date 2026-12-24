<?php
/**
 * Početna: hero sa brzom pretragom utovara (šalje na stranicu Utovari sa filterima).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_image = fc_option( 'hero_image' ) ? fc_option( 'hero_image' ) : FC_URI . '/assets/images/banner_slider.jpg';
$fc_stats = array();
for ( $fc_i = 1; $fc_i <= 4; $fc_i++ ) {
	$fc_parts = explode( '|', (string) fc_option( 'stat_' . $fc_i ) );
	if ( 2 === count( $fc_parts ) ) {
		$fc_stats[] = $fc_parts;
	}
}
?>
<section class="relative overflow-hidden bg-secondary">
	<img src="<?php echo esc_url( $fc_image ); ?>" alt="" class="absolute inset-0 h-full w-full object-cover opacity-30">
	<div class="absolute inset-0 bg-gradient-to-r from-secondary via-secondary/90 to-secondary/40"></div>
	<div class="fc-container relative py-20 lg:py-28">
		<div class="max-w-3xl">
			<span class="fc-badge bg-primary/20 text-primary"><?php bloginfo( 'name' ); ?></span>
			<h1 class="mt-4 text-4xl font-extrabold leading-tight text-white md:text-6xl"><?php echo esc_html( fc_option( 'hero_title' ) ); ?></h1>
			<p class="mt-5 max-w-2xl text-lg text-white/75"><?php echo esc_html( fc_option( 'hero_text' ) ); ?></p>
		</div>

		<form action="<?php echo esc_url( fc_page_url( 'loads' ) ); ?>" method="get" class="mt-10 grid max-w-4xl gap-3 rounded-2xl bg-white p-4 shadow-2xl md:grid-cols-[1fr_1fr_1fr_auto]">
			<div>
				<label class="fc-label"><?php esc_html_e( 'Utovar (država)', 'fluxiocargo' ); ?></label>
				<?php fc_country_select( 'from[]', '', array( 'placeholder' => __( 'Sve države', 'fluxiocargo' ) ) ); ?>
			</div>
			<div>
				<label class="fc-label"><?php esc_html_e( 'Istovar (država)', 'fluxiocargo' ); ?></label>
				<?php fc_country_select( 'to[]', '', array( 'placeholder' => __( 'Sve države', 'fluxiocargo' ) ) ); ?>
			</div>
			<div>
				<label class="fc-label"><?php esc_html_e( 'Tip vozila', 'fluxiocargo' ); ?></label>
				<?php fc_lookup_select( 'vehicle_type', 'vehicle[]', '', array( 'placeholder' => __( 'Svi tipovi', 'fluxiocargo' ) ) ); ?>
			</div>
			<div class="flex items-end">
				<button class="fc-btn h-[42px] w-full px-6" type="submit"><?php esc_html_e( 'Traži teret', 'fluxiocargo' ); ?></button>
			</div>
		</form>

		<?php if ( $fc_stats ) : ?>
			<dl class="mt-12 grid max-w-4xl grid-cols-2 gap-6 md:grid-cols-4">
				<?php foreach ( $fc_stats as $fc_stat ) : ?>
					<div class="flex flex-col-reverse">
						<dt class="text-sm text-white/60"><?php echo esc_html( $fc_stat[1] ); ?></dt>
						<dd class="text-3xl font-extrabold text-white"><?php echo esc_html( $fc_stat[0] ); ?></dd>
					</div>
				<?php endforeach; ?>
			</dl>
		<?php endif; ?>
	</div>
</section>
