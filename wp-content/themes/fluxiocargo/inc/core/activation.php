<?php
/**
 * Šta se dešava kada se tema aktivira (Izgled > Teme > Aktiviraj):
 *
 *  1. pravi/ažurira custom tabele             fc_db_install()      (inc/database/schema.php)
 *  2. upisuje početne šifarnike                fc_seed_lookups()    (inc/database/seed.php)
 *  3. pravi ulogu "fc_member"                  fc_register_roles()
 *  4. pravi sistemske stranice (utovari, ...)  fc_create_system_pages()
 *  5. zakazuje dnevni cron za podsetnike       (inc/subscriptions/reminders.php)
 *
 * Kod deaktivacije teme cron se uklanja. Tabele i podaci OSTAJU.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_switch_theme', 'fc_activate_theme' );

/**
 * Aktivacija teme.
 */
function fc_activate_theme() {
	fc_db_install();
	fc_seed_lookups();
	fc_register_roles();
	fc_create_system_pages();
	fc_schedule_cron();
	flush_rewrite_rules();

	do_action( 'fc_theme_activated' );
}

add_action(
	'switch_theme',
	function () {
		wp_clear_scheduled_hook( 'fc_daily_cron' );
	}
);

/**
 * Uloga za sve korisnike berze. Ima samo "read" - sve ostalo se proverava
 * kroz firmu i pretplatu (inc/accounts/access.php).
 */
function fc_register_roles() {
	if ( ! get_role( 'fc_member' ) ) {
		add_role( 'fc_member', __( 'Član berze', 'fluxiocargo' ), array( 'read' => true ) );
	}
}

/**
 * Pravi sistemske stranice ako ne postoje i postavlja im page template.
 * Postojeće stranice (po ID-u iz fc_pages ili po slug-u) se ne dupliraju.
 */
function fc_create_system_pages() {
	$pages = get_option( 'fc_pages', array() );

	foreach ( fc_system_pages() as $key => $page ) {
		list( $title, $slug, $template ) = $page;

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
				'post_content' => '',
			)
		);

		if ( $id && ! is_wp_error( $id ) ) {
			update_post_meta( $id, '_wp_page_template', $template );
			$pages[ $key ] = $id;
		}
	}

	update_option( 'fc_pages', $pages );
}
