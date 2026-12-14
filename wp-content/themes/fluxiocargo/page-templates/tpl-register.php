<?php
/**
 * Template Name: Berza - Registracija
 *
 * Sadržaj stranice iz editora (ako postoji) se prikazuje iznad forme.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
get_header();
fc_template(
	'layout/page-header',
	array(
		'title'    => get_the_title(),
		'subtitle' => __( 'Registrujte firmu, transportnu kompaniju ili sebe kao vozača sa kamionom.', 'fluxiocargo' ),
	)
);
?>
<div class="container max-w-5xl py-10">
	<?php fc_render_notices(); ?>
	<?php
	while ( have_posts() ) {
		the_post();
		if ( get_the_content() ) {
			echo '<div class="fc-prose mb-8">';
			the_content();
			echo '</div>';
		}
	}
	fc_template( 'account/register-form' );
	?>
</div>
<?php
get_footer();
