<?php
/**
 * Traka generalnog promo perioda (vrh zaglavlja) – blok "fc_promo_traka" u patterns/zaglavlje.php.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

if ( ! fc_general_promo_message() ) {
	return;
}
?>
<div class="bg-accent text-center text-sm font-semibold text-secondary"><div class="fc-container py-2"><?php echo esc_html( fc_general_promo_message() ); ?></div></div>
