<?php
/**
 * Zajednička stranica liste oglasa (utovari / slobodni kamioni / skladišta / usluge).
 * Koriste je page-templates/tpl-loads.php, tpl-trucks.php, tpl-warehouses.php, tpl-services.php.
 *
 * Args: kind (load|truck|warehouse|service)
 *
 * Filteri + kartice ili lista (?prikaz=kartice|lista, pamti se u kolačiću fc_prikaz) + paginacija;
 * klik na karticu otvara brzi detalj u modalu (AJAX), dugme "Detalji" vodi na stranicu oglasa sa mapom.
 * Istaknuti (promo) oglasi su uvek na vrhu liste.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_kind = $args['kind'];
$fc_k    = fc_listing_kind( $fc_kind );

// Dugme za objavu: član sa pristupom -> forma, član bez pretplate -> plaćanje, gost -> registracija.
if ( fc_user_can_post( $fc_kind ) ) {
	$fc_add_url = fc_dashboard_url( $fc_k['tab'], array( 'action' => 'new' ) );
} elseif ( is_user_logged_in() ) {
	$fc_add_url = fc_dashboard_url( 'billing' );
} else {
	$fc_add_url = fc_page_url( 'register' );
}
$fc_actions = sprintf( '<a class="fc-btn" href="%s">%s %s</a>', esc_url( $fc_add_url ), fc_icon( 'plus', 'w-4 h-4' ), esc_html( $fc_k['add'] ) );

fc_view(
	'partials/naslov',
	array(
		'title'    => get_the_title(),
		'subtitle' => get_the_excerpt() ? get_the_excerpt() : '',
		'actions'  => $fc_actions,
	)
);
?>
<div class="fc-container py-8">
	<?php fc_view( 'pretplata/views/baner' ); ?>
	<?php
	// Gosti ne vide listu ako je tako podešeno.
	if ( ! is_user_logged_in() && ! fc_guests_can_see_list() ) :
		echo '<div class="fc-card">';
		fc_view( 'partials/zakljucano' );
		echo '</div>';
		return;
	endif;

	$fc_filters_fn = 'fc_' . $fc_kind . '_filters_from_request';
	$fc_query_fn   = 'fc_query_' . $fc_k['table'];
	$fc_filters    = call_user_func( $fc_filters_fn );
	$fc_result     = call_user_func( $fc_query_fn, $fc_filters, fc_current_page_num(), fc_per_page() );
	?>

	<?php fc_view( 'berza/views/filteri-' . $fc_kind, array( 'filters' => $fc_filters ) ); ?>

	<?php
	// Prikaz: kartice (mreža) ili lista (jedan ispod drugog). Izbor se pamti u kolačiću (assets/js – data-prikaz).
	$fc_prikaz = fc_request( 'prikaz', isset( $_COOKIE['fc_prikaz'] ) ? sanitize_key( wp_unslash( $_COOKIE['fc_prikaz'] ) ) : 'kartice' );
	$fc_prikaz = 'lista' === $fc_prikaz ? 'lista' : 'kartice';
	?>
	<div class="mb-4 flex flex-wrap items-center justify-between gap-3 text-sm text-muted-foreground">
		<span><?php printf( esc_html__( 'Pronađeno: %s', 'fluxiocargo' ), '<strong class="text-secondary">' . (int) $fc_result['total'] . '</strong>' ); // phpcs:ignore ?></span>
		<div class="flex items-center gap-3">
			<a href="<?php echo esc_url( add_query_arg( array() ) ); ?>" class="flex items-center gap-1 hover:text-primary"><?php echo fc_icon( 'refresh', 'w-4 h-4' ); // phpcs:ignore ?> <?php esc_html_e( 'Osveži', 'fluxiocargo' ); ?></a>
			<?php echo fc_pomoc( 'prikaz-oglasa' ); // phpcs:ignore ?>
			<div class="inline-flex rounded-full border border-border bg-white p-1" role="group" aria-label="<?php esc_attr_e( 'Prikaz', 'fluxiocargo' ); ?>">
				<?php foreach ( array( 'kartice' => __( 'Kartice', 'fluxiocargo' ), 'lista' => __( 'Lista', 'fluxiocargo' ) ) as $fc_p => $fc_lbl ) : ?>
					<a data-prikaz="<?php echo esc_attr( $fc_p ); ?>" href="<?php echo esc_url( add_query_arg( 'prikaz', $fc_p ) ); ?>" class="rounded-full px-3.5 py-1 text-xs font-semibold <?php echo $fc_p === $fc_prikaz ? 'bg-primary text-white' : 'text-secondary hover:text-primary'; ?>" aria-pressed="<?php echo $fc_p === $fc_prikaz ? 'true' : 'false'; ?>"><?php echo esc_html( $fc_lbl ); ?></a>
				<?php endforeach; ?>
			</div>
		</div>
	</div>

	<?php
	fc_view(
		'berza/views/kartice',
		array(
			'items'    => $fc_result['items'],
			'raspored' => $fc_prikaz,
			'can_view' => fc_user_can_view_details(),
		)
	);
	fc_view(
		'partials/paginacija',
		array(
			'total'    => $fc_result['total'],
			'per_page' => fc_per_page(),
		)
	);
	?>
</div>
