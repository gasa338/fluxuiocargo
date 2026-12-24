<?php
/**
 * Obema stranama: teret je dodeljen prevozniku – nastao je posao (modul poslovi/).
 * Promenljive: $job, $row, $shipper, $carrier, $za (ID firme primaoca), $link.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_nalogodavac = (int) $za === (int) $job->shipper_company_id;
/* translators: %s: šifra oglasa */
$subject = sprintf( __( 'Posao za oglas %s je dodeljen', 'fluxiocargo' ), $row ? $row->code : '' );
?>
<p><?php esc_html_e( 'Poštovani,', 'fluxiocargo' ); ?></p>
<p><strong><?php echo esc_html( $row ? $row->title : '' ); ?></strong></p>
<p><?php echo esc_html( sprintf( /* translators: 1: nalogodavac, 2: prevoznik */ __( 'Nalogodavac: %1$s · Prevoznik: %2$s', 'fluxiocargo' ), $shipper ? $shipper->name : '', $carrier ? $carrier->name : '' ) ); ?></p>
<p><?php echo $fc_nalogodavac ? esc_html__( 'Sledeći korak je vaš: proverite i pošaljite nalog za prevoz – polja su već popunjena iz oglasa.', 'fluxiocargo' ) : esc_html__( 'Teret je rezervisan za vas. Nalogodavac sledeće šalje nalog za prevoz, a vi ga potvrđujete podacima o vozilu i vozaču.', 'fluxiocargo' ); ?></p>
<?php echo fc_email_button( $link, __( 'Otvori posao', 'fluxiocargo' ) ); // phpcs:ignore ?>
