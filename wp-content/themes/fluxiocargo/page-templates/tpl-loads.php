<?php
/**
 * Template Name: Berza - Utovari
 *
 * Lista oglasa sa filterima. Sav prikaz je u template-parts/listings/page.php.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) {
	the_post();
	fc_template( 'listings/page', array( 'kind' => 'load' ) );
}
get_footer();
