<?php
/**
 * Zajednička podešavanja oglasa na dnu svake forme (utovar, kamion, skladište, usluga).
 * Args: row (null = novi oglas).
 *
 *  - "Dozvoli ekskluzivno preuzimanje" - prikazuje se samo ako je preuzimanje uključeno na berzi.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

if ( 'off' === fc_claims_mode() ) {
	echo '<input type="hidden" name="allow_claim" value="1">';
	return;
}
$fc_row   = $args['row'] ?? null;
$fc_allow = fc_old( 'allow_claim', $fc_row && isset( $fc_row->allow_claim ) ? $fc_row->allow_claim : 1 );
?>
<fieldset class="fc-fieldset">
	<legend class="flex items-center gap-2 fc-legend"><?php esc_html_e( 'Prijave na oglas', 'fluxiocargo' ); ?> <?php echo fc_pomoc( 'preuzimanje' ); // phpcs:ignore ?></legend>
	<input type="hidden" name="allow_claim" value="0">
	<label class="flex items-start gap-3 text-sm">
		<input type="checkbox" name="allow_claim" value="1" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-primary" <?php checked( (string) $fc_allow, '1' ); ?>>
		<span>
			<strong><?php esc_html_e( 'Dozvoli ekskluzivno preuzimanje', 'fluxiocargo' ); ?></strong><br>
			<span class="text-slate-500"><?php esc_html_e( 'Prva firma koja klikne „Preuzmi” dobija oglas - on ostaje vidljiv, ali ostali više ne mogu da se prijave niti da vide vaš kontakt. Oglas možete ponovo otvoriti u svakom trenutku.', 'fluxiocargo' ); ?></span>
		</span>
	</label>
</fieldset>
