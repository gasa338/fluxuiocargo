<?php
/**
 * Administracija: Berza → Mejlovi (po uzoru na WooCommerce → Podešavanja → Imejlovi).
 *
 *  - tab "Mejlovi":     svi mejlovi aplikacije (status, grupa, primalac, kada, broj poslatih) + WooCommerce mejlovi
 *  - izmena mejla:      uključen/isključen, naslov, zaglavlje, tekst sa oznakama, pregled, probni mejl
 *  - tab "Poslato":     dnevnik poslednjih poslatih mejlova
 *  - tab "Podešavanja": format (HTML u brend bojama / običan tekst), ime i adresa pošiljaoca, podnožje
 *
 * Nema podešavanja NAČINA slanja (SMTP/API) – to je posao servera ili servisa za isporuku (npr. Brevo).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'fc-companies', __( 'Mejlovi', 'fluxiocargo' ), __( 'Mejlovi', 'fluxiocargo' ), 'manage_options', 'fc-mejlovi', 'fc_mejl_admin' );
	},
	20
);

/**
 * URL stranice.
 *
 * @param array $args Argumenti.
 * @return string
 */
function fc_mejl_admin_url( $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => 'fc-mejlovi' ), $args ), admin_url( 'admin.php' ) );
}

/**
 * Stranica.
 */
function fc_mejl_admin() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification -- samo prikaz.
	$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'lista';
	$tip = isset( $_GET['tip'] ) ? sanitize_key( $_GET['tip'] ) : '';
	$msg = isset( $_GET['poruka'] ) ? sanitize_key( $_GET['poruka'] ) : '';
	// phpcs:enable
	$poruke = array(
		'sacuvano'  => __( 'Sačuvano.', 'fluxiocargo' ),
		'vraceno'   => __( 'Vraćen je podrazumevani tekst.', 'fluxiocargo' ),
		'probni'    => sprintf( __( 'Probni mejl je predat za slanje na %s.', 'fluxiocargo' ), get_option( 'admin_email' ) ),
		'probni_ne' => __( 'Probni mejl nije poslat – wp_mail() je vratio grešku (proveriti slanje pošte na serveru / servisu).', 'fluxiocargo' ),
		'obrisano'  => __( 'Dnevnik je obrisan.', 'fluxiocargo' ),
	);
	echo '<div class="wrap"><h1>' . esc_html__( 'Mejlovi', 'fluxiocargo' ) . '</h1>';
	if ( isset( $poruke[ $msg ] ) ) {
		echo '<div class="notice ' . ( 'probni_ne' === $msg ? 'notice-error' : 'notice-success' ) . ' is-dismissible"><p>' . esc_html( $poruke[ $msg ] ) . '</p></div>';
	}
	$tipovi = fc_mejl_tipovi();
	if ( $tip && isset( $tipovi[ $tip ] ) ) {
		fc_mejl_admin_izmena( $tip, $tipovi[ $tip ] );
		echo '</div>';
		return;
	}
	echo '<nav class="nav-tab-wrapper" style="margin-bottom:16px">';
	foreach ( array( 'lista' => __( 'Mejlovi', 'fluxiocargo' ), 'dnevnik' => __( 'Poslato', 'fluxiocargo' ), 'podesavanja' => __( 'Podešavanja', 'fluxiocargo' ) ) as $k => $n ) {
		echo '<a href="' . esc_url( fc_mejl_admin_url( array( 'tab' => $k ) ) ) . '" class="nav-tab' . ( $k === $tab ? ' nav-tab-active' : '' ) . '">' . esc_html( $n ) . '</a>';
	}
	echo '</nav>';
	if ( 'dnevnik' === $tab ) {
		fc_mejl_admin_dnevnik();
	} elseif ( 'podesavanja' === $tab ) {
		fc_mejl_admin_podesavanja();
	} else {
		fc_mejl_admin_lista( $tipovi );
	}
	echo '</div>';
}

/**
 * Link za pregled.
 *
 * @param string $tip Ključ.
 * @return string
 */
function fc_mejl_pregled_url( $tip ) {
	return wp_nonce_url( admin_url( 'admin-post.php?action=fc_mejl_pregled&tip=' . $tip ), 'fc_mejl_pregled' );
}

/**
 * Lista svih mejlova.
 *
 * @param array $tipovi Tipovi.
 */
function fc_mejl_admin_lista( $tipovi ) {
	$brojevi = fc_mejl_dnevnik_brojevi();
	echo '<p>' . esc_html__( 'Svi mejlovi koje aplikacija šalje. Klik na naziv: izmena naslova i teksta, isključivanje, pregled i probni mejl.', 'fluxiocargo' ) . '</p>';
	echo '<table class="widefat striped"><thead><tr><th style="width:90px">' . esc_html__( 'Status', 'fluxiocargo' ) . '</th><th>' . esc_html__( 'Mejl', 'fluxiocargo' ) . '</th><th>' . esc_html__( 'Grupa', 'fluxiocargo' ) . '</th><th>' . esc_html__( 'Primalac', 'fluxiocargo' ) . '</th><th>' . esc_html__( 'Kada se šalje', 'fluxiocargo' ) . '</th><th style="width:80px">' . esc_html__( 'Poslato*', 'fluxiocargo' ) . '</th><th style="width:150px"></th></tr></thead><tbody>';
	foreach ( $tipovi as $k => $t ) {
		$p = fc_mejl_tip_podesavanja( $k );
		echo '<tr>';
		echo '<td>' . ( $p['ukljucen'] ? '<span style="color:#15803D;font-weight:700">● ' . esc_html__( 'uključen', 'fluxiocargo' ) . '</span>' : '<span style="color:#DC2626;font-weight:700">○ ' . esc_html__( 'isključen', 'fluxiocargo' ) . '</span>' ) . '</td>';
		echo '<td><a href="' . esc_url( fc_mejl_admin_url( array( 'tip' => $k ) ) ) . '"><strong>' . esc_html( $t['naziv'] ) . '</strong></a>' . ( $p['naslov'] || $p['tekst'] || $p['zaglavlje'] ? ' <span class="description">(' . esc_html__( 'izmenjen', 'fluxiocargo' ) . ')</span>' : '' ) . '<br><span class="description">' . esc_html( $t['opis'] ) . '</span></td>';
		echo '<td>' . esc_html( $t['grupa'] ) . '</td><td>' . esc_html( $t['primalac'] ) . '</td><td>' . esc_html( $t['kada'] ) . '</td>';
		echo '<td>' . (int) ( $brojevi[ $k ] ?? 0 ) . '</td>';
		echo '<td><a class="button" href="' . esc_url( fc_mejl_admin_url( array( 'tip' => $k ) ) ) . '">' . esc_html__( 'Uredi', 'fluxiocargo' ) . '</a> <a class="button" target="_blank" href="' . esc_url( fc_mejl_pregled_url( $k ) ) . '">' . esc_html__( 'Pregled', 'fluxiocargo' ) . '</a></td>';
		echo '</tr>';
	}
	echo '</tbody></table><p class="description">' . sprintf( esc_html__( '* broj poslatih među poslednjih %d mejlova u dnevniku (tab „Poslato”).', 'fluxiocargo' ), (int) apply_filters( 'fc_mejl_dnevnik_broj', 300 ) ) . '</p>';

	if ( function_exists( 'WC' ) && WC()->mailer() ) {
		echo '<h2 style="margin-top:32px">' . esc_html__( 'WooCommerce mejlovi', 'fluxiocargo' ) . '</h2><p>' . esc_html__( 'Porudžbine i nalog kupca šalje WooCommerce. Uređuju se u WooCommerce podešavanjima.', 'fluxiocargo' ) . '</p>';
		echo '<table class="widefat striped"><thead><tr><th style="width:90px">' . esc_html__( 'Status', 'fluxiocargo' ) . '</th><th>' . esc_html__( 'Mejl', 'fluxiocargo' ) . '</th><th>' . esc_html__( 'Primalac', 'fluxiocargo' ) . '</th><th style="width:170px"></th></tr></thead><tbody>';
		foreach ( WC()->mailer()->get_emails() as $email ) {
			$ukljucen = $email->is_enabled() || ( method_exists( $email, 'is_manual' ) && $email->is_manual() );
			echo '<tr><td>' . ( $ukljucen ? '<span style="color:#15803D;font-weight:700">● ' . esc_html__( 'uključen', 'fluxiocargo' ) . '</span>' : '<span style="color:#DC2626;font-weight:700">○ ' . esc_html__( 'isključen', 'fluxiocargo' ) . '</span>' ) . '</td>';
			echo '<td><strong>' . esc_html( $email->get_title() ) . '</strong><br><span class="description">' . esc_html( wp_strip_all_tags( $email->get_description() ) ) . '</span></td>';
			echo '<td>' . esc_html( $email->is_customer_email() ? __( 'Kupac', 'fluxiocargo' ) : (string) $email->get_recipient() ) . '</td>';
			echo '<td><a class="button" href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=email&section=' . strtolower( get_class( $email ) ) ) ) . '">' . esc_html__( 'Uredi u WooCommerce-u', 'fluxiocargo' ) . '</a></td></tr>';
		}
		echo '</tbody></table>';
	}
}

/**
 * Izmena jednog mejla.
 *
 * @param string $kljuc Ključ.
 * @param array  $t     Tip.
 */
function fc_mejl_admin_izmena( $kljuc, $t ) {
	$p = fc_mejl_tip_podesavanja( $kljuc );
	echo '<p><a href="' . esc_url( fc_mejl_admin_url() ) . '">← ' . esc_html__( 'Svi mejlovi', 'fluxiocargo' ) . '</a></p>';
	echo '<h2>' . esc_html( $t['naziv'] ) . '</h2><p>' . esc_html( $t['opis'] ) . '<br><strong>' . esc_html__( 'Primalac', 'fluxiocargo' ) . ':</strong> ' . esc_html( $t['primalac'] ) . ' · <strong>' . esc_html__( 'Kada', 'fluxiocargo' ) . ':</strong> ' . esc_html( $t['kada'] ) . ' · <strong>' . esc_html__( 'Šablon', 'fluxiocargo' ) . ':</strong> <code>views/mejlovi/' . esc_html( $kljuc ) . '.php</code></p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'fc_mejl_sacuvaj' );
	echo '<input type="hidden" name="action" value="fc_mejl_sacuvaj"><input type="hidden" name="tip" value="' . esc_attr( $kljuc ) . '">';
	echo '<table class="form-table" role="presentation">';
	echo '<tr><th scope="row">' . esc_html__( 'Uključen', 'fluxiocargo' ) . '</th><td><label><input type="checkbox" name="ukljucen" value="1"' . checked( $p['ukljucen'], 1, false ) . '> ' . esc_html__( 'Šalji ovaj mejl', 'fluxiocargo' ) . '</label></td></tr>';
	echo '<tr><th scope="row"><label for="m-naslov">' . esc_html__( 'Naslov (predmet)', 'fluxiocargo' ) . '</label></th><td><input class="large-text" id="m-naslov" name="naslov" value="' . esc_attr( $p['naslov'] ) . '" placeholder="{naslov}"><p class="description">' . esc_html__( 'Prazno = naslov iz šablona ({naslov}).', 'fluxiocargo' ) . '</p></td></tr>';
	echo '<tr><th scope="row"><label for="m-zaglavlje">' . esc_html__( 'Zaglavlje u mejlu', 'fluxiocargo' ) . '</label></th><td><input class="large-text" id="m-zaglavlje" name="zaglavlje" value="' . esc_attr( $p['zaglavlje'] ) . '"><p class="description">' . esc_html__( 'Veliki naslov na vrhu mejla. Prazno = bez posebnog zaglavlja.', 'fluxiocargo' ) . '</p></td></tr>';
	echo '<tr><th scope="row"><label for="m-tekst">' . esc_html__( 'Tekst', 'fluxiocargo' ) . '</label></th><td><textarea class="large-text" rows="8" id="m-tekst" name="tekst" placeholder="{sadrzaj}">' . esc_textarea( $p['tekst'] ) . '</textarea><p class="description">' . esc_html__( 'Prazno = sadržaj iz šablona. Primer: „Zdravo {ime},” pa prazan red, {sadrzaj}, prazan red, „Tim {sajt}”. {sadrzaj} ubacuje sav tekst, detalje i dugmad iz šablona.', 'fluxiocargo' ) . '</p></td></tr>';
	echo '<tr><th scope="row">' . esc_html__( 'Oznake', 'fluxiocargo' ) . '</th><td><ul style="margin:0">';
	foreach ( fc_mejl_opste_zamene() as $z => $opis ) {
		echo '<li><code>' . esc_html( $z ) . '</code> – ' . esc_html( $opis ) . '</li>';
	}
	echo '</ul></td></tr></table>';
	submit_button( __( 'Sačuvaj', 'fluxiocargo' ), 'primary', 'submit', false );
	echo ' <a class="button" target="_blank" href="' . esc_url( fc_mejl_pregled_url( $kljuc ) ) . '">' . esc_html__( 'Pregled', 'fluxiocargo' ) . '</a>';
	echo ' <button class="button" name="probni" value="1">' . sprintf( esc_html__( 'Sačuvaj i pošalji probni na %s', 'fluxiocargo' ), esc_html( get_option( 'admin_email' ) ) ) . '</button>';
	echo ' <button class="button-link" style="color:#b32d2e;margin-left:12px" name="vrati" value="1" onclick="return confirm(\'' . esc_js( __( 'Vratiti podrazumevani naslov i tekst?', 'fluxiocargo' ) ) . '\')">' . esc_html__( 'Vrati podrazumevano', 'fluxiocargo' ) . '</button>';
	echo '</form>';
}

/**
 * Dnevnik poslatih.
 */
function fc_mejl_admin_dnevnik() {
	$tipovi = fc_mejl_tipovi();
	$d      = fc_mejl_dnevnik();
	echo '<p>' . sprintf( esc_html__( 'Poslednjih %d mejlova aplikacije (najnoviji prvi). Status „poslat” znači da je mejl predat serveru/servisu za slanje.', 'fluxiocargo' ), count( $d ) ) . '</p>';
	if ( ! $d ) {
		echo '<p><em>' . esc_html__( 'Još nema poslatih mejlova.', 'fluxiocargo' ) . '</em></p>';
		return;
	}
	echo '<table class="widefat striped"><thead><tr><th style="width:150px">' . esc_html__( 'Vreme', 'fluxiocargo' ) . '</th><th>' . esc_html__( 'Mejl', 'fluxiocargo' ) . '</th><th>' . esc_html__( 'Primalac', 'fluxiocargo' ) . '</th><th>' . esc_html__( 'Naslov', 'fluxiocargo' ) . '</th><th style="width:90px">' . esc_html__( 'Status', 'fluxiocargo' ) . '</th></tr></thead><tbody>';
	foreach ( $d as $r ) {
		$boja = 'poslat' === $r['status'] ? '#15803D' : ( 'isključen' === $r['status'] ? '#5B5D7A' : '#DC2626' );
		echo '<tr><td>' . esc_html( fc_date( $r['vreme'], 'd.m.Y H:i' ) ) . '</td><td>' . esc_html( $tipovi[ $r['tip'] ]['naziv'] ?? $r['tip'] ) . '</td><td>' . esc_html( $r['za'] ) . '</td><td>' . esc_html( $r['naslov'] ) . '</td><td style="color:' . esc_attr( $boja ) . ';font-weight:700">' . esc_html( $r['status'] ) . '</td></tr>';
	}
	echo '</tbody></table>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:12px" onsubmit="return confirm(\'' . esc_js( __( 'Obrisati dnevnik?', 'fluxiocargo' ) ) . '\')">';
	wp_nonce_field( 'fc_mejl_dnevnik_obrisi' );
	echo '<input type="hidden" name="action" value="fc_mejl_dnevnik_obrisi"><button class="button">' . esc_html__( 'Obriši dnevnik', 'fluxiocargo' ) . '</button></form>';
}

/**
 * Opšta podešavanja.
 */
function fc_mejl_admin_podesavanja() {
	$o = fc_mejl_podesavanja();
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'fc_mejl_podesavanja' );
	echo '<input type="hidden" name="action" value="fc_mejl_podesavanja"><table class="form-table" role="presentation">';
	echo '<tr><th scope="row">' . esc_html__( 'Format', 'fluxiocargo' ) . '</th><td><label><input type="radio" name="format" value="html"' . checked( $o['format'], 'html', false ) . '> ' . esc_html__( 'HTML u brend bojama (preporučeno)', 'fluxiocargo' ) . '</label><br><label><input type="radio" name="format" value="tekst"' . checked( $o['format'], 'tekst', false ) . '> ' . esc_html__( 'Običan tekst', 'fluxiocargo' ) . '</label></td></tr>';
	echo '<tr><th scope="row"><label for="m-od-ime">' . esc_html__( 'Ime pošiljaoca', 'fluxiocargo' ) . '</label></th><td><input class="regular-text" id="m-od-ime" name="od_ime" value="' . esc_attr( $o['od_ime'] ) . '"></td></tr>';
	echo '<tr><th scope="row"><label for="m-od-adresa">' . esc_html__( 'Adresa pošiljaoca', 'fluxiocargo' ) . '</label></th><td><input class="regular-text" type="email" id="m-od-adresa" name="od_adresa" value="' . esc_attr( $o['od_adresa'] ) . '" placeholder="noreply@' . esc_attr( preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) . '"><p class="description">' . esc_html__( 'Prazno = noreply@domen. Adresa treba da bude na domenu za koji servis za slanje ima SPF/DKIM.', 'fluxiocargo' ) . '</p></td></tr>';
	echo '<tr><th scope="row"><label for="m-podnozje">' . esc_html__( 'Podnožje', 'fluxiocargo' ) . '</label></th><td><textarea class="large-text" rows="3" id="m-podnozje" name="podnozje">' . esc_textarea( $o['podnozje'] ) . '</textarea></td></tr>';
	echo '</table>';
	submit_button( __( 'Sačuvaj', 'fluxiocargo' ) );
	echo '</form>';
}

/* -------------------------------------------------------------------------
 * Obrada formi
 * ---------------------------------------------------------------------- */

add_action(
	'admin_post_fc_mejl_sacuvaj',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Nemate pristup.', 'fluxiocargo' ) );
		}
		check_admin_referer( 'fc_mejl_sacuvaj' );
		$tip = isset( $_POST['tip'] ) ? sanitize_key( $_POST['tip'] ) : '';
		if ( ! isset( fc_mejl_tipovi()[ $tip ] ) ) {
			wp_die( esc_html__( 'Nepoznat mejl.', 'fluxiocargo' ) );
		}
		$sve = get_option( 'fc_mejlovi', array() );
		if ( ! empty( $_POST['vrati'] ) ) {
			$sve[ $tip ] = array( 'ukljucen' => 1 );
			$poruka      = 'vraceno';
		} else {
			$sve[ $tip ] = array(
				'ukljucen'  => empty( $_POST['ukljucen'] ) ? 0 : 1,
				'naslov'    => isset( $_POST['naslov'] ) ? sanitize_text_field( wp_unslash( $_POST['naslov'] ) ) : '',
				'zaglavlje' => isset( $_POST['zaglavlje'] ) ? sanitize_text_field( wp_unslash( $_POST['zaglavlje'] ) ) : '',
				'tekst'     => isset( $_POST['tekst'] ) ? sanitize_textarea_field( wp_unslash( $_POST['tekst'] ) ) : '',
			);
			$poruka      = 'sacuvano';
		}
		update_option( 'fc_mejlovi', $sve, false );
		if ( ! empty( $_POST['probni'] ) ) {
			$poruka = fc_mejl_probni( $tip ) ? 'probni' : 'probni_ne';
		}
		wp_safe_redirect( fc_mejl_admin_url( array( 'tip' => $tip, 'poruka' => $poruka ) ) );
		exit;
	}
);

/**
 * Probni mejl na adresu administratora (sa primerom sadržaja; šalje se i kad je mejl isključen).
 *
 * @param string $tip Ključ.
 * @return bool
 */
function fc_mejl_probni( $tip ) {
	$t = fc_mejl_tipovi()[ $tip ];
	$GLOBALS['fc_mejl_probni'] = true;
	$ok                        = fc_send_email( get_option( 'admin_email' ), $tip, call_user_func( $t['primer'], fc_mejl_primer_objekti() ) );
	unset( $GLOBALS['fc_mejl_probni'] );
	return $ok;
}

/**
 * Pregled mejla u pregledaču (HTML kakav stiže primaocu, sa primerom sadržaja).
 */
add_action(
	'admin_post_fc_mejl_pregled',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Nemate pristup.', 'fluxiocargo' ) );
		}
		check_admin_referer( 'fc_mejl_pregled' );
		$tip    = isset( $_GET['tip'] ) ? sanitize_key( $_GET['tip'] ) : '';
		$tipovi = fc_mejl_tipovi();
		if ( ! isset( $tipovi[ $tip ] ) ) {
			wp_die( esc_html__( 'Nepoznat mejl.', 'fluxiocargo' ) );
		}
		$poruka = fc_email_render( $tip, call_user_func( $tipovi[ $tip ]['primer'], fc_mejl_primer_objekti() ), get_option( 'admin_email' ) );
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		echo '<div style="font:14px/1.5 system-ui,sans-serif;background:#050038;color:#fff;padding:10px 16px"><strong>' . esc_html__( 'Pregled', 'fluxiocargo' ) . ':</strong> ' . esc_html( $tipovi[ $tip ]['naziv'] ) . ' · <strong>' . esc_html__( 'Predmet', 'fluxiocargo' ) . ':</strong> ' . esc_html( $poruka ? $poruka['subject'] : '' ) . ( fc_mejl_ukljucen( $tip ) ? '' : ' · <span style="color:#FFD02F">' . esc_html__( 'isključen', 'fluxiocargo' ) . '</span>' ) . '</div>';
		if ( ! $poruka ) {
			echo '<p style="padding:24px">' . esc_html__( 'Šablon nije pronađen.', 'fluxiocargo' ) . '</p>';
		} elseif ( 'tekst' === fc_mejl_podesavanja()['format'] ) {
			echo '<pre style="white-space:pre-wrap;font:15px/1.6 monospace;padding:24px">' . esc_html( $poruka['body'] ) . '</pre>';
		} else {
			echo $poruka['body']; // phpcs:ignore WordPress.Security.EscapeOutput -- šabloni sami escape-uju sadržaj.
		}
		exit;
	}
);

add_action(
	'admin_post_fc_mejl_podesavanja',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Nemate pristup.', 'fluxiocargo' ) );
		}
		check_admin_referer( 'fc_mejl_podesavanja' );
		update_option(
			'fc_mejl_podesavanja',
			array(
				'format'    => isset( $_POST['format'] ) && 'tekst' === $_POST['format'] ? 'tekst' : 'html',
				'od_ime'    => isset( $_POST['od_ime'] ) ? sanitize_text_field( wp_unslash( $_POST['od_ime'] ) ) : '',
				'od_adresa' => isset( $_POST['od_adresa'] ) ? sanitize_email( wp_unslash( $_POST['od_adresa'] ) ) : '',
				'podnozje'  => isset( $_POST['podnozje'] ) ? sanitize_textarea_field( wp_unslash( $_POST['podnozje'] ) ) : '',
			),
			false
		);
		wp_safe_redirect( fc_mejl_admin_url( array( 'tab' => 'podesavanja', 'poruka' => 'sacuvano' ) ) );
		exit;
	}
);

add_action(
	'admin_post_fc_mejl_dnevnik_obrisi',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Nemate pristup.', 'fluxiocargo' ) );
		}
		check_admin_referer( 'fc_mejl_dnevnik_obrisi' );
		delete_option( 'fc_mejl_dnevnik' );
		wp_safe_redirect( fc_mejl_admin_url( array( 'tab' => 'dnevnik', 'poruka' => 'obrisano' ) ) );
		exit;
	}
);
