<?php
/**
 * Mejl: pretplata je istekla, traje gratis period.
 * Promenljive: $company, $days_left (negativan), $until, $grace_until, $renew_url.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
$subject = __( 'Pretplata je istekla - nalog radi još kratko', 'fluxiocargo' );
?>
<p><?php printf( esc_html__( 'Poštovani (%s),', 'fluxiocargo' ), esc_html( $company->name ) ); ?></p>
<p><?php printf( esc_html__( 'Vaša pretplata je istekla %s.', 'fluxiocargo' ), '<strong>' . esc_html( fc_date( $until ) ) . '</strong>' ); ?></p>
<p><?php printf( esc_html__( 'Do %s nalog i dalje radi bez ograničenja (gratis period). Ako uplata ne bude izvršena do tada, pristup berzi će biti blokiran.', 'fluxiocargo' ), '<strong>' . esc_html( fc_date( $grace_until ) ) . '</strong>' ); ?></p>
<p><?php esc_html_e( 'Uplata u gratis periodu se računa od datuma isteka - ne gubite nijedan dan.', 'fluxiocargo' ); ?></p>
<?php echo fc_email_button( $renew_url, __( 'Plati sada', 'fluxiocargo' ) ); // phpcs:ignore ?>
