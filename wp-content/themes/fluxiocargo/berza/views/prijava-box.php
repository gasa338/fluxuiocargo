<?php
/**
 * Prijava na oglas i ekskluzivno preuzimanje (prikazuje se u detalju oglasa).
 * Args: row.
 *
 *   - prijava: poruka + ponuđena cena -> vlasnik prihvata/odbija (inc/listings/applications.php)
 *   - preuzimanje: jedan klik, oglas se zatvara za ostale (ako je dozvoljeno firmi i oglasu)
 *   - firma koja se već prijavila vidi status svoje prijave
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_row = $args['row'];
if ( ! is_user_logged_in() || fc_user_can_manage_listing( $fc_row ) ) {
	return;
}

$fc_mine      = fc_get_company_application( $fc_row->id, fc_get_user_company_id() );
$fc_can_apply = fc_user_can_apply( $fc_row );
$fc_can_claim = fc_user_can_claim( $fc_row );

if ( ! $fc_mine && ! $fc_can_apply && ! $fc_can_claim ) {
	return;
}
$fc_statuses = fc_application_statuses();
?>
<div class="mt-6 rounded-xl border-2 border-primary/30 bg-primary/5 p-5">
	<?php if ( $fc_mine ) : ?>
		<p class="text-sm">
			<?php echo 'claim' === $fc_mine->type ? esc_html__( 'Vaša firma je preuzela ovaj oglas.', 'fluxiocargo' ) : esc_html__( 'Vaša prijava na ovaj oglas:', 'fluxiocargo' ); ?>
			<span class="fc-badge bg-secondary/10 text-secondary"><?php echo esc_html( $fc_statuses[ $fc_mine->status ] ?? $fc_mine->status ); ?></span>
			<a class="ml-2 font-semibold text-primary" href="<?php echo esc_url( fc_dashboard_url( 'applications' ) ); ?>"><?php esc_html_e( 'Moje prijave', 'fluxiocargo' ); ?> &rarr;</a>
		</p>
	<?php endif; ?>

	<?php if ( $fc_can_claim ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="<?php echo $fc_mine ? 'mt-4' : ''; ?> flex flex-col gap-3 md:flex-row md:items-center md:justify-between" data-confirm>
			<?php wp_nonce_field( 'fc_claim' ); ?>
			<input type="hidden" name="action" value="fc_claim">
			<input type="hidden" name="post_id" value="<?php echo (int) $fc_row->id; ?>">
			<div>
				<p class="font-semibold text-secondary"><?php esc_html_e( 'Preuzmi oglas odmah', 'fluxiocargo' ); ?></p>
				<p class="text-sm text-slate-600"><?php esc_html_e( 'Oglas ostaje vidljiv, ali se zatvara za sve ostale - niko drugi ne može da se prijavi. Oglašivač dobija vaše podatke mejlom.', 'fluxiocargo' ); ?></p>
			</div>
			<button type="submit" class="fc-btn shrink-0"><?php echo fc_icon( 'lock', 'w-4 h-4' ); // phpcs:ignore ?> <?php esc_html_e( 'Preuzmi ekskluzivno', 'fluxiocargo' ); ?></button>
		</form>
	<?php endif; ?>

	<?php if ( $fc_can_apply ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="<?php echo $fc_can_claim ? 'mt-5 border-t border-primary/20 pt-5' : ''; ?> grid gap-3 md:grid-cols-6 md:items-end">
			<?php wp_nonce_field( 'fc_apply' ); ?>
			<input type="hidden" name="action" value="fc_apply">
			<input type="hidden" name="post_id" value="<?php echo (int) $fc_row->id; ?>">
			<div class="md:col-span-6"><p class="flex items-center gap-2 font-semibold text-secondary"><?php esc_html_e( 'Pošalji prijavu / ponudu', 'fluxiocargo' ); ?> <?php echo fc_pomoc( 'prijava' ); // phpcs:ignore ?></p></div>
			<div class="md:col-span-3">
				<label class="fc-label"><?php esc_html_e( 'Poruka', 'fluxiocargo' ); ?></label>
				<textarea name="message" rows="2" class="fc-input" maxlength="1000" placeholder="<?php esc_attr_e( 'Vozilo, termin, uslovi ...', 'fluxiocargo' ); ?>"></textarea>
			</div>
			<div class="md:col-span-1">
				<label class="fc-label"><?php esc_html_e( 'Cena', 'fluxiocargo' ); ?></label>
				<input type="number" step="0.01" min="0" name="price" class="fc-input">
			</div>
			<div class="md:col-span-1">
				<label class="fc-label">&nbsp;</label>
				<?php fc_select( 'currency', fc_currencies(), (string) ( $fc_row->currency ?? 'EUR' ) ); ?>
			</div>
			<div class="md:col-span-1">
				<button type="submit" class="fc-btn-secondary w-full"><?php esc_html_e( 'Prijavi se', 'fluxiocargo' ); ?></button>
			</div>
		</form>
	<?php endif; ?>
</div>
