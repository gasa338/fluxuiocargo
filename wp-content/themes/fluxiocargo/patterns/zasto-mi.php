<?php
/**
 * Title: Zašto mi – dve slike sa plavom statistikom, čekirana lista, citat i dugme
 * Slug: fluxiocargo/zasto-mi
 * Categories: fc-sekcije
 * Keywords: zašto, prednosti, lista
 * Viewport Width: 1400
 * Description: Kao "Our Commitment: Reliable And Efficient Logistics".
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|80","bottom":"var:preset|spacing|80"}}},"backgroundColor":"white","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-white-background-color has-background" style="padding-top:var(--wp--preset--spacing--80);padding-bottom:var(--wp--preset--spacing--80)"><!-- wp:columns {"verticalAlignment":"center","align":"wide","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|60"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"50%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:columns {"isStackedOnMobile":false,"style":{"spacing":{"blockGap":{"left":"var:preset|spacing|30"}}}} -->
<div class="wp-block-columns is-not-stacked-on-mobile"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:image {"sizeSlug":"large","style":{"border":{"radius":"16px"}}} -->
<figure class="wp-block-image size-large has-custom-border"><img src="<?php echo fc_img( 'why-choose-us.jpg' ); // phpcs:ignore ?>" alt="Utovar robe" style="border-radius:16px"/></figure>
<!-- /wp:image -->

<!-- wp:group {"className":"is-style-fc-stat","style":{"spacing":{"margin":{"top":"-3rem"},"blockGap":"0.25rem"}},"layout":{"type":"flex","orientation":"vertical"}} -->
<div class="wp-block-group is-style-fc-stat" style="margin-top:-3rem"><!-- wp:paragraph {"style":{"typography":{"fontWeight":"700","lineHeight":"1"}},"fontSize":"xx-large"} -->
<p class="has-xx-large-font-size" style="font-weight:700;line-height:1">25.000+</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size">realizovanih tura preko berze</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column {"style":{"spacing":{"padding":{"top":"var:preset|spacing|60"}}}} -->
<div class="wp-block-column" style="padding-top:var(--wp--preset--spacing--60)"><!-- wp:image {"sizeSlug":"large","style":{"border":{"radius":"16px"}}} -->
<figure class="wp-block-image size-large has-custom-border"><img src="<?php echo fc_img( 'warehouse.jpg' ); // phpcs:ignore ?>" alt="Skladište" style="border-radius:16px"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"50%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:paragraph {"className":"is-style-fc-nadnaslov"} -->
<p class="is-style-fc-nadnaslov">Zašto Transportna berza</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Pouzdano, brzo i bez posrednika</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"textColor":"muted"} -->
<p class="has-muted-color has-text-color">Berzu je napravio tim sa dugogodišnjim iskustvom u transportu. Svaka funkcija postoji jer je nekome iz prakse trebala – od dodatnih mesta utovara do obaveštenja za tačnu rutu.</p>
<!-- /wp:paragraph -->

<!-- wp:columns {"style":{"spacing":{"blockGap":{"left":"var:preset|spacing|30"}}}} -->
<div class="wp-block-columns"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:list {"className":"is-style-fc-cekirano"} -->
<ul class="wp-block-list is-style-fc-cekirano"><!-- wp:list-item -->
<li>Direktan kontakt sa oglašivačem</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Prijava ili preuzimanje oglasa</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:list {"className":"is-style-fc-cekirano"} -->
<ul class="wp-block-list is-style-fc-cekirano"><!-- wp:list-item -->
<li>Mapa rute i kilometraža</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Plaćanje online, bez ugovora</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:group {"className":"is-style-fc-istaknuto","layout":{"type":"default"}} -->
<div class="wp-block-group is-style-fc-istaknuto"><!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size">Mesečna pretplata, 2 dana gratis posle isteka i podsetnik mejlom pre svakog isteka – bez iznenađenja.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"var:preset|spacing|40"}}}} -->
<div class="wp-block-buttons" style="margin-top:var(--wp--preset--spacing--40)"><!-- wp:button {"className":"is-style-fc-strelica"} -->
<div class="wp-block-button is-style-fc-strelica"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/kako-funkcionise/' ) ); ?>">Kako funkcioniše</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
