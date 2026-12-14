<?php
/**
 * Osnovna podešavanja teme: podrške, meniji, sidebar, zaštita wp-admin-a.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Theme supports i meniji.
 */
add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'fluxiocargo', FC_DIR . '/languages' );

		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'custom-logo', array( 'height' => 80, 'width' => 260, 'flex-width' => true, 'flex-height' => true ) );
		add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'woocommerce' );

		register_nav_menus(
			array(
				'primary' => __( 'Glavni meni', 'fluxiocargo' ),
				'footer'  => __( 'Meni u futeru', 'fluxiocargo' ),
			)
		);
	}
);

/**
 * Sidebar za blog (opciono).
 */
add_action(
	'widgets_init',
	function () {
		register_sidebar(
			array(
				'name'          => __( 'Blog sidebar', 'fluxiocargo' ),
				'id'            => 'blog',
				'before_widget' => '<div id="%1$s" class="widget mb-8 %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h3 class="text-lg font-semibold mb-3">',
				'after_title'   => '</h3>',
			)
		);
	}
);

/**
 * Članovi berze (ne-administratori) ne vide admin bar.
 */
add_filter(
	'show_admin_bar',
	function ( $show ) {
		return current_user_can( 'edit_posts' ) ? $show : false;
	}
);

/**
 * Članovi berze ne ulaze u wp-admin - preusmeravaju se na "Moj nalog".
 * AJAX i admin-post zahtevi su dozvoljeni (forme ih koriste).
 */
add_action(
	'admin_init',
	function () {
		if ( wp_doing_ajax() || current_user_can( 'edit_posts' ) ) {
			return;
		}
		if ( isset( $GLOBALS['pagenow'] ) && 'admin-post.php' === $GLOBALS['pagenow'] ) {
			return;
		}
		wp_safe_redirect( fc_page_url( 'dashboard' ) );
		exit;
	}
);

/**
 * Fallback meni ako administrator još nije napravio meni u Izgled > Meniji.
 */
function fc_fallback_menu() {
	$items = array( 'loads', 'trucks', 'warehouses', 'pricing', 'contact' );
	echo '<ul class="fc-menu flex flex-col lg:flex-row gap-1 lg:gap-6">';
	foreach ( $items as $key ) {
		$id = fc_page_id( $key );
		if ( ! $id ) {
			continue;
		}
		printf(
			'<li class="%s"><a href="%s">%s</a></li>',
			is_page( $id ) ? 'current-menu-item' : '',
			esc_url( get_permalink( $id ) ),
			esc_html( get_the_title( $id ) )
		);
	}
	echo '</ul>';
}

/**
 * Klasa na body za sistemske stranice (npr. "fc-page-loads").
 */
add_filter(
	'body_class',
	function ( $classes ) {
		foreach ( array_keys( fc_system_pages() ) as $key ) {
			if ( fc_is_page( $key ) ) {
				$classes[] = 'fc-page-' . $key;
			}
		}
		return $classes;
	}
);
