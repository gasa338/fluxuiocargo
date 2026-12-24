<?php
/**
 * Mejl: ZVANIČNA POTVRDA promene automatske obnove pretplate (šalje se pri svakoj promeni).
 * Promenljive: $company, $on (bool), $until (Y-m-d), $days, $by (ko je promenio), $when, $link.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
$subject = $on
	? __( 'Potvrda: automatska obnova pretplate je UKLJUČENA', 'fluxiocargo' )
	: __( 'Potvrda: automatska obnova pretplate je ISKLJUČENA', 'fluxiocargo' );
?>
<p><?php printf( esc_html__( 'Poštovani (%s),', 'fluxiocargo' ), esc_html( $company->name ) ); ?></p>
<p><?php esc_html_e( 'Ovim putem vas zvanično obaveštavamo o promeni podešavanja pretplate na Transportnoj berzi:', 'fluxiocargo' ); ?></p>
<table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse;margin:16px 0;font-size:14px;">
	<tr><td style="padding:8px 12px;border:1px solid #E6E8F2;background:#FAFAFA;width:45%;"><?php esc_html_e( 'Automatska obnova', 'fluxiocargo' ); ?></td><td style="padding:8px 12px;border:1px solid #E6E8F2;"><strong style="color:<?php echo $on ? '#15803D' : '#DC2626'; ?>"><?php echo $on ? esc_html__( 'UKLJUČENA', 'fluxiocargo' ) : esc_html__( 'ISKLJUČENA', 'fluxiocargo' ); ?></strong></td></tr>
	<tr><td style="padding:8px 12px;border:1px solid #E6E8F2;background:#FAFAFA;"><?php esc_html_e( 'Pretplata važi do', 'fluxiocargo' ); ?></td><td style="padding:8px 12px;border:1px solid #E6E8F2;"><strong><?php echo esc_html( $until ? fc_date( $until ) : '—' ); ?></strong></td></tr>
	<tr><td style="padding:8px 12px;border:1px solid #E6E8F2;background:#FAFAFA;"><?php esc_html_e( 'Promenu izvršio', 'fluxiocargo' ); ?></td><td style="padding:8px 12px;border:1px solid #E6E8F2;"><?php echo esc_html( $by ); ?>, <?php echo esc_html( fc_date( $when, 'd.m.Y H:i' ) ); ?></td></tr>
</table>
<?php if ( $on ) : ?>
	<p><?php printf( esc_html__( 'Šta to znači: %d dana pre isteka pretplate automatski se pravi račun za sledeći mesec. Ako je za plaćanje sačuvana kartica, naplata se vrši automatski; u suprotnom dobijate mejl sa linkom za plaćanje jednim klikom. Pretplata se nastavlja na postojeći datum – ne gubite nijedan dan.', 'fluxiocargo' ), (int) $days ); ?></p>
	<p><?php esc_html_e( 'Automatsku obnovu možete isključiti u svakom trenutku u „Moj nalog → Pretplata”, najkasnije pre izrade računa.', 'fluxiocargo' ); ?></p>
<?php else : ?>
	<p><?php esc_html_e( 'Šta to znači: pretplata se NEĆE sama obnoviti. Pre isteka dobićete podsetnik mejlom, a produženje plaćate ručno, online. Ako uplata ne stigne, nalog radi još 2 dana (gratis period), a zatim se pristup berzi obustavlja do uplate.', 'fluxiocargo' ); ?></p>
<?php endif; ?>
<p style="font-size:13px;color:#5B5D7A;"><?php esc_html_e( 'Ako ovu promenu niste vi napravili, odmah nam se javite odgovorom na ovaj mejl.', 'fluxiocargo' ); ?></p>
<?php echo fc_email_button( $link, __( 'Pogledaj pretplatu', 'fluxiocargo' ) ); // phpcs:ignore ?>
