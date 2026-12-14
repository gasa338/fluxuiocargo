<?php
/**
 * Početni podaci za šifarnike - preuzeti iz starog sajta (tabele dp_categories,
 * dp_trailers, dp_warehouses_types). Treći element je ID iz stare baze (legacy_id)
 * i koristi se pri migraciji starih oglasa.
 *
 * Upisuju se samo ako je grupa prazna, tako da ponovna aktivacija teme ne pravi duplikate.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Upisuje podrazumevane šifarnike.
 */
function fc_seed_lookups() {
	global $wpdb;

	$defaults = apply_filters(
		'fc_default_lookups',
		array(
			// [ naziv sr, naziv en, legacy_id ].
			'vehicle_type'   => array(
				array( 'Vozilo do 3,5t', 'Vehicle up to 3.5t', 1 ),
				array( 'Kamion do 7,5t', 'Truck up to 7.5t', 2 ),
				array( 'Kamion do 12t', 'Truck up to 12t', 3 ),
				array( 'Prikoličar', 'Truck with trailer', 4 ),
				array( 'Šleper', 'Semi-trailer truck', 5 ),
			),
			'trailer_type'   => array(
				array( 'Autopodizač', 'Forklift', 1 ),
				array( 'Autotransporter', 'Car transporter', 2 ),
				array( 'Cerada', 'Tarpaulin', 3 ),
				array( 'Cisterna', 'Tank', 4 ),
				array( 'Coil korito', 'Coil trough', 5 ),
				array( 'Hladnjača', 'Frigo', 6 ),
				array( 'Jumbo', 'Jumbo', 7 ),
				array( 'Kiper', 'Dump truck', 8 ),
				array( 'Kontejner', 'Container', 10 ),
				array( 'Labudica', 'Low loader', 11 ),
				array( 'Mega', 'Mega', 12 ),
				array( 'Otvoren kamion', 'Open truck', 13 ),
				array( 'Platforma', 'Platform', 14 ),
				array( 'Pokretni pod', 'Walking floor', 15 ),
				array( 'Sandučar', 'Box', 17 ),
				array( 'Silos', 'Silo', 18 ),
				array( 'Specijalan kamion', 'Special truck', 19 ),
				array( 'Tautlajner', 'Tautliner', 20 ),
				array( 'Tegljač', 'Towing truck', 21 ),
				array( 'Termo', 'Thermo', 23 ),
				array( 'Tandem', 'Tandem', 24 ),
			),
			'warehouse_type' => array(
				array( 'Blokovno skladište', 'Block storage', 1 ),
				array( 'Grejano skladište', 'Heated warehouse', 2 ),
				array( 'Otvoreno carinsko skladište', 'Open customs warehouse', 3 ),
				array( 'Silos', 'Silo', 4 ),
				array( 'Skladište za opasnu robu', 'Warehouse for dangerous goods', 5 ),
				array( 'Skladište za smrznutu robu', 'Warehouse for frozen goods', 6 ),
				array( 'Slobodno skladište', 'Open storage space', 7 ),
			),
		)
	);

	foreach ( $defaults as $group => $items ) {
		$count = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . fc_table( 'lookups' ) . ' WHERE group_key = %s', $group ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		if ( $count > 0 ) {
			continue;
		}
		foreach ( $items as $i => $item ) {
			$id = fc_insert_lookup( $group, $item[0], $item[1], $i + 1 );
			if ( ! empty( $item[2] ) ) {
				$wpdb->update( fc_table( 'lookups' ), array( 'legacy_id' => (int) $item[2] ), array( 'id' => $id ) );
			}
		}
	}
}
