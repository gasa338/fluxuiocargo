<?php
/**
 * STRANICE USLUGA FIRMI – oglas "ostale usluge" (CPT fc_service) može imati prezentacionu stranicu od
 * Gutenberg blokova koju prema šablonu popunjava ADMINISTRATOR BERZE na osnovu podataka koje pošalje firma.
 * Vlasnik stranice je firma (company_id oglasa): usluga je u njenom "Moje usluge" i na njenom profilu.
 *
 *   - Šablon: sekcija "Stranica usluge firme" (patterns/usluga-firme.php) – ubacuje se sama u novu uslugu u adminu
 *   - fc_usluga_stranica_html( $d )   pravi blokove stranice iz podataka (naslov, uvod, uključeno, koraci, područje…)
 *   - Admin (Berza → Usluge → izmena): okvir "Usluga – firma i podaci" (firma vlasnik, tip, lokacija, cena…)
 *   - Firma u "Moje usluge" menja osnovne podatke oglasa; sadržaj stranice ostaje (opis ide u izvod)
 *   - fc_usluge_primeri()             8 primera usluga špediterskih firmi (wp fc usluge-primeri / Osveži test podatke)
 *
 * Prikaz: berza/views/oglas.php – usluga sa stranicom prikazuje stranicu (javno), a ispod podatke i kontakt (po pravima).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Usluge u blok editoru (REST) + podrazumevani šablon za novu uslugu.
 */
add_filter(
	'fc_listing_post_type_args',
	function ( $args, $kind ) {
		if ( 'service' === $kind ) {
			$args['show_in_rest'] = true;
			$args['supports']     = array( 'title', 'editor', 'author', 'excerpt', 'thumbnail', 'revisions' );
			$args['template']     = array( array( 'core/pattern', array( 'slug' => 'fluxiocargo/usluga-firme' ) ) );
		}
		return $args;
	},
	10,
	2
);

/**
 * Blokovi stranice usluge.
 *
 * @param array $d naziv, nadnaslov, uvod, slika, ukljuceno[], prednosti[[ikona,naslov,tekst]], koraci[[naslov,tekst]],
 *                 podrucje, pitanja[pitanje=>odgovor], poziv.
 * @return string
 */
function fc_usluga_stranica_html( $d ) {
	$d = wp_parse_args(
		$d,
		array(
			'nadnaslov' => __( 'Usluga', 'fluxiocargo' ),
			'naziv'     => '',
			'uvod'      => '',
			'slika'     => fc_img( 'warehouse.jpg' ),
			'opis'      => '',
			'ukljuceno' => array(),
			'prednosti' => array(),
			'koraci'    => array(),
			'podrucje'  => '',
			'pitanja'   => array(),
			'poziv'     => __( 'Pošaljite upit preko kontakta ispod – odgovaramo istog radnog dana.', 'fluxiocargo' ),
		)
	);

	$out = fc_b_zaglavlje_stranice( $d['nadnaslov'], $d['naziv'], $d['uvod'] );

	// Opis + šta je uključeno + slika.
	$lista = '';
	foreach ( $d['ukljuceno'] as $stavka ) {
		$lista .= '<!-- wp:list-item --><li>' . esc_html( $stavka ) . '</li><!-- /wp:list-item -->';
	}
	$out .= '<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"backgroundColor":"white","layout":{"type":"constrained"}} -->'
		. '<div class="wp-block-group alignfull has-white-background-color has-background" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">'
		. '<!-- wp:columns {"verticalAlignment":"center","align":"wide","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|60"}}}} --><div class="wp-block-columns alignwide are-vertically-aligned-center">'
		. '<!-- wp:column {"verticalAlignment":"center","width":"55%"} --><div class="wp-block-column is-vertically-aligned-center" style="flex-basis:55%">'
		. '<!-- wp:paragraph {"className":"is-style-fc-nadnaslov"} --><p class="is-style-fc-nadnaslov">' . esc_html__( 'Šta dobijate', 'fluxiocargo' ) . '</p><!-- /wp:paragraph -->'
		. '<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html__( 'Uključeno u uslugu', 'fluxiocargo' ) . '</h2><!-- /wp:heading -->'
		. ( $d['opis'] ? '<!-- wp:paragraph {"textColor":"muted"} --><p class="has-muted-color has-text-color">' . esc_html( $d['opis'] ) . '</p><!-- /wp:paragraph -->' : '' )
		. '<!-- wp:list {"className":"is-style-fc-cekirano"} --><ul class="wp-block-list is-style-fc-cekirano">' . $lista . '</ul><!-- /wp:list -->'
		. '</div><!-- /wp:column -->'
		. '<!-- wp:column {"verticalAlignment":"center","width":"45%"} --><div class="wp-block-column is-vertically-aligned-center" style="flex-basis:45%">'
		. '<!-- wp:image {"sizeSlug":"large","className":"is-style-fc-okvir"} --><figure class="wp-block-image size-large is-style-fc-okvir"><img src="' . esc_url( $d['slika'] ) . '" alt="' . esc_attr( wp_strip_all_tags( $d['naziv'] ) ) . '"/></figure><!-- /wp:image -->'
		. '</div><!-- /wp:column --></div><!-- /wp:columns --></div><!-- /wp:group -->';

	if ( $d['prednosti'] ) {
		$out .= fc_b_sekcija_centar( __( 'Zašto mi', 'fluxiocargo' ), __( 'Prednosti saradnje', 'fluxiocargo' ), '', fc_b_kartice( $d['prednosti'] ), 'base' );
	}
	if ( $d['koraci'] ) {
		$out .= fc_b_sekcija_centar( __( 'Kako radimo', 'fluxiocargo' ), __( 'Od upita do realizacije', 'fluxiocargo' ), '', fc_b_koraci( $d['koraci'] ), 'white' );
	}
	if ( $d['podrucje'] ) {
		$out .= fc_b_sekcija_centar( __( 'Područje rada', 'fluxiocargo' ), __( 'Gde radimo', 'fluxiocargo' ), $d['podrucje'], '', 'base' );
	}
	if ( $d['pitanja'] ) {
		$out .= fc_b_sekcija_centar( __( 'Pitanja', 'fluxiocargo' ), __( 'Česta pitanja', 'fluxiocargo' ), '', fc_b_pitanja( $d['pitanja'] ), 'white' );
	}

	// Poziv na upit (dugme vodi na podatke i kontakt ispod stranice).
	$out .= '<!-- wp:group {"align":"full","className":"is-style-fc-sekcija-tamna","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","contentSize":"820px"}} -->'
		. '<div class="wp-block-group alignfull is-style-fc-sekcija-tamna" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">'
		. '<!-- wp:heading {"textAlign":"center"} --><h2 class="wp-block-heading has-text-align-center">' . esc_html__( 'Zatražite ponudu', 'fluxiocargo' ) . '</h2><!-- /wp:heading -->'
		. '<!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center">' . esc_html( $d['poziv'] ) . '</p><!-- /wp:paragraph -->'
		. '<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} --><div class="wp-block-buttons"><!-- wp:button {"className":"is-style-fc-zuto"} --><div class="wp-block-button is-style-fc-zuto"><a class="wp-block-button__link wp-element-button" href="#fc-usluga-kontakt">' . esc_html__( 'Kontakt i podaci', 'fluxiocargo' ) . '</a></div><!-- /wp:button --></div><!-- /wp:buttons -->'
		. '</div><!-- /wp:group -->';

	return $out;
}

/*
 * ------------------------------------------------------------------
 * Admin: firma vlasnik i podaci usluge u blok editoru
 * ------------------------------------------------------------------
 */
add_action(
	'add_meta_boxes_fc_service',
	function () {
		add_meta_box(
			'fc_usluga_podaci',
			__( 'Usluga – firma i podaci', 'fluxiocargo' ),
			'fc_usluga_metabox',
			'fc_service',
			'side',
			'high'
		);
	}
);

/**
 * Meta box: firma vlasnik + osnovni podaci oglasa.
 *
 * @param WP_Post $post Usluga.
 */
function fc_usluga_metabox( $post ) {
	$row = fc_listing_row( $post->ID );
	$v   = function ( $k, $def = '' ) use ( $row ) {
		return $row && isset( $row->$k ) ? $row->$k : $def;
	};
	$c   = $v( 'company_id' ) ? fc_get_company( (int) $v( 'company_id' ) ) : null;
	wp_nonce_field( 'fc_usluga_meta', 'fc_usluga_nonce' );
	?>
	<p><label><strong><?php esc_html_e( 'Firma (vlasnik) – ID', 'fluxiocargo' ); ?></strong><br>
	<input type="number" min="1" class="widefat" name="fc_usluga[company_id]" value="<?php echo (int) $v( 'company_id', 0 ); ?>" required></label>
	<?php if ( $c ) : ?><span class="description"><?php echo esc_html( $c->name . ' · ' . $c->city ); ?></span><?php endif; ?>
	<br><span class="description"><?php esc_html_e( 'ID firme je u listi Berza → Firme.', 'fluxiocargo' ); ?></span></p>
	<p><label><strong><?php esc_html_e( 'Tip usluge', 'fluxiocargo' ); ?></strong><br>
	<select class="widefat" name="fc_usluga[service_type_id]">
		<?php foreach ( fc_get_lookups( 'service_type' ) as $id => $naziv ) : ?>
			<option value="<?php echo (int) $id; ?>" <?php selected( (int) $v( 'service_type_id' ), (int) $id ); ?>><?php echo esc_html( $naziv ); ?></option>
		<?php endforeach; ?>
	</select></label></p>
	<p><label><strong><?php esc_html_e( 'Naslov u listi usluga', 'fluxiocargo' ); ?></strong><br><input class="widefat" name="fc_usluga[headline]" value="<?php echo esc_attr( (string) $v( 'headline' ) ); ?>"></label></p>
	<p><label><?php esc_html_e( 'Država (ISO2)', 'fluxiocargo' ); ?><br><input class="widefat" name="fc_usluga[country]" maxlength="2" value="<?php echo esc_attr( (string) $v( 'country', 'RS' ) ); ?>"></label></p>
	<p><label><?php esc_html_e( 'Grad', 'fluxiocargo' ); ?><br><input class="widefat" name="fc_usluga[city]" value="<?php echo esc_attr( (string) $v( 'city' ) ); ?>"></label></p>
	<p><label><?php esc_html_e( 'Područje rada', 'fluxiocargo' ); ?><br><input class="widefat" name="fc_usluga[area]" value="<?php echo esc_attr( (string) $v( 'area' ) ); ?>"></label></p>
	<p><label><?php esc_html_e( 'Cena (0 = po dogovoru)', 'fluxiocargo' ); ?><br><input class="widefat" type="number" step="0.01" min="0" name="fc_usluga[price]" value="<?php echo esc_attr( fc_format_num( $v( 'price', 0 ) ) ); ?>"></label></p>
	<?php
}

/**
 * Čuvanje meta box-a: red u tabeli usluga (bez diranja sadržaja stranice).
 */
add_action(
	'save_post_fc_service',
	function ( $post_id ) {
		if ( ! isset( $_POST['fc_usluga_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['fc_usluga_nonce'] ), 'fc_usluga_meta' ) || ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		$raw = (array) wp_unslash( $_POST['fc_usluga'] ?? array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		fc_usluga_upisi_red(
			$post_id,
			array(
				'company_id'      => absint( $raw['company_id'] ?? 0 ),
				'service_type_id' => absint( $raw['service_type_id'] ?? 0 ),
				'headline'        => sanitize_text_field( $raw['headline'] ?? '' ),
				'country'         => strtoupper( sanitize_text_field( $raw['country'] ?? 'RS' ) ),
				'city'            => sanitize_text_field( $raw['city'] ?? '' ),
				'area'            => sanitize_text_field( $raw['area'] ?? '' ),
				'price'           => fc_num( $raw['price'] ?? 0 ),
			)
		);
	}
);

/**
 * Upisuje/menja red usluge u ravnoj tabeli (novi red dobija šifru).
 *
 * @param int   $post_id Usluga.
 * @param array $polja   Kolone.
 */
function fc_usluga_upisi_red( $post_id, $polja ) {
	global $wpdb;
	$t   = fc_listing_table( 'service' );
	$ima = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM $t WHERE post_id = %d", $post_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	$red = array_intersect_key( $polja, array_flip( fc_listing_columns( 'service' ) ) );
	if ( $ima ) {
		$wpdb->update( $t, $red, array( 'post_id' => (int) $post_id ) );
	} else {
		$red['post_id'] = (int) $post_id;
		$red['code']    = fc_generate_code();
		$wpdb->insert( $t, $red );
	}
	fc_listing_cache_clear( (int) $post_id );
}

/*
 * ------------------------------------------------------------------
 * Primeri usluga špediterskih firmi (za testiranje i kao uzor administratoru)
 * ------------------------------------------------------------------
 */

/**
 * Podaci primera.
 *
 * @return array[]
 */
function fc_usluge_primeri() {
	return array(
		array(
			'slug'      => 'carinjenje-i-carinsko-posredovanje',
			'tip'       => 'Carinjenje',
			'naslov'    => 'Carinjenje i carinsko posredovanje 24/7',
			'grad'      => 'Beograd',
			'podrucje'  => 'Srbija – svi granični prelazi i unutrašnje carinarnice',
			'slika'     => 'warehouse.jpg',
			'naziv'     => 'Carinjenje <strong>bez čekanja</strong> na granici',
			'uvod'      => 'Izvozno, uvozno i tranzitno carinjenje, T1/T2 dokumenta i garancije – tim deklaranata dostupan 24 sata, svih 7 dana.',
			'opis'      => 'Preuzimamo kompletnu carinsku proceduru: od pripreme dokumentacije do puštanja robe u slobodan promet. Vozač dobija dokumenta elektronski, pre dolaska na granicu.',
			'ukljuceno' => array( 'Izvozne i uvozne carinske deklaracije', 'Tranzitni dokumenti T1/T2 i NCTS', 'Carinske garancije za tranzit', 'EUR.1 i ATR sertifikati o poreklu', 'Fitosanitarna i veterinarska dokumentacija', 'Savetovanje o tarifnim brojevima i dažbinama', 'Elektronsko slanje dokumenata vozaču' ),
			'prednosti' => array( array( 'clock', 'Dežurstvo 24/7', 'Deklaranti su dostupni noću i vikendom – kamion ne čeka jutro.' ), array( 'shield', 'Licencirani deklaranti', 'Ovlašćeni carinski zastupnici sa višegodišnjim iskustvom.' ), array( 'route', 'Svi prelazi', 'Batrovci, Horgoš, Gradina, Preševo, Šid i unutrašnje carinarnice.' ) ),
			'koraci'    => array( array( 'Pošaljite fakturu i CMR', 'Mejlom ili preko aplikacije, čim je roba utovarena.' ), array( 'Pripremamo deklaraciju', 'Proveravamo tarifne brojeve i šaljemo dokumenta vozaču.' ), array( 'Roba prelazi granicu', 'Pratimo postupak do puštanja robe i javljamo vam status.' ) ),
			'pitanja'   => array( 'Koliko traje carinjenje?' => 'Uz ispravnu dokumentaciju deklaracija je spremna za 30–60 minuta.', 'Da li radite tranzit kroz Srbiju?' => 'Da, izdajemo T1 dokumente i obezbeđujemo garanciju za tranzit.' ),
		),
		array(
			'slug'      => 'zbirni-transport-groupage-eu',
			'tip'       => 'Špedicija',
			'naslov'    => 'Zbirni transport (groupage) Srbija – EU',
			'grad'      => 'Novi Sad',
			'podrucje'  => 'Nemačka, Austrija, Italija, Slovenija, Hrvatska, Mađarska – polasci dva puta nedeljno',
			'slika'     => 'truck_front.jpg',
			'naziv'     => 'Zbirni transport – plaćate <strong>samo svoje palete</strong>',
			'uvod'      => 'Redovni zbirni polasci prema zapadnoj Evropi. Od jedne palete do delimičnog utovara, sa carinjenjem i dostavom do vrata.',
			'opis'      => 'Robu više nalogodavaca objedinjujemo u jedan kamion i delimo troškove. Idealno za male i srednje pošiljke koje ne popunjavaju ceo šleper.',
			'ukljuceno' => array( 'Preuzimanje robe na vašoj adresi', 'Konsolidacija u našem skladištu u Novom Sadu', 'Izvozno carinjenje', 'Polasci utorkom i petkom', 'Dostava do vrata primaoca', 'Praćenje pošiljke i obaveštenje o isporuci' ),
			'prednosti' => array( array( 'cash', 'Niža cena', 'Plaćate samo zauzet prostor – paletu ili LDM.' ), array( 'clock', 'Fiksni polasci', 'Planirajte isporuke unapred, bez čekanja da se kamion popuni.' ), array( 'globe', 'Do vrata', 'Jedan partner za preuzimanje, carinjenje i dostavu.' ) ),
			'koraci'    => array( array( 'Upit', 'Broj paleta, težina, adrese i željeni termin.' ), array( 'Preuzimanje', 'Naš kamion preuzima robu i dovozi je u skladište.' ), array( 'Polazak i dostava', 'Roba putuje zbirnim kamionom i stiže do primaoca za 3–5 dana.' ) ),
			'pitanja'   => array( 'Koja je minimalna pošiljka?' => 'Jedna EUR paleta.', 'Da li prevozite ADR robu?' => 'Da, za ograničene količine, uz najavu pri upitu.' ),
		),
		array(
			'slug'      => 'osiguranje-robe-u-transportu',
			'tip'       => 'Osiguranje robe',
			'naslov'    => 'Osiguranje robe u transportu i CMR osiguranje',
			'grad'      => 'Beograd',
			'podrucje'  => 'Domaći i međunarodni transport – cela Evropa',
			'slika'     => 'why-choose-us.jpg',
			'naziv'     => 'Roba osigurana <strong>od utovara do istovara</strong>',
			'uvod'      => 'Kargo osiguranje za nalogodavce i CMR osiguranje odgovornosti za prevoznike – polisa za jednu turu ili godišnja.',
			'opis'      => 'Pomažemo da izaberete pravu polisu i vodimo vas kroz prijavu štete. Polisu za pojedinačnu turu izdajemo isti dan.',
			'ukljuceno' => array( 'Kargo osiguranje robe (all risk)', 'CMR osiguranje odgovornosti prevoznika', 'Polisa za pojedinačnu turu ili godišnja', 'Osiguranje ADR i temperaturno osetljive robe', 'Pomoć pri prijavi i likvidaciji štete', 'Poređenje ponuda više osiguravača' ),
			'prednosti' => array( array( 'shield', 'Sigurnost', 'Šteta na robi ne pada na vaš teret.' ), array( 'clock', 'Isti dan', 'Polisa za turu stiže mejlom u roku od par sati.' ), array( 'users', 'Podrška kod štete', 'Mi vodimo komunikaciju sa osiguravačem.' ) ),
			'koraci'    => array( array( 'Podaci o turi', 'Vrsta i vrednost robe, relacija i datum.' ), array( 'Ponuda', 'Šaljemo ponudu sa uslovima i premijom.' ), array( 'Polisa', 'Posle prihvatanja dobijate polisu mejlom.' ) ),
			'pitanja'   => array( 'Da li je CMR osiguranje dovoljno za nalogodavca?' => 'Ne uvek – CMR pokriva odgovornost prevoznika do zakonskog limita, a kargo polisa punu vrednost robe.' ),
		),
		array(
			'slug'      => 'skladistenje-i-distribucija',
			'tip'       => 'Pretovar i manipulacija',
			'naslov'    => 'Skladištenje, pretovar i distribucija',
			'grad'      => 'Šimanovci',
			'podrucje'  => 'Skladište uz autoput E-70, distribucija po celoj Srbiji',
			'slika'     => 'warehouse.jpg',
			'naziv'     => 'Skladište i distribucija <strong>uz autoput</strong>',
			'uvod'      => '6.000 m² skladišnog prostora, cross-docking i dnevna distribucija po Srbiji – uz WMS i izveštaje o zalihama.',
			'opis'      => 'Robu primamo, skladištimo i pripremamo za isporuku. Pretovar sa šlepera na manja vozila radimo isti dan.',
			'ukljuceno' => array( 'Prijem i kontrola robe', 'Paletno i regalno skladištenje', 'Cross-docking i pretovar', 'Komisioniranje i pakovanje', 'Dnevna distribucija po Srbiji', 'Online izveštaj o stanju zaliha' ),
			'prednosti' => array( array( 'warehouse', 'Lokacija', 'Na 15 minuta od Beograda i aerodroma.' ), array( 'chart', 'Pregled zaliha', 'Stanje i kretanje robe vidite online.' ), array( 'truck', 'Sopstveni vozni park', 'Kombiji i kamioni za brzu distribuciju.' ) ),
			'koraci'    => array( array( 'Dogovor', 'Obim, vrsta robe i način rada.' ), array( 'Prijem robe', 'Roba dolazi u skladište i ulazi u sistem.' ), array( 'Isporuke', 'Po vašim nalozima pripremamo i isporučujemo robu.' ) ),
		),
		array(
			'slug'      => 'adr-transport-opasnih-materija',
			'tip'       => 'Špedicija',
			'naslov'    => 'ADR transport opasnih materija',
			'grad'      => 'Pančevo',
			'podrucje'  => 'Srbija i zemlje EU, ADR klase 2–9',
			'slika'     => 'truck_front.jpg',
			'naziv'     => 'ADR transport <strong>po svim propisima</strong>',
			'uvod'      => 'Prevoz opasnih materija klasa 2–9 vozilima sa ADR opremom i sertifikovanim vozačima, uz savetnika za bezbednost.',
			'opis'      => 'Planiramo rutu, pripremamo ADR dokumentaciju i obezbeđujemo propisanu opremu i označavanje vozila.',
			'ukljuceno' => array( 'ADR vozila (cerada, cisterna, hladnjača)', 'Vozači sa ADR sertifikatom', 'Savetnik za bezbednost u transportu', 'Priprema ADR dokumentacije', 'Planiranje rute i dozvola', 'Paketni i rasuti teret' ),
			'prednosti' => array( array( 'shield', 'Bezbednost', 'Propisana oprema i obučeni vozači.' ), array( 'route', 'Planirana ruta', 'Rute u skladu sa ograničenjima za ADR.' ), array( 'clock', 'Brz odgovor', 'Ponuda za ADR turu za manje od 2 sata.' ) ),
			'koraci'    => array( array( 'Bezbednosni list', 'Pošaljite SDS i podatke o količini.' ), array( 'Ponuda i plan', 'Predlažemo vozilo, rutu i termin.' ), array( 'Prevoz', 'Realizacija uz praćenje i dokumentaciju.' ) ),
		),
		array(
			'slug'      => 'hladnjaca-temperaturni-transport',
			'tip'       => 'Ostalo',
			'naslov'    => 'Temperaturni transport hladnjačama (+25 do -25 °C)',
			'grad'      => 'Subotica',
			'podrucje'  => 'Srbija, Mađarska, Austrija, Nemačka, Holandija',
			'slika'     => 'banner_slider.jpg',
			'naziv'     => 'Hladni lanac <strong>bez prekida</strong>',
			'uvod'      => 'Hladnjače sa dvozonskim režimom i zapisom temperature tokom cele ture – za voće, povrće, meso i farmaceutske proizvode.',
			'ukljuceno' => array( 'Hladnjače 33 palete, dvozonski režim', 'Zapis temperature (termograf) za svaku turu', 'GPS praćenje vozila', 'Prevoz farmaceutskih proizvoda (GDP)', 'Zbirni i kompletni utovari', 'Izvozno i uvozno carinjenje' ),
			'prednosti' => array( array( 'chart', 'Zapis temperature', 'Izveštaj o temperaturi dobijate uz dokumenta.' ), array( 'map', 'Praćenje', 'Lokacija vozila dostupna na upit u svakom trenutku.' ), array( 'shield', 'GDP', 'Prevoz lekova po smernicama dobre distributivne prakse.' ) ),
			'koraci'    => array( array( 'Režim i roba', 'Temperatura, vrsta robe i broj paleta.' ), array( 'Predhlađenje', 'Vozilo dolazi ohlađeno na zadatu temperaturu.' ), array( 'Isporuka', 'Roba stiže sa zapisom temperature.' ) ),
		),
		array(
			'slug'      => 'vanredni-transport-i-pratnja',
			'tip'       => 'Ostalo',
			'naslov'    => 'Vanredni (vangabaritni) transport i pratnja',
			'grad'      => 'Kragujevac',
			'podrucje'  => 'Srbija i susedne zemlje',
			'slika'     => 'truck_front.jpg',
			'naziv'     => 'Vangabaritni teret – <strong>dozvole i pratnja</strong> uključeni',
			'uvod'      => 'Prevoz mašina, građevinske opreme i konstrukcija preko dozvoljenih dimenzija – niske prikolice, dozvole i vozila pratnje.',
			'ukljuceno' => array( 'Niske i proširive prikolice', 'Pribavljanje dozvola za vanredni prevoz', 'Vozila pratnje', 'Snimanje i planiranje trase', 'Utovar i osiguranje tereta', 'Saradnja sa autodizalicama' ),
			'prednosti' => array( array( 'route', 'Snimljena trasa', 'Proveravamo mostove, nadvožnjake i krivine pre ture.' ), array( 'shield', 'Dozvole', 'Kompletnu proceduru vodimo mi.' ), array( 'users', 'Iskusan tim', 'Vozači specijalizovani za vangabaritni teret.' ) ),
			'koraci'    => array( array( 'Dimenzije i masa', 'Pošaljite crtež ili dimenzije tereta.' ), array( 'Dozvole i trasa', 'Pribavljamo dozvole i planiramo pratnju.' ), array( 'Prevoz', 'Realizacija u dogovorenom terminu.' ) ),
		),
		array(
			'slug'      => 'izdavanje-cmr-i-transportne-dokumentacije',
			'tip'       => 'Špedicija',
			'naslov'    => 'Transportna dokumentacija, CMR i dozvole (CEMT)',
			'grad'      => 'Niš',
			'podrucje'  => 'Prevoznici iz Srbije, BiH, Crne Gore i Severne Makedonije',
			'slika'     => 'why-choose-us.jpg',
			'naziv'     => 'Papirologija za prevoznike – <strong>na jednom mestu</strong>',
			'uvod'      => 'CMR, bilateralne i CEMT dozvole, putni listovi i podrška pri licenciranju – da se vi bavite vožnjom.',
			'ukljuceno' => array( 'Popunjavanje i provera CMR-a', 'Bilateralne i CEMT dozvole', 'Licence za prevoz robe', 'Tahograf kartice i obuka vozača', 'Podsetnici za isteke dokumenata', 'Savetovanje o propisima EU (paket mobilnosti)' ),
			'prednosti' => array( array( 'clock', 'Uštedite vreme', 'Dokumenta pripremamo dok je kamion na putu.' ), array( 'bell', 'Podsetnici', 'Javljamo vam pre isteka dozvola i licenci.' ), array( 'shield', 'U skladu sa propisima', 'Pratimo izmene propisa u EU i regionu.' ) ),
			'koraci'    => array( array( 'Spisak potreba', 'Koje relacije vozite i koja dokumenta imate.' ), array( 'Priprema', 'Pribavljamo dozvole i pripremamo obrasce.' ), array( 'Podrška', 'Tokom godine pratimo isteke i promene.' ) ),
		),
	);
}

/**
 * Upisuje primere usluga i dodeljuje ih firmama (demo firmama prvo, pa prenetim firmama sa najviše oglasa).
 * Ponovljivo: postojeća usluga (isti slug) se ne pravi ponovo.
 *
 * @return int Broj novih usluga.
 */
function fc_usluge_primeri_upisi() {
	global $wpdb;
	$ct     = fc_table( 'companies' );
	$firme  = array_map(
		'intval',
		array_merge(
			(array) $wpdb->get_col( "SELECT id FROM $ct WHERE email IN ('demo-shipper@example.com','demo-carrier@example.com','demo-vip@example.com') ORDER BY FIELD(email,'demo-shipper@example.com','demo-carrier@example.com','demo-vip@example.com')" ), // phpcs:ignore WordPress.DB.PreparedSQL
			(array) $wpdb->get_col( "SELECT c.id FROM $ct c INNER JOIN " . fc_listing_table( 'load' ) . " l ON l.company_id = c.id WHERE c.blocked = 0 AND c.legacy_id > 0 GROUP BY c.id ORDER BY COUNT(*) DESC LIMIT 10" ) // phpcs:ignore WordPress.DB.PreparedSQL
		)
	);
	$tipovi = array_flip( array_map( 'strval', fc_get_lookups( 'service_type' ) ) );
	$novih  = 0;
	if ( ! $firme ) {
		return 0;
	}
	if ( function_exists( 'kses_remove_filters' ) ) {
		kses_remove_filters(); // Blokovi sa slikama/klasama ostaju netaknuti (pokreće administrator ili WP-CLI).
	}
	foreach ( fc_usluge_primeri() as $i => $p ) {
		if ( get_page_by_path( $p['slug'], OBJECT, 'fc_service' ) ) {
			continue;
		}
		$firma = fc_get_company( $firme[ $i % count( $firme ) ] );
		if ( ! $firma ) {
			continue;
		}
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'fc_service',
					'post_status'  => 'publish',
					'post_name'    => $p['slug'],
					'post_title'   => $p['naslov'],
					'post_excerpt' => wp_strip_all_tags( $p['uvod'] ),
					'post_author'  => (int) $firma->owner_user_id,
					'post_content' => fc_usluga_stranica_html(
						array(
							'nadnaslov' => $p['tip'] . ' · ' . $firma->name,
							'naziv'     => $p['naziv'],
							'uvod'      => $p['uvod'],
							'slika'     => fc_img( $p['slika'] ),
							'opis'      => $p['opis'] ?? '',
							'ukljuceno' => $p['ukljuceno'],
							'prednosti' => $p['prednosti'],
							'koraci'    => $p['koraci'],
							'podrucje'  => $p['podrucje'],
							'pitanja'   => $p['pitanja'] ?? array(),
						)
					),
				)
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		fc_usluga_upisi_red(
			$id,
			array(
				'company_id'      => (int) $firma->id,
				'service_type_id' => (int) ( $tipovi[ $p['tip'] ] ?? 0 ),
				'headline'        => $p['naslov'],
				'country'         => 'RS',
				'city'            => $p['grad'],
				'area'            => $p['podrucje'],
				'price'           => 0,
				'currency'        => 'EUR',
				'contact_pref'    => 0,
			)
		);
		update_post_meta( $id, '_fc_usluga_primer', 1 );
		++$novih;
	}
	if ( function_exists( 'kses_init' ) ) {
		kses_init(); // Vraća filtere samo korisnicima bez unfiltered_html.
	}
	return $novih;
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'fc usluge-primeri',
		function () {
			WP_CLI::success( sprintf( 'Novih stranica usluga: %d', fc_usluge_primeri_upisi() ) );
		}
	);
}
