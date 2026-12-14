<?php
/**
 * Tabela slobodnih kamiona. Args: items, can_view, mine.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
$fc_items    = $args['items'];
$fc_can_view = ! empty( $args['can_view'] );
$fc_mine     = ! empty( $args['mine'] );
$fc_base     = fc_page_url( 'trucks' );
?>
<div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
	<table class="fc-table">
		<thead>
			<tr>
				<th class="!bg-accent"><?php esc_html_e( 'Slobodan', 'fluxiocargo' ); ?></th>
				<th class="!bg-accent"><?php esc_html_e( 'Lokacija', 'fluxiocargo' ); ?></th>
				<th><?php esc_html_e( 'Pravac', 'fluxiocargo' ); ?></th>
				<th class="hidden lg:table-cell"><?php esc_html_e( 'Vozilo', 'fluxiocargo' ); ?></th>
				<th class="hidden lg:table-cell"><?php esc_html_e( 'Nadgradnja', 'fluxiocargo' ); ?></th>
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
			<tr><td colspan="9" class="py-10 text-center text-slate-500"><?php esc_html_e( 'Nema slobodnih kamiona za izabrane filtere.', 'fluxiocargo' ); ?></td></tr>
		<?php endif; ?>
		<?php foreach ( $fc_items as $row ) : ?>
			<tr data-detail="truck" data-id="<?php echo (int) $row->id; ?>">
				<td class="whitespace-nowrap font-semibold text-accent"><?php echo esc_html( fc_date_range( $row->date_from, $row->date_to ) ); ?></td>
				<td><div class="flex items-center gap-2"><?php echo fc_flag( $row->from_country ); // phpcs:ignore ?> <span class="font-medium"><?php echo esc_html( $row->from_city ); ?></span></div></td>
				<td>
					<?php if ( $row->to_country ) : ?>
						<div class="flex items-center gap-2"><?php echo fc_flag( $row->to_country ); // phpcs:ignore ?> <span><?php echo esc_html( $row->to_city ? $row->to_city : fc_country_name( $row->to_country ) ); ?></span></div>
					<?php else : ?>
						<span class="text-slate-400"><?php esc_html_e( 'bilo gde', 'fluxiocargo' ); ?></span>
					<?php endif; ?>
				</td>
				<td class="hidden text-slate-600 lg:table-cell"><?php echo esc_html( fc_lookup_name( $row->vehicle_type_id ) ); ?></td>
				<td class="hidden text-slate-600 lg:table-cell"><?php echo esc_html( fc_lookup_name( $row->trailer_type_id ) ); ?></td>
				<td class="hidden whitespace-nowrap md:table-cell"><?php echo esc_html( fc_format_num( $row->weight_t ) . 't / ' . fc_format_num( $row->length_m ) . 'm' ); ?></td>
				<?php if ( $fc_mine ) : ?>
					<td class="hidden text-slate-500 md:table-cell"><?php echo (int) $row->views; ?></td>
				<?php elseif ( $fc_can_view ) : ?>
					<td class="hidden max-w-[160px] truncate text-slate-600 lg:table-cell"><?php echo esc_html( (string) $row->company_name ); ?></td>
				<?php endif; ?>
				<td class="text-right">
					<a href="<?php echo esc_url( add_query_arg( 'view', $row->id, $fc_base ) ); ?>" class="inline-flex text-slate-400 hover:text-accent" aria-label="<?php esc_attr_e( 'Detalji', 'fluxiocargo' ); ?>"><?php echo fc_icon( $fc_can_view ? 'arrow' : 'lock', 'w-5 h-5' ); // phpcs:ignore ?></a>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
