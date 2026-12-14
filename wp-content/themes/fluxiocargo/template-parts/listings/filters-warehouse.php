<?php
/**
 * Filteri za skladišta. Args: filters.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
$f = $args['filters'];
?>
<form method="get" class="fc-card mb-6 grid gap-4 md:grid-cols-2 lg:grid-cols-5 lg:items-end">
	<div>
		<label class="fc-label"><?php esc_html_e( 'Država', 'fluxiocargo' ); ?></label>
		<?php fc_country_select( 'country[]', $f['country'], array( 'multiple' => true, 'class' => 'fc-input fc-multiselect' ) ); ?>
	</div>
	<div>
		<label class="fc-label"><?php esc_html_e( 'Grad', 'fluxiocargo' ); ?></label>
		<input type="text" name="city" value="<?php echo esc_attr( $f['city'] ); ?>" class="fc-input">
	</div>
	<div>
		<label class="fc-label"><?php esc_html_e( 'Tip skladišta', 'fluxiocargo' ); ?></label>
		<?php fc_lookup_select( 'warehouse_type', 'type[]', $f['type'], array( 'multiple' => true, 'class' => 'fc-input fc-multiselect' ) ); ?>
	</div>
	<div>
		<label class="fc-label"><?php esc_html_e( 'Površina min. (m²)', 'fluxiocargo' ); ?></label>
		<input type="number" min="0" name="size_min" value="<?php echo esc_attr( $f['size_min'] ); ?>" class="fc-input">
	</div>
	<div class="flex gap-2">
		<button class="fc-btn" type="submit"><?php esc_html_e( 'Traži', 'fluxiocargo' ); ?></button>
		<a class="fc-btn-outline" href="<?php echo esc_url( get_permalink() ); ?>"><?php esc_html_e( 'Poništi', 'fluxiocargo' ); ?></a>
	</div>
</form>
