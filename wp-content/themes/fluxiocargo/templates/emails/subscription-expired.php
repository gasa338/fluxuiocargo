<?php
/**
 * Mejl: gratis period je prošao, nalog je blokiran do uplate.
 * Promenljive: $company, $until, $renew_url.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
$subject = __( 'Pristup berzi je obustavljen', 'fluxiocargo' );
?>
<p><?php printf( esc_html__( 'Poštovani (%s),', 'fluxiocargo' ), esc_html( $company->name ) ); ?></p>
<p><?php esc_html_e( 'Gratis period nakon isteka pretplate je završen i pristup detaljima oglasa i objavi novih oglasa je obustavljen.', 'fluxiocargo' ); ?></p>
<p><?php esc_html_e( 'Vaši podaci i oglasi su sačuvani. Čim izvršite uplatu, nalog se automatski aktivira.', 'fluxiocargo' ); ?></p>
<?php echo fc_email_button( $renew_url, __( 'Aktiviraj ponovo', 'fluxiocargo' ) ); // phpcs:ignore ?>
