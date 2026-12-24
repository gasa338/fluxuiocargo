<?php
/**
 * Spisak SVIH mejlova koje aplikacija šalje. Ključ = ime šablona u views/mejlovi/{ključ}.php
 * (šablon pravi naslov i sadržaj; ovde su opis za administraciju i primer za pregled).
 *
 * Novi mejl:
 *   1. šablon views/mejlovi/{ključ}.php (postavlja $subject i ispisuje telo),
 *   2. red ovde (ili filter fc_mejl_tipovi),
 *   3. slanje: fc_send_email( $za, '{ključ}', [ ... ] ).
 *
 * Polja: naziv, opis, primalac, kada, grupa, primer (callable koji vraća promenljive za šablon).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Oznake koje rade u naslovu, zaglavlju i tekstu svakog mejla.
 *
 * @return array
 */
function fc_mejl_opste_zamene() {
	return array(
		'{naslov}'  => __( 'naslov koji napravi aplikacija', 'fluxiocargo' ),
		'{sadrzaj}' => __( 'sadržaj koji napravi aplikacija (detalji, dugmad, linkovi)', 'fluxiocargo' ),
		'{ime}'     => __( 'ime primaoca (ako je korisnik sajta)', 'fluxiocargo' ),
		'{firma}'   => __( 'naziv firme (ako se mejl odnosi na firmu)', 'fluxiocargo' ),
		'{sajt}'    => __( 'naziv aplikacije', 'fluxiocargo' ),
		'{url}'     => __( 'adresa sajta', 'fluxiocargo' ),
	);
}

/**
 * Primer firme i oglasa za pregled i probni mejl.
 *
 * @return array [company, row]
 */
function fc_mejl_primer_objekti() {
	$company = (object) array(
		'id'                 => 0,
		'name'               => 'Demo Trans d.o.o.',
		'type'               => 'carrier',
		'address'            => 'Industrijska 5',
		'zip'                => '21000',
		'city'               => 'Novi Sad',
		'country'            => 'RS',
		'phone'              => '+381 64 123 4567',
		'email'              => 'office@example.com',
		'subscription_until' => wp_date( 'Y-m-d', strtotime( '+3 days' ) ),
		'auto_renew'         => 1,
		'created_at'         => current_time( 'mysql' ),
	);
	$row     = (object) array(
		'id'          => 0,
		'kind'        => 'load',
		'code'        => 'KX7QA2',
		'title'       => 'Utovar Beograd (RS) → München (DE)',
		'company_id'  => 0,
		'description' => 'Paletizovana roba, 33 EUR palete',
	);
	$app     = (object) array(
		'type'     => 'apply',
		'status'   => 'accepted',
		'price'    => 1450,
		'currency' => 'EUR',
		'message'  => 'Imamo slobodan šleper u tom terminu.',
		'company_id' => 0,
	);
	return array( $company, $row, $app );
}

/**
 * Primer posla za pregled mejlova modula Poslovi.
 *
 * @param array  $c      [company, row, app].
 * @param string $status Status.
 * @return array
 */
function fc_mejl_primer_posao( $c, $status = 'ordered' ) {
	$job = (object) array(
		'id'                 => 42,
		'status'             => $status,
		'shipper_company_id' => 0,
		'carrier_company_id' => 1,
		'price'              => 1450,
		'currency'           => 'EUR',
		'message'            => 'Utovar ujutru od 7h, potrebna cerada.',
		'order_no'           => 'NP-' . wp_date( 'Y' ) . '-00042',
		'order'              => array( 'utovar_adresa' => 'Autoput 22, 11070 Beograd, Srbija', 'utovar_datum' => wp_date( 'Y-m-d', strtotime( '+2 days' ) ), 'istovar_adresa' => '80331 München, Nemačka', 'cena' => '1450', 'valuta' => 'EUR' ),
		'confirm'            => array( 'kamion' => 'NS-123-AB', 'prikolica' => 'NS-456-CD', 'vozac' => 'Petar Petrović', 'telefon' => '+381 64 111 2222', 'dolazak' => wp_date( 'd.m.Y', strtotime( '+2 days' ) ) . ' 07:00' ),
		'cancel_reason'      => '',
	);
	return array( 'job' => $job, 'row' => $c[1], 'shipper' => $c[0], 'carrier' => $c[0], 'za' => 0, 'link' => home_url( '/' ) );
}

/**
 * Sve vrste mejlova.
 *
 * @return array
 */
function fc_mejl_tipovi() {
	$link  = home_url( '/' );
	$tipovi = array(
		'activation'            => array( __( 'Aktivacija naloga', 'fluxiocargo' ), __( 'Link za potvrdu email adrese posle registracije.', 'fluxiocargo' ), __( 'Novi korisnik', 'fluxiocargo' ), __( 'Registracija', 'fluxiocargo' ), __( 'Nalog', 'fluxiocargo' ), fn( $c ) => array( 'name' => 'Marko', 'link' => $link ) ),
		'welcome'               => array( __( 'Dobrodošlica', 'fluxiocargo' ), __( 'Posle aktivacije: probni period i prvi koraci.', 'fluxiocargo' ), __( 'Novi korisnik', 'fluxiocargo' ), __( 'Aktivacija naloga', 'fluxiocargo' ), __( 'Nalog', 'fluxiocargo' ), fn( $c ) => array( 'name' => 'Marko', 'company' => $c[0] ) ),
		'member-invite'         => array( __( 'Novi korisnik u firmi', 'fluxiocargo' ), __( 'Link za postavljanje lozinke kolegi kog je dodao vlasnik ili administrator naloga.', 'fluxiocargo' ), __( 'Novi član firme', 'fluxiocargo' ), __( 'Dodavanje korisnika', 'fluxiocargo' ), __( 'Nalog', 'fluxiocargo' ), fn( $c ) => array( 'name' => 'Jelena', 'company' => $c[0], 'link' => $link ) ),
		'member-role'           => array( __( 'Promena uloge (administrator naloga)', 'fluxiocargo' ), __( 'Korisnik je postao administrator naloga ili je vraćen na zaposlenog.', 'fluxiocargo' ), __( 'Član firme', 'fluxiocargo' ), __( 'Vlasnik promeni ulogu', 'fluxiocargo' ), __( 'Nalog', 'fluxiocargo' ), fn( $c ) => array( 'name' => 'Jelena', 'role' => 'manager', 'company' => $c[0], 'link' => $link ) ),
		'admin-new-company'     => array( __( 'Nova registracija (administratoru)', 'fluxiocargo' ), __( 'Obaveštenje administratoru sajta o novoj firmi.', 'fluxiocargo' ), __( 'Administrator sajta', 'fluxiocargo' ), __( 'Registracija', 'fluxiocargo' ), __( 'Nalog', 'fluxiocargo' ), fn( $c ) => array( 'company' => $c[0], 'user' => wp_get_current_user(), 'link' => admin_url() ) ),
		'subscription-reminder' => array( __( 'Pretplata ističe', 'fluxiocargo' ), __( 'Podsetnik X dana pre isteka i na dan isteka (i pre kraja promo perioda).', 'fluxiocargo' ), __( 'Firma', 'fluxiocargo' ), __( '7, 3, 1 dan pre i na dan isteka', 'fluxiocargo' ), __( 'Pretplata', 'fluxiocargo' ), fn( $c ) => array( 'company' => $c[0], 'days_left' => 3, 'until' => $c[0]->subscription_until, 'grace_until' => wp_date( 'Y-m-d', strtotime( '+5 days' ) ), 'renew_url' => $link, 'is_promo' => false, 'auto_renew' => true ) ),
		'subscription-grace'    => array( __( 'Gratis period (posle isteka)', 'fluxiocargo' ), __( 'Pretplata je istekla, nalog radi još 2 dana.', 'fluxiocargo' ), __( 'Firma', 'fluxiocargo' ), __( 'Svaki dan gratis perioda', 'fluxiocargo' ), __( 'Pretplata', 'fluxiocargo' ), fn( $c ) => array( 'company' => $c[0], 'days_left' => -1, 'until' => wp_date( 'Y-m-d', strtotime( '-1 day' ) ), 'grace_until' => wp_date( 'Y-m-d', strtotime( '+1 day' ) ), 'renew_url' => $link ) ),
		'subscription-expired'  => array( __( 'Pristup obustavljen', 'fluxiocargo' ), __( 'Gratis period je prošao – pristup berzi do uplate.', 'fluxiocargo' ), __( 'Firma', 'fluxiocargo' ), __( 'Dan posle gratis perioda', 'fluxiocargo' ), __( 'Pretplata', 'fluxiocargo' ), fn( $c ) => array( 'company' => $c[0], 'days_left' => -3, 'until' => wp_date( 'Y-m-d', strtotime( '-3 days' ) ), 'grace_until' => wp_date( 'Y-m-d', strtotime( '-1 day' ) ), 'renew_url' => $link ) ),
		'subscription-extended' => array( __( 'Pretplata produžena', 'fluxiocargo' ), __( 'Potvrda uplate i novi period.', 'fluxiocargo' ), __( 'Firma', 'fluxiocargo' ), __( 'Posle svake uplate', 'fluxiocargo' ), __( 'Pretplata', 'fluxiocargo' ), fn( $c ) => array( 'company' => $c[0], 'from' => wp_date( 'Y-m-d' ), 'until' => wp_date( 'Y-m-d', strtotime( '+1 month -1 day' ) ) ) ),
		'auto-renew-changed'    => array( __( 'Automatska obnova – potvrda promene', 'fluxiocargo' ), __( 'Zvanična potvrda svaki put kad firma uključi ili isključi automatsku obnovu.', 'fluxiocargo' ), __( 'Firma (vlasnik + mejl firme)', 'fluxiocargo' ), __( 'Promena u Moj nalog → Pretplata', 'fluxiocargo' ), __( 'Pretplata', 'fluxiocargo' ), fn( $c ) => array( 'company' => $c[0], 'on' => true, 'until' => $c[0]->subscription_until, 'days' => 3, 'by' => 'Marko Petrović', 'when' => current_time( 'mysql' ), 'link' => $link ) ),
		'auto-renew-invoice'    => array( __( 'Automatska obnova – račun i plaćanje', 'fluxiocargo' ), __( 'Račun za sledeći mesec i link za plaćanje (kad kartica nije naplaćena automatski).', 'fluxiocargo' ), __( 'Firma', 'fluxiocargo' ), __( 'X dana pre isteka (opcija)', 'fluxiocargo' ), __( 'Pretplata', 'fluxiocargo' ), fn( $c ) => array( 'company' => $c[0], 'until' => $c[0]->subscription_until, 'order' => null, 'pay_url' => $link, 'grace' => wp_date( 'Y-m-d', strtotime( '+5 days' ) ) ) ),
		'application-new'       => array( __( 'Nova prijava na oglas', 'fluxiocargo' ), __( 'Oglašivač dobija prijavu (poruka + cena) druge firme.', 'fluxiocargo' ), __( 'Oglašivač', 'fluxiocargo' ), __( 'Prijava na oglas', 'fluxiocargo' ), __( 'Oglasi', 'fluxiocargo' ), fn( $c ) => array( 'app' => $c[2], 'row' => $c[1], 'company' => $c[0], 'user' => wp_get_current_user(), 'link' => $link ) ),
		'application-status'    => array( __( 'Prijava prihvaćena / odbijena', 'fluxiocargo' ), __( 'Firma koja se prijavila dobija odluku oglašivača.', 'fluxiocargo' ), __( 'Firma koja se prijavila', 'fluxiocargo' ), __( 'Odluka oglašivača', 'fluxiocargo' ), __( 'Oglasi', 'fluxiocargo' ), fn( $c ) => array( 'app' => $c[2], 'row' => $c[1], 'link' => $link ) ),
		'listing-claimed'       => array( __( 'Oglas je preuzet', 'fluxiocargo' ), __( 'Oglašivač: firma je ekskluzivno preuzela oglas.', 'fluxiocargo' ), __( 'Oglašivač', 'fluxiocargo' ), __( 'Ekskluzivno preuzimanje', 'fluxiocargo' ), __( 'Oglasi', 'fluxiocargo' ), fn( $c ) => array( 'app' => $c[2], 'row' => $c[1], 'company' => $c[0], 'user' => wp_get_current_user(), 'link' => $link ) ),
		'follow-new-listing'    => array( __( 'Praćena firma objavila oglas', 'fluxiocargo' ), __( 'Pratilac dobija novi oglas firme koju prati.', 'fluxiocargo' ), __( 'Pratilac', 'fluxiocargo' ), __( 'Nov oglas praćene firme', 'fluxiocargo' ), __( 'Oglasi', 'fluxiocargo' ), fn( $c ) => array( 'name' => 'Marko', 'company' => $c[0], 'row' => $c[1], 'kind' => fc_listing_kind( 'load' ), 'link' => $link ) ),
		'posao-ponuda'          => array( __( 'Poslovi – ponuda tereta prevozniku', 'fluxiocargo' ), __( 'Nalogodavac je direktno ponudio teret prevozniku.', 'fluxiocargo' ), __( 'Prevoznik', 'fluxiocargo' ), __( 'Ponuda tereta', 'fluxiocargo' ), __( 'Poslovi', 'fluxiocargo' ), fn( $c ) => fc_mejl_primer_posao( $c ) ),
		'posao-dodeljen'        => array( __( 'Poslovi – teret dodeljen', 'fluxiocargo' ), __( 'Prijava/ponuda je prihvaćena ili je oglas preuzet – nastao je posao.', 'fluxiocargo' ), __( 'Obe strane', 'fluxiocargo' ), __( 'Oglas dodeljen prevozniku', 'fluxiocargo' ), __( 'Poslovi', 'fluxiocargo' ), fn( $c ) => fc_mejl_primer_posao( $c ) ),
		'posao-nalog'           => array( __( 'Poslovi – nalog za prevoz', 'fluxiocargo' ), __( 'Nalogodavac je poslao ili ispravio nalog za prevoz.', 'fluxiocargo' ), __( 'Prevoznik', 'fluxiocargo' ), __( 'Slanje naloga', 'fluxiocargo' ), __( 'Poslovi', 'fluxiocargo' ), fn( $c ) => fc_mejl_primer_posao( $c ) ),
		'posao-potvrda'         => array( __( 'Poslovi – potvrda prevoza', 'fluxiocargo' ), __( 'Prevoznik je potvrdio prevoz (vozilo, vozač) – posao je rezervisan.', 'fluxiocargo' ), __( 'Nalogodavac', 'fluxiocargo' ), __( 'Slanje potvrde', 'fluxiocargo' ), __( 'Poslovi', 'fluxiocargo' ), fn( $c ) => fc_mejl_primer_posao( $c ) ),
		'posao-status'          => array( __( 'Poslovi – odbijeno / realizovano / otkazano', 'fluxiocargo' ), __( 'Promena statusa posla koju je napravila druga strana.', 'fluxiocargo' ), __( 'Druga strana', 'fluxiocargo' ), __( 'Odbijanje, realizacija, otkaz', 'fluxiocargo' ), __( 'Poslovi', 'fluxiocargo' ), fn( $c ) => fc_mejl_primer_posao( $c, 'completed' ) ),
		'wa-package'            => array( __( 'WhatsApp paket – potvrda', 'fluxiocargo' ), __( 'Potvrda aktivacije ili promene paketa obaveštenja o utovarima.', 'fluxiocargo' ), __( 'Firma', 'fluxiocargo' ), __( 'Uplata ili promena paketa', 'fluxiocargo' ), __( 'Obaveštenja', 'fluxiocargo' ), fn( $c ) => array( 'company' => $c[0], 'paket' => 'Dnevni pregled', 'until' => wp_date( 'Y-m-d', strtotime( '+1 month' ) ), 'link' => $link ) ),
	);

	$out = array();
	foreach ( $tipovi as $key => $t ) {
		$out[ $key ] = array(
			'naziv'    => $t[0],
			'opis'     => $t[1],
			'primalac' => $t[2],
			'kada'     => $t[3],
			'grupa'    => $t[4],
			'primer'   => $t[5],
		);
	}
	return apply_filters( 'fc_mejl_tipovi', $out );
}

/**
 * Podešavanja jednog mejla (iz administracije). Prazno = podrazumevano (šablon aplikacije).
 *
 * @param string $tip Ključ.
 * @return array ukljucen, naslov, zaglavlje, tekst
 */
function fc_mejl_tip_podesavanja( $tip ) {
	$sve = get_option( 'fc_mejlovi', array() );
	$p   = isset( $sve[ $tip ] ) && is_array( $sve[ $tip ] ) ? $sve[ $tip ] : array();
	return wp_parse_args(
		$p,
		array(
			'ukljucen'  => 1,
			'naslov'    => '',
			'zaglavlje' => '',
			'tekst'     => '',
		)
	);
}

/**
 * Opšta podešavanja mejlova (bez načina slanja – to radi server ili servis za isporuku).
 *
 * @return array format (html|tekst), od_ime, od_adresa, podnozje
 */
function fc_mejl_podesavanja() {
	return wp_parse_args(
		get_option( 'fc_mejl_podesavanja', array() ),
		array(
			'format'    => 'html',
			'od_ime'    => FC_NAZIV,
			'od_adresa' => '',
			'podnozje'  => sprintf( __( 'Ovaj mejl je poslala aplikacija %s. Obaveštenja podešavate u Moj nalog.', 'fluxiocargo' ), FC_NAZIV ),
		)
	);
}
