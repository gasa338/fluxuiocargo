<?php
/**
 * Ekrani aplikacije – svaki ekran je jedan shortcode koji učitava fajl iz views/ (ili modul/views/).
 *
 * Koriste se na dva mesta:
 *  - stranice aplikacije (sadržaj stranice je npr. [fc_utovari]) – prave se pri aktivaciji teme,
 *  - blok šabloni (templates/*.html, parts/*.html) preko dinamičkog bloka:
 *        <!-- wp:fc/ekran {"ekran":"fc_header"} /-->
 *    (dinamički blok se renderuje čist, bez <p>/<br> koje wpautop dodaje shortcode bloku).
 *
 * Novi ekran = novi red u fc_shortcodes() (ili filter 'fc_shortcodes' iz modula) + fajl u views/.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shortcode => [ view, podrazumevani argumenti ].
 * Argumenti shortcode-a ([fc_utovari kind="load"]) se spajaju sa podrazumevanim i dostupni su kao $args.
 *
 * @return array
 */
function fc_shortcodes() {
	return apply_filters(
		'fc_shortcodes',
		array(
			// Delovi (bez okvira ekrana).
			'fc_header'       => array( 'partials/header', array() ),
			'fc_footer'       => array( 'partials/footer', array() ),
			'fc_404'          => array( 'partials/404', array() ),
			'fc_najnovije'    => array( 'partials/pocetna-najnovije', array() ),
			'fc_promo_traka'      => array( 'partials/promo-traka', array() ),
			'fc_oznaka_pretplate' => array( 'partials/oznaka-pretplate', array() ),
			'fc_nalog_dugmad'     => array( 'partials/nalog-dugmad', array() ),
			'fc_modal'            => array( 'partials/modal', array() ),
			'fc_poruka'           => array( 'partials/poruka-blok', array() ),
			'fc_paketi'           => array( 'partials/paketi', array() ),
			// Ekrani.
			'fc_pocetna'      => array( 'pocetna', array() ),
			'fc_prijava'      => array( 'prijava', array() ),
			'fc_registracija' => array( 'registracija', array() ),
			'fc_kontakt'      => array( 'kontakt', array() ),
		)
	);
}

/**
 * HTML jednog ekrana (sa porukom ?fc_notice= i okvirom koji moduli mogu da dodaju).
 *
 * @param string $tag  Shortcode.
 * @param array  $atts Argumenti.
 * @return string
 */
function fc_ekran_html( $tag, $atts = array() ) {
	$all = fc_shortcodes();
	if ( ! isset( $all[ $tag ] ) ) {
		return '';
	}
	list( $view, $defaults ) = $all[ $tag ];

	$args = array_merge( (array) $defaults, (array) $atts );
	$html = fc_view_html( $view, $args );

	if ( 0 === strpos( $view, 'partials/' ) ) {
		return $html;
	}

	$notice = fc_notice_html();
	$notice = $notice ? '<div class="fc-container pt-6">' . $notice . '</div>' : '';

	// Filter fc_ekran_html: npr. okvir kontrolne table (dashboard/) oko ekrana.
	return apply_filters( 'fc_ekran_html', '<div class="fc-screen">' . $notice . $html . '</div>', $view, $tag );
}

add_action(
	'init',
	function () {
		foreach ( array_keys( fc_shortcodes() ) as $tag ) {
			add_shortcode(
				$tag,
				function ( $atts = array() ) use ( $tag ) {
					return fc_ekran_html( $tag, (array) $atts );
				}
			);
		}

		register_block_type(
			'fc/ekran',
			array(
				'title'           => __( 'Transportna berza – ekran', 'fluxiocargo' ),
				'category'        => 'theme',
				'attributes'      => array(
					'ekran' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'supports'        => array( 'html' => false ),
				'render_callback' => function ( $attrs ) {
					return fc_ekran_html( isset( $attrs['ekran'] ) ? $attrs['ekran'] : '' );
				},
			)
		);
	},
	20 // Posle modula, da filter fc_shortcodes već ima njihove ekrane.
);
