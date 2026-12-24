<?php
/**
 * POČETNI SADRŽAJ BAZE ZNANJA – članci iz baza-znanja/sadrzaj/clanci.php se upisuju kao fc_kb postovi.
 *
 *  - pokreće se jednom posle instalacije baze (fc_db_installed) i ručno: Baza znanja → Početna uputstva
 *    ili WP-CLI `wp fc baza-znanja [--prepisi]`
 *  - ponovljivo: članak se prepoznaje po slug-u; članak koji je administrator menjao (meta _fc_kb_seed_hash se
 *    razlikuje od sadržaja) se NE gazi, osim sa "prepiši"
 *  - tekst članka se piše jednostavnim formatom (pretvara se u Gutenberg blokove – fc_kb_u_blokove()):
 *        ## Podnaslov / ### Manji podnaslov
 *        - stavka liste            1. numerisana stavka
 *        > Savet (istaknut okvir)  **podebljano**
 *        [[kljuc|tekst]] link ka drugom članku sa tim ključem
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Oblasti (hijerarhija), uloge i redosled.
 *
 * @return array
 */
function fc_kb_pocetne_oblasti() {
	return array(
		'prvi-koraci'        => array( __( 'Prvi koraci', 'fluxiocargo' ), '', __( 'Registracija, prijava, probni period i snalaženje u aplikaciji.', 'fluxiocargo' ) ),
		'nalog-i-firma'      => array( __( 'Nalog i firma', 'fluxiocargo' ), '', __( 'Podaci firme, korisnici, uloge, vozni park i lozinka.', 'fluxiocargo' ) ),
		'oglasi'             => array( __( 'Oglasi', 'fluxiocargo' ), '', __( 'Objava, izmena, pretraga i isticanje oglasa.', 'fluxiocargo' ) ),
		'utovari'            => array( __( 'Utovari', 'fluxiocargo' ), 'oglasi', __( 'Ponuda tereta: mesta, datumi, vozila, adrese i mapa.', 'fluxiocargo' ) ),
		'slobodni-kamioni'   => array( __( 'Slobodni kamioni', 'fluxiocargo' ), 'oglasi', __( 'Ponuda slobodnog tovarnog prostora.', 'fluxiocargo' ) ),
		'skladista-i-usluge' => array( __( 'Skladišta i usluge', 'fluxiocargo' ), 'oglasi', __( 'Skladišni prostor, carinjenje, špedicija i druge usluge.', 'fluxiocargo' ) ),
		'prijave-i-poslovi'  => array( __( 'Prijave i poslovi', 'fluxiocargo' ), '', __( 'Od prijave na oglas do naloga za prevoz i potvrde.', 'fluxiocargo' ) ),
		'pretplata'          => array( __( 'Pretplata i plaćanje', 'fluxiocargo' ), '', __( 'Cene, plaćanje, gratis dani, automatska obnova.', 'fluxiocargo' ) ),
		'obavestenja'        => array( __( 'Obaveštenja', 'fluxiocargo' ), '', __( 'Mejlovi, WhatsApp paketi i praćenje firmi.', 'fluxiocargo' ) ),
		'firme-i-saradnja'   => array( __( 'Firme, vozači i saradnja', 'fluxiocargo' ), '', __( 'Imenik, profili, praćenje i istorija saradnje.', 'fluxiocargo' ) ),
		'pravila'            => array( __( 'Pravila i bezbednost', 'fluxiocargo' ), '', __( 'Dobra praksa, zaštita od prevara i odgovornost.', 'fluxiocargo' ) ),
	);
}

/**
 * Uloge (za koga je članak).
 *
 * @return array
 */
function fc_kb_pocetne_uloge() {
	return array(
		'nalogodavac'          => __( 'Nalogodavac / špediter', 'fluxiocargo' ),
		'prevoznik'            => __( 'Transportna firma', 'fluxiocargo' ),
		'vozac'                => __( 'Vozač sa kamionom', 'fluxiocargo' ),
		'administrator-naloga' => __( 'Vlasnik i administrator naloga', 'fluxiocargo' ),
	);
}

/**
 * Pretvara jednostavan tekst u Gutenberg blokove.
 *
 * @param string $text Tekst.
 * @return string
 */
function fc_kb_u_blokove( $text ) {
	$inline = function ( $s ) {
		$s = esc_html( $s );
		$s = preg_replace( '/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $s );
		return preg_replace_callback(
			'/\[\[([a-z0-9-]+)\|(.+?)\]\]/u',
			function ( $m ) {
				$post = function_exists( 'fc_kb_po_kljucu' ) ? fc_kb_po_kljucu( $m[1] ) : null;
				$post = $post ? $post : get_page_by_path( $m[1], OBJECT, 'fc_kb' );
				$url  = $post ? get_permalink( $post ) : home_url( '/baza-znanja/' . $m[1] . '/' );
				return '<a href="' . esc_url( $url ) . '">' . $m[2] . '</a>';
			},
			$s
		);
	};
	$out = array();
	foreach ( preg_split( "/\n\s*\n/u", trim( str_replace( "\r", '', $text ) ) ) as $blok ) {
		$redovi = array_values( array_filter( array_map( 'trim', explode( "\n", $blok ) ), 'strlen' ) );
		if ( ! $redovi ) {
			continue;
		}
		if ( preg_match( '/^(#{2,3})\s+(.+)$/u', $redovi[0], $m ) ) {
			$nivo  = strlen( $m[1] );
			$out[] = '<!-- wp:heading' . ( 3 === $nivo ? ' {"level":3}' : '' ) . " -->\n<h$nivo class=\"wp-block-heading\">" . $inline( $m[2] ) . "</h$nivo>\n<!-- /wp:heading -->";
			array_shift( $redovi );
			if ( ! $redovi ) {
				continue;
			}
		}
		$sve_ul = count( array_filter( $redovi, fn( $r ) => 0 === strpos( $r, '- ' ) ) ) === count( $redovi );
		$sve_ol = count( array_filter( $redovi, fn( $r ) => preg_match( '/^\d+\.\s/', $r ) ) ) === count( $redovi );
		if ( $sve_ul || $sve_ol ) {
			$tag   = $sve_ol ? 'ol' : 'ul';
			$items = array_map( fn( $r ) => "<!-- wp:list-item -->\n<li>" . $inline( preg_replace( '/^(- |\d+\.\s)/u', '', $r ) ) . "</li>\n<!-- /wp:list-item -->", $redovi );
			$out[] = '<!-- wp:list' . ( $sve_ol ? ' {"ordered":true}' : '' ) . " -->\n<$tag class=\"wp-block-list\">" . implode( "\n", $items ) . "</$tag>\n<!-- /wp:list -->";
		} elseif ( 0 === strpos( $redovi[0], '> ' ) ) {
			$p     = $inline( preg_replace( '/^>\s?/u', '', implode( ' ', $redovi ) ) );
			$out[] = "<!-- wp:group {\"className\":\"is-style-fc-kartica-siva\",\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group is-style-fc-kartica-siva\"><!-- wp:paragraph -->\n<p>$p</p>\n<!-- /wp:paragraph --></div>\n<!-- /wp:group -->";
		} else {
			$out[] = "<!-- wp:paragraph -->\n<p>" . $inline( implode( ' ', $redovi ) ) . "</p>\n<!-- /wp:paragraph -->";
		}
	}
	return implode( "\n\n", $out );
}

/**
 * Upisuje početne oblasti, uloge i članke.
 *
 * @param bool $prepisi Prepiši i članke koje je administrator menjao.
 * @return array [ 'novi' => N, 'azurirani' => N, 'preskoceni' => N ]
 */
function fc_kb_seed( $prepisi = false ) {
	$rez = array(
		'novi'       => 0,
		'azurirani'  => 0,
		'preskoceni' => 0,
	);

	$oblasti = array();
	foreach ( fc_kb_pocetne_oblasti() as $slug => $o ) {
		$term = term_exists( $slug, 'fc_kb_kategorija' );
		if ( ! $term ) {
			$term = wp_insert_term(
				$o[0],
				'fc_kb_kategorija',
				array(
					'slug'        => $slug,
					'description' => $o[2],
					'parent'      => $o[1] && isset( $oblasti[ $o[1] ] ) ? $oblasti[ $o[1] ] : 0,
				)
			);
		}
		if ( ! is_wp_error( $term ) ) {
			$oblasti[ $slug ] = (int) $term['term_id'];
		}
	}
	foreach ( fc_kb_pocetne_uloge() as $slug => $naziv ) {
		if ( ! term_exists( $slug, 'fc_kb_uloga' ) ) {
			wp_insert_term( $naziv, 'fc_kb_uloga', array( 'slug' => $slug ) );
		}
	}

	$clanci = require FC_DIR . '/baza-znanja/sadrzaj/clanci.php';

	// 1. prolaz: svi članci postoje (da [[linkovi]] u tekstu nađu URL drugog članka).
	$novi = array();
	foreach ( $clanci as $red => $c ) {
		list( $slug, $naslov, $oblast, $uloge, $kljucevi, $izvod ) = $c;
		if ( get_page_by_path( $slug, OBJECT, 'fc_kb' ) ) {
			continue;
		}
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'fc_kb',
					'post_status'  => 'publish',
					'post_name'    => $slug,
					'post_title'   => $naslov,
					'post_excerpt' => $izvod,
					'post_content' => '',
					'menu_order'   => $red,
				)
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		$novi[ $slug ] = (int) $id;
		update_post_meta( $id, '_fc_kb_kljucevi', fc_kb_clean_keys( implode( ',', $kljucevi ) ) );
		wp_set_object_terms( $id, array_filter( array( $oblasti[ $oblast ] ?? 0 ) ), 'fc_kb_kategorija' );
		wp_set_object_terms( $id, $uloge, 'fc_kb_uloga' );
		wp_set_object_terms( $id, $c[7] ?? array(), 'fc_kb_oznaka' );
	}
	delete_transient( 'fc_kb_mapa' );

	// 2. prolaz: sadržaj. Postojeći članak se ažurira samo ako ga administrator nije menjao (ili "prepiši").
	foreach ( $clanci as $c ) {
		list( $slug, $naslov, , , , $izvod, $tekst ) = $c;
		$post = get_page_by_path( $slug, OBJECT, 'fc_kb' );
		if ( ! $post ) {
			continue;
		}
		$nov    = isset( $novi[ $slug ] );
		$netakn = md5( $post->post_content ) === (string) get_post_meta( $post->ID, '_fc_kb_content_hash', true );
		$izmena = (string) get_post_meta( $post->ID, '_fc_kb_seed_hash', true ) !== md5( $tekst );
		if ( ! $nov && ! $prepisi && ! ( $netakn && $izmena ) ) {
			++$rez['preskoceni'];
			continue;
		}
		wp_update_post(
			wp_slash(
				array(
					'ID'           => $post->ID,
					'post_title'   => $naslov,
					'post_excerpt' => $izvod,
					'post_content' => fc_kb_u_blokove( $tekst ),
				)
			)
		);
		update_post_meta( $post->ID, '_fc_kb_seed_hash', md5( $tekst ) );
		update_post_meta( $post->ID, '_fc_kb_content_hash', md5( get_post_field( 'post_content', $post->ID ) ) );
		++$rez[ $nov ? 'novi' : 'azurirani' ];
	}
	update_option( 'fc_kb_seed', FC_VERSION, false );
	return $rez;
}

// Jednom posle instalacije/nadogradnje baze (posle registracije CPT-a).
add_action(
	'fc_db_installed',
	function () {
		if ( ! get_option( 'fc_kb_seed' ) && post_type_exists( 'fc_kb' ) ) {
			fc_kb_seed();
		}
	},
	30
);

/**
 * Admin: Baza znanja → Početna uputstva (uvoz / osvežavanje).
 */
add_action(
	'admin_menu',
	function () {
		add_submenu_page(
			'edit.php?post_type=fc_kb',
			__( 'Početna uputstva', 'fluxiocargo' ),
			__( 'Početna uputstva', 'fluxiocargo' ),
			'manage_options',
			'fc-kb-seed',
			function () {
				$rez = get_transient( 'fc_kb_seed_rez' );
				?>
				<div class="wrap">
					<h1><?php esc_html_e( 'Početna uputstva baze znanja', 'fluxiocargo' ); ?></h1>
					<?php if ( $rez ) : ?>
						<div class="notice notice-success"><p><?php echo esc_html( sprintf( /* translators: 1,2,3: brojevi */ __( 'Novih: %1$d · ažuriranih: %2$d · preskočenih (menjani u adminu ili bez promene): %3$d', 'fluxiocargo' ), $rez['novi'], $rez['azurirani'], $rez['preskoceni'] ) ); ?></p></div>
						<?php delete_transient( 'fc_kb_seed_rez' ); ?>
					<?php endif; ?>
					<p><?php esc_html_e( 'Upisuje oblasti, uloge i početne članke iz teme (baza-znanja/sadrzaj/clanci.php). Članci koje ste menjali u adminu se ne diraju, osim ako uključite „prepiši”.', 'fluxiocargo' ); ?></p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'fc_kb_seed' ); ?>
						<input type="hidden" name="action" value="fc_kb_seed">
						<p><label><input type="checkbox" name="prepisi" value="1"> <?php esc_html_e( 'Prepiši i članke koje sam menjao', 'fluxiocargo' ); ?></label></p>
						<?php submit_button( __( 'Upiši početna uputstva', 'fluxiocargo' ), 'primary', 'submit', false ); ?>
					</form>
				</div>
				<?php
			}
		);
	}
);

add_action(
	'admin_post_fc_kb_seed',
	function () {
		if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_wpnonce'] ), 'fc_kb_seed' ) ) {
			wp_die( esc_html__( 'Nemate pristup.', 'fluxiocargo' ) );
		}
		set_transient( 'fc_kb_seed_rez', fc_kb_seed( ! empty( $_POST['prepisi'] ) ), 300 );
		wp_safe_redirect( admin_url( 'edit.php?post_type=fc_kb&page=fc-kb-seed' ) );
		exit;
	}
);

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'fc baza-znanja',
		function ( $args, $assoc ) {
			$rez = fc_kb_seed( ! empty( $assoc['prepisi'] ) );
			WP_CLI::success( sprintf( 'Novih: %d, ažuriranih: %d, preskočenih: %d', $rez['novi'], $rez['azurirani'], $rez['preskoceni'] ) );
		}
	);
}
