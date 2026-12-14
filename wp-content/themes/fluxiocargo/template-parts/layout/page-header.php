<?php
/**
 * Zaglavlje stranice (naslov na tamnoj pozadini).
 * Args: title, subtitle (opciono), actions (HTML dugmadi, opciono).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="relative overflow-hidden bg-secondary">
	<div class="absolute inset-0 bg-[radial-gradient(circle_at_80%_0%,rgb(var(--fc-primary)/0.25),transparent_55%)]"></div>
	<div class="container relative flex flex-col gap-4 py-10 md:flex-row md:items-end md:justify-between">
		<div>
			<?php fc_breadcrumbs(); ?>
			<h1 class="text-3xl font-extrabold text-white md:text-4xl"><?php echo esc_html( $args['title'] ?? '' ); ?></h1>
			<?php if ( ! empty( $args['subtitle'] ) ) : ?>
				<p class="mt-2 max-w-2xl text-white/70"><?php echo esc_html( $args['subtitle'] ); ?></p>
			<?php endif; ?>
		</div>
		<?php if ( ! empty( $args['actions'] ) ) : ?>
			<div class="flex flex-wrap gap-2"><?php echo $args['actions']; // phpcs:ignore WordPress.Security.EscapeOutput -- HTML generisan u šablonu. ?></div>
		<?php endif; ?>
	</div>
</section>
