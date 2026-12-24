<?php
/**
 * Mejl vlasniku oglasa: nova prijava na oglas.
 * Promenljive: $app (prijava), $row (oglas), $company (firma koja se prijavila), $user, $link.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
/* translators: %s: šifra oglasa */
$subject = sprintf( __( 'Nova prijava na vaš oglas %s', 'fluxiocargo' ), $row->code );
?>
<p><?php esc_html_e( 'Poštovani,', 'fluxiocargo' ); ?></p>
<p><?php printf( esc_html__( 'Firma %1$s se prijavila na vaš oglas %2$s.', 'fluxiocargo' ), '<strong>' . esc_html( $company ? $company->name : '' ) . '</strong>', '<strong>' . esc_html( $row->title ) . '</strong>' ); ?></p>
<?php if ( (float) $app->price ) : ?>
	<p><?php printf( esc_html__( 'Ponuđena cena: %s', 'fluxiocargo' ), '<strong>' . esc_html( fc_format_num( $app->price ) . ' ' . $app->currency ) . '</strong>' ); ?></p>
<?php endif; ?>
<?php if ( $app->message ) : ?>
	<p style="background:#f8fafc;border-left:4px solid #cbd5e1;padding:12px 16px;white-space:pre-line;"><?php echo esc_html( $app->message ); ?></p>
<?php endif; ?>
<?php if ( $user ) : ?>
	<p><?php printf( esc_html__( 'Kontakt: %1$s, %2$s', 'fluxiocargo' ), esc_html( $user->display_name ), esc_html( $user->user_email ) ); ?></p>
<?php endif; ?>
<p><?php esc_html_e( 'Prijavu možete prihvatiti ili odbiti na stranici „Prijave”. Prihvatanjem se oglas zatvara za ostale.', 'fluxiocargo' ); ?></p>
<?php echo fc_email_button( $link, __( 'Pogledaj prijave', 'fluxiocargo' ) ); // phpcs:ignore ?>
