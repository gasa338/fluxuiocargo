<?php
/**
 * Tabela skladišta. Args: items, can_view, mine.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
$fc_items    = $args['items'];
$fc_can_view = ! empty( $args['can_view'] );
$fc_mine     = ! empty( $args['mine'] );
$fc_base     = fc_page_url( 'warehouses' );
?>
<div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
	<table class="fc-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Lokacija', 'fluxiocargo' ); ?></th>
				<th><?php esc_html_e( 'Tip', 'fluxiocargo' ); ?></th>
				<th><?php esc_html_e( 'Površina', 'fluxiocargo' ); ?></th>
				<th class="hidden md:table-cell"><?php esc_html_e( 'Slobodno od', 'fluxiocargo' ); ?></th>
				<th class="hidden md:table-cell"><?php esc_html_e( 'Cena', 'fluxiocargo' ); ?></th>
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
			<tr><td colspan="7" class="py-10 text-center text-slate-500"><?php esc_html_e( 'Nema skladišta za izabrane filtere.', 'fluxiocargo' ); ?></td></tr>
		<?php endif; ?>
		<?php foreach ( $fc_items as $row ) : ?>
			<tr data-detail="warehouse" data-id="<?php echo (int) $row->id; ?>">
				<td><div class="flex items-center gap-2"><?php echo fc_flag( $row->country ); // phpcs:ignore ?> <span class="font-medium"><?php echo esc_html( $row->city ); ?></span> <span class="text-xs text-slate-400"><?php echo esc_html( $row->zip ); ?></span></div></td>
				<td class="text-slate-600"><?php echo esc_html( fc_lookup_name( $row->warehouse_type_id ) ); ?></td>
				<td class="whitespace-nowrap font-semibold"><?php echo $row->size_m2 ? esc_html( number_format_i18n( $row->size_m2 ) ) . ' m²' : '–'; ?></td>
				<td class="hidden md:table-cell"><?php echo esc_html( fc_date( $row->date_from ) ); ?></td>
				<td class="hidden whitespace-nowrap md:table-cell"><?php echo (float) $row->price ? esc_html( fc_format_num( $row->price ) . ' ' . $row->currency ) : esc_html__( 'po dogovoru', 'fluxiocargo' ); ?></td>
				<?php if ( $fc_mine ) : ?>
					<td class="hidden text-slate-500 md:table-cell"><?php echo (int) $row->views; ?></td>
				<?php elseif ( $fc_can_view ) : ?>
					<td class="hidden max-w-[160px] truncate text-slate-600 lg:table-cell"><?php echo esc_html( (string) $row->company_name ); ?></td>
				<?php endif; ?>
				<td class="text-right">
					<a href="<?php echo esc_url( add_query_arg( 'view', $row->id, $fc_base ) ); ?>" class="inline-flex text-slate-400 hover:text-primary" aria-label="<?php esc_attr_e( 'Detalji', 'fluxiocargo' ); ?>"><?php echo fc_icon( $fc_can_view ? 'arrow' : 'lock', 'w-5 h-5' ); // phpcs:ignore ?></a>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
