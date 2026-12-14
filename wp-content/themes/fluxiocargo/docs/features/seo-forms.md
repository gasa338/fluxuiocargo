# SEO (Yoast) i forme (Contact Form 7)

## Yoast SEO (`inc/seo/yoast.php`)

Tema radi i bez Yoast-a; kad je Yoast aktivan:

- **noindex, nofollow**: Moj nalog, Prijava, Registracija i detalji oglasa (`?view=ID`) – ne troše crawl budžet
  i ne indeksiraju se kontakt podaci (`fc_is_private_page()`, filter istog imena).
- Iste stranice su izbačene iz Yoast sitemap-a.
- Naslov detalja oglasa: „Utovar Beograd (RS) → München (DE) | Transportna berza”.
- **Breadcrumbs**: `fc_breadcrumbs()` koristi Yoast breadcrumbs ako su uključeni
  (Yoast > Podešavanja > Napredno > Breadcrumbs), inače jednostavnu verziju.
- Title tag vodi WordPress/Yoast (`add_theme_support( 'title-tag' )`).

Stranice Utovari / Slobodni kamioni / Skladišta / Cenovnik / Kontakt su obične WordPress stranice –
naslov, opis i ključne reči se podešavaju u Yoast boksu same stranice. Sadržaj stranice (ako se unese) se prikazuje
iznad forme/liste, što je dobro za SEO tekst.

## Contact Form 7 (`inc/forms/cf7.php`)

- Stranica **Kontakt** (`tpl-contact.php`) prikazuje formu izabranu u **Berza > Podešavanja > Forme**.
- Polja automatski dobijaju stil teme (`fc-input`, `fc-btn`) – nije potreban CSS.
- Za ulogovane korisnike polja `your-name` i `your-email` su popunjena.
- CF7 CSS/JS se učitava samo na stranicama sa formom.

Preporučena forma:
```
<label>Ime i prezime [text* your-name]</label>
<label>Email [email* your-email]</label>
<label>Telefon [tel your-phone]</label>
<label>Poruka [textarea* your-message]</label>
[submit "Pošalji"]
```

Forme berze (registracija, objava oglasa, profil) **nisu** CF7 – to su WordPress forme preko `admin-post.php`
jer upisuju u custom tabele i imaju složenu validaciju.
