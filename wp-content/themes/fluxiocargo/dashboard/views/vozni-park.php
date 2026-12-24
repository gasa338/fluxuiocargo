<?php
/**
 * "Moj nalog" > Vozni park: lista vozila firme, izmena se otvara ISPOD reda (olovka), dodavanje u kartici desno.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_company  = fc_current_company();
$fc_vehicles = $fc_company ? fc_get_company_vehicles( $fc_company->id ) : array();
$fc_edit     = absint( fc_request( 'edit' ) ); // Bez JS-a / posle greške: ovaj red je odmah otvoren.
?>
<h2 class="flex items-center gap-2 mb-2 text-2xl"><?php esc_html_e( 'Vozni park', 'fluxiocargo' ); ?> <?php echo fc_pomoc( 'vozni-park' ); // phpcs:ignore ?></h2>
<p class="mb-6 text-sm text-slate-600"><?php esc_html_e( 'Dodajte kamione i prikolice - pri objavi slobodnog kamiona samo izaberete vozilo i podaci se popune sami.', 'fluxiocargo' ); ?></p>

<div class="grid gap-6 xl:grid-cols-5">
	<div class="xl:col-span-3">
		<div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
			<table class="fc-table">
				<thead><tr>
					<th><?php esc_html_e( 'Registracija', 'fluxiocargo' ); ?></th>
					<th><?php esc_html_e( 'Tip / nadgradnja', 'fluxiocargo' ); ?></th>
					<th>t / m</th>
					<th class="w-24"></th>
				</tr></thead>
				<tbody>
				<?php if ( ! $fc_vehicles ) : ?>
					<tr><td colspan="4" class="py-8 text-center text-slate-500"><?php esc_html_e( 'Još niste dodali vozila.', 'fluxiocargo' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $fc_vehicles as $fc_v ) : ?>
					<tr>
						<td class="font-semibold"><?php echo esc_html( $fc_v->plate ? $fc_v->plate : '—' ); ?> <?php echo $fc_v->adr ? '<span class="fc-badge bg-amber-100 text-amber-700">ADR</span>' : ''; ?></td>
						<td><?php echo esc_html( fc_lookup_name( $fc_v->vehicle_type_id ) ); ?><div class="text-xs text-slate-500"><?php echo esc_html( fc_lookup_name( $fc_v->trailer_type_id ) ); ?></div></td>
						<td class="whitespace-nowrap"><?php echo esc_html( fc_format_num( $fc_v->capacity_t ) . 't / ' . fc_format_num( $fc_v->length_m ) . 'm' ); ?></td>
						<td class="whitespace-nowrap text-right">
							<a class="fc-ikona-dugme" href="<?php echo esc_url( fc_dashboard_url( 'vehicles', array( 'edit' => $fc_v->id ) ) ); ?>" data-toggle="#fc-vozilo-<?php echo (int) $fc_v->id; ?>" title="<?php esc_attr_e( 'Izmeni ispod reda', 'fluxiocargo' ); ?>"><?php echo fc_icon( 'edit', 'w-5 h-5' ); // phpcs:ignore ?></a>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="inline" data-confirm>
								<?php wp_nonce_field( 'fc_vehicle_delete' ); ?>
								<input type="hidden" name="action" value="fc_vehicle_delete">
								<input type="hidden" name="id" value="<?php echo (int) $fc_v->id; ?>">
								<button class="fc-ikona-dugme fc-ikona-dugme-opasno" type="submit"><?php echo fc_icon( 'trash', 'w-5 h-5' ); // phpcs:ignore ?></button>
							</form>
						</td>
					</tr>
					<tr id="fc-vozilo-<?php echo (int) $fc_v->id; ?>" class="fc-edit-red <?php echo $fc_edit === (int) $fc_v->id ? '' : 'hidden'; ?>">
						<td colspan="4"><?php fc_view( 'dashboard/views/vozilo-forma', array( 'vehicle' => $fc_v, 'class' => 'space-y-4 p-4 md:p-6' ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>

	<?php fc_view( 'dashboard/views/vozilo-forma', array( 'vehicle' => null, 'class' => 'fc-card space-y-4 xl:col-span-2 self-start' ) ); ?>
</div>
