<?php
/**
 * Template Name: Berza - Moj nalog
 *
 * Kontrolna tabla člana. Tabovi su definisani u fc_dashboard_tabs() (inc/accounts/profile.php),
 * svaki tab je jedan fajl u template-parts/dashboard/.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

// Samo za ulogovane.
if ( ! is_user_logged_in() ) {
	fc_redirect( fc_page_url( 'login', array( 'redirect_to' => rawurlencode( get_permalink() ) ) ), 'login_required' );
}

$fc_tabs = fc_dashboard_tabs();
$fc_tab  = fc_request( 'tab', 'overview' );
if ( ! isset( $fc_tabs[ $fc_tab ] ) || ( $fc_tabs[ $fc_tab ][3] && ! fc_is_company_owner() ) ) {
	$fc_tab = 'overview';
}

get_header();
fc_template(
	'layout/page-header',
	array(
		'title'    => get_the_title(),
		'subtitle' => wp_get_current_user()->display_name . ( fc_current_company() ? ' · ' . fc_current_company()->name : '' ),
	)
);
?>
<div class="container py-8">
	<?php fc_render_notices(); ?>
	<?php fc_template( 'common/subscription-banner' ); ?>
	<div class="grid gap-6 lg:grid-cols-[240px_1fr]">
		<aside><?php fc_template( 'dashboard/nav', array( 'current' => $fc_tab ) ); ?></aside>
		<section class="min-w-0">
			<?php fc_template( $fc_tabs[ $fc_tab ][2], array( 'tab' => $fc_tab ) ); ?>
		</section>
	</div>
</div>
<?php
get_footer();
