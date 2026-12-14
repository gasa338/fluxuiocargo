<?php
/**
 * Zajednička stranica liste oglasa (utovari / slobodni kamioni / skladišta).
 * Koriste je page-templates/tpl-loads.php, tpl-trucks.php, tpl-warehouses.php.
 *
 * Args: kind (load|truck|warehouse)
 *
 *  - ?view=ID  prikazuje detalj oglasa kao celu stranu (link koji se može podeliti)
 *  - inače     filteri + tabela + paginacija; klik na red otvara detalj u modalu (AJAX)
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_kind = $args['kind'];
$fc_k    = fc_listing_kind( $fc_kind );

// Dugme za objavu: član sa pristupom -> forma, član bez pretplate -> plaćanje, gost -> registracija.
if ( fc_user_can_post( $fc_kind ) ) {
	$fc_add_url = fc_dashboard_url( $fc_k['tab'], array( 'action' => 'new' ) );
} elseif ( is_user_logged_in() ) {
	$fc_add_url = fc_dashboard_url( 'billing' );
} else {
	$fc_add_url = fc_page_url( 'register' );
}
$fc_actions = sprintf( '<a class="fc-btn" href="%s">%s %s</a>', esc_url( $fc_add_url ), fc_icon( 'plus', 'w-4 h-4' ), esc_html( $fc_k['add'] ) );

fc_template(
	'layout/page-header',
	array(
		'title'    => get_the_title(),
		'subtitle' => get_the_excerpt() ? get_the_excerpt() : '',
		'actions'  => $fc_actions,
	)
);
?>
<div class="container py-8">
	<?php fc_render_notices(); ?>
	<?php fc_template( 'common/subscription-banner' ); ?>

	<?php
	// Detalj oglasa kao cela strana.
	$fc_view = absint( fc_request( 'view' ) );
	if ( $fc_view ) :
		$fc_row = fc_get_listing( $fc_kind, $fc_view );
		?>
		<p class="mb-4"><a class="text-sm font-semibold text-primary" href="<?php echo esc_url( remove_query_arg( 'view' ) ); ?>">&larr; <?php echo esc_html( $fc_k['plural'] ); ?></a></p>
		<div class="fc-card">
			<?php
			if ( ! $fc_row ) {
				echo '<p>' . esc_html__( 'Oglas nije pronađen ili je obrisan.', 'fluxiocargo' ) . '</p>';
			} elseif ( ! fc_user_can_view_details() ) {
				fc_template( 'common/locked' );
			} else {
				fc_count_view( $fc_kind, $fc_row );
				fc_template( 'listings/detail-' . $fc_kind, array( 'row' => $fc_row ) );
			}
			?>
		</div>
		<?php
		return;
	endif;

	// Gosti ne vide listu ako je tako podešeno.
	if ( ! is_user_logged_in() && ! fc_guests_can_see_list() ) :
		echo '<div class="fc-card">';
		fc_template( 'common/locked' );
		echo '</div>';
		return;
	endif;

	$fc_filters_fn = 'fc_' . $fc_kind . '_filters_from_request';
	$fc_query_fn   = 'fc_query_' . $fc_k['table'];
	$fc_filters    = call_user_func( $fc_filters_fn );
	$fc_result     = call_user_func( $fc_query_fn, $fc_filters, fc_current_page_num(), fc_per_page() );
	?>

	<?php fc_template( 'listings/filters-' . $fc_kind, array( 'filters' => $fc_filters ) ); ?>

	<div class="mb-3 flex items-center justify-between text-sm text-slate-500">
		<span><?php printf( esc_html__( 'Pronađeno: %s', 'fluxiocargo' ), '<strong class="text-slate-800">' . (int) $fc_result['total'] . '</strong>' ); // phpcs:ignore ?></span>
		<a href="<?php echo esc_url( add_query_arg( array() ) ); ?>" class="flex items-center gap-1 hover:text-primary"><?php echo fc_icon( 'refresh', 'w-4 h-4' ); // phpcs:ignore ?> <?php esc_html_e( 'Osveži', 'fluxiocargo' ); ?></a>
	</div>

	<?php
	fc_template(
		'listings/table-' . $fc_kind,
		array(
			'items'    => $fc_result['items'],
			'can_view' => fc_user_can_view_details(),
		)
	);
	fc_template(
		'common/pagination',
		array(
			'total'    => $fc_result['total'],
			'per_page' => fc_per_page(),
		)
	);
	?>
</div>
