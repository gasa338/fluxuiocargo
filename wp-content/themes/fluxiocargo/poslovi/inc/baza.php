<?php
/**
 * Tabela wp_fc_jobs – jedan red = jedan posao (ili ponuda tereta) između dve firme za jedan oglas.
 *
 *   post_id, kind              oglas (utovar ili slobodan kamion)
 *   shipper_company_id         NALOGODAVAC (daje teret, izdaje nalog za prevoz)
 *   carrier_company_id         PREVOZNIK (vozi, šalje potvrdu prevoza)
 *   owner_company_id           firma čiji je oglas (kod utovara = nalogodavac, kod kamiona = prevoznik)
 *   origin                     application (prihvaćena prijava) | claim (preuzeto jednim klikom) | offer (nalogodavac ponudio)
 *   status                     offered | declined | withdrawn | reserved | ordered | confirmed | completed | cancelled
 *   price, currency            dogovorena cena (iz prijave, ponude ili naloga)
 *   message                    poruka uz ponudu tereta
 *   order_no, order_data       NALOG ZA PREVOZ (broj + polja kao JSON), order_at, order_user_id
 *   confirm_data               POTVRDA PREVOZA (JSON), confirmed_at, confirm_user_id
 *   completed_at, cancelled_at, cancel_reason, cancelled_by (firma)
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'fc_db_schema',
	function ( $sql ) {
		global $wpdb;
		$sql[] = 'CREATE TABLE ' . fc_table( 'jobs' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		post_id bigint(20) unsigned NOT NULL,
		kind varchar(20) NOT NULL DEFAULT 'load',
		shipper_company_id bigint(20) unsigned NOT NULL DEFAULT 0,
		carrier_company_id bigint(20) unsigned NOT NULL DEFAULT 0,
		owner_company_id bigint(20) unsigned NOT NULL DEFAULT 0,
		application_id bigint(20) unsigned NOT NULL DEFAULT 0,
		origin varchar(20) NOT NULL DEFAULT 'application',
		status varchar(20) NOT NULL DEFAULT 'reserved',
		price decimal(10,2) NOT NULL DEFAULT 0,
		currency char(3) NOT NULL DEFAULT 'EUR',
		message text NULL,
		order_no varchar(30) NOT NULL DEFAULT '',
		order_data longtext NULL,
		order_at datetime NULL DEFAULT NULL,
		order_user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		confirm_data longtext NULL,
		confirmed_at datetime NULL DEFAULT NULL,
		confirm_user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		completed_at datetime NULL DEFAULT NULL,
		cancelled_at datetime NULL DEFAULT NULL,
		cancelled_by bigint(20) unsigned NOT NULL DEFAULT 0,
		cancel_reason varchar(255) NOT NULL DEFAULT '',
		created_by bigint(20) unsigned NOT NULL DEFAULT 0,
		import_tag varchar(30) NOT NULL DEFAULT '',
		created_at datetime NOT NULL,
		updated_at datetime NULL DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY post_status (post_id,status),
		KEY shipper (shipper_company_id,status),
		KEY carrier (carrier_company_id,status)
	) " . $wpdb->get_charset_collate() . ';';
		return $sql;
	}
);
