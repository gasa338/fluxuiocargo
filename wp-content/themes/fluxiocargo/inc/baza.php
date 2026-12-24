<?php
/**
 * BAZA – sve custom tabele teme (wp_fc_*). Kreiraju se/ažuriraju preko WordPress dbDelta().
 *
 * OGLASI = Custom Post Type + RAVNA TABELA (hibrid):
 *   wp_posts (CPT fc_load | fc_truck | fc_warehouse | fc_service)
 *       naslov, URL (/utovar/beograd-rs-munchen-de-kx7qa2/), opis (post_content), autor, status
 *       (publish = aktivan, trash = obrisan), datum objave – WordPress admin lista, Yoast, sitemap
 *   wp_fc_listing_{loads|trucks|warehouses|services} (ključ post_id)
 *       SVA polja oglasa kao prave kolone sa indeksima – brza pretraga po državi, gradu, datumu,
 *       težini, dužini… (bez sporih wp_postmeta spojeva). Čita/piše samo berza/inc/skladistenje.php.
 *   wp_fc_listing_stops, wp_fc_listing_requirements – više vrednosti po utovaru (dodatna mesta, tipovi vozila).
 *
 *   Stare tabele iz v1.0 (wp_fc_loads, wp_fc_trucks, wp_fc_warehouses, wp_fc_load_stops, wp_fc_load_requirements)
 *   se više ne koriste; v1.1 je oglase čuvala u wp_postmeta – prenos: Berza → Uvoz → "Oglasi iz postmeta".
 *
 * OSTALE TABELE:
 *   companies          firme (i vozači-preduzetnici); pretplata, pravila po firmi (promo, preuzimanje)
 *   members            WP korisnik ↔ firma + dodatni podaci o korisniku (telefon, pozicija, aktivacija)
 *   vehicles           vozni park
 *   applications       prijave na oglase i ekskluzivna preuzimanja
 *   lookups            šifarnici: tip vozila, nadgradnja, tip skladišta, tip usluge
 *   postal_codes       poštanski brojevi (≈640.000 iz stare baze)
 *   payments           istorija uplata / produženja pretplate
 *   email_log          poslati podsetnici (da se ne šalju duplo)
 *   history            istorija naloga (inc/istorija.php)
 *
 * Kolona legacy_id: ID iz stare baze (dp_*) – migracija (inc/uvoz.php) je ponovljiva bez duplikata.
 * Kolona import_tag: oznaka uvoza test podataka – briše se jednim klikom.
 *
 * KOORDINATE (v1.4): utovari imaju from_/to_address + from_/to_lat/lng, dodatna mesta address/lat/lng –
 * za buduću mapu utovara (berza/inc/koordinate.php). Prazno (NULL) = nepoznato.
 *
 * IZMENA STRUKTURE: izmeni CREATE TABLE ispod i povećaj FC_DB_VERSION u functions.php.
 * dbDelta dodaje nove kolone/indekse automatski (ne briše postojeće).
 * Pravila za dbDelta: svaka kolona u svom redu, "PRIMARY KEY  (id)" sa DVA razmaka, KEY umesto INDEX.
 *
 * Dokumentacija: docs/BAZA-PODATAKA.md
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
 * Kolone koje imaju SVE tabele oglasa (posle post_id).
 *
 * @return string
 */
function fc_db_listing_common_columns() {
	return "
		post_id bigint(20) unsigned NOT NULL,
		code varchar(12) NOT NULL DEFAULT '',
		company_id bigint(20) unsigned NOT NULL DEFAULT 0,
		contact_pref tinyint(1) NOT NULL DEFAULT 0,
		views int(10) unsigned NOT NULL DEFAULT 0,
		promo_until bigint(20) unsigned NOT NULL DEFAULT 0,
		allow_claim tinyint(1) NOT NULL DEFAULT 0,
		claim_company bigint(20) unsigned NOT NULL DEFAULT 0,
		claim_type varchar(10) NOT NULL DEFAULT '',
		claim_at datetime NULL DEFAULT NULL,
		legacy_id bigint(20) unsigned NOT NULL DEFAULT 0,
		import_tag varchar(30) NOT NULL DEFAULT '',
		source varchar(20) NOT NULL DEFAULT 'site',
		external_id varchar(64) NOT NULL DEFAULT '',";
}

/**
 * Kreira ili ažurira sve tabele.
 */
function fc_db_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$c   = $wpdb->get_charset_collate();
	$cmn = fc_db_listing_common_columns();
	$sql = array();

	/*
	 * Oglasi (CPT + ravna tabela).
	 */
	$sql[] = 'CREATE TABLE ' . fc_table( 'listing_loads' ) . " ($cmn
		from_country char(2) NOT NULL DEFAULT '',
		from_city varchar(100) NOT NULL DEFAULT '',
		from_zip varchar(20) NOT NULL DEFAULT '',
		from_date date NULL DEFAULT NULL,
		from_date_to date NULL DEFAULT NULL,
		from_address varchar(190) NOT NULL DEFAULT '',
		from_lat decimal(10,7) NULL DEFAULT NULL,
		from_lng decimal(10,7) NULL DEFAULT NULL,
		to_country char(2) NOT NULL DEFAULT '',
		to_city varchar(100) NOT NULL DEFAULT '',
		to_zip varchar(20) NOT NULL DEFAULT '',
		to_date date NULL DEFAULT NULL,
		to_date_to date NULL DEFAULT NULL,
		to_address varchar(190) NOT NULL DEFAULT '',
		to_lat decimal(10,7) NULL DEFAULT NULL,
		to_lng decimal(10,7) NULL DEFAULT NULL,
		active_until date NULL DEFAULT NULL,
		distance_km int(10) unsigned NOT NULL DEFAULT 0,
		weight_t decimal(6,2) NOT NULL DEFAULT 0,
		length_m decimal(5,2) NOT NULL DEFAULT 0,
		height_m decimal(4,2) NOT NULL DEFAULT 0,
		volume_m3 decimal(6,2) NOT NULL DEFAULT 0,
		pallets smallint(5) unsigned NOT NULL DEFAULT 0,
		price decimal(10,2) NOT NULL DEFAULT 0,
		currency char(3) NOT NULL DEFAULT 'EUR',
		PRIMARY KEY  (post_id),
		KEY source_external (source,external_id),
		KEY active_until (active_until),
		KEY from_country (from_country,from_date),
		KEY to_country (to_country),
		KEY from_geo (from_lat,from_lng),
		KEY company_id (company_id),
		KEY promo_until (promo_until),
		KEY code (code),
		KEY legacy_id (legacy_id)
	) $c;";

	$sql[] = 'CREATE TABLE ' . fc_table( 'listing_stops' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		post_id bigint(20) unsigned NOT NULL,
		stop_type varchar(10) NOT NULL DEFAULT 'pickup',
		country char(2) NOT NULL DEFAULT '',
		city varchar(100) NOT NULL DEFAULT '',
		zip varchar(20) NOT NULL DEFAULT '',
		date_from date NULL DEFAULT NULL,
		date_to date NULL DEFAULT NULL,
		address varchar(190) NOT NULL DEFAULT '',
		lat decimal(10,7) NULL DEFAULT NULL,
		lng decimal(10,7) NULL DEFAULT NULL,
		sort smallint(5) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY post_id (post_id)
	) $c;";

	$sql[] = 'CREATE TABLE ' . fc_table( 'listing_requirements' ) . " (
		post_id bigint(20) unsigned NOT NULL,
		kind varchar(20) NOT NULL,
		lookup_id int(10) unsigned NOT NULL,
		PRIMARY KEY  (post_id,kind,lookup_id),
		KEY kind_lookup (kind,lookup_id)
	) $c;";

	$sql[] = 'CREATE TABLE ' . fc_table( 'listing_trucks' ) . " ($cmn
		vehicle_id bigint(20) unsigned NOT NULL DEFAULT 0,
		vehicle_type_id int(10) unsigned NOT NULL DEFAULT 0,
		trailer_type_id int(10) unsigned NOT NULL DEFAULT 0,
		from_country char(2) NOT NULL DEFAULT '',
		from_city varchar(100) NOT NULL DEFAULT '',
		from_zip varchar(20) NOT NULL DEFAULT '',
		to_country char(2) NOT NULL DEFAULT '',
		to_city varchar(100) NOT NULL DEFAULT '',
		to_zip varchar(20) NOT NULL DEFAULT '',
		date_from date NULL DEFAULT NULL,
		date_to date NULL DEFAULT NULL,
		active_until date NULL DEFAULT NULL,
		distance_km int(10) unsigned NOT NULL DEFAULT 0,
		weight_t decimal(6,2) NOT NULL DEFAULT 0,
		length_m decimal(5,2) NOT NULL DEFAULT 0,
		height_m decimal(4,2) NOT NULL DEFAULT 0,
		PRIMARY KEY  (post_id),
		KEY source_external (source,external_id),
		KEY active_until (active_until),
		KEY from_country (from_country,date_from),
		KEY to_country (to_country),
		KEY vehicle_type_id (vehicle_type_id),
		KEY company_id (company_id),
		KEY promo_until (promo_until),
		KEY legacy_id (legacy_id)
	) $c;";

	$sql[] = 'CREATE TABLE ' . fc_table( 'listing_warehouses' ) . " ($cmn
		warehouse_type_id int(10) unsigned NOT NULL DEFAULT 0,
		country char(2) NOT NULL DEFAULT '',
		city varchar(100) NOT NULL DEFAULT '',
		zip varchar(20) NOT NULL DEFAULT '',
		address varchar(190) NOT NULL DEFAULT '',
		size_m2 int(10) unsigned NOT NULL DEFAULT 0,
		price decimal(10,2) NOT NULL DEFAULT 0,
		currency char(3) NOT NULL DEFAULT 'EUR',
		date_from date NULL DEFAULT NULL,
		PRIMARY KEY  (post_id),
		KEY country (country),
		KEY warehouse_type_id (warehouse_type_id),
		KEY company_id (company_id),
		KEY promo_until (promo_until),
		KEY legacy_id (legacy_id)
	) $c;";

	$sql[] = 'CREATE TABLE ' . fc_table( 'listing_services' ) . " ($cmn
		service_type_id int(10) unsigned NOT NULL DEFAULT 0,
		headline varchar(190) NOT NULL DEFAULT '',
		country char(2) NOT NULL DEFAULT '',
		city varchar(100) NOT NULL DEFAULT '',
		zip varchar(20) NOT NULL DEFAULT '',
		area varchar(190) NOT NULL DEFAULT '',
		price decimal(10,2) NOT NULL DEFAULT 0,
		currency char(3) NOT NULL DEFAULT 'EUR',
		PRIMARY KEY  (post_id),
		KEY country (country),
		KEY service_type_id (service_type_id),
		KEY company_id (company_id),
		KEY promo_until (promo_until)
	) $c;";

	/*
	 * Firme, korisnici, vozni park.
	 */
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
		promo_hours smallint(5) NOT NULL DEFAULT -1,
		promo_auto tinyint(1) NOT NULL DEFAULT -1,
		can_claim tinyint(1) NOT NULL DEFAULT -1,
		import_approved tinyint(1) NOT NULL DEFAULT 0,
		external_id varchar(64) NOT NULL DEFAULT '',
		auto_renew tinyint(1) NOT NULL DEFAULT 0,
		auto_renew_changed datetime NULL DEFAULT NULL,
		legacy_id bigint(20) unsigned NOT NULL DEFAULT 0,
		import_tag varchar(30) NOT NULL DEFAULT '',
		created_at datetime NOT NULL,
		updated_at datetime NULL DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY owner_user_id (owner_user_id),
		KEY tax_id (tax_id),
		KEY type (type),
		KEY subscription_until (subscription_until),
		KEY legacy_id (legacy_id),
		KEY external_id (external_id)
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

	$sql[] = 'CREATE TABLE ' . fc_table( 'applications' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		post_id bigint(20) unsigned NOT NULL,
		kind varchar(20) NOT NULL DEFAULT '',
		owner_company_id bigint(20) unsigned NOT NULL DEFAULT 0,
		company_id bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		type varchar(10) NOT NULL DEFAULT 'apply',
		message text NULL,
		price decimal(10,2) NOT NULL DEFAULT 0,
		currency char(3) NOT NULL DEFAULT 'EUR',
		status varchar(20) NOT NULL DEFAULT 'pending',
		created_at datetime NOT NULL,
		updated_at datetime NULL DEFAULT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY post_company (post_id,company_id),
		KEY owner_status (owner_company_id,status),
		KEY company_id (company_id)
	) $c;";

	/*
	 * Šifarnici, PTT, uplate, mejlovi, istorija.
	 */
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

	$sql[] = 'CREATE TABLE ' . fc_table( 'history' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		company_id bigint(20) unsigned NOT NULL DEFAULT 0,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		event varchar(40) NOT NULL DEFAULT '',
		message varchar(255) NOT NULL DEFAULT '',
		object_kind varchar(20) NOT NULL DEFAULT '',
		object_id bigint(20) unsigned NOT NULL DEFAULT 0,
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY company_created (company_id,created_at)
	) $c;";

	// Praćenje firmi/prevoznika: korisnik prati firmu i dobija obaveštenje kad objavi oglas (imenik/).
	$sql[] = 'CREATE TABLE ' . fc_table( 'follows' ) . " (
		user_id bigint(20) unsigned NOT NULL,
		company_id bigint(20) unsigned NOT NULL,
		follower_company_id bigint(20) unsigned NOT NULL DEFAULT 0,
		created_at datetime NOT NULL,
		PRIMARY KEY  (user_id,company_id),
		KEY company_id (company_id)
	) $c;";

	// Ko je pregledao koji oglas (jedan red po oglasu i firmi, poslednje vreme) – "Pregledani oglasi" i profil.
	$sql[] = 'CREATE TABLE ' . fc_table( 'listing_views' ) . " (
		post_id bigint(20) unsigned NOT NULL,
		company_id bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		kind varchar(20) NOT NULL DEFAULT '',
		views smallint(5) unsigned NOT NULL DEFAULT 1,
		viewed_at datetime NOT NULL,
		PRIMARY KEY  (post_id,company_id),
		KEY company_viewed (company_id,viewed_at)
	) $c;";

	// WhatsApp obaveštenja o novim utovarima (plaćeni paketi) – whatsapp/.
	$sql[] = 'CREATE TABLE ' . fc_table( 'wa_subscriptions' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		company_id bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		package varchar(20) NOT NULL DEFAULT 'daily',
		phone varchar(30) NOT NULL DEFAULT '',
		filters text NULL,
		active tinyint(1) NOT NULL DEFAULT 1,
		paid_until date NULL DEFAULT NULL,
		last_sent_at datetime NULL DEFAULT NULL,
		last_post_id bigint(20) unsigned NOT NULL DEFAULT 0,
		created_at datetime NOT NULL,
		updated_at datetime NULL DEFAULT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY company_id (company_id),
		KEY package_until (package,paid_until)
	) $c;";

	foreach ( apply_filters( 'fc_db_schema', $sql ) as $query ) {
		dbDelta( $query );
	}

	update_option( 'fc_db_version', FC_DB_VERSION );
	do_action( 'fc_db_installed' );
}
