<?php
/**
 * Mejl: potvrda uplate / produžena pretplata. Promenljive: $company, $from, $until.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
$subject = __( 'Pretplata je produžena - hvala!', 'fluxiocargo' );
?>
<p><?php printf( esc_html__( 'Poštovani (%s),', 'fluxiocargo' ), esc_html( $company->name ) ); ?></p>
<p><?php esc_html_e( 'Uplata je evidentirana i pretplata je produžena.', 'fluxiocargo' ); ?></p>
<p><?php printf( esc_html__( 'Period: %1$s – %2$s', 'fluxiocargo' ), '<strong>' . esc_html( fc_date( $from ) ) . '</strong>', '<strong>' . esc_html( fc_date( $until ) ) . '</strong>' ); ?></p>
<?php echo fc_email_button( fc_page_url( 'loads' ), __( 'Idi na berzu', 'fluxiocargo' ) ); // phpcs:ignore ?>
