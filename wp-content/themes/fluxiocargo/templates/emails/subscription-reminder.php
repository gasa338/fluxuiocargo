<?php
/**
 * Mejl: pretplata ističe za X dana (ili danas).
 * Promenljive: $company, $days_left, $until, $grace_until, $renew_url.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
if ( 0 === (int) $days_left ) {
	$subject = __( 'Vaša pretplata ističe danas', 'fluxiocargo' );
} else {
	$subject = sprintf( _n( 'Vaša pretplata ističe za %d dan', 'Vaša pretplata ističe za %d dana', $days_left, 'fluxiocargo' ), $days_left );
}
?>
<p><?php printf( esc_html__( 'Poštovani (%s),', 'fluxiocargo' ), esc_html( $company->name ) ); ?></p>
<p><?php printf( esc_html__( 'Pretplata na Transportnu berzu važi do %s.', 'fluxiocargo' ), '<strong>' . esc_html( fc_date( $until ) ) . '</strong>' ); ?></p>
<p><?php esc_html_e( 'Da biste nesmetano nastavili sa radom, produžite pretplatu online - plaćanje traje manje od minuta i pretplata se automatski produžava.', 'fluxiocargo' ); ?></p>
<?php if ( fc_grace_days() > 0 ) : ?>
	<p style="font-size:13px;color:#64748b;"><?php printf( esc_html__( 'Nakon isteka imate još %1$d dana gratis (do %2$s), nakon čega se pristup berzi blokira do uplate.', 'fluxiocargo' ), (int) fc_grace_days(), esc_html( fc_date( $grace_until ) ) ); ?></p>
<?php endif; ?>
<?php echo fc_email_button( $renew_url, __( 'Produži pretplatu', 'fluxiocargo' ) ); // phpcs:ignore ?>
