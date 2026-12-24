<?php
/**
 * Firme i članovi firmi.
 *
 * Model:
 *   - Svaki registrovani nalog pripada jednoj FIRMI (tabela fc_companies).
 *   - Vozač sa kamionom (preduzetnik) je takođe "firma" tipa "driver" sa jednim članom.
 *   - WP korisnik je vezan za firmu preko tabele fc_members (user_id, company_id, member_role).
 *   - member_role:
 *       owner    vlasnik firme – sve, uključujući podatke firme, uloge i automatsku obnovu pretplate
 *       manager  ADMINISTRATOR NALOGA (najviše 1 po firmi) – vodi nalog: svi oglasi firme, prijave,
 *                zaposleni, vozni park, plaćanje; NE menja podatke firme, uloge ni automatsku obnovu
 *       employee zaposleni – objavljuje i vodi svoje oglase
 *   - Pretplata (subscription_until) se vodi na nivou firme - važi za sve njene korisnike.
 *
 * Funkcije:
 *   fc_company_types()                     tipovi firmi
 *   fc_get_company( $id )                  objekat firme ili null
 *   fc_create_company( $data )             nova firma, vraća ID
 *   fc_update_company( $id, $data )
 *   fc_find_company_by_tax_id( $pib )
 *   fc_add_member( $user_id, $company_id, $role, $extra )
 *   fc_get_member( $user_id )              red iz fc_members
 *   fc_get_user_company_id( $user_id )     ID firme korisnika (0 ako nema)
 *   fc_current_company()                   firma ulogovanog korisnika
 *   fc_is_company_owner( $user_id )
 *   fc_get_company_members( $company_id )  lista korisnika firme
 *   fc_company_emails( $company_id )       email adrese za obaveštenja (firma + vlasnik)
 *
 * Hookovi: fc_company_created, fc_company_updated, fc_member_added, fc_member_removed
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tipovi naloga/firmi.
 *
 * @return array
 */
function fc_company_types() {
	return apply_filters(
		'fc_company_types',
		array(
			'shipper' => __( 'Nalogodavac / Špediter', 'fluxiocargo' ),
			'carrier' => __( 'Transportna firma (prevoznik)', 'fluxiocargo' ),
			'driver'  => __( 'Vozač sa kamionom (preduzetnik)', 'fluxiocargo' ),
		)
	);
}

/**
 * Firma po ID-u.
 *
 * @param int $id ID firme.
 * @return object|null
 */
function fc_get_company( $id ) {
	global $wpdb;
	if ( ! $id ) {
		return null;
	}
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . fc_table( 'companies' ) . ' WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/**
 * Dozvoljena polja firme i njihovo čišćenje.
 *
 * @param array $data Ulaz.
 * @return array
 */
function fc_clean_company_data( $data ) {
	$map = array(
		'owner_user_id'      => 'absint',
		'type'               => 'sanitize_key',
		'name'               => 'sanitize_text_field',
		'tax_id'             => 'sanitize_text_field',
		'reg_number'         => 'sanitize_text_field',
		'address'            => 'sanitize_text_field',
		'city'               => 'sanitize_text_field',
		'zip'                => 'sanitize_text_field',
		'country'            => 'sanitize_text_field',
		'phone'              => 'sanitize_text_field',
		'email'              => 'sanitize_email',
		'website'            => 'esc_url_raw',
		'description'        => 'sanitize_textarea_field',
		'verified'           => 'absint',
		'blocked'            => 'absint',
		'subscription_until' => 'fc_clean_date',
		'promo_hours'        => 'fc_clean_override',
		'promo_auto'         => 'fc_clean_override',
		'can_claim'          => 'fc_clean_override',
		'auto_renew'         => 'absint',
		'import_approved'    => 'absint',
		'external_id'        => 'sanitize_text_field',
		'legacy_id'          => 'absint',
	);
	$clean = array();
	foreach ( $map as $key => $fn ) {
		if ( array_key_exists( $key, $data ) ) {
			$clean[ $key ] = call_user_func( $fn, $data[ $key ] );
		}
	}
	if ( isset( $clean['type'] ) && ! isset( fc_company_types()[ $clean['type'] ] ) ) {
		$clean['type'] = 'shipper';
	}
	if ( isset( $clean['country'] ) ) {
		$clean['country'] = fc_is_country( $clean['country'] ) ? strtoupper( $clean['country'] ) : 'RS';
	}
	return $clean;
}

/**
 * Vrednost "po firmi" koja može biti -1 (= podrazumevano iz opcija) ili broj >= 0.
 *
 * @param mixed $value Ulaz.
 * @return int
 */
function fc_clean_override( $value ) {
	return ( '' === $value || null === $value || (int) $value < 0 ) ? -1 : (int) $value;
}

/**
 * Kreira firmu.
 *
 * @param array $data Podaci (vidi fc_clean_company_data()).
 * @return int ID firme (0 ako nije uspelo).
 */
function fc_create_company( $data ) {
	global $wpdb;
	$clean               = fc_clean_company_data( $data );
	$clean['created_at'] = current_time( 'mysql' );

	if ( ! $wpdb->insert( fc_table( 'companies' ), $clean ) ) {
		return 0;
	}
	$id = (int) $wpdb->insert_id;
	do_action( 'fc_company_created', $id, $clean );
	return $id;
}

/**
 * Menja podatke firme.
 *
 * @param int   $id   ID firme.
 * @param array $data Podaci.
 * @return bool
 */
function fc_update_company( $id, $data ) {
	global $wpdb;
	$clean               = fc_clean_company_data( $data );
	$clean['updated_at'] = current_time( 'mysql' );
	$ok                  = false !== $wpdb->update( fc_table( 'companies' ), $clean, array( 'id' => (int) $id ) );
	do_action( 'fc_company_updated', (int) $id, $clean );
	return $ok;
}

/**
 * Firma po PIB-u.
 *
 * @param string $tax_id PIB.
 * @return object|null
 */
function fc_find_company_by_tax_id( $tax_id ) {
	global $wpdb;
	$tax_id = trim( (string) $tax_id );
	if ( '' === $tax_id ) {
		return null;
	}
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . fc_table( 'companies' ) . ' WHERE tax_id = %s LIMIT 1', $tax_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/**
 * Povezuje WP korisnika sa firmom.
 *
 * @param int    $user_id    WP korisnik.
 * @param int    $company_id Firma.
 * @param string $role       owner|manager|employee.
 * @param array  $extra      phone, position, activation_key.
 */
function fc_add_member( $user_id, $company_id, $role = 'employee', $extra = array() ) {
	global $wpdb;
	$wpdb->replace(
		fc_table( 'members' ),
		array(
			'user_id'        => (int) $user_id,
			'company_id'     => (int) $company_id,
			'member_role'    => in_array( $role, array( 'owner', 'manager' ), true ) ? $role : 'employee',
			'phone'          => sanitize_text_field( $extra['phone'] ?? '' ),
			'position'       => sanitize_text_field( $extra['position'] ?? '' ),
			'activation_key' => sanitize_text_field( $extra['activation_key'] ?? '' ),
			'created_at'     => current_time( 'mysql' ),
		)
	);
	wp_cache_delete( (int) $user_id, 'fc_members' );
	do_action( 'fc_member_added', (int) $user_id, (int) $company_id, $role );
}

/**
 * Menja podatke člana (phone, position, activation_key).
 *
 * @param int   $user_id WP korisnik.
 * @param array $data    Polja.
 */
function fc_update_member( $user_id, $data ) {
	global $wpdb;
	$allowed = array_intersect_key( $data, array_flip( array( 'phone', 'position', 'activation_key', 'member_role' ) ) );
	$wpdb->update( fc_table( 'members' ), array_map( 'sanitize_text_field', $allowed ), array( 'user_id' => (int) $user_id ) );
	wp_cache_delete( (int) $user_id, 'fc_members' );
}

/**
 * Uklanja člana iz firme i briše njegov WP nalog (oglasi ostaju firmi).
 *
 * @param int $user_id WP korisnik.
 */
function fc_remove_member( $user_id ) {
	global $wpdb;
	$member = fc_get_member( $user_id );
	if ( ! $member ) {
		return;
	}
	$wpdb->delete( fc_table( 'members' ), array( 'user_id' => (int) $user_id ) );
	wp_cache_delete( (int) $user_id, 'fc_members' );

	require_once ABSPATH . 'wp-admin/includes/user.php';
	// Sadržaj (WP postovi) se prebacuje na vlasnika firme.
	$company = fc_get_company( $member->company_id );
	wp_delete_user( (int) $user_id, $company ? (int) $company->owner_user_id : null );

	do_action( 'fc_member_removed', (int) $user_id, (int) $member->company_id );
}

/**
 * Red iz fc_members za korisnika.
 *
 * @param int $user_id WP korisnik.
 * @return object|null
 */
function fc_get_member( $user_id ) {
	global $wpdb;
	$user_id = (int) $user_id;
	if ( ! $user_id ) {
		return null;
	}
	$found  = false;
	$member = wp_cache_get( $user_id, 'fc_members', false, $found );
	if ( ! $found ) {
		$member = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . fc_table( 'members' ) . ' WHERE user_id = %d', $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		wp_cache_set( $user_id, $member, 'fc_members' );
	}
	return $member;
}

/**
 * ID firme korisnika.
 *
 * @param int $user_id WP korisnik (podrazumevano ulogovani).
 * @return int
 */
function fc_get_user_company_id( $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	$member  = fc_get_member( $user_id );
	return $member ? (int) $member->company_id : 0;
}

/**
 * Firma ulogovanog korisnika.
 *
 * @return object|null
 */
function fc_current_company() {
	static $cache = array();
	$user_id = get_current_user_id();
	if ( ! array_key_exists( $user_id, $cache ) ) {
		$cache[ $user_id ] = fc_get_company( fc_get_user_company_id() );
	}
	return $cache[ $user_id ];
}

/**
 * Da li je korisnik vlasnik (administrator) svoje firme.
 *
 * @param int $user_id WP korisnik.
 * @return bool
 */
function fc_is_company_owner( $user_id = 0 ) {
	$member = fc_get_member( $user_id ? $user_id : get_current_user_id() );
	return $member && 'owner' === $member->member_role;
}

/**
 * Uloge u firmi i nazivi.
 *
 * @return array
 */
function fc_member_roles() {
	return apply_filters(
		'fc_member_roles',
		array(
			'owner'    => __( 'Vlasnik firme', 'fluxiocargo' ),
			'manager'  => __( 'Administrator naloga', 'fluxiocargo' ),
			'employee' => __( 'Zaposleni', 'fluxiocargo' ),
		)
	);
}

/**
 * Da li je korisnik administrator naloga (manager) svoje firme.
 *
 * @param int $user_id WP korisnik.
 * @return bool
 */
function fc_is_company_manager( $user_id = 0 ) {
	$member = fc_get_member( $user_id ? $user_id : get_current_user_id() );
	return $member && 'manager' === $member->member_role;
}

/**
 * Da li korisnik VODI NALOG firme: vlasnik ili administrator naloga (ili administrator sajta).
 * Vodi: sve oglase firme, prijave, zaposlene, vozni park, plaćanje.
 * Podatke firme, uloge i automatsku obnovu menja SAMO vlasnik (fc_is_company_owner).
 *
 * @param int $user_id WP korisnik.
 * @return bool
 */
function fc_can_manage_account( $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	$can     = user_can( $user_id, 'manage_options' ) || fc_is_company_owner( $user_id ) || fc_is_company_manager( $user_id );
	return (bool) apply_filters( 'fc_can_manage_account', $can, $user_id );
}

/**
 * Administrator naloga firme (član sa ulogom manager) ili null.
 *
 * @param int $company_id Firma.
 * @return object|null
 */
function fc_company_manager( $company_id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . fc_table( 'members' ) . " WHERE company_id = %d AND member_role = 'manager' LIMIT 1", $company_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/**
 * Članovi firme sa podacima iz WP korisnika.
 *
 * @param int $company_id Firma.
 * @return array Objekti: user_id, member_role, phone, position, display_name, user_email
 */
function fc_get_company_members( $company_id ) {
	global $wpdb;
	return $wpdb->get_results(
		$wpdb->prepare(
			'SELECT m.*, u.display_name, u.user_email FROM ' . fc_table( 'members' ) . " m
			INNER JOIN {$wpdb->users} u ON u.ID = m.user_id
			WHERE m.company_id = %d ORDER BY FIELD(m.member_role, 'owner', 'manager', 'employee'), u.display_name", // phpcs:ignore WordPress.DB.PreparedSQL
			$company_id
		)
	);
}

/**
 * Email adrese na koje idu obaveštenja o pretplati: email firme + email vlasnika.
 *
 * @param int $company_id Firma.
 * @return array
 */
function fc_company_emails( $company_id ) {
	$company = fc_get_company( $company_id );
	if ( ! $company ) {
		return array();
	}
	$emails = array();
	if ( is_email( $company->email ) ) {
		$emails[] = $company->email;
	}
	$owner = get_userdata( (int) $company->owner_user_id );
	if ( $owner && is_email( $owner->user_email ) ) {
		$emails[] = $owner->user_email;
	}
	return apply_filters( 'fc_company_emails', array_values( array_unique( array_map( 'strtolower', $emails ) ) ), $company );
}

/**
 * Kada administrator obriše WP korisnika iz admina, uklanja se i veza sa firmom.
 */
add_action(
	'deleted_user',
	function ( $user_id ) {
		global $wpdb;
		$wpdb->delete( fc_table( 'members' ), array( 'user_id' => (int) $user_id ) );
	}
);
