<?php
/**
 * Drugoj strani: ponuda odbijena, posao realizovan ili otkazan (modul poslovi/).
 * Promenljive: $job, $row, $shipper, $carrier, $link.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_status = fc_job_statuses()[ $job->status ] ?? $job->status;
/* translators: 1: broj posla, 2: status */
$subject = sprintf( __( 'Posao #%1$d: %2$s', 'fluxiocargo' ), $job->id, $fc_status );
?>
<p><?php esc_html_e( 'Poštovani,', 'fluxiocargo' ); ?></p>
<p><strong><?php echo esc_html( $row ? $row->title : '' ); ?></strong></p>
<p><?php echo esc_html__( 'Novi status', 'fluxiocargo' ) . ': '; ?><strong><?php echo esc_html( $fc_status ); ?></strong></p>
<?php if ( 'cancelled' === $job->status && $job->cancel_reason ) : ?><p><?php echo esc_html__( 'Razlog', 'fluxiocargo' ) . ': ' . esc_html( $job->cancel_reason ); ?></p><?php endif; ?>
<?php if ( 'cancelled' === $job->status ) : ?><p><?php esc_html_e( 'Oglas je ponovo otvoren na berzi.', 'fluxiocargo' ); ?></p><?php endif; ?>
<?php echo fc_email_button( $link, __( 'Otvori posao', 'fluxiocargo' ) ); // phpcs:ignore ?>
