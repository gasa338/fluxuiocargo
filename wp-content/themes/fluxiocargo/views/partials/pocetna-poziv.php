<?php
/**
 * Početna: poziv na registraciju (gosti) ili na objavu (članovi).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="fc-container py-16">
	<div class="relative overflow-hidden rounded-3xl bg-primary px-8 py-12 text-white md:px-14">
		<img src="<?php echo esc_url( FC_URI . '/assets/images/truck_front.jpg' ); ?>" alt="" class="absolute inset-0 h-full w-full object-cover opacity-15 mix-blend-multiply">
		<div class="relative flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
			<div>
				<h2 class="text-3xl font-extrabold text-white"><?php esc_html_e( 'Isprobajte Transportnu berzu', 'fluxiocargo' ); ?></h2>
				<p class="mt-2 max-w-xl text-white/85">
					<?php
					if ( (int) fc_option( 'trial_days' ) ) {
						printf( esc_html__( 'Prvih %d dana besplatno. Bez ugovora - pretplata se plaća mesečno, online.', 'fluxiocargo' ), (int) fc_option( 'trial_days' ) );
					} else {
						esc_html_e( 'Bez ugovora - pretplata se plaća mesečno, online.', 'fluxiocargo' );
					}
					?>
				</p>
			</div>
			<?php if ( is_user_logged_in() ) : ?>
				<a class="inline-flex items-center justify-center rounded-lg bg-white px-6 py-3 font-semibold text-primary hover:bg-white/90" href="<?php echo esc_url( fc_dashboard_url( 'loads', array( 'action' => 'new' ) ) ); ?>"><?php esc_html_e( 'Objavi teret', 'fluxiocargo' ); ?></a>
			<?php else : ?>
				<a class="inline-flex items-center justify-center rounded-lg bg-white px-6 py-3 font-semibold text-primary hover:bg-white/90" href="<?php echo esc_url( fc_page_url( 'register' ) ); ?>"><?php esc_html_e( 'Otvori nalog besplatno', 'fluxiocargo' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</section>
