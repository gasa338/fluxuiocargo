<?php
/**
 * Lista oglasa kao kartice (mreža) ili redovi (jedan ispod drugog). Args: items, raspored, can_view, mine, prazno.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_items    = (array) ( $args['items'] ?? array() );
$fc_raspored = 'lista' === ( $args['raspored'] ?? 'kartice' ) ? 'lista' : 'kartice';

if ( ! $fc_items ) {
	echo '<div class="fc-card py-14 text-center text-muted-foreground">' . esc_html( $args['prazno'] ?? __( 'Nema oglasa za izabrane filtere.', 'fluxiocargo' ) ) . '</div>';
	return;
}
?>
<div class="<?php echo 'lista' === $fc_raspored ? 'flex flex-col gap-3' : ( 2 === (int) ( $args['kolone'] ?? 3 ) ? 'grid gap-5 sm:grid-cols-2' : 'grid gap-5 sm:grid-cols-2 xl:grid-cols-3' ); ?>">
	<?php foreach ( $fc_items as $fc_row ) : ?>
		<?php
		fc_view(
			'berza/views/kartica',
			array(
				'row'      => $fc_row,
				'raspored' => $fc_raspored,
				'can_view' => ! empty( $args['can_view'] ),
				'mine'     => ! empty( $args['mine'] ),
			)
		);
		?>
	<?php endforeach; ?>
</div>
