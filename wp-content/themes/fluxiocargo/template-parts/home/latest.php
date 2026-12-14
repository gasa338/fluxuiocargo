<?php
/**
 * Početna: najnoviji utovari (10 komada) - ista tabela kao na stranici Utovari.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_user_logged_in() && ! fc_guests_can_see_list() ) {
	return;
}
$fc_result = fc_query_loads( array( 'sort' => 'new' ), 1, 10 );
if ( ! $fc_result['items'] ) {
	return;
}
?>
<section class="container py-16">
	<div class="mb-6 flex items-end justify-between gap-4">
		<div>
			<p class="text-sm font-semibold uppercase tracking-wider text-primary"><?php esc_html_e( 'Uživo sa berze', 'fluxiocargo' ); ?></p>
			<h2 class="mt-1 text-3xl"><?php esc_html_e( 'Najnoviji utovari', 'fluxiocargo' ); ?></h2>
		</div>
		<a class="fc-btn-outline" href="<?php echo esc_url( fc_page_url( 'loads' ) ); ?>"><?php esc_html_e( 'Svi utovari', 'fluxiocargo' ); ?></a>
	</div>
	<?php
	fc_template(
		'listings/table-load',
		array(
			'items'    => $fc_result['items'],
			'can_view' => fc_user_can_view_details(),
		)
	);
	?>
</section>
