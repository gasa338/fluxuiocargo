<?php
/**
 * Mejl: automatska obnova – račun za sledeći mesec i link za plaćanje (kad naplata nije izvršena automatski).
 * Promenljive: $company, $until, $order (WC_Order|null), $pay_url, $grace.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
/* translators: %s: datum */
$subject = sprintf( __( 'Obnova pretplate – plaćanje do %s', 'fluxiocargo' ), fc_date( $until ) );
?>
<p><?php printf( esc_html__( 'Poštovani (%s),', 'fluxiocargo' ), esc_html( $company->name ) ); ?></p>
<p><?php printf( esc_html__( 'Uključena vam je automatska obnova pretplate. Pretplata važi do %s, pa smo pripremili račun za sledeći mesec.', 'fluxiocargo' ), '<strong>' . esc_html( fc_date( $until ) ) . '</strong>' ); ?></p>
<?php if ( $order ) : ?>
	<p><?php printf( esc_html__( 'Porudžbina #%1$s, iznos: %2$s', 'fluxiocargo' ), esc_html( $order->get_order_number() ), '<strong>' . wp_kses_post( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ) . '</strong>' ); ?></p>
<?php endif; ?>
<p><?php esc_html_e( 'Plaćanje traje manje od minuta, a nova pretplata se nastavlja na postojeći datum.', 'fluxiocargo' ); ?></p>
<?php echo fc_email_button( $pay_url, __( 'Plati obnovu', 'fluxiocargo' ) ); // phpcs:ignore ?>
<p style="font-size:13px;color:#5B5D7A;"><?php printf( esc_html__( 'Ako uplata ne stigne, nalog radi još do %s (gratis period), a zatim se pristup obustavlja do uplate. Automatsku obnovu isključujete u „Moj nalog → Pretplata”.', 'fluxiocargo' ), esc_html( fc_date( $grace ) ) ); ?></p>
