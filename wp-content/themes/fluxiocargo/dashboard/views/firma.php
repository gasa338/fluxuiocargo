<?php
/**
 * "Moj nalog" > Firma: podaci firme. Vlasnik menja, zaposleni samo vidi.
 * Tip naloga i PIB menja samo administrator sajta (Berza > Firme).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_c     = fc_current_company();
$fc_owner = fc_is_company_owner();
if ( ! $fc_c ) {
	return;
}
$fc_ro    = $fc_owner ? '' : ' disabled';
$fc_types = fc_company_types();

$fc_fields = array(
	'name'       => array( __( 'Naziv', 'fluxiocargo' ), 'text', true ),
	'reg_number' => array( __( 'Matični broj', 'fluxiocargo' ), 'text', false ),
	'address'    => array( __( 'Adresa', 'fluxiocargo' ), 'text', false ),
	'city'       => array( __( 'Grad', 'fluxiocargo' ), 'text', true ),
	'zip'        => array( __( 'Poštanski broj', 'fluxiocargo' ), 'text', false ),
	'phone'      => array( __( 'Telefon', 'fluxiocargo' ), 'text', false ),
	'email'      => array( 'Email', 'email', false ),
	'website'    => array( __( 'Web sajt', 'fluxiocargo' ), 'url', false ),
);
?>
<h2 class="flex items-center gap-2 mb-4 text-2xl"><?php esc_html_e( 'Podaci o firmi', 'fluxiocargo' ); ?> <?php echo fc_pomoc( 'firma-podaci' ); // phpcs:ignore ?></h2>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fc-card space-y-4">
	<?php wp_nonce_field( 'fc_save_company' ); ?>
	<input type="hidden" name="action" value="fc_save_company">
	<div class="grid gap-4 md:grid-cols-2">
		<div><label class="fc-label"><?php esc_html_e( 'Tip naloga', 'fluxiocargo' ); ?></label><input class="fc-input bg-slate-50" value="<?php echo esc_attr( $fc_types[ $fc_c->type ] ?? '' ); ?>" disabled></div>
		<div><label class="fc-label">PIB</label><input class="fc-input bg-slate-50" value="<?php echo esc_attr( $fc_c->tax_id ); ?>" disabled></div>
		<?php foreach ( $fc_fields as $fc_key => $fc_f ) : ?>
			<div>
				<label class="fc-label <?php echo $fc_f[2] ? 'fc-required' : ''; ?>"><?php echo esc_html( $fc_f[0] ); ?></label>
				<input class="fc-input" type="<?php echo esc_attr( $fc_f[1] ); ?>" name="<?php echo esc_attr( $fc_key ); ?>" value="<?php echo esc_attr( (string) $fc_c->$fc_key ); ?>"<?php echo $fc_f[2] ? ' required' : ''; ?><?php echo esc_attr( $fc_ro ); ?>>
			</div>
		<?php endforeach; ?>
		<div><label class="fc-label"><?php esc_html_e( 'Država', 'fluxiocargo' ); ?></label><?php fc_country_select( 'country', $fc_c->country, array( 'disabled' => ! $fc_owner ) ); ?></div>
		<div class="md:col-span-2"><label class="fc-label"><?php esc_html_e( 'O firmi', 'fluxiocargo' ); ?></label><textarea class="fc-input" name="description" rows="4"<?php echo esc_attr( $fc_ro ); ?>><?php echo esc_textarea( (string) $fc_c->description ); ?></textarea></div>
	</div>
	<?php if ( $fc_owner ) : ?>
		<button class="fc-btn" type="submit"><?php esc_html_e( 'Sačuvaj', 'fluxiocargo' ); ?></button>
	<?php else : ?>
		<p class="fc-help"><?php esc_html_e( 'Podatke firme može menjati samo administrator firme.', 'fluxiocargo' ); ?></p>
	<?php endif; ?>
</form>
