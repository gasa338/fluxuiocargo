<?php
/**
 * Učitavanje CSS/JS fajlova teme.
 *
 *  - assets/css/app.css   build Tailwind-a (npm run build)
 *  - assets/js/app.js     sav JS teme (vanilla JS, bez jQuery-ja)
 *  - Tom Select (CDN)     lepši multi-select za filtere (države, tip vozila...)
 *  - Google Places        samo ako je unet API ključ u opcijama
 *
 * Boje iz opcija teme se ubacuju kao CSS promenljive (--fc-primary ...),
 * a Tailwind ih koristi kroz klase bg-primary, text-secondary, ...
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_enqueue_scripts',
	function () {
		$css_file = FC_DIR . '/assets/css/app.css';
		$js_file  = FC_DIR . '/assets/js/app.js';

		// Fontovi.
		wp_enqueue_style( 'fc-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap', array(), null );

		// Tom Select (multi select).
		wp_enqueue_style( 'tom-select', 'https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.min.css', array(), '2.3.1' );
		wp_enqueue_script( 'tom-select', 'https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js', array(), '2.3.1', true );

		// Stilovi teme (verzija = vreme izmene fajla, da se izbegne keš nakon build-a).
		wp_enqueue_style( 'fc-app', FC_URI . '/assets/css/app.css', array( 'tom-select' ), file_exists( $css_file ) ? filemtime( $css_file ) : FC_VERSION );
		wp_add_inline_style( 'fc-app', fc_color_variables_css() );

		wp_enqueue_script( 'fc-app', FC_URI . '/assets/js/app.js', array( 'tom-select' ), file_exists( $js_file ) ? filemtime( $js_file ) : FC_VERSION, true );
		wp_localize_script(
			'fc-app',
			'fcData',
			array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'fc_ajax' ),
				'mapsKey'  => (bool) fc_option( 'google_maps_key' ),
				'i18n'     => array(
					'confirmDelete' => __( 'Da li ste sigurni da želite da obrišete?', 'fluxiocargo' ),
					'loading'       => __( 'Učitavanje...', 'fluxiocargo' ),
				),
			)
		);

		// Google Places autocomplete za gradove - samo na stranicama sa formama.
		$key = fc_option( 'google_maps_key' );
		if ( $key && ( fc_is_page( 'dashboard' ) || fc_is_page( 'register' ) ) ) {
			wp_enqueue_script(
				'google-places',
				'https://maps.googleapis.com/maps/api/js?key=' . rawurlencode( $key ) . '&libraries=places&callback=fcInitPlaces&loading=async',
				array( 'fc-app' ),
				null,
				true
			);
		}

		if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}
	}
);

/**
 * CSS promenljive sa bojama iz opcija teme.
 * Tailwind konfiguracija (tailwind.config.js) koristi ove promenljive.
 *
 * @return string
 */
function fc_color_variables_css() {
	$colors = array(
		'primary'   => fc_option( 'color_primary' ),
		'secondary' => fc_option( 'color_secondary' ),
		'accent'    => fc_option( 'color_accent' ),
	);
	$css = ':root{';
	foreach ( $colors as $name => $hex ) {
		$rgb  = sscanf( ltrim( $hex, '#' ), '%02x%02x%02x' );
		$css .= sprintf( '--fc-%s:%d %d %d;', $name, $rgb[0] ?? 0, $rgb[1] ?? 0, $rgb[2] ?? 0 );
	}
	return $css . '}';
}
