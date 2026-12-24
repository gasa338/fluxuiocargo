<?php
/**
 * Tabela usluga. Args: items, can_view, mine.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
$fc_items    = $args['items'];
$fc_can_view = ! empty( $args['can_view'] );
$fc_mine     = ! empty( $args['mine'] );
?>
<div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
	<table class="fc-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Usluga', 'fluxiocargo' ); ?></th>
				<th><?php esc_html_e( 'Tip', 'fluxiocargo' ); ?></th>
				<th><?php esc_html_e( 'Lokacija', 'fluxiocargo' ); ?></th>
				<th class="hidden md:table-cell"><?php esc_html_e( 'Cena', 'fluxiocargo' ); ?></th>
				<?php if ( $fc_mine ) : ?>
					<th class="hidden md:table-cell"><?php echo fc_icon( 'eye', 'w-4 h-4' ); // phpcs:ignore ?></th>
				<?php elseif ( $fc_can_view ) : ?>
					<th class="hidden lg:table-cell"><?php esc_html_e( 'Firma', 'fluxiocargo' ); ?></th>
				<?php endif; ?>
				<th class="<?php echo $fc_mine ? 'w-40' : 'w-10'; ?>"></th>
			</tr>
		</thead>
		<tbody>
		<?php if ( ! $fc_items ) : ?>
			<tr><td colspan="6" class="py-10 text-center text-slate-500"><?php esc_html_e( 'Nema usluga za izabrane filtere.', 'fluxiocargo' ); ?></td></tr>
		<?php endif; ?>
		<?php foreach ( $fc_items as $row ) : ?>
			<tr <?php echo $fc_mine ? 'data-edit' : 'data-detail'; ?>="service" data-id="<?php echo (int) $row->id; ?>" class="<?php echo esc_attr( fc_listing_row_class( $row ) ); ?>">
				<td class="font-semibold text-secondary"><?php echo esc_html( (string) ( $row->headline ?? '' ) ); ?><?php echo fc_listing_badges( $row ); // phpcs:ignore ?></td>
				<td class="text-slate-600"><?php echo esc_html( fc_lookup_name( (int) ( $row->service_type_id ?? 0 ) ) ); ?></td>
				<td><div class="flex items-center gap-2"><?php echo fc_flag( $row->country ); // phpcs:ignore ?> <span class="font-medium"><?php echo esc_html( $row->city ); ?></span><?php if ( ! empty( $row->area ) ) : ?> <span class="hidden text-xs text-slate-400 sm:inline"><?php echo esc_html( $row->area ); ?></span><?php endif; ?></div></td>
				<td class="hidden whitespace-nowrap md:table-cell"><?php echo (float) $row->price ? esc_html( fc_format_num( $row->price ) . ' ' . $row->currency ) : esc_html__( 'po dogovoru', 'fluxiocargo' ); ?></td>
				<?php if ( $fc_mine ) : ?>
					<td class="hidden text-slate-500 md:table-cell"><?php echo (int) $row->views; ?></td>
				<?php elseif ( $fc_can_view ) : ?>
					<td class="hidden max-w-[160px] truncate text-slate-600 lg:table-cell"><?php echo esc_html( (string) $row->company_name ); ?></td>
				<?php endif; ?>
				<td class="whitespace-nowrap text-right"><?php fc_view( 'berza/views/red-akcije', array( 'row' => $row, 'mine' => $fc_mine, 'can_view' => $fc_can_view ) ); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
