<?php
/**
 * Tabela utovara. Args: items (fc_query_loads()['items']), can_view (bool), mine (bool - "Moji utovari").
 * Klik na red otvara detalje u modalu (assets/js/app.js -> fc_listing_detail AJAX).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
$fc_items    = $args['items'];
$fc_can_view = ! empty( $args['can_view'] );
$fc_mine     = ! empty( $args['mine'] );
$fc_base     = fc_page_url( 'loads' );
?>
<div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
	<table class="fc-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Utovar', 'fluxiocargo' ); ?></th>
				<th><?php esc_html_e( 'Mesto utovara', 'fluxiocargo' ); ?></th>
				<th class="!bg-accent"><?php esc_html_e( 'Istovar', 'fluxiocargo' ); ?></th>
				<th class="!bg-accent"><?php esc_html_e( 'Mesto istovara', 'fluxiocargo' ); ?></th>
				<th class="hidden md:table-cell">km</th>
				<th class="hidden lg:table-cell"><?php esc_html_e( 'Vozilo / nadgradnja', 'fluxiocargo' ); ?></th>
				<th class="hidden md:table-cell">t / m</th>
				<?php if ( $fc_mine ) : ?>
					<th class="hidden md:table-cell"><?php echo fc_icon( 'eye', 'w-4 h-4' ); // phpcs:ignore ?></th>
				<?php elseif ( $fc_can_view ) : ?>
					<th class="hidden lg:table-cell"><?php esc_html_e( 'Firma', 'fluxiocargo' ); ?></th>
				<?php endif; ?>
				<th class="w-10"></th>
			</tr>
		</thead>
		<tbody>
		<?php if ( ! $fc_items ) : ?>
			<tr><td colspan="10" class="py-10 text-center text-slate-500"><?php esc_html_e( 'Nema utovara za izabrane filtere.', 'fluxiocargo' ); ?></td></tr>
		<?php endif; ?>
		<?php foreach ( $fc_items as $row ) : ?>
			<tr data-detail="load" data-id="<?php echo (int) $row->id; ?>">
				<td class="whitespace-nowrap font-semibold text-secondary"><?php echo esc_html( fc_date_range( $row->from_date, $row->from_date_to ) ); ?></td>
				<td>
					<div class="flex items-center gap-2">
						<?php echo fc_flag( $row->from_country ); // phpcs:ignore ?>
						<span class="font-medium"><?php echo esc_html( $row->from_city ); ?></span>
						<span class="hidden text-xs text-slate-400 sm:inline"><?php echo esc_html( $row->from_zip ); ?></span>
						<?php if ( $row->pickups ) : ?><span class="fc-badge bg-secondary/10 text-secondary">+<?php echo (int) $row->pickups; ?></span><?php endif; ?>
					</div>
				</td>
				<td class="whitespace-nowrap font-semibold text-accent"><?php echo esc_html( fc_date_range( $row->to_date, $row->to_date_to ) ); ?></td>
				<td>
					<div class="flex items-center gap-2">
						<?php echo fc_flag( $row->to_country ); // phpcs:ignore ?>
						<span class="font-medium"><?php echo esc_html( $row->to_city ); ?></span>
						<span class="hidden text-xs text-slate-400 sm:inline"><?php echo esc_html( $row->to_zip ); ?></span>
						<?php if ( $row->deliveries ) : ?><span class="fc-badge bg-accent/10 text-accent">+<?php echo (int) $row->deliveries; ?></span><?php endif; ?>
					</div>
				</td>
				<td class="hidden whitespace-nowrap text-slate-500 md:table-cell"><?php echo $row->distance_km ? (int) $row->distance_km : '–'; ?></td>
				<td class="hidden text-slate-600 lg:table-cell">
					<?php
					$fc_v = fc_lookup_names( array_slice( $row->vehicle_ids, 0, 1 ) );
					echo esc_html( $fc_v ? $fc_v : '–' );
					if ( count( $row->vehicle_ids ) > 1 ) {
						echo ' <sup>+' . ( count( $row->vehicle_ids ) - 1 ) . '</sup>';
					}
					?>
					<div class="text-xs text-slate-400"><?php echo esc_html( fc_lookup_names( array_slice( $row->trailer_ids, 0, 3 ) ) ); ?></div>
				</td>
				<td class="hidden whitespace-nowrap md:table-cell"><?php echo esc_html( fc_format_num( $row->weight_t ) . 't / ' . fc_format_num( $row->length_m ) . 'm' ); ?></td>
				<?php if ( $fc_mine ) : ?>
					<td class="hidden text-slate-500 md:table-cell"><?php echo (int) $row->views; ?></td>
				<?php elseif ( $fc_can_view ) : ?>
					<td class="hidden max-w-[160px] truncate text-slate-600 lg:table-cell"><?php echo esc_html( (string) $row->company_name ); ?></td>
				<?php endif; ?>
				<td class="text-right">
					<a href="<?php echo esc_url( add_query_arg( 'view', $row->id, $fc_base ) ); ?>" class="inline-flex text-slate-400 hover:text-primary" aria-label="<?php esc_attr_e( 'Detalji', 'fluxiocargo' ); ?>">
						<?php echo fc_icon( $fc_can_view ? 'arrow' : 'lock', 'w-5 h-5' ); // phpcs:ignore ?>
					</a>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
