<?php
/**
 * Omotač za sve WooCommerce stranice (korpa, checkout, moj nalog...).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
get_header();
fc_template( 'layout/page-header', array( 'title' => is_singular() ? get_the_title() : woocommerce_page_title( false ) ) );
?>
<div class="container py-12">
	<div class="fc-card">
		<?php woocommerce_content(); ?>
	</div>
</div>
<?php
get_footer();
