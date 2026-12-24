# Modul Kontrolna tabla („Moj nalog”)

Folder `dashboard/`. Učitava se iz `functions.php` (`require_once FC_DIR . '/dashboard/dashboard.php'`).

| Fajl | Šta radi |
|---|---|
| `dashboard.php` | učitavanje, stranice i ekrani tabova, zaštita (prijava, samo vlasnik), okvir oko ekrana, 301 sa starih `?tab=` linkova |
| **`inc/tabovi.php`** | **tabovi bočnog menija** – naziv, ikonica, stranica, samo vlasnik, shortcode, ekran |
| `inc/nalog.php` | forme: firma, dodavanje/uklanjanje korisnika (mejl za postavljanje lozinke), profil, lozinka |
| `inc/vozni-park.php` | vozni park (dodavanje, izmena, brisanje vozila) |
| `views/okvir.php` | naslov „Moj nalog”, upozorenje o pretplati, bočni meni (desktop) / vodoravni (mobilni) |
| `views/pregled.php` | Pregled: status pretplate, broj aktivnih oglasa, brze akcije |
| `views/oglasi.php` | Moji utovari / kamioni / skladišta / usluge + forma `?action=new|edit` |
| `views/prijave.php` | primljene i poslate prijave |
| `views/vozni-park.php`, `firma.php`, `korisnici.php`, `profil.php`, `istorija.php` | ostali tabovi |

## Tabovi

Pregled · Moji utovari · Moji kamioni · Moja skladišta · Moje usluge · Prijave · Vozni park · Firma ·
Korisnici (samo vlasnik) · Istorija i podaci · Profil i lozinka · Pretplata (javna stranica Cenovnik).

Nov tab = red u `fc_dashboard_tabs()` (ili filter) + fajl u `views/`. Stranica se pravi pri aktivaciji ili
sledećoj nadogradnji baze.

## Kako radi okvir

Ekrani tabova ne znaju za okvir: `inc/shortcodes.php` pušta HTML ekrana kroz filter `fc_ekran_html`, a modul
ga umota u `views/okvir.php` kada je trenutna stranica tab i korisnik je ulogovan. Stranice tabova traže prijavu
(`fc_zasticene_stranice`) i nisu indeksirane (`fc_seo_noindex_stranice`).
