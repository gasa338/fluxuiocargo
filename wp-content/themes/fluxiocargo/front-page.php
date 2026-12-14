<?php
/**
 * Početna strana. Sekcije su u template-parts/home/ - redosled se menja filterom 'fc_home_sections'.
 * Tekstovi hero sekcije i statistike: Opcije teme > Početna.
 * Ako je za početnu izabrana stranica sa sadržajem, sadržaj se prikazuje posle sekcija.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
get_header();

$fc_sections = apply_filters( 'fc_home_sections', array( 'hero', 'services', 'latest', 'how', 'cta' ) );
foreach ( $fc_sections as $fc_section ) {
	fc_template( 'home/' . $fc_section );
}

if ( 'page' === get_option( 'show_on_front' ) ) {
	while ( have_posts() ) {
		the_post();
		if ( get_the_content() ) {
			echo '<section class="container py-14"><div class="fc-prose mx-auto max-w-4xl">';
			the_content();
			echo '</div></section>';
		}
	}
}

get_footer();
