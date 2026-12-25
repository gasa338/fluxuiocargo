# Custom Post Types i taksonomije (folder `cpt/`)

Svi podaci berze su standardni WordPress: **CPT + registrovana meta polja + taksonomije**.
Svaki fajl ima tri dela, uvek istim redom:

1. `fc_{ime}_polja()` – **spisak meta polja** (ključ, naziv, tip, grupa, opis)
2. `register_post_type()` + `fc_meta_registruj()` (register_post_meta za svako polje)
3. meta box (`add_meta_box` → `fc_meta_box()`) i čuvanje (`save_post_*` → `fc_meta_sacuvaj()`)

| Fajl | CPT / taksonomija | Šta je |
|---|---|---|
| `firma.php` | `fc_firma` | firma ili vozač-preduzetnik; profil `/firma/{naziv}/` (šablon `single-fc_firma.php`); admin kolone, filter pretplate, grupno odobravanje JSON uvoza, ručna uplata |
| `vozilo.php` | `fc_vozilo` | vozni park firme (+ funkcije `fc_get_vehicle`, `fc_save_vehicle`…) |
| `oglasi.php` | – | zajednička polja oglasa, registracija CPT-a oglasa, meta box „Podaci oglasa”, čuvanje → indeks |
| `utovar.php` | `fc_load` | utovar (ponuda tereta) |
| `kamion.php` | `fc_truck` | slobodan kamion |
| `skladiste.php` | `fc_warehouse` | skladište |
| `usluga.php` | `fc_service` | ostale usluge (sa stranicom od blokova – `berza/inc/stranice-usluga.php`) |
| `prijava.php` | `fc_prijava` | prijava na oglas / preuzimanje (+ `fc_prijava_objekat`, `fc_prijava_ids`) |
| `taksonomije.php` | `fc_tip_vozila`, `fc_nadogradnja`, `fc_tip_skladista`, `fc_tip_usluge` | šifarnici (+ `fc_get_lookups`, `fc_lookup_name`) |

Moduli imaju svoje CPT-ove u svom folderu: posao – `poslovi/inc/cpt-posao.php` (`fc_posao`),
baza znanja – `baza-znanja/inc/registracija.php` (`fc_kb`).

Korisnici: user meta – `inc/korisnik-meta.php` (`_fc_firma_id`, `_fc_uloga`, `_fc_telefon`, `_fc_pozicija`,
`_fc_aktivacija`, `_fc_prati`).

**Ceo spisak meta polja:** [docs/META-POLJA.md](../docs/META-POLJA.md).
**Izgled meta polja:** `assets/css/backend-meta.css` (admin), `assets/css/frontend-meta.css` (sajt).

## Novo meta polje

1. Dodajte red u `fc_{ime}_polja()` – npr. `'_fc_licenca' => array( 'label' => 'Broj licence', 'type' => 'text', 'grupa' => 'Podaci firme' )`.
2. Gotovo: polje je registrovano, vidi se u meta box-u u adminu i čuva se. U šablonu: `get_post_meta( $id, '_fc_licenca', true )`
   (kod firme i kao `$firma->licenca` iz `fc_get_company()`).
3. Za oglase: ako treba i pretraga po polju, dodajte istoimenu kolonu u tabelu-indeks (`inc/baza.php`, povećajte
   `FC_DB_VERSION`) i pokrenite `wp fc indeks`.

## Oglasi: meta polja + indeks

Meta polja su izvor podataka. Tabele `wp_fc_listing_*` su samo **indeks za brzu pretragu** (filteri po državi, datumu,
težini nad hiljadama oglasa) – puni ih `fc_listing_index_sync()` posle svakog čuvanja (forma na sajtu, admin, uvoz).
Ponovna izgradnja celog indeksa: `wp fc indeks`.
