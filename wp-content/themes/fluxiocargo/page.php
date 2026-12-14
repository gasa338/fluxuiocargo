<?php
/**
 * Obična stranica (sadržaj iz editora).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	fc_template( 'layout/page-header', array( 'title' => get_the_title() ) );
	?>
	<div class="container py-12">
		<article class="fc-card fc-prose mx-auto max-w-4xl">
			<?php the_content(); ?>
		</article>
	</div>
	<?php
endwhile;

get_footer();
