<?php
/**
 * Forma za objavu/izmenu utovara. Args: row (null = novi).
 * Šalje na admin-post.php?action=fc_save_listing (inc/listings/handlers.php).
 *
 * Polja gradova imaju data-places="cities" - ako je unet Google ključ, dobijaju autocomplete
 * koji popunjava i državu i poštanski broj (assets/js/app.js).
 * Dodatni utovari/istovari: dugme "Dodaj" klonira <template data-stop-template>.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_row     = $args['row'] ?? null;
$fc_company = fc_current_company();
$fc_req     = $fc_row ? fc_get_load_requirements( $fc_row->id ) : array( 'vehicle' => array(), 'trailer' => array() );
$fc_stops   = $fc_row ? fc_get_load_stops( $fc_row->id ) : array();
$fc_country = $fc_company ? $fc_company->country : 'RS';
$fc_today   = wp_date( 'Y-m-d' );

/**
 * Vrednost polja: prvo iz prethodnog slanja (greška), pa iz baze.
 */
$v = function ( $key, $default = '' ) use ( $fc_row ) {
	return fc_old( $key, $fc_row && isset( $fc_row->$key ) ? $fc_row->$key : $default );
};
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="space-y-6" data-fc-form>
	<?php wp_nonce_field( 'fc_save_listing' ); ?>
	<input type="hidden" name="action" value="fc_save_listing">
	<input type="hidden" name="kind" value="load">
	<input type="hidden" name="id" value="<?php echo $fc_row ? (int) $fc_row->id : 0; ?>">

	<div class="grid gap-6 lg:grid-cols-2">
		<fieldset class="fc-fieldset border-t-4 border-t-secondary" data-place-group>
			<legend class="fc-legend"><?php esc_html_e( 'Utovar', 'fluxiocargo' ); ?></legend>
			<div class="grid gap-4 sm:grid-cols-2">
				<div>
					<label class="fc-label fc-required"><?php esc_html_e( 'Država', 'fluxiocargo' ); ?></label>
					<?php fc_country_select( 'from_country', $v( 'from_country', $fc_country ), array( 'required' => true, 'data-place-country' => true ) ); ?>
				</div>
				<div>
					<label class="fc-label fc-required"><?php esc_html_e( 'Grad', 'fluxiocargo' ); ?></label>
					<input type="text" name="from_city" value="<?php echo esc_attr( $v( 'from_city' ) ); ?>" class="fc-input" required data-places="cities" autocomplete="off">
				</div>
				<div>
					<label class="fc-label"><?php esc_html_e( 'Poštanski broj', 'fluxiocargo' ); ?></label>
					<input type="text" name="from_zip" value="<?php echo esc_attr( $v( 'from_zip' ) ); ?>" class="fc-input" data-place-zip>
				</div>
				<div class="grid grid-cols-2 gap-2">
					<div>
						<label class="fc-label fc-required"><?php esc_html_e( 'Datum od', 'fluxiocargo' ); ?></label>
						<input type="date" name="from_date" value="<?php echo esc_attr( $v( 'from_date', $fc_today ) ); ?>" class="fc-input" required>
					</div>
					<div>
						<label class="fc-label"><?php esc_html_e( 'do', 'fluxiocargo' ); ?></label>
						<input type="date" name="from_date_to" value="<?php echo esc_attr( (string) $v( 'from_date_to' ) ); ?>" class="fc-input">
					</div>
				</div>

				<div class="sm:col-span-2">
					<label class="fc-label flex items-center gap-1"><?php esc_html_e( 'Adresa utovara (ulica i broj)', 'fluxiocargo' ); ?> <?php echo fc_pomoc( 'adresa-koordinate' ); // phpcs:ignore ?></label>
					<input type="text" name="from_address" value="<?php echo esc_attr( (string) $v( 'from_address' ) ); ?>" class="fc-input" data-places-address autocomplete="off" placeholder="<?php esc_attr_e( 'npr. Autoput za Zagreb 22', 'fluxiocargo' ); ?>">
				</div>
				<div class="sm:col-span-2">
					<label class="fc-label"><?php esc_html_e( 'Koordinate (opciono)', 'fluxiocargo' ); ?></label>
					<input type="text" name="from_coords" value="<?php echo esc_attr( fc_old( 'from_coords', $fc_row ? fc_coords_text( $fc_row->from_lat ?? null, $fc_row->from_lng ?? null ) : '' ) ); ?>" class="fc-input font-mono text-xs" data-place-coords placeholder="44.8125, 20.4612">
					<p class="fc-help"><?php esc_html_e( 'Popunjava se samo kada izaberete adresu iz predloga; možete i nalepiti koordinate iz Google mapa.', 'fluxiocargo' ); ?></p>
				</div>
			</div>
		</fieldset>

		<fieldset class="fc-fieldset border-t-4 border-t-accent" data-place-group>
			<legend class="fc-legend"><?php esc_html_e( 'Istovar', 'fluxiocargo' ); ?></legend>
			<div class="grid gap-4 sm:grid-cols-2">
				<div>
					<label class="fc-label fc-required"><?php esc_html_e( 'Država', 'fluxiocargo' ); ?></label>
					<?php fc_country_select( 'to_country', $v( 'to_country', $fc_country ), array( 'required' => true, 'data-place-country' => true ) ); ?>
				</div>
				<div>
					<label class="fc-label fc-required"><?php esc_html_e( 'Grad', 'fluxiocargo' ); ?></label>
					<input type="text" name="to_city" value="<?php echo esc_attr( $v( 'to_city' ) ); ?>" class="fc-input" required data-places="cities" autocomplete="off">
				</div>
				<div>
					<label class="fc-label"><?php esc_html_e( 'Poštanski broj', 'fluxiocargo' ); ?></label>
					<input type="text" name="to_zip" value="<?php echo esc_attr( $v( 'to_zip' ) ); ?>" class="fc-input" data-place-zip>
				</div>
				<div class="grid grid-cols-2 gap-2">
					<div>
						<label class="fc-label"><?php esc_html_e( 'Datum od', 'fluxiocargo' ); ?></label>
						<input type="date" name="to_date" value="<?php echo esc_attr( (string) $v( 'to_date' ) ); ?>" class="fc-input">
					</div>
					<div>
						<label class="fc-label"><?php esc_html_e( 'do', 'fluxiocargo' ); ?></label>
						<input type="date" name="to_date_to" value="<?php echo esc_attr( (string) $v( 'to_date_to' ) ); ?>" class="fc-input">
					</div>
				</div>

				<div class="sm:col-span-2">
					<label class="fc-label flex items-center gap-1"><?php esc_html_e( 'Adresa istovara (ulica i broj)', 'fluxiocargo' ); ?> <?php echo fc_pomoc( 'adresa-koordinate' ); // phpcs:ignore ?></label>
					<input type="text" name="to_address" value="<?php echo esc_attr( (string) $v( 'to_address' ) ); ?>" class="fc-input" data-places-address autocomplete="off" placeholder="<?php esc_attr_e( 'npr. Autoput za Zagreb 22', 'fluxiocargo' ); ?>">
				</div>
				<div class="sm:col-span-2">
					<label class="fc-label"><?php esc_html_e( 'Koordinate (opciono)', 'fluxiocargo' ); ?></label>
					<input type="text" name="to_coords" value="<?php echo esc_attr( fc_old( 'to_coords', $fc_row ? fc_coords_text( $fc_row->to_lat ?? null, $fc_row->to_lng ?? null ) : '' ) ); ?>" class="fc-input font-mono text-xs" data-place-coords placeholder="44.8125, 20.4612">
					<p class="fc-help"><?php esc_html_e( 'Popunjava se samo kada izaberete adresu iz predloga; možete i nalepiti koordinate iz Google mapa.', 'fluxiocargo' ); ?></p>
				</div>
			</div>
		</fieldset>
	</div>

	<fieldset class="fc-fieldset">
		<legend class="flex items-center gap-2 fc-legend"><?php esc_html_e( 'Dodatni utovari / istovari', 'fluxiocargo' ); ?> <?php echo fc_pomoc( 'objava-utovara' ); // phpcs:ignore ?></legend>
		<div class="space-y-3" data-stops>
			<?php foreach ( $fc_stops as $fc_stop ) : ?>
				<?php fc_view( 'berza/views/stanica', array( 'stop' => $fc_stop ) ); ?>
			<?php endforeach; ?>
		</div>
		<template data-stop-template><?php fc_view( 'berza/views/stanica', array( 'stop' => null ) ); ?></template>
		<button type="button" class="fc-btn-outline mt-3" data-add-stop data-max="<?php echo (int) fc_option( 'max_extra_stops' ) * 2; ?>"><?php echo fc_icon( 'plus', 'w-4 h-4' ); // phpcs:ignore ?> <?php esc_html_e( 'Dodaj mesto utovara/istovara', 'fluxiocargo' ); ?></button>
	</fieldset>

	<fieldset class="fc-fieldset">
		<legend class="fc-legend"><?php esc_html_e( 'Vozilo i teret', 'fluxiocargo' ); ?></legend>
		<div class="grid gap-4 md:grid-cols-2">
			<div>
				<label class="fc-label"><?php esc_html_e( 'Traženi tip vozila', 'fluxiocargo' ); ?></label>
				<?php fc_lookup_select( 'vehicle_type', 'vehicle_types[]', fc_old( 'vehicle_types', $fc_req['vehicle'] ), array( 'multiple' => true, 'class' => 'fc-input fc-multiselect' ) ); ?>
			</div>
			<div>
				<label class="fc-label"><?php esc_html_e( 'Nadgradnja', 'fluxiocargo' ); ?></label>
				<?php fc_lookup_select( 'trailer_type', 'trailer_types[]', fc_old( 'trailer_types', $fc_req['trailer'] ), array( 'multiple' => true, 'class' => 'fc-input fc-multiselect' ) ); ?>
			</div>
		</div>
		<div class="mt-4 grid grid-cols-2 gap-4 md:grid-cols-5">
			<div><label class="fc-label"><?php esc_html_e( 'Težina (t)', 'fluxiocargo' ); ?></label><input type="number" step="0.01" min="0" name="weight_t" value="<?php echo esc_attr( fc_format_num( $v( 'weight_t' ) ) ); ?>" class="fc-input"></div>
			<div><label class="fc-label"><?php esc_html_e( 'Dužina / LDM (m)', 'fluxiocargo' ); ?></label><input type="number" step="0.01" min="0" name="length_m" value="<?php echo esc_attr( fc_format_num( $v( 'length_m' ) ) ); ?>" class="fc-input"></div>
			<div><label class="fc-label"><?php esc_html_e( 'Visina (m)', 'fluxiocargo' ); ?></label><input type="number" step="0.01" min="0" name="height_m" value="<?php echo esc_attr( fc_format_num( $v( 'height_m' ) ) ); ?>" class="fc-input"></div>
			<div><label class="fc-label"><?php esc_html_e( 'Zapremina (m³)', 'fluxiocargo' ); ?></label><input type="number" step="0.01" min="0" name="volume_m3" value="<?php echo esc_attr( fc_format_num( $v( 'volume_m3' ) ) ); ?>" class="fc-input"></div>
			<div><label class="fc-label"><?php esc_html_e( 'Broj paleta', 'fluxiocargo' ); ?></label><input type="number" min="0" name="pallets" value="<?php echo esc_attr( $v( 'pallets' ) ? $v( 'pallets' ) : '' ); ?>" class="fc-input"></div>
		</div>
		<div class="mt-4">
			<label class="fc-label"><?php esc_html_e( 'Opis robe / napomena', 'fluxiocargo' ); ?></label>
			<textarea name="description" rows="3" class="fc-input"><?php echo esc_textarea( $v( 'description' ) ); ?></textarea>
		</div>
	</fieldset>

	<fieldset class="fc-fieldset">
		<legend class="fc-legend"><?php esc_html_e( 'Cena i kontakt', 'fluxiocargo' ); ?></legend>
		<div class="grid gap-4 md:grid-cols-3">
			<div class="grid grid-cols-3 gap-2">
				<div class="col-span-2"><label class="fc-label"><?php esc_html_e( 'Cena (prazno = po dogovoru)', 'fluxiocargo' ); ?></label><input type="number" step="0.01" min="0" name="price" value="<?php echo esc_attr( (float) $v( 'price' ) ? fc_format_num( $v( 'price' ) ) : '' ); ?>" class="fc-input"></div>
				<div><label class="fc-label">&nbsp;</label><?php fc_select( 'currency', fc_currencies(), $v( 'currency', 'EUR' ) ); ?></div>
			</div>
			<div>
				<label class="fc-label"><?php esc_html_e( 'Način kontakta', 'fluxiocargo' ); ?></label>
				<?php fc_select( 'contact_pref', fc_contact_prefs(), $v( 'contact_pref', 0 ) ); ?>
			</div>
		</div>
	</fieldset>

	<?php fc_view( 'berza/views/forma-opcije', array( 'row' => $fc_row ) ); ?>

	<div class="flex flex-wrap gap-3">
		<button type="submit" class="fc-btn px-8"><?php echo $fc_row ? esc_html__( 'Sačuvaj izmene', 'fluxiocargo' ) : esc_html__( 'Objavi teret', 'fluxiocargo' ); ?></button>
		<a class="fc-btn-outline" href="<?php echo esc_url( fc_dashboard_url( 'loads' ) ); ?>" data-form-close><?php esc_html_e( 'Odustani', 'fluxiocargo' ); ?></a>
	</div>
</form>
