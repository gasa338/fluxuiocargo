<?php
/**
 * Najnoviji utovari u karticama (blok "fc_najnovije" u sekciji patterns/najnovije.php).
 * Poštuje prava: gost vidi listu samo ako je to uključeno u opcijama, firma se vidi samo članovima.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_user_logged_in() && ! fc_guests_can_see_list() ) {
	return;
}
$fc_result = fc_query_loads( array( 'sort' => 'new' ), 1, (int) ( $args['broj'] ?? 6 ) );

fc_view(
	'berza/views/kartice',
	array(
		'items'    => $fc_result['items'],
		'raspored' => 'kartice',
		'can_view' => fc_user_can_view_details(),
		'prazno'   => __( 'Trenutno nema novih utovara.', 'fluxiocargo' ),
	)
);
