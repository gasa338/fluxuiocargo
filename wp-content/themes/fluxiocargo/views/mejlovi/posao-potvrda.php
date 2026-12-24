<?php
/**
 * Nalogodavcu: prevoznik je potvrdio prevoz – posao je rezervisan (modul poslovi/).
 * Promenljive: $job, $row, $shipper, $carrier, $link.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/* translators: %s: broj naloga */
$subject = sprintf( __( 'Prevoz potvrđen – nalog %s', 'fluxiocargo' ), $job->order_no );
?>
<p><?php esc_html_e( 'Poštovani,', 'fluxiocargo' ); ?></p>
<p><?php echo esc_html( sprintf( /* translators: %s: prevoznik */ __( '%s je potvrdio prevoz. Posao je rezervisan.', 'fluxiocargo' ), $carrier ? $carrier->name : '' ) ); ?></p>
<p>
	<?php echo esc_html__( 'Kamion', 'fluxiocargo' ) . ': ' . esc_html( trim( ( $job->confirm['kamion'] ?? '' ) . ' / ' . ( $job->confirm['prikolica'] ?? '' ), ' /' ) ); ?><br>
	<?php echo esc_html__( 'Vozač', 'fluxiocargo' ) . ': ' . esc_html( trim( ( $job->confirm['vozac'] ?? '' ) . ', ' . ( $job->confirm['telefon'] ?? '' ), ', ' ) ); ?><br>
	<?php if ( ! empty( $job->confirm['dolazak'] ) ) : ?><?php echo esc_html__( 'Dolazak na utovar', 'fluxiocargo' ) . ': ' . esc_html( $job->confirm['dolazak'] ); ?><?php endif; ?>
</p>
<?php echo fc_email_button( $link, __( 'Otvori posao', 'fluxiocargo' ) ); // phpcs:ignore ?>
