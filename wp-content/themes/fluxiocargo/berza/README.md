# Modul Berza

Folder `berza/`. Učitava se iz `functions.php` (`require_once FC_DIR . '/berza/berza.php'`).

| Fajl | Šta radi |
|---|---|
| `berza.php` | učitavanje, ekrani `[fc_utovari]`, `[fc_kamioni]`, `[fc_skladista]`, `[fc_usluge]`, `[fc_oglas]` |
| `inc/zajednicko.php` | **vrste oglasa** (`fc_listing_kinds()`), čitanje, meko brisanje, pregledi, kontakt, URL, oznake |
| **`inc/skladistenje.php`** | **CPT + meta polja + indeks**: upis (meta, taksonomije), indeks za pretragu (`fc_listing_index_sync`), čitanje, pretraga, `fc_mq_*`, atomski brojači. CPT-ovi i spisak polja: `cpt/` |
| `inc/utovari.php` | utovari: validacija, dodatna mesta, zahtevi (vozila/nadgradnje), filteri, pretraga |
| `inc/kamioni.php` | slobodni kamioni (popuna iz voznog parka), pretraga |
| `inc/skladista.php` | skladišta, pretraga |
| `inc/usluge.php` | ostale usluge (carinjenje, špedicija, osiguranje…), pretraga |
| `inc/prijave.php` | prijave na oglase (poruka + cena), prihvatanje/odbijanje, ekskluzivno preuzimanje |
| `inc/isticanje.php` | promo oglasa – istaknut na vrhu liste X sati |
| `inc/forme.php` | obrada formi: `fc_save_listing`, `fc_delete_listing` (admin-post) |
| `inc/kilometraza.php` | kilometraža (Google Distance Matrix, keš 30 dana) |
| `inc/ajax.php` | detalj oglasa u modalu, poštanski broj za grad |
| `views/lista.php` | ekran berze: zaglavlje + dugme „Objavi”, filteri, tabela, paginacija |
| `views/oglas.php` | stranica jednog oglasa (`templates/single-fc_*.html`) |
| `views/{filteri,tabela,detalj,forma}-{load,truck,warehouse,service}.php` | delovi po vrsti |
| `views/kontakt.php`, `prijava-box.php`, `forma-opcije.php`, `stanica.php`, `modal.php` | kontakt i prijava na detalju, opcije u formi, red dodatnog mesta, modal |

## Vrste oglasa

| kind | CPT | URL | tabela | stranica liste | tab |
|---|---|---|---|---|---|
| `load` | `fc_load` | `/utovar/…` | `wp_fc_listing_loads` | `/utovari/` | Moji utovari |
| `truck` | `fc_truck` | `/slobodan-kamion/…` | `wp_fc_listing_trucks` | `/slobodni-kamioni/` | Moji kamioni |
| `warehouse` | `fc_warehouse` | `/skladiste/…` | `wp_fc_listing_warehouses` | `/skladista/` | Moja skladišta |
| `service` | `fc_service` | `/usluga/…` | `wp_fc_listing_services` | `/usluge/` | Moje usluge |

## Tok

- **Lista:** filteri su GET forma (URL sa filterima se može poslati). Klik na red → detalj u modalu (AJAX);
  strelica → stranica oglasa. Istaknuti oglasi su prvi. Utovari/kamioni stariji od X dana (opcija) se ne prikazuju.
- **Objava/izmena:** „Moj nalog” → tab → `?action=new` / `?action=edit&id=` → `admin-post.php?action=fc_save_listing`
  → `fc_save_{kind}()` (validacija) → `fc_store_listing()`.
- **Brisanje:** post ide u otpad (vraća se iz admina); trajno brisanje briše i red u tabeli.
- **Pregledi** se broje samo kad detalj otvori druga firma.

## Nova vrsta oglasa

1. Red u `fc_listing_kinds()` (`inc/zajednicko.php`).
2. Tabela `wp_fc_listing_{table}` u `inc/baza.php` (zajedničke kolone + polja vrste) + `FC_DB_VERSION`.
3. Fajl `inc/{vrsta}.php` sa `fc_save_{kind}()`, `fc_{kind}_filters_from_request()`, `fc_query_{table}()`.
4. Ekrani `views/{filteri,tabela,detalj,forma}-{kind}.php`, šablon `templates/single-fc_{kind}.html`.
5. Stranica liste u `fc_system_pages()` i tab u `dashboard/inc/tabovi.php`.

Detaljnije: [docs/BAZA-PODATAKA.md](../docs/BAZA-PODATAKA.md), [docs/PROMO-I-PRIJAVE.md](../docs/PROMO-I-PRIJAVE.md).
