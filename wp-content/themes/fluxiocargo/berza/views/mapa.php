<?php
/**
 * Google mapa za oglas. Args: row, kind.
 *
 *  - sa API ključem (Berza → Podešavanja → Berza → Google Maps API ključ, uključen "Maps Embed API"):
 *    ugrađena mapa RUTE (utovar → istovar, kamion → pravac) ili MESTA (skladište, usluga)
 *  - uvek: dugme "Otvori u Google mapama" (radi i bez ključa) i distanca ako je izračunata
 *    (Distance Matrix pri čuvanju oglasa, berza/inc/kilometraza.php)
 *  - utovar sa koordinatama (berza/inc/koordinate.php): ruta ide do tačne adrese, ne do centra grada
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_row = $args['row'];
$fc_key = fc_option( 'google_maps_key' );

$fc_od = $fc_do = '';
if ( isset( $fc_row->from_city ) ) {
	$fc_od = trim( $fc_row->from_zip . ' ' . $fc_row->from_city . ', ' . fc_country_name( $fc_row->from_country ) );
	if ( ! empty( $fc_row->to_country ) ) {
		$fc_do = trim( $fc_row->to_zip . ' ' . ( $fc_row->to_city ? $fc_row->to_city : '' ) . ', ' . fc_country_name( $fc_row->to_country ), ' ,' );
	}
} else {
	$fc_od = trim( ( $fc_row->address ?? '' ) . ' ' . $fc_row->zip . ' ' . $fc_row->city . ', ' . fc_country_name( $fc_row->country ) );
}

// Ako utovar ima koordinate (adresa iz Google predloga / JSON uvoz), ruta ide do tačne lokacije.
if ( isset( $fc_row->from_lat ) && null !== $fc_row->from_lat && '' !== (string) $fc_row->from_lat ) {
	$fc_od = $fc_row->from_lat . ',' . $fc_row->from_lng;
}
if ( $fc_do && isset( $fc_row->to_lat ) && null !== $fc_row->to_lat && '' !== (string) $fc_row->to_lat ) {
	$fc_do = $fc_row->to_lat . ',' . $fc_row->to_lng;
}

if ( $fc_do ) {
	$fc_embed = 'https://www.google.com/maps/embed/v1/directions?key=' . rawurlencode( (string) $fc_key ) . '&origin=' . rawurlencode( $fc_od ) . '&destination=' . rawurlencode( $fc_do ) . '&mode=driving';
	$fc_link  = 'https://www.google.com/maps/dir/?api=1&origin=' . rawurlencode( $fc_od ) . '&destination=' . rawurlencode( $fc_do ) . '&travelmode=driving';
} else {
	$fc_embed = 'https://www.google.com/maps/embed/v1/place?key=' . rawurlencode( (string) $fc_key ) . '&q=' . rawurlencode( $fc_od );
	$fc_link  = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $fc_od );
}
$fc_km = ! empty( $fc_row->distance_km ) ? (int) $fc_row->distance_km : 0;
?>
<div class="overflow-hidden rounded-2xl border border-border bg-muted">
	<?php if ( $fc_key ) : ?>
		<iframe class="block h-72 w-full border-0 lg:h-80" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen title="<?php esc_attr_e( 'Mapa', 'fluxiocargo' ); ?>" src="<?php echo esc_url( $fc_embed ); ?>"></iframe>
	<?php else : ?>
		<div class="grid h-48 place-items-center bg-[radial-gradient(circle_at_30%_30%,var(--color-primary-soft),transparent_60%)] p-6 text-center">
			<div>
				<div class="mx-auto mb-2 grid h-12 w-12 place-items-center rounded-full bg-white text-primary shadow-card"><?php echo fc_icon( 'arrow', 'h-6 w-6' ); // phpcs:ignore ?></div>
				<p class="text-sm font-semibold text-secondary"><?php echo esc_html( $fc_do ? $fc_od . ' → ' . $fc_do : $fc_od ); ?></p>
			</div>
		</div>
	<?php endif; ?>
	<div class="flex flex-wrap items-center justify-between gap-3 bg-white px-4 py-3">
		<div class="text-sm">
			<?php if ( $fc_km ) : ?>
				<span class="text-muted-foreground"><?php esc_html_e( 'Distanca', 'fluxiocargo' ); ?>:</span> <strong class="text-lg text-secondary"><?php echo esc_html( number_format_i18n( $fc_km ) ); ?> km</strong>
			<?php elseif ( $fc_do ) : ?>
				<span class="text-muted-foreground"><?php esc_html_e( 'Distanca se računa automatski kada je unet Google ključ.', 'fluxiocargo' ); ?></span>
			<?php endif; ?>
		</div>
		<a class="fc-btn-outline fc-btn-sm" href="<?php echo esc_url( $fc_link ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $fc_do ? __( 'Otvori rutu u Google mapama', 'fluxiocargo' ) : __( 'Otvori u Google mapama', 'fluxiocargo' ) ); ?></a>
	</div>
</div>
