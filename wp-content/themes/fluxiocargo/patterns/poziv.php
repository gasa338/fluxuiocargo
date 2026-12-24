<?php
/**
 * Title: Poziv na akciju – tamna traka sa naslovom i dva dugmeta
 * Slug: fluxiocargo/poziv
 * Categories: fc-sekcije, call-to-action
 * Keywords: poziv, registracija, cta
 * Viewport Width: 1400
 * Description: Završna sekcija početne strane.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","bottom":"var:preset|spacing|40"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40)"><!-- wp:group {"align":"wide","style":{"border":{"radius":"24px"},"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60","left":"var:preset|spacing|60","right":"var:preset|spacing|60"}}},"gradient":"hero","textColor":"white","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->
<div class="wp-block-group alignwide has-white-color has-hero-gradient-background has-text-color has-background" style="border-radius:24px;padding-top:var(--wp--preset--spacing--60);padding-right:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60);padding-left:var(--wp--preset--spacing--60)"><!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|20"},"layout":{"selfStretch":"fixed","flexSize":"620px"}},"layout":{"type":"flex","orientation":"vertical"}} -->
<div class="wp-block-group"><!-- wp:heading {"textColor":"white"} -->
<h2 class="wp-block-heading has-white-color has-text-color">Prvi teret ili prva tura – već danas</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"color":{"text":"#ffffffcc"}}} -->
<p class="has-text-color" style="color:#ffffffcc">Registracija traje dva minuta. Nova firma dobija probni period – bez kartice i bez obaveze.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-fc-zuto"} -->
<div class="wp-block-button is-style-fc-zuto"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( fc_page_url( 'register' ) ); ?>">Otvori nalog</a></div>
<!-- /wp:button -->

<!-- wp:button {"textColor":"white","className":"is-style-outline","style":{"border":{"color":"#ffffff80"}}} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link has-white-color has-text-color wp-element-button has-border-color" style="border-color:#ffffff80" href="<?php echo esc_url( fc_page_url( 'contact' ) ); ?>">Kontaktirajte nas</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
