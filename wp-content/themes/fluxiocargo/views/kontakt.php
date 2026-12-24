<?php
/**
 * Ekran KONTAKT ([fc_kontakt]): kontakt podaci iz opcija teme + Contact Form 7 forma (fc_contact_form()).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_tel = fc_option( 'company_phone' );
fc_view( 'partials/naslov', array( 'title' => __( 'Kontakt', 'fluxiocargo' ), 'subtitle' => __( 'Pitanja o berzi, pretplati ili saradnji – javite nam se.', 'fluxiocargo' ) ) );
?>
<div class="fc-container py-14">
	<div class="grid gap-10 lg:grid-cols-5">
		<div class="space-y-6 lg:col-span-2">
			<div class="fc-card space-y-4">
				<?php if ( fc_option( 'company_address' ) ) : ?>
					<p class="flex gap-3"><span class="text-primary"><?php echo fc_icon( 'home' ); // phpcs:ignore ?></span><?php echo esc_html( fc_option( 'company_address' ) ); ?></p>
				<?php endif; ?>
				<?php if ( $fc_tel ) : ?>
					<p class="flex gap-3"><span class="text-primary"><?php echo fc_icon( 'phone' ); // phpcs:ignore ?></span><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $fc_tel ) ); ?>"><?php echo esc_html( $fc_tel ); ?></a></p>
				<?php endif; ?>
				<p class="flex gap-3"><span class="text-primary"><?php echo fc_icon( 'mail' ); // phpcs:ignore ?></span><a href="mailto:<?php echo esc_attr( fc_option( 'company_email' ) ); ?>"><?php echo esc_html( fc_option( 'company_email' ) ); ?></a></p>
			</div>
		</div>
		<div class="fc-card lg:col-span-3">
			<h2 class="mb-6 text-2xl"><?php esc_html_e( 'Pošaljite poruku', 'fluxiocargo' ); ?></h2>
			<?php fc_contact_form(); ?>
		</div>
	</div>
</div>
