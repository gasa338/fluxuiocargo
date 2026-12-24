<?php
/**
 * Ekran STRANICA OGLASA ([fc_oglas] u templates/single-fc_load.html, -fc_truck, -fc_warehouse, -fc_service).
 * Isti ekran za sve vrste oglasa – detalj po vrsti je u berza/views/detalj-{kind}.php.
 *
 *  - Gost / član bez pretplate: naslov i poziv na registraciju/plaćanje (partials/zakljucano)
 *  - Član sa pristupom: pun detalj, kontakt, prijava/preuzimanje
 *  - Pregled se broji samo kada oglas otvori druga firma
 *  - Usluga sa stranicom od blokova: prvo stranica (javno), pa podaci i kontakt (#fc-usluga-kontakt)
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_post = get_queried_object();
if ( ! $fc_post instanceof WP_Post ) {
	return;
}
$fc_kind = fc_listing_kind_by_post_type( $fc_post->post_type );
$fc_k    = fc_listing_kind( $fc_kind );
$fc_row  = fc_get_listing( $fc_kind, $fc_post->ID );

// Usluga sa stranicom od blokova (berza/inc/stranice-usluga.php): stranica je javna prezentacija firme,
// a ispod su podaci oglasa i kontakt (po pravima pristupa).
$fc_stranica = $fc_row && ! empty( $fc_row->has_page );
if ( $fc_stranica ) {
	echo '<div class="fc-usluga-stranica">' . apply_filters( 'the_content', $fc_post->post_content ) . '</div>'; // phpcs:ignore
}

if ( ! $fc_stranica ) {
	fc_view(
		'partials/naslov',
		array(
			'title'    => get_the_title( $fc_post ),
			'subtitle' => $fc_k['label'] . ( $fc_row ? ' · ' . $fc_row->code : '' ),
		)
	);
}
?>
<div class="fc-container py-8" id="fc-usluga-kontakt">
	<?php if ( $fc_stranica ) : ?>
		<h2 class="mb-4 text-2xl"><?php esc_html_e( 'Podaci o usluzi i kontakt', 'fluxiocargo' ); ?></h2>
	<?php endif; ?>
	<?php fc_view( 'pretplata/views/baner' ); ?>
	<p class="mb-4"><a class="text-sm font-semibold text-primary" href="<?php echo esc_url( fc_page_url( $fc_k['page'] ) ); ?>">&larr; <?php echo esc_html( $fc_k['plural'] ); ?></a></p>
	<div class="fc-card">
		<?php
		if ( ! $fc_row ) {
			echo '<p>' . esc_html__( 'Oglas nije pronađen ili je obrisan.', 'fluxiocargo' ) . '</p>';
		} elseif ( ! fc_user_can_view_details() ) {
			fc_view( 'partials/zakljucano' );
		} else {
			fc_count_view( $fc_kind, $fc_row );
			fc_view( 'berza/views/detalj-' . $fc_kind, array( 'row' => $fc_row ) );
		}
		?>
	</div>
</div>
