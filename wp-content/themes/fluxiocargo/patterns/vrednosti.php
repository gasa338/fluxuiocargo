<?php
/**
 * Title: Misija i brojke – slika levo, naslov i 2×2 kartice sa brojkama desno
 * Slug: fluxiocargo/vrednosti
 * Categories: fc-sekcije
 * Keywords: misija, vrednosti, statistika
 * Viewport Width: 1400
 * Description: Kao "Mission Vision & Values".
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_broj = function ( $broj, $opis ) {
	return '<!-- wp:column --><div class="wp-block-column"><!-- wp:group {"className":"is-style-fc-kartica","style":{"spacing":{"blockGap":"0.25rem"}},"layout":{"type":"flex","orientation":"vertical","justifyContent":"center"}} --><div class="wp-block-group is-style-fc-kartica">'
		. '<!-- wp:paragraph {"align":"center","className":"is-style-fc-broj","fontSize":"x-large"} --><p class="has-text-align-center is-style-fc-broj has-x-large-font-size">' . esc_html( $broj ) . '</p><!-- /wp:paragraph -->'
		. '<!-- wp:paragraph {"align":"center","textColor":"muted","fontSize":"small"} --><p class="has-text-align-center has-muted-color has-text-color has-small-font-size">' . esc_html( $opis ) . '</p><!-- /wp:paragraph -->'
		. '</div><!-- /wp:group --></div><!-- /wp:column -->';
};
?>
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|80","bottom":"var:preset|spacing|80"}}},"backgroundColor":"white","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-white-background-color has-background" style="padding-top:var(--wp--preset--spacing--80);padding-bottom:var(--wp--preset--spacing--80)"><!-- wp:columns {"verticalAlignment":"center","align":"wide","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|60"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"45%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:45%"><!-- wp:image {"sizeSlug":"large","style":{"border":{"radius":"16px"}}} -->
<figure class="wp-block-image size-large has-custom-border"><img src="<?php echo fc_img( 'why-choose-us.jpg' ); // phpcs:ignore ?>" alt="Tim berze" style="border-radius:16px"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"55%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:55%"><!-- wp:paragraph {"className":"is-style-fc-nadnaslov"} -->
<p class="is-style-fc-nadnaslov">Naša misija</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Da svaka tura bude puna, a svaki dogovor jasan</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"textColor":"muted"} -->
<p class="has-muted-color has-text-color">Dajemo informacije koje su potrebne za brzu odluku – rutu, kilometražu, vozilo, firmu i istoriju saradnje – i ne stojimo između vas i partnera.</p>
<!-- /wp:paragraph -->

<!-- wp:columns {"style":{"spacing":{"blockGap":{"left":"var:preset|spacing|30","top":"var:preset|spacing|30"}}}} -->
<div class="wp-block-columns"><?php echo $fc_broj( '2.000+', 'ponuda dnevno' ) . $fc_broj( '1.000+', 'firmi i prevoznika' ); // phpcs:ignore ?></div>
<!-- /wp:columns -->

<!-- wp:columns {"style":{"spacing":{"blockGap":{"left":"var:preset|spacing|30","top":"var:preset|spacing|30"}}}} -->
<div class="wp-block-columns"><?php echo $fc_broj( '40', 'država' ) . $fc_broj( '24/7', 'objava i pretraga' ); // phpcs:ignore ?></div>
<!-- /wp:columns -->

<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"var:preset|spacing|40"}}}} -->
<div class="wp-block-buttons" style="margin-top:var(--wp--preset--spacing--40)"><!-- wp:button {"className":"is-style-fc-strelica"} -->
<div class="wp-block-button is-style-fc-strelica"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/o-nama/' ) ); ?>">O nama</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
