<?php
/**
 * Title: O nama – naslov, statistike, slika i prednosti sa ikonicama
 * Slug: fluxiocargo/o-nama-brojke
 * Categories: fc-sekcije
 * Keywords: o nama, statistika, brojke, prednosti
 * Viewport Width: 1400
 * Description: Tri kolone: kartica sa 4 broja, slika, lista prednosti (kao "Our Journey…").
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_broj = function ( $broj, $opis, $poslednji = false ) {
	$out  = '<!-- wp:group {"style":{"spacing":{"blockGap":"0.25rem","padding":{"top":"var:preset|spacing|30","bottom":"var:preset|spacing|30"}}},"layout":{"type":"flex","orientation":"vertical","justifyContent":"center"}} -->';
	$out .= '<div class="wp-block-group" style="padding-top:var(--wp--preset--spacing--30);padding-bottom:var(--wp--preset--spacing--30)"><!-- wp:paragraph {"align":"center","className":"is-style-fc-broj","fontSize":"x-large"} --><p class="has-text-align-center is-style-fc-broj has-x-large-font-size">' . esc_html( $broj ) . '</p><!-- /wp:paragraph -->';
	$out .= '<!-- wp:paragraph {"align":"center","fontSize":"small"} --><p class="has-text-align-center has-small-font-size">' . esc_html( $opis ) . '</p><!-- /wp:paragraph --></div><!-- /wp:group -->';
	if ( ! $poslednji ) {
		$out .= '<!-- wp:separator {"className":"is-style-wide"} --><hr class="wp-block-separator has-alpha-channel-opacity is-style-wide"/><!-- /wp:separator -->';
	}
	return $out;
};
$fc_prednost = function ( $ikona, $naslov, $tekst, $poslednji = false ) {
	$out  = '<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|30"}},"layout":{"type":"flex","flexWrap":"nowrap","verticalAlignment":"top"}} --><div class="wp-block-group">';
	$out .= '<!-- wp:image {"className":"is-style-fc-ikonica"} --><figure class="wp-block-image is-style-fc-ikonica"><img src="' . fc_ikonica_uri( $ikona ) . '" alt=""/></figure><!-- /wp:image -->';
	$out .= '<!-- wp:group {"style":{"spacing":{"blockGap":"0.35rem"}},"layout":{"type":"flex","orientation":"vertical"}} --><div class="wp-block-group"><!-- wp:heading {"level":4} --><h4 class="wp-block-heading">' . esc_html( $naslov ) . '</h4><!-- /wp:heading -->';
	$out .= '<!-- wp:paragraph {"textColor":"muted","fontSize":"small"} --><p class="has-muted-color has-text-color has-small-font-size">' . esc_html( $tekst ) . '</p><!-- /wp:paragraph --></div><!-- /wp:group --></div><!-- /wp:group -->';
	if ( ! $poslednji ) {
		$out .= '<!-- wp:separator {"className":"is-style-wide"} --><hr class="wp-block-separator has-alpha-channel-opacity is-style-wide"/><!-- /wp:separator -->';
	}
	return $out;
};
?>
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|80","bottom":"var:preset|spacing|80"}}},"backgroundColor":"white","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-white-background-color has-background" style="padding-top:var(--wp--preset--spacing--80);padding-bottom:var(--wp--preset--spacing--80)"><!-- wp:columns {"verticalAlignment":"bottom","align":"wide"} -->
<div class="wp-block-columns alignwide are-vertically-aligned-bottom"><!-- wp:column {"verticalAlignment":"bottom","width":"60%"} -->
<div class="wp-block-column is-vertically-aligned-bottom" style="flex-basis:60%"><!-- wp:paragraph {"className":"is-style-fc-nadnaslov"} -->
<p class="is-style-fc-nadnaslov">O berzi</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Godine iskustva u transportu, sada u jednoj aplikaciji</h2>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"bottom","width":"40%"} -->
<div class="wp-block-column is-vertically-aligned-bottom" style="flex-basis:40%"><!-- wp:paragraph {"textColor":"muted"} -->
<p class="has-muted-color has-text-color">Povezujemo one koji imaju robu sa onima koji imaju kamion. Bez posrednika i provizije – direktan kontakt, provereni podaci i pregled ko je šta objavio i realizovao.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:spacer {"height":"var:preset|spacing|50"} -->
<div style="height:var(--wp--preset--spacing--50)" aria-hidden="true" class="wp-block-spacer"></div>
<!-- /wp:spacer -->

<!-- wp:columns {"align":"wide"} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"width":"24%"} -->
<div class="wp-block-column" style="flex-basis:24%"><!-- wp:group {"className":"is-style-fc-kartica-siva","style":{"spacing":{"blockGap":"0","padding":{"top":"var:preset|spacing|20","bottom":"var:preset|spacing|20"}}},"layout":{"type":"default"}} -->
<div class="wp-block-group is-style-fc-kartica-siva" style="padding-top:var(--wp--preset--spacing--20);padding-bottom:var(--wp--preset--spacing--20)"><?php echo $fc_broj( '2.000+', 'ponuda dnevno' ) . $fc_broj( '1.000+', 'firmi i prevoznika' ) . $fc_broj( '640.000', 'poštanskih brojeva u bazi' ) . $fc_broj( '40', 'država u ponudi', true ); // phpcs:ignore ?></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column {"width":"34%"} -->
<div class="wp-block-column" style="flex-basis:34%"><!-- wp:image {"sizeSlug":"large","style":{"border":{"radius":"16px"}}} -->
<figure class="wp-block-image size-large has-custom-border"><img src="<?php echo fc_img( 'banner_slider.jpg' ); // phpcs:ignore ?>" alt="Kamioni na utovaru" style="border-radius:16px"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column -->

<!-- wp:column {"width":"42%"} -->
<div class="wp-block-column" style="flex-basis:42%"><?php echo $fc_prednost( 'route', 'Utovari sa rutom i kilometražom', 'Mesto i datum utovara i istovara, dodatna mesta, mapa rute i distanca preko Google mapa.' ) . $fc_prednost( 'shield', 'Proverene firme i profili', 'Svaka firma i prevoznik ima profil: objavljeni i realizovani utovari, oznaka „Proverena”.' ) . $fc_prednost( 'bell', 'Obaveštenja odmah ili dnevno', 'Novi utovar za vašu rutu stiže mejlom ili na WhatsApp – odmah, jednom ili više puta dnevno.', true ); // phpcs:ignore ?></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
