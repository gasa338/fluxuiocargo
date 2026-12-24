<?php
/**
 * Prevozniku: nalogodavac je poslao (ili ispravio) nalog za prevoz (modul poslovi/).
 * Promenljive: $job, $row, $shipper, $carrier, $link.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/* translators: %s: broj naloga */
$subject = sprintf( __( 'Nalog za prevoz %s', 'fluxiocargo' ), $job->order_no );
?>
<p><?php esc_html_e( 'Poštovani,', 'fluxiocargo' ); ?></p>
<p><?php echo esc_html( sprintf( /* translators: 1: firma, 2: broj naloga */ __( '%1$s vam je poslao nalog za prevoz %2$s.', 'fluxiocargo' ), $shipper ? $shipper->name : '', $job->order_no ) ); ?></p>
<p>
	<?php echo esc_html__( 'Utovar', 'fluxiocargo' ) . ': ' . esc_html( ( $job->order['utovar_adresa'] ?? '' ) . ' · ' . fc_date( $job->order['utovar_datum'] ?? '' ) ); ?><br>
	<?php echo esc_html__( 'Istovar', 'fluxiocargo' ) . ': ' . esc_html( $job->order['istovar_adresa'] ?? '' ); ?><br>
	<?php echo esc_html__( 'Cena', 'fluxiocargo' ) . ': ' . esc_html( ( $job->order['cena'] ?? '' ) . ' ' . ( $job->order['valuta'] ?? '' ) ); ?>
</p>
<p><?php esc_html_e( 'Proverite uslove i potvrdite prevoz podacima o vozilu i vozaču – tek tada je posao rezervisan.', 'fluxiocargo' ); ?></p>
<?php echo fc_email_button( $link, __( 'Pregledaj i potvrdi', 'fluxiocargo' ) ); // phpcs:ignore ?>
