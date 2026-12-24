<?php
/**
 * Title: Cenovnik – pretplata i paketi WhatsApp obaveštenja (3 kolone sa plavim zaglavljem)
 * Slug: fluxiocargo/cenovnik
 * Categories: fc-sekcije
 * Keywords: cenovnik, cene, paketi, pretplata
 * Viewport Width: 1400
 * Description: Naslov + živi prikaz svih paketa (blok fc_paketi – pretplata i aktivni WhatsApp paketi iz podešavanja).
 *
 * Cena pretplate: WooCommerce proizvod ili Berza → Podešavanja → Pretplata → "Tekst cene".
 * Cene paketa obaveštenja: Berza → WhatsApp → Paketi.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

?>
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|80","bottom":"var:preset|spacing|80"}}},"backgroundColor":"base","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-base-background-color has-background" style="padding-top:var(--wp--preset--spacing--80);padding-bottom:var(--wp--preset--spacing--80)"><!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"flex","orientation":"vertical","justifyContent":"center"}} -->
<div class="wp-block-group"><!-- wp:paragraph {"className":"is-style-fc-nadnaslov"} -->
<p class="is-style-fc-nadnaslov">Cenovnik</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"textAlign":"center"} -->
<h2 class="wp-block-heading has-text-align-center">Izaberite paket</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","className":"is-style-fc-uvod"} -->
<p class="has-text-align-center is-style-fc-uvod">Plaćanje isključivo online. Pretplata važi mesec dana, uz 2 dana gratis posle isteka i obaveštenje mejlom.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:spacer {"height":"var:preset|spacing|50"} -->
<div style="height:var(--wp--preset--spacing--50)" aria-hidden="true" class="wp-block-spacer"></div>
<!-- /wp:spacer -->

<!-- wp:group {"align":"wide","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide"><!-- wp:fc/ekran {"ekran":"fc_paketi"} /--></div>
<!-- /wp:group -->

<!-- wp:paragraph {"align":"center","fontSize":"small"} -->
<p class="has-text-align-center has-small-font-size"><a href="<?php echo esc_url( fc_page_url( 'pricing' ) ); ?>">Sve o paketima, plaćanju i obaveštenjima →</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
