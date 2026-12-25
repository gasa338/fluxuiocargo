<?php
/**
 * Šablon PROFILA FIRME (CPT fc_firma, URL /firma/{naziv}/).
 * Sadržaj: imenik/views/profil.php – vide ga samo prijavljeni članovi; kontakt samo uz aktivnu pretplatu.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

get_header();
echo fc_ekran_html( 'fc_profil_firme' ); // phpcs:ignore WordPress.Security.EscapeOutput
get_footer();
