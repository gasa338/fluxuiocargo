<?php
/**
 * "Moj nalog" > Obaveštenja (WhatsApp): paketi sa cenama, broj telefona, ruta, stanje pretplate.
 * Menja vlasnik firme ili administrator naloga; zaposleni vide stanje.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_company_id = fc_get_user_company_id();
if ( ! $fc_company_id ) {
	return;
}
$fc_paketi = array_filter( fc_wa_paketi(), fn( $p ) => ! empty( $p['aktivan'] ) );
$fc_sub    = fc_wa_pretplata( $fc_company_id );
$fc_plac   = fc_wa_placeno( $fc_sub );
$fc_moze   = fc_can_manage_account();
$fc_f      = $fc_sub ? $fc_sub->filters : array( 'from' => array(), 'to' => array( ), 'vehicle' => array() );
$fc_paket  = $fc_sub ? $fc_sub->package : 'daily';
?>
<h2 class="flex items-center gap-2 mb-1 text-2xl"><?php esc_html_e( 'Obaveštenja o utovarima na WhatsApp', 'fluxiocargo' ); ?> <?php echo fc_pomoc( 'whatsapp-paketi' ); // phpcs:ignore ?></h2>
<p class="mb-6 max-w-3xl text-sm text-muted-foreground"><?php esc_html_e( 'Izaberite paket, unesite broj mobilnog telefona i rutu – novi utovari stižu na WhatsApp odmah, jednom ili više puta dnevno. Paket se plaća online i važi mesec dana.', 'fluxiocargo' ); ?></p>

<?php if ( ! fc_wa_aktivan() ) : ?>
	<div class="fc-alert fc-alert-info"><?php esc_html_e( 'WhatsApp obaveštenja još nisu pokrenuta na berzi. Paket i rutu možete pripremiti već sada.', 'fluxiocargo' ); ?></div>
<?php endif; ?>

<div class="fc-card mb-6 flex flex-wrap items-center justify-between gap-4">
	<div>
		<p class="text-sm text-muted-foreground"><?php esc_html_e( 'Vaš paket', 'fluxiocargo' ); ?></p>
		<p class="text-xl font-bold text-secondary"><?php echo esc_html( $fc_sub ? ( fc_wa_paketi()[ $fc_sub->package ]['naziv'] ?? $fc_sub->package ) : __( 'Nemate paket', 'fluxiocargo' ) ); ?></p>
		<p class="text-sm">
			<?php if ( $fc_plac ) : ?>
				<span class="fc-badge bg-success/10 text-success"><?php printf( esc_html__( 'Plaćeno do %s', 'fluxiocargo' ), esc_html( fc_date( $fc_sub->paid_until ) ) ); ?></span>
				<?php if ( ! $fc_sub->active ) : ?><span class="fc-badge bg-muted text-secondary"><?php esc_html_e( 'Pauzirano', 'fluxiocargo' ); ?></span><?php endif; ?>
			<?php elseif ( $fc_sub && $fc_sub->paid_until ) : ?>
				<span class="fc-badge bg-red-100 text-red-700"><?php printf( esc_html__( 'Isteklo %s', 'fluxiocargo' ), esc_html( fc_date( $fc_sub->paid_until ) ) ); ?></span>
			<?php else : ?>
				<span class="text-muted-foreground"><?php esc_html_e( 'Izaberite paket ispod.', 'fluxiocargo' ); ?></span>
			<?php endif; ?>
		</p>
	</div>
	<?php if ( $fc_sub ) : ?>
		<p class="text-sm text-muted-foreground"><?php esc_html_e( 'Ruta:', 'fluxiocargo' ); ?> <strong class="text-secondary"><?php echo esc_html( fc_wa_ruta_tekst( $fc_f ) ); ?></strong></p>
	<?php endif; ?>
</div>

<div class="mb-8 grid gap-5 md:grid-cols-3">
	<?php foreach ( $fc_paketi as $fc_k => $fc_p ) : ?>
		<?php $fc_ovaj = $fc_sub && $fc_sub->package === $fc_k && $fc_plac; ?>
		<div class="flex flex-col overflow-hidden rounded-2xl border bg-white shadow-card <?php echo $fc_ovaj ? 'border-primary ring-2 ring-primary/20' : 'border-border'; ?>">
			<div class="bg-primary px-5 py-4 text-center text-white"><h3 class="text-lg text-white"><?php echo esc_html( $fc_p['naziv'] ); ?></h3></div>
			<div class="flex flex-1 flex-col p-5">
				<p class="text-center text-3xl font-bold text-secondary"><?php echo esc_html( $fc_p['cena_tekst'] ); ?> <span class="text-sm font-normal text-muted-foreground"><?php esc_html_e( '/ mesec', 'fluxiocargo' ); ?></span></p>
				<p class="mt-2 text-center text-sm text-muted-foreground"><?php echo esc_html( $fc_p['opis'] ); ?></p>
				<ul class="mt-4 space-y-1.5 text-sm">
					<?php foreach ( $fc_p['stavke'] as $fc_s ) : ?>
						<li class="flex gap-2"><span class="text-primary"><?php echo fc_icon( 'check', 'h-4 w-4' ); // phpcs:ignore ?></span><?php echo esc_html( $fc_s ); ?></li>
					<?php endforeach; ?>
				</ul>
				<div class="mt-auto pt-5">
					<?php if ( $fc_moze ) : ?>
						<a class="<?php echo $fc_ovaj ? 'fc-btn-outline' : 'fc-btn'; ?> w-full" href="<?php echo esc_url( fc_wa_kupi_url( $fc_k ) ); ?>"><?php echo $fc_ovaj ? esc_html__( 'Produži paket', 'fluxiocargo' ) : esc_html__( 'Izaberi i plati', 'fluxiocargo' ); ?></a>
					<?php endif; ?>
				</div>
			</div>
		</div>
	<?php endforeach; ?>
</div>

<?php if ( ! $fc_moze ) : ?>
	<p class="text-sm text-muted-foreground"><?php esc_html_e( 'Paket i rutu menja vlasnik firme ili administrator naloga.', 'fluxiocargo' ); ?></p>
	<?php
	return;
endif;
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fc-fieldset space-y-4">
	<?php wp_nonce_field( 'fc_wa_sacuvaj' ); ?>
	<input type="hidden" name="action" value="fc_wa_sacuvaj">
	<legend class="fc-legend"><?php esc_html_e( 'Broj i ruta', 'fluxiocargo' ); ?></legend>
	<div class="grid gap-4 md:grid-cols-3">
		<div>
			<label class="fc-label fc-required"><?php esc_html_e( 'Mobilni telefon (WhatsApp)', 'fluxiocargo' ); ?></label>
			<input class="fc-input" name="phone" value="<?php echo esc_attr( fc_old( 'phone', $fc_sub ? $fc_sub->phone : '' ) ); ?>" placeholder="064 123 4567" required>
		</div>
		<div>
			<label class="fc-label"><?php esc_html_e( 'Paket', 'fluxiocargo' ); ?></label>
			<select class="fc-input" name="package" <?php disabled( $fc_plac ); ?>>
				<?php foreach ( $fc_paketi as $fc_k => $fc_p ) : ?>
					<option value="<?php echo esc_attr( $fc_k ); ?>" <?php selected( $fc_paket, $fc_k ); ?>><?php echo esc_html( $fc_p['naziv'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php if ( $fc_plac ) : ?><p class="fc-help"><?php esc_html_e( 'Drugi paket se bira kupovinom tog paketa.', 'fluxiocargo' ); ?></p><?php endif; ?>
		</div>
		<div class="flex items-end">
			<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="active" value="1" <?php checked( ! $fc_sub || $fc_sub->active ); ?>> <?php esc_html_e( 'Obaveštenja uključena', 'fluxiocargo' ); ?></label>
		</div>
	</div>
	<div class="grid gap-4 md:grid-cols-3">
		<div><label class="fc-label"><?php esc_html_e( 'Države utovara', 'fluxiocargo' ); ?></label><?php fc_country_select( 'from[]', $fc_f['from'], array( 'multiple' => true, 'class' => 'fc-input fc-multiselect' ) ); ?><p class="fc-help"><?php esc_html_e( 'Prazno = sve.', 'fluxiocargo' ); ?></p></div>
		<div><label class="fc-label"><?php esc_html_e( 'Države istovara', 'fluxiocargo' ); ?></label><?php fc_country_select( 'to[]', $fc_f['to'], array( 'multiple' => true, 'class' => 'fc-input fc-multiselect' ) ); ?><p class="fc-help"><?php esc_html_e( 'Prazno = sve.', 'fluxiocargo' ); ?></p></div>
		<div><label class="fc-label"><?php esc_html_e( 'Tip vozila', 'fluxiocargo' ); ?></label><?php fc_lookup_select( 'vehicle_type', 'vehicle[]', $fc_f['vehicle'], array( 'multiple' => true, 'class' => 'fc-input fc-multiselect' ) ); ?><p class="fc-help"><?php esc_html_e( 'Prazno = svi.', 'fluxiocargo' ); ?></p></div>
	</div>
	<button class="fc-btn" type="submit"><?php esc_html_e( 'Sačuvaj', 'fluxiocargo' ); ?></button>
</form>
