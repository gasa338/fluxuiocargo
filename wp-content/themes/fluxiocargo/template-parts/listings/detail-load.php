<?php
/**
 * Detalj utovara (modal i ?view=ID). Args: row.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_row   = $args['row'];
$fc_req   = fc_get_load_requirements( $fc_row->id );
$fc_stops = fc_get_load_stops( $fc_row->id );
$fc_key   = fc_option( 'google_maps_key' );

$fc_specs = array(
	__( 'Šifra', 'fluxiocargo' )          => $fc_row->code,
	__( 'Objavljeno', 'fluxiocargo' )     => fc_date( $fc_row->created_at, 'd.m.Y H:i' ),
	__( 'Tip vozila', 'fluxiocargo' )     => fc_lookup_names( $fc_req['vehicle'] ),
	__( 'Nadgradnja', 'fluxiocargo' )     => fc_lookup_names( $fc_req['trailer'] ),
	__( 'Težina', 'fluxiocargo' )         => (float) $fc_row->weight_t ? fc_format_num( $fc_row->weight_t ) . ' t' : '',
	__( 'Dužina (LDM)', 'fluxiocargo' )   => (float) $fc_row->length_m ? fc_format_num( $fc_row->length_m ) . ' m' : '',
	__( 'Visina', 'fluxiocargo' )         => (float) $fc_row->height_m ? fc_format_num( $fc_row->height_m ) . ' m' : '',
	__( 'Zapremina', 'fluxiocargo' )      => (float) $fc_row->volume_m3 ? fc_format_num( $fc_row->volume_m3 ) . ' m³' : '',
	__( 'Paleta', 'fluxiocargo' )         => $fc_row->pallets ? $fc_row->pallets : '',
	__( 'Kilometraža', 'fluxiocargo' )    => $fc_row->distance_km ? $fc_row->distance_km . ' km' : '',
	__( 'Cena', 'fluxiocargo' )           => (float) $fc_row->price ? fc_format_num( $fc_row->price ) . ' ' . $fc_row->currency : __( 'po dogovoru', 'fluxiocargo' ),
);
?>
<div class="mb-6">
	<p class="text-xs font-semibold uppercase tracking-wider text-primary"><?php esc_html_e( 'Utovar', 'fluxiocargo' ); ?> · <?php echo esc_html( $fc_row->code ); ?></p>
	<h2 class="mt-1 flex flex-wrap items-center gap-2 text-2xl">
		<?php echo fc_flag( $fc_row->from_country ); // phpcs:ignore ?> <?php echo esc_html( $fc_row->from_city ); ?>
		<span class="text-primary"><?php echo fc_icon( 'arrow', 'w-6 h-6' ); // phpcs:ignore ?></span>
		<?php echo fc_flag( $fc_row->to_country ); // phpcs:ignore ?> <?php echo esc_html( $fc_row->to_city ); ?>
	</h2>
</div>

<div class="grid gap-6 lg:grid-cols-3">
	<div class="space-y-6 lg:col-span-2">
		<div class="grid gap-4 sm:grid-cols-2">
			<div class="rounded-xl border-l-4 border-secondary bg-slate-50 p-4">
				<p class="text-xs uppercase text-slate-500"><?php esc_html_e( 'Utovar', 'fluxiocargo' ); ?></p>
				<p class="text-lg font-semibold text-secondary"><?php echo esc_html( fc_date_range( $fc_row->from_date, $fc_row->from_date_to, 'd.m.Y' ) ); ?></p>
				<p class="text-sm"><?php echo esc_html( $fc_row->from_zip . ' ' . $fc_row->from_city . ', ' . fc_country_name( $fc_row->from_country ) ); ?></p>
			</div>
			<div class="rounded-xl border-l-4 border-accent bg-slate-50 p-4">
				<p class="text-xs uppercase text-slate-500"><?php esc_html_e( 'Istovar', 'fluxiocargo' ); ?></p>
				<p class="text-lg font-semibold text-accent"><?php echo esc_html( $fc_row->to_date ? fc_date_range( $fc_row->to_date, $fc_row->to_date_to, 'd.m.Y' ) : __( 'po dogovoru', 'fluxiocargo' ) ); ?></p>
				<p class="text-sm"><?php echo esc_html( $fc_row->to_zip . ' ' . $fc_row->to_city . ', ' . fc_country_name( $fc_row->to_country ) ); ?></p>
			</div>
		</div>

		<?php if ( $fc_stops ) : ?>
			<div>
				<h4 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500"><?php esc_html_e( 'Dodatni utovari / istovari', 'fluxiocargo' ); ?></h4>
				<ul class="divide-y divide-slate-100 rounded-xl border border-slate-200">
					<?php foreach ( $fc_stops as $fc_stop ) : ?>
						<li class="flex items-center justify-between gap-3 px-4 py-2 text-sm">
							<span class="flex items-center gap-2">
								<span class="fc-badge <?php echo 'pickup' === $fc_stop->stop_type ? 'bg-secondary/10 text-secondary' : 'bg-accent/10 text-accent'; ?>"><?php echo 'pickup' === $fc_stop->stop_type ? esc_html__( 'Utovar', 'fluxiocargo' ) : esc_html__( 'Istovar', 'fluxiocargo' ); ?></span>
								<?php echo fc_flag( $fc_stop->country ); // phpcs:ignore ?> <?php echo esc_html( $fc_stop->city . ' ' . $fc_stop->zip ); ?>
							</span>
							<span class="text-slate-500"><?php echo esc_html( fc_date_range( $fc_stop->date_from, $fc_stop->date_to ) ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<dl class="grid grid-cols-2 gap-x-6 gap-y-3 sm:grid-cols-3">
			<?php foreach ( $fc_specs as $fc_label => $fc_value ) : ?>
				<?php if ( '' === (string) $fc_value ) { continue; } ?>
				<div><dt class="text-xs text-slate-500"><?php echo esc_html( $fc_label ); ?></dt><dd class="font-semibold"><?php echo esc_html( $fc_value ); ?></dd></div>
			<?php endforeach; ?>
		</dl>

		<?php if ( $fc_row->description ) : ?>
			<div>
				<h4 class="mb-1 text-sm font-semibold uppercase tracking-wide text-slate-500"><?php esc_html_e( 'Opis robe / napomena', 'fluxiocargo' ); ?></h4>
				<p class="whitespace-pre-line text-slate-700"><?php echo esc_html( $fc_row->description ); ?></p>
			</div>
		<?php endif; ?>
	</div>

	<div>
		<?php if ( $fc_key ) : ?>
			<iframe class="h-72 w-full rounded-xl border-0 lg:h-full lg:min-h-[320px]" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
				src="<?php echo esc_url( 'https://www.google.com/maps/embed/v1/directions?key=' . rawurlencode( $fc_key ) . '&origin=' . rawurlencode( $fc_row->from_city . ',' . $fc_row->from_country ) . '&destination=' . rawurlencode( $fc_row->to_city . ',' . $fc_row->to_country ) ); ?>"></iframe>
		<?php endif; ?>
	</div>
</div>

<div class="mt-6">
	<?php fc_template( 'listings/contact-box', array( 'row' => $fc_row, 'kind' => 'load' ) ); ?>
</div>
