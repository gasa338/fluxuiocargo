# Stranice, meniji i SEO

## Kako se prikazuje stranica (blok tema)

```
templates/page-no-title.html          (šablon stranice aplikacije)
  parts/header.html  → <!-- wp:fc/ekran {"ekran":"fc_header"} /-->   → views/partials/header.php
  post-content       → [fc_utovari]                                   → berza/views/lista.php
  parts/footer.html  → <!-- wp:fc/ekran {"ekran":"fc_footer"} /-->   → views/partials/footer.php
```

- Svaki ekran je shortcode (`inc/shortcodes.php`, `fc_shortcodes()`); moduli dodaju svoje filterom.
- Isti ekran može u blok šablon kroz dinamički blok `fc/ekran` (bez `<p>/<br>` viškova).
- Poruka `?fc_notice=` se ispisuje automatski iznad ekrana; okvir „Moj nalog” se dodaje filterom `fc_ekran_html`.

| Šablon | Za šta |
|---|---|
| `front-page.html` | početna: `[fc_pocetna]` (sekcije u `views/partials/pocetna-*.php`) |
| `page-no-title.html` | stranice aplikacije (ekran sam ispisuje naslov) |
| `page.html` | obične stranice (naslov + sadržaj) |
| `page-info.html` | informativne SEO stranice |
| `single-fc_load.html`, `-fc_truck`, `-fc_warehouse`, `-fc_service` | stranica oglasa: `[fc_oglas]` → `berza/views/oglas.php` |
| `index.html`, `home.html`, `archive.html`, `search.html`, `single.html` | blog |
| `404.html` | `[fc_404]` |

## Stranice aplikacije

Pravi ih aktivacija/nadogradnja (`fc_create_system_pages()`); koja WP stranica je koja: Berza → Podešavanja → Stranice.
Stranice iz starijih verzija (PHP page-templates) dobijaju [shortcode] i nov šablon automatski (`fc_osvezi_sistemske_stranice()`).

## Informativne stranice i meniji (`inc/info-stranice.php`)

- Kako funkcioniše, Za prevoznike i vozače, Za nalogodavce i špeditere, O nama, Česta pitanja – sadržaj iz
  `patterns/fc-*.php` (obični blokovi, menjaju se u editoru), šablon „Informativna stranica (SEO)”.
- Šabloni se pišu malim helperima: `fc_b_sekcija`, `fc_b_naslov`, `fc_b_p`, `fc_b_lista`, `fc_b_kolone`, `fc_b_faq`, `fc_b_dugmad`, `fc_b_url`.
- Meniji „Glavni meni” (`fc_glavni`) i „Podnožje” (`fc_futer`) se prave automatski; uređuju se u Izgled → Meniji.

## SEO (`inc/seo.php`)

- **Yoast** je glavni: oglasi su CPT sa svojim URL-om i ulaze u Yoast sitemap; tema daje naslov i meta opis oglasa.
- **Bez SEO plugina** tema ispisuje meta opis, Open Graph, Twitter karticu i JSON-LD: Organization + WebSite na
  naslovnoj, **FAQPage** na stranicama sa blokom Detalji (Česta pitanja).
- **noindex** + izbacivanje iz Yoast i WP sitemap-a: Prijava, Registracija i sve stranice „Moj nalog”
  (filter `fc_seo_noindex_stranice`). WP sitemap ne prikazuje korisnike.
- Stari linkovi `?view=ID` → 301 na stranicu oglasa.

## Contact Form 7 (`inc/cf7.php`)

Ekran `[fc_kontakt]` prikazuje formu izabranu u Berza → Podešavanja → Forme; polja dobijaju stil teme, za ulogovane
su ime i email popunjeni; CF7 CSS/JS se učitava samo gde ima forme.
