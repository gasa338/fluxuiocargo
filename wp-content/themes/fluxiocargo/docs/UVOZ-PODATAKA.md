# Uvoz podataka

Fajlovi: `inc/uvoz.php` (logika + WP-CLI), `inc/demo.php` (demo podaci), `admin/uvoz.php` (Berza → Uvoz).
Tokom uvoza (`FC_IMPORTING`) se ne šalju mejlovi, ne puni istorija i ne dodaje automatski promo.

## 1. Migracija sa starog sajta (baza `transportnaberza`, tabele `dp_*`)

Berza → Uvoz → podešavanje veze (podrazumevano ista MySQL veza, baza `transportnaberza`) → **„Pokreni sve”**
(stranica se sama nastavlja paket po paket). Ili: `wp fc migracija [--korak=utovari] [--od=2025-01-01] [--ispocetka]`.

| Korak | Odakle | Kuda | Paket |
|---|---|---|---|
| postmeta | oglasi iz v1.1 (`wp_postmeta`) | `wp_fc_listing_*` – bez stare baze | 500 |
| firme | `dp_companies` + `dp_users` | firme, WP korisnici (stara MD5 lozinka radi – WP je pri prvoj prijavi prebacuje u nov hash), članovi | 150 |
| utovari | `dp_cargo` + `dp_cargo_additional`, `dp_cargo_type`, `dp_cargo_trailer`, `dp_views` | CPT `fc_load` + tabela (šifra i datum objave stari) | 200 |
| kamioni | `dp_trucks` | CPT `fc_truck` + tabela | 200 |
| skladista | `dp_warehouses` | CPT `fc_warehouse` + tabela | 200 |
| ptt | `dp_postal` (≈640.000) | `fc_postal_codes` | 10.000 |

- Ponovljivo bez duplikata: `legacy_id` (firme, oglasi), `fc_legacy_user_id` (korisnici). Stanje: opcija `fc_uvoz_stanje`.
- Tip firme: 1, 3, 6, 7 → prevoznik; 2, 4, 5 → nalogodavac. Obrisane firme i administratori starog sistema se ne prenose.
- Šifarnici se mapiraju preko `legacy_id` (početni podaci teme imaju ID-eve starog sajta).
- Država kod stanica nije postojala – uzima se država glavnog utovara/istovara.
- **Poništavanje:** dugme „Poništi migraciju” / `wp fc ponisti-migraciju` – briše prenete oglase i firme i korisnike
  koje je napravila migracija (meta `fc_created_by_migration`); postojeći korisnici ostaju.

## 2. Test podaci (CSV / JSON)

Berza → Uvoz → tip + fajl + oznaka, ili `wp fc uvoz podaci.csv --tip=load --oznaka=test1`.
Brisanje po oznaci: dugme u tabeli oznaka ili `wp fc obrisi-uvoz test1`.

CSV: prvi red su nazivi kolona, separator `;` ili `,` (prepoznaje se sam). Kolone su polja formi:

| Tip | Obavezno | Ostalo |
|---|---|---|
| `load` | from_country, from_city, from_date, to_country, to_city | from_zip, from_date_to, to_zip, to_date, weight_t, length_m, height_m, volume_m3, pallets, price, currency, description, contact_pref, vehicle_types, trailer_types |
| `truck` | from_country, from_city, date_from, vehicle_type_id | to_country, to_city, date_to, trailer_type_id, weight_t, length_m, height_m, description |
| `warehouse` | country, city, date_from, warehouse_type_id | zip, address, size_m2, price, currency, description |
| `service` | service_type_id, headline, country, city | zip, area, price, currency, description |
| `company` | name | type, tax_id, city, country, email, phone, subscription_until |

- `firma_pib` – PIB firme kojoj oglas pripada (prazno = prva firma u bazi).
- Šifarnici mogu i po nazivu: `vehicle_types` = `Šleper|Prikoličar`, `vehicle_type_id` = `Šleper`.

```
from_country;from_city;from_date;to_country;to_city;weight_t;vehicle_types
RS;Beograd;2026-12-20;DE;Berlin;24;Šleper
```

## 3. Demo podaci

Berza → Uvoz → „Napravi demo podatke” ili `wp fc demo --loads=60` (`--purge` briše). 7 firmi u svim stanjima
pretplate (lozinka `Demo12345!`): demo-shipper, demo-carrier (+ demo-dispecer), demo-driver, demo-grace,
demo-expired, demo-blocked, demo-vip @example.com + utovari, kamioni, skladišta, usluge, vozila,
istaknuti oglasi, prijave i jedan preuzet oglas.
