<?php
/**
 * CPT PRIJAVA (fc_prijava) – prijava firme na tuđi oglas (poruka + cena) ili ekskluzivno preuzimanje. Nije javan.
 *
 *   post_parent   oglas na koji se firma prijavila
 *   post_author   korisnik koji je poslao prijavu
 *   post_content  poruka
 *   post_date     vreme slanja, post_modified – poslednja promena
 *   meta          spisak u fc_prijava_polja()
 *
 * Logika prijava (prihvatanje, odbijanje, preuzimanje): berza/inc/prijave.php.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Meta polja prijave.
 *
 * @return array
 */
function fc_prijava_polja() {
	return array(
		'_fc_kind'             => array( 'label' => __( 'Vrsta oglasa', 'fluxiocargo' ), 'type' => 'text' ),
		'_fc_owner_company_id' => array( 'label' => __( 'Firma oglašivača (ID)', 'fluxiocargo' ), 'type' => 'number' ),
		'_fc_company_id'       => array( 'label' => __( 'Firma koja se prijavila (ID)', 'fluxiocargo' ), 'type' => 'number' ),
		'_fc_type'             => array( 'label' => __( 'Vrsta prijave', 'fluxiocargo' ), 'type' => 'select', 'options' => array( 'apply' => __( 'Prijava (poruka + cena)', 'fluxiocargo' ), 'claim' => __( 'Ekskluzivno preuzimanje', 'fluxiocargo' ) ), 'default' => 'apply' ),
		'_fc_price'            => array( 'label' => __( 'Ponuđena cena', 'fluxiocargo' ), 'type' => 'number' ),
		'_fc_currency'         => array( 'label' => __( 'Valuta', 'fluxiocargo' ), 'type' => 'select', 'options' => fc_currencies(), 'default' => 'EUR' ),
		'_fc_status'           => array( 'label' => __( 'Status', 'fluxiocargo' ), 'type' => 'select', 'options' => fc_application_statuses(), 'default' => 'pending' ),
	);
}

add_action(
	'init',
	function () {
		register_post_type(
			'fc_prijava',
			array(
				'labels'       => array(
					'name'          => __( 'Prijave na oglase', 'fluxiocargo' ),
					'singular_name' => __( 'Prijava', 'fluxiocargo' ),
					'menu_name'     => __( 'Prijave', 'fluxiocargo' ),
					'all_items'     => __( 'Prijave', 'fluxiocargo' ),
					'edit_item'     => __( 'Prijava', 'fluxiocargo' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => 'fc-companies',
				'supports'     => array( 'editor', 'author' ),
				'capabilities' => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap' => true,
			)
		);
		fc_meta_registruj( 'fc_prijava', fc_prijava_polja() );
	}
);

add_action(
	'add_meta_boxes_fc_prijava',
	function () {
		add_meta_box( 'fc_prijava_podaci', __( 'Podaci prijave', 'fluxiocargo' ), fn( $post ) => fc_meta_box( $post, fc_prijava_polja() ), 'fc_prijava', 'normal', 'high' );
	}
);
add_action( 'save_post_fc_prijava', fn( $id ) => fc_meta_sacuvaj( $id, fc_prijava_polja() ) );

/**
 * Prijava kao objekat (isti oblik kao ranije: id, post_id, kind, owner_company_id, company_id, user_id, type,
 * message, price, currency, status, created_at, updated_at + company_name, listing_title, listing_status).
 *
 * @param WP_Post|int $post Prijava.
 * @return object|null
 */
function fc_prijava_objekat( $post ) {
	$post = get_post( $post );
	if ( ! $post || 'fc_prijava' !== $post->post_type ) {
		return null;
	}
	$m       = fc_meta_sve( $post->ID );
	$oglas   = get_post( (int) $post->post_parent );
	$company = (int) ( $m['company_id'] ?? 0 );
	return (object) array(
		'id'               => (int) $post->ID,
		'post_id'          => (int) $post->post_parent,
		'kind'             => (string) ( $m['kind'] ?? '' ),
		'owner_company_id' => (int) ( $m['owner_company_id'] ?? 0 ),
		'company_id'       => $company,
		'user_id'          => (int) $post->post_author,
		'type'             => (string) ( $m['type'] ?? 'apply' ),
		'message'          => $post->post_content,
		'price'            => (float) ( $m['price'] ?? 0 ),
		'currency'         => (string) ( $m['currency'] ?? 'EUR' ),
		'status'           => (string) ( $m['status'] ?? 'pending' ),
		'created_at'       => $post->post_date,
		'updated_at'       => $post->post_modified,
		'company_name'     => $company ? get_the_title( $company ) : '',
		'listing_title'    => $oglas ? $oglas->post_title : '',
		'listing_status'   => $oglas ? $oglas->post_status : '',
	);
}

/**
 * ID-evi prijava po uslovima (WP_Query).
 *
 * @param array $args post_id (oglas), company_id, owner_company_id, status (string|array), exclude_company, limit.
 * @return int[]
 */
function fc_prijava_ids( $args ) {
	$mq = array();
	foreach ( array( 'company_id', 'owner_company_id' ) as $kljuc ) {
		if ( ! empty( $args[ $kljuc ] ) ) {
			$mq[] = array( 'key' => '_fc_' . $kljuc, 'value' => (int) $args[ $kljuc ] );
		}
	}
	if ( ! empty( $args['exclude_company'] ) ) {
		$mq[] = array( 'key' => '_fc_company_id', 'value' => (int) $args['exclude_company'], 'compare' => '!=' );
	}
	if ( ! empty( $args['status'] ) ) {
		$mq[] = array( 'key' => '_fc_status', 'value' => (array) $args['status'], 'compare' => 'IN' );
	}
	$upit = array(
		'post_type'      => 'fc_prijava',
		'post_status'    => 'publish',
		'fields'         => 'ids',
		'posts_per_page' => (int) ( $args['limit'] ?? 100 ),
		'no_found_rows'  => true,
		'orderby'        => 'ID',
		'order'          => 'DESC',
		'meta_query'     => $mq, // phpcs:ignore WordPress.DB.SlowDBQuery
	);
	if ( ! empty( $args['post_id'] ) ) {
		$upit['post_parent'] = (int) $args['post_id'];
	}
	$q = new WP_Query( $upit );
	return array_map( 'intval', $q->posts );
}
