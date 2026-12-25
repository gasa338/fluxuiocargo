<?php
/**
 * Modul POSLOVI (folder poslovi/): od prijave do rezervisanog posla.
 *
 * Izdvojen je u svoj folder jer će se nadograđivati i menjati (ugovori, ocene, potpisi, PDF…).
 * Berza (berza/) za njega zna samo preko hookova – modul se može isključiti brisanjem jednog reda u functions.php.
 *
 *   poslovi/poslovi.php         – ovaj fajl: učitavanje, tab "Poslovi", stranica, ekrani, poruke
 *   poslovi/inc/cpt-posao.php   – CPT fc_posao: registracija, spisak meta polja, meta box-ovi u adminu
 *   poslovi/inc/poslovi.php     – posao: statusi, čitanje, prelazi stanja, saradnja (broj zajedničkih poslova)
 *   poslovi/inc/akcije.php      – obrada formi (admin-post): ponuda tereta, odgovor, nalog, potvrda, realizovano, otkaz
 *   poslovi/inc/integracija.php – veza sa berzom: oglas dodeljen → posao, ponovo otvoren → otkaz, oznake saradnje
 *   poslovi/inc/dokumenti.php   – nalog za prevoz i potvrda prevoza: polja, broj, štampa (?fc_dokument=)
 *   poslovi/views/              – lista, posao, ponuda tereta, dokument za štampu
 *   poslovi/README.md           – tok i statusi
 *
 * Tok (utovar): prevoznik inicira (prijava ili preuzimanje) ILI nalogodavac ponudi teret izabranom prevozniku
 *   → nalogodavac prihvati JEDNU ponudu (atomski – druga ne može) → posao "rezervisan", oglas zatvoren za ostale
 *   → nalogodavac pošalje NALOG ZA PREVOZ → prevoznik pošalje POTVRDU PREVOZA → posao "potvrđen"
 *   → realizovano (broji se u saradnju i statistiku profila) / otkazano (oglas se ponovo otvara).
 *
 * Opcije (Berza → Promocije i pravila): jobs_enabled, direct_offers, jobs_payment_days.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

foreach ( array( 'poslovi', 'dokumenti', 'cpt-posao', 'akcije', 'integracija' ) as $fc_posao_deo ) {
	require_once FC_DIR . '/poslovi/inc/' . $fc_posao_deo . '.php';
}

/**
 * Tab "Poslovi" u Moj nalog (posle "Prijave").
 */
add_filter(
	'fc_dashboard_tabs',
	function ( $tabs ) {
		if ( ! fc_jobs_enabled() ) {
			return $tabs;
		}
		$out = array();
		foreach ( $tabs as $k => $t ) {
			$out[ $k ] = $t;
			if ( 'applications' === $k ) {
				$out['jobs'] = array( __( 'Poslovi', 'fluxiocargo' ), 'briefcase', 'jobs', false, 'fc_poslovi', 'poslovi/views/lista', array() );
			}
		}
		return $out;
	},
	5
);

add_filter(
	'fc_system_pages',
	function ( $stranice ) {
		$stranice['jobs'] = array( __( 'Poslovi', 'fluxiocargo' ), 'poslovi', 'fc_poslovi' );
		return $stranice;
	},
	20
);
add_filter( 'fc_zasticene_stranice', fn( $s ) => array_merge( $s, array( 'jobs' ) ) );
add_filter( 'fc_seo_noindex_stranice', fn( $s ) => array_merge( $s, array( 'jobs' ) ) );

/**
 * Poruke posle akcija (?fc_notice=).
 */
add_filter(
	'fc_notice_messages',
	function ( $m ) {
		return array_merge(
			$m,
			array(
				'job_offered'    => array( 'success', __( 'Teret je ponuđen prevozniku. Dobiće obaveštenje mejlom; prvi koji prihvati dobija posao.', 'fluxiocargo' ) ),
				'job_accepted'   => array( 'success', __( 'Prihvatili ste ponudu – posao je rezervisan za vas. Sledeći korak: nalog za prevoz.', 'fluxiocargo' ) ),
				'job_declined'   => array( 'success', __( 'Ponuda je odbijena.', 'fluxiocargo' ) ),
				'job_withdrawn'  => array( 'success', __( 'Ponuda je povučena.', 'fluxiocargo' ) ),
				'job_order_sent' => array( 'success', __( 'Nalog za prevoz je poslat prevozniku.', 'fluxiocargo' ) ),
				'job_confirmed'  => array( 'success', __( 'Potvrda prevoza je poslata – posao je rezervisan i potvrđen.', 'fluxiocargo' ) ),
				'job_completed'  => array( 'success', __( 'Posao je označen kao realizovan. Hvala!', 'fluxiocargo' ) ),
				'job_cancelled'  => array( 'success', __( 'Posao je otkazan, a oglas je ponovo otvoren na berzi.', 'fluxiocargo' ) ),
				'job_taken'      => array( 'error', __( 'Ovaj teret je u međuvremenu dodeljen drugom prevozniku.', 'fluxiocargo' ) ),
				'job_invalid'    => array( 'error', __( 'Ova radnja trenutno nije moguća za ovaj posao.', 'fluxiocargo' ) ),
			)
		);
	}
);
