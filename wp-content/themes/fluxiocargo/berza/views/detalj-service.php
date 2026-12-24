<?php
/**
 * Detalj usluge. Args: row.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_row   = $args['row'];
$fc_specs = array(
	__( 'Šifra', 'fluxiocargo' )         => $fc_row->code,
	__( 'Objavljeno', 'fluxiocargo' )    => fc_date( $fc_row->created_at, 'd.m.Y H:i' ),
	__( 'Tip usluge', 'fluxiocargo' )    => fc_lookup_name( (int) ( $fc_row->service_type_id ?? 0 ) ),
	__( 'Područje rada', 'fluxiocargo' ) => (string) ( $fc_row->area ?? '' ),
	__( 'Cena', 'fluxiocargo' )          => (float) $fc_row->price ? fc_format_num( $fc_row->price ) . ' ' . $fc_row->currency : __( 'po dogovoru', 'fluxiocargo' ),
	__( 'Lokacija', 'fluxiocargo' )      => trim( $fc_row->zip . ' ' . $fc_row->city . ', ' . fc_country_name( $fc_row->country ) ),
);
?>
<div class="mb-6">
	<p class="text-xs font-semibold uppercase tracking-wider text-primary"><?php esc_html_e( 'Usluga', 'fluxiocargo' ); ?> · <?php echo esc_html( $fc_row->code ); ?><?php echo fc_listing_badges( $fc_row ); // phpcs:ignore ?></p>
	<h2 class="mt-1 flex items-center gap-2 text-2xl"><?php echo fc_flag( $fc_row->country ); // phpcs:ignore ?> <?php echo esc_html( (string) ( $fc_row->headline ?? '' ) ); ?></h2>
</div>

<dl class="grid grid-cols-2 gap-x-6 gap-y-3 sm:grid-cols-3">
	<?php foreach ( $fc_specs as $fc_label => $fc_value ) : ?>
		<?php if ( '' === (string) $fc_value ) { continue; } ?>
		<div><dt class="text-xs text-slate-500"><?php echo esc_html( $fc_label ); ?></dt><dd class="font-semibold"><?php echo esc_html( $fc_value ); ?></dd></div>
	<?php endforeach; ?>
</dl>

<?php if ( $fc_row->description ) : ?>
	<div class="mt-6">
		<h4 class="mb-1 text-sm font-semibold uppercase tracking-wide text-slate-500"><?php esc_html_e( 'Opis usluge', 'fluxiocargo' ); ?></h4>
		<p class="whitespace-pre-line text-slate-700"><?php echo esc_html( $fc_row->description ); ?></p>
	</div>
<?php endif; ?>

<div class="mt-6">
	<?php fc_view( 'berza/views/mapa', array( 'row' => $fc_row ) ); ?>
</div>

<div class="mt-6">
	<?php fc_view( 'berza/views/kontakt', array( 'row' => $fc_row, 'kind' => 'service' ) ); ?>
</div>
