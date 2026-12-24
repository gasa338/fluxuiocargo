<?php
/**
 * Mejl administratoru: nova registracija. Promenljive: $company, $user.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
$subject = sprintf( __( 'Nova registracija: %s', 'fluxiocargo' ), $company ? $company->name : '' );
$types   = fc_company_types();
?>
<p><?php esc_html_e( 'Nova firma se registrovala na berzi:', 'fluxiocargo' ); ?></p>
<table cellpadding="6" style="border-collapse:collapse;font-size:14px;">
	<tr><td><strong><?php esc_html_e( 'Naziv', 'fluxiocargo' ); ?></strong></td><td><?php echo esc_html( $company->name ); ?></td></tr>
	<tr><td><strong><?php esc_html_e( 'Tip', 'fluxiocargo' ); ?></strong></td><td><?php echo esc_html( $types[ $company->type ] ?? $company->type ); ?></td></tr>
	<tr><td><strong>PIB</strong></td><td><?php echo esc_html( $company->tax_id ); ?></td></tr>
	<tr><td><strong><?php esc_html_e( 'Grad', 'fluxiocargo' ); ?></strong></td><td><?php echo esc_html( $company->city . ', ' . fc_country_name( $company->country ) ); ?></td></tr>
	<tr><td><strong><?php esc_html_e( 'Kontakt', 'fluxiocargo' ); ?></strong></td><td><?php echo esc_html( $user ? $user->display_name . ' - ' . $user->user_email : '' ); ?></td></tr>
	<tr><td><strong><?php esc_html_e( 'Telefon', 'fluxiocargo' ); ?></strong></td><td><?php echo esc_html( $company->phone ); ?></td></tr>
</table>
<?php echo fc_email_button( admin_url( 'admin.php?page=fc-companies&edit=' . $company->id ), __( 'Otvori u administraciji', 'fluxiocargo' ) ); // phpcs:ignore ?>
