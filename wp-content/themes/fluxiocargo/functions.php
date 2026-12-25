<?php
/**
 * Fluxiocargo (Transportna berza) – functions and definitions.
 *
 * Ovaj fajl samo učitava fajlove. Svaka grupa funkcionalnosti ima svoj fajl,
 * a veće celine su MODULI u svojim folderima (svaki ima README.md):
 *
 *  inc/setup.php         – podrška teme, CSS/JS, stranice aplikacije, aktivacija, zaštita wp-admina
 *  inc/helpers.php       – pomoćne funkcije (fc_view, fc_page_url, datumi, brojevi, ikonice)
 *  inc/opcije.php        – opcije teme (Berza → Podešavanja)
 *  inc/poruke.php        – poruke posle akcija (?fc_notice=) i čuvanje unosa forme posle greške
 *  inc/polja.php         – HTML polja (select država, šifarnika…)
 *  inc/drzave.php        – države (ISO2) i zastavice
 *  inc/baza.php          – custom tabele (indeks oglasa, dnevnici, PTT) – dbDelta, verzija baze
 *  inc/meta-polja.php    – META POLJA: register_post_meta + meta box + čuvanje iz jednog spiska polja
 *  inc/firme.php         – funkcije nad firmama (CPT fc_firma) i korisnicima firmi
 *  inc/korisnik-meta.php – user meta korisnika (firma, uloga, telefon, praćenje) + polja na profilu u adminu
 *  inc/migracija-cpt.php – jednokratni prenos iz starih tabela u CPT/meta/taksonomije (v2.0), obnova indeksa
 *  inc/pristup.php       – ko šta sme da vidi i radi
 *  inc/auth.php          – registracija, aktivacija mejlom, prijava, odjava
 *  inc/istorija.php      – istorija naloga (šta se kada desilo) + izvoz CSV
 *  inc/mejlovi.php       – HTML mejlovi iz views/mejlovi/
 *  inc/blokovi.php       – stilovi blokova (izgled u theme.json), kategorije sekcija, ikonice za sekcije
 *  inc/shortcodes.php    – ekrani aplikacije (shortcode + blok "fc/ekran") → views/
 *  inc/info-stranice.php – informativne SEO stranice (patterns/fc-*.php) i meniji
 *  inc/seo.php           – Yoast integracija, meta/OG/JSON-LD bez plugina, noindex, sitemap
 *  inc/cf7.php           – Contact Form 7
 *  inc/uvoz.php          – uvoz: migracija sa starog sajta (dp_*), prenos oglasa iz v1.1, CSV/JSON test podaci
 *  inc/demo.php          – demo podaci (7 firmi u svim stanjima pretplate + oglasi, prijave, promo)
 *
 *  cpt/         – CUSTOM POST TYPES: firma, vozilo, oglasi (utovar, kamion, skladiste, usluga), prijava,
 *                 taksonomije (šifarnici) – svaki fajl ima registraciju, SPISAK META POLJA i meta box
 *  berza/       – MODUL BERZA: utovari, slobodni kamioni, skladišta, ostale usluge (CPT + ravna tabela),
 *                 prijave na oglase, ekskluzivno preuzimanje, isticanje (promo) oglasa
 *  pretplata/   – MODUL PRETPLATA: generalni promo period, pravila, WooCommerce naplata, podsetnici (cron), cenovnik
 *  dashboard/   – MODUL KONTROLNA TABLA: "Moj nalog" (tabovi, okvir, firma, korisnici, vozni park)
 *  mejlovi/     – MODUL MEJLOVI: Berza → Mejlovi (spisak, uključi/isključi, naslov i tekst, pregled, dnevnik)
 *  whatsapp/    – MODUL WHATSAPP: plaćeni paketi obaveštenja o utovarima (odmah / dnevno / više puta dnevno)
 *  imenik/      – MODUL IMENIK: lista firmi i vozača, profili, praćenje, pregledani oglasi
 *  poslovi/     – MODUL POSLOVI: dodela tereta (samo jednom), ponuda izabranom prevozniku, nalog za prevoz,
 *                 potvrda prevoza, štampa dokumenata, broj saradnji između firmi (izdvojen za nadogradnju)
 *  baza-znanja/ – MODUL BAZA ZNANJA: CPT fc_kb + kategorije/uloge/oznake, uputstva "?" u popup-u (fc_pomoc())
 *  admin/       – MODUL ADMIN: meni "Berza" (firme, promocije i pravila, oglasi, šifarnici, uvoz)
 *
 *  views/       – ekrani (Tailwind), views/partials/ – delovi koji se ponavljaju, views/mejlovi/
 *  templates/, parts/, patterns/ – blok tema (po strukturi Twenty Twenty-Five)
 *  src/         – Tailwind v4 (tokeni.css = boje/fontovi) → npm run build → assets/css/fluxiocargo.css
 *  docs/        – dokumentacija, docs/DNEVNIK-RADA.md = sve urađeno po unosima
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

define( 'FC_VERSION', '2.0.0' );
define( 'FC_DB_VERSION', '2.0.0' ); // Povećati kada se menja struktura tabela (inc/baza.php).
define( 'FC_NAZIV', 'Transportna berza' ); // Naziv aplikacije (mejlovi, podnožje).
define( 'FC_DIR', get_template_directory() );
define( 'FC_URI', get_template_directory_uri() );

$fc_files = array(
	'helpers',
	'opcije',
	'poruke',
	'polja',
	'drzave',
	'baza',
	'meta-polja',
	'firme',
	'korisnik-meta',
	'pristup',
	'auth',
	'istorija',
	'mejlovi',
	'setup',
	'blokovi',
	'shortcodes',
	'info-stranice',
	'seo',
	'cf7',
	'uvoz',
	'demo',
	'test-podaci',
	'migracija-cpt',
);

foreach ( $fc_files as $fc_file ) {
	require_once FC_DIR . '/inc/' . $fc_file . '.php';
}

// Custom Post Types i taksonomije (folder cpt/): svaki CPT u svom fajlu sa spiskom meta polja.
foreach ( array( 'taksonomije', 'firma', 'vozilo', 'oglasi', 'utovar', 'kamion', 'skladiste', 'usluga', 'prijava' ) as $fc_cpt ) {
	require_once FC_DIR . '/cpt/' . $fc_cpt . '.php';
}

// Modul berza (folder berza/): oglasi, prijave, isticanje.
require_once FC_DIR . '/berza/berza.php';

// Modul pretplata (folder pretplata/): pravila, WooCommerce, podsetnici.
require_once FC_DIR . '/pretplata/pretplata.php';

// Modul kontrolna tabla (folder dashboard/): "Moj nalog".
require_once FC_DIR . '/dashboard/dashboard.php';

// Modul mejlovi (folder mejlovi/): spisak svih mejlova, izmena teksta, pregled, dnevnik.
require_once FC_DIR . '/mejlovi/mejlovi.php';

// Modul WhatsApp (folder whatsapp/): plaćena obaveštenja o novim utovarima.
require_once FC_DIR . '/whatsapp/whatsapp.php';

// Modul imenik (folder imenik/): lista firmi i vozača, profili, praćenje, pregledani oglasi.
require_once FC_DIR . '/imenik/imenik.php';

// Modul poslovi (folder poslovi/): dodela tereta, ponuda prevozniku, nalog za prevoz i potvrda, saradnja.
require_once FC_DIR . '/poslovi/poslovi.php';

// Modul baza znanja (folder baza-znanja/): CPT uputstava + taksonomije, "?" uputstva u popup-u.
require_once FC_DIR . '/baza-znanja/baza-znanja.php';

// Modul admin (folder admin/): samo u administraciji.
if ( is_admin() ) {
	require_once FC_DIR . '/admin/admin.php';
}

/**
 * Hook za child temu / dodatke: sve funkcije teme su učitane.
 */
do_action( 'fc_loaded' );
