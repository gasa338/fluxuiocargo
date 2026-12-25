<?php
/**
 * TAKSONOMIJE – šifarnici berze kao standardne WordPress taksonomije (Berza → Tipovi vozila … u adminu).
 *
 *   fc_tip_vozila    Tip vozila             utovar (traženo, više), slobodan kamion, vozilo u voznom parku
 *   fc_nadogradnja   Nadgradnja / prikolica utovar (traženo, više), slobodan kamion, vozilo
 *   fc_tip_skladista Tip skladišta          skladište
 *   fc_tip_usluge    Tip usluge             usluga
 *
 * Term meta: fc_naziv_en (engleski naziv), fc_legacy_id (ID na starom sajtu – JSON uvoz), fc_redosled.
 *
 * Funkcije (ista imena kao ranije – ostatak koda radi sa ID-em terma):
 *   fc_lookup_groups()          grupa => naziv            fc_lookup_taxonomy( $group )  grupa => taksonomija
 *   fc_get_lookups( $group )    [term_id => naziv]        fc_lookup_name( $id ), fc_lookup_names( $ids )
 *   fc_lookup_by_legacy( $group, $legacy_id )            term_id po ID-u sa starog sajta
 *   fc_seed_lookups()           podrazumevani termini (pri aktivaciji teme)
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Grupe šifarnika (ključ grupe => naziv).
 *
 * @return array
 */
function fc_lookup_groups() {
	return array(
		'vehicle_type'   => __( 'Tip vozila', 'fluxiocargo' ),
		'trailer_type'   => __( 'Nadgradnja / prikolica', 'fluxiocargo' ),
		'warehouse_type' => __( 'Tip skladišta', 'fluxiocargo' ),
		'service_type'   => __( 'Tip usluge', 'fluxiocargo' ),
	);
}

/**
 * Taksonomija za grupu.
 *
 * @param string $group Grupa.
 * @return string
 */
function fc_lookup_taxonomy( $group ) {
	$mapa = array(
		'vehicle_type'   => 'fc_tip_vozila',
		'trailer_type'   => 'fc_nadogradnja',
		'warehouse_type' => 'fc_tip_skladista',
		'service_type'   => 'fc_tip_usluge',
	);
	return $mapa[ $group ] ?? '';
}

add_action(
	'init',
	function () {
		$taksonomije = array(
			'fc_tip_vozila'    => array( __( 'Tipovi vozila', 'fluxiocargo' ), __( 'Tip vozila', 'fluxiocargo' ), array( 'fc_load', 'fc_truck', 'fc_vozilo' ) ),
			'fc_nadogradnja'   => array( __( 'Nadgradnje', 'fluxiocargo' ), __( 'Nadgradnja', 'fluxiocargo' ), array( 'fc_load', 'fc_truck', 'fc_vozilo' ) ),
			'fc_tip_skladista' => array( __( 'Tipovi skladišta', 'fluxiocargo' ), __( 'Tip skladišta', 'fluxiocargo' ), array( 'fc_warehouse' ) ),
			'fc_tip_usluge'    => array( __( 'Tipovi usluga', 'fluxiocargo' ), __( 'Tip usluge', 'fluxiocargo' ), array( 'fc_service' ) ),
		);
		foreach ( $taksonomije as $taksonomija => $t ) {
			register_taxonomy(
				$taksonomija,
				$t[2],
				array(
					'labels'            => array(
						'name'          => $t[0],
						'singular_name' => $t[1],
						'menu_name'     => $t[0],
						'all_items'     => $t[0],
						'add_new_item'  => __( 'Dodaj', 'fluxiocargo' ) . ' – ' . $t[1],
						'edit_item'     => $t[1],
					),
					'public'            => false,
					'show_ui'           => true,
					'show_in_menu'      => false, // Linkovi su u meniju "Berza" (admin/admin.php).
					'show_in_rest'      => true,
					'show_admin_column' => true,
					'hierarchical'      => true,  // Čekiranje u editoru (kao kategorije).
					'rewrite'           => false,
				)
			);
		}
		foreach ( array_keys( $taksonomije ) as $taksonomija ) {
			register_term_meta( $taksonomija, 'fc_naziv_en', array( 'type' => 'string', 'single' => true, 'show_in_rest' => true ) );
			register_term_meta( $taksonomija, 'fc_legacy_id', array( 'type' => 'integer', 'single' => true, 'show_in_rest' => true ) );
			register_term_meta( $taksonomija, 'fc_redosled', array( 'type' => 'integer', 'single' => true, 'show_in_rest' => true ) );
		}
	},
	5
);

/**
 * Jezik naziva (sr/en). Engleski samo ako se uključi filterom.
 *
 * @return string
 */
function fc_lookup_lang() {
	return apply_filters( 'fc_lookup_lang', 'sr' );
}

/**
 * Stavke grupe [term_id => naziv], po redosledu.
 *
 * @param string $group Grupa.
 * @return array
 */
function fc_get_lookups( $group ) {
	$termini = get_terms(
		array(
			'taxonomy'   => fc_lookup_taxonomy( $group ),
			'hide_empty' => false,
		)
	);
	$termini = is_wp_error( $termini ) ? array() : $termini;
	// Redosled iz term meta fc_redosled (termin bez redosleda ide na kraj).
	usort(
		$termini,
		function ( $a, $b ) {
			$ra = (int) get_term_meta( $a->term_id, 'fc_redosled', true );
			$rb = (int) get_term_meta( $b->term_id, 'fc_redosled', true );
			return ( $ra ? $ra : 999 ) <=> ( $rb ? $rb : 999 );
		}
	);
	$out = array();
	foreach ( $termini as $term ) {
		$out[ (int) $term->term_id ] = fc_lookup_name( $term );
	}
	return $out;
}

/**
 * Naziv stavke.
 *
 * @param int|WP_Term $id Term ID ili term.
 * @return string
 */
function fc_lookup_name( $id ) {
	$term = $id instanceof WP_Term ? $id : ( (int) $id ? get_term( (int) $id ) : null );
	if ( ! $term || is_wp_error( $term ) ) {
		return '';
	}
	$en = 'en' === fc_lookup_lang() ? (string) get_term_meta( $term->term_id, 'fc_naziv_en', true ) : '';
	return $en ? $en : $term->name;
}

/**
 * Nazivi za više ID-eva.
 *
 * @param array  $ids Term ID-evi.
 * @param string $sep Separator.
 * @return string
 */
function fc_lookup_names( $ids, $sep = ', ' ) {
	return implode( $sep, array_filter( array_map( 'fc_lookup_name', (array) $ids ) ) );
}

/**
 * Term po ID-u sa starog sajta (JSON uvoz, migracija).
 *
 * @param string $group     Grupa.
 * @param int    $legacy_id Stari ID.
 * @return int
 */
function fc_lookup_by_legacy( $group, $legacy_id ) {
	$termini = get_terms(
		array(
			'taxonomy'   => fc_lookup_taxonomy( $group ),
			'hide_empty' => false,
			'fields'     => 'ids',
			'number'     => 1,
			'meta_key'   => 'fc_legacy_id', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value' => (int) $legacy_id, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	return is_wp_error( $termini ) || ! $termini ? 0 : (int) $termini[0];
}

/**
 * Podrazumevani termini (samo ako taksonomija nema nijedan termin).
 */
function fc_seed_lookups() {
	$podaci = array(
		// [ naziv sr, naziv en, ID na starom sajtu ].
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
		'service_type'   => array(
			array( 'Carinjenje', 'Customs clearance', 0 ),
			array( 'Špedicija', 'Freight forwarding', 0 ),
			array( 'Osiguranje robe', 'Cargo insurance', 0 ),
			array( 'Pretovar i manipulacija', 'Transshipment and handling', 0 ),
			array( 'Servis i šlep služba', 'Truck service and towing', 0 ),
			array( 'Iznajmljivanje vozila', 'Vehicle rental', 0 ),
			array( 'Ostalo', 'Other', 0 ),
		),
	);
	foreach ( $podaci as $group => $stavke ) {
		$taksonomija = fc_lookup_taxonomy( $group );
		if ( ! taxonomy_exists( $taksonomija ) || wp_count_terms( array( 'taxonomy' => $taksonomija, 'hide_empty' => false ) ) > 0 ) {
			continue;
		}
		foreach ( $stavke as $i => $s ) {
			$term = wp_insert_term( $s[0], $taksonomija, array( 'slug' => sanitize_title( remove_accents( $s[0] ) ) ) );
			if ( is_wp_error( $term ) ) {
				continue;
			}
			update_term_meta( $term['term_id'], 'fc_naziv_en', $s[1] );
			update_term_meta( $term['term_id'], 'fc_legacy_id', (int) $s[2] );
			update_term_meta( $term['term_id'], 'fc_redosled', $i + 1 );
		}
	}
}

/**
 * Polja "Naziv (EN)", "ID na starom sajtu" i "Redosled" na ekranu terma (standardni term meta).
 */
foreach ( array( 'fc_tip_vozila', 'fc_nadogradnja', 'fc_tip_skladista', 'fc_tip_usluge' ) as $fc_tax ) {
	add_action(
		$fc_tax . '_edit_form_fields',
		function ( $term ) {
			$polja = array(
				'fc_naziv_en'  => __( 'Naziv (EN)', 'fluxiocargo' ),
				'fc_legacy_id' => __( 'ID na starom sajtu / u JSON uvozu', 'fluxiocargo' ),
				'fc_redosled'  => __( 'Redosled', 'fluxiocargo' ),
			);
			wp_nonce_field( 'fc_term_meta', 'fc_term_meta_nonce' );
			foreach ( $polja as $kljuc => $naziv ) {
				echo '<tr class="form-field"><th scope="row"><label for="' . esc_attr( $kljuc ) . '">' . esc_html( $naziv ) . '</label></th><td><input type="text" id="' . esc_attr( $kljuc ) . '" name="' . esc_attr( $kljuc ) . '" value="' . esc_attr( (string) get_term_meta( $term->term_id, $kljuc, true ) ) . '"></td></tr>';
			}
		}
	);
	add_action(
		'edited_' . $fc_tax,
		function ( $term_id ) {
			if ( ! isset( $_POST['fc_term_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['fc_term_meta_nonce'] ), 'fc_term_meta' ) ) {
				return;
			}
			update_term_meta( $term_id, 'fc_naziv_en', sanitize_text_field( wp_unslash( $_POST['fc_naziv_en'] ?? '' ) ) );
			update_term_meta( $term_id, 'fc_legacy_id', absint( $_POST['fc_legacy_id'] ?? 0 ) );
			update_term_meta( $term_id, 'fc_redosled', absint( $_POST['fc_redosled'] ?? 0 ) );
		}
	);
}
