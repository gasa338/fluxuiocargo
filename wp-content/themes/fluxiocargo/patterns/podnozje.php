<?php
/**
 * Title: Podnožje – o berzi, linkovi, kontakt, mreže
 * Slug: fluxiocargo/podnozje
 * Categories: fc-zaglavlje
 * Block Types: core/template-part/footer
 * Description: Tamno podnožje u četiri kolone i donja traka sa autorskim pravima.
 *
 * Tekst i kontakt: Berza → Podešavanja → Opšte.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_tel   = fc_option( 'company_phone' );
$fc_mail  = fc_option( 'company_email' );
$fc_mreze = array_filter(
	array(
		'facebook'  => fc_option( 'facebook' ),
		'instagram' => fc_option( 'instagram' ),
		'linkedin'  => fc_option( 'linkedin' ),
	)
);
$fc_li = function ( $label, $url ) {
	return '<!-- wp:list-item --><li><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li><!-- /wp:list-item -->';
};
?>
<!-- wp:group {"align":"full","className":"is-style-fc-sekcija-tamna","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|40"},"margin":{"top":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull is-style-fc-sekcija-tamna" style="margin-top:var(--wp--preset--spacing--70);padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--40)"><!-- wp:columns {"align":"wide"} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"width":"38%"} -->
<div class="wp-block-column" style="flex-basis:38%"><!-- wp:image {"width":"170px","sizeSlug":"full","style":{"border":{"radius":"0px"}}} -->
<figure class="wp-block-image size-full is-resized has-custom-border"><img src="<?php echo fc_img( 'logotb8.png' ); // phpcs:ignore ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" style="border-radius:0px;width:170px"/></figure>
<!-- /wp:image -->

<!-- wp:paragraph {"style":{"color":{"text":"#ffffffbf"}},"fontSize":"small"} -->
<p class="has-text-color has-small-font-size" style="color:#ffffffbf"><?php echo esc_html( fc_option( 'footer_about' ) ); ?></p>
<!-- /wp:paragraph -->

<?php if ( $fc_mreze ) : ?><!-- wp:social-links {"size":"has-small-icon-size","layout":{"type":"flex","flexWrap":"nowrap"}} -->
<ul class="wp-block-social-links has-small-icon-size"><?php foreach ( $fc_mreze as $fc_servis => $fc_url ) : ?><!-- wp:social-link {"url":"<?php echo esc_url( $fc_url ); ?>","service":"<?php echo esc_attr( $fc_servis ); ?>"} /--><?php endforeach; ?></ul>
<!-- /wp:social-links --><?php endif; ?></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":4} -->
<h4 class="wp-block-heading"><?php esc_html_e( 'Berza', 'fluxiocargo' ); ?></h4>
<!-- /wp:heading -->

<!-- wp:list {"style":{"spacing":{"padding":{"left":"0"}}},"className":"fc-lista-linkova","fontSize":"small"} -->
<ul style="padding-left:0" class="wp-block-list fc-lista-linkova has-small-font-size"><?php echo $fc_li( __( 'Utovari', 'fluxiocargo' ), fc_page_url( 'loads' ) ) . $fc_li( __( 'Slobodni kamioni', 'fluxiocargo' ), fc_page_url( 'trucks' ) ) . $fc_li( __( 'Skladišta', 'fluxiocargo' ), fc_page_url( 'warehouses' ) ) . $fc_li( __( 'Ostale usluge', 'fluxiocargo' ), fc_page_url( 'services' ) ); // phpcs:ignore ?></ul>
<!-- /wp:list --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":4} -->
<h4 class="wp-block-heading"><?php esc_html_e( 'Za korisnike', 'fluxiocargo' ); ?></h4>
<!-- /wp:heading -->

<!-- wp:list {"style":{"spacing":{"padding":{"left":"0"}}},"className":"fc-lista-linkova","fontSize":"small"} -->
<ul style="padding-left:0" class="wp-block-list fc-lista-linkova has-small-font-size"><?php echo $fc_li( __( 'Firme', 'fluxiocargo' ), fc_page_url( 'companies' ) ) . $fc_li( __( 'Vozači', 'fluxiocargo' ), fc_page_url( 'drivers' ) ) . $fc_li( __( 'Naše usluge', 'fluxiocargo' ), home_url( '/servisi/' ) ) . $fc_li( __( 'Cenovnik', 'fluxiocargo' ), fc_page_url( 'pricing' ) ) . $fc_li( __( 'O nama', 'fluxiocargo' ), home_url( '/o-nama/' ) ) . $fc_li( __( 'Kako funkcioniše', 'fluxiocargo' ), home_url( '/kako-funkcionise/' ) ) . $fc_li( __( 'Česta pitanja', 'fluxiocargo' ), home_url( '/cesta-pitanja/' ) ); // phpcs:ignore ?></ul>
<!-- /wp:list --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":4} -->
<h4 class="wp-block-heading"><?php esc_html_e( 'Kontakt', 'fluxiocargo' ); ?></h4>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"color":{"text":"#ffffffbf"}},"fontSize":"small"} -->
<p class="has-text-color has-small-font-size" style="color:#ffffffbf"><?php echo esc_html( fc_option( 'company_address' ) ); ?><?php echo $fc_tel ? '<br><a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $fc_tel ) ) . '">' . esc_html( $fc_tel ) . '</a>' : ''; // phpcs:ignore ?><?php echo $fc_mail ? '<br><a href="mailto:' . esc_attr( $fc_mail ) . '">' . esc_html( $fc_mail ) . '</a>' : ''; // phpcs:ignore ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-fc-zuto"} -->
<div class="wp-block-button is-style-fc-zuto"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( fc_page_url( 'register' ) ); ?>"><?php esc_html_e( 'Otvori nalog', 'fluxiocargo' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:separator {"align":"wide","style":{"color":{"background":"#ffffff1f"}},"className":"has-alpha-channel-opacity"} -->
<hr class="wp-block-separator alignwide has-text-color has-alpha-channel-opacity has-background" style="background-color:#ffffff1f;color:#ffffff1f"/>
<!-- /wp:separator -->

<!-- wp:group {"align":"wide","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->
<div class="wp-block-group alignwide"><!-- wp:paragraph {"style":{"color":{"text":"#ffffff99"}},"fontSize":"x-small"} -->
<p class="has-text-color has-x-small-font-size" style="color:#ffffff99">© <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?></p>
<!-- /wp:paragraph -->

<?php if ( fc_option( 'terms_url' ) ) : ?><!-- wp:paragraph {"fontSize":"x-small"} -->
<p class="has-x-small-font-size"><a href="<?php echo esc_url( fc_option( 'terms_url' ) ); ?>"><?php esc_html_e( 'Uslovi korišćenja', 'fluxiocargo' ); ?></a></p>
<!-- /wp:paragraph --><?php endif; ?></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:fc/ekran {"ekran":"fc_modal"} /-->
