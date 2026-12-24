<?php
/**
 * Prevozniku: nalogodavac mu nudi teret (modul poslovi/).
 * Promenljive: $job, $row, $shipper, $carrier, $link.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/* translators: %s: naziv nalogodavca */
$subject = sprintf( __( '%s vam nudi teret', 'fluxiocargo' ), $shipper ? $shipper->name : '' );
?>
<p><?php esc_html_e( 'Poštovani,', 'fluxiocargo' ); ?></p>
<p><?php echo esc_html( sprintf( /* translators: %s: naziv firme */ __( 'Firma %s vam direktno nudi teret preko berze:', 'fluxiocargo' ), $shipper ? $shipper->name : '' ) ); ?></p>
<p><strong><?php echo esc_html( $row ? $row->title : '' ); ?></strong><?php echo $row && ! empty( $row->from_date ) ? '<br>' . esc_html__( 'Utovar', 'fluxiocargo' ) . ': ' . esc_html( fc_date( $row->from_date ) ) : ''; ?><?php echo (float) $job->price ? '<br>' . esc_html__( 'Cena', 'fluxiocargo' ) . ': ' . esc_html( fc_format_num( $job->price ) . ' ' . $job->currency ) : ''; ?></p>
<?php if ( $job->message ) : ?><p><em><?php echo esc_html( $job->message ); ?></em></p><?php endif; ?>
<p><?php esc_html_e( 'Ponuda može biti upućena i drugim prevoznicima – posao dobija prvi koji prihvati.', 'fluxiocargo' ); ?></p>
<?php echo fc_email_button( $link, __( 'Pogledaj i odgovori', 'fluxiocargo' ) ); // phpcs:ignore ?>
