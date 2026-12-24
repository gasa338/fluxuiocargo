<?php
/**
 * Početna: tri glavne sekcije berze (utovari, slobodni kamioni, skladišta).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_cards = array(
	array(
		'page'  => 'loads',
		'icon'  => 'box',
		'color' => 'text-primary bg-primary/10',
		'title' => __( 'Tražite prevoznika?', 'fluxiocargo' ),
		'text'  => __( 'Objavite teret sa mestom i datumom utovara, tipom vozila i težinom - prevoznici vas kontaktiraju direktno.', 'fluxiocargo' ),
		'link'  => __( 'Pogledaj utovare', 'fluxiocargo' ),
	),
	array(
		'page'  => 'trucks',
		'icon'  => 'truck',
		'color' => 'text-success bg-success/10',
		'title' => __( 'Imate slobodan kamion?', 'fluxiocargo' ),
		'text'  => __( 'Transportne firme i vozači sa sopstvenim kamionom objavljuju gde su slobodni i kuda idu - bez praznih tura.', 'fluxiocargo' ),
		'link'  => __( 'Slobodni kamioni', 'fluxiocargo' ),
	),
	array(
		'page'  => 'warehouses',
		'icon'  => 'building',
		'color' => 'text-secondary bg-secondary/10',
		'title' => __( 'Treba vam skladište?', 'fluxiocargo' ),
		'text'  => __( 'Pronađite ili ponudite skladišni prostor - suvo, hladnjača, carinsko ili otvoreno skladište.', 'fluxiocargo' ),
		'link'  => __( 'Skladišta', 'fluxiocargo' ),
	),
);
?>
<section class="fc-container -mt-10 relative z-10 grid gap-6 md:grid-cols-3">
	<?php foreach ( $fc_cards as $fc_card ) : ?>
		<a href="<?php echo esc_url( fc_page_url( $fc_card['page'] ) ); ?>" class="fc-card group flex flex-col transition hover:-translate-y-1 hover:shadow-lg">
			<span class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl <?php echo esc_attr( $fc_card['color'] ); ?>"><?php echo fc_icon( $fc_card['icon'], 'w-6 h-6' ); // phpcs:ignore ?></span>
			<h3 class="text-xl"><?php echo esc_html( $fc_card['title'] ); ?></h3>
			<p class="mt-2 flex-1 text-sm text-slate-600"><?php echo esc_html( $fc_card['text'] ); ?></p>
			<span class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-primary"><?php echo esc_html( $fc_card['link'] ); ?> <?php echo fc_icon( 'arrow', 'w-4 h-4 transition group-hover:translate-x-1' ); // phpcs:ignore ?></span>
		</a>
	<?php endforeach; ?>
</section>
