<?php
/**
 * Administracija: Berza → WhatsApp
 *   - Meta WhatsApp Cloud API: uključeno, Phone number ID, token, imena šablona, jezik, verzija API-ja, max poruka dnevno
 *   - Paketi: naziv, aktivan, cena (tekst ili WooCommerce proizvod), termini slanja, stavke za cenovnik
 *   - Probna poruka, pretplate firmi, dnevnik poruka
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'fc-companies', __( 'WhatsApp obaveštenja', 'fluxiocargo' ), __( 'WhatsApp', 'fluxiocargo' ), 'manage_options', 'fc-whatsapp', 'fc_wa_admin' );
	},
	21
);

/**
 * Stranica.
 */
function fc_wa_admin() {
	global $wpdb;
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$p      = fc_wa_podesavanja();
	$paketi = fc_wa_paketi();
	$raw    = (array) get_option( 'fc_wa_paketi', array() );
	$msg    = isset( $_GET['poruka'] ) ? sanitize_text_field( wp_unslash( $_GET['poruka'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	echo '<div class="wrap"><h1>' . esc_html__( 'WhatsApp obaveštenja o utovarima', 'fluxiocargo' ) . '</h1>';
	if ( 'sacuvano' === $msg ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Sačuvano.', 'fluxiocargo' ) . '</p></div>';
	} elseif ( 'probna' === $msg ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Probna poruka je poslata. Proverite WhatsApp na tom broju.', 'fluxiocargo' ) . '</p></div>';
	} elseif ( $msg ) {
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Probna poruka nije poslata:', 'fluxiocargo' ) . ' ' . esc_html( $msg ) . '</p></div>';
	}

	$aktivnih = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . fc_table( 'wa_subscriptions' ) . ' WHERE active = 1 AND paid_until >= %s', wp_date( 'Y-m-d' ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	echo '<p>' . esc_html__( 'Firme plaćaju paket i dobijaju nove utovare za svoju rutu na WhatsApp – odmah, jednom ili više puta dnevno.', 'fluxiocargo' ) . '</p>';
	echo '<p>' . esc_html__( 'Status:', 'fluxiocargo' ) . ' ' . ( fc_wa_aktivan() ? '<strong style="color:#15803D">● ' . esc_html__( 'uključeno i podešeno', 'fluxiocargo' ) . '</strong>' : '<strong style="color:#DC2626">○ ' . esc_html__( 'isključeno ili nije podešeno', 'fluxiocargo' ) . '</strong>' ) . ' · ' . esc_html__( 'Plaćenih aktivnih pretplata:', 'fluxiocargo' ) . ' <strong>' . (int) $aktivnih . '</strong></p>';

	echo '<details style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:12px 16px;margin:16px 0;max-width:960px"><summary style="cursor:pointer;font-weight:600">' . esc_html__( 'Podešavanje u Meta Business-u (jednom)', 'fluxiocargo' ) . '</summary><ol style="margin-top:12px">'
		. '<li>business.facebook.com – poslovni nalog i potvrda firme (Business verification).</li>'
		. '<li>developers.facebook.com – aplikacija tipa „Business” i proizvod <strong>WhatsApp</strong>; broj sa kog se šalje (ne sme biti aktivan u običnoj WhatsApp aplikaciji) → <strong>Phone number ID</strong>.</li>'
		. '<li>System user → trajni token sa dozvolama <code>whatsapp_business_messaging</code> i <code>whatsapp_business_management</code>.</li>'
		. '<li>' . esc_html__( 'Dva šablona (kategorija Utility, jezik Serbian – sr):', 'fluxiocargo' ) . '<br><code>' . esc_html( $p['sablon_odmah'] ) . '</code>: „Novi utovar na Transportnoj berzi: {{1}}, {{2}}. Detalji: {{3}}”<br><code>' . esc_html( $p['sablon_pregled'] ) . '</code>: „Transportna berza: {{1}} novih utovara za {{2}}. Pogledaj: {{3}}”</li>'
		. '<li>' . esc_html__( 'Za svaki paket napravite WooCommerce proizvod (virtuelan), u tabu Opšte izaberite „WhatsApp paket” i izaberite proizvod ispod.', 'fluxiocargo' ) . '</li>'
		. '</ol><p>' . esc_html__( 'Meta naplaćuje šablonske poruke po poruci (cenovnik za zemlju primaoca) – cene paketa treba da pokriju te troškove.', 'fluxiocargo' ) . '</p></details>';

	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'fc_wa_admin' );
	echo '<input type="hidden" name="action" value="fc_wa_admin"><h2>' . esc_html__( 'Meta WhatsApp Cloud API', 'fluxiocargo' ) . '</h2><table class="form-table" role="presentation">';
	echo '<tr><th scope="row">' . esc_html__( 'Slanje', 'fluxiocargo' ) . '</th><td><label><input type="checkbox" name="ukljuceno" value="1"' . checked( $p['ukljuceno'], 1, false ) . '> ' . esc_html__( 'Uključi WhatsApp obaveštenja', 'fluxiocargo' ) . '</label></td></tr>';
	echo '<tr><th scope="row"><label for="wa-id">Phone number ID</label></th><td><input class="regular-text" id="wa-id" name="phone_number_id" value="' . esc_attr( $p['phone_number_id'] ) . '"></td></tr>';
	echo '<tr><th scope="row"><label for="wa-token">' . esc_html__( 'Pristupni ključ (token)', 'fluxiocargo' ) . '</label></th><td><input class="large-text" type="password" id="wa-token" name="token" value="" autocomplete="off" placeholder="' . esc_attr( $p['token'] ? sprintf( __( 'sačuvan (••••%s) – prazno = ostaje isti', 'fluxiocargo' ), substr( $p['token'], -4 ) ) : 'EAAG…' ) . '"></td></tr>';
	echo '<tr><th scope="row">' . esc_html__( 'Šabloni', 'fluxiocargo' ) . '</th><td><input class="regular-text" name="sablon_odmah" value="' . esc_attr( $p['sablon_odmah'] ) . '"> ' . esc_html__( 'odmah (3 parametra)', 'fluxiocargo' ) . '<br><input class="regular-text" name="sablon_pregled" value="' . esc_attr( $p['sablon_pregled'] ) . '"> ' . esc_html__( 'pregled (3 parametra)', 'fluxiocargo' ) . '</td></tr>';
	echo '<tr><th scope="row">' . esc_html__( 'Jezik / API', 'fluxiocargo' ) . '</th><td><input class="small-text" name="jezik" value="' . esc_attr( $p['jezik'] ) . '"> <input class="small-text" name="api" value="' . esc_attr( $p['api'] ) . '"></td></tr>';
	echo '<tr><th scope="row">' . esc_html__( 'Najviše poruka „odmah” dnevno po firmi', 'fluxiocargo' ) . '</th><td><input type="number" min="1" class="small-text" name="max_dnevno" value="' . (int) $p['max_dnevno'] . '"></td></tr>';
	echo '</table>';

	echo '<h2>' . esc_html__( 'Paketi i cene', 'fluxiocargo' ) . '</h2><table class="widefat striped" style="max-width:1200px"><thead><tr><th>' . esc_html__( 'Paket', 'fluxiocargo' ) . '</th><th>' . esc_html__( 'Aktivan', 'fluxiocargo' ) . '</th><th>' . esc_html__( 'Naziv', 'fluxiocargo' ) . '</th><th>' . esc_html__( 'WooCommerce proizvod', 'fluxiocargo' ) . '</th><th>' . esc_html__( 'Cena (tekst ako nema proizvoda)', 'fluxiocargo' ) . '</th><th>' . esc_html__( 'Termini (HH:MM, zarezom)', 'fluxiocargo' ) . '</th><th>' . esc_html__( 'Stavke za cenovnik (red = stavka)', 'fluxiocargo' ) . '</th></tr></thead><tbody>';
	$proizvodi = function_exists( 'fc_option_products' ) ? fc_option_products() : array( 0 => '—' );
	foreach ( $paketi as $k => $pk ) {
		$r = wp_parse_args( (array) ( $raw[ $k ] ?? array() ), array( 'cena_tekst' => $pk['cena_tekst'], 'stavke' => implode( "\n", $pk['stavke'] ) ) );
		echo '<tr><td><code>' . esc_html( $k ) . '</code></td>';
		echo '<td><input type="checkbox" name="paketi[' . esc_attr( $k ) . '][aktivan]" value="1"' . checked( $pk['aktivan'], 1, false ) . '></td>';
		echo '<td><input class="regular-text" name="paketi[' . esc_attr( $k ) . '][naziv]" value="' . esc_attr( $pk['naziv'] ) . '"></td>';
		echo '<td><select name="paketi[' . esc_attr( $k ) . '][product_id]">';
		foreach ( $proizvodi as $id => $naziv ) {
			echo '<option value="' . esc_attr( $id ) . '"' . selected( (int) $pk['product_id'], (int) $id, false ) . '>' . esc_html( $naziv ) . '</option>';
		}
		echo '</select></td>';
		echo '<td><input class="small-text" style="width:110px" name="paketi[' . esc_attr( $k ) . '][cena_tekst]" value="' . esc_attr( $r['cena_tekst'] ) . '"></td>';
		echo '<td>' . ( 'instant' === $k ? '<em>' . esc_html__( 'odmah', 'fluxiocargo' ) . '</em>' : '<input style="width:150px" name="paketi[' . esc_attr( $k ) . '][termini]" value="' . esc_attr( implode( ',', $pk['termini'] ) ) . '">' ) . '</td>';
		echo '<td><textarea rows="3" style="width:260px" name="paketi[' . esc_attr( $k ) . '][stavke]">' . esc_textarea( $r['stavke'] ) . '</textarea></td></tr>';
	}
	echo '</tbody></table>';
	submit_button( __( 'Sačuvaj', 'fluxiocargo' ) );
	echo '</form>';

	echo '<h2>' . esc_html__( 'Probna poruka', 'fluxiocargo' ) . '</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'fc_wa_probna' );
	echo '<input type="hidden" name="action" value="fc_wa_probna"><input class="regular-text" name="broj" placeholder="064 123 4567" required> <button class="button">' . esc_html__( 'Pošalji probnu (šablon „odmah”)', 'fluxiocargo' ) . '</button></form>';

	$subs = $wpdb->get_results( 'SELECT s.*, c.name FROM ' . fc_table( 'wa_subscriptions' ) . ' s LEFT JOIN ' . fc_table( 'companies' ) . ' c ON c.id = s.company_id ORDER BY s.paid_until DESC LIMIT 200' ); // phpcs:ignore WordPress.DB.PreparedSQL
	echo '<h2 style="margin-top:28px">' . esc_html__( 'Pretplate firmi', 'fluxiocargo' ) . '</h2>';
	if ( ! $subs ) {
		echo '<p><em>' . esc_html__( 'Još nema pretplata.', 'fluxiocargo' ) . '</em></p>';
	} else {
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Firma', 'fluxiocargo' ) . '</th><th>' . esc_html__( 'Paket', 'fluxiocargo' ) . '</th><th>' . esc_html__( 'Plaćeno do', 'fluxiocargo' ) . '</th><th>' . esc_html__( 'Ruta', 'fluxiocargo' ) . '</th><th>' . esc_html__( 'Uključeno', 'fluxiocargo' ) . '</th><th>' . esc_html__( 'Poslednje slanje', 'fluxiocargo' ) . '</th></tr></thead><tbody>';
		foreach ( $subs as $s ) {
			$f = wp_parse_args( (array) json_decode( (string) $s->filters, true ), array( 'from' => array(), 'to' => array(), 'vehicle' => array() ) );
			echo '<tr><td><a href="' . esc_url( admin_url( 'admin.php?page=fc-companies&edit=' . $s->company_id ) ) . '">' . esc_html( (string) $s->name ) . '</a></td><td>' . esc_html( $paketi[ $s->package ]['naziv'] ?? $s->package ) . '</td><td>' . esc_html( fc_date( $s->paid_until ) ) . '</td><td>' . esc_html( fc_wa_ruta_tekst( $f ) ) . '</td><td>' . ( $s->active ? '✓' : '—' ) . '</td><td>' . esc_html( fc_date( $s->last_sent_at, 'd.m.Y H:i' ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	$d = fc_wa_dnevnik();
	echo '<h2 style="margin-top:28px">' . esc_html__( 'Poslednje poruke', 'fluxiocargo' ) . '</h2>';
	if ( ! $d ) {
		echo '<p><em>' . esc_html__( 'Još nema poslatih poruka.', 'fluxiocargo' ) . '</em></p>';
	} else {
		echo '<table class="widefat striped"><thead><tr><th style="width:150px">' . esc_html__( 'Vreme', 'fluxiocargo' ) . '</th><th>' . esc_html__( 'Broj', 'fluxiocargo' ) . '</th><th>' . esc_html__( 'Opis', 'fluxiocargo' ) . '</th><th>' . esc_html__( 'Status', 'fluxiocargo' ) . '</th></tr></thead><tbody>';
		foreach ( array_slice( $d, 0, 100 ) as $r ) {
			echo '<tr><td>' . esc_html( fc_date( $r['vreme'], 'd.m.Y H:i' ) ) . '</td><td>' . esc_html( $r['broj'] ) . '</td><td>' . esc_html( $r['opis'] ) . '</td><td style="font-weight:600;color:' . ( 'poslato' === $r['status'] ? '#15803D' : '#DC2626' ) . '">' . esc_html( $r['status'] ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '</div>';
}

add_action(
	'admin_post_fc_wa_admin',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Nemate pristup.', 'fluxiocargo' ) );
		}
		check_admin_referer( 'fc_wa_admin' );
		$p     = fc_wa_podesavanja();
		$token = isset( $_POST['token'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['token'] ) ) ) : '';
		update_option(
			'fc_whatsapp',
			array(
				'ukljuceno'       => empty( $_POST['ukljuceno'] ) ? 0 : 1,
				'phone_number_id' => sanitize_text_field( wp_unslash( $_POST['phone_number_id'] ?? '' ) ),
				'token'           => '' !== $token ? $token : $p['token'],
				'sablon_odmah'    => sanitize_key( wp_unslash( $_POST['sablon_odmah'] ?? 'utovar_odmah' ) ),
				'sablon_pregled'  => sanitize_key( wp_unslash( $_POST['sablon_pregled'] ?? 'utovari_pregled' ) ),
				'jezik'           => sanitize_text_field( wp_unslash( $_POST['jezik'] ?? 'sr' ) ),
				'api'             => sanitize_text_field( wp_unslash( $_POST['api'] ?? 'v21.0' ) ),
				'max_dnevno'      => max( 1, absint( $_POST['max_dnevno'] ?? 30 ) ),
			),
			false
		);
		$paketi = array();
		foreach ( (array) wp_unslash( $_POST['paketi'] ?? array() ) as $k => $r ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$paketi[ sanitize_key( $k ) ] = array(
				'aktivan'    => empty( $r['aktivan'] ) ? 0 : 1,
				'naziv'      => sanitize_text_field( $r['naziv'] ?? '' ),
				'product_id' => absint( $r['product_id'] ?? 0 ),
				'cena_tekst' => sanitize_text_field( $r['cena_tekst'] ?? '' ),
				'termini'    => sanitize_text_field( $r['termini'] ?? '' ),
				'stavke'     => sanitize_textarea_field( $r['stavke'] ?? '' ),
			);
		}
		update_option( 'fc_wa_paketi', $paketi, false );
		wp_safe_redirect( admin_url( 'admin.php?page=fc-whatsapp&poruka=sacuvano' ) );
		exit;
	}
);

add_action(
	'admin_post_fc_wa_probna',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Nemate pristup.', 'fluxiocargo' ) );
		}
		check_admin_referer( 'fc_wa_probna' );
		$p  = fc_wa_podesavanja();
		$ok = fc_wa_posalji( sanitize_text_field( wp_unslash( $_POST['broj'] ?? '' ) ), $p['sablon_odmah'], array( 'Beograd (RS) → München (DE)', '24.12., 24 t', fc_page_url( 'loads' ) ), 'Probna poruka' );
		wp_safe_redirect( admin_url( 'admin.php?page=fc-whatsapp&poruka=' . rawurlencode( true === $ok ? 'probna' : $ok->get_error_message() ) ) );
		exit;
	}
);
