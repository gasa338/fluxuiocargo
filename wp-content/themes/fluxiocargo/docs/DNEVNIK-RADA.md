# Dnevnik rada – Transportna berza (tema fluxiocargo)

Zbirni pregled svega što je urađeno na projektu. Dopunjava se posle svakog zadatka:
najnoviji unos je **na dnu**. Svaki unos ima zahtev, šta je urađeno, izmenjene fajlove i otvorena pitanja.

Povezani dokumenti:
- [../readme.txt](../readme.txt) – instalacija i struktura teme
- [BAZA-PODATAKA.md](BAZA-PODATAKA.md) – tabele, hibrid CPT + ravna tabela
- [NALOZI.md](NALOZI.md) – registracija, firme, korisnici, pristup
- [NAPLATA.md](NAPLATA.md) – pretplata, WooCommerce, podsetnici
- [PROMO-I-PRIJAVE.md](PROMO-I-PRIJAVE.md) – generalni promo, isticanje oglasa, prijave, preuzimanje
- [STRANICE-I-SEO.md](STRANICE-I-SEO.md) – stranice aplikacije, informativne stranice, meniji, SEO
- [UVOZ-PODATAKA.md](UVOZ-PODATAKA.md) – migracija sa starog sajta, test i demo podaci
- [DIZAJN.md](DIZAJN.md) – tokeni, komponente, blok tema
- [HOOKOVI.md](HOOKOVI.md) – svi hookovi teme
- Moduli: [../berza/README.md](../berza/README.md), [../dashboard/README.md](../dashboard/README.md),
  [../pretplata/README.md](../pretplata/README.md), [../admin/README.md](../admin/README.md)

---

## Unos 1 – Prva verzija teme (2026-12-14) – v1.0

### Zahtev
Stari PHP sajt (`/inc`, `index.php?page=...`, baza `transportnaberza`, tabele `dp_*`) prepakovati u WordPress temu
`fluxiocargo`. Objava transporta, registracija transportne kompanije, vozača sa kamionom ili cele firme.
Pluginovi: Yoast SEO, CF7, WooCommerce. Naplata isključivo preko sajta, važi mesec dana, 2 dana gratis,
mejl pre isteka i u gratis periodu. Velike i jedinstvene tabele van WordPress-a. Jednostavne funkcije,
fajl po funkcionalnosti, dokumentacija uvek.

### Urađeno
- Tri tipa naloga (nalogodavac/špediter, transportna firma, vozač sa kamionom + vozni park), aktivacija mejlom.
- Utovari (dodatna mesta, više tipova vozila/nadgradnji), slobodni kamioni, skladišta – u custom tabelama.
- Pretplata na firmi, probni period, 2 gratis dana, podsetnici (cron), WooCommerce naplata, ručna uplata.
- Opcije teme, admin meni „Berza”, Yoast i CF7 integracija, Tailwind v3.
- Bezbednost u odnosu na stari sajt: `$wpdb->prepare()` svuda, nonce, provera vlasništva.

---

## Unos 2 – Oglasi kao CPT, usluge, prijave, promo (2026-12-14) – v1.1

### Urađeno (paralelno, u folderu teme u WP instalaciji)
- Oglasi su Custom Post Types (`fc_load`, `fc_truck`, `fc_warehouse`, nov `fc_service` – Ostale usluge),
  sa lepim URL-om po oglasu; polja u `wp_postmeta`.
- Generalni promo period (efektivni kraj pretplate = max(pretplata, kraj promo-a)), isticanje oglasa X sati,
  pravila po firmi (promo sati, automatski promo, preuzimanje).
- Prijave na oglase (poruka + cena), prihvatanje/odbijanje, ekskluzivno preuzimanje, tab „Prijave”, mejlovi.
- CLI alati `tools/migrate-legacy.php` i `tools/seed-demo.php`.

---

## Unos 3 – Struktura po uzoru na Smenu + baza „CPT + ravna tabela” (2026-12-15) – v1.2

### Zahtev
Temu organizovati po uzoru na temu za berzu zaposlenih u ugostiteljstvu (Smena / fluxioworkpeople).
Bazu organizovati optimalno. Izbor: osnova je v1.1 (sa svim funkcijama); oglasi = **CPT + ravna tabela**.

### Urađeno
- **Blok tema po strukturi TT25 (kao Smena):** `theme.json` v3 (boje, self-hosted font Manrope), `templates/`
  (front-page, page, page-no-title, page-info, single, single-fc_load/truck/warehouse/service, index, home,
  archive, search, 404), `parts/header.html`, `parts/footer.html`. Klasični PHP šabloni i `page-templates/` uklonjeni.
- **Ekrani kao u Smeni:** svaki ekran je shortcode (`inc/shortcodes.php`) koji učitava fajl iz `views/` ili
  `modul/views/`; u blok šablonima se koristi dinamički blok `<!-- wp:fc/ekran {"ekran":"fc_header"} /-->`.
  Stranice aplikacije imaju sadržaj `[fc_utovari]`, `[fc_moji_utovari]`…
- **Moduli u folderima, svaki sa README:** `berza/` (oglasi, prijave, isticanje), `pretplata/` (promo, pravila,
  WooCommerce, podsetnici, cenovnik), `dashboard/` (Moj nalog – tabovi su posebne stranice, okvir se dodaje
  filterom `fc_ekran_html`), `admin/` (meni Berza, uvoz).
- **Baza – hibrid:** oglas je post (URL, Yoast, sitemap, admin lista), a sva polja su u ravnoj tabeli
  `wp_fc_listing_{loads|trucks|warehouses|services}` sa indeksima + `wp_fc_listing_stops`, `wp_fc_listing_requirements`.
  Pretraga je jedan JOIN umesto po jednog `wp_postmeta` spoja po filteru. Pregledi i preuzimanje su atomski UPDATE.
  API isti kao u v1.1 (`fc_store_listing`, `fc_listing_row`, `fc_run_listing_query`, `fc_mq_*`).
- **Nadogradnja v1.1 → v1.2:** korak „Oglasi iz postmeta” (Berza → Uvoz) + obaveštenje u adminu; stare stranice
  dobijaju [shortcode] i nov šablon; stari linkovi `moj-nalog/?tab=…` → 301 na nove stranice tabova.
  Testirano na kopiji prave baze: 3.681 oglas prenet, zahtevi 8.446/8.446, mesta 57/57, pregledi 63.106/63.106.
- **Novo po uzoru na Smenu:** informativne SEO stranice iz `patterns/fc-*.php` + automatski meniji
  (`inc/info-stranice.php`); SEO bez plugina (meta, OG, JSON-LD Organization/WebSite/FAQPage), sitemap bez
  privatnih stranica (`inc/seo.php`); istorija naloga + CSV izvoz (`inc/istorija.php`, tab „Istorija i podaci”).
- **Uvoz u admin (umesto `tools/`):** Berza → Uvoz – migracija sa starog sajta po koracima i paketima
  (firme sa starim MD5 lozinkama, utovari, kamioni, skladišta, 640.000 PTT), test CSV/JSON sa oznakom,
  demo podaci (`inc/demo.php`), poništavanje migracije; sve i kroz WP-CLI (`wp fc migracija`, `wp fc demo`…).
- **Dizajn:** Tailwind v4, tokeni u `src/tokeni.css` (boje iz opcija teme menjaju `--primary/--secondary/--accent`),
  komponente `.fc-*` u `src/tailwind.css`, informativne stranice `src/info.css`, editor `src/editor.css`.
- `fc_option()` bez statičkog keša (izmena opcija važi odmah; `get_option` je već keširan).

### Izmenjeni / novi fajlovi
Cela struktura (vidi `readme.txt`). Najvažnije: `berza/inc/skladistenje.php` (nov sloj skladištenja),
`inc/baza.php`, `inc/uvoz.php`, `inc/demo.php`, `inc/shortcodes.php`, `inc/info-stranice.php`, `inc/seo.php`,
`inc/istorija.php`, `dashboard/dashboard.php`, `dashboard/inc/tabovi.php`, `admin/uvoz.php`, `templates/*`, `src/*`.

### Testirano
- 117 funkcionalnih testova na čistoj instalaciji (tabele, stranice, CPT + tabela, pretraga, izmena, otpad,
  promo, preuzimanje, pretplata, istorija, uvoz CSV, demo, svi ekrani) – svi prolaze.
- Kopija prave baze: nadogradnja, prenos oglasa, sve javne stranice, Moj nalog (svi tabovi), objava oglasa,
  prijava druge firme i prihvatanje (oglas zatvoren), admin stranice i sortiranje – bez PHP grešaka.

### Otvoreno
- Na pravoj bazi pokrenuti Berza → Uvoz → „Oglasi iz postmeta” (posle toga postmeta može da se obriše).
- Stare tabele v1.0 (`wp_fc_loads`, `wp_fc_trucks`, `wp_fc_warehouses`, `wp_fc_load_stops`,
  `wp_fc_load_requirements`) se ne koriste – mogu da se obrišu kad se potvrdi da je sve preneto.
- Vizuelni pregled u pregledaču (mobilni i desktop) – testirano je HTML/PHP, ne izgled.

---

## Unos 4 – Dizajn iz theme.json, sekcije, imenik, uloge, automatska obnova, mejlovi, WhatsApp (2026-12-23) – v1.3

### Zahtev
Brend boje (#4262FF, #FFFFFF, #FFD02F, #FAFAFA, #050038) i referentne slike sekcija; sve sekcije od Gutenberg native
blokova, kompletno podešavanje u theme.json za ceo sajt. Automatska obnova pretplate po izboru firme + zvanični mejl
o stanju. Jedan administrator naloga po firmi (vodi nalog, ne menja podatke firme). Prilagoditi modul mejlova
(bez podešavanja načina slanja) i WhatsApp modul (plaćena obaveštenja o utovarima: odmah / jednom / više puta dnevno).
Lista firmi i vozača vidljiva posle prijave, praćenje, profili sa pregledanim i realizovanim utovarima. Brojač
pregleda. Pregled utovara u karticama i listi, klik za detalj, Google mapa i distanca. Sve po pravima naloga.

### Urađeno
- **Dizajn**: theme.json (paleta, Outfit, veličine, razmaci, senke, dugmad, 20 stilova blokova sa CSS-om u theme.json),
  `inc/blokovi.php`, Tailwind tokeni čitaju theme.json, utility klase van slojeva, uklonjena opcija „Boje”.
- **Sekcije** (patterns, core blokovi): zaglavlje (kontakt traka, logo, navigacija, nalog), podnožje, hero, o nama sa
  brojkama, usluge (6 kartica), najnoviji utovari, zašto mi, za koga, misija i brojke, cenovnik, poziv. Početna od sekcija.
- **Oglasi**: kartice/lista (`berza/views/kartica.php`, `kartice.php`), modal sa linkom na stranicu, detalj sa
  karticama najbitnijeg i Google mapom (`berza/views/mapa.php`), mapa i kod kamiona/skladišta/usluga.
- **Imenik** (`imenik/`): `/firme/`, `/vozaci/`, profil `/firma/12-naziv/`, praćenje + mejl, „Pregledani oglasi”,
  „Praćenje”, brojke (aktivni, realizovani, preuzeti, pratioci, pregledani).
- **Administrator naloga** (`manager`, max 1): oglasi cele firme, prijave, zaposleni, vozni park, plaćanje; ne menja
  podatke firme, uloge ni automatsku obnovu. Vlasnik postavlja ulogu (Korisnici), mejl `member-role`.
- **Automatska obnova** (`pretplata/inc/obnova.php`): prekidač (samo vlasnik), zvanična potvrda mejlom pri svakoj
  promeni, istorija; X dana pre isteka WooCommerce porudžbina + akcija `fc_auto_renew_charge` (naplata sačuvane
  kartice preko gateway-a) ili mejl sa linkom za plaćanje.
- **Mejlovi** (`mejlovi/`): Berza → Mejlovi – 16 mejlova, uključi/isključi, naslov/zaglavlje/tekst, pregled, probni,
  dnevnik; uklonjeni SMTP/API delovi (`prenos*.php`).
- **WhatsApp** (`whatsapp/`): paketi instant/daily/multi sa cenom (WooCommerce proizvod po paketu), ruta po firmi,
  slanje odmah i pregledi preko cron-a, Berza → WhatsApp, tab „Obaveštenja”, mejl `wa-package`.
- Baza 1.3.0: `fc_follows`, `fc_listing_views`, `fc_wa_subscriptions`, `fc_companies.auto_renew(_changed)`.

### Testirano
- 38/39 integracionih provera u transakciji (ROLLBACK) na kopiji baze sa demo podacima; jedan pad je artefakt testa
  (`$_GET` u CLI), prikaz liste proveren snimkom ekrana.
- Snimci ekrana (Edge headless) početne i liste utovara; sve javne stranice bez PHP grešaka.

### Otvoreno
- Na lokalnom sajtu je aktivirana tema `fluxiocargo` (bila je `fluxiocargo2`, kopija v1.2).
- Automatska NAPLATA kartice zahteva gateway sa sačuvanim karticama (tokenizacija) – kači se na `fc_auto_renew_charge`.
- WooCommerce proizvodi za WhatsApp pakete i Meta šabloni moraju da se naprave i odobre.
- Jezik sajta je engleski → šifarnici se prikazuju na engleskom; za srpski: Podešavanja → Opšte → Jezik sajta.

---

## Unos 5 – Stranice Cenovnik / Naše usluge / O nama, jednostavna navigacija, priprema JSON uvoza, test podaci (2026-12-23) – v1.3.1

### Zahtev
Cenovnik kao zasebna WordPress stranica sa svim paketima i informacijama; stranica sa opisom usluga; stranica O nama;
jednostavna navigacija uklopljena sa top trakom; priprema za cron uvoz utovara i kamiona iz JSON-a samo za firme koje
administrator odobri (za sada dokumentacija formata); srediti podatke u bazi za testiranje.

### Urađeno
- **Cenovnik** (`/cenovnik/`): obična stranica od sekcija (šablon „Stranica od sekcija”, `patterns/stranica-cenovnik.php`):
  paketi UŽIVO (blok `fc_paketi` – pretplata + svi aktivni WhatsApp paketi iz podešavanja), šta je uključeno,
  kako funkcioniše plaćanje, kad koji WhatsApp paket, uloge u firmi, česta pitanja, poziv. Status pretplate člana je
  premešten na posebnu stranicu **Moj nalog → Pretplata** (`/moja-pretplata/`).
- **Naše usluge** (`/servisi/`) i **O nama** (`/o-nama/`) – stranice od sekcija (`stranica-usluge.php`, `stranica-o-nama.php`).
  Stari sadržaj O nama sačuvan u `_fc_stari_sadrzaj`; ručno menjane stranice se ne prepisuju.
- Gradivni delovi sekcija u `inc/blokovi.php` (`fc_b_zaglavlje_stranice`, `fc_b_sekcija_centar`, `fc_b_kartice`,
  `fc_b_koraci`, `fc_b_pitanja`); ikonice su SVG fajlovi (`assets/images/ikonice/`) – WordPress briše data: slike pri čuvanju.
- **Navigacija**: bela traka pune širine ispod tamne kontakt trake, bez padajućeg menija i bez „pilule”;
  Utovari · Slobodni kamioni · Firme · Usluge · Cenovnik · O nama · Kontakt; aktivna stavka podvučena plavo.
- **JSON uvoz – priprema**: `fc_companies.import_approved` + `external_id`; oglasi `source` + `external_id`;
  Berza → Firme: kolona i filter „JSON uvoz”, grupno odobravanje, polja u izmeni firme.
  Specifikacija: [JSON-UVOZ.md](JSON-UVOZ.md) + [json-uvoz.schema.json](json-uvoz.schema.json) (primer prolazi validaciju).
- **Test podaci**: `inc/test-podaci.php` – Berza → Uvoz → „4. Osveži test podatke” / `wp fc osvezi`; pokrenuto na
  lokalnoj bazi: 3.611 utovara (utovar od juče do +13 dana), 48 kamiona, vreme objave kroz 14 dana, 6 istaknutih,
  aktivne pretplate prenetih firmi, demo stanja vraćena, 12 firmi sa odobrenim JSON uvozom (external_id `TB-{stari ID}`).
- Šifarnici se podrazumevano prikazuju na srpskom (`fc_lookup_lang` filter za englesku verziju).

### Otvoreno
- Uvoznik (`wp fc json-uvoz`, lista „Čekaju odobrenje”, podešavanja izvora) – kada stigne stvarni JSON i odgovori na
  pitanja iz JSON-UVOZ.md §8.
- Prenete firme nemaju istoriju uplata pa im je status „Probni period” (pun pristup) – dovoljno za testiranje.

## Unos 6 – Tamna lepljiva navigacija, nalog preko cele širine, izmena ispod reda, koordinate, poslovi, stranice usluga, baza znanja (2026-12-24) – v1.4

### Zahtev
Tamna i lepljiva navigacija; Moj nalog preko cele širine i jednostavnija izmena (ispod reda, bez popup-a); adresa i
koordinate utovara za buduću mapu; stranice dodatnih usluga firmi po šablonu od Gutenberg blokova + primeri vezani za
naloge firmi; sistem gde prevoznik inicira, nalogodavac prihvata samo jednu ponudu, razmena naloga i potvrde,
broj saradnji, praćenje prevoznika, ponuda tereta izabranom prevozniku (izdvojeno za kasniju nadogradnju);
opcija u kontrolnoj tabli za prikaz statusa slobodan/preuzet; opširna baza znanja (CPT + taksonomije) i „?” uputstva.

### Urađeno
- **Zaglavlje**: glavna traka tamna (secondary), beli logo, linkovi beli / žuti na hover i aktivno; zaglavlje je
  `sticky` – promo i kontakt traka odlaze sa skrolom (`--fc-skok`, `initStickyHeader`), glavna traka ostaje sa senkom.
  Uklonjen razmak između zaglavlja i sadržaja.
- **Moj nalog preko cele širine** (`fc-container-puno`), bočni meni lepljiv.
- **Izmena ispod reda**: u Moji utovari/kamioni/skladišta/usluge klik na red ili olovku otvara formu ispod reda (AJAX
  `fc_listing_edit_form`); „Objavi” otvara formu iznad liste; vozni park – izmena ispod reda. Forme su vezane po formi
  (`data-stops`, `template[data-stop-template]`) pa ih može biti više na strani.
- **Adresa i koordinate**: `from_/to_address`, `from_/to_lat/lng` + `listing_stops.address/lat/lng` (FC_DB_VERSION 1.4.0);
  Google autocomplete adrese popunjava koordinate, ručni unos „lat, lng”, geokodiranje pri čuvanju (keš 180 dana);
  ruta na mapi ide do tačne lokacije; `fc_load_map_points()` + AJAX GeoJSON `fc_mapa_utovara` za buduću mapu;
  `wp fc koordinate`. JSON specifikacija v1.1 (`address`, `lat`, `lng`).
- **Modul `poslovi/`** (README): tabela `wp_fc_jobs`; dodela samo jednom (atomski lock i za prihvatanje prijave);
  ponuda tereta izabranom prevozniku (partneri, praćeni, pretraga), prvi koji prihvati dobija posao; nalog za prevoz
  (polja iz oglasa, broj NP-…, ispravka do potvrde), potvrda prevoza (vozilo, vozač), realizovano, otkaz → oglas se
  ponovo otvara; štampa/PDF oba dokumenta; broj saradnji (prijave, profil, ponuda, posao, „Partneri”), praćenje
  partnera iz posla; 5 novih mejlova (grupa „Poslovi”); istorija naloga.
- **Status slobodan/preuzet** (Berza → Promocije i pravila): prikaz oznaka (ne / samo „Preuzeto” / obe) i preuzeti
  oglasi u listi (na mestu / na kraju / ne prikazuj); uključivanje poslova i ponuda tereta, rok plaćanja.
- **Stranice usluga firmi** (`berza/inc/stranice-usluga.php`): usluga u blok editoru, šablon „Stranica usluge firme”,
  okvir „Usluga – firma i podaci” (firma vlasnik), firma u Moje usluge menja samo osnovne podatke; 8 primera
  (carinjenje, zbirni transport, osiguranje, skladištenje, ADR, hladnjača, vangabaritni, dokumentacija/CEMT).
- **Modul `baza-znanja/`** (README): CPT `fc_kb` + Oblasti (hijerarhijske), Za koga, Oznake; 30 početnih članaka;
  pretraga; `fc_pomoc( 'kljuc' )` – „?” pored opcija otvara popup sa linkom na članak (25 mesta u aplikaciji).
- Test podaci: „Osveži test podatke” sada dodaje i primere usluga i 6 demo poslova u svim fazama (demo firme).
- Ispravka: Tailwind više ne pravi `size-full` (WP klasa slike) – logo u podnožju se više ne rasteže preko teksta.

### Otvoreno
- Mapa utovara (ekran) – podaci i GeoJSON su spremni; postojeći utovari dobijaju koordinate sa `wp fc koordinate` (treba Google ključ).
- Poslovi: e-potpis/PDF na serveru, ocene partnera – po dogovoru.

## Unos 7 – Refaktor po WordPress standardima: CPT, meta polja, taksonomije, PHP šabloni (2026-12-24) – v2.0

### Zahtev
Sve uraditi kroz WordPress funkcionalnost: CPT-ovi (firme, baza znanja…), meta polja preko standardnih funkcija
sa jasnim spiskom, stil meta polja u jednom CSS-u (admin i sajt), nezavisni (PHP) šabloni umesto blok šablona za
ekrane aplikacije, sve dodatne funkcije u folderima, jednostavan kod. Odluke korisnika: oglasi = CPT + meta + tabela
samo kao indeks; firme, prijave i poslovi = CPT; PHP šabloni za aplikaciju, theme.json/sekcije za informativne strane.

### Urađeno
- **`inc/meta-polja.php`**: jedan spisak polja → `register_post_meta`, meta box (`fc_meta_box`), čuvanje (`fc_meta_sacuvaj`).
- **Folder `cpt/`** (README): `fc_firma`, `fc_vozilo`, `fc_load`, `fc_truck`, `fc_warehouse`, `fc_service`, `fc_prijava`
  + taksonomije šifarnika; posao `fc_posao` u modulu `poslovi/inc/cpt-posao.php`; baza znanja `fc_kb` ostaje u modulu.
- **Firme** su CPT (profil `/firma/{naziv}/`, šablon `single-fc_firma.php`); admin = standardna WP lista sa kolonama,
  filterom pretplate, grupnim odobravanjem JSON uvoza, meta box-ovima (podaci, ručna uplata, korisnici, uplate).
  Stari ekran `admin/firme.php` i `admin/sifarnici.php` uklonjeni.
- **Korisnici firme i praćenje** = user meta (`inc/korisnik-meta.php`), vidljivo na profilu korisnika u adminu.
- **Šifarnici** = taksonomije (`fc_tip_vozila`, `fc_nadogradnja`, `fc_tip_skladista`, `fc_tip_usluge`) sa term meta.
- **Oglasi**: polja su meta `_fc_*` (izvor), tabele `wp_fc_listing_*` su indeks koji puni `fc_listing_index_sync()`.
- **WhatsApp pretplate** su meta polja firme.
- **Šabloni**: `header.php`/`footer.php` (koriste iste blok delove zaglavlja/podnožja), `page-templates/aplikacija.php`
  („Ekran aplikacije” za sve stranice aplikacije), `single-fc_{load,truck,warehouse,service,firma,kb}.php`,
  `archive-fc_kb.php`, `taxonomy-fc_kb_*.php`; odgovarajući .html šabloni uklonjeni.
- **CSS meta polja**: `assets/css/backend-meta.css` (admin) i `assets/css/frontend-meta.css` (sajt – `.fc-podaci`,
  `.fc-meta-*`); forma „Firma” u Moj nalog pravi polja iz istog spiska kao admin.
- **Migracija** (`inc/migracija-cpt.php`, jednom, `wp fc migracija-cpt`): pokrenuta lokalno – 135 firmi, 3.615 utovara,
  48 kamiona, 12 skladišta, 14 usluga, 7 prijava, 6 poslova, 6 vozila, 40 termina šifarnika, 259 veza korisnik–firma;
  sve reference na firme prepisane. Stare tabele ostaju kao rezerva. Rezervna kopija baze pre migracije napravljena.
- **Dokumentacija**: [META-POLJA.md](META-POLJA.md) (ceo spisak polja, generisan iz koda), `cpt/README.md`, README modula.
- Test integracije: 26/26 provera prolazi; sve stranice i admin ekrani vraćaju 200 bez novih PHP grešaka.
