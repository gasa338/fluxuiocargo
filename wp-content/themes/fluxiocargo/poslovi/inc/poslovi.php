<?php
/**
 * POSAO – statusi, čitanje, prelazi stanja i saradnja.
 *
 * Statusi i ko sledeći radi:
 *   offered    nalogodavac je ponudio teret prevozniku            → prevoznik: prihvati / odbij; nalogodavac: povuci
 *   declined   prevoznik je odbio ponudu                          (kraj)
 *   withdrawn  ponuda povučena (ili je teret dodeljen drugome)    (kraj)
 *   reserved   posao dodeljen, oglas zatvoren za ostale           → nalogodavac: nalog za prevoz
 *   ordered    nalog poslat                                       → prevoznik: potvrda prevoza
 *   confirmed  potvrda poslata – POSAO REZERVISAN I POTVRĐEN      → bilo ko: realizovano
 *   completed  realizovano (broji se u saradnju)                  (kraj)
 *   cancelled  otkazano (oglas se ponovo otvara)                  (kraj)
 *
 * Funkcije:
 *   fc_jobs_enabled(), fc_direct_offers_enabled()
 *   fc_job_statuses(), fc_job_status_color( $status )
 *   fc_get_job( $id ), fc_get_jobs( $args ), fc_active_job_for_listing( $post_id )
 *   fc_job_create( $data ), fc_job_update( $id, $data ), fc_job_set_status( $id, $status, $extra )
 *   fc_job_role( $job, $company_id )        'shipper' | 'carrier' | ''
 *   fc_job_partner_id( $job, $company_id )  ID druge strane
 *   fc_user_can_see_job( $job )
 *   fc_saradnja_broj( $a, $b )              broj potvrđenih/realizovanih poslova između dve firme
 *   fc_partneri( $company_id )              firme sa kojima je firma radila (broj poslova, poslednji posao)
 *
 * Hookovi: fc_job_created ( $id ), fc_job_status_changed ( $id, $status, $old )
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Da li su poslovi (nalog/potvrda) uključeni.
 *
 * @return bool
 */
function fc_jobs_enabled() {
	return (bool) apply_filters( 'fc_jobs_enabled', (bool) fc_option( 'jobs_enabled', 1 ) );
}

/**
 * Da li nalogodavac sme da ponudi teret izabranom prevozniku.
 *
 * @return bool
 */
function fc_direct_offers_enabled() {
	return fc_jobs_enabled() && (bool) apply_filters( 'fc_direct_offers_enabled', (bool) fc_option( 'direct_offers', 1 ) );
}

/**
 * Nazivi statusa.
 *
 * @return array
 */
function fc_job_statuses() {
	return array(
		'offered'   => __( 'Ponuđeno prevozniku', 'fluxiocargo' ),
		'declined'  => __( 'Ponuda odbijena', 'fluxiocargo' ),
		'withdrawn' => __( 'Ponuda povučena', 'fluxiocargo' ),
		'reserved'  => __( 'Dodeljeno – čeka nalog', 'fluxiocargo' ),
		'ordered'   => __( 'Nalog poslat – čeka potvrdu', 'fluxiocargo' ),
		'confirmed' => __( 'Potvrđeno – posao rezervisan', 'fluxiocargo' ),
		'completed' => __( 'Realizovano', 'fluxiocargo' ),
		'cancelled' => __( 'Otkazano', 'fluxiocargo' ),
	);
}

/**
 * Statusi koji su "u toku" (posao zauzima oglas).
 *
 * @return string[]
 */
function fc_job_active_statuses() {
	return array( 'reserved', 'ordered', 'confirmed' );
}

/**
 * CSS klase oznake statusa.
 *
 * @param string $status Status.
 * @return string
 */
function fc_job_status_color( $status ) {
	$boje = array(
		'offered'   => 'bg-accent-soft text-secondary',
		'declined'  => 'bg-red-100 text-red-700',
		'withdrawn' => 'bg-slate-100 text-slate-600',
		'reserved'  => 'bg-primary-soft text-primary',
		'ordered'   => 'bg-primary-soft text-primary',
		'confirmed' => 'bg-success/10 text-success',
		'completed' => 'bg-success text-white',
		'cancelled' => 'bg-slate-100 text-slate-600',
	);
	return $boje[ $status ] ?? 'bg-slate-100 text-slate-600';
}

/**
 * Jedan posao (order_data i confirm_data dekodirani u nizove).
 *
 * @param int $id ID.
 * @return object|null
 */
function fc_get_job( $id ) {
	global $wpdb;
	$job = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . fc_table( 'jobs' ) . ' WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	return $job ? fc_job_prepare( $job ) : null;
}

/**
 * Dekodira JSON kolone.
 *
 * @param object $job Red.
 * @return object
 */
function fc_job_prepare( $job ) {
	$job->order   = $job->order_data ? (array) json_decode( $job->order_data, true ) : array();
	$job->confirm = $job->confirm_data ? (array) json_decode( $job->confirm_data, true ) : array();
	return $job;
}

/**
 * Lista poslova.
 *
 * @param array $args company_id (obe strane), post_id, status (string|array), limit.
 * @return object[]
 */
function fc_get_jobs( $args = array() ) {
	global $wpdb;
	$where = array( '1=1' );
	if ( ! empty( $args['company_id'] ) ) {
		$where[] = $wpdb->prepare( '(j.shipper_company_id = %d OR j.carrier_company_id = %d)', $args['company_id'], $args['company_id'] );
	}
	if ( ! empty( $args['post_id'] ) ) {
		$where[] = $wpdb->prepare( 'j.post_id = %d', $args['post_id'] );
	}
	if ( ! empty( $args['status'] ) ) {
		$where[] = 'j.status IN ' . fc_sql_in( (array) $args['status'] );
	}
	$rows = $wpdb->get_results(
		'SELECT j.*, p.post_title AS listing_title, p.post_status AS listing_status, s.name AS shipper_name, c.name AS carrier_name
		FROM ' . fc_table( 'jobs' ) . " j
		LEFT JOIN {$wpdb->posts} p ON p.ID = j.post_id
		LEFT JOIN " . fc_table( 'companies' ) . ' s ON s.id = j.shipper_company_id
		LEFT JOIN ' . fc_table( 'companies' ) . ' c ON c.id = j.carrier_company_id
		WHERE ' . implode( ' AND ', $where ) . ' ORDER BY COALESCE(j.updated_at, j.created_at) DESC, j.id DESC LIMIT ' . (int) ( $args['limit'] ?? 200 ) // phpcs:ignore WordPress.DB.PreparedSQL
	);
	return array_map( 'fc_job_prepare', (array) $rows );
}

/**
 * Posao u toku za oglas (rezervisan / nalog / potvrđen).
 *
 * @param int $post_id Oglas.
 * @return object|null
 */
function fc_active_job_for_listing( $post_id ) {
	$jobs = fc_get_jobs(
		array(
			'post_id' => $post_id,
			'status'  => fc_job_active_statuses(),
			'limit'   => 1,
		)
	);
	return $jobs ? $jobs[0] : null;
}

/**
 * Ko je nalogodavac a ko prevoznik za oglas i drugu firmu.
 * Utovar: vlasnik oglasa daje teret. Slobodan kamion: vlasnik oglasa vozi.
 *
 * @param object $row        Oglas.
 * @param int    $partner_id Druga firma.
 * @return array [shipper_id, carrier_id]
 */
function fc_job_sides( $row, $partner_id ) {
	return 'truck' === $row->kind ? array( (int) $partner_id, (int) $row->company_id ) : array( (int) $row->company_id, (int) $partner_id );
}

/**
 * Upisuje novi posao.
 *
 * @param array $data post_id, kind, shipper_company_id, carrier_company_id, owner_company_id, origin, status, price, currency, message, application_id.
 * @return int ID.
 */
function fc_job_create( $data ) {
	global $wpdb;
	$data = wp_parse_args(
		$data,
		array(
			'origin'     => 'application',
			'status'     => 'reserved',
			'currency'   => 'EUR',
			'created_by' => get_current_user_id(),
			'created_at' => current_time( 'mysql' ),
		)
	);
	$wpdb->insert( fc_table( 'jobs' ), $data );
	$id = (int) $wpdb->insert_id;
	do_action( 'fc_job_created', $id );
	return $id;
}

/**
 * Menja polja posla.
 *
 * @param int   $id   Posao.
 * @param array $data Polja (order_data / confirm_data mogu biti nizovi).
 */
function fc_job_update( $id, $data ) {
	global $wpdb;
	foreach ( array( 'order_data', 'confirm_data' ) as $json ) {
		if ( isset( $data[ $json ] ) && is_array( $data[ $json ] ) ) {
			$data[ $json ] = wp_json_encode( $data[ $json ], JSON_UNESCAPED_UNICODE );
		}
	}
	$data['updated_at'] = current_time( 'mysql' );
	$wpdb->update( fc_table( 'jobs' ), $data, array( 'id' => (int) $id ) );
}

/**
 * Menja status (+ dodatna polja) i poziva hook.
 *
 * @param int    $id     Posao.
 * @param string $status Novi status.
 * @param array  $extra  Dodatna polja.
 */
function fc_job_set_status( $id, $status, $extra = array() ) {
	$job = fc_get_job( $id );
	if ( ! $job || ! isset( fc_job_statuses()[ $status ] ) ) {
		return;
	}
	fc_job_update( $id, array_merge( $extra, array( 'status' => $status ) ) );
	do_action( 'fc_job_status_changed', (int) $id, $status, $job->status );
}

/**
 * Uloga firme u poslu.
 *
 * @param object $job        Posao.
 * @param int    $company_id Firma (0 = trenutna).
 * @return string shipper | carrier | ''
 */
function fc_job_role( $job, $company_id = 0 ) {
	$company_id = $company_id ? (int) $company_id : fc_get_user_company_id();
	if ( ! $company_id ) {
		return '';
	}
	if ( (int) $job->shipper_company_id === $company_id ) {
		return 'shipper';
	}
	return (int) $job->carrier_company_id === $company_id ? 'carrier' : '';
}

/**
 * Druga strana u poslu.
 *
 * @param object $job        Posao.
 * @param int    $company_id Moja firma (0 = trenutna).
 * @return int
 */
function fc_job_partner_id( $job, $company_id = 0 ) {
	return 'shipper' === fc_job_role( $job, $company_id ) ? (int) $job->carrier_company_id : (int) $job->shipper_company_id;
}

/**
 * Da li korisnik vidi posao (strana u poslu ili administrator sajta).
 *
 * @param object $job Posao.
 * @return bool
 */
function fc_user_can_see_job( $job ) {
	return $job && is_user_logged_in() && ( fc_is_admin_user() || '' !== fc_job_role( $job ) );
}

/**
 * Da li trenutni korisnik sme da radi u ime firme u poslu (vlasnik, administrator naloga ili
 * korisnik koji je objavio oglas / poslao prijavu – svi članovi firme koji imaju pristup berzi).
 *
 * @param object $job Posao.
 * @return bool
 */
function fc_user_can_act_on_job( $job ) {
	return $job && fc_user_has_access() && '' !== fc_job_role( $job );
}

/**
 * Broj potvrđenih i realizovanih poslova između dve firme (u oba smera).
 *
 * @param int $a Firma A.
 * @param int $b Firma B.
 * @return int
 */
function fc_saradnja_broj( $a, $b ) {
	global $wpdb;
	if ( ! $a || ! $b || (int) $a === (int) $b ) {
		return 0;
	}
	$kes = 'saradnja_' . min( $a, $b ) . '_' . max( $a, $b );
	$n   = wp_cache_get( $kes, 'fc_jobs' );
	if ( false === $n ) {
		$n = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM ' . fc_table( 'jobs' ) . " WHERE status IN ('confirmed','completed')
				AND ((shipper_company_id = %d AND carrier_company_id = %d) OR (shipper_company_id = %d AND carrier_company_id = %d))", // phpcs:ignore WordPress.DB.PreparedSQL
				$a,
				$b,
				$b,
				$a
			)
		);
		wp_cache_set( $kes, $n, 'fc_jobs', 300 );
	}
	return (int) $n;
}

/**
 * Firme sa kojima je firma radila.
 *
 * @param int $company_id Firma.
 * @param int $limit      Max.
 * @return object[] partner_id, name, type, jobs, completed, last_at
 */
function fc_partneri( $company_id, $limit = 50 ) {
	global $wpdb;
	return (array) $wpdb->get_results(
		$wpdb->prepare(
			'SELECT x.partner_id, c.name, c.type, c.city, c.country, COUNT(*) AS jobs, SUM(x.status = %s) AS completed, MAX(x.dt) AS last_at FROM (
				SELECT IF(shipper_company_id = %d, carrier_company_id, shipper_company_id) AS partner_id, status, COALESCE(updated_at, created_at) AS dt
				FROM ' . fc_table( 'jobs' ) . " WHERE (shipper_company_id = %d OR carrier_company_id = %d) AND status IN ('confirmed','completed')
			) x LEFT JOIN " . fc_table( 'companies' ) . ' c ON c.id = x.partner_id GROUP BY x.partner_id ORDER BY jobs DESC, last_at DESC LIMIT %d', // phpcs:ignore WordPress.DB.PreparedSQL
			'completed',
			$company_id,
			$company_id,
			$company_id,
			$limit
		)
	);
}

/**
 * Oznaka "Sarađivali ste N×" (prazno ako nije bilo saradnje).
 *
 * @param int $company_id Druga firma.
 * @return string HTML.
 */
function fc_saradnja_oznaka( $company_id ) {
	$n = fc_saradnja_broj( fc_get_user_company_id(), (int) $company_id );
	if ( ! $n ) {
		return '<span class="fc-badge bg-slate-100 text-slate-500" title="' . esc_attr__( 'Još niste radili zajedno preko berze', 'fluxiocargo' ) . '">' . esc_html__( 'Nova saradnja', 'fluxiocargo' ) . '</span>';
	}
	/* translators: %d: broj poslova */
	return '<span class="fc-badge bg-success/10 text-success" title="' . esc_attr__( 'Potvrđeni i realizovani poslovi preko berze', 'fluxiocargo' ) . '">' . fc_icon( 'briefcase', 'w-3 h-3' ) . ' ' . esc_html( sprintf( _n( 'Sarađivali ste %d put', 'Sarađivali ste %d puta', $n, 'fluxiocargo' ), $n ) ) . '</span>';
}

/**
 * Broj poslova koji čekaju moju radnju (za oznaku u meniju i pregledu).
 *
 * @param int $company_id Firma.
 * @return int
 */
function fc_jobs_waiting_count( $company_id ) {
	global $wpdb;
	if ( ! $company_id ) {
		return 0;
	}
	return (int) $wpdb->get_var(
		$wpdb->prepare(
			'SELECT COUNT(*) FROM ' . fc_table( 'jobs' ) . " WHERE (carrier_company_id = %d AND status IN ('offered','ordered')) OR (shipper_company_id = %d AND status = 'reserved')", // phpcs:ignore WordPress.DB.PreparedSQL
			$company_id,
			$company_id
		)
	);
}

/**
 * Brisanje keša saradnje kad se promeni status.
 */
add_action(
	'fc_job_status_changed',
	function ( $id ) {
		$job = fc_get_job( $id );
		if ( $job ) {
			wp_cache_delete( 'saradnja_' . min( $job->shipper_company_id, $job->carrier_company_id ) . '_' . max( $job->shipper_company_id, $job->carrier_company_id ), 'fc_jobs' );
		}
	}
);
