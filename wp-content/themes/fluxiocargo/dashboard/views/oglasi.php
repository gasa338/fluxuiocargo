<?php
/**
 * "Moj nalog" > Moji utovari / Moji kamioni / Moja skladišta.
 * Args: tab (loads|trucks|warehouses|services).
 *
 *   bez action      -> lista oglasa firme; "Objavi" otvara formu IZNAD liste, "Izmeni" otvara formu ISPOD reda
 *                      (assets/js: initPanel, initInlineEdit – bez popup-a i bez napuštanja strane)
 *   ?action=new     -> forma za novi oglas (bez JS-a / posle greške u formi)
 *   ?action=edit&id -> forma za izmenu (bez JS-a / posle greške u formi)
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_kind = fc_listing_kind_by_tab( $args['tab'] );
$fc_kind = $fc_kind ? $fc_kind : 'load';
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
	fc_view( 'berza/views/forma-' . $fc_kind, array( 'row' => $fc_row ) );
	return;
}

$fc_query_fn = 'fc_query_' . $fc_k['table'];
$fc_result   = call_user_func( $fc_query_fn, array( 'company_id' => fc_get_user_company_id() ), fc_current_page_num(), fc_per_page() );
?>
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
	<h2 class="flex items-center gap-2 text-2xl"><?php echo esc_html( fc_dashboard_tabs()[ $args['tab'] ][0] ); ?> <?php echo fc_pomoc( 'oglasi-' . $fc_kind ); // phpcs:ignore ?></h2>
	<a class="fc-btn" href="<?php echo esc_url( fc_dashboard_url( $args['tab'], array( 'action' => 'new' ) ) ); ?>" data-panel="#fc-novi-oglas"><?php echo fc_icon( 'plus', 'w-4 h-4' ); // phpcs:ignore ?> <?php echo esc_html( $fc_k['add'] ); ?></a>
</div>
<div id="fc-novi-oglas" class="fc-card mb-6 border-t-4 border-t-primary" hidden>
	<div class="mb-4 flex items-center justify-between">
		<h3 class="text-xl"><?php echo esc_html( $fc_k['add'] ); ?></h3>
		<button type="button" class="fc-ikona-dugme" data-panel="#fc-novi-oglas" aria-label="<?php esc_attr_e( 'Zatvori', 'fluxiocargo' ); ?>"><?php echo fc_icon( 'x', 'w-5 h-5' ); // phpcs:ignore ?></button>
	</div>
	<?php
	fc_view(
		'berza/views/forma-' . $fc_kind,
		array(
			'row'    => null,
			'inline' => true,
		)
	);
	?>
</div>
<p class="mb-3 text-sm text-muted-foreground"><?php esc_html_e( 'Klik na red otvara izmenu oglasa ispod reda.', 'fluxiocargo' ); ?></p>
<?php
fc_view(
	'berza/views/tabela-' . $fc_kind,
	array(
		'items'    => $fc_result['items'],
		'can_view' => true,
		'mine'     => true,
	)
);
fc_view(
	'partials/paginacija',
	array(
		'total'    => $fc_result['total'],
		'per_page' => fc_per_page(),
	)
);
