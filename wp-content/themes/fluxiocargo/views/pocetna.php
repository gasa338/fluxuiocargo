<?php
/**
 * Ekran POČETNA ([fc_pocetna] u templates/front-page.html).
 * Sekcije su u views/partials/pocetna-*.php – redosled i izbor: filter 'fc_home_sections'.
 * Tekstovi hero sekcije i statistike: Berza → Podešavanja → Početna.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

foreach ( apply_filters( 'fc_home_sections', array( 'hero', 'usluge', 'najnovije', 'kako', 'poziv' ) ) as $fc_section ) {
	fc_view( 'partials/pocetna-' . $fc_section );
}
