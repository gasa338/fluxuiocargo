<?php
/**
 * Jedan red dodatnog utovara/istovara u formi tereta. Args: stop (objekat ili null za praznu šablon-vrstu).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
$s = $args['stop'] ?? null;
?>
<div class="grid items-end gap-2 rounded-lg bg-slate-50 p-3 md:grid-cols-12" data-stop data-place-group>
	<div class="md:col-span-2">
		<label class="fc-label"><?php esc_html_e( 'Vrsta', 'fluxiocargo' ); ?></label>
		<?php fc_select( 'stop_type[]', array( 'pickup' => __( 'Utovar', 'fluxiocargo' ), 'delivery' => __( 'Istovar', 'fluxiocargo' ) ), $s ? $s->stop_type : 'pickup' ); ?>
	</div>
	<div class="md:col-span-2">
		<label class="fc-label"><?php esc_html_e( 'Država', 'fluxiocargo' ); ?></label>
		<?php fc_country_select( 'stop_country[]', $s ? $s->country : 'RS', array( 'data-place-country' => true ) ); ?>
	</div>
	<div class="md:col-span-3">
		<label class="fc-label"><?php esc_html_e( 'Grad', 'fluxiocargo' ); ?></label>
		<input type="text" name="stop_city[]" value="<?php echo esc_attr( $s ? $s->city : '' ); ?>" class="fc-input" data-places="cities" autocomplete="off">
	</div>
	<div class="md:col-span-1">
		<label class="fc-label"><?php esc_html_e( 'PTT', 'fluxiocargo' ); ?></label>
		<input type="text" name="stop_zip[]" value="<?php echo esc_attr( $s ? $s->zip : '' ); ?>" class="fc-input" data-place-zip>
	</div>
	<div class="md:col-span-3 grid grid-cols-2 gap-2">
		<div><label class="fc-label"><?php esc_html_e( 'Od', 'fluxiocargo' ); ?></label><input type="date" name="stop_date_from[]" value="<?php echo esc_attr( $s ? (string) $s->date_from : '' ); ?>" class="fc-input"></div>
		<div><label class="fc-label"><?php esc_html_e( 'Do', 'fluxiocargo' ); ?></label><input type="date" name="stop_date_to[]" value="<?php echo esc_attr( $s ? (string) $s->date_to : '' ); ?>" class="fc-input"></div>
	</div>
	<div class="md:col-span-6">
		<label class="fc-label"><?php esc_html_e( 'Adresa (ulica i broj)', 'fluxiocargo' ); ?></label>
		<input type="text" name="stop_address[]" value="<?php echo esc_attr( $s ? (string) ( $s->address ?? '' ) : '' ); ?>" class="fc-input" data-places-address autocomplete="off">
	</div>
	<div class="md:col-span-5">
		<label class="fc-label"><?php esc_html_e( 'Koordinate (opciono)', 'fluxiocargo' ); ?></label>
		<input type="text" name="stop_coords[]" value="<?php echo esc_attr( $s ? fc_coords_text( $s->lat ?? null, $s->lng ?? null ) : '' ); ?>" class="fc-input font-mono text-xs" data-place-coords placeholder="44.8125, 20.4612">
	</div>
	<div class="md:col-span-1">
		<button type="button" class="fc-btn-danger w-full justify-center" data-remove-stop aria-label="<?php esc_attr_e( 'Ukloni', 'fluxiocargo' ); ?>"><?php echo fc_icon( 'trash', 'w-4 h-4' ); // phpcs:ignore ?></button>
	</div>
</div>
