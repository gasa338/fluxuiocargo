<?php
/**
 * Osnovno podešavanje teme: podrška, CSS/JS, stranice aplikacije, aktivacija, zaštita wp-admina.
 *
 * Pri aktivaciji teme (fc_activate_theme):
 *   1. custom tabele wp_fc_*                 fc_db_install()          (inc/baza.php)
 *   2. šifarnici (taksonomije)               fc_seed_lookups()        (cpt/taksonomije.php)
 *   3. uloga "Član berze" (fc_member)
 *   4. stranice aplikacije [shortcode]       fc_create_system_pages()
 *   5. informativne stranice + meniji        fc_napravi_info_stranice() (inc/info-stranice.php)
 *   6. dnevni cron za podsetnike             fc_schedule_cron()       (pretplata/inc/podsetnici.php)
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/*
 * ------------------------------------------------------------------
 * Podrška teme (blok tema po uzoru na Twenty Twenty-Five)
 * ------------------------------------------------------------------
 */
add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'fluxiocargo', FC_DIR . '/languages' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'custom-logo', array( 'height' => 80, 'width' => 260, 'flex-width' => true, 'flex-height' => true ) );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'woocommerce' );
		add_editor_style( 'assets/css/editor.css' );

		// Klasični meniji (Izgled → Meniji) – zaglavlje i podnožje ih čitaju (inc/info-stranice.php).
		register_nav_menus(
			array(
				'fc_glavni' => __( 'Glavni meni (zaglavlje)', 'fluxiocargo' ),
				'fc_futer'  => __( 'Meni u podnožju', 'fluxiocargo' ),
			)
		);
	}
);

/**
 * Kategorija šablona (patterns) za informativne stranice.
 */
add_action(
	'init',
	function () {
		register_block_pattern_category(
			'fluxiocargo',
			array(
				'label'       => __( 'Transportna berza – stranice', 'fluxiocargo' ),
				'description' => __( 'Informativne SEO stranice (kako funkcioniše, za prevoznike, česta pitanja…).', 'fluxiocargo' ),
			)
		);
	}
);

/*
 * ------------------------------------------------------------------
 * CSS i JS
 * ------------------------------------------------------------------
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$css = FC_DIR . '/assets/css/fluxiocargo.css';
		$js  = FC_DIR . '/assets/js/fluxiocargo.js';

		// Tom Select (multi select u filterima).
		wp_enqueue_style( 'tom-select', 'https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.min.css', array(), '2.3.1' );
		wp_enqueue_script( 'tom-select', 'https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js', array(), '2.3.1', true );

		// Stilovi aplikacije (npm run build iz src/tailwind.css).
		wp_enqueue_style( 'fc-app', FC_URI . '/assets/css/fluxiocargo.css', array( 'tom-select' ), file_exists( $css ) ? filemtime( $css ) : FC_VERSION );
		wp_add_inline_style( 'fc-app', fc_color_variables_css() );

		wp_enqueue_script( 'fc-app', FC_URI . '/assets/js/fluxiocargo.js', array( 'tom-select' ), file_exists( $js ) ? filemtime( $js ) : FC_VERSION, true );
		wp_localize_script(
			'fc-app',
			'fcData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'fc_ajax' ),
				'mapsKey' => (bool) fc_option( 'google_maps_key' ),
				'i18n'    => array(
					'confirmDelete' => __( 'Da li ste sigurni da želite da obrišete?', 'fluxiocargo' ),
					'loading'       => __( 'Učitavanje...', 'fluxiocargo' ),
				),
			)
		);

		// Google Places autocomplete za gradove – samo na stranicama sa formama.
		$key = fc_option( 'google_maps_key' );
		if ( $key && in_array( fc_current_page_key(), apply_filters( 'fc_places_stranice', array( 'register', 'my_loads', 'my_trucks', 'my_warehouses' ) ), true ) ) {
			wp_enqueue_script(
				'google-places',
				'https://maps.googleapis.com/maps/api/js?key=' . rawurlencode( $key ) . '&libraries=places&callback=fcInitPlaces&loading=async',
				array( 'fc-app' ),
				null,
				true
			);
		}
	}
);

/**
 * Boje više nisu u opcijama teme – jedini izvor je theme.json (paleta), a Tailwind tokeni
 * (src/tokeni.css) čitaju --wp--preset--color--*. Funkcija ostaje radi kompatibilnosti.
 *
 * @return string
 */
function fc_color_variables_css() {
	return '';
}

/*
 * ------------------------------------------------------------------
 * Stranice aplikacije
 * ------------------------------------------------------------------
 */

/**
 * Pravi stranice aplikacije koje ne postoje. Svaka stranica ima sadržaj [shortcode]
 * i šablon "page-no-title" (ekran sam ispisuje svoj naslov).
 * Postojeće stranice (po ID-u iz fc_pages ili po slug-u) se ne dupliraju.
 */
function fc_create_system_pages() {
	$pages = get_option( 'fc_pages', array() );

	foreach ( fc_system_pages() as $key => $page ) {
		list( $title, $slug, $shortcode ) = $page;

		if ( ! empty( $pages[ $key ] ) && get_post( $pages[ $key ] ) ) {
			continue;
		}

		$existing = get_page_by_path( $slug );
		if ( $existing ) {
			$pages[ $key ] = $existing->ID;
			continue;
		}

		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $title,
				'post_name'    => $slug,
				'post_content' => '<!-- wp:shortcode -->[' . $shortcode . ']<!-- /wp:shortcode -->',
			)
		);

		if ( $id && ! is_wp_error( $id ) ) {
			update_post_meta( $id, '_wp_page_template', 'page-templates/aplikacija.php' );
			$pages[ $key ] = $id;
		}
	}

	update_option( 'fc_pages', $pages );
}

/**
 * Stranice aplikacije: sadržaj dobija [shortcode] ekrana (ako ga nema), šablon postaje
 * "Ekran aplikacije" (page-templates/aplikacija.php – klasičan PHP šablon).
 */
function fc_osvezi_sistemske_stranice() {
	foreach ( fc_system_pages() as $key => $page ) {
		$id = fc_page_id( $key );
		if ( ! $id || ! get_post( $id ) || in_array( $key, fc_stranice_od_sekcija(), true ) ) {
			continue;
		}
		$shortcode = '[' . $page[2] . ']';
		$content   = (string) get_post_field( 'post_content', $id );
		if ( false === strpos( $content, $shortcode ) ) {
			wp_update_post(
				array(
					'ID'           => $id,
					'post_content' => '<!-- wp:shortcode -->' . $shortcode . '<!-- /wp:shortcode -->' . ( trim( $content ) ? "\n\n" . $content : '' ),
				)
			);
		}
		// Ekrani aplikacije koriste klasičan PHP šablon page-templates/aplikacija.php (v2.0).
		$template = (string) get_post_meta( $id, '_wp_page_template', true );
		if ( in_array( $template, array( '', 'default', 'page-no-title' ), true ) || ( 0 === strpos( $template, 'page-templates/' ) && 'page-templates/aplikacija.php' !== $template ) ) {
			update_post_meta( $id, '_wp_page_template', 'page-templates/aplikacija.php' );
		}
	}
}

/**
 * Stranice koje traže prijavu (moduli dodaju svoje filterom fc_zasticene_stranice).
 *
 * @return array Ključevi stranica.
 */
function fc_zasticene_stranice() {
	return (array) apply_filters( 'fc_zasticene_stranice', array() );
}

/**
 * Gost koji otvori zaštićenu stranicu ide na prijavu (pa se vraća nazad).
 */
add_action(
	'template_redirect',
	function () {
		$key = fc_current_page_key();
		if ( $key && ! is_user_logged_in() && in_array( $key, fc_zasticene_stranice(), true ) ) {
			fc_redirect( fc_page_url( 'login', array( 'redirect_to' => rawurlencode( get_permalink() ) ) ), 'login_required' );
		}
	}
);

/*
 * ------------------------------------------------------------------
 * Aktivacija teme
 * ------------------------------------------------------------------
 */
add_action( 'after_switch_theme', 'fc_activate_theme' );

/**
 * Aktivacija teme.
 */
function fc_activate_theme() {
	fc_db_install();
	fc_seed_lookups();
	if ( ! get_role( 'fc_member' ) ) {
		add_role( 'fc_member', __( 'Član berze', 'fluxiocargo' ), array( 'read' => true ) );
	}
	fc_create_system_pages();
	fc_napravi_info_stranice();
	fc_schedule_cron();
	flush_rewrite_rules();

	do_action( 'fc_theme_activated' );
}

/**
 * Posle nadogradnje baze (promena FC_DB_VERSION) dopuni nove šifarnike, stranice aplikacije,
 * info stranice i menije, i prebaci stare stranice (v1.0/v1.1 page-templates) na ekrane [shortcode].
 * Sve funkcije preskaču ono što već postoji.
 */
add_action(
	'fc_db_installed',
	function () {
		fc_seed_lookups();
		fc_create_system_pages();
		fc_osvezi_sistemske_stranice();
		fc_napravi_info_stranice();
		flush_rewrite_rules( false );
	}
);

add_action(
	'switch_theme',
	function () {
		wp_clear_scheduled_hook( 'fc_daily_cron' );
	}
);

/*
 * ------------------------------------------------------------------
 * Članovi berze ne koriste wp-admin ni admin bar
 * ------------------------------------------------------------------
 */
add_filter(
	'show_admin_bar',
	function ( $show ) {
		return current_user_can( 'edit_posts' ) ? $show : false;
	}
);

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
 * Body klase: "fc-app", uloga (fc-gost / fc-clan) i ključ stranice (fc-page-loads).
 */
add_filter(
	'body_class',
	function ( $classes ) {
		$classes[] = 'fc-app';
		$classes[] = is_user_logged_in() ? 'fc-clan' : 'fc-gost';
		$key       = fc_current_page_key();
		if ( $key ) {
			$classes[] = 'fc-page-' . $key;
		}
		return $classes;
	}
);
