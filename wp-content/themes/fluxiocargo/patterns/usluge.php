<?php
/**
 * Title: Usluge – šest kartica sa ikonicom, naslovom, tekstom i linkom
 * Slug: fluxiocargo/usluge
 * Categories: fc-sekcije
 * Keywords: usluge, kartice, berza
 * Viewport Width: 1400
 * Description: Centriran naslov i mreža 3×2 kartica (kao "Your Logistics, Our Expertise").
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_kartica = function ( $ikona, $naslov, $tekst, $url, $link = 'Saznaj više' ) {
	return '<!-- wp:column --><div class="wp-block-column"><!-- wp:group {"className":"is-style-fc-kartica","style":{"dimensions":{"minHeight":"100%"}},"layout":{"type":"flex","orientation":"vertical"}} --><div class="wp-block-group is-style-fc-kartica" style="min-height:100%">'
		. '<!-- wp:image {"className":"is-style-fc-ikonica"} --><figure class="wp-block-image is-style-fc-ikonica"><img src="' . fc_ikonica_uri( $ikona ) . '" alt=""/></figure><!-- /wp:image -->'
		. '<!-- wp:heading {"level":3,"fontSize":"large"} --><h3 class="wp-block-heading has-large-font-size">' . esc_html( $naslov ) . '</h3><!-- /wp:heading -->'
		. '<!-- wp:paragraph {"textColor":"muted","fontSize":"small"} --><p class="has-muted-color has-text-color has-small-font-size">' . esc_html( $tekst ) . '</p><!-- /wp:paragraph -->'
		. '<!-- wp:paragraph {"style":{"typography":{"fontWeight":"600"}},"fontSize":"small"} --><p class="has-small-font-size" style="font-weight:600"><a href="' . esc_url( $url ) . '">' . esc_html( $link ) . ' →</a></p><!-- /wp:paragraph -->'
		. '</div><!-- /wp:group --></div><!-- /wp:column -->';
};
?>
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|80","bottom":"var:preset|spacing|80"}}},"backgroundColor":"base","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-base-background-color has-background" style="padding-top:var(--wp--preset--spacing--80);padding-bottom:var(--wp--preset--spacing--80)"><!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"flex","orientation":"vertical","justifyContent":"center"}} -->
<div class="wp-block-group"><!-- wp:paragraph {"className":"is-style-fc-nadnaslov"} -->
<p class="is-style-fc-nadnaslov">Šta nudi berza</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"textAlign":"center"} -->
<h2 class="wp-block-heading has-text-align-center">Sve za vaš transport na jednom mestu</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","className":"is-style-fc-uvod"} -->
<p class="has-text-align-center is-style-fc-uvod">Od ponude tereta i slobodnog tovarnog prostora do skladišta, carinjenja i obaveštenja u realnom vremenu.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:spacer {"height":"var:preset|spacing|50"} -->
<div style="height:var(--wp--preset--spacing--50)" aria-hidden="true" class="wp-block-spacer"></div>
<!-- /wp:spacer -->

<!-- wp:columns {"align":"wide"} -->
<div class="wp-block-columns alignwide"><?php echo $fc_kartica( 'box', 'Utovari (ponuda tereta)', 'Objavite teret sa mestom i datumom utovara, dodatnim mestima i traženim vozilom. Prevoznici se prijavljuju direktno.', fc_page_url( 'loads' ), 'Pogledaj utovare' ) . $fc_kartica( 'truck', 'Slobodni kamioni', 'Ponudite slobodan tovarni prostor iz voznog parka – gde je kamion i kuda ide – i nađite povratnu turu.', fc_page_url( 'trucks' ), 'Slobodni kamioni' ) . $fc_kartica( 'warehouse', 'Skladišta', 'Slobodan skladišni prostor po tipu i površini: grejana, hladna, carinska i otvorena skladišta.', fc_page_url( 'warehouses' ), 'Pogledaj skladišta' ); // phpcs:ignore ?></div>
<!-- /wp:columns -->

<!-- wp:columns {"align":"wide"} -->
<div class="wp-block-columns alignwide"><?php echo $fc_kartica( 'globe', 'Ostale usluge', 'Carinjenje, špedicija, osiguranje robe, pretovar i šlep služba – partneri za ceo lanac transporta.', fc_page_url( 'services' ), 'Ostale usluge' ) . $fc_kartica( 'bell', 'Obaveštenja na WhatsApp', 'Novi utovar za vašu rutu stiže odmah, jednom ili više puta dnevno – po paketu koji izaberete.', fc_page_url( 'pricing' ), 'Paketi obaveštenja' ) . $fc_kartica( 'users', 'Firme i prevoznici', 'Profili firmi i vozača sa realizovanim utovarima. Pratite partnere i saznajte prvi kad objave nešto novo.', fc_page_url( 'companies' ), 'Lista firmi' ); // phpcs:ignore ?></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
