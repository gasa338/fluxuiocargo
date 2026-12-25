<?php
/**
 * ZAGLAVLJE za klasične PHP šablone (ekrani aplikacije: oglasi, profil firme, Moj nalog, baza znanja).
 *
 * Sam sadržaj zaglavlja (kontakt traka, logo, meni, dugmad naloga) je isti kao u blok šablonima –
 * šablon-deo "header" (parts/header.html → patterns/zaglavlje.php), pa se menja na jednom mestu.
 * Deo se renderuje PRE wp_head() da bi stilovi blokova bili u <head>.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_zaglavlje = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header","className":"fc-site-header"} /-->' );
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
<?php echo $fc_zaglavlje; // phpcs:ignore WordPress.Security.EscapeOutput -- HTML blokova. ?>
<main id="fc-main" class="wp-block-group fc-main">
