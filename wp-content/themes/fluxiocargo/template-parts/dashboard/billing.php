<?php
/**
 * "Moj nalog" > Pretplata: status, dugme za plaćanje (WooCommerce), istorija uplata.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_c = fc_current_company();
if ( ! $fc_c ) {
	return;
}
$fc_status   = fc_subscription_status( $fc_c );
$fc_days     = fc_subscription_days_left( $fc_c );
$fc_payments = fc_get_company_payments( $fc_c->id );
$fc_colors   = array(
	'active'  => 'bg-accent/10 text-accent',
	'trial'   => 'bg-sky-100 text-sky-700',
	'grace'   => 'bg-amber-100 text-amber-700',
	'expired' => 'bg-red-100 text-red-700',
);
?>
<h2 class="mb-4 text-2xl"><?php esc_html_e( 'Pretplata', 'fluxiocargo' ); ?></h2>

<div class="grid gap-6 lg:grid-cols-3">
	<div class="fc-card lg:col-span-2">
		<span class="fc-badge <?php echo esc_attr( $fc_colors[ $fc_status ] ?? '' ); ?>"><?php echo esc_html( fc_subscription_status_label( $fc_status ) ); ?></span>
		<?php if ( $fc_c->subscription_until ) : ?>
			<p class="mt-3 text-3xl font-extrabold text-secondary"><?php echo esc_html( fc_date( $fc_c->subscription_until ) ); ?></p>
			<p class="text-sm text-slate-500">
				<?php
				if ( null !== $fc_days && $fc_days >= 0 ) {
					printf( esc_html( _n( 'Pretplata važi još %d dan.', 'Pretplata važi još %d dana.', $fc_days, 'fluxiocargo' ) ), (int) $fc_days );
				} elseif ( 'grace' === $fc_status ) {
					printf( esc_html__( 'Gratis period traje do %s.', 'fluxiocargo' ), esc_html( fc_date( fc_grace_until( $fc_c ) ) ) );
				} else {
					esc_html_e( 'Pretplata je istekla.', 'fluxiocargo' );
				}
				?>
			</p>
		<?php endif; ?>
		<ul class="mt-5 space-y-1 text-sm text-slate-600">
			<li>• <?php esc_html_e( 'Jedna uplata važi mesec dana.', 'fluxiocargo' ); ?></li>
			<?php if ( fc_grace_days() ) : ?>
				<li>• <?php printf( esc_html__( 'Nakon isteka nalog radi još %d dana (gratis period).', 'fluxiocargo' ), (int) fc_grace_days() ); ?></li>
			<?php endif; ?>
			<li>• <?php esc_html_e( 'Uplata pre isteka ili u gratis periodu nastavlja se na postojeći datum - ne gubite dane.', 'fluxiocargo' ); ?></li>
			<li>• <?php esc_html_e( 'Podsetnik dobijate emailom pre isteka i tokom gratis perioda.', 'fluxiocargo' ); ?></li>
		</ul>
	</div>
	<div class="fc-card flex flex-col items-start justify-between !bg-secondary text-white">
		<div>
			<p class="text-sm text-white/70"><?php esc_html_e( 'Mesečna pretplata', 'fluxiocargo' ); ?></p>
			<p class="mt-1 text-3xl font-extrabold [&_*]:text-white"><?php echo wp_kses_post( fc_subscription_price_html() ); ?></p>
		</div>
		<a class="fc-btn mt-6 w-full" href="<?php echo esc_url( fc_renew_url() ); ?>"><?php echo fc_icon( 'card', 'w-5 h-5' ); // phpcs:ignore ?> <?php esc_html_e( 'Plati online', 'fluxiocargo' ); ?></a>
	</div>
</div>

<h3 class="mb-3 mt-8 text-lg"><?php esc_html_e( 'Istorija uplata', 'fluxiocargo' ); ?></h3>
<div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
	<table class="fc-table">
		<thead><tr><th><?php esc_html_e( 'Datum', 'fluxiocargo' ); ?></th><th><?php esc_html_e( 'Period', 'fluxiocargo' ); ?></th><th><?php esc_html_e( 'Iznos', 'fluxiocargo' ); ?></th><th><?php esc_html_e( 'Porudžbina', 'fluxiocargo' ); ?></th></tr></thead>
		<tbody>
		<?php if ( ! $fc_payments ) : ?>
			<tr><td colspan="4" class="py-6 text-center text-slate-500"><?php esc_html_e( 'Još nema uplata.', 'fluxiocargo' ); ?></td></tr>
		<?php endif; ?>
		<?php foreach ( $fc_payments as $fc_p ) : ?>
			<?php $fc_order = ( $fc_p->order_id && function_exists( 'wc_get_order' ) ) ? wc_get_order( $fc_p->order_id ) : null; ?>
			<tr>
				<td><?php echo esc_html( fc_date( $fc_p->created_at ) ); ?></td>
				<td><?php echo esc_html( fc_date( $fc_p->period_from ) . ' – ' . fc_date( $fc_p->period_to ) ); ?></td>
				<td><?php echo esc_html( fc_format_num( $fc_p->amount ) . ' ' . $fc_p->currency ); ?></td>
				<td>
					<?php if ( $fc_order ) : ?>
						<a class="text-primary" href="<?php echo esc_url( $fc_order->get_view_order_url() ); ?>">#<?php echo (int) $fc_p->order_id; ?></a>
					<?php else : ?>
						—
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
