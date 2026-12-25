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

// Polja forme su meta polja firme iz cpt/firma.php (grupa "Podaci firme"); tip naloga i PIB menja samo administrator sajta.
$fc_polja = array_filter(
	fc_firma_polja(),
	function ( $polje, $kljuc ) {
		return __( 'Podaci firme', 'fluxiocargo' ) === ( $polje['grupa'] ?? '' ) && ! in_array( $kljuc, array( '_fc_type', '_fc_tax_id' ), true );
	},
	ARRAY_FILTER_USE_BOTH
);
?>
<h2 class="mb-4 flex items-center gap-2 text-2xl"><?php esc_html_e( 'Podaci o firmi', 'fluxiocargo' ); ?> <?php echo fc_pomoc( 'firma-podaci' ); // phpcs:ignore ?></h2>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fc-card space-y-4">
	<?php wp_nonce_field( 'fc_save_company' ); ?>
	<input type="hidden" name="action" value="fc_save_company">
	<fieldset class="fc-meta-red"<?php echo esc_attr( $fc_ro ); ?>>
		<div class="fc-meta-polje"><label class="fc-meta-oznaka"><?php esc_html_e( 'Tip naloga', 'fluxiocargo' ); ?></label><input class="fc-meta-unos" value="<?php echo esc_attr( $fc_types[ $fc_c->type ] ?? '' ); ?>" disabled></div>
		<div class="fc-meta-polje"><label class="fc-meta-oznaka">PIB</label><input class="fc-meta-unos" value="<?php echo esc_attr( $fc_c->tax_id ); ?>" disabled></div>
		<div class="fc-meta-polje"><label class="fc-meta-oznaka" for="fc-firma-naziv"><?php esc_html_e( 'Naziv', 'fluxiocargo' ); ?></label><input class="fc-meta-unos" id="fc-firma-naziv" name="fc_meta[name]" value="<?php echo esc_attr( $fc_c->name ); ?>" required></div>
		<?php
		foreach ( $fc_polja as $fc_kljuc => $fc_polje ) {
			fc_meta_polje_html( $fc_kljuc, $fc_polje, $fc_c->{substr( $fc_kljuc, 4 )} );
		}
		?>
		<div class="fc-meta-polje fc-meta-polje-siroko"><label class="fc-meta-oznaka" for="fc-firma-opis"><?php esc_html_e( 'O firmi', 'fluxiocargo' ); ?></label><textarea class="fc-meta-unos" id="fc-firma-opis" name="fc_meta[description]" rows="4"><?php echo esc_textarea( (string) $fc_c->description ); ?></textarea></div>
	</fieldset>
	<?php if ( $fc_owner ) : ?>
		<button class="fc-btn" type="submit"><?php esc_html_e( 'Sačuvaj', 'fluxiocargo' ); ?></button>
	<?php else : ?>
		<p class="fc-help"><?php esc_html_e( 'Podatke firme može menjati samo vlasnik firme.', 'fluxiocargo' ); ?></p>
	<?php endif; ?>
</form>
