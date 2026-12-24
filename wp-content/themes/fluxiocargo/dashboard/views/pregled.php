<?php
/**
 * "Moj nalog" > Pregled: status pretplate, broj aktivnih oglasa, brze akcije.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_company = fc_current_company();
if ( ! $fc_company ) {
	echo '<div class="fc-card">' . esc_html__( 'Vaš nalog nije povezan ni sa jednom firmom. Kontaktirajte podršku.', 'fluxiocargo' ) . '</div>';
	return;
}
$fc_status = fc_subscription_status( $fc_company );
$fc_counts = array();
foreach ( fc_listing_kinds() as $fc_kind => $fc_k ) {
	$fc_counts[ $fc_kind ] = fc_count_company_listings( $fc_kind, $fc_company->id );
}
$fc_types = fc_company_types();
?>
<div class="grid gap-6">
	<div class="fc-card flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
		<div>
			<p class="text-sm text-slate-500"><?php echo esc_html( $fc_types[ $fc_company->type ] ?? '' ); ?></p>
			<h2 class="flex items-center gap-2 text-2xl"><?php echo esc_html( $fc_company->name ); ?> <?php echo fc_pomoc( 'moj-nalog' ); // phpcs:ignore ?></h2>
			<p class="mt-1 text-sm">
				<?php esc_html_e( 'Pretplata:', 'fluxiocargo' ); ?>
				<strong><?php echo esc_html( fc_subscription_status_label( $fc_status ) ); ?></strong>
				<?php if ( fc_subscription_until( $fc_company ) ) : ?>
					· <?php printf( esc_html__( 'važi do %s', 'fluxiocargo' ), esc_html( fc_date( fc_subscription_until( $fc_company ) ) ) ); ?>
				<?php endif; ?>
			</p>
		</div>
		<a class="fc-btn" href="<?php echo esc_url( fc_renew_url() ); ?>"><?php echo fc_icon( 'card', 'w-5 h-5' ); // phpcs:ignore ?> <?php echo in_array( $fc_status, array( 'grace', 'expired' ), true ) ? esc_html__( 'Plati pretplatu', 'fluxiocargo' ) : esc_html__( 'Produži pretplatu', 'fluxiocargo' ); ?></a>
	</div>

	<?php $fc_pending = fc_count_pending_applications( $fc_company->id ); ?>
	<?php if ( $fc_pending ) : ?>
		<div class="fc-alert fc-alert-info mb-0 items-center justify-between">
			<span><?php printf( esc_html( _n( 'Imate %d novu prijavu na vaše oglase.', 'Imate %d novih prijava na vaše oglase.', $fc_pending, 'fluxiocargo' ) ), (int) $fc_pending ); ?></span>
			<a class="fc-btn fc-btn-sm" href="<?php echo esc_url( fc_dashboard_url( 'applications' ) ); ?>"><?php esc_html_e( 'Pogledaj', 'fluxiocargo' ); ?></a>
		</div>
	<?php endif; ?>

	<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
		<?php foreach ( fc_listing_kinds() as $fc_kind => $fc_k ) : ?>
			<div class="fc-card">
				<p class="text-sm text-slate-500"><?php echo esc_html( $fc_k['plural'] ); ?> (<?php esc_html_e( 'aktivni', 'fluxiocargo' ); ?>)</p>
				<p class="mt-1 text-3xl font-extrabold text-secondary"><?php echo (int) $fc_counts[ $fc_kind ]; ?></p>
				<div class="mt-4 flex gap-2">
					<a class="fc-btn fc-btn-sm" href="<?php echo esc_url( fc_dashboard_url( $fc_k['tab'], array( 'action' => 'new' ) ) ); ?>"><?php echo fc_icon( 'plus', 'w-4 h-4' ); // phpcs:ignore ?> <?php esc_html_e( 'Novi', 'fluxiocargo' ); ?></a>
					<a class="fc-btn-outline fc-btn-sm" href="<?php echo esc_url( fc_dashboard_url( $fc_k['tab'] ) ); ?>"><?php esc_html_e( 'Pregled', 'fluxiocargo' ); ?></a>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
</div>
