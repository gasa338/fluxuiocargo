<?php
/**
 * Custom tabele berze. Kreiraju se/ažuriraju preko WordPress dbDelta().
 *
 * Tabele (prefix wp_fc_):
 *   companies          firme (i vozači-preduzetnici), pretplata je vezana za firmu
 *   members            veza WP korisnik <-> firma + dodatni podaci o korisniku
 *   vehicles           vozni park (kamioni/prikolice) firme ili vozača
 *   loads              utovari (ponuda tereta)
 *   load_stops         dodatna mesta utovara/istovara za jedan teret
 *   load_requirements  traženi tipovi vozila / nadgradnje za teret (više vrednosti)
 *   trucks             slobodni kamioni (ponuda tovarnog prostora)
 *   warehouses         skladišta
 *   lookups            šifarnici: tip vozila, nadgradnja, tip skladišta
 *   postal_codes       poštanski brojevi (za automatsko popunjavanje)
 *   payments           istorija uplata/produženja pretplate
 *   email_log          evidencija poslatih podsetnika (da se ne šalju duplo)
 *
 * IZMENA STRUKTURE: izmeni CREATE TABLE ispod i povećaj FC_DB_VERSION u functions.php.
 * dbDelta će dodati nove kolone/indekse automatski (ne briše postojeće).
 * Pravila za dbDelta: svaka kolona u svom redu, "PRIMARY KEY  (id)" sa DVA razmaka, KEY umesto INDEX.
 *
 * Detaljan opis: docs/database.md
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pokreće instalaciju tabela kad se promeni FC_DB_VERSION (npr. nakon update-a teme).
 */
add_action(
	'admin_init',
	function () {
		if ( get_option( 'fc_db_version' ) !== FC_DB_VERSION ) {
			fc_db_install();
		}
	}
);

/**
 * Kreira ili ažurira sve tabele.
 */
function fc_db_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$c = $wpdb->get_charset_collate();

	$sql = array();

	$sql[] = 'CREATE TABLE ' . fc_table( 'companies' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		owner_user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		type varchar(20) NOT NULL DEFAULT 'shipper',
		name varchar(190) NOT NULL DEFAULT '',
		tax_id varchar(30) NOT NULL DEFAULT '',
		reg_number varchar(30) NOT NULL DEFAULT '',
		address varchar(190) NOT NULL DEFAULT '',
		city varchar(100) NOT NULL DEFAULT '',
		zip varchar(20) NOT NULL DEFAULT '',
		country char(2) NOT NULL DEFAULT 'RS',
		phone varchar(50) NOT NULL DEFAULT '',
		email varchar(190) NOT NULL DEFAULT '',
		website varchar(190) NOT NULL DEFAULT '',
		description text NULL,
		verified tinyint(1) NOT NULL DEFAULT 0,
		blocked tinyint(1) NOT NULL DEFAULT 0,
		subscription_until date NULL DEFAULT NULL,
		legacy_id bigint(20) unsigned NOT NULL DEFAULT 0,
		created_at datetime NOT NULL,
		updated_at datetime NULL DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY owner_user_id (owner_user_id),
		KEY tax_id (tax_id),
		KEY type (type),
		KEY subscription_until (subscription_until)
	) $c;";

	$sql[] = 'CREATE TABLE ' . fc_table( 'members' ) . " (
		user_id bigint(20) unsigned NOT NULL,
		company_id bigint(20) unsigned NOT NULL,
		member_role varchar(20) NOT NULL DEFAULT 'employee',
		phone varchar(50) NOT NULL DEFAULT '',
		position varchar(100) NOT NULL DEFAULT '',
		activation_key varchar(64) NOT NULL DEFAULT '',
		created_at datetime NOT NULL,
		PRIMARY KEY  (user_id),
		KEY company_id (company_id)
	) $c;";

	$sql[] = 'CREATE TABLE ' . fc_table( 'vehicles' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		company_id bigint(20) unsigned NOT NULL,
		plate varchar(30) NOT NULL DEFAULT '',
		vehicle_type_id int(10) unsigned NOT NULL DEFAULT 0,
		trailer_type_id int(10) unsigned NOT NULL DEFAULT 0,
		capacity_t decimal(6,2) NOT NULL DEFAULT 0,
		length_m decimal(5,2) NOT NULL DEFAULT 0,
		height_m decimal(4,2) NOT NULL DEFAULT 0,
		volume_m3 decimal(6,2) NOT NULL DEFAULT 0,
		pallets smallint(5) unsigned NOT NULL DEFAULT 0,
		adr tinyint(1) NOT NULL DEFAULT 0,
		notes varchar(255) NOT NULL DEFAULT '',
		active tinyint(1) NOT NULL DEFAULT 1,
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY company_id (company_id)
	) $c;";

	$sql[] = 'CREATE TABLE ' . fc_table( 'loads' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		code varchar(12) NOT NULL DEFAULT '',
		company_id bigint(20) unsigned NOT NULL DEFAULT 0,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		from_country char(2) NOT NULL DEFAULT '',
		from_city varchar(100) NOT NULL DEFAULT '',
		from_zip varchar(20) NOT NULL DEFAULT '',
		from_date date NOT NULL,
		from_date_to date NULL DEFAULT NULL,
		to_country char(2) NOT NULL DEFAULT '',
		to_city varchar(100) NOT NULL DEFAULT '',
		to_zip varchar(20) NOT NULL DEFAULT '',
		to_date date NULL DEFAULT NULL,
		to_date_to date NULL DEFAULT NULL,
		distance_km int(10) unsigned NOT NULL DEFAULT 0,
		weight_t decimal(6,2) NOT NULL DEFAULT 0,
		length_m decimal(5,2) NOT NULL DEFAULT 0,
		height_m decimal(4,2) NOT NULL DEFAULT 0,
		volume_m3 decimal(6,2) NOT NULL DEFAULT 0,
		pallets smallint(5) unsigned NOT NULL DEFAULT 0,
		price decimal(10,2) NOT NULL DEFAULT 0,
		currency char(3) NOT NULL DEFAULT 'EUR',
		description text NULL,
		contact_pref tinyint(1) NOT NULL DEFAULT 0,
		status varchar(20) NOT NULL DEFAULT 'active',
		views int(10) unsigned NOT NULL DEFAULT 0,
		legacy_id bigint(20) unsigned NOT NULL DEFAULT 0,
		created_at datetime NOT NULL,
		updated_at datetime NULL DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY status_date (status,from_date),
		KEY from_country (from_country),
		KEY to_country (to_country),
		KEY company_id (company_id),
		KEY user_id (user_id),
		KEY code (code)
	) $c;";

	$sql[] = 'CREATE TABLE ' . fc_table( 'load_stops' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		load_id bigint(20) unsigned NOT NULL,
		stop_type varchar(10) NOT NULL DEFAULT 'pickup',
		country char(2) NOT NULL DEFAULT '',
		city varchar(100) NOT NULL DEFAULT '',
		zip varchar(20) NOT NULL DEFAULT '',
		date_from date NULL DEFAULT NULL,
		date_to date NULL DEFAULT NULL,
		sort smallint(5) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY load_id (load_id)
	) $c;";

	$sql[] = 'CREATE TABLE ' . fc_table( 'load_requirements' ) . " (
		load_id bigint(20) unsigned NOT NULL,
		kind varchar(20) NOT NULL,
		lookup_id int(10) unsigned NOT NULL,
		PRIMARY KEY  (load_id,kind,lookup_id),
		KEY kind_lookup (kind,lookup_id)
	) $c;";

	$sql[] = 'CREATE TABLE ' . fc_table( 'trucks' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		code varchar(12) NOT NULL DEFAULT '',
		company_id bigint(20) unsigned NOT NULL DEFAULT 0,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		vehicle_id bigint(20) unsigned NOT NULL DEFAULT 0,
		vehicle_type_id int(10) unsigned NOT NULL DEFAULT 0,
		trailer_type_id int(10) unsigned NOT NULL DEFAULT 0,
		from_country char(2) NOT NULL DEFAULT '',
		from_city varchar(100) NOT NULL DEFAULT '',
		from_zip varchar(20) NOT NULL DEFAULT '',
		to_country char(2) NOT NULL DEFAULT '',
		to_city varchar(100) NOT NULL DEFAULT '',
		to_zip varchar(20) NOT NULL DEFAULT '',
		date_from date NOT NULL,
		date_to date NULL DEFAULT NULL,
		distance_km int(10) unsigned NOT NULL DEFAULT 0,
		weight_t decimal(6,2) NOT NULL DEFAULT 0,
		length_m decimal(5,2) NOT NULL DEFAULT 0,
		height_m decimal(4,2) NOT NULL DEFAULT 0,
		description text NULL,
		contact_pref tinyint(1) NOT NULL DEFAULT 0,
		status varchar(20) NOT NULL DEFAULT 'active',
		views int(10) unsigned NOT NULL DEFAULT 0,
		legacy_id bigint(20) unsigned NOT NULL DEFAULT 0,
		created_at datetime NOT NULL,
		updated_at datetime NULL DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY status_date (status,date_from),
		KEY from_country (from_country),
		KEY to_country (to_country),
		KEY company_id (company_id)
	) $c;";

	$sql[] = 'CREATE TABLE ' . fc_table( 'warehouses' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		code varchar(12) NOT NULL DEFAULT '',
		company_id bigint(20) unsigned NOT NULL DEFAULT 0,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		warehouse_type_id int(10) unsigned NOT NULL DEFAULT 0,
		country char(2) NOT NULL DEFAULT '',
		city varchar(100) NOT NULL DEFAULT '',
		zip varchar(20) NOT NULL DEFAULT '',
		address varchar(190) NOT NULL DEFAULT '',
		size_m2 int(10) unsigned NOT NULL DEFAULT 0,
		price decimal(10,2) NOT NULL DEFAULT 0,
		currency char(3) NOT NULL DEFAULT 'EUR',
		date_from date NOT NULL,
		description text NULL,
		contact_pref tinyint(1) NOT NULL DEFAULT 0,
		status varchar(20) NOT NULL DEFAULT 'active',
		views int(10) unsigned NOT NULL DEFAULT 0,
		legacy_id bigint(20) unsigned NOT NULL DEFAULT 0,
		created_at datetime NOT NULL,
		updated_at datetime NULL DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY status (status),
		KEY country (country),
		KEY company_id (company_id)
	) $c;";

	$sql[] = 'CREATE TABLE ' . fc_table( 'lookups' ) . " (
		id int(10) unsigned NOT NULL AUTO_INCREMENT,
		group_key varchar(30) NOT NULL,
		name varchar(100) NOT NULL DEFAULT '',
		name_en varchar(100) NOT NULL DEFAULT '',
		sort smallint(5) NOT NULL DEFAULT 0,
		active tinyint(1) NOT NULL DEFAULT 1,
		legacy_id int(10) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY group_key (group_key,active,sort)
	) $c;";

	$sql[] = 'CREATE TABLE ' . fc_table( 'postal_codes' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		country char(2) NOT NULL,
		code varchar(20) NOT NULL,
		city varchar(100) NOT NULL,
		PRIMARY KEY  (id),
		KEY country_city (country,city)
	) $c;";

	$sql[] = 'CREATE TABLE ' . fc_table( 'payments' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		company_id bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		order_id bigint(20) unsigned NOT NULL DEFAULT 0,
		source varchar(20) NOT NULL DEFAULT 'woocommerce',
		months smallint(5) unsigned NOT NULL DEFAULT 1,
		amount decimal(10,2) NOT NULL DEFAULT 0,
		currency char(3) NOT NULL DEFAULT 'RSD',
		period_from date NOT NULL,
		period_to date NOT NULL,
		note varchar(255) NOT NULL DEFAULT '',
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY company_id (company_id),
		KEY order_id (order_id)
	) $c;";

	$sql[] = 'CREATE TABLE ' . fc_table( 'email_log' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		company_id bigint(20) unsigned NOT NULL,
		email_type varchar(40) NOT NULL,
		ref_date date NOT NULL,
		sent_to varchar(190) NOT NULL DEFAULT '',
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY once_per_period (company_id,email_type,ref_date)
	) $c;";

	foreach ( apply_filters( 'fc_db_schema', $sql ) as $query ) {
		dbDelta( $query );
	}

	update_option( 'fc_db_version', FC_DB_VERSION );
	do_action( 'fc_db_installed' );
}
