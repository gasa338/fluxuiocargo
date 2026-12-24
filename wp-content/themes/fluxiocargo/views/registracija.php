<?php
/**
 * Ekran REGISTRACIJA ([fc_registracija]). Tip naloga (firma / prevoznik / vozač) menja vidljiva polja
 * preko data-show-for atributa (assets/js/fluxiocargo.js) - bez reload-a.
 *
 * Šalje na admin-post.php?action=fc_register (inc/auth.php).
 * Nakon greške, unete vrednosti se vraćaju preko fc_old().
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_type  = fc_old( 'type', fc_request( 'type', 'shipper' ) );
$fc_types = fc_company_types();
$fc_desc  = array(
	'shipper' => __( 'Imam robu za prevoz i tražim prevoznika.', 'fluxiocargo' ),
	'carrier' => __( 'Transportna firma sa voznim parkom - tražim terete.', 'fluxiocargo' ),
	'driver'  => __( 'Vozim svoj kamion (preduzetnik) - tražim terete.', 'fluxiocargo' ),
);
$fc_icons = array( 'shipper' => 'box', 'carrier' => 'building', 'driver' => 'truck' );
?>
<?php
fc_view(
	'partials/naslov',
	array(
		'title'    => __( 'Registracija', 'fluxiocargo' ),
		'subtitle' => __( 'Registrujte firmu, transportnu kompaniju ili sebe kao vozača sa kamionom.', 'fluxiocargo' ),
	)
);
?>
<div class="fc-container max-w-5xl py-10">
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="space-y-6" data-register-form>
	<?php wp_nonce_field( 'fc_register' ); ?>
	<input type="hidden" name="action" value="fc_register">
	<div class="hidden" aria-hidden="true"><input type="text" name="website_hp" tabindex="-1" autocomplete="off"></div>

	<fieldset class="fc-fieldset">
		<legend class="fc-legend"><?php esc_html_e( '1. Tip naloga', 'fluxiocargo' ); ?></legend>
		<div class="grid gap-3 md:grid-cols-3">
			<?php foreach ( $fc_types as $fc_key => $fc_label ) : ?>
				<label class="relative flex cursor-pointer flex-col gap-2 rounded-xl border-2 border-slate-200 p-4 has-[:checked]:border-primary has-[:checked]:bg-primary/5">
					<input type="radio" name="type" value="<?php echo esc_attr( $fc_key ); ?>" class="peer sr-only" <?php checked( $fc_type, $fc_key ); ?> data-type-switch>
					<span class="text-primary"><?php echo fc_icon( $fc_icons[ $fc_key ] ?? 'box', 'w-7 h-7' ); // phpcs:ignore ?></span>
					<span class="font-semibold text-secondary"><?php echo esc_html( $fc_label ); ?></span>
					<span class="text-xs text-slate-500"><?php echo esc_html( $fc_desc[ $fc_key ] ?? '' ); ?></span>
				</label>
			<?php endforeach; ?>
		</div>
	</fieldset>

	<fieldset class="fc-fieldset" data-place-group>
		<legend class="fc-legend"><?php esc_html_e( '2. Podaci o firmi', 'fluxiocargo' ); ?></legend>
		<div class="grid gap-4 md:grid-cols-3">
			<div class="md:col-span-2">
				<label class="fc-label" data-show-for="shipper,carrier"><span class="fc-required"><?php esc_html_e( 'Naziv firme', 'fluxiocargo' ); ?></span></label>
				<label class="fc-label" data-show-for="driver"><?php esc_html_e( 'Naziv radnje (ako postoji)', 'fluxiocargo' ); ?></label>
				<input type="text" name="company_name" value="<?php echo esc_attr( fc_old( 'company_name' ) ); ?>" class="fc-input" data-required-for="shipper,carrier">
			</div>
			<div>
				<label class="fc-label"><span data-show-for="shipper,carrier" class="fc-required">PIB</span><span data-show-for="driver">PIB <?php esc_html_e( '(ako postoji)', 'fluxiocargo' ); ?></span></label>
				<input type="text" name="tax_id" value="<?php echo esc_attr( fc_old( 'tax_id' ) ); ?>" class="fc-input" inputmode="numeric" data-required-for="shipper,carrier">
			</div>
			<div>
				<label class="fc-label"><?php esc_html_e( 'Matični broj', 'fluxiocargo' ); ?></label>
				<input type="text" name="reg_number" value="<?php echo esc_attr( fc_old( 'reg_number' ) ); ?>" class="fc-input">
			</div>
			<div class="md:col-span-2">
				<label class="fc-label"><span data-show-for="shipper,carrier" class="fc-required"><?php esc_html_e( 'Adresa sedišta', 'fluxiocargo' ); ?></span><span data-show-for="driver"><?php esc_html_e( 'Adresa', 'fluxiocargo' ); ?></span></label>
				<input type="text" name="address" value="<?php echo esc_attr( fc_old( 'address' ) ); ?>" class="fc-input" data-required-for="shipper,carrier">
			</div>
			<div>
				<label class="fc-label fc-required"><?php esc_html_e( 'Država', 'fluxiocargo' ); ?></label>
				<?php fc_country_select( 'country', fc_old( 'country', 'RS' ), array( 'required' => true, 'data-place-country' => true ) ); ?>
			</div>
			<div>
				<label class="fc-label fc-required"><?php esc_html_e( 'Grad', 'fluxiocargo' ); ?></label>
				<input type="text" name="city" value="<?php echo esc_attr( fc_old( 'city' ) ); ?>" class="fc-input" required data-places="cities" autocomplete="off">
			</div>
			<div>
				<label class="fc-label"><?php esc_html_e( 'Poštanski broj', 'fluxiocargo' ); ?></label>
				<input type="text" name="zip" value="<?php echo esc_attr( fc_old( 'zip' ) ); ?>" class="fc-input" data-place-zip>
			</div>
			<div data-show-for="shipper,carrier">
				<label class="fc-label"><?php esc_html_e( 'Telefon firme', 'fluxiocargo' ); ?></label>
				<input type="text" name="company_phone" value="<?php echo esc_attr( fc_old( 'company_phone' ) ); ?>" class="fc-input">
			</div>
			<div data-show-for="shipper,carrier" class="md:col-span-2">
				<label class="fc-label"><?php esc_html_e( 'Zvanični email firme', 'fluxiocargo' ); ?></label>
				<input type="email" name="company_email" value="<?php echo esc_attr( fc_old( 'company_email' ) ); ?>" class="fc-input">
				<p class="fc-help"><?php esc_html_e( 'Na ovaj email stižu obaveštenja o pretplati (pored vašeg ličnog).', 'fluxiocargo' ); ?></p>
			</div>
		</div>
	</fieldset>

	<fieldset class="fc-fieldset" data-show-for="carrier,driver">
		<legend class="fc-legend"><?php esc_html_e( '3. Kamion', 'fluxiocargo' ); ?> <span class="text-sm font-normal text-slate-500" data-show-for="carrier"><?php esc_html_e( '(opciono - ostala vozila dodajete kasnije)', 'fluxiocargo' ); ?></span></legend>
		<div class="grid gap-4 md:grid-cols-5">
			<div><label class="fc-label"><?php esc_html_e( 'Registracija', 'fluxiocargo' ); ?></label><input type="text" name="plate" value="<?php echo esc_attr( fc_old( 'plate' ) ); ?>" class="fc-input uppercase"></div>
			<div><label class="fc-label"><span data-show-for="driver" class="fc-required"></span><?php esc_html_e( 'Tip vozila', 'fluxiocargo' ); ?></label><?php fc_lookup_select( 'vehicle_type', 'vehicle_type_id', fc_old( 'vehicle_type_id' ), array( 'placeholder' => '—', 'data-required-for' => 'driver' ) ); ?></div>
			<div><label class="fc-label"><?php esc_html_e( 'Nadgradnja', 'fluxiocargo' ); ?></label><?php fc_lookup_select( 'trailer_type', 'trailer_type_id', fc_old( 'trailer_type_id' ), array( 'placeholder' => '—' ) ); ?></div>
			<div><label class="fc-label"><?php esc_html_e( 'Nosivost (t)', 'fluxiocargo' ); ?></label><input type="number" step="0.01" min="0" name="capacity_t" value="<?php echo esc_attr( fc_old( 'capacity_t' ) ); ?>" class="fc-input"></div>
			<div><label class="fc-label"><?php esc_html_e( 'Dužina (m)', 'fluxiocargo' ); ?></label><input type="number" step="0.01" min="0" name="length_m" value="<?php echo esc_attr( fc_old( 'length_m' ) ); ?>" class="fc-input"></div>
		</div>
	</fieldset>

	<fieldset class="fc-fieldset">
		<legend class="fc-legend"><?php esc_html_e( 'Vaši podaci za prijavu', 'fluxiocargo' ); ?></legend>
		<div class="grid gap-4 md:grid-cols-2">
			<div><label class="fc-label fc-required"><?php esc_html_e( 'Ime', 'fluxiocargo' ); ?></label><input type="text" name="first_name" value="<?php echo esc_attr( fc_old( 'first_name' ) ); ?>" class="fc-input" required autocomplete="given-name"></div>
			<div><label class="fc-label fc-required"><?php esc_html_e( 'Prezime', 'fluxiocargo' ); ?></label><input type="text" name="last_name" value="<?php echo esc_attr( fc_old( 'last_name' ) ); ?>" class="fc-input" required autocomplete="family-name"></div>
			<div><label class="fc-label fc-required"><?php esc_html_e( 'Mobilni telefon', 'fluxiocargo' ); ?></label><input type="tel" name="phone" value="<?php echo esc_attr( fc_old( 'phone' ) ); ?>" class="fc-input" required autocomplete="tel"></div>
			<div><label class="fc-label fc-required">Email</label><input type="email" name="email" value="<?php echo esc_attr( fc_old( 'email' ) ); ?>" class="fc-input" required autocomplete="email"><p class="fc-help"><?php esc_html_e( 'Ovim emailom se prijavljujete.', 'fluxiocargo' ); ?></p></div>
			<div><label class="fc-label fc-required"><?php esc_html_e( 'Lozinka (min. 8 karaktera)', 'fluxiocargo' ); ?></label><input type="password" name="password" minlength="8" class="fc-input" required autocomplete="new-password"></div>
		</div>
	</fieldset>

	<div class="fc-card space-y-4">
		<?php if ( (int) fc_option( 'trial_days' ) > 0 ) : ?>
			<p class="fc-alert fc-alert-info mb-0"><?php printf( esc_html__( 'Prvih %d dana koristite berzu besplatno. Nakon toga pretplatu plaćate online, mesečno.', 'fluxiocargo' ), (int) fc_option( 'trial_days' ) ); ?></p>
		<?php endif; ?>
		<label class="flex items-start gap-2 text-sm">
			<input type="checkbox" name="terms" value="1" required class="mt-1" <?php checked( (bool) fc_old( 'terms' ) ); ?>>
			<span>
				<?php esc_html_e( 'Pročitao/la sam i prihvatam', 'fluxiocargo' ); ?>
				<?php if ( fc_option( 'terms_url' ) ) : ?>
					<a class="text-primary underline" href="<?php echo esc_url( fc_option( 'terms_url' ) ); ?>" target="_blank"><?php esc_html_e( 'uslove korišćenja', 'fluxiocargo' ); ?></a>
				<?php else : ?>
					<?php esc_html_e( 'uslove korišćenja', 'fluxiocargo' ); ?>
				<?php endif; ?>
			</span>
		</label>
		<button type="submit" class="fc-btn w-full py-3 text-base md:w-auto md:px-10"><?php esc_html_e( 'Otvori nalog', 'fluxiocargo' ); ?></button>
		<p class="text-sm text-slate-500"><?php esc_html_e( 'Već imate nalog?', 'fluxiocargo' ); ?> <a class="font-semibold text-primary" href="<?php echo esc_url( fc_page_url( 'login' ) ); ?>"><?php esc_html_e( 'Prijavite se', 'fluxiocargo' ); ?></a></p>
	</div>
</form>
</div>
