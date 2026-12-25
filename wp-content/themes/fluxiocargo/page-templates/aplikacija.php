<?php
/**
 * Template Name: Ekran aplikacije
 * Template Post Type: page
 *
 * Stranice aplikacije (liste oglasa, firme, Moj nalog i svi tabovi, prijava, registracija, kontakt…).
 * Sadržaj stranice je shortcode ekrana (npr. [fc_utovari]) – vidi inc/shortcodes.php. Šablon se postavlja
 * automatski pri pravljenju stranica (fc_create_system_pages); može se izabrati i ručno u editoru stranice.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) {
	the_post();
	the_content();
}
get_footer();
