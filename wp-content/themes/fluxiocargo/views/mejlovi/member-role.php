<?php
/**
 * Mejl: promenjena uloga u firmi (administrator naloga / zaposleni).
 * Promenljive: $name, $role (manager|employee), $company, $link.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
$subject = 'manager' === $role
	? sprintf( __( 'Postali ste administrator naloga – %s', 'fluxiocargo' ), $company->name )
	: sprintf( __( 'Promena uloge u firmi %s', 'fluxiocargo' ), $company->name );
?>
<p><?php printf( esc_html__( 'Zdravo %s,', 'fluxiocargo' ), esc_html( $name ) ); ?></p>
<?php if ( 'manager' === $role ) : ?>
	<p><?php printf( esc_html__( 'Vlasnik firme %s vas je postavio za administratora naloga na Transportnoj berzi.', 'fluxiocargo' ), '<strong>' . esc_html( $company->name ) . '</strong>' ); ?></p>
	<p><?php esc_html_e( 'Sada možete da vodite sve oglase firme, prijave na oglase, zaposlene, vozni park i plaćanje pretplate. Podatke firme i uloge menja samo vlasnik.', 'fluxiocargo' ); ?></p>
<?php else : ?>
	<p><?php printf( esc_html__( 'Vaša uloga u firmi %s je promenjena u „Zaposleni”. I dalje objavljujete i vodite svoje oglase.', 'fluxiocargo' ), '<strong>' . esc_html( $company->name ) . '</strong>' ); ?></p>
<?php endif; ?>
<?php echo fc_email_button( $link, __( 'Otvori Moj nalog', 'fluxiocargo' ) ); // phpcs:ignore ?>
