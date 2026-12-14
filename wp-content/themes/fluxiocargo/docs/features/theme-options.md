# Opcije teme i admin meni „Berza”

## Opcije teme (`inc/core/options.php`)

Otvaraju se iz **Berza > Podešavanja** ili **Izgled > Opcije teme** (ista stranica).
Sve se čuva u jednoj opciji `fc_options`; čitanje u kodu: `fc_option( 'kljuc' )`.

| Tab | Opcije |
|---|---|
| Opšte | telefon, email, adresa, tekst u futeru, Facebook/Instagram/LinkedIn, link ka uslovima korišćenja |
| Početna | naslov i podnaslov hero sekcije, slika, 4 statistike (`broj|opis`) |
| Berza | oglasa po strani, koliko dana unazad se prikazuju utovari/kamioni, da li gosti vide listu, max dodatnih utovara/istovara, **Google Maps API ključ** |
| Pretplata | WooCommerce proizvod, probni period, **gratis dani**, dani podsetnika, tekst cene, stavke paketa |
| Forme | Contact Form 7 forma za stranicu Kontakt |
| Boje | primarna, sekundarna, akcenat (odmah menjaju ceo sajt, bez build-a) |
| Stranice | koja WordPress stranica je Utovari, Moj nalog, Registracija… (postavlja se automatski pri aktivaciji) |

**Nova opcija** = jedan red u `fc_option_fields()` (ili filter `fc_option_fields`); forma, čuvanje i
čišćenje vrednosti rade automatski. Tipovi polja: `text, textarea, number, email, url, image, color, checkbox, select, page`.

Logo: **Izgled > Prilagodi > Identitet sajta > Logo** (WordPress custom logo).

## Admin meni „Berza” (`inc/admin/`)

| Stranica | Fajl | Šta radi |
|---|---|---|
| Firme | `companies.php` | lista sa pretragom (naziv, PIB, email, grad) i filterom statusa (aktivne, gratis, istekle, blokirane); izmena firme, verifikacija, blokada, ručna izmena datuma pretplate, **ručna uplata**, korisnici firme, istorija uplata; dugme „Pokreni podsetnike sada” |
| Oglasi | `listings.php` | tabovi utovari/kamioni/skladišta, pretraga po šifri/gradu/firmi, brisanje |
| Šifarnici | `lookups.php` | tipovi vozila, nadgradnje, tipovi skladišta – naziv sr/en, redosled, aktivno, dodavanje, brisanje |
| Podešavanja | `inc/core/options.php` | opcije teme |

Savet za šifarnike: stavku korišćenu u oglasima **deaktivirajte** umesto brisanja.
