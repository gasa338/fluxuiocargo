<?php
/**
 * Mejl pratiocu: firma koju prati objavila je novi oglas.
 * Promenljive: $name, $company, $row, $kind (podaci o vrsti), $link.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
/* translators: 1: firma 2: vrsta oglasa */
$subject = sprintf( __( '%1$s je objavila novi oglas: %2$s', 'fluxiocargo' ), $company->name, $row ? $row->title : '' );
?>
<p><?php printf( esc_html__( 'Zdravo %s,', 'fluxiocargo' ), esc_html( $name ) ); ?></p>
<p><?php printf( esc_html__( 'Firma %s, koju pratite, upravo je objavila novi oglas:', 'fluxiocargo' ), '<strong>' . esc_html( $company->name ) . '</strong>' ); ?></p>
<?php if ( $row ) : ?>
	<p style="background:#ECEFFF;border-left:4px solid #4262FF;padding:12px 16px;"><strong><?php echo esc_html( $row->title ); ?></strong><br><?php echo esc_html( $kind['label'] ?? '' ); ?> · <?php echo esc_html( $row->code ); ?></p>
<?php endif; ?>
<?php echo fc_email_button( $link, __( 'Pogledaj oglas', 'fluxiocargo' ) ); // phpcs:ignore ?>
<p style="font-size:12px;color:#5B5D7A;"><?php esc_html_e( 'Praćenje isključujete na profilu firme ili u Moj nalog → Praćenje.', 'fluxiocargo' ); ?></p>
