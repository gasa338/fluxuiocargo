<?php
/**
 * Title: Za koga je berza – tekst, dve kartice sa plavom ivicom, dugme i velika slika sa malom preko
 * Slug: fluxiocargo/za-korisnike
 * Categories: fc-sekcije
 * Keywords: za koga, prevoznici, nalogodavci, tim
 * Viewport Width: 1400
 * Description: Kao "Meet The Team: Experts In Logistics Management".
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_kartica = function ( $naslov, $tekst ) {
	return '<!-- wp:column --><div class="wp-block-column"><!-- wp:group {"style":{"border":{"left":{"color":"var:preset|color|primary","width":"4px","style":"solid"},"radius":"8px"},"spacing":{"padding":{"top":"var:preset|spacing|30","bottom":"var:preset|spacing|30","left":"var:preset|spacing|30","right":"var:preset|spacing|30"},"blockGap":"0.5rem"},"dimensions":{"minHeight":"100%"}},"backgroundColor":"white","layout":{"type":"default"}} -->'
		. '<div class="wp-block-group has-white-background-color has-background" style="border-radius:8px;border-left-color:var(--wp--preset--color--primary);border-left-style:solid;border-left-width:4px;min-height:100%;padding-top:var(--wp--preset--spacing--30);padding-right:var(--wp--preset--spacing--30);padding-bottom:var(--wp--preset--spacing--30);padding-left:var(--wp--preset--spacing--30)">'
		. '<!-- wp:heading {"level":4} --><h4 class="wp-block-heading">' . esc_html( $naslov ) . '</h4><!-- /wp:heading -->'
		. '<!-- wp:paragraph {"textColor":"muted","fontSize":"small"} --><p class="has-muted-color has-text-color has-small-font-size">' . esc_html( $tekst ) . '</p><!-- /wp:paragraph -->'
		. '</div><!-- /wp:group --></div><!-- /wp:column -->';
};
?>
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|80","bottom":"var:preset|spacing|80"}}},"backgroundColor":"base","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-base-background-color has-background" style="padding-top:var(--wp--preset--spacing--80);padding-bottom:var(--wp--preset--spacing--80)"><!-- wp:columns {"verticalAlignment":"center","align":"wide","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|60"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"50%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:paragraph {"className":"is-style-fc-nadnaslov"} -->
<p class="is-style-fc-nadnaslov">Za koga je berza</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Za one koji imaju robu i za one koji je voze</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"textColor":"muted"} -->
<p class="has-muted-color has-text-color">Tri vrste naloga, jedna berza. Firma može da doda kolege i jednog administratora naloga koji vodi oglase umesto vlasnika.</p>
<!-- /wp:paragraph -->

<!-- wp:columns {"style":{"spacing":{"blockGap":{"left":"var:preset|spacing|30"}}}} -->
<div class="wp-block-columns"><?php echo $fc_kartica( 'Nalogodavci i špediteri', 'Objavite teret za par minuta, primajte prijave prevoznika i birajte najbolju ponudu.' ) . $fc_kartica( 'Transportne firme i vozači', 'Pronađite utovar za povratnu turu, objavite slobodan kamion i budite prvi uz obaveštenja.' ); // phpcs:ignore ?></div>
<!-- /wp:columns -->

<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"var:preset|spacing|40"}}}} -->
<div class="wp-block-buttons" style="margin-top:var(--wp--preset--spacing--40)"><!-- wp:button {"className":"is-style-fc-strelica"} -->
<div class="wp-block-button is-style-fc-strelica"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( fc_page_url( 'register' ) ); ?>">Registruj se</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"50%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:image {"sizeSlug":"large","style":{"border":{"radius":"16px"}}} -->
<figure class="wp-block-image size-large has-custom-border"><img src="<?php echo fc_img( 'warehouse.jpg' ); // phpcs:ignore ?>" alt="Skladište i logistika" style="border-radius:16px"/></figure>
<!-- /wp:image -->

<!-- wp:group {"style":{"spacing":{"margin":{"top":"-7rem"}}},"layout":{"type":"flex","justifyContent":"right"}} -->
<div class="wp-block-group" style="margin-top:-7rem"><!-- wp:image {"width":"220px","sizeSlug":"medium","className":"is-style-fc-okvir"} -->
<figure class="wp-block-image size-medium is-resized is-style-fc-okvir"><img src="<?php echo fc_img( 'truck_front.jpg' ); // phpcs:ignore ?>" alt="Kamion" style="width:220px"/></figure>
<!-- /wp:image --></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
