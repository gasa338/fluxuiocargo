<?php
/**
 * Title: Zaglavlje – kontakt traka, logo, meni i nalog
 * Slug: fluxiocargo/zaglavlje
 * Categories: fc-zaglavlje
 * Block Types: core/template-part/header
 * Description: Tamna kontakt traka + tamna glavna traka (logo, linkovi, dugmad naloga). Zaglavlje je lepljivo: pri skrolu ostaje samo glavna traka (assets/js – initStickyHeader).
 *
 * Kontakt podaci i mreže: Berza → Podešavanja → Opšte. Meni se menja u Izgled → Editor → Navigacija.
 * Dinamički delovi (promo traka, status pretplate, dugmad naloga) su blokovi "Transportna berza – ekran".
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_tel     = fc_option( 'company_phone' );
$fc_mail    = fc_option( 'company_email' );
$fc_adresa  = fc_option( 'company_address' );
$fc_mreze   = array_filter(
	array(
		'facebook'  => fc_option( 'facebook' ),
		'instagram' => fc_option( 'instagram' ),
		'linkedin'  => fc_option( 'linkedin' ),
	)
);
$fc_ikona   = function ( $d ) {
	return '<span class="fc-tl-ikona"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg></span>';
};
$fc_link    = function ( $key ) {
	return esc_url( fc_page_url( $key ) );
};
?>
<!-- wp:fc/ekran {"ekran":"fc_promo_traka"} /-->

<!-- wp:group {"align":"full","className":"is-style-fc-gornja-traka","style":{"spacing":{"padding":{"top":"0.6rem","bottom":"0.6rem"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull is-style-fc-gornja-traka" style="padding-top:0.6rem;padding-bottom:0.6rem"><!-- wp:group {"align":"wide","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->
<div class="wp-block-group alignwide"><!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|40"}},"layout":{"type":"flex","flexWrap":"wrap"}} -->
<div class="wp-block-group"><?php if ( $fc_adresa ) : ?><!-- wp:paragraph {"className":"fc-tl-adresa"} -->
<p class="fc-tl-adresa"><?php echo $fc_ikona( '<path d="M12 21s-7-6.2-7-12a7 7 0 0 1 14 0c0 5.8-7 12-7 12z"/><circle cx="12" cy="9" r="2.5"/>' ) . esc_html( $fc_adresa ); // phpcs:ignore ?></p>
<!-- /wp:paragraph --><?php endif; ?>

<?php if ( $fc_tel ) : ?><!-- wp:paragraph -->
<p><?php echo $fc_ikona( '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>' ); // phpcs:ignore ?><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $fc_tel ) ); ?>"><?php echo esc_html( $fc_tel ); ?></a></p>
<!-- /wp:paragraph --><?php endif; ?>

<?php if ( $fc_mail ) : ?><!-- wp:paragraph -->
<p><?php echo $fc_ikona( '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>' ); // phpcs:ignore ?><a href="mailto:<?php echo esc_attr( $fc_mail ); ?>"><?php echo esc_html( $fc_mail ); ?></a></p>
<!-- /wp:paragraph --><?php endif; ?></div>
<!-- /wp:group -->

<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|30"}},"layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group"><!-- wp:fc/ekran {"ekran":"fc_oznaka_pretplate"} /-->

<?php if ( $fc_mreze ) : ?><!-- wp:social-links {"size":"has-small-icon-size","className":"is-style-default","layout":{"type":"flex","flexWrap":"nowrap"}} -->
<ul class="wp-block-social-links has-small-icon-size is-style-default"><?php foreach ( $fc_mreze as $fc_servis => $fc_url ) : ?><!-- wp:social-link {"url":"<?php echo esc_url( $fc_url ); ?>","service":"<?php echo esc_attr( $fc_servis ); ?>"} /--><?php endforeach; ?></ul>
<!-- /wp:social-links --><?php endif; ?></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"fc-glavna-traka","style":{"spacing":{"padding":{"top":"0.7rem","bottom":"0.7rem"}}},"backgroundColor":"secondary","textColor":"white","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull fc-glavna-traka has-white-color has-secondary-background-color has-text-color has-background" style="padding-top:0.7rem;padding-bottom:0.7rem"><!-- wp:group {"align":"wide","style":{"spacing":{"blockGap":"var:preset|spacing|40"}},"layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->
<div class="wp-block-group alignwide"><?php if ( has_custom_logo() ) : ?><!-- wp:site-logo {"width":160,"shouldSyncIcon":false} /--><?php else : ?><!-- wp:image {"width":"160px","sizeSlug":"full","linkDestination":"custom","style":{"border":{"radius":"0px"}}} -->
<figure class="wp-block-image size-full is-resized has-custom-border"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo fc_img( 'logotb8.png' ); // phpcs:ignore ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" style="border-radius:0px;width:160px"/></a></figure>
<!-- /wp:image --><?php endif; ?>

<!-- wp:navigation {"overlayMenu":"mobile","overlayBackgroundColor":"secondary","overlayTextColor":"white","className":"fc-nav","layout":{"type":"flex","justifyContent":"center","flexWrap":"nowrap"},"style":{"spacing":{"blockGap":"1.6rem"}}} -->
<!-- wp:navigation-link {"label":"<?php esc_attr_e( 'Utovari', 'fluxiocargo' ); ?>","url":"<?php echo $fc_link( 'loads' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"<?php esc_attr_e( 'Slobodni kamioni', 'fluxiocargo' ); ?>","url":"<?php echo $fc_link( 'trucks' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"<?php esc_attr_e( 'Firme', 'fluxiocargo' ); ?>","url":"<?php echo $fc_link( 'companies' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"<?php esc_attr_e( 'Usluge', 'fluxiocargo' ); ?>","url":"<?php echo esc_url( home_url( '/servisi/' ) ); ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"<?php esc_attr_e( 'Cenovnik', 'fluxiocargo' ); ?>","url":"<?php echo $fc_link( 'pricing' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"<?php esc_attr_e( 'O nama', 'fluxiocargo' ); ?>","url":"<?php echo esc_url( home_url( '/o-nama/' ) ); ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"<?php esc_attr_e( 'Kontakt', 'fluxiocargo' ); ?>","url":"<?php echo $fc_link( 'contact' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- /wp:navigation -->

<!-- wp:fc/ekran {"ekran":"fc_nalog_dugmad"} /--></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
