<?php
/**
 * USER META – podaci korisnika berze (standardni WP korisnik + user meta).
 *
 * Spisak polja je u fc_korisnik_polja(). Polja se vide i menjaju u WP adminu na profilu korisnika
 * (Korisnici → izmena → "Transportna berza").
 *
 *   _fc_firma_id    ID firme (CPT fc_firma) kojoj korisnik pripada
 *   _fc_uloga       owner (vlasnik) | manager (administrator naloga) | employee (zaposleni)
 *   _fc_telefon     telefon
 *   _fc_pozicija    pozicija u firmi
 *   _fc_aktivacija  ključ za aktivaciju naloga (prazno = aktiviran)
 *   _fc_prati       ID firme koju korisnik prati – VIŠE redova (add_user_meta, jedan red po firmi)
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Meta polja korisnika.
 *
 * @return array
 */
function fc_korisnik_polja() {
	return array(
		'_fc_firma_id'   => array( 'label' => __( 'Firma (ID)', 'fluxiocargo' ), 'type' => 'number' ),
		'_fc_uloga'      => array( 'label' => __( 'Uloga u firmi', 'fluxiocargo' ), 'type' => 'select', 'options' => fc_member_roles(), 'default' => 'employee' ),
		'_fc_telefon'    => array( 'label' => __( 'Telefon', 'fluxiocargo' ), 'type' => 'text' ),
		'_fc_pozicija'   => array( 'label' => __( 'Pozicija', 'fluxiocargo' ), 'type' => 'text' ),
		'_fc_aktivacija' => array( 'label' => __( 'Ključ za aktivaciju (prazno = aktiviran)', 'fluxiocargo' ), 'type' => 'text' ),
	);
}

add_action(
	'init',
	function () {
		foreach ( fc_korisnik_polja() as $kljuc => $polje ) {
			register_meta(
				'user',
				$kljuc,
				array(
					'type'         => 'number' === $polje['type'] ? 'integer' : 'string',
					'single'       => true,
					'description'  => $polje['label'],
					'show_in_rest' => false,
				)
			);
		}
		register_meta( 'user', '_fc_prati', array( 'type' => 'integer', 'single' => false, 'description' => __( 'Praćene firme', 'fluxiocargo' ) ) );
	}
);

/**
 * Sekcija "Transportna berza" na profilu korisnika u adminu.
 *
 * @param WP_User $user Korisnik.
 */
function fc_korisnik_profil_polja( $user ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	echo '<h2>' . esc_html__( 'Transportna berza', 'fluxiocargo' ) . '</h2>';
	wp_nonce_field( 'fc_korisnik_meta', 'fc_korisnik_nonce' );
	echo '<div class="fc-meta"><div class="fc-meta-red">';
	foreach ( fc_korisnik_polja() as $kljuc => $polje ) {
		fc_meta_polje_html( $kljuc, $polje, get_user_meta( $user->ID, $kljuc, true ) );
	}
	echo '</div>';
	$firma = fc_get_company( (int) get_user_meta( $user->ID, '_fc_firma_id', true ) );
	if ( $firma ) {
		echo '<p><a href="' . esc_url( get_edit_post_link( $firma->id ) ) . '">' . esc_html( $firma->name ) . '</a></p>';
	}
	$prati = array_map( 'intval', (array) get_user_meta( $user->ID, '_fc_prati' ) );
	if ( $prati ) {
		echo '<p><strong>' . esc_html__( 'Prati firme:', 'fluxiocargo' ) . '</strong> ' . esc_html( implode( ', ', array_map( fn( $id ) => get_the_title( $id ), $prati ) ) ) . '</p>';
	}
	echo '</div>';
}
add_action( 'show_user_profile', 'fc_korisnik_profil_polja' );
add_action( 'edit_user_profile', 'fc_korisnik_profil_polja' );

/**
 * Čuvanje polja sa profila.
 *
 * @param int $user_id Korisnik.
 */
function fc_korisnik_profil_sacuvaj( $user_id ) {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['fc_korisnik_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['fc_korisnik_nonce'] ), 'fc_korisnik_meta' ) ) {
		return;
	}
	$unos = (array) wp_unslash( $_POST['fc_meta'] ?? array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	foreach ( fc_korisnik_polja() as $kljuc => $polje ) {
		if ( array_key_exists( $kljuc, $unos ) ) {
			update_user_meta( $user_id, $kljuc, fc_meta_ocisti( $polje, $unos[ $kljuc ] ) );
		}
	}
	wp_cache_delete( (int) $user_id, 'fc_members' );
}
add_action( 'personal_options_update', 'fc_korisnik_profil_sacuvaj' );
add_action( 'edit_user_profile_update', 'fc_korisnik_profil_sacuvaj' );
