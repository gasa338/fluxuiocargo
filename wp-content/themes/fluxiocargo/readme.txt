=== Fluxiocargo – Transportna berza ===
Requires at least: 6.7
Requires PHP: 8.0
Version: 1.2.0

Berza utovara, slobodnih kamiona, skladišta i ostalih usluga za transport. Firme (nalogodavci,
špediteri, prevoznici) i vozači sa kamionom se registruju, objavljuju oglase, šalju prijave na oglase
i plaćaju mesečnu pretplatu online (WooCommerce).

Blok tema po strukturi Twenty Twenty-Five (theme.json, templates/, parts/, patterns/), sa Tailwind CSS-om
(v4) za ekrane aplikacije. Struktura je po uzoru na temu "Smena" (fluxioworkpeople).

== Instalacija ==

1. Folder teme: wp-content/themes/fluxiocargo
   (lokalno: C:\laragon\www\transportnaberza\fluxiocargo je link ka C:\laragon\www\transportnaberza-wp\wp-content\themes\fluxiocargo)
2. Aktiviraj temu. Pri aktivaciji se automatski prave:
   - tabele wp_fc_* (inc/baza.php) i šifarnici (tipovi vozila, nadgradnje, skladišta, usluga – sa ID-evima starog sajta)
   - uloga "Član berze" (fc_member)
   - stranice aplikacije sa [shortcode]: utovari, slobodni-kamioni, skladista, usluge, cenovnik, kontakt,
     prijava, registracija, moj-nalog, moji-utovari, moji-kamioni, moja-skladista, moje-usluge, prijave,
     vozni-park, moja-firma, korisnici, istorija, profil
   - informativne stranice (kako-funkcionise, za-prevoznike, za-nalogodavce, o-nama, cesta-pitanja) i meniji
   - dnevni cron za podsetnike o pretplati
3. Podešavanja → Stalne veze: "Naziv članka".
4. WooCommerce proizvod pretplate → Berza → Podešavanja → Pretplata (vidi docs/NAPLATA.md).
5. CSS: npm install → npm run build (ili npm run watch tokom rada).

NADOGRADNJA sa v1.1: posle zamene fajlova otvori admin – baza se dopunjava sama (nove tabele, stranice
dobijaju [shortcode], info stranice, meniji). Zatim Berza → Uvoz → "Oglasi iz postmeta" → "Pokreni sve"
(oglasi iz v1.1 se prepisuju u nove tabele; dok se to ne uradi, admin prikazuje upozorenje).

== Struktura ==

functions.php          – samo učitava fajlove
inc/setup.php          – podrška teme, CSS/JS, stranice aplikacije, aktivacija i nadogradnja, zaštita wp-admina
inc/helpers.php        – fc_view(), fc_page_url(), datumi, brojevi, ikonice
inc/opcije.php         – opcije teme (Berza → Podešavanja; tab "Promocije i pravila" ima svoju stranicu)
inc/poruke.php         – poruke posle akcija (?fc_notice=), unos forme posle greške (fc_old)
inc/polja.php          – HTML polja (države, šifarnici)
inc/drzave.php         – države i zastavice
inc/baza.php           – SVE custom tabele (wp_fc_*) – docs/BAZA-PODATAKA.md
inc/sifarnici.php      – šifarnici + početni podaci
inc/firme.php          – firme i članovi
inc/pristup.php        – ko šta sme da vidi i radi
inc/auth.php           – registracija, aktivacija mejlom, prijava, odjava
inc/istorija.php       – istorija naloga + izvoz CSV
inc/mejlovi.php        – HTML mejlovi (views/mejlovi/)
inc/shortcodes.php     – ekrani aplikacije: shortcode + blok "fc/ekran"
inc/info-stranice.php  – informativne SEO stranice (patterns/fc-*.php) i meniji
inc/seo.php            – Yoast integracija; bez SEO plugina: meta, Open Graph, JSON-LD; noindex; sitemap
inc/cf7.php            – Contact Form 7
inc/uvoz.php           – migracija sa starog sajta, prenos oglasa iz v1.1, CSV/JSON test podaci, poništavanje
inc/demo.php           – demo podaci (7 firmi u svim stanjima pretplate)
berza/                 – MODUL BERZA: oglasi (CPT + ravna tabela), prijave, preuzimanje, isticanje – berza/README.md
pretplata/             – MODUL PRETPLATA: generalni promo, pravila, WooCommerce, podsetnici, cenovnik – pretplata/README.md
dashboard/             – MODUL KONTROLNA TABLA: "Moj nalog" (tabovi su stranice) – dashboard/README.md
admin/                 – MODUL ADMIN: meni "Berza" – admin/README.md
views/                 – ekrani (Tailwind), views/partials/ (zaglavlje, podnožje, delovi), views/mejlovi/
templates/, parts/     – blok šabloni (front-page, page, page-no-title, page-info, single-fc_*, 404…)
patterns/fc-*.php      – sadržaj informativnih stranica
src/tokeni.css         – dizajn tokeni (boje, font, radijusi) – docs/DIZAJN.md
src/tailwind.css       – komponente .fc-*;  src/info.css – informativne stranice;  src/editor.css – editor
docs/                  – DNEVNIK-RADA.md (sve urađeno po unosima), BAZA-PODATAKA.md, NAPLATA.md, PROMO-I-PRIJAVE.md,
                         NALOZI.md, STRANICE-I-SEO.md, UVOZ-PODATAKA.md, DIZAJN.md, HOOKOVI.md

== Pravila u kodu ==

- Funkcije i hookovi sa prefiksom fc_, bez komplikovanih klasa. Jedna funkcionalnost = jedan fajl.
- Forme šalju na admin-post.php (nonce) i vraćaju se sa ?fc_notice=kod.
- Baza samo kroz $wpdb->prepare(); imena tabela kroz fc_table() / fc_listing_table().
- Ekrani dobijaju podatke kroz fc_view( 'putanja', $args ) → u šablonu $args['...'].
- Posle svakog zadatka: novi unos u docs/DNEVNIK-RADA.md.
