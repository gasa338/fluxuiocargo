<?php
/**
 * Pojedinačni blog post.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	fc_template( 'layout/page-header', array( 'title' => get_the_title(), 'subtitle' => get_the_date() ) );
	?>
	<div class="container py-12">
		<article class="fc-card fc-prose mx-auto max-w-4xl">
			<?php if ( has_post_thumbnail() ) : ?>
				<?php the_post_thumbnail( 'large', array( 'class' => 'mb-6 w-full rounded-lg' ) ); ?>
			<?php endif; ?>
			<?php the_content(); ?>
		</article>
		<?php if ( comments_open() || get_comments_number() ) : ?>
			<div class="mx-auto mt-8 max-w-4xl"><?php comments_template(); ?></div>
		<?php endif; ?>
	</div>
	<?php
endwhile;

get_footer();
