<?php
/**
 * Upozorenje o pretplati (na vrhu "Moj nalog" i stranica berze) - prikazuje se
 * kad pretplata ističe za <= 7 dana, kad je u gratis periodu ili je istekla.
 * Iznad toga, dok traje generalni promo period, prikazuje se promo baner (svima).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

// Generalni promo period - baner za sve (i goste).
$fc_promo_msg = fc_general_promo_message();
if ( $fc_promo_msg ) :
	?>
	<div class="fc-alert items-center justify-between border-fuchsia-200 bg-fuchsia-50 text-fuchsia-800">
		<span><strong>★</strong> <?php echo esc_html( $fc_promo_msg ); ?></span>
		<?php if ( ! is_user_logged_in() ) : ?>
			<a class="fc-btn fc-btn-sm shrink-0" href="<?php echo esc_url( fc_page_url( 'register' ) ); ?>"><?php esc_html_e( 'Registruj se besplatno', 'fluxiocargo' ); ?></a>
		<?php endif; ?>
	</div>
	<?php
endif;

$fc_company = is_user_logged_in() ? fc_current_company() : null;
if ( ! $fc_company ) {
	return;
}
$fc_status = fc_subscription_status( $fc_company );
$fc_days   = fc_subscription_days_left( $fc_company );

if ( 'grace' === $fc_status ) {
	$fc_type = 'error';
	/* translators: %s: datum */
	$fc_msg = sprintf( __( 'Pretplata je istekla. Nalog radi još do %s (gratis period) - nakon toga pristup se blokira.', 'fluxiocargo' ), fc_date( fc_grace_until( $fc_company ) ) );
} elseif ( 'expired' === $fc_status ) {
	$fc_type = 'error';
	$fc_msg  = __( 'Pretplata je istekla. Detalji oglasa i objava novih oglasa nisu dostupni dok ne produžite pretplatu.', 'fluxiocargo' );
} elseif ( null !== $fc_days && $fc_days <= 7 ) {
	$fc_type = 'info';
	/* translators: 1: broj dana 2: datum */
	$fc_msg = sprintf( __( 'Pretplata ističe za %1$d dana (%2$s).', 'fluxiocargo' ), $fc_days, fc_date( fc_subscription_until( $fc_company ) ) );
} else {
	return;
}
?>
<div class="fc-alert fc-alert-<?php echo esc_attr( $fc_type ); ?> items-center justify-between">
	<span><?php echo esc_html( $fc_msg ); ?></span>
	<a class="fc-btn fc-btn-sm shrink-0" href="<?php echo esc_url( fc_renew_url() ); ?>"><?php esc_html_e( 'Plati pretplatu', 'fluxiocargo' ); ?></a>
</div>
