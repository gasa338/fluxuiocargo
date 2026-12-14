<?php
/**
 * Admin meni "Berza" i link "Opcije teme" u meniju Izgled.
 *
 *   Berza
 *     ├─ Firme         inc/admin/companies.php   (pretplate, ručne uplate, blokiranje)
 *     ├─ Oglasi        inc/admin/listings.php    (pregled i brisanje utovara/kamiona/skladišta)
 *     ├─ Šifarnici     inc/admin/lookups.php     (tipovi vozila, nadgradnje, tipovi skladišta)
 *     └─ Podešavanja   inc/core/options.php      (opcije teme)
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		add_menu_page( __( 'Berza', 'fluxiocargo' ), __( 'Berza', 'fluxiocargo' ), 'manage_options', 'fc-companies', 'fc_admin_companies_page', 'dashicons-car', 26 );
		add_submenu_page( 'fc-companies', __( 'Firme', 'fluxiocargo' ), __( 'Firme', 'fluxiocargo' ), 'manage_options', 'fc-companies', 'fc_admin_companies_page' );
		add_submenu_page( 'fc-companies', __( 'Oglasi', 'fluxiocargo' ), __( 'Oglasi', 'fluxiocargo' ), 'manage_options', 'fc-listings', 'fc_admin_listings_page' );
		add_submenu_page( 'fc-companies', __( 'Šifarnici', 'fluxiocargo' ), __( 'Šifarnici', 'fluxiocargo' ), 'manage_options', 'fc-lookups', 'fc_admin_lookups_page' );
		add_submenu_page( 'fc-companies', __( 'Podešavanja', 'fluxiocargo' ), __( 'Podešavanja', 'fluxiocargo' ), 'manage_options', 'fc-options', 'fc_render_options_page' );

		add_theme_page( __( 'Opcije teme', 'fluxiocargo' ), __( 'Opcije teme', 'fluxiocargo' ), 'manage_options', 'fc-theme-options', 'fc_render_options_page' );
	}
);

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
