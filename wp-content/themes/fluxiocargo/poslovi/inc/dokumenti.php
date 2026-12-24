<?php
/**
 * DOKUMENTI POSLA – nalog za prevoz (nalogodavac) i potvrda prevoza (prevoznik).
 *
 * Polja su opisana nizom (fc_job_order_fields / fc_job_confirm_fields) – forma, čuvanje, prikaz i štampa
 * rade automatski. Novo polje = novi red (ili filter fc_job_order_fields / fc_job_confirm_fields).
 * Svako polje: [ naziv, tip (text|textarea|date|number|select|checkbox), obavezno, širina (1|2), opcije ].
 *
 * Štampa / PDF iz pregledača: ?fc_dokument={id}&vrsta=nalog|potvrda (samo strane u poslu i administrator).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Polja naloga za prevoz.
 *
 * @return array
 */
function fc_job_order_fields() {
	return apply_filters(
		'fc_job_order_fields',
		array(
			'utovar_adresa'   => array( __( 'Mesto i adresa utovara', 'fluxiocargo' ), 'text', true, 2 ),
			'utovar_datum'    => array( __( 'Datum utovara', 'fluxiocargo' ), 'date', true, 1 ),
			'utovar_vreme'    => array( __( 'Vreme utovara (od–do)', 'fluxiocargo' ), 'text', false, 1 ),
			'utovar_kontakt'  => array( __( 'Kontakt na utovaru (ime, telefon)', 'fluxiocargo' ), 'text', false, 2 ),
			'istovar_adresa'  => array( __( 'Mesto i adresa istovara', 'fluxiocargo' ), 'text', true, 2 ),
			'istovar_datum'   => array( __( 'Datum istovara', 'fluxiocargo' ), 'date', false, 1 ),
			'istovar_vreme'   => array( __( 'Vreme istovara (od–do)', 'fluxiocargo' ), 'text', false, 1 ),
			'istovar_kontakt' => array( __( 'Kontakt na istovaru (ime, telefon)', 'fluxiocargo' ), 'text', false, 2 ),
			'roba'            => array( __( 'Roba (opis, pakovanje)', 'fluxiocargo' ), 'textarea', true, 2 ),
			'tezina'          => array( __( 'Težina (t)', 'fluxiocargo' ), 'number', false, 1 ),
			'ldm'             => array( __( 'Dužina / LDM (m)', 'fluxiocargo' ), 'number', false, 1 ),
			'palete'          => array( __( 'Broj paleta', 'fluxiocargo' ), 'number', false, 1 ),
			'vozilo'          => array( __( 'Traženo vozilo / nadgradnja', 'fluxiocargo' ), 'text', false, 1 ),
			'cena'            => array( __( 'Cena prevoza', 'fluxiocargo' ), 'number', true, 1 ),
			'valuta'          => array( __( 'Valuta', 'fluxiocargo' ), 'select', true, 1, fc_currencies() ),
			'rok_placanja'    => array( __( 'Rok plaćanja (dana od prijema dokumenata)', 'fluxiocargo' ), 'number', false, 1 ),
			'carina'          => array( __( 'Carinjenje (izvozno / uvozno mesto)', 'fluxiocargo' ), 'text', false, 1 ),
			'dokumenta'       => array( __( 'Potrebna dokumenta (CMR, faktura, sertifikati…)', 'fluxiocargo' ), 'text', false, 2 ),
			'napomena'        => array( __( 'Posebni uslovi i napomena', 'fluxiocargo' ), 'textarea', false, 2 ),
		)
	);
}

/**
 * Polja potvrde prevoza.
 *
 * @return array
 */
function fc_job_confirm_fields() {
	return apply_filters(
		'fc_job_confirm_fields',
		array(
			'kamion'    => array( __( 'Registracija kamiona', 'fluxiocargo' ), 'text', true, 1 ),
			'prikolica' => array( __( 'Registracija prikolice', 'fluxiocargo' ), 'text', false, 1 ),
			'vozac'     => array( __( 'Ime i prezime vozača', 'fluxiocargo' ), 'text', true, 1 ),
			'telefon'   => array( __( 'Telefon vozača', 'fluxiocargo' ), 'text', true, 1 ),
			'dolazak'   => array( __( 'Planirani dolazak na utovar (datum i vreme)', 'fluxiocargo' ), 'text', false, 2 ),
			'napomena'  => array( __( 'Napomena prevoznika', 'fluxiocargo' ), 'textarea', false, 2 ),
			'prihvatam' => array( __( 'Prihvatam uslove iz naloga za prevoz', 'fluxiocargo' ), 'checkbox', true, 2 ),
		)
	);
}

/**
 * Predlog vrednosti naloga iz oglasa i prihvaćene ponude (nalogodavac ih menja pre slanja).
 *
 * @param object $job Posao.
 * @return array
 */
function fc_job_order_defaults( $job ) {
	$row = fc_listing_row( (int) $job->post_id );
	$out = array(
		'cena'         => (float) $job->price ? fc_format_num( $job->price ) : '',
		'valuta'       => $job->currency ? $job->currency : 'EUR',
		'rok_placanja' => (int) fc_option( 'jobs_payment_days', 30 ),
	);
	if ( $row && 'load' === $row->kind ) {
		$mesto = function ( $strana ) use ( $row ) {
			return trim( implode( ', ', array_filter( array( $row->{$strana . '_address'} ?? '', trim( $row->{$strana . '_zip'} . ' ' . $row->{$strana . '_city'} ), fc_country_name( $row->{$strana . '_country'} ) ) ) ) );
		};
		$out = array_merge(
			$out,
			array(
				'utovar_adresa'  => $mesto( 'from' ),
				'utovar_datum'   => (string) $row->from_date,
				'istovar_adresa' => $mesto( 'to' ),
				'istovar_datum'  => (string) $row->to_date,
				'roba'           => (string) $row->description,
				'tezina'         => (float) $row->weight_t ? fc_format_num( $row->weight_t ) : '',
				'ldm'            => (float) $row->length_m ? fc_format_num( $row->length_m ) : '',
				'palete'         => (int) $row->pallets ? (int) $row->pallets : '',
				'vozilo'         => trim( fc_lookup_names( (array) ( $row->vehicle_ids ?? array() ) ) . ' / ' . fc_lookup_names( (array) ( $row->trailer_ids ?? array() ) ), ' /' ),
			)
		);
		if ( ! (float) $job->price && (float) $row->price ) {
			$out['cena']   = fc_format_num( $row->price );
			$out['valuta'] = $row->currency;
		}
	} elseif ( $row && 'truck' === $row->kind ) {
		$out['utovar_adresa'] = trim( $row->from_zip . ' ' . $row->from_city . ', ' . fc_country_name( $row->from_country ) );
		$out['utovar_datum']  = (string) $row->date_from;
		if ( $row->to_city ) {
			$out['istovar_adresa'] = trim( $row->to_zip . ' ' . $row->to_city . ', ' . fc_country_name( $row->to_country ) );
		}
	}
	return apply_filters( 'fc_job_order_defaults', $out, $job, $row );
}

/**
 * Predlog potvrde iz voznog parka prevoznika (prvo aktivno vozilo).
 *
 * @param object $job Posao.
 * @return array
 */
function fc_job_confirm_defaults( $job ) {
	$out = array();
	if ( function_exists( 'fc_get_company_vehicles' ) ) {
		$vozila = fc_get_company_vehicles( (int) $job->carrier_company_id );
		if ( $vozila ) {
			$out['kamion'] = (string) $vozila[0]->plate;
		}
	}
	return $out;
}

/**
 * Čisti vrednosti forme po definiciji polja.
 *
 * @param array $fields Definicija.
 * @param array $raw    Unos.
 * @return array|WP_Error
 */
function fc_job_clean_fields( $fields, $raw ) {
	$out = array();
	foreach ( $fields as $key => $f ) {
		$v = $raw[ $key ] ?? '';
		switch ( $f[1] ) {
			case 'textarea':
				$v = sanitize_textarea_field( $v );
				break;
			case 'date':
				$v = (string) fc_clean_date( $v );
				break;
			case 'number':
				$v = '' === trim( (string) $v ) ? '' : fc_format_num( fc_num( $v ) );
				break;
			case 'select':
				$v = isset( $f[4][ $v ] ) ? $v : '';
				break;
			case 'checkbox':
				$v = empty( $v ) ? '' : '1';
				break;
			default:
				$v = sanitize_text_field( $v );
		}
		if ( $f[2] && '' === $v ) {
			return new WP_Error( 'required_fields', $f[0] );
		}
		$out[ $key ] = $v;
	}
	return $out;
}

/**
 * Broj naloga: NP-2026-00042.
 *
 * @param object $job Posao.
 * @return string
 */
function fc_job_order_number( $job ) {
	return apply_filters( 'fc_job_order_number', 'NP-' . wp_date( 'Y' ) . '-' . str_pad( (string) $job->id, 5, '0', STR_PAD_LEFT ), $job );
}

/**
 * Vrednost polja za prikaz.
 *
 * @param array  $f Definicija polja.
 * @param string $v Vrednost.
 * @return string
 */
function fc_job_field_display( $f, $v ) {
	if ( '' === (string) $v ) {
		return '—';
	}
	if ( 'date' === $f[1] ) {
		return fc_date( $v );
	}
	if ( 'checkbox' === $f[1] ) {
		return __( 'Da', 'fluxiocargo' );
	}
	if ( 'select' === $f[1] ) {
		return (string) ( $f[4][ $v ] ?? $v );
	}
	return (string) $v;
}

/**
 * URL za štampu dokumenta.
 *
 * @param object $job   Posao.
 * @param string $vrsta nalog | potvrda.
 * @return string
 */
function fc_job_document_url( $job, $vrsta ) {
	return add_query_arg(
		array(
			'fc_dokument' => (int) $job->id,
			'vrsta'       => $vrsta,
		),
		home_url( '/' )
	);
}

/**
 * Štampa dokumenta (samostalna HTML strana – "Sačuvaj kao PDF" iz pregledača).
 */
add_action(
	'template_redirect',
	function () {
		$id = absint( $_GET['fc_dokument'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $id ) {
			return;
		}
		$job   = fc_get_job( $id );
		$vrsta = 'potvrda' === ( $_GET['vrsta'] ?? '' ) ? 'potvrda' : 'nalog'; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $job || ! fc_user_can_see_job( $job ) || ( 'nalog' === $vrsta && ! $job->order_at ) || ( 'potvrda' === $vrsta && ! $job->confirmed_at ) ) {
			wp_die( esc_html__( 'Dokument ne postoji ili nemate pristup.', 'fluxiocargo' ), '', array( 'response' => 403 ) );
		}
		nocache_headers();
		fc_view(
			'poslovi/views/dokument',
			array(
				'job'   => $job,
				'vrsta' => $vrsta,
			)
		);
		exit;
	},
	1
);
