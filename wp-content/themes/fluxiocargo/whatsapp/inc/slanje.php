<?php
/**
 * Slanje preko zvaničnog WhatsApp Business Cloud API-ja (Meta).
 *
 * Poruke koje pokreće firma (a ne korisnik) MORAJU biti ODOBRENI ŠABLONI (Meta pravilo).
 * Šabloni koje koristi berza (ime se menja u Berza → WhatsApp):
 *
 *   utovar_odmah     {{1}} ruta, {{2}} datum i teret, {{3}} link na oglas
 *                    npr. "Novi utovar na Transportnoj berzi: {{1}}, {{2}}. Detalji: {{3}}"
 *   utovari_pregled  {{1}} broj novih utovara, {{2}} ruta, {{3}} link na listu
 *                    npr. "Transportna berza: {{1}} novih utovara za {{2}}. Pogledaj: {{3}}"
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Podešavanja (Berza → WhatsApp).
 *
 * @return array
 */
function fc_wa_podesavanja() {
	return wp_parse_args(
		get_option( 'fc_whatsapp', array() ),
		array(
			'ukljuceno'       => 0,
			'phone_number_id' => '',
			'token'           => '',
			'sablon_odmah'    => 'utovar_odmah',
			'sablon_pregled'  => 'utovari_pregled',
			'jezik'           => 'sr',
			'api'             => 'v21.0',
			'max_dnevno'      => 30,
		)
	);
}

/**
 * Da li je slanje uključeno i podešeno.
 *
 * @return bool
 */
function fc_wa_aktivan() {
	$p = fc_wa_podesavanja();
	return ! empty( $p['ukljuceno'] ) && $p['phone_number_id'] && $p['token'];
}

/**
 * Broj u međunarodnom obliku bez "+" (Meta format): "064 123 4567" → "381641234567". '' ako nije ispravan.
 *
 * @param string $telefon Broj.
 * @return string
 */
function fc_wa_broj( $telefon ) {
	$b = preg_replace( '/\D+/', '', (string) $telefon );
	if ( 0 === strpos( $b, '00' ) ) {
		$b = substr( $b, 2 );
	} elseif ( 0 === strpos( $b, '0' ) ) {
		$b = '381' . substr( $b, 1 ); // Domaći broj (Srbija).
	} elseif ( preg_match( '/^6\d{7,8}$/', $b ) ) {
		$b = '381' . $b;
	}
	return preg_match( '/^[1-9]\d{7,14}$/', $b ) ? $b : '';
}

/**
 * Šalje šablonsku poruku. $parametri = [ {{1}}, {{2}}, … ] redom.
 *
 * @param string $broj      Broj telefona.
 * @param string $sablon    Ime odobrenog šablona.
 * @param array  $parametri Parametri tela poruke.
 * @param string $opis      Opis za dnevnik.
 * @return true|WP_Error
 */
function fc_wa_posalji( $broj, $sablon, $parametri, $opis = '' ) {
	$p    = fc_wa_podesavanja();
	$broj = fc_wa_broj( $broj );
	if ( ! $broj ) {
		fc_wa_dnevnik_upis( '', $opis, 'neispravan broj' );
		return new WP_Error( 'fc_wa_broj', __( 'Neispravan broj telefona.', 'fluxiocargo' ) );
	}
	$telo = array(
		'messaging_product' => 'whatsapp',
		'to'                => $broj,
		'type'              => 'template',
		'template'          => array(
			'name'       => $sablon,
			'language'   => array( 'code' => $p['jezik'] ),
			'components' => array(
				array(
					'type'       => 'body',
					'parameters' => array_map(
						fn( $t ) => array(
							'type' => 'text',
							'text' => mb_substr( (string) $t, 0, 200 ),
						),
						array_values( $parametri )
					),
				),
			),
		),
	);
	$odgovor = wp_remote_post(
		'https://graph.facebook.com/' . rawurlencode( $p['api'] ) . '/' . rawurlencode( $p['phone_number_id'] ) . '/messages',
		array(
			'timeout' => 10,
			'headers' => array(
				'Authorization' => 'Bearer ' . $p['token'],
				'Content-Type'  => 'application/json',
			),
			'body'    => wp_json_encode( $telo ),
		)
	);
	if ( is_wp_error( $odgovor ) ) {
		fc_wa_dnevnik_upis( $broj, $opis, 'greška: ' . $odgovor->get_error_message() );
		return $odgovor;
	}
	$kod = (int) wp_remote_retrieve_response_code( $odgovor );
	if ( $kod < 200 || $kod >= 300 ) {
		$json   = json_decode( wp_remote_retrieve_body( $odgovor ), true );
		$poruka = $json['error']['message'] ?? 'HTTP ' . $kod;
		fc_wa_dnevnik_upis( $broj, $opis, 'greška: ' . $poruka );
		return new WP_Error( 'fc_wa_api', $poruka );
	}
	fc_wa_dnevnik_upis( $broj, $opis, 'poslato' );
	return true;
}

/**
 * Dnevnik WhatsApp poruka (poslednjih 300; broj delimično sakriven).
 *
 * @return array
 */
function fc_wa_dnevnik() {
	return (array) get_option( 'fc_wa_dnevnik', array() );
}

/**
 * Upis u dnevnik.
 *
 * @param string $broj   Broj.
 * @param string $opis   Opis.
 * @param string $status Status.
 */
function fc_wa_dnevnik_upis( $broj, $opis, $status ) {
	$d = fc_wa_dnevnik();
	array_unshift(
		$d,
		array(
			'vreme'  => current_time( 'mysql' ),
			'broj'   => $broj ? substr( $broj, 0, 6 ) . '•••' . substr( $broj, -2 ) : '–',
			'opis'   => mb_substr( (string) $opis, 0, 150 ),
			'status' => mb_substr( (string) $status, 0, 200 ),
		)
	);
	update_option( 'fc_wa_dnevnik', array_slice( $d, 0, 300 ), false );
}
