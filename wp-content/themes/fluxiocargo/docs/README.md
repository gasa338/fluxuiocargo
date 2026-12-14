# Fluxiocargo – WordPress tema za sajt „Transportna berza”

Tema pokriva celu berzu transporta: **utovare** (ponuda tereta), **slobodne kamione**
(ponudu tovarnog prostora) i **skladišta**. Mogu da se registruju tri vrste naloga:

| Tip naloga | Ko je to | Šta najčešće radi |
|---|---|---|
| `shipper` – Nalogodavac / Špediter | firma koja ima robu za prevoz | objavljuje utovare |
| `carrier` – Transportna firma | prevoznik sa voznim parkom i više zaposlenih | traži terete, objavljuje slobodne kamione |
| `driver` – Vozač sa kamionom | preduzetnik sa sopstvenim kamionom | traži terete, objavljuje svoj kamion |

Svi tipovi mogu da objave sve vrste oglasa. Ograničenje po tipu se uvodi jednim filterom (vidi [hooks.md](hooks.md)).

Naplata ide **isključivo preko sajta** (WooCommerce): jedna uplata = 1 mesec, posle isteka
postoje **2 gratis dana**, a mejl stiže pre isteka, na dan isteka, svaki gratis dan i kad se nalog blokira.

---

## Zahtevi

- WordPress 6.4+, PHP 8.0+
- **WooCommerce** – naplata pretplate (bez njega berza radi, ali nema online plaćanja)
- **Yoast SEO** – preporučeno (tema radi i bez njega)
- **Contact Form 7** – forma na stranici „Kontakt”
- Node.js – samo za izmenu stilova (Tailwind build)

## Instalacija

1. Folder `fluxiocargo/` treba da bude u `wp-content/themes/`.
   Lokalno je napravljen *junction* (link), pa se izmene u
   `C:\laragon\www\transportnaberza\fluxiocargo` odmah vide u `transportnaberza-wp`:
   ```
   mklink /J C:\laragon\www\transportnaberza-wp\wp-content\themes\fluxiocargo C:\laragon\www\transportnaberza\fluxiocargo
   ```
2. **Izgled > Teme > Fluxiocargo > Aktiviraj.** Aktivacija automatski:
   - pravi sve custom tabele (`wp_fc_*`),
   - upisuje šifarnike (tipovi vozila, nadgradnje, tipovi skladišta – preuzeti sa starog sajta),
   - pravi ulogu „Član berze” (`fc_member`),
   - pravi stranice: Utovari, Slobodni kamioni, Skladišta, Moj nalog, Registracija, Prijava, Cenovnik, Kontakt,
   - zakazuje dnevni cron za podsetnike o pretplati.
3. **Podešavanja > Stalne veze** – izabrati „Naziv članka” (lepi URL-ovi).
4. **WooCommerce**: napraviti proizvod „Pretplata – 1 mesec” (virtuelan), u tabu *Opšte* upisati
   **„Pretplata – broj meseci” = 1**, pa ga izabrati u **Berza > Podešavanja > Pretplata**.
5. **Contact Form 7**: napraviti formu i izabrati je u **Berza > Podešavanja > Forme**.
6. **Izgled > Meniji**: napraviti „Glavni meni” (dok ga nema, prikazuju se sistemske stranice).
7. Na produkciji podesiti pravi cron (vidi [features/subscriptions.md](features/subscriptions.md)).

## Struktura

```
fluxiocargo/
├─ functions.php            samo učitava module (lista $fc_modules)
├─ style.css                zaglavlje teme
├─ header.php / footer.php / index.php / page.php / single.php / 404.php / front-page.php / woocommerce.php
├─ page-templates/          šabloni sistemskih stranica (tpl-loads.php, tpl-dashboard.php, ...)
├─ template-parts/
│  ├─ layout/               zaglavlje stranice, kartica posta
│  ├─ home/                 sekcije početne strane
│  ├─ listings/             liste, filteri, detalji i forme oglasa
│  ├─ dashboard/            tabovi „Moj nalog”
│  ├─ account/              registracija i prijava
│  └─ common/               poruke, paginacija, status pretplate, „zaključano”
├─ templates/emails/        HTML mejlovi
├─ inc/
│  ├─ core/                 helperi, opcije teme, setup, assets, poruke, polja formi, aktivacija
│  ├─ data/                 države
│  ├─ database/             šema tabela, šifarnici, početni podaci
│  ├─ accounts/             firme, pristup, registracija, prijava, profil, vozni park
│  ├─ listings/             utovari, kamioni, skladišta, obrada formi, AJAX, kilometraža
│  ├─ subscriptions/        pretplata, WooCommerce, podsetnici (cron)
│  ├─ emails/               slanje mejlova
│  ├─ seo/                  Yoast
│  ├─ forms/                Contact Form 7
│  └─ admin/                Berza meni (firme, oglasi, šifarnici)
├─ assets/
│  ├─ src/app.css           Tailwind ulaz (komponente fc-*)
│  ├─ css/app.css           BUILD – ne menjati ručno
│  ├─ js/app.js             sav JS (vanilla)
│  ├─ images/, flags/
└─ docs/                    ova dokumentacija
```

**Pravilo:** jedna funkcionalnost = jedan fajl. Novi modul = novi fajl u `inc/...` + jedan red u `functions.php`.

## Konvencije u kodu

- Sve funkcije imaju prefiks `fc_`, svi hookovi teme takođe (`fc_load_saved`, `fc_user_can_post` …).
- Nema komplikovanih klasa – obične funkcije + WordPress hookovi.
- Forme šalju na `admin-post.php` (WordPress način), uvek sa nonce-om, i preusmeravaju nazad sa `?fc_notice=kod`.
- Baza: uvek `$wpdb->prepare()`; imena tabela preko `fc_table( 'loads' )`.
- Šabloni dobijaju podatke kroz `fc_template( 'putanja', $args )` → u šablonu `$args['...']`.
- Tekstovi su na srpskom i obavijeni u `__()` / `esc_html_e()` sa text domain-om `fluxiocargo` (spremno za prevod).

## Stilovi (Tailwind)

```
cd fluxiocargo
npm install          # jednom
npm run watch        # tokom rada
npm run build        # pre objave (minifikovano)
```
Boje se menjaju u **Berza > Podešavanja > Boje** (bez build-a) – Tailwind klase `bg-primary`,
`text-secondary`, `bg-accent/10` čitaju CSS promenljive.

## Dokumentacija po funkcionalnostima

| Fajl | Sadržaj |
|---|---|
| [database.md](database.md) | sve tabele i kolone |
| [hooks.md](hooks.md) | svi hookovi (actions/filters) i primeri |
| [features/accounts.md](features/accounts.md) | registracija, aktivacija, prijava, firme, korisnici, vozni park |
| [features/listings.md](features/listings.md) | utovari, kamioni, skladišta – unos, pretraga, detalji |
| [features/subscriptions.md](features/subscriptions.md) | pretplata, WooCommerce, gratis period, podsetnici |
| [features/theme-options.md](features/theme-options.md) | opcije teme i admin meni „Berza” |
| [features/seo-forms.md](features/seo-forms.md) | Yoast SEO i Contact Form 7 |
| [CHANGELOG.md](CHANGELOG.md) | istorija izmena |

## Sledeći koraci (predlog)

1. **Migracija podataka sa starog sajta** (baza `transportnaberza`, tabele `dp_*`): firme, korisnici
   (stare MD5 lozinke WordPress prihvata i sam ih prebacuje u novi hash pri prvoj prijavi), utovari
   sa dodatnim mestima i zahtevima, kamioni, skladišta i 640.000 poštanskih brojeva (`dp_postal`).
   Kolone `legacy_id` su već spremne.
2. Obaveštenja „novi teret za moju rutu” (sačuvane pretrage + mejl).
3. Engleska verzija (`.po` prevod ili Polylang) – stari sajt je imao i transportexchanges.com.
4. Export liste u Excel/PDF i štampa.
