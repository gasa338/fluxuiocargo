<?php
/**
 * Mejl: link za aktivaciju naloga. Promenljive: $name, $link.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
$subject = sprintf( __( 'Potvrdite nalog | %s', 'fluxiocargo' ), get_bloginfo( 'name' ) );
?>
<p><?php printf( esc_html__( 'Poštovani %s,', 'fluxiocargo' ), esc_html( $name ) ); ?></p>
<p><?php esc_html_e( 'Hvala što ste se registrovali na Transportnoj berzi. Kliknite na dugme ispod da potvrdite email adresu i aktivirate nalog.', 'fluxiocargo' ); ?></p>
<?php echo fc_email_button( $link, __( 'Aktiviraj nalog', 'fluxiocargo' ) ); // phpcs:ignore ?>
<p style="font-size:13px;color:#64748b;"><?php esc_html_e( 'Ako dugme ne radi, kopirajte ovaj link u pregledač:', 'fluxiocargo' ); ?><br><?php echo esc_html( $link ); ?></p>
