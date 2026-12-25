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
 * Jedan posao kao objekat (CPT fc_posao): id, post_id (oglas), kind, shipper_company_id, carrier_company_id,
 * owner_company_id, application_id, origin, status, price, currency, message, order_no, order (niz polja naloga),
 * order_at, confirm (niz polja potvrde), confirmed_at, completed_at, cancelled_at, cancel_reason …
 *
 * @param int|WP_Post $id Posao.
 * @return object|null
 */
function fc_get_job( $id ) {
	$post = get_post( $id );
	if ( ! $post || 'fc_posao' !== $post->post_type || 'trash' === $post->post_status ) {
		return null;
	}
	$m   = fc_meta_sve( $post->ID );
	$job = array(
		'id'         => (int) $post->ID,
		'post_id'    => (int) $post->post_parent,
		'message'    => $post->post_content,
		'created_by' => (int) $post->post_author,
		'created_at' => $post->post_date,
		'updated_at' => $post->post_modified,
	);
	foreach ( fc_posao_polja() as $kljuc => $polje ) {
		$job[ substr( $kljuc, 4 ) ] = $m[ substr( $kljuc, 4 ) ] ?? ( $polje['default'] ?? '' );
	}
	foreach ( array( 'shipper_company_id', 'carrier_company_id', 'owner_company_id', 'application_id', 'order_user_id', 'confirm_user_id', 'cancelled_by' ) as $broj ) {
		$job[ $broj ] = (int) $job[ $broj ];
	}
	$job['price'] = (float) $job['price'];
	foreach ( array( 'order_at', 'confirmed_at', 'completed_at', 'cancelled_at' ) as $datum ) {
		$job[ $datum ] = $job[ $datum ] ? $job[ $datum ] : null;
	}
	$job['order']   = array();
	$job['confirm'] = array();
	foreach ( array_keys( fc_job_order_fields() ) as $kljuc ) {
		if ( isset( $m[ 'nalog_' . $kljuc ] ) ) {
			$job['order'][ $kljuc ] = (string) $m[ 'nalog_' . $kljuc ];
		}
	}
	foreach ( array_keys( fc_job_confirm_fields() ) as $kljuc ) {
		if ( isset( $m[ 'potvrda_' . $kljuc ] ) ) {
			$job['confirm'][ $kljuc ] = (string) $m[ 'potvrda_' . $kljuc ];
		}
	}
	$oglas                 = get_post( (int) $post->post_parent );
	$job['listing_title']  = $oglas ? $oglas->post_title : '';
	$job['listing_status'] = $oglas ? $oglas->post_status : '';
	$job['shipper_name']   = $job['shipper_company_id'] ? get_the_title( $job['shipper_company_id'] ) : '';
	$job['carrier_name']   = $job['carrier_company_id'] ? get_the_title( $job['carrier_company_id'] ) : '';
	return (object) $job;
}

/**
 * Lista poslova (najnovije promene prve).
 *
 * @param array $args company_id (obe strane), post_id (oglas), status (string|array), limit.
 * @return object[]
 */
function fc_get_jobs( $args = array() ) {
	$mq = array();
	if ( ! empty( $args['company_id'] ) ) {
		$mq[] = array(
			'relation' => 'OR',
			array( 'key' => '_fc_shipper_company_id', 'value' => (int) $args['company_id'] ),
			array( 'key' => '_fc_carrier_company_id', 'value' => (int) $args['company_id'] ),
		);
	}
	if ( ! empty( $args['status'] ) ) {
		$mq[] = array( 'key' => '_fc_status', 'value' => (array) $args['status'], 'compare' => 'IN' );
	}
	$upit = array(
		'post_type'      => 'fc_posao',
		'post_status'    => 'publish',
		'fields'         => 'ids',
		'posts_per_page' => (int) ( $args['limit'] ?? 200 ),
		'no_found_rows'  => true,
		'orderby'        => array(
			'modified' => 'DESC',
			'ID'       => 'DESC',
		),
		'meta_query'     => $mq, // phpcs:ignore WordPress.DB.SlowDBQuery
	);
	if ( ! empty( $args['post_id'] ) ) {
		$upit['post_parent'] = (int) $args['post_id'];
	}
	$q = new WP_Query( $upit );
	return array_values( array_filter( array_map( 'fc_get_job', $q->posts ) ) );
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
 * Upisuje novi posao (CPT fc_posao).
 *
 * @param array $data post_id, kind, shipper_company_id, carrier_company_id, owner_company_id, origin, status,
 *                    price, currency, message, application_id, import_tag.
 * @return int ID.
 */
function fc_job_create( $data ) {
	$oglas = get_post( (int) ( $data['post_id'] ?? 0 ) );
	$id    = (int) wp_insert_post(
		wp_slash(
			array(
				'post_type'    => 'fc_posao',
				'post_status'  => 'publish',
				'post_parent'  => (int) ( $data['post_id'] ?? 0 ),
				'post_author'  => get_current_user_id(),
				'post_title'   => $oglas ? $oglas->post_title : __( 'Posao', 'fluxiocargo' ),
				'post_content' => (string) ( $data['message'] ?? '' ),
			)
		)
	);
	if ( ! $id ) {
		return 0;
	}
	unset( $data['post_id'], $data['message'] );
	fc_meta_upisi(
		$id,
		array_merge(
			array(
				'origin'   => 'application',
				'status'   => 'reserved',
				'currency' => 'EUR',
			),
			$data
		)
	);
	do_action( 'fc_job_created', $id );
	return $id;
}

/**
 * Menja polja posla. 'order_data' i 'confirm_data' su nizovi polja dokumenta (upisuju se kao _fc_nalog_* / _fc_potvrda_*).
 *
 * @param int   $id   Posao.
 * @param array $data Polja.
 */
function fc_job_update( $id, $data ) {
	foreach ( array( 'order_data' => 'nalog_', 'confirm_data' => 'potvrda_' ) as $kljuc => $prefiks ) {
		if ( isset( $data[ $kljuc ] ) && is_array( $data[ $kljuc ] ) ) {
			foreach ( $data[ $kljuc ] as $polje => $vrednost ) {
				update_post_meta( $id, '_fc_' . $prefiks . $polje, $vrednost );
			}
		}
		unset( $data[ $kljuc ] );
	}
	fc_meta_upisi( $id, $data );
	wp_update_post( array( 'ID' => (int) $id ) ); // Osvežava vreme poslednje promene.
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
		// Jedan upit nad postmeta (status + obe strane) – brže od WP_Query sa tri meta uslova.
		$n = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} st ON st.post_id = p.ID AND st.meta_key = '_fc_status' AND st.meta_value IN ('confirmed','completed')
				INNER JOIN {$wpdb->postmeta} sh ON sh.post_id = p.ID AND sh.meta_key = '_fc_shipper_company_id'
				INNER JOIN {$wpdb->postmeta} ca ON ca.post_id = p.ID AND ca.meta_key = '_fc_carrier_company_id'
				WHERE p.post_type = 'fc_posao' AND p.post_status = 'publish'
				AND ( ( sh.meta_value = %d AND ca.meta_value = %d ) OR ( sh.meta_value = %d AND ca.meta_value = %d ) )",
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
 * Firme sa kojima je firma radila (potvrđeni i realizovani poslovi).
 *
 * @param int $company_id Firma.
 * @param int $limit      Max.
 * @return object[] partner_id, name, type, city, country, jobs, completed, last_at
 */
function fc_partneri( $company_id, $limit = 50 ) {
	$po_firmi = array();
	foreach ( fc_get_jobs( array( 'company_id' => $company_id, 'status' => array( 'confirmed', 'completed' ), 'limit' => 500 ) ) as $job ) {
		$partner = fc_job_partner_id( $job, $company_id );
		if ( ! isset( $po_firmi[ $partner ] ) ) {
			$c                    = fc_get_company( $partner );
			$po_firmi[ $partner ] = (object) array(
				'partner_id' => $partner,
				'name'       => $c ? $c->name : '',
				'type'       => $c ? $c->type : '',
				'city'       => $c ? $c->city : '',
				'country'    => $c ? $c->country : '',
				'jobs'       => 0,
				'completed'  => 0,
				'last_at'    => $job->updated_at,
			);
		}
		++$po_firmi[ $partner ]->jobs;
		$po_firmi[ $partner ]->completed += 'completed' === $job->status ? 1 : 0;
	}
	usort( $po_firmi, fn( $x, $y ) => $y->jobs <=> $x->jobs );
	return array_slice( array_values( $po_firmi ), 0, $limit );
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
 * Broj poslova koji čekaju moju radnju (oznaka uz tab "Poslovi").
 *
 * @param int $company_id Firma.
 * @return int
 */
function fc_jobs_waiting_count( $company_id ) {
	if ( ! $company_id ) {
		return 0;
	}
	$n = 0;
	foreach ( fc_get_jobs( array( 'company_id' => $company_id, 'status' => array( 'offered', 'ordered', 'reserved' ), 'limit' => 200 ) ) as $job ) {
		$uloga = fc_job_role( $job, $company_id );
		$n    += ( 'carrier' === $uloga && in_array( $job->status, array( 'offered', 'ordered' ), true ) ) || ( 'shipper' === $uloga && 'reserved' === $job->status ) ? 1 : 0;
	}
	return $n;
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
