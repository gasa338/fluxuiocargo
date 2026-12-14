<?php
/**
 * Filteri za slobodne kamione. Args: filters.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
$f       = $args['filters'];
$fc_open = array_filter( array( $f['from'], $f['to'], $f['from_city'], $f['to_city'], $f['vehicle'], $f['trailer'], $f['weight_min'], $f['date'] ) );
?>
<details class="fc-card mb-6 p-0" <?php echo $fc_open ? 'open' : ''; ?>>
	<summary class="flex cursor-pointer items-center gap-2 px-6 py-4 font-semibold text-secondary">
		<?php echo fc_icon( 'filter', 'w-5 h-5' ); // phpcs:ignore ?> <?php esc_html_e( 'Filter pretrage', 'fluxiocargo' ); ?>
	</summary>
	<form method="get" class="grid gap-4 border-t border-slate-100 px-6 py-5 md:grid-cols-2 lg:grid-cols-4">
		<div>
			<label class="fc-label"><?php esc_html_e( 'Slobodan u (država)', 'fluxiocargo' ); ?></label>
			<?php fc_country_select( 'from[]', $f['from'], array( 'multiple' => true, 'class' => 'fc-input fc-multiselect' ) ); ?>
			<input type="text" name="from_city" value="<?php echo esc_attr( $f['from_city'] ); ?>" class="fc-input mt-2" placeholder="<?php esc_attr_e( 'Grad', 'fluxiocargo' ); ?>">
		</div>
		<div>
			<label class="fc-label"><?php esc_html_e( 'Pravac (država)', 'fluxiocargo' ); ?></label>
			<?php fc_country_select( 'to[]', $f['to'], array( 'multiple' => true, 'class' => 'fc-input fc-multiselect' ) ); ?>
			<input type="text" name="to_city" value="<?php echo esc_attr( $f['to_city'] ); ?>" class="fc-input mt-2" placeholder="<?php esc_attr_e( 'Grad', 'fluxiocargo' ); ?>">
		</div>
		<div>
			<label class="fc-label"><?php esc_html_e( 'Tip vozila', 'fluxiocargo' ); ?></label>
			<?php fc_lookup_select( 'vehicle_type', 'vehicle[]', $f['vehicle'], array( 'multiple' => true, 'class' => 'fc-input fc-multiselect' ) ); ?>
			<label class="fc-label mt-2"><?php esc_html_e( 'Nadgradnja', 'fluxiocargo' ); ?></label>
			<?php fc_lookup_select( 'trailer_type', 'trailer[]', $f['trailer'], array( 'multiple' => true, 'class' => 'fc-input fc-multiselect' ) ); ?>
		</div>
		<div class="space-y-2">
			<label class="fc-label"><?php esc_html_e( 'Nosivost min. (t)', 'fluxiocargo' ); ?></label>
			<input type="number" step="0.1" min="0" name="weight_min" value="<?php echo esc_attr( $f['weight_min'] ); ?>" class="fc-input">
			<label class="fc-label"><?php esc_html_e( 'Slobodan na dan', 'fluxiocargo' ); ?></label>
			<input type="date" name="date" value="<?php echo esc_attr( (string) $f['date'] ); ?>" class="fc-input">
		</div>
		<div class="flex flex-wrap items-center gap-3 md:col-span-2 lg:col-span-4">
			<button class="fc-btn-accent" type="submit"><?php esc_html_e( 'Traži', 'fluxiocargo' ); ?></button>
			<a class="fc-btn-outline" href="<?php echo esc_url( get_permalink() ); ?>"><?php esc_html_e( 'Poništi', 'fluxiocargo' ); ?></a>
			<label class="ml-auto flex items-center gap-2 text-sm text-slate-600"><?php esc_html_e( 'Sortiraj:', 'fluxiocargo' ); ?>
				<?php fc_select( 'sort', array( 'new' => __( 'Najnovije objavljeno', 'fluxiocargo' ), 'date' => __( 'Datum', 'fluxiocargo' ) ), $f['sort'], array( 'class' => 'fc-input w-auto py-1.5' ) ); ?>
			</label>
		</div>
	</form>
</details>
