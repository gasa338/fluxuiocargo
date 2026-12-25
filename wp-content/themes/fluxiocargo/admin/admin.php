<?php
/**
 * Modul ADMIN (folder admin/) – meni "Berza" u administraciji i link "Opcije teme" u meniju Izgled.
 *
 *   Berza
 *     ├─ Pregled       brojevi i prečice (ova datoteka)
 *     ├─ Firme, Utovari, Slobodni kamioni, Skladišta, Ostale usluge, Prijave, Poslovi, Vozni park
 *     │                standardne WP liste CPT-ova (cpt/*.php – kolone, filteri, meta box-ovi; admin/oglasi.php – akcije nad oglasima)
 *     ├─ Tipovi vozila, Nadgradnje, Tipovi skladišta, Tipovi usluga – WP taksonomije (cpt/taksonomije.php)
 *     ├─ Promocije i pravila  admin/promo.php  (generalni promo, isticanje oglasa, prijave, preuzimanje, pravila po firmi)
 *     ├─ Uvoz          admin/uvoz.php        (migracija sa starog sajta, test podaci – inc/uvoz.php)
 *     └─ Podešavanja   inc/opcije.php        (opcije teme)
 *
 * Dokumentacija: admin/README.md
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

foreach ( array( 'oglasi', 'promo', 'uvoz' ) as $fc_admin_deo ) {
	require_once FC_DIR . '/admin/' . $fc_admin_deo . '.php';
}

add_action(
	'admin_menu',
	function () {
		add_menu_page( __( 'Berza', 'fluxiocargo' ), __( 'Berza', 'fluxiocargo' ), 'manage_options', 'fc-companies', 'fc_admin_pregled_page', 'dashicons-car', 26 );
		add_submenu_page( 'fc-companies', __( 'Pregled', 'fluxiocargo' ), __( 'Pregled', 'fluxiocargo' ), 'manage_options', 'fc-companies', 'fc_admin_pregled_page' );
		add_submenu_page( 'fc-companies', __( 'Promocije i pravila', 'fluxiocargo' ), __( 'Promocije i pravila', 'fluxiocargo' ), 'manage_options', 'fc-promo', 'fc_admin_promo_page' );
		add_submenu_page( 'fc-companies', __( 'Uvoz', 'fluxiocargo' ), __( 'Uvoz', 'fluxiocargo' ), 'manage_options', 'fc-uvoz', 'fc_admin_uvoz_page' );
		add_submenu_page( 'fc-companies', __( 'Podešavanja', 'fluxiocargo' ), __( 'Podešavanja', 'fluxiocargo' ), 'manage_options', 'fc-options', 'fc_render_options_page' );

		add_theme_page( __( 'Opcije teme', 'fluxiocargo' ), __( 'Opcije teme', 'fluxiocargo' ), 'manage_options', 'fc-theme-options', 'fc_render_options_page' );
	},
	9 // Pre CPT podmenija (Firme, Utovari …) da bi "Pregled" bio prva stavka.
);

/**
 * Taksonomije (šifarnici) u meniju Berza – posle CPT podmenija.
 */
add_action(
	'admin_menu',
	function () {
		$tax = array(
			'fc_tip_vozila'    => array( __( 'Tipovi vozila', 'fluxiocargo' ), 'fc_load' ),
			'fc_nadogradnja'   => array( __( 'Nadgradnje', 'fluxiocargo' ), 'fc_load' ),
			'fc_tip_skladista' => array( __( 'Tipovi skladišta', 'fluxiocargo' ), 'fc_warehouse' ),
			'fc_tip_usluge'    => array( __( 'Tipovi usluga', 'fluxiocargo' ), 'fc_service' ),
		);
		foreach ( $tax as $taksonomija => $t ) {
			add_submenu_page( 'fc-companies', $t[0], $t[0], 'manage_categories', 'edit-tags.php?taxonomy=' . $taksonomija . '&post_type=' . $t[1] );
		}
	},
	20
);

/**
 * Berza → Pregled: brojevi i prečice.
 */
function fc_admin_pregled_page() {
	$redovi = array(
		'fc_firma'     => __( 'Firme', 'fluxiocargo' ),
		'fc_load'      => __( 'Utovari', 'fluxiocargo' ),
		'fc_truck'     => __( 'Slobodni kamioni', 'fluxiocargo' ),
		'fc_warehouse' => __( 'Skladišta', 'fluxiocargo' ),
		'fc_service'   => __( 'Ostale usluge', 'fluxiocargo' ),
		'fc_prijava'   => __( 'Prijave', 'fluxiocargo' ),
		'fc_posao'     => __( 'Poslovi', 'fluxiocargo' ),
		'fc_vozilo'    => __( 'Vozni park', 'fluxiocargo' ),
		'fc_kb'        => __( 'Baza znanja', 'fluxiocargo' ),
	);
	echo '<div class="wrap"><h1>' . esc_html__( 'Berza – pregled', 'fluxiocargo' ) . '</h1><table class="widefat striped" style="max-width:560px"><tbody>';
	foreach ( $redovi as $post_type => $naziv ) {
		if ( ! post_type_exists( $post_type ) ) {
			continue;
		}
		printf( '<tr><td><a href="%s">%s</a></td><td style="text-align:right"><strong>%s</strong></td></tr>', esc_url( admin_url( 'edit.php?post_type=' . $post_type ) ), esc_html( $naziv ), esc_html( number_format_i18n( (int) wp_count_posts( $post_type )->publish ) ) );
	}
	echo '</tbody></table></div>';
}

/**
 * Admin poruka posle akcije (?fc_msg=...).
 */
add_action(
	'admin_notices',
	function () {
		$msg = sanitize_key( $_GET['fc_msg'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $msg ) {
			return;
		}
		$messages = array(
			'saved'     => __( 'Sačuvano.', 'fluxiocargo' ),
			'deleted'   => __( 'Obrisano.', 'fluxiocargo' ),
			'extended'  => __( 'Pretplata je produžena.', 'fluxiocargo' ),
			'reminders' => __( 'Podsetnici su pokrenuti.', 'fluxiocargo' ),
			'promoted'  => __( 'Oglas je istaknut.', 'fluxiocargo' ),
			'unpromoted' => __( 'Promo oglasa je uklonjen.', 'fluxiocargo' ),
			'reopened'  => __( 'Oglas je ponovo otvoren.', 'fluxiocargo' ),
		);
		if ( isset( $messages[ $msg ] ) ) {
			printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html( $messages[ $msg ] ) );
		}
	}
);

/**
 * Provera za admin-post akcije administracije.
 *
 * @param string $action Ime nonce-a.
 */
function fc_admin_verify( $action ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Nemate dozvolu.', 'fluxiocargo' ) );
	}
	check_admin_referer( $action );
}

/**
 * Jednostavna paginacija za admin tabele.
 *
 * @param int    $total    Ukupno.
 * @param int    $per_page Po strani.
 * @param int    $current  Trenutna.
 * @param string $base_url URL bez paged.
 */
function fc_admin_pagination( $total, $per_page, $current, $base_url ) {
	$pages = (int) ceil( $total / $per_page );
	if ( $pages < 2 ) {
		return;
	}
	echo '<div class="tablenav"><div class="tablenav-pages"><span class="pagination-links">';
	for ( $i = 1; $i <= $pages; $i++ ) {
		if ( $i === $current ) {
			printf( '<span class="tablenav-pages-navspan button disabled">%d</span> ', (int) $i );
		} elseif ( $i <= 3 || $i > $pages - 2 || abs( $i - $current ) < 3 ) {
			printf( '<a class="button" href="%s">%d</a> ', esc_url( add_query_arg( 'paged', $i, $base_url ) ), (int) $i );
		}
	}
	echo '</span></div></div>';
}
