<?php
/**
 * Jedan oglas kao KARTICA (mreža) ili RED (lista jedan ispod drugog) – sve vrste oglasa.
 * Args: row, raspored (kartice|lista), can_view (bool), mine (bool).
 *
 * Istaknuto je ono najbitnije: ruta sa zastavicama, datumi utovara/istovara, težina/dužina,
 * vozilo, kilometraža i cena. Klik na karticu = brzi detalj u modalu (AJAX fc_listing_detail),
 * "Detalji" = stranica oglasa sa mapom. Broj pregleda se vidi na svakoj kartici.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_row   = $args['row'];
$fc_kind  = $fc_row->kind;
$fc_lista = 'lista' === ( $args['raspored'] ?? 'kartice' );
$fc_view  = ! empty( $args['can_view'] );
$fc_mine  = ! empty( $args['mine'] );

// Lokacije i datumi po vrsti.
switch ( $fc_kind ) {
	case 'load':
		$fc_od     = array( $fc_row->from_country, $fc_row->from_city, $fc_row->from_zip, fc_date_range( $fc_row->from_date, $fc_row->from_date_to ) );
		$fc_do     = array( $fc_row->to_country, $fc_row->to_city, $fc_row->to_zip, $fc_row->to_date ? fc_date_range( $fc_row->to_date, $fc_row->to_date_to ) : __( 'po dogovoru', 'fluxiocargo' ) );
		$fc_naslov = '';
		$fc_cipovi = array_filter(
			array(
				(float) $fc_row->weight_t ? fc_format_num( $fc_row->weight_t ) . ' t' : '',
				(float) $fc_row->length_m ? fc_format_num( $fc_row->length_m ) . ' m LDM' : '',
				$fc_row->pallets ? $fc_row->pallets . ' ' . __( 'pal.', 'fluxiocargo' ) : '',
				fc_lookup_names( array_slice( (array) $fc_row->vehicle_ids, 0, 2 ) ),
				fc_lookup_names( array_slice( (array) $fc_row->trailer_ids, 0, 2 ) ),
			)
		);
		$fc_extra  = ( $fc_row->pickups ? '+' . (int) $fc_row->pickups . ' ' . __( 'utovar', 'fluxiocargo' ) . ' ' : '' ) . ( $fc_row->deliveries ? '+' . (int) $fc_row->deliveries . ' ' . __( 'istovar', 'fluxiocargo' ) : '' );
		break;
	case 'truck':
		$fc_od     = array( $fc_row->from_country, $fc_row->from_city, $fc_row->from_zip, fc_date_range( $fc_row->date_from, $fc_row->date_to ) );
		$fc_do     = $fc_row->to_country ? array( $fc_row->to_country, $fc_row->to_city ? $fc_row->to_city : fc_country_name( $fc_row->to_country ), $fc_row->to_zip, __( 'pravac', 'fluxiocargo' ) ) : null;
		$fc_naslov = '';
		$fc_cipovi = array_filter(
			array(
				fc_lookup_name( $fc_row->vehicle_type_id ),
				fc_lookup_name( $fc_row->trailer_type_id ),
				(float) $fc_row->weight_t ? fc_format_num( $fc_row->weight_t ) . ' t' : '',
				(float) $fc_row->length_m ? fc_format_num( $fc_row->length_m ) . ' m' : '',
			)
		);
		$fc_extra  = '';
		break;
	case 'warehouse':
		$fc_od     = array( $fc_row->country, $fc_row->city, $fc_row->zip, __( 'od', 'fluxiocargo' ) . ' ' . fc_date( $fc_row->date_from ) );
		$fc_do     = null;
		$fc_naslov = fc_lookup_name( $fc_row->warehouse_type_id );
		$fc_cipovi = array_filter( array( $fc_row->size_m2 ? number_format_i18n( $fc_row->size_m2 ) . ' m²' : '', $fc_row->address ) );
		$fc_extra  = '';
		break;
	default:
		$fc_od     = array( $fc_row->country, $fc_row->city, $fc_row->zip, (string) ( $fc_row->area ?? '' ) );
		$fc_do     = null;
		$fc_naslov = (string) ( $fc_row->headline ?? '' );
		$fc_cipovi = array_filter( array( fc_lookup_name( (int) ( $fc_row->service_type_id ?? 0 ) ) ) );
		$fc_extra  = '';
}

$fc_cena  = isset( $fc_row->price ) && (float) $fc_row->price ? fc_format_num( $fc_row->price ) . ' ' . $fc_row->currency : __( 'Po dogovoru', 'fluxiocargo' );
$fc_km    = ! empty( $fc_row->distance_km ) ? (int) $fc_row->distance_km . ' km' : '';
$fc_promo = fc_listing_is_promoted( $fc_row );
$fc_zatv  = (bool) fc_listing_claim( $fc_row );

$fc_mesto = function ( $m, $boja ) {
	if ( ! $m ) {
		return;
	}
	?>
	<div class="min-w-0">
		<div class="flex items-center gap-1.5 text-base font-semibold text-secondary">
			<?php echo fc_flag( $m[0] ); // phpcs:ignore ?>
			<span class="truncate"><?php echo esc_html( $m[1] ); ?></span>
			<?php if ( $m[2] ) : ?><span class="text-xs font-normal text-muted-foreground"><?php echo esc_html( $m[2] ); ?></span><?php endif; ?>
		</div>
		<?php if ( $m[3] ) : ?><div class="mt-0.5 text-sm font-semibold <?php echo esc_attr( $boja ); ?>"><?php echo esc_html( $m[3] ); ?></div><?php endif; ?>
	</div>
	<?php
};
?>
<article class="group relative flex cursor-pointer <?php echo $fc_lista ? 'flex-col gap-4 rounded-2xl p-4 md:flex-row md:items-center md:gap-6 md:p-5' : 'flex-col rounded-2xl p-5'; ?> border bg-white shadow-card transition hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-lift <?php echo $fc_promo ? 'border-primary/50 ring-2 ring-primary/15' : 'border-border'; ?> <?php echo $fc_zatv ? 'opacity-75' : ''; ?>"
	data-detail="<?php echo esc_attr( $fc_kind ); ?>" data-id="<?php echo (int) $fc_row->id; ?>" tabindex="0" aria-label="<?php echo esc_attr( $fc_row->title ); ?>">

	<?php // Vrh: oznake, šifra, pregledi. ?>
	<div class="<?php echo $fc_lista ? 'flex shrink-0 items-center gap-2 md:w-36 md:flex-col md:items-start' : 'mb-4 flex items-center justify-between gap-2'; ?>">
		<div class="flex flex-wrap items-center gap-1.5">
			<?php if ( $fc_promo ) : ?><span class="fc-badge bg-accent text-secondary">★ <?php esc_html_e( 'Istaknuto', 'fluxiocargo' ); ?></span><?php endif; ?>
			<?php if ( $fc_zatv ) : ?><span class="fc-badge bg-secondary text-white"><?php echo fc_icon( 'lock', 'h-3 w-3' ); // phpcs:ignore ?> <?php esc_html_e( 'Preuzeto', 'fluxiocargo' ); ?></span><?php endif; ?>
			<span class="fc-badge bg-primary-soft text-primary"><?php echo esc_html( $fc_row->code ); ?></span>
		</div>
		<span class="flex items-center gap-1 text-xs text-muted-foreground" title="<?php esc_attr_e( 'Broj pregleda', 'fluxiocargo' ); ?>"><?php echo fc_icon( 'eye', 'h-3.5 w-3.5' ); // phpcs:ignore ?> <?php echo (int) $fc_row->views; ?></span>
	</div>

	<?php // Ruta / lokacija. ?>
	<div class="min-w-0 <?php echo $fc_lista ? 'flex-1' : ''; ?>">
		<?php if ( $fc_naslov ) : ?>
			<h3 class="mb-2 line-clamp-2 text-lg font-semibold text-secondary"><?php echo esc_html( $fc_naslov ); ?></h3>
		<?php endif; ?>
		<div class="flex items-center gap-3">
			<?php $fc_mesto( $fc_od, 'text-primary' ); ?>
			<?php if ( $fc_do ) : ?>
				<div class="flex shrink-0 flex-col items-center px-1 text-primary">
					<?php echo fc_icon( 'arrow', 'h-5 w-5' ); // phpcs:ignore ?>
					<?php if ( $fc_km ) : ?><span class="text-[11px] font-semibold whitespace-nowrap text-muted-foreground"><?php echo esc_html( $fc_km ); ?></span><?php endif; ?>
				</div>
				<?php $fc_mesto( $fc_do, 'text-success' ); ?>
			<?php endif; ?>
		</div>
		<?php if ( $fc_extra ) : ?><p class="mt-1 text-xs text-muted-foreground"><?php echo esc_html( $fc_extra ); ?></p><?php endif; ?>
	</div>

	<?php // Specifikacija. ?>
	<?php if ( $fc_cipovi ) : ?>
		<div class="<?php echo $fc_lista ? 'flex flex-wrap gap-1.5 md:w-64' : 'mt-4 flex flex-wrap gap-1.5'; ?>">
			<?php foreach ( $fc_cipovi as $fc_c ) : ?>
				<span class="rounded-full bg-muted px-2.5 py-1 text-xs font-medium text-secondary"><?php echo esc_html( $fc_c ); ?></span>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php // Dno: cena, firma, akcije. ?>
	<div class="<?php echo $fc_lista ? 'flex shrink-0 items-center gap-4 md:w-56 md:justify-end' : 'mt-auto flex items-end justify-between gap-3 border-t border-border pt-4'; ?> <?php echo $fc_lista ? '' : 'mt-5'; ?>">
		<div class="min-w-0">
			<div class="text-lg font-bold text-secondary"><?php echo esc_html( $fc_cena ); ?></div>
			<?php if ( $fc_view && ! $fc_mine && $fc_row->company_name ) : ?>
				<div class="truncate text-xs text-muted-foreground"><?php echo esc_html( $fc_row->company_name ); ?></div>
			<?php elseif ( ! $fc_view ) : ?>
				<div class="flex items-center gap-1 text-xs text-muted-foreground"><?php echo fc_icon( 'lock', 'h-3 w-3' ); // phpcs:ignore ?> <?php esc_html_e( 'Firma vidljiva članovima', 'fluxiocargo' ); ?></div>
			<?php endif; ?>
		</div>
		<a href="<?php echo esc_url( fc_listing_url( $fc_row ) ); ?>" class="fc-btn fc-btn-sm shrink-0"><?php esc_html_e( 'Detalji', 'fluxiocargo' ); ?> <?php echo fc_icon( 'arrow', 'h-3.5 w-3.5' ); // phpcs:ignore ?></a>
	</div>
</article>
