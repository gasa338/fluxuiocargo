<?php
/**
 * CPT POSAO (fc_posao) – posao između nalogodavca i prevoznika za jedan oglas (modul poslovi/). Nije javan.
 *
 *   post_parent   oglas (utovar ili slobodan kamion)
 *   post_author   ko je napravio posao (ponudu ili prihvatanje)
 *   post_content  poruka uz ponudu tereta
 *   post_title    "Posao #ID – oglas"
 *   meta          spisak u fc_posao_polja() + polja NALOGA (_fc_nalog_*) i POTVRDE (_fc_potvrda_*)
 *                 čija su imena u poslovi/inc/dokumenti.php (fc_job_order_fields / fc_job_confirm_fields)
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Meta polja posla.
 *
 * @return array
 */
function fc_posao_polja() {
	$p = __( 'Posao', 'fluxiocargo' );
	$d = __( 'Dokumenti i tok', 'fluxiocargo' );
	return array(
		'_fc_kind'               => array( 'label' => __( 'Vrsta oglasa', 'fluxiocargo' ), 'type' => 'text', 'default' => 'load', 'grupa' => $p ),
		'_fc_status'             => array( 'label' => __( 'Status', 'fluxiocargo' ), 'type' => 'select', 'options' => fc_job_statuses(), 'default' => 'reserved', 'grupa' => $p ),
		'_fc_origin'             => array( 'label' => __( 'Nastao iz', 'fluxiocargo' ), 'type' => 'select', 'options' => array( 'application' => __( 'Prihvaćena prijava', 'fluxiocargo' ), 'claim' => __( 'Preuzimanje jednim klikom', 'fluxiocargo' ), 'offer' => __( 'Ponuda nalogodavca', 'fluxiocargo' ) ), 'default' => 'application', 'grupa' => $p ),
		'_fc_shipper_company_id' => array( 'label' => __( 'Nalogodavac (ID firme)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $p ),
		'_fc_carrier_company_id' => array( 'label' => __( 'Prevoznik (ID firme)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $p ),
		'_fc_owner_company_id'   => array( 'label' => __( 'Firma oglašivača (ID)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $p ),
		'_fc_application_id'     => array( 'label' => __( 'Prijava (ID)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $p ),
		'_fc_price'              => array( 'label' => __( 'Cena', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $p ),
		'_fc_currency'           => array( 'label' => __( 'Valuta', 'fluxiocargo' ), 'type' => 'select', 'options' => fc_currencies(), 'default' => 'EUR', 'grupa' => $p ),
		'_fc_order_no'           => array( 'label' => __( 'Broj naloga', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $d ),
		'_fc_order_at'           => array( 'label' => __( 'Nalog poslat', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $d ),
		'_fc_order_user_id'      => array( 'label' => __( 'Nalog poslao (korisnik)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $d ),
		'_fc_confirmed_at'       => array( 'label' => __( 'Potvrda poslata', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $d ),
		'_fc_confirm_user_id'    => array( 'label' => __( 'Potvrdu poslao (korisnik)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $d ),
		'_fc_completed_at'       => array( 'label' => __( 'Realizovano', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $d ),
		'_fc_cancelled_at'       => array( 'label' => __( 'Otkazano', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $d ),
		'_fc_cancelled_by'       => array( 'label' => __( 'Otkazala firma (ID)', 'fluxiocargo' ), 'type' => 'number', 'grupa' => $d ),
		'_fc_cancel_reason'      => array( 'label' => __( 'Razlog otkazivanja', 'fluxiocargo' ), 'type' => 'text', 'grupa' => $d ),
		'_fc_import_tag'         => array( 'label' => __( 'Oznaka (demo)', 'fluxiocargo' ), 'type' => 'hidden' ),
	);
}

/**
 * Polja dokumenata kao meta polja: _fc_nalog_{polje} i _fc_potvrda_{polje}.
 *
 * @return array
 */
function fc_posao_dokument_polja() {
	$out = array();
	foreach ( fc_job_order_fields() as $kljuc => $f ) {
		$out[ '_fc_nalog_' . $kljuc ] = array( 'label' => $f[0], 'type' => 'select' === $f[1] ? 'select' : ( 'checkbox' === $f[1] ? 'checkbox' : ( 'textarea' === $f[1] ? 'textarea' : 'text' ) ), 'options' => $f[4] ?? array(), 'grupa' => __( 'Nalog za prevoz', 'fluxiocargo' ) );
	}
	foreach ( fc_job_confirm_fields() as $kljuc => $f ) {
		$out[ '_fc_potvrda_' . $kljuc ] = array( 'label' => $f[0], 'type' => 'checkbox' === $f[1] ? 'checkbox' : ( 'textarea' === $f[1] ? 'textarea' : 'text' ), 'grupa' => __( 'Potvrda prevoza', 'fluxiocargo' ) );
	}
	return $out;
}

add_action(
	'init',
	function () {
		register_post_type(
			'fc_posao',
			array(
				'labels'       => array(
					'name'          => __( 'Poslovi', 'fluxiocargo' ),
					'singular_name' => __( 'Posao', 'fluxiocargo' ),
					'menu_name'     => __( 'Poslovi', 'fluxiocargo' ),
					'all_items'     => __( 'Poslovi', 'fluxiocargo' ),
					'edit_item'     => __( 'Posao', 'fluxiocargo' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => 'fc-companies',
				'supports'     => array( 'title', 'editor', 'author' ),
				'capabilities' => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap' => true,
			)
		);
		fc_meta_registruj( 'fc_posao', array_merge( fc_posao_polja(), fc_posao_dokument_polja() ) );
	},
	20
);

add_action(
	'add_meta_boxes_fc_posao',
	function () {
		add_meta_box( 'fc_posao_podaci', __( 'Podaci posla', 'fluxiocargo' ), fn( $post ) => fc_meta_box( $post, fc_posao_polja() ), 'fc_posao', 'normal', 'high' );
		add_meta_box( 'fc_posao_dokumenti', __( 'Nalog za prevoz i potvrda prevoza', 'fluxiocargo' ), fn( $post ) => fc_meta_box( $post, fc_posao_dokument_polja() ), 'fc_posao', 'normal' );
	}
);
add_action( 'save_post_fc_posao', fn( $id ) => fc_meta_sacuvaj( $id, array_merge( fc_posao_polja(), fc_posao_dokument_polja() ) ) );

/**
 * Kolone liste poslova u adminu.
 */
add_filter(
	'manage_fc_posao_posts_columns',
	fn( $c ) => array(
		'cb'        => $c['cb'],
		'title'     => __( 'Posao', 'fluxiocargo' ),
		'fc_strane' => __( 'Nalogodavac → prevoznik', 'fluxiocargo' ),
		'fc_status' => __( 'Status', 'fluxiocargo' ),
		'date'      => __( 'Datum', 'fluxiocargo' ),
	)
);
add_action(
	'manage_fc_posao_posts_custom_column',
	function ( $col, $id ) {
		$job = fc_get_job( $id );
		if ( 'fc_strane' === $col ) {
			echo esc_html( $job->shipper_name . ' → ' . $job->carrier_name );
		} elseif ( 'fc_status' === $col ) {
			echo '<span class="fc-meta-oznaka-status">' . esc_html( fc_job_statuses()[ $job->status ] ?? $job->status ) . '</span>';
		}
	},
	10,
	2
);
