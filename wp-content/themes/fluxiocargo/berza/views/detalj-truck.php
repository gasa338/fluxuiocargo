<?php
/**
 * Detalj slobodnog kamiona. Args: row.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_row   = $args['row'];
$fc_specs = array(
	__( 'Šifra', 'fluxiocargo' )       => $fc_row->code,
	__( 'Objavljeno', 'fluxiocargo' )  => fc_date( $fc_row->created_at, 'd.m.Y H:i' ),
	__( 'Tip vozila', 'fluxiocargo' )  => fc_lookup_name( $fc_row->vehicle_type_id ),
	__( 'Nadgradnja', 'fluxiocargo' )  => fc_lookup_name( $fc_row->trailer_type_id ),
	__( 'Nosivost', 'fluxiocargo' )    => (float) $fc_row->weight_t ? fc_format_num( $fc_row->weight_t ) . ' t' : '',
	__( 'Dužina', 'fluxiocargo' )      => (float) $fc_row->length_m ? fc_format_num( $fc_row->length_m ) . ' m' : '',
	__( 'Visina', 'fluxiocargo' )      => (float) $fc_row->height_m ? fc_format_num( $fc_row->height_m ) . ' m' : '',
	__( 'Kilometraža', 'fluxiocargo' ) => $fc_row->distance_km ? $fc_row->distance_km . ' km' : '',
);
?>
<div class="mb-6">
	<p class="text-xs font-semibold uppercase tracking-wider text-success"><?php esc_html_e( 'Slobodan kamion', 'fluxiocargo' ); ?> · <?php echo esc_html( $fc_row->code ); ?><?php echo fc_listing_badges( $fc_row ); // phpcs:ignore ?></p>
	<h2 class="mt-1 flex flex-wrap items-center gap-2 text-2xl">
		<?php echo fc_flag( $fc_row->from_country ); // phpcs:ignore ?> <?php echo esc_html( $fc_row->from_city ); ?>
		<?php if ( $fc_row->to_country ) : ?>
			<span class="text-success"><?php echo fc_icon( 'arrow', 'w-6 h-6' ); // phpcs:ignore ?></span>
			<?php echo fc_flag( $fc_row->to_country ); // phpcs:ignore ?> <?php echo esc_html( $fc_row->to_city ? $fc_row->to_city : fc_country_name( $fc_row->to_country ) ); ?>
		<?php endif; ?>
	</h2>
</div>

<div class="grid gap-4 sm:grid-cols-2">
	<div class="rounded-xl border-l-4 border-success bg-slate-50 p-4">
		<p class="text-xs uppercase text-slate-500"><?php esc_html_e( 'Slobodan', 'fluxiocargo' ); ?></p>
		<p class="text-lg font-semibold text-success"><?php echo esc_html( fc_date_range( $fc_row->date_from, $fc_row->date_to, 'd.m.Y' ) ); ?></p>
		<p class="text-sm"><?php echo esc_html( $fc_row->from_zip . ' ' . $fc_row->from_city . ', ' . fc_country_name( $fc_row->from_country ) ); ?></p>
	</div>
	<div class="rounded-xl border-l-4 border-secondary bg-slate-50 p-4">
		<p class="text-xs uppercase text-slate-500"><?php esc_html_e( 'Željeni pravac', 'fluxiocargo' ); ?></p>
		<p class="text-lg font-semibold text-secondary"><?php echo esc_html( $fc_row->to_country ? trim( $fc_row->to_city . ', ' . fc_country_name( $fc_row->to_country ), ', ' ) : __( 'bilo gde', 'fluxiocargo' ) ); ?></p>
	</div>
</div>

<dl class="mt-6 grid grid-cols-2 gap-x-6 gap-y-3 sm:grid-cols-4">
	<?php foreach ( $fc_specs as $fc_label => $fc_value ) : ?>
		<?php if ( '' === (string) $fc_value ) { continue; } ?>
		<div><dt class="text-xs text-slate-500"><?php echo esc_html( $fc_label ); ?></dt><dd class="font-semibold"><?php echo esc_html( $fc_value ); ?></dd></div>
	<?php endforeach; ?>
</dl>

<?php if ( $fc_row->description ) : ?>
	<div class="mt-6">
		<h4 class="mb-1 text-sm font-semibold uppercase tracking-wide text-slate-500"><?php esc_html_e( 'Napomena', 'fluxiocargo' ); ?></h4>
		<p class="whitespace-pre-line text-slate-700"><?php echo esc_html( $fc_row->description ); ?></p>
	</div>
<?php endif; ?>

<div class="mt-6">
	<?php fc_view( 'berza/views/mapa', array( 'row' => $fc_row ) ); ?>
</div>

<div class="mt-6">
	<?php fc_view( 'berza/views/kontakt', array( 'row' => $fc_row, 'kind' => 'truck' ) ); ?>
</div>
