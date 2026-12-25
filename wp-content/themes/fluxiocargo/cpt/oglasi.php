<?php
/**
 * OGLASI – zajedničko za 4 CPT-a oglasa (cpt/utovar.php, kamion.php, skladiste.php, usluga.php).
 *
 * Oglas = post (naslov, URL, opis, autor, datum objave) + META POLJA (_fc_*) + taksonomije (tip vozila…).
 * Meta polja su izvor podataka (vide se i menjaju u adminu). Za brzu pretragu postoji i INDEKS: tabela
 * wp_fc_listing_{loads|trucks|warehouses|services} koju fc_listing_index_sync() puni iz meta polja posle
 * svakog čuvanja (forma na sajtu, admin, uvoz). Indeks se nikad ne menja ručno.
 *
 * Funkcije ovde:
 *   fc_oglas_zajednicka_polja()      meta polja koja imaju sve vrste oglasa
 *   fc_oglas_registruj_cpt( $kind )  register_post_type za vrstu iz fc_listing_kinds()
 *   fc_oglas_meta_box( $post )       meta box "Podaci oglasa" za bilo koju vrstu
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Meta polja koja imaju sve vrste oglasa.
 *
 * @return array
 */
function fc_oglas_zajednicka_polja() {
	$g = __( 'Oglas', 'fluxiocargo' );
	return array(
		'_fc_code'          => array( 'label' => __( 'Šifra oglasa', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $g ),
		'_fc_company_id'    => array( 'label' => __( 'Firma (ID)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $g ),
		'_fc_contact_pref'  => array( 'label' => __( 'Način kontakta', 'fluxiocargo' ), 'type' => 'select', 'options' => fc_contact_prefs(), 'default' => '0', 'grupa' => $g ),
		'_fc_allow_claim'   => array( 'label' => __( 'Dozvoli ekskluzivno preuzimanje', 'fluxiocargo' ), 'type' => 'checkbox', 'default' => 1, 'grupa' => $g ),
		'_fc_views'         => array( 'label' => __( 'Broj pregleda', 'fluxiocargo' ), 'type' => 'number', 'grupa' => __( 'Status', 'fluxiocargo' ) ),
		'_fc_promo_until'   => array( 'label' => __( 'Istaknut do (Unix vreme)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => __( 'Status', 'fluxiocargo' ) ),
		'_fc_claim_company' => array( 'label' => __( 'Dodeljen firmi (ID)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => __( 'Status', 'fluxiocargo' ), 'opis' => __( '0 = slobodan.', 'fluxiocargo' ) ),
		'_fc_claim_type'    => array( 'label' => __( 'Način dodele', 'fluxiocargo' ), 'type' => 'select', 'options' => array( '' => '—', 'claim' => __( 'Preuzeto jednim klikom', 'fluxiocargo' ), 'accepted' => __( 'Prihvaćena prijava', 'fluxiocargo' ), 'offer' => __( 'Prihvaćena ponuda', 'fluxiocargo' ) ), 'grupa' => __( 'Status', 'fluxiocargo' ) ),
		'_fc_claim_at'      => array( 'label' => __( 'Dodeljen', 'fluxiocargo' ), 'type' => 'text', 'grupa' => __( 'Status', 'fluxiocargo' ) ),
		'_fc_source'        => array( 'label' => __( 'Izvor', 'fluxiocargo' ), 'type' => 'text', 'default' => 'site', 'grupa' => __( 'Uvoz', 'fluxiocargo' ), 'opis' => __( 'site = objavljeno na sajtu; ime izvora za JSON uvoz.', 'fluxiocargo' ) ),
		'_fc_external_id'   => array( 'label' => __( 'ID u izvoru', 'fluxiocargo' ), 'type' => 'text', 'grupa' => __( 'Uvoz', 'fluxiocargo' ) ),
		'_fc_legacy_id'     => array( 'label' => __( 'ID na starom sajtu', 'fluxiocargo' ), 'type' => 'hidden' ),
		'_fc_import_tag'    => array( 'label' => __( 'Oznaka uvoza', 'fluxiocargo' ), 'type' => 'hidden' ),
	);
}

/**
 * Registruje CPT vrste oglasa.
 *
 * @param string $kind load | truck | warehouse | service.
 */
function fc_oglas_registruj_cpt( $kind ) {
	$k = fc_listing_kind( $kind );
	register_post_type(
		$k['post_type'],
		apply_filters(
			'fc_listing_post_type_args',
			array(
				'labels'              => array(
					'name'               => $k['plural'],
					'singular_name'      => $k['label'],
					'menu_name'          => $k['plural'],
					'all_items'          => $k['plural'],
					'add_new_item'       => $k['add'],
					'edit_item'          => $k['label'],
					'search_items'       => __( 'Pretraga', 'fluxiocargo' ),
					'not_found'          => __( 'Nema oglasa.', 'fluxiocargo' ),
					'not_found_in_trash' => __( 'Nema oglasa u otpadu.', 'fluxiocargo' ),
				),
				'public'              => true,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => 'fc-companies',
				'show_in_nav_menus'   => false,
				'show_in_rest'        => false,
				'has_archive'         => false,
				'rewrite'             => array(
					'slug'       => $k['slug'],
					'with_front' => false,
				),
				'supports'            => array( 'title', 'editor', 'author' ),
			),
			$kind
		)
	);
	fc_meta_registruj( $k['post_type'], fc_listing_meta_polja( $kind ) );
}

/**
 * Spisak meta polja vrste (zajednička + polja vrste iz cpt/{vrsta}.php).
 *
 * @param string $kind Vrsta.
 * @return array
 */
function fc_listing_meta_polja( $kind ) {
	$funkcije = array(
		'load'      => 'fc_utovar_polja',
		'truck'     => 'fc_kamion_polja',
		'warehouse' => 'fc_skladiste_polja',
		'service'   => 'fc_usluga_polja',
	);
	$vrsta = isset( $funkcije[ $kind ] ) && function_exists( $funkcije[ $kind ] ) ? call_user_func( $funkcije[ $kind ] ) : array();
	return array_merge( $vrsta, fc_oglas_zajednicka_polja() );
}

/**
 * Meta box "Podaci oglasa" (admin) za sve vrste.
 */
add_action(
	'add_meta_boxes',
	function ( $post_type, $post ) {
		$kind = fc_listing_kind_by_post_type( $post_type );
		if ( $kind ) {
			add_meta_box( 'fc_oglas_podaci', __( 'Podaci oglasa', 'fluxiocargo' ), fn( $p ) => fc_meta_box( $p, fc_listing_meta_polja( $kind ) ), $post_type, 'normal', 'high' );
		}
	},
	10,
	2
);

/**
 * Čuvanje iz admina: meta polja → indeks za pretragu.
 */
add_action(
	'save_post',
	function ( $post_id, $post ) {
		$kind = fc_listing_kind_by_post_type( $post->post_type );
		if ( ! $kind || wp_is_post_revision( $post_id ) ) {
			return;
		}
		fc_meta_sacuvaj( $post_id, fc_listing_meta_polja( $kind ) );
		fc_listing_index_sync( $post_id );
	},
	20,
	2
);
