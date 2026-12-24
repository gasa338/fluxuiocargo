<?php
/**
 * Forma vozila (dodavanje u bočnoj kartici ili izmena ISPOD reda u tabeli voznog parka).
 * Args: vehicle (objekat ili null), class (CSS klase forme).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_vehicle = $args['vehicle'] ?? null;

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
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="<?php echo esc_attr( $args['class'] ?? 'fc-card space-y-4' ); ?>">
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
			<button type="button" class="fc-btn-outline" data-toggle="#fc-vozilo-<?php echo (int) $fc_vehicle->id; ?>"><?php esc_html_e( 'Odustani', 'fluxiocargo' ); ?></button>
		<?php endif; ?>
	</div>
</form>
