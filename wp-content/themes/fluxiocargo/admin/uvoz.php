<?php
/**
 * Admin: Berza → Uvoz (logika je u inc/uvoz.php).
 *
 *  1. Migracija sa starog sajta: podešavanje veze, stanje po koracima, "Pokreni sve" (paket po paket,
 *     stranica se sama nastavlja dok se ne završi), "Ispočetka" (briše samo stanje, ne i podatke).
 *  2. Test podaci: upload CSV/JSON + oznaka; lista oznaka sa brisanjem.
 *  3. Demo podaci (inc/demo.php): 7 demo firmi u svim stanjima pretplate + oglasi, prijave, promo.
 *  + obaveštenje na svim admin stranama dok postoje oglasi iz v1.1 koji nisu preneti u tabele.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stranica.
 */
function fc_admin_uvoz_page() {
	$izvor  = fc_uvoz_izvor();
	$stanje = fc_uvoz_stanje();
	$tok    = get_transient( 'fc_uvoz_izvestaj' );
	$dalje  = sanitize_key( $_GET['dalje'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Uvoz podataka', 'fluxiocargo' ); ?></h1>

		<?php if ( $tok ) : ?>
			<div class="notice notice-info"><pre style="white-space:pre-wrap"><?php echo esc_html( $tok ); ?></pre></div>
			<?php delete_transient( 'fc_uvoz_izvestaj' ); ?>
		<?php endif; ?>

		<h2><?php esc_html_e( '1. Migracija sa starog sajta', 'fluxiocargo' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Prenosi firme, korisnike (sa starim lozinkama), utovare, kamione, skladišta i poštanske brojeve iz stare baze. Ponovno pokretanje ne pravi duplikate (legacy_id). Korisnicima se NE šalju mejlovi.', 'fluxiocargo' ); ?></p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'fc_admin_uvoz_izvor' ); ?>
			<input type="hidden" name="action" value="fc_admin_uvoz_izvor">
			<table class="form-table" role="presentation">
				<tr><th><?php esc_html_e( 'Stara baza', 'fluxiocargo' ); ?></th><td>
					<input name="host" value="<?php echo esc_attr( $izvor['host'] ); ?>" placeholder="host">
					<input name="name" value="<?php echo esc_attr( $izvor['name'] ); ?>" placeholder="baza">
					<input name="user" value="<?php echo esc_attr( $izvor['user'] ); ?>" placeholder="korisnik">
					<input type="password" name="pass" value="" placeholder="<?php esc_attr_e( 'lozinka (prazno = ne menja)', 'fluxiocargo' ); ?>" autocomplete="new-password">
				</td></tr>
				<tr><th><?php esc_html_e( 'Utovari i kamioni od datuma', 'fluxiocargo' ); ?></th><td><input type="date" name="od" value="<?php echo esc_attr( $izvor['od'] ); ?>"> <span class="description"><?php esc_html_e( 'Prazno = svi (i stari, za statistiku).', 'fluxiocargo' ); ?></span></td></tr>
			</table>
			<?php submit_button( __( 'Sačuvaj i proveri vezu', 'fluxiocargo' ), 'secondary', 'submit', false ); ?>
		</form>

		<table class="widefat striped" style="max-width:760px;margin-top:16px">
			<thead><tr><th><?php esc_html_e( 'Korak', 'fluxiocargo' ); ?></th><th><?php esc_html_e( 'Stanje', 'fluxiocargo' ); ?></th><th></th></tr></thead>
			<tbody>
			<?php foreach ( fc_uvoz_koraci() as $korak => $k ) : ?>
				<?php $s = $stanje[ $korak ] ?? null; ?>
				<tr>
					<td><strong><?php echo esc_html( $k[0] ); ?></strong></td>
					<td>
						<?php
						if ( ! $s ) {
							esc_html_e( 'nije pokrenuto', 'fluxiocargo' );
						} else {
							/* translators: 1: ID 2: vreme */
							printf( esc_html__( '%1$s – do starog ID %2$d (%3$s)', 'fluxiocargo' ), $s['gotovo'] ? '<strong>' . esc_html__( 'završeno', 'fluxiocargo' ) . '</strong>' : esc_html__( 'u toku', 'fluxiocargo' ), (int) $s['id'], esc_html( $s['vreme'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
						}
						?>
					</td>
					<td>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'fc_admin_uvoz_korak' ); ?>
							<input type="hidden" name="action" value="fc_admin_uvoz_korak">
							<input type="hidden" name="korak" value="<?php echo esc_attr( $korak ); ?>">
							<button class="button"><?php esc_html_e( 'Jedan paket', 'fluxiocargo' ); ?></button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="fc-uvoz-sve" style="margin-top:12px;display:inline-block">
			<?php wp_nonce_field( 'fc_admin_uvoz_korak' ); ?>
			<input type="hidden" name="action" value="fc_admin_uvoz_korak">
			<input type="hidden" name="korak" value="sve">
			<button class="button button-primary"><?php esc_html_e( 'Pokreni sve (nastavlja se samo)', 'fluxiocargo' ); ?></button>
		</form>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:12px;display:inline-block" onsubmit="return confirm('<?php echo esc_js( __( 'Resetovati stanje? Već preneti podaci ostaju i neće se duplirati.', 'fluxiocargo' ) ); ?>')">
			<?php wp_nonce_field( 'fc_admin_uvoz_reset' ); ?>
			<input type="hidden" name="action" value="fc_admin_uvoz_reset">
			<button class="button"><?php esc_html_e( 'Ispočetka', 'fluxiocargo' ); ?></button>
		</form>
		<?php if ( 'sve' === $dalje ) : ?>
			<p><em><?php esc_html_e( 'Nastavljam sledeći paket…', 'fluxiocargo' ); ?></em></p>
			<script>setTimeout(function(){document.getElementById('fc-uvoz-sve').submit();},400);</script>
		<?php endif; ?>

		<hr style="margin:32px 0">

		<h2><?php esc_html_e( '2. Test podaci (CSV / JSON)', 'fluxiocargo' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Kolone su opisane u docs/UVOZ-PODATAKA.md. Svi zapisi dobijaju oznaku i mogu se obrisati jednim klikom.', 'fluxiocargo' ); ?></p>
		<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'fc_admin_uvoz_test' ); ?>
			<input type="hidden" name="action" value="fc_admin_uvoz_test">
			<select name="tip">
				<?php foreach ( fc_uvoz_test_tipovi() as $tip => $t ) : ?>
					<option value="<?php echo esc_attr( $tip ); ?>"><?php echo esc_html( $t[0] ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="file" name="fajl" accept=".csv,.json" required>
			<input name="oznaka" value="test" size="12" placeholder="<?php esc_attr_e( 'oznaka', 'fluxiocargo' ); ?>">
			<button class="button button-primary"><?php esc_html_e( 'Uvezi', 'fluxiocargo' ); ?></button>
		</form>

		<?php $oznake = fc_uvoz_oznake(); ?>
		<?php if ( $oznake ) : ?>
			<table class="widefat striped" style="max-width:500px;margin-top:16px">
				<thead><tr><th><?php esc_html_e( 'Oznaka', 'fluxiocargo' ); ?></th><th><?php esc_html_e( 'Zapisa', 'fluxiocargo' ); ?></th><th></th></tr></thead>
				<tbody>
				<?php foreach ( $oznake as $oznaka => $broj ) : ?>
					<tr><td><code><?php echo esc_html( $oznaka ); ?></code></td><td><?php echo (int) $broj; ?></td><td>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Obrisati sve zapise sa ovom oznakom?', 'fluxiocargo' ) ); ?>')">
							<?php wp_nonce_field( 'fc_admin_uvoz_obrisi' ); ?>
							<input type="hidden" name="action" value="fc_admin_uvoz_obrisi">
							<input type="hidden" name="oznaka" value="<?php echo esc_attr( $oznaka ); ?>">
							<button class="button-link-delete"><?php esc_html_e( 'Obriši', 'fluxiocargo' ); ?></button>
						</form>
					</td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
		<hr style="margin:32px 0">

		<h2><?php esc_html_e( '3. Demo podaci', 'fluxiocargo' ); ?></h2>
		<p class="description"><?php esc_html_e( '7 demo firmi u svim stanjima pretplate (lozinka Demo12345!) + utovari, kamioni, skladišta, usluge, prijave i istaknuti oglasi. Ponovno pravljenje prvo briše stare demo podatke.', 'fluxiocargo' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block">
			<?php wp_nonce_field( 'fc_admin_demo' ); ?>
			<input type="hidden" name="action" value="fc_admin_demo">
			<input type="number" name="loads" value="60" min="10" max="2000" style="width:90px"> <?php esc_html_e( 'utovara', 'fluxiocargo' ); ?>
			<button class="button button-primary" name="sta" value="napravi"><?php esc_html_e( 'Napravi demo podatke', 'fluxiocargo' ); ?></button>
			<button class="button" name="sta" value="obrisi" onclick="return confirm('<?php echo esc_js( __( 'Obrisati sve demo podatke?', 'fluxiocargo' ) ); ?>')"><?php esc_html_e( 'Obriši demo podatke', 'fluxiocargo' ); ?></button>
		</form>

		<hr style="margin:32px 0">

		<h2 id="fc-osvezi"><?php esc_html_e( '4. Osveži test podatke', 'fluxiocargo' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Za testiranje: datumi utovara i kamiona od juče do narednih 14 dana, vreme objave kroz poslednjih 14 dana, 6 istaknutih utovara, aktivne pretplate prenetih firmi (poneka ističe ili je u gratis periodu), demo firme u svojim stanjima, 12 firmi sa odobrenim JSON uvozom. Ne dira lozinke ni sadržaj oglasa. Samo za test bazu.', 'fluxiocargo' ); ?></p>
		<?php $fc_izv = get_transient( 'fc_test_osvezi_izvestaj' ); ?>
		<?php if ( $fc_izv ) : ?>
			<?php delete_transient( 'fc_test_osvezi_izvestaj' ); ?>
			<div class="notice notice-success inline"><p><?php echo wp_kses_post( implode( '<br>', array_map( 'esc_html', (array) $fc_izv ) ) ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Osvežiti datume i pretplate test podataka?', 'fluxiocargo' ) ); ?>')">
			<?php wp_nonce_field( 'fc_test_osvezi' ); ?>
			<input type="hidden" name="action" value="fc_test_osvezi">
			<button class="button button-primary"><?php esc_html_e( 'Osveži test podatke', 'fluxiocargo' ); ?></button>
			<span class="description"><?php printf( esc_html__( 'Poslednji put: %s', 'fluxiocargo' ), esc_html( get_option( 'fc_test_osvezeno', '—' ) ) ); ?></span>
		</form>

		<hr style="margin:32px 0">

		<h2><?php esc_html_e( 'Poništavanje migracije', 'fluxiocargo' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Briše SVE što je preneto sa starog sajta (oglasi i firme sa legacy_id, korisnici koje je napravila migracija). Korisnici koji su postojali pre migracije ostaju. Za ponovni pokušaj migracije.', 'fluxiocargo' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Sigurno poništiti migraciju? Ovo se ne može vratiti.', 'fluxiocargo' ) ); ?>')">
			<?php wp_nonce_field( 'fc_admin_uvoz_ponisti' ); ?>
			<input type="hidden" name="action" value="fc_admin_uvoz_ponisti">
			<button class="button button-link-delete"><?php esc_html_e( 'Poništi migraciju', 'fluxiocargo' ); ?></button>
		</form>
	</div>
	<?php
}

/**
 * Izveštaj posle akcije (prikazuje se jednom na stranici Uvoz).
 *
 * @param array|string $tekst Linije.
 */
function fc_admin_uvoz_izvestaj( $tekst ) {
	set_transient( 'fc_uvoz_izvestaj', is_array( $tekst ) ? implode( "\n", $tekst ) : $tekst, 300 );
}

add_action(
	'admin_post_fc_admin_uvoz_izvor',
	function () {
		fc_admin_verify( 'fc_admin_uvoz_izvor' );
		$raw   = wp_unslash( $_POST );
		$staro = fc_uvoz_izvor();
		update_option(
			'fc_uvoz_izvor',
			array(
				'host' => sanitize_text_field( $raw['host'] ?? '' ),
				'name' => sanitize_text_field( $raw['name'] ?? '' ),
				'user' => sanitize_text_field( $raw['user'] ?? '' ),
				'pass' => '' !== ( $raw['pass'] ?? '' ) ? (string) $raw['pass'] : $staro['pass'],
				'od'   => (string) fc_clean_date( $raw['od'] ?? '' ),
			),
			false
		);
		$db = fc_uvoz_db();
		fc_admin_uvoz_izvestaj( is_wp_error( $db ) ? $db->get_error_message() : sprintf( 'Veza je u redu. Stara baza: %d firmi, %d korisnika, %d utovara.', $db->get_var( 'SELECT COUNT(*) FROM dp_companies' ), $db->get_var( 'SELECT COUNT(*) FROM dp_users' ), $db->get_var( 'SELECT COUNT(*) FROM dp_cargo' ) ) );
		wp_safe_redirect( admin_url( 'admin.php?page=fc-uvoz' ) );
		exit;
	}
);

add_action(
	'admin_post_fc_admin_uvoz_korak',
	function () {
		fc_admin_verify( 'fc_admin_uvoz_korak' );
		$korak  = sanitize_key( $_POST['korak'] ?? '' );
		$stanje = fc_uvoz_stanje();

		// "sve" = prvi nezavršen korak.
		if ( 'sve' === $korak ) {
			$korak = '';
			foreach ( array_keys( fc_uvoz_koraci() ) as $k ) {
				if ( empty( $stanje[ $k ]['gotovo'] ) ) {
					$korak = $k;
					break;
				}
			}
			if ( ! $korak ) {
				fc_admin_uvoz_izvestaj( 'Svi koraci su završeni.' );
				wp_safe_redirect( admin_url( 'admin.php?page=fc-uvoz' ) );
				exit;
			}
			$sve = true;
		}

		$r = fc_uvoz_korak( $korak );
		if ( is_wp_error( $r ) ) {
			fc_admin_uvoz_izvestaj( $r->get_error_message() );
			wp_safe_redirect( admin_url( 'admin.php?page=fc-uvoz' ) );
			exit;
		}
		fc_admin_uvoz_izvestaj( array_merge( array( sprintf( '%s: obrađeno %d, preneto %d, do starog ID %d%s', $korak, $r['obradjeno'], $r['preneto'], $r['poslednji_id'], $r['gotovo'] ? ' – korak ZAVRŠEN' : '' ) ), array_slice( $r['upozorenja'], 0, 30 ) ) );
		wp_safe_redirect( admin_url( 'admin.php?page=fc-uvoz' . ( ! empty( $sve ) ? '&dalje=sve' : '' ) ) );
		exit;
	}
);

add_action(
	'admin_post_fc_admin_uvoz_reset',
	function () {
		fc_admin_verify( 'fc_admin_uvoz_reset' );
		delete_option( 'fc_uvoz_stanje' );
		wp_safe_redirect( admin_url( 'admin.php?page=fc-uvoz' ) );
		exit;
	}
);

add_action(
	'admin_post_fc_admin_uvoz_test',
	function () {
		fc_admin_verify( 'fc_admin_uvoz_test' );
		$fajl = $_FILES['fajl'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! $fajl || UPLOAD_ERR_OK !== $fajl['error'] ) {
			fc_admin_uvoz_izvestaj( 'Fajl nije poslat.' );
		} else {
			$json   = str_ends_with( strtolower( (string) $fajl['name'] ), '.json' );
			$redovi = $json ? (array) json_decode( (string) file_get_contents( $fajl['tmp_name'] ), true ) : fc_uvoz_procitaj_csv( $fajl['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$r      = fc_uvoz( sanitize_key( $_POST['tip'] ?? '' ), $redovi, sanitize_key( $_POST['oznaka'] ?? 'test' ) );
			fc_admin_uvoz_izvestaj( array_merge( array( sprintf( 'Uvezeno: %d', $r['uvezeno'] ) ), $r['greske'] ) );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=fc-uvoz' ) );
		exit;
	}
);

add_action(
	'admin_post_fc_admin_uvoz_obrisi',
	function () {
		fc_admin_verify( 'fc_admin_uvoz_obrisi' );
		fc_admin_uvoz_izvestaj( sprintf( 'Obrisano zapisa: %d', fc_uvoz_obrisi( sanitize_key( $_POST['oznaka'] ?? '' ) ) ) );
		wp_safe_redirect( admin_url( 'admin.php?page=fc-uvoz' ) );
		exit;
	}
);

add_action(
	'admin_post_fc_admin_demo',
	function () {
		fc_admin_verify( 'fc_admin_demo' );
		require_once ABSPATH . 'wp-admin/includes/user.php';
		if ( 'obrisi' === sanitize_key( $_POST['sta'] ?? '' ) ) {
			fc_admin_uvoz_izvestaj( fc_demo_purge( true ) );
		} else {
			fc_admin_uvoz_izvestaj( fc_demo_seed( absint( $_POST['loads'] ?? 60 ) ) );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=fc-uvoz' ) );
		exit;
	}
);

add_action(
	'admin_post_fc_admin_uvoz_ponisti',
	function () {
		fc_admin_verify( 'fc_admin_uvoz_ponisti' );
		fc_admin_uvoz_izvestaj( fc_uvoz_ponisti_migraciju() );
		wp_safe_redirect( admin_url( 'admin.php?page=fc-uvoz' ) );
		exit;
	}
);

/**
 * Posle nadogradnje na v1.2: oglasi iz v1.1 (wp_postmeta) moraju da se prenesu u tabele da bi se videli na berzi.
 */
add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_options' ) || 'fc-uvoz' === sanitize_key( $_GET['page'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$broj = get_transient( 'fc_neprenet_postmeta' );
		if ( false === $broj ) {
			$broj = fc_uvoz_neprenet_postmeta();
			set_transient( 'fc_neprenet_postmeta', $broj, 10 * MINUTE_IN_SECONDS );
		}
		if ( $broj > 0 ) {
			/* translators: 1: broj oglasa 2: link */
			printf( '<div class="notice notice-warning"><p>%s</p></div>', wp_kses_post( sprintf( __( '<strong>Berza:</strong> %1$d oglasa iz prethodne verzije još nije preneto u nove tabele i ne vide se na sajtu. <a href="%2$s">Berza → Uvoz → Oglasi iz postmeta</a>.', 'fluxiocargo' ), (int) $broj, esc_url( admin_url( 'admin.php?page=fc-uvoz' ) ) ) ) );
		}
	}
);