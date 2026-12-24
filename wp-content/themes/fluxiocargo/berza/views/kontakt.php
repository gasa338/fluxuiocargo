<?php
/**
 * Kontakt i firma za detalj oglasa + prijava/preuzimanje + akcije vlasnika.
 * Args: row, kind.
 *
 * Zatvoren (preuzet) oglas: kontakt vide samo vlasnik, firma koja je preuzela i administrator.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_row     = $args['row'];
$fc_kind    = $args['kind'];
$fc_contact = fc_listing_contact( $fc_row );
$fc_company = $fc_contact['company'];
$fc_user    = $fc_contact['user'];
$fc_member  = $fc_contact['member'];
$fc_pref    = (int) $fc_row->contact_pref; // 0 = oba, 1 = telefon, 2 = email.
$fc_phone   = $fc_member && $fc_member->phone ? $fc_member->phone : ( $fc_company ? $fc_company->phone : '' );
$fc_email   = $fc_user ? $fc_user->user_email : ( $fc_company ? $fc_company->email : '' );
$fc_k       = fc_listing_kind( $fc_kind );
$fc_claim   = fc_listing_claim( $fc_row );
$fc_sees    = fc_user_sees_closed_listing( $fc_row );
?>
<?php if ( $fc_claim ) : ?>
	<div class="fc-alert <?php echo $fc_sees ? 'fc-alert-info' : 'fc-alert-error'; ?>">
		<?php echo fc_icon( 'lock', 'w-5 h-5 shrink-0' ); // phpcs:ignore ?>
		<span>
			<?php
			if ( $fc_claim['company_id'] === fc_get_user_company_id() ) {
				esc_html_e( 'Ovaj oglas je dodeljen vašoj firmi - zatvoren je za ostale.', 'fluxiocargo' );
			} elseif ( $fc_sees ) {
				/* translators: %s: firma */
				printf( esc_html__( 'Oglas je preuzela firma %s - zatvoren je za ostale.', 'fluxiocargo' ), '<strong>' . esc_html( fc_company_name_cached( $fc_claim['company_id'] ) ) . '</strong>' );
			} else {
				esc_html_e( 'Ovaj oglas je preuzet. Ostaje vidljiv na berzi, ali nije moguće prijaviti se niti kontaktirati oglašivača.', 'fluxiocargo' );
			}
			?>
		</span>
	</div>
<?php endif; ?>

<?php if ( $fc_sees ) : ?>
<div class="grid gap-4 md:grid-cols-2">
	<div class="rounded-xl bg-slate-50 p-5">
		<h4 class="mb-3 flex items-center gap-2 text-sm uppercase tracking-wide text-slate-500"><?php echo fc_icon( 'building', 'w-4 h-4' ); // phpcs:ignore ?> <?php esc_html_e( 'Firma', 'fluxiocargo' ); ?></h4>
		<?php if ( $fc_company ) : ?>
			<p class="text-lg font-semibold text-secondary">
				<?php echo esc_html( $fc_company->name ); ?>
				<?php if ( $fc_company->verified ) : ?><span class="fc-badge ml-1 bg-success/10 text-success"><?php esc_html_e( 'Proverena', 'fluxiocargo' ); ?></span><?php endif; ?>
			</p>
			<p class="text-sm text-slate-600"><?php echo esc_html( trim( $fc_company->address . ', ' . $fc_company->zip . ' ' . $fc_company->city, ', ' ) ); ?></p>
			<?php if ( $fc_company->tax_id ) : ?><p class="text-sm text-slate-600">PIB: <?php echo esc_html( $fc_company->tax_id ); ?></p><?php endif; ?>
			<?php if ( function_exists( 'fc_company_url' ) ) : ?><p class="mt-2 text-sm"><a class="font-semibold text-primary" href="<?php echo esc_url( fc_company_url( $fc_company ) ); ?>"><?php esc_html_e( 'Profil firme, realizovani oglasi i praćenje', 'fluxiocargo' ); ?> →</a></p><?php endif; ?>
		<?php endif; ?>
	</div>
	<div class="rounded-xl bg-slate-50 p-5">
		<h4 class="mb-3 flex items-center gap-2 text-sm uppercase tracking-wide text-slate-500"><?php echo fc_icon( 'user', 'w-4 h-4' ); // phpcs:ignore ?> <?php esc_html_e( 'Kontakt osoba', 'fluxiocargo' ); ?></h4>
		<?php if ( $fc_user ) : ?>
			<p class="text-lg font-semibold text-secondary"><?php echo esc_html( $fc_user->display_name ); ?></p>
		<?php endif; ?>
		<div class="mt-3 flex flex-wrap gap-2">
			<?php if ( 2 !== $fc_pref && $fc_phone ) : ?>
				<a class="fc-btn-accent" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $fc_phone ) ); ?>"><?php echo fc_icon( 'phone', 'w-4 h-4' ); // phpcs:ignore ?> <?php echo esc_html( $fc_phone ); ?></a>
			<?php endif; ?>
			<?php if ( 1 !== $fc_pref && $fc_email ) : ?>
				<a class="fc-btn-outline" href="mailto:<?php echo esc_attr( $fc_email ); ?>?subject=<?php echo rawurlencode( $fc_k['label'] . ' ' . $fc_row->code ); ?>"><?php echo fc_icon( 'mail', 'w-4 h-4' ); // phpcs:ignore ?> <?php echo esc_html( $fc_email ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</div>
<?php endif; ?>

<?php fc_view( 'berza/views/prijava-box', array( 'row' => $fc_row ) ); ?>

<?php if ( fc_user_can_manage_listing( $fc_row ) ) : ?>
	<?php $fc_apps = fc_get_applications( array( 'post_id' => $fc_row->id ), 1000 ); ?>
	<div class="mt-6 flex flex-wrap items-center gap-3 border-t border-slate-100 pt-5">
		<a class="fc-btn-outline" href="<?php echo esc_url( fc_dashboard_url( $fc_k['tab'], array( 'action' => 'edit', 'id' => $fc_row->id ) ) ); ?>"><?php echo fc_icon( 'edit', 'w-4 h-4' ); // phpcs:ignore ?> <?php esc_html_e( 'Izmeni', 'fluxiocargo' ); ?></a>
		<?php fc_delete_listing_button( $fc_kind, $fc_row->id ); ?>
		<?php if ( $fc_claim ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="inline" data-confirm>
				<?php wp_nonce_field( 'fc_listing_reopen' ); ?>
				<input type="hidden" name="action" value="fc_listing_reopen">
				<input type="hidden" name="post_id" value="<?php echo (int) $fc_row->id; ?>">
				<button type="submit" class="fc-btn-outline"><?php esc_html_e( 'Ponovo otvori oglas', 'fluxiocargo' ); ?></button>
			</form>
		<?php endif; ?>
		<?php if ( $fc_apps ) : ?>
			<a class="fc-btn-outline" href="<?php echo esc_url( fc_dashboard_url( 'applications' ) ); ?>"><?php printf( esc_html__( 'Prijave (%d)', 'fluxiocargo' ), count( $fc_apps ) ); ?></a>
		<?php endif; ?>
		<span class="ml-auto flex items-center gap-3 text-sm text-slate-500">
			<?php if ( fc_listing_is_promoted( $fc_row ) ) : ?>
				<span class="fc-badge bg-primary/10 text-primary">★ <?php echo esc_html( __( 'Istaknut', 'fluxiocargo' ) . ' ' . fc_promo_left_label( $fc_row ) ); ?></span>
			<?php endif; ?>
			<span class="flex items-center gap-1"><?php echo fc_icon( 'eye', 'w-4 h-4' ); // phpcs:ignore ?> <?php printf( esc_html__( 'Pregledano: %d', 'fluxiocargo' ), (int) $fc_row->views ); ?></span>
		</span>
	</div>
<?php endif; ?>
