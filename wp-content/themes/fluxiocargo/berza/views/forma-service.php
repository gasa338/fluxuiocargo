<?php
/**
 * Forma za objavu/izmenu usluge. Args: row (null = novi).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_row     = $args['row'] ?? null;
$fc_company = fc_current_company();

$v = function ( $key, $default = '' ) use ( $fc_row ) {
	return fc_old( $key, $fc_row && isset( $fc_row->$key ) ? $fc_row->$key : $default );
};
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="space-y-6" data-fc-form>
	<?php if ( $fc_row && ! empty( $fc_row->has_page ) ) : ?>
		<div class="fc-alert fc-alert-info flex flex-wrap items-center gap-2">
			<?php esc_html_e( 'Ova usluga ima stranicu (prezentaciju) koju uređuje administrator berze. Ovde menjate osnovne podatke oglasa i kratak opis; za izmenu stranice pišite nam.', 'fluxiocargo' ); ?>
			<a class="font-semibold text-primary" href="<?php echo esc_url( fc_listing_url( $fc_row ) ); ?>"><?php esc_html_e( 'Pogledaj stranicu', 'fluxiocargo' ); ?></a>
			<?php echo fc_pomoc( 'usluge-stranica' ); // phpcs:ignore ?>
		</div>
	<?php endif; ?>
	<?php wp_nonce_field( 'fc_save_listing' ); ?>
	<input type="hidden" name="action" value="fc_save_listing">
	<input type="hidden" name="kind" value="service">
	<input type="hidden" name="id" value="<?php echo $fc_row ? (int) $fc_row->id : 0; ?>">

	<fieldset class="fc-fieldset">
		<legend class="fc-legend"><?php esc_html_e( 'Usluga', 'fluxiocargo' ); ?></legend>
		<div class="grid gap-4 md:grid-cols-3">
			<div class="md:col-span-2"><label class="fc-label fc-required"><?php esc_html_e( 'Naslov', 'fluxiocargo' ); ?></label><input type="text" name="headline" value="<?php echo esc_attr( $v( 'headline' ) ); ?>" class="fc-input" required maxlength="120" placeholder="<?php esc_attr_e( 'npr. Carinjenje robe na terminalu Beograd', 'fluxiocargo' ); ?>"></div>
			<div><label class="fc-label fc-required"><?php esc_html_e( 'Tip usluge', 'fluxiocargo' ); ?></label><?php fc_lookup_select( 'service_type', 'service_type_id', $v( 'service_type_id' ), array( 'required' => true, 'placeholder' => '—' ) ); ?></div>
		</div>
	</fieldset>

	<fieldset class="fc-fieldset" data-place-group>
		<legend class="fc-legend"><?php esc_html_e( 'Lokacija', 'fluxiocargo' ); ?></legend>
		<div class="grid gap-4 md:grid-cols-4">
			<div><label class="fc-label fc-required"><?php esc_html_e( 'Država', 'fluxiocargo' ); ?></label><?php fc_country_select( 'country', $v( 'country', $fc_company ? $fc_company->country : 'RS' ), array( 'required' => true, 'data-place-country' => true ) ); ?></div>
			<div><label class="fc-label fc-required"><?php esc_html_e( 'Grad', 'fluxiocargo' ); ?></label><input type="text" name="city" value="<?php echo esc_attr( $v( 'city' ) ); ?>" class="fc-input" required data-places="cities" autocomplete="off"></div>
			<div><label class="fc-label"><?php esc_html_e( 'Poštanski broj', 'fluxiocargo' ); ?></label><input type="text" name="zip" value="<?php echo esc_attr( $v( 'zip' ) ); ?>" class="fc-input" data-place-zip></div>
			<div><label class="fc-label"><?php esc_html_e( 'Područje rada', 'fluxiocargo' ); ?></label><input type="text" name="area" value="<?php echo esc_attr( $v( 'area' ) ); ?>" class="fc-input" placeholder="<?php esc_attr_e( 'npr. cela Srbija, EU', 'fluxiocargo' ); ?>"></div>
		</div>
	</fieldset>

	<fieldset class="fc-fieldset">
		<legend class="fc-legend"><?php esc_html_e( 'Detalji', 'fluxiocargo' ); ?></legend>
		<div class="grid gap-4 md:grid-cols-3">
			<div class="md:col-span-2"><label class="fc-label"><?php esc_html_e( 'Opis usluge', 'fluxiocargo' ); ?></label><textarea name="description" rows="4" class="fc-input"><?php echo esc_textarea( $v( 'description' ) ); ?></textarea></div>
			<div class="space-y-4">
				<div class="grid grid-cols-3 gap-2">
					<div class="col-span-2"><label class="fc-label"><?php esc_html_e( 'Cena', 'fluxiocargo' ); ?></label><input type="number" step="0.01" min="0" name="price" value="<?php echo esc_attr( (float) $v( 'price' ) ? fc_format_num( $v( 'price' ) ) : '' ); ?>" class="fc-input"></div>
					<div><label class="fc-label">&nbsp;</label><?php fc_select( 'currency', fc_currencies(), $v( 'currency', 'EUR' ) ); ?></div>
				</div>
				<div><label class="fc-label"><?php esc_html_e( 'Način kontakta', 'fluxiocargo' ); ?></label><?php fc_select( 'contact_pref', fc_contact_prefs(), $v( 'contact_pref', 0 ) ); ?></div>
			</div>
		</div>
	</fieldset>

	<?php fc_view( 'berza/views/forma-opcije', array( 'row' => $fc_row ) ); ?>

	<div class="flex flex-wrap gap-3">
		<button type="submit" class="fc-btn px-8"><?php echo $fc_row ? esc_html__( 'Sačuvaj izmene', 'fluxiocargo' ) : esc_html__( 'Objavi uslugu', 'fluxiocargo' ); ?></button>
		<a class="fc-btn-outline" href="<?php echo esc_url( fc_dashboard_url( 'services' ) ); ?>" data-form-close><?php esc_html_e( 'Odustani', 'fluxiocargo' ); ?></a>
	</div>
</form>
