<?php
/**
 * "Moj nalog" > Moji utovari / Moji kamioni / Moja skladišta.
 * Args: tab (loads|trucks|warehouses).
 *
 *   bez action      -> lista oglasa firme
 *   ?action=new     -> forma za novi oglas
 *   ?action=edit&id -> forma za izmenu
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_map  = array( 'loads' => 'load', 'trucks' => 'truck', 'warehouses' => 'warehouse' );
$fc_kind = $fc_map[ $args['tab'] ] ?? 'load';
$fc_k    = fc_listing_kind( $fc_kind );
$fc_act  = fc_request( 'action' );

if ( in_array( $fc_act, array( 'new', 'edit' ), true ) ) {
	$fc_row = null;
	if ( 'edit' === $fc_act ) {
		$fc_row = fc_get_listing( $fc_kind, absint( fc_request( 'id' ) ) );
		if ( ! fc_user_can_manage_listing( $fc_row ) ) {
			echo '<div class="fc-card">' . esc_html__( 'Oglas ne postoji ili nemate pravo izmene.', 'fluxiocargo' ) . '</div>';
			return;
		}
	}
	echo '<h2 class="mb-4 text-2xl">' . esc_html( $fc_row ? __( 'Izmena oglasa', 'fluxiocargo' ) . ' ' . $fc_row->code : $fc_k['add'] ) . '</h2>';
	fc_template( 'listings/form-' . $fc_kind, array( 'row' => $fc_row ) );
	return;
}

$fc_query_fn = 'fc_query_' . $fc_k['table'];
$fc_result   = call_user_func( $fc_query_fn, array( 'company_id' => fc_get_user_company_id() ), fc_current_page_num(), fc_per_page() );
?>
<div class="mb-4 flex items-center justify-between">
	<h2 class="text-2xl"><?php echo esc_html( fc_dashboard_tabs()[ $args['tab'] ][0] ); ?></h2>
	<a class="fc-btn" href="<?php echo esc_url( fc_dashboard_url( $args['tab'], array( 'action' => 'new' ) ) ); ?>"><?php echo fc_icon( 'plus', 'w-4 h-4' ); // phpcs:ignore ?> <?php echo esc_html( $fc_k['add'] ); ?></a>
</div>
<?php
fc_template(
	'listings/table-' . $fc_kind,
	array(
		'items'    => $fc_result['items'],
		'can_view' => true,
		'mine'     => true,
	)
);
fc_template(
	'common/pagination',
	array(
		'total'    => $fc_result['total'],
		'per_page' => fc_per_page(),
	)
);
