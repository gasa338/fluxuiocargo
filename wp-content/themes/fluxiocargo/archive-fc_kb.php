<?php
/**
 * Šablon BAZE ZNANJA – početna /baza-znanja/ (oblasti, pretraga). Sadržaj: baza-znanja/views/arhiva.php.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

get_header();
echo fc_ekran_html( 'fc_kb_arhiva' ); // phpcs:ignore WordPress.Security.EscapeOutput
get_footer();
