<?php
/**
 * Kartica blog posta u listi.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
?>
<article <?php post_class( 'fc-card p-0 overflow-hidden flex flex-col' ); ?>>
	<?php if ( has_post_thumbnail() ) : ?>
		<a href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'medium_large', array( 'class' => 'h-48 w-full object-cover' ) ); ?></a>
	<?php endif; ?>
	<div class="flex flex-1 flex-col p-6">
		<p class="text-xs text-slate-500"><?php echo esc_html( get_the_date() ); ?></p>
		<h2 class="mt-1 text-lg"><a class="hover:text-primary" href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
		<p class="mt-2 flex-1 text-sm text-slate-600"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 22 ) ); ?></p>
		<a class="mt-4 text-sm font-semibold text-primary" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Pročitaj više', 'fluxiocargo' ); ?> &rarr;</a>
	</div>
</article>
