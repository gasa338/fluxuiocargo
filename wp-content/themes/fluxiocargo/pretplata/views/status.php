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
	'active'  => 'bg-success/10 text-success',
	'trial'   => 'bg-sky-100 text-sky-700',
	'promo'   => 'bg-fuchsia-100 text-fuchsia-700',
	'grace'   => 'bg-amber-100 text-amber-700',
	'expired' => 'bg-red-100 text-red-700',
);
?>
<h2 class="flex items-center gap-2 mb-4 text-2xl"><?php esc_html_e( 'Pretplata', 'fluxiocargo' ); ?> <?php echo fc_pomoc( 'pretplata' ); // phpcs:ignore ?></h2>

<div class="grid gap-6 lg:grid-cols-3">
	<div class="fc-card lg:col-span-2">
		<span class="fc-badge <?php echo esc_attr( $fc_colors[ $fc_status ] ?? '' ); ?>"><?php echo esc_html( fc_subscription_status_label( $fc_status ) ); ?></span>
		<?php if ( fc_subscription_until( $fc_c ) ) : ?>
			<p class="mt-3 text-3xl font-extrabold text-secondary"><?php echo esc_html( fc_date( fc_subscription_until( $fc_c ) ) ); ?></p>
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

<?php // Automatska obnova: menja samo vlasnik firme, svaka promena = potvrda mejlom (pretplata/inc/obnova.php). ?>
<?php $fc_ar = fc_auto_renew_on( $fc_c ); ?>
<div class="fc-card mt-6 flex flex-col gap-5 md:flex-row md:items-center md:justify-between">
	<div class="max-w-2xl">
		<h3 class="flex items-center gap-2 text-lg">
			<?php esc_html_e( 'Automatska obnova pretplate', 'fluxiocargo' ); ?> <?php echo fc_pomoc( 'automatska-obnova' ); // phpcs:ignore ?>
			<span class="fc-badge <?php echo $fc_ar ? 'bg-success/10 text-success' : 'bg-muted text-secondary'; ?>"><?php echo $fc_ar ? esc_html__( 'Uključena', 'fluxiocargo' ) : esc_html__( 'Isključena', 'fluxiocargo' ); ?></span>
		</h3>
		<p class="mt-1 text-sm text-muted-foreground">
			<?php
			if ( $fc_ar ) {
				printf( esc_html__( '%d dana pre isteka automatski pripremamo račun za sledeći mesec – naplaćuje se sačuvana kartica ili dobijate link za plaćanje jednim klikom.', 'fluxiocargo' ), (int) fc_auto_renew_days() );
			} else {
				esc_html_e( 'Pretplata se ne obnavlja sama: pre isteka dobijate podsetnik i plaćate ručno, online.', 'fluxiocargo' );
			}
			?>
			<?php esc_html_e( 'O svakoj promeni dobijate zvaničnu potvrdu mejlom.', 'fluxiocargo' ); ?>
		</p>
		<?php if ( ! empty( $fc_c->auto_renew_changed ) ) : ?>
			<p class="mt-1 text-xs text-muted-foreground"><?php printf( esc_html__( 'Poslednja promena: %s', 'fluxiocargo' ), esc_html( fc_date( $fc_c->auto_renew_changed, 'd.m.Y H:i' ) ) ); ?></p>
		<?php endif; ?>
	</div>
	<?php if ( fc_is_company_owner() ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="shrink-0" <?php echo $fc_ar ? 'data-confirm' : ''; ?>>
			<?php wp_nonce_field( 'fc_auto_renew' ); ?>
			<input type="hidden" name="action" value="fc_auto_renew">
			<input type="hidden" name="auto_renew" value="<?php echo $fc_ar ? 0 : 1; ?>">
			<label class="flex cursor-pointer items-center gap-3">
				<span class="relative inline-block h-7 w-12 rounded-full transition <?php echo $fc_ar ? 'bg-success' : 'bg-slate-300'; ?>"><span class="absolute top-1 h-5 w-5 rounded-full bg-white shadow transition <?php echo $fc_ar ? 'left-6' : 'left-1'; ?>"></span></span>
				<button type="submit" class="<?php echo $fc_ar ? 'fc-btn-outline' : 'fc-btn'; ?>"><?php echo $fc_ar ? esc_html__( 'Isključi automatsku obnovu', 'fluxiocargo' ) : esc_html__( 'Uključi automatsku obnovu', 'fluxiocargo' ); ?></button>
			</label>
		</form>
	<?php else : ?>
		<p class="shrink-0 text-sm text-muted-foreground"><?php esc_html_e( 'Menja vlasnik firme.', 'fluxiocargo' ); ?></p>
	<?php endif; ?>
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
