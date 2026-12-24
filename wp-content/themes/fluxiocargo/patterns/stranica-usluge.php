<?php
/**
 * Title: Stranica – Naše usluge (servisi berze)
 * Slug: fluxiocargo/stranica-usluge
 * Categories: fc-sekcije
 * Post Types: page
 * Keywords: usluge, servisi
 * Viewport Width: 1400
 * Description: Ceo sadržaj stranice "Naše usluge": šta berza nudi, za koga, kako počinje saradnja.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

echo fc_b_zaglavlje_stranice( 'Naše usluge', 'Sve što vam treba za <strong>pun kamion i brz dogovor</strong>', 'Berza utovara, slobodnih kamiona i skladišta, profili firmi, obaveštenja u realnom vremenu i alati za ceo tim – na jednom mestu.' ); // phpcs:ignore WordPress.Security.EscapeOutput

echo fc_b_sekcija_centar( // phpcs:ignore WordPress.Security.EscapeOutput
	'Berza',
	'Oglasi koji vode do dogovora',
	'Svaki oglas ima rutu, datume, vozilo, kilometražu i direktan kontakt oglašivača.',
	fc_b_kartice(
		array(
			array( 'box', 'Berza utovara', 'Objavite teret za par minuta: mesto i period utovara i istovara, dodatna mesta, tražena vozila i nadgradnje, težina, LDM i cena. Prevoznici se prijavljuju direktno.', fc_page_url( 'loads' ), 'Utovari' ),
			array( 'truck', 'Slobodni kamioni', 'Ponudite slobodan tovarni prostor iz voznog parka – gde je kamion, od kada i kuda ide – i nađite povratnu turu bez praznih kilometara.', fc_page_url( 'trucks' ), 'Slobodni kamioni' ),
			array( 'warehouse', 'Skladišta', 'Slobodan skladišni prostor po tipu i površini: grejana, hladna, carinska, za opasnu robu i otvorena skladišta.', fc_page_url( 'warehouses' ), 'Skladišta' ),
			array( 'globe', 'Ostale usluge', 'Carinjenje, špedicija, osiguranje robe, pretovar, šlep služba i iznajmljivanje vozila – partneri za ceo lanac transporta.', fc_page_url( 'services' ), 'Ostale usluge' ),
			array( 'map', 'Mapa rute i distanca', 'Svaki utovar ima mapu rute i kilometražu preko Google mapa – procena ture bez izlaska iz aplikacije.' ),
			array( 'route', 'Prijava ili preuzimanje oglasa', 'Pošaljite ponudu sa cenom ili, gde je dozvoljeno, preuzmite oglas jednim klikom – oglas ostaje vidljiv, ali je zatvoren za ostale.' ),
		)
	),
	'base'
);

echo fc_b_sekcija_centar( // phpcs:ignore WordPress.Security.EscapeOutput
	'Saradnja',
	'Partneri koje znate',
	'Profili i istorija saradnje pomažu da izaberete pouzdanog partnera.',
	fc_b_kartice(
		array(
			array( 'users', 'Firme i vozači', 'Lista nalogodavaca, transportnih firmi i vozača sa sopstvenim kamionom, vidljiva članovima berze.', fc_page_url( 'companies' ), 'Lista firmi' ),
			array( 'shield', 'Profili i realizovani utovari', 'Na profilu vidite aktivne oglase, realizovane i preuzete utovare, oznaku „Proverena firma” i broj pratilaca.' ),
			array( 'bell', 'Praćenje partnera', 'Pratite firmu ili prevoznika i dobijte mejl čim objavi novi oglas.' ),
		)
	),
	'white'
);

echo fc_b_sekcija_centar( // phpcs:ignore WordPress.Security.EscapeOutput
	'Obaveštenja i tim',
	'Brže od konkurencije, organizovano kao firma',
	'',
	fc_b_kartice(
		array(
			array( 'bell', 'WhatsApp obaveštenja', 'Novi utovari za vašu rutu na telefonu – odmah, jednom ili više puta dnevno, po paketu koji izaberete.', fc_page_url( 'pricing' ), 'Paketi' ),
			array( 'users', 'Ceo tim na jednom nalogu', 'Neograničen broj korisnika u firmi i jedan administrator naloga koji vodi oglase umesto vlasnika.' ),
			array( 'chart', 'Pregled i istorija', 'Broj pregleda svakog oglasa, oglasi koje ste pregledali, istorija naloga i izvoz podataka.' ),
		)
	),
	'base'
);

echo fc_b_sekcija_centar( // phpcs:ignore WordPress.Security.EscapeOutput
	'Početak',
	'Kako počinje',
	'',
	fc_b_koraci(
		array(
			array( 'Otvorite nalog', 'Registracija traje dva minuta – za firmu ili kao vozač sa kamionom.' ),
			array( 'Objavite ili pretražite', 'Objavite teret ili kamion, ili filtrirajte ponude po ruti, datumu i vozilu.' ),
			array( 'Dogovorite se direktno', 'Pozovite oglašivača, pošaljite prijavu ili preuzmite oglas – bez posrednika.' ),
		)
	),
	'white'
);
?>
<!-- wp:pattern {"slug":"fluxiocargo/poziv"} /-->
