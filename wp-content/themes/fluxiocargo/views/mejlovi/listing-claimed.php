<?php
/**
 * Mejl vlasniku oglasa: oglas je ekskluzivno preuzet.
 * Promenljive: $app, $row, $company (firma koja je preuzela), $user, $link.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
/* translators: %s: šifra oglasa */
$subject = sprintf( __( 'Vaš oglas %s je preuzet', 'fluxiocargo' ), $row->code );
?>
<p><?php esc_html_e( 'Poštovani,', 'fluxiocargo' ); ?></p>
<p><?php printf( esc_html__( 'Firma %1$s je preuzela vaš oglas %2$s.', 'fluxiocargo' ), '<strong>' . esc_html( $company ? $company->name : '' ) . '</strong>', '<strong>' . esc_html( $row->title ) . '</strong>' ); ?></p>
<p><?php esc_html_e( 'Oglas ostaje vidljiv na berzi, ali je zatvoren - druge firme više ne mogu da se prijave niti da vide vaš kontakt.', 'fluxiocargo' ); ?></p>
<?php if ( $company ) : ?>
	<p>
		<?php echo esc_html( $company->name ); ?><br>
		<?php echo esc_html( trim( $company->address . ', ' . $company->zip . ' ' . $company->city, ', ' ) ); ?><br>
		<?php echo esc_html( $company->phone ); ?> · <?php echo esc_html( $user ? $user->user_email : $company->email ); ?>
	</p>
<?php endif; ?>
<?php if ( $app->message ) : ?>
	<p style="background:#f8fafc;border-left:4px solid #cbd5e1;padding:12px 16px;white-space:pre-line;"><?php echo esc_html( $app->message ); ?></p>
<?php endif; ?>
<p><?php esc_html_e( 'Ako dogovor ne bude postignut, oglas možete ponovo otvoriti iz „Moj nalog > Prijave”.', 'fluxiocargo' ); ?></p>
<?php echo fc_email_button( $link, __( 'Otvori Moj nalog', 'fluxiocargo' ) ); // phpcs:ignore ?>
