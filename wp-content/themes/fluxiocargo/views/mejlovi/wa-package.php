<?php
/**
 * Mejl: potvrda aktivacije / produženja WhatsApp paketa obaveštenja.
 * Promenljive: $company, $paket (naziv), $until, $link.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
/* translators: %s: paket */
$subject = sprintf( __( 'WhatsApp obaveštenja aktivna: %s', 'fluxiocargo' ), $paket );
?>
<p><?php printf( esc_html__( 'Poštovani (%s),', 'fluxiocargo' ), esc_html( $company ? $company->name : '' ) ); ?></p>
<p><?php printf( esc_html__( 'Paket %1$s je aktivan i važi do %2$s.', 'fluxiocargo' ), '<strong>' . esc_html( $paket ) . '</strong>', '<strong>' . esc_html( fc_date( $until ) ) . '</strong>' ); ?></p>
<p><?php esc_html_e( 'Proverite broj telefona i rutu (države utovara i istovara, tip vozila) – po njima šaljemo nove utovare.', 'fluxiocargo' ); ?></p>
<?php echo fc_email_button( $link, __( 'Podesi obaveštenja', 'fluxiocargo' ) ); // phpcs:ignore ?>
