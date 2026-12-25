<?php
/**
 * Šablon jednog oglasa (CPT fc_truck). Sadržaj: berza/views/oglas.php (detalj po vrsti u berza/views/detalj-truck.php).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

get_header();
echo fc_ekran_html( 'fc_oglas' ); // phpcs:ignore WordPress.Security.EscapeOutput
get_footer();
