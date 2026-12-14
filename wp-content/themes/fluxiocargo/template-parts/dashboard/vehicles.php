<?php
/**
 * "Moj nalog" > Vozni park: lista vozila firme + forma za dodavanje/izmenu (?edit=ID).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_company  = fc_current_company();
$fc_vehicles = $fc_company ? fc_get_company_vehicles( $fc_company->id ) : array();
$fc_edit     = absint( fc_request( 'edit' ) );
$fc_vehicle  = $fc_edit ? fc_get_vehicle( $fc_edit ) : null;
if ( $fc_vehicle && ( ! $fc_company || (int) $fc_vehicle->company_id !== (int) $fc_company->id ) ) {
	$fc_vehicle = null;
}

/**
 * Vrednost polja vozila za formu.
 */
$fc_val = function ( $key, $num = false ) use ( $fc_vehicle ) {
	if ( ! $fc_vehicle ) {
		return '';
	}
	return $num ? ( (float) $fc_vehicle->$key ? fc_format_num( $fc_vehicle->$key ) : '' ) : $fc_vehicle->$key;
};
?>
<h2 class="mb-2 text-2xl"><?php esc_html_e( 'Vozni park', 'fluxiocargo' ); ?></h2>
<p class="mb-6 text-sm text-slate-600"><?php esc_html_e( 'Dodajte kamione i prikolice - pri objavi slobodnog kamiona samo izaberete vozilo i podaci se popune sami.', 'fluxiocargo' ); ?></p>

<div class="grid gap-6 xl:grid-cols-5">
	<div class="xl:col-span-3">
		<div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
			<table class="fc-table">
				<thead><tr>
					<th><?php esc_html_e( 'Registracija', 'fluxiocargo' ); ?></th>
					<th><?php esc_html_e( 'Tip / nadgradnja', 'fluxiocargo' ); ?></th>
					<th>t / m</th>
					<th class="w-24"></th>
				</tr></thead>
				<tbody>
				<?php if ( ! $fc_vehicles ) : ?>
					<tr><td colspan="4" class="py-8 text-center text-slate-500"><?php esc_html_e( 'Još niste dodali vozila.', 'fluxiocargo' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $fc_vehicles as $fc_v ) : ?>
					<tr>
						<td class="font-semibold"><?php echo esc_html( $fc_v->plate ? $fc_v->plate : '—' ); ?> <?php echo $fc_v->adr ? '<span class="fc-badge bg-amber-100 text-amber-700">ADR</span>' : ''; ?></td>
						<td><?php echo esc_html( fc_lookup_name( $fc_v->vehicle_type_id ) ); ?><div class="text-xs text-slate-500"><?php echo esc_html( fc_lookup_name( $fc_v->trailer_type_id ) ); ?></div></td>
						<td class="whitespace-nowrap"><?php echo esc_html( fc_format_num( $fc_v->capacity_t ) . 't / ' . fc_format_num( $fc_v->length_m ) . 'm' ); ?></td>
						<td class="whitespace-nowrap text-right">
							<a class="mr-2 inline-flex text-slate-400 hover:text-primary" href="<?php echo esc_url( fc_dashboard_url( 'vehicles', array( 'edit' => $fc_v->id ) ) ); ?>"><?php echo fc_icon( 'edit', 'w-5 h-5' ); // phpcs:ignore ?></a>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="inline" data-confirm>
								<?php wp_nonce_field( 'fc_vehicle_delete' ); ?>
								<input type="hidden" name="action" value="fc_vehicle_delete">
								<input type="hidden" name="id" value="<?php echo (int) $fc_v->id; ?>">
								<button class="inline-flex text-slate-400 hover:text-red-600" type="submit"><?php echo fc_icon( 'trash', 'w-5 h-5' ); // phpcs:ignore ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fc-card space-y-4 xl:col-span-2">
		<?php wp_nonce_field( 'fc_vehicle_save' ); ?>
		<input type="hidden" name="action" value="fc_vehicle_save">
		<input type="hidden" name="id" value="<?php echo $fc_vehicle ? (int) $fc_vehicle->id : 0; ?>">
		<h3 class="text-lg"><?php echo $fc_vehicle ? esc_html__( 'Izmena vozila', 'fluxiocargo' ) : esc_html__( 'Dodaj vozilo', 'fluxiocargo' ); ?></h3>
		<div class="grid grid-cols-2 gap-3">
			<div class="col-span-2"><label class="fc-label"><?php esc_html_e( 'Registracija', 'fluxiocargo' ); ?></label><input class="fc-input uppercase" name="plate" value="<?php echo esc_attr( $fc_val( 'plate' ) ); ?>"></div>
			<div><label class="fc-label fc-required"><?php esc_html_e( 'Tip vozila', 'fluxiocargo' ); ?></label><?php fc_lookup_select( 'vehicle_type', 'vehicle_type_id', $fc_val( 'vehicle_type_id' ), array( 'required' => true, 'placeholder' => '—' ) ); ?></div>
			<div><label class="fc-label"><?php esc_html_e( 'Nadgradnja', 'fluxiocargo' ); ?></label><?php fc_lookup_select( 'trailer_type', 'trailer_type_id', $fc_val( 'trailer_type_id' ), array( 'placeholder' => '—' ) ); ?></div>
			<div><label class="fc-label"><?php esc_html_e( 'Nosivost (t)', 'fluxiocargo' ); ?></label><input class="fc-input" type="number" step="0.01" min="0" name="capacity_t" value="<?php echo esc_attr( $fc_val( 'capacity_t', true ) ); ?>"></div>
			<div><label class="fc-label"><?php esc_html_e( 'Dužina (m)', 'fluxiocargo' ); ?></label><input class="fc-input" type="number" step="0.01" min="0" name="length_m" value="<?php echo esc_attr( $fc_val( 'length_m', true ) ); ?>"></div>
			<div><label class="fc-label"><?php esc_html_e( 'Visina (m)', 'fluxiocargo' ); ?></label><input class="fc-input" type="number" step="0.01" min="0" name="height_m" value="<?php echo esc_attr( $fc_val( 'height_m', true ) ); ?>"></div>
			<div><label class="fc-label"><?php esc_html_e( 'Zapremina (m³)', 'fluxiocargo' ); ?></label><input class="fc-input" type="number" step="0.01" min="0" name="volume_m3" value="<?php echo esc_attr( $fc_val( 'volume_m3', true ) ); ?>"></div>
			<div><label class="fc-label"><?php esc_html_e( 'Paleta', 'fluxiocargo' ); ?></label><input class="fc-input" type="number" min="0" name="pallets" value="<?php echo esc_attr( $fc_val( 'pallets' ) ? $fc_val( 'pallets' ) : '' ); ?>"></div>
			<div class="flex items-end pb-2"><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="adr" value="1" <?php checked( (bool) $fc_val( 'adr' ) ); ?>> ADR</label></div>
			<div class="col-span-2"><label class="fc-label"><?php esc_html_e( 'Napomena', 'fluxiocargo' ); ?></label><input class="fc-input" name="notes" value="<?php echo esc_attr( $fc_val( 'notes' ) ); ?>"></div>
		</div>
		<div class="flex gap-2">
			<button class="fc-btn" type="submit"><?php esc_html_e( 'Sačuvaj vozilo', 'fluxiocargo' ); ?></button>
			<?php if ( $fc_vehicle ) : ?>
				<a class="fc-btn-outline" href="<?php echo esc_url( fc_dashboard_url( 'vehicles' ) ); ?>"><?php esc_html_e( 'Odustani', 'fluxiocargo' ); ?></a>
			<?php endif; ?>
		</div>
	</form>
</div>
