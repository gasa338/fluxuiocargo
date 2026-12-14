<?php
/**
 * Mejl: vlasnik firme je dodao novog korisnika. Promenljive: $name, $company, $link.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
$subject = sprintf( __( 'Pristup Transportnoj berzi - %s', 'fluxiocargo' ), $company ? $company->name : '' );
?>
<p><?php printf( esc_html__( 'Poštovani %s,', 'fluxiocargo' ), esc_html( $name ) ); ?></p>
<p><?php printf( esc_html__( 'Firma %s vas je dodala kao korisnika na Transportnoj berzi.', 'fluxiocargo' ), '<strong>' . esc_html( $company ? $company->name : '' ) . '</strong>' ); ?></p>
<p><?php esc_html_e( 'Kliknite na dugme da postavite svoju lozinku. Nakon toga se prijavljujete svojom email adresom.', 'fluxiocargo' ); ?></p>
<?php echo fc_email_button( $link, __( 'Postavi lozinku', 'fluxiocargo' ) ); // phpcs:ignore ?>
