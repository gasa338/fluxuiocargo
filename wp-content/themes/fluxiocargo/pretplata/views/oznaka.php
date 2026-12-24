<?php
/**
 * Mala oznaka statusa pretplate u gornjoj traci (samo za ulogovane članove).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_company = is_user_logged_in() ? fc_current_company() : null;
if ( ! $fc_company ) {
	return;
}
$fc_status = fc_subscription_status( $fc_company );
$fc_days   = fc_subscription_days_left( $fc_company );
$fc_colors = array(
	'active'  => 'bg-success',
	'trial'   => 'bg-sky-500',
	'promo'   => 'bg-fuchsia-500',
	'grace'   => 'bg-amber-500',
	'expired' => 'bg-red-500',
);
?>
<a href="<?php echo esc_url( fc_dashboard_url( 'billing' ) ); ?>" class="flex items-center gap-2 hover:text-white">
	<span class="h-2 w-2 rounded-full <?php echo esc_attr( $fc_colors[ $fc_status ] ?? 'bg-slate-400' ); ?>"></span>
	<span class="hidden sm:inline"><?php echo esc_html( $fc_company->name ); ?> ·</span>
	<?php echo esc_html( fc_subscription_status_label( $fc_status ) ); ?>
	<?php if ( in_array( $fc_status, array( 'active', 'trial', 'promo' ), true ) && null !== $fc_days && $fc_days <= 7 ) : ?>
		<span class="font-semibold text-white">(<?php printf( esc_html( _n( 'još %d dan', 'još %d dana', $fc_days, 'fluxiocargo' ) ), (int) $fc_days ); ?>)</span>
	<?php endif; ?>
</a>
