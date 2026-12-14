<?php
/**
 * Template Name: Berza - Prijava
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="relative overflow-hidden bg-secondary py-16">
	<div class="absolute inset-0 bg-cover bg-center opacity-20" style="background-image:url('<?php echo esc_url( FC_URI . '/assets/images/truck_front.jpg' ); ?>')"></div>
	<div class="container relative grid items-center gap-10 lg:grid-cols-2">
		<div class="hidden text-white lg:block">
			<h1 class="text-4xl font-extrabold text-white"><?php esc_html_e( 'Dobro došli nazad', 'fluxiocargo' ); ?></h1>
			<p class="mt-4 max-w-md text-white/70"><?php esc_html_e( 'Prijavite se i pogledajte najnovije utovare, slobodne kamione i skladišta.', 'fluxiocargo' ); ?></p>
		</div>
		<div class="fc-card mx-auto w-full max-w-md">
			<h2 class="mb-6 text-2xl"><?php the_title(); ?></h2>
			<?php fc_render_notices(); ?>
			<?php fc_template( 'account/login-form' ); ?>
		</div>
	</div>
</div>
<?php
get_footer();
