<?php
/**
 * Title: Hero – nadnaslov, veliki naslov, tekst, dva dugmeta i slika kamiona
 * Slug: fluxiocargo/hero
 * Categories: fc-sekcije, featured
 * Keywords: hero, početna, naslov
 * Viewport Width: 1400
 * Description: Prva sekcija početne strane (kao "Delivering Success…").
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|70"}}},"gradient":"svetla","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-svetla-gradient-background has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--70)"><!-- wp:columns {"verticalAlignment":"center","align":"wide","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|60"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"52%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:52%"><!-- wp:paragraph {"className":"is-style-fc-nadnaslov"} -->
<p class="is-style-fc-nadnaslov">Transportna berza – utovari, kamioni, skladišta</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1,"className":"is-style-fc-istaknuto"} -->
<h1 class="wp-block-heading is-style-fc-istaknuto">Pun kamion u oba pravca, <strong>bez praznih kilometara</strong></h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"is-style-fc-uvod"} -->
<p class="is-style-fc-uvod">Objavite teret, pronađite slobodan kamion ili skladište i dogovorite se direktno – nalogodavci, transportne firme i vozači sa sopstvenim kamionom na jednom mestu.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"var:preset|spacing|40"}}}} -->
<div class="wp-block-buttons" style="margin-top:var(--wp--preset--spacing--40)"><!-- wp:button {"className":"is-style-fc-strelica"} -->
<div class="wp-block-button is-style-fc-strelica"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( fc_page_url( 'register' ) ); ?>">Otvori besplatan nalog</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( fc_page_url( 'loads' ) ); ?>">Pogledaj utovare</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->

<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|40","margin":{"top":"var:preset|spacing|50"}}},"layout":{"type":"flex","flexWrap":"wrap"}} -->
<div class="wp-block-group" style="margin-top:var(--wp--preset--spacing--50)"><!-- wp:paragraph {"fontSize":"small","textColor":"muted"} -->
<p class="has-muted-color has-text-color has-small-font-size"><strong>2.000+</strong> ponuda dnevno</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"fontSize":"small","textColor":"muted"} -->
<p class="has-muted-color has-text-color has-small-font-size"><strong>1.000+</strong> firmi i prevoznika</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"fontSize":"small","textColor":"muted"} -->
<p class="has-muted-color has-text-color has-small-font-size"><strong>40</strong> država</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"48%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:48%"><!-- wp:image {"sizeSlug":"large","className":"is-style-fc-okvir","style":{"border":{"radius":{"topLeft":"120px","topRight":"24px","bottomLeft":"24px","bottomRight":"24px"}}}} -->
<figure class="wp-block-image size-large has-custom-border is-style-fc-okvir"><img src="<?php echo fc_img( 'banner_slider.jpg' ); // phpcs:ignore ?>" alt="Kamion na putu – transportna berza" style="border-top-left-radius:120px;border-top-right-radius:24px;border-bottom-left-radius:24px;border-bottom-right-radius:24px"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
