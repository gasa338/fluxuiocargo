<?php
/**
 * Podrazumevani šablon (blog lista, arhive, pretraga).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
get_header();

if ( is_home() && ! is_front_page() ) {
	$fc_title = get_the_title( (int) get_option( 'page_for_posts' ) );
} elseif ( is_search() ) {
	/* translators: %s: pojam pretrage */
	$fc_title = sprintf( __( 'Rezultati pretrage: %s', 'fluxiocargo' ), get_search_query() );
} elseif ( is_archive() ) {
	$fc_title = wp_strip_all_tags( get_the_archive_title() );
} else {
	$fc_title = get_bloginfo( 'name' );
}
fc_template( 'layout/page-header', array( 'title' => $fc_title ) );
?>
<div class="container py-12">
	<?php if ( have_posts() ) : ?>
		<div class="grid gap-8 md:grid-cols-2 lg:grid-cols-3">
			<?php
			while ( have_posts() ) :
				the_post();
				fc_template( 'layout/post-card' );
			endwhile;
			?>
		</div>
		<div class="mt-10"><?php the_posts_pagination( array( 'class' => 'fc-pagination' ) ); ?></div>
	<?php else : ?>
		<p class="fc-card"><?php esc_html_e( 'Nema sadržaja.', 'fluxiocargo' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
