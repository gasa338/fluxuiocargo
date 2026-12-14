<?php
/**
 * Template Name: Berza - Slobodni kamioni
 *
 * Lista oglasa sa filterima. Sav prikaz je u template-parts/listings/page.php.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) {
	the_post();
	fc_template( 'listings/page', array( 'kind' => 'truck' ) );
}
get_footer();
