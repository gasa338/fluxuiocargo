<?php
/**
 * Forma za objavu/izmenu slobodnog kamiona. Args: row (null = novi).
 * Izbor vozila iz voznog parka automatski popunjava tip, nadgradnju i dimenzije (data-vehicle JSON).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_row      = $args['row'] ?? null;
$fc_company  = fc_current_company();
$fc_country  = $fc_company ? $fc_company->country : 'RS';
$fc_vehicles = $fc_company ? fc_get_company_vehicles( $fc_company->id ) : array();

$v = function ( $key, $default = '' ) use ( $fc_row ) {
	return fc_old( $key, $fc_row && isset( $fc_row->$key ) ? $fc_row->$key : $default );
};
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="space-y-6" data-fc-form>
	<?php wp_nonce_field( 'fc_save_listing' ); ?>
	<input type="hidden" name="action" value="fc_save_listing">
	<input type="hidden" name="kind" value="truck">
	<input type="hidden" name="id" value="<?php echo $fc_row ? (int) $fc_row->id : 0; ?>">

	<?php if ( $fc_vehicles ) : ?>
		<fieldset class="fc-fieldset">
			<legend class="flex items-center gap-2 fc-legend"><?php esc_html_e( 'Vozilo iz voznog parka', 'fluxiocargo' ); ?> <?php echo fc_pomoc( 'vozni-park' ); // phpcs:ignore ?></legend>
			<select name="vehicle_id" class="fc-input" data-vehicle-select>
				<option value=""><?php esc_html_e( '— unesi ručno —', 'fluxiocargo' ); ?></option>
				<?php foreach ( $fc_vehicles as $fc_vehicle ) : ?>
					<option value="<?php echo (int) $fc_vehicle->id; ?>" <?php selected( (int) $v( 'vehicle_id' ), (int) $fc_vehicle->id ); ?>
						data-vehicle="<?php echo esc_attr( wp_json_encode( array( 'vehicle_type_id' => $fc_vehicle->vehicle_type_id, 'trailer_type_id' => $fc_vehicle->trailer_type_id, 'weight_t' => fc_format_num( $fc_vehicle->capacity_t ), 'length_m' => fc_format_num( $fc_vehicle->length_m ), 'height_m' => fc_format_num( $fc_vehicle->height_m ) ) ) ); ?>">
						<?php echo esc_html( fc_vehicle_label( $fc_vehicle ) ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</fieldset>
	<?php endif; ?>

	<div class="grid gap-6 lg:grid-cols-2">
		<fieldset class="fc-fieldset border-t-4 border-t-accent" data-place-group>
			<legend class="fc-legend"><?php esc_html_e( 'Gde je kamion slobodan', 'fluxiocargo' ); ?></legend>
			<div class="grid gap-4 sm:grid-cols-2">
				<div><label class="fc-label fc-required"><?php esc_html_e( 'Država', 'fluxiocargo' ); ?></label><?php fc_country_select( 'from_country', $v( 'from_country', $fc_country ), array( 'required' => true, 'data-place-country' => true ) ); ?></div>
				<div><label class="fc-label fc-required"><?php esc_html_e( 'Grad', 'fluxiocargo' ); ?></label><input type="text" name="from_city" value="<?php echo esc_attr( $v( 'from_city' ) ); ?>" class="fc-input" required data-places="cities" autocomplete="off"></div>
				<div><label class="fc-label"><?php esc_html_e( 'Poštanski broj', 'fluxiocargo' ); ?></label><input type="text" name="from_zip" value="<?php echo esc_attr( $v( 'from_zip' ) ); ?>" class="fc-input" data-place-zip></div>
				<div class="grid grid-cols-2 gap-2">
					<div><label class="fc-label fc-required"><?php esc_html_e( 'Od', 'fluxiocargo' ); ?></label><input type="date" name="date_from" value="<?php echo esc_attr( $v( 'date_from', wp_date( 'Y-m-d' ) ) ); ?>" class="fc-input" required></div>
					<div><label class="fc-label"><?php esc_html_e( 'Do', 'fluxiocargo' ); ?></label><input type="date" name="date_to" value="<?php echo esc_attr( (string) $v( 'date_to' ) ); ?>" class="fc-input"></div>
				</div>
			</div>
		</fieldset>

		<fieldset class="fc-fieldset" data-place-group>
			<legend class="fc-legend"><?php esc_html_e( 'Željeni pravac (opciono)', 'fluxiocargo' ); ?></legend>
			<div class="grid gap-4 sm:grid-cols-2">
				<div><label class="fc-label"><?php esc_html_e( 'Država', 'fluxiocargo' ); ?></label><?php fc_country_select( 'to_country', $v( 'to_country' ), array( 'placeholder' => __( '— bilo gde —', 'fluxiocargo' ), 'data-place-country' => true ) ); ?></div>
				<div><label class="fc-label"><?php esc_html_e( 'Grad', 'fluxiocargo' ); ?></label><input type="text" name="to_city" value="<?php echo esc_attr( $v( 'to_city' ) ); ?>" class="fc-input" data-places="cities" autocomplete="off"></div>
				<div><label class="fc-label"><?php esc_html_e( 'Poštanski broj', 'fluxiocargo' ); ?></label><input type="text" name="to_zip" value="<?php echo esc_attr( $v( 'to_zip' ) ); ?>" class="fc-input" data-place-zip></div>
			</div>
		</fieldset>
	</div>

	<fieldset class="fc-fieldset">
		<legend class="fc-legend"><?php esc_html_e( 'Vozilo', 'fluxiocargo' ); ?></legend>
		<div class="grid gap-4 md:grid-cols-5">
			<div class="md:col-span-1"><label class="fc-label fc-required"><?php esc_html_e( 'Tip vozila', 'fluxiocargo' ); ?></label><?php fc_lookup_select( 'vehicle_type', 'vehicle_type_id', $v( 'vehicle_type_id' ), array( 'required' => true, 'placeholder' => '—' ) ); ?></div>
			<div class="md:col-span-1"><label class="fc-label"><?php esc_html_e( 'Nadgradnja', 'fluxiocargo' ); ?></label><?php fc_lookup_select( 'trailer_type', 'trailer_type_id', $v( 'trailer_type_id' ), array( 'placeholder' => '—' ) ); ?></div>
			<div><label class="fc-label"><?php esc_html_e( 'Nosivost (t)', 'fluxiocargo' ); ?></label><input type="number" step="0.01" min="0" name="weight_t" value="<?php echo esc_attr( fc_format_num( $v( 'weight_t' ) ) ); ?>" class="fc-input"></div>
			<div><label class="fc-label"><?php esc_html_e( 'Dužina (m)', 'fluxiocargo' ); ?></label><input type="number" step="0.01" min="0" name="length_m" value="<?php echo esc_attr( fc_format_num( $v( 'length_m' ) ) ); ?>" class="fc-input"></div>
			<div><label class="fc-label"><?php esc_html_e( 'Visina (m)', 'fluxiocargo' ); ?></label><input type="number" step="0.01" min="0" name="height_m" value="<?php echo esc_attr( fc_format_num( $v( 'height_m' ) ) ); ?>" class="fc-input"></div>
		</div>
		<div class="mt-4 grid gap-4 md:grid-cols-3">
			<div class="md:col-span-2"><label class="fc-label"><?php esc_html_e( 'Napomena', 'fluxiocargo' ); ?></label><textarea name="description" rows="3" class="fc-input"><?php echo esc_textarea( $v( 'description' ) ); ?></textarea></div>
			<div><label class="fc-label"><?php esc_html_e( 'Način kontakta', 'fluxiocargo' ); ?></label><?php fc_select( 'contact_pref', fc_contact_prefs(), $v( 'contact_pref', 0 ) ); ?></div>
		</div>
	</fieldset>

	<?php fc_view( 'berza/views/forma-opcije', array( 'row' => $fc_row ) ); ?>

	<div class="flex flex-wrap gap-3">
		<button type="submit" class="fc-btn-accent px-8"><?php echo $fc_row ? esc_html__( 'Sačuvaj izmene', 'fluxiocargo' ) : esc_html__( 'Objavi slobodan kamion', 'fluxiocargo' ); ?></button>
		<a class="fc-btn-outline" href="<?php echo esc_url( fc_dashboard_url( 'trucks' ) ); ?>" data-form-close><?php esc_html_e( 'Odustani', 'fluxiocargo' ); ?></a>
	</div>
</form>
