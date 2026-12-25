<?php
/**
 * Šablon jednog UPUTSTVA iz baze znanja (CPT fc_kb). Sadržaj: baza-znanja/views/clanak.php.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

get_header();
echo fc_ekran_html( 'fc_kb_clanak' ); // phpcs:ignore WordPress.Security.EscapeOutput
get_footer();
