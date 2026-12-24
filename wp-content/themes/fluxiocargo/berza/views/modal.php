<?php
/**
 * Prazan modal za detalje oglasa - sadržaj puni assets/js/fluxiocargo.js preko AJAX-a.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
?>
<div id="fc-modal" class="fc-modal" hidden role="dialog" aria-modal="true">
	<div class="fc-modal-box">
		<button type="button" class="absolute right-4 top-4 rounded-full p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700" data-modal-close aria-label="<?php esc_attr_e( 'Zatvori', 'fluxiocargo' ); ?>">
			<?php echo fc_icon( 'x', 'w-6 h-6' ); // phpcs:ignore ?>
		</button>
		<div id="fc-modal-content"></div>
	</div>
</div>
