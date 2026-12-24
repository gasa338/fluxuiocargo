<?php
/**
 * Mejl: dobrodošlica nakon aktivacije. Promenljive: $company.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
$subject     = sprintf( __( 'Dobro došli na %s', 'fluxiocargo' ), get_bloginfo( 'name' ) );
$fc_until    = $company ? fc_date( fc_subscription_until( $company ) ) : '';
?>
<p><?php esc_html_e( 'Vaš nalog je aktiviran!', 'fluxiocargo' ); ?></p>
<p><?php esc_html_e( 'Sada možete da objavljujete utovare, slobodne kamione i skladišta i da vidite kontakt podatke svih oglašivača.', 'fluxiocargo' ); ?></p>
<?php if ( $fc_until ) : ?>
	<p><?php printf( esc_html__( 'Vaš nalog je aktivan do %s.', 'fluxiocargo' ), '<strong>' . esc_html( $fc_until ) . '</strong>' ); ?></p>
<?php endif; ?>
<?php echo fc_email_button( fc_page_url( 'dashboard' ), __( 'Otvori moj nalog', 'fluxiocargo' ) ); // phpcs:ignore ?>
