<?php
/**
 * Kontakt i firma za detalj oglasa + akcije vlasnika (izmena, brisanje, broj pregleda).
 * Args: row, kind.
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
?>
<div class="grid gap-4 md:grid-cols-2">
	<div class="rounded-xl bg-slate-50 p-5">
		<h4 class="mb-3 flex items-center gap-2 text-sm uppercase tracking-wide text-slate-500"><?php echo fc_icon( 'building', 'w-4 h-4' ); // phpcs:ignore ?> <?php esc_html_e( 'Firma', 'fluxiocargo' ); ?></h4>
		<?php if ( $fc_company ) : ?>
			<p class="text-lg font-semibold text-secondary">
				<?php echo esc_html( $fc_company->name ); ?>
				<?php if ( $fc_company->verified ) : ?><span class="fc-badge ml-1 bg-accent/10 text-accent"><?php esc_html_e( 'Proverena', 'fluxiocargo' ); ?></span><?php endif; ?>
			</p>
			<p class="text-sm text-slate-600"><?php echo esc_html( trim( $fc_company->address . ', ' . $fc_company->zip . ' ' . $fc_company->city, ', ' ) ); ?></p>
			<?php if ( $fc_company->tax_id ) : ?><p class="text-sm text-slate-600">PIB: <?php echo esc_html( $fc_company->tax_id ); ?></p><?php endif; ?>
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

<?php if ( fc_user_can_manage_listing( $fc_row ) ) : ?>
	<div class="mt-6 flex flex-wrap items-center gap-3 border-t border-slate-100 pt-5">
		<a class="fc-btn-outline" href="<?php echo esc_url( fc_dashboard_url( $fc_k['tab'], array( 'action' => 'edit', 'id' => $fc_row->id ) ) ); ?>"><?php echo fc_icon( 'edit', 'w-4 h-4' ); // phpcs:ignore ?> <?php esc_html_e( 'Izmeni', 'fluxiocargo' ); ?></a>
		<?php fc_delete_listing_button( $fc_kind, $fc_row->id ); ?>
		<span class="ml-auto flex items-center gap-1 text-sm text-slate-500"><?php echo fc_icon( 'eye', 'w-4 h-4' ); // phpcs:ignore ?> <?php printf( esc_html__( 'Pregledano: %d', 'fluxiocargo' ), (int) $fc_row->views ); ?></span>
	</div>
<?php endif; ?>
