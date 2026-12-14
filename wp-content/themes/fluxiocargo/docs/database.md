# Baza podataka

Velike i specifične tabele berze su **odvojene od WordPress tabela** (prefiks `wp_fc_`).
WordPress tabele se koriste samo za ono za šta su namenjene: korisnici (`wp_users`), stranice, opcije,
WooCommerce porudžbine.

Šema: `inc/database/schema.php` (funkcija `fc_db_install()`, preko WordPress `dbDelta`).

## Izmena strukture

1. Izmeniti `CREATE TABLE` u `schema.php` (nova kolona = novi red).
2. Povećati `FC_DB_VERSION` u `functions.php`.
3. Pri sledećem otvaranju admina `dbDelta` dodaje kolone/indekse. Postojeći podaci ostaju.

> dbDelta pravila: svaka kolona u svom redu, `PRIMARY KEY  (id)` sa **dva** razmaka, `KEY` umesto `INDEX`.

## Tabele

### `fc_companies` – firme (i vozači-preduzetnici)
| kolona | opis |
|---|---|
| `id` | ID firme |
| `owner_user_id` | WP korisnik koji je registrovao firmu (administrator firme) |
| `type` | `shipper` / `carrier` / `driver` (vidi `fc_company_types()`) |
| `name`, `tax_id` (PIB), `reg_number` (MB) | podaci firme |
| `address`, `city`, `zip`, `country` (ISO2) | adresa |
| `phone`, `email`, `website`, `description` | kontakt; `email` prima obaveštenja o pretplati |
| `verified` | firmu je proverio administrator (prikazuje se oznaka „Proverena”) |
| `blocked` | zabrana pristupa bez obzira na pretplatu |
| `subscription_until` | **poslednji dan važenja pretplate** |
| `legacy_id` | ID iz stare baze (`dp_companies`) |

### `fc_members` – veza WP korisnik ↔ firma + dodatni podaci o korisniku
| kolona | opis |
|---|---|
| `user_id` (PK) | WP korisnik |
| `company_id` | firma |
| `member_role` | `owner` (upravlja korisnicima i plaća) ili `employee` |
| `phone`, `position` | telefon i pozicija (npr. dispečer) |
| `activation_key` | ključ iz mejla za aktivaciju; prazno = aktiviran |

### `fc_vehicles` – vozni park
`company_id`, `plate`, `vehicle_type_id`, `trailer_type_id` (→ `fc_lookups`), `capacity_t`, `length_m`,
`height_m`, `volume_m3`, `pallets`, `adr`, `notes`, `active`.

### `fc_loads` – utovari
| kolona | opis |
|---|---|
| `code` | javna šifra oglasa (npr. `KX7QA2`) |
| `company_id`, `user_id` | ko je objavio |
| `from_country/city/zip`, `from_date`, `from_date_to` | mesto i period utovara |
| `to_country/city/zip`, `to_date`, `to_date_to` | mesto i period istovara |
| `distance_km` | Google Distance Matrix (ako postoji ključ) |
| `weight_t`, `length_m` (LDM), `height_m`, `volume_m3`, `pallets` | teret |
| `price`, `currency` | 0 = po dogovoru |
| `contact_pref` | 0 telefon ili email, 1 samo telefon, 2 samo email |
| `status` | `active` / `deleted` (brisanje je „meko”) |
| `views` | broj pregleda detalja (ne računa firmu koja je objavila) |

Indeksi: `(status, from_date)`, `from_country`, `to_country`, `company_id`, `code`.

### `fc_load_stops` – dodatna mesta utovara/istovara
`load_id`, `stop_type` (`pickup`/`delivery`), `country`, `city`, `zip`, `date_from`, `date_to`, `sort`.
Maksimalan broj: opcija „Max. dodatnih utovara/istovara” × 2.

### `fc_load_requirements` – traženi tipovi vozila i nadgradnje (više vrednosti po teretu)
`load_id`, `kind` (`vehicle`/`trailer`), `lookup_id` → `fc_lookups.id`. PK je sva tri polja.

### `fc_trucks` – slobodni kamioni
Kao `fc_loads`, ali jedan tip vozila i jedna nadgradnja (`vehicle_type_id`, `trailer_type_id`),
period `date_from`–`date_to`, pravac (`to_*`) je opcion, `vehicle_id` = vozilo iz voznog parka.

### `fc_warehouses` – skladišta
`warehouse_type_id`, `country`, `city`, `zip`, `address`, `size_m2`, `price`, `currency`, `date_from`, `description`.

### `fc_lookups` – šifarnici
`group_key` (`vehicle_type`, `trailer_type`, `warehouse_type`), `name` (sr), `name_en`, `sort`, `active`, `legacy_id`.
Uređivanje: **Berza > Šifarnici**.

### `fc_postal_codes` – poštanski brojevi
`country`, `code`, `city`. Popunjava se migracijom iz `dp_postal`. Koristi se za automatsko upisivanje PTT
kada nema Google ključa (AJAX `fc_zip_lookup`).

### `fc_payments` – istorija uplata
`company_id`, `user_id`, `order_id` (WooCommerce), `source` (`woocommerce`/`manual`), `months`, `amount`,
`currency`, `period_from`, `period_to`, `note`.

### `fc_email_log` – poslati podsetnici
`company_id`, `email_type` (`reminder_7`, `reminder_0`, `grace_1`, `expired` …), `ref_date` (datum isteka na
koji se mejl odnosi). `UNIQUE (company_id, email_type, ref_date)` garantuje da se isti mejl ne pošalje dvaput.

## Države

Nisu u bazi – statična lista u `inc/data/countries.php` (`fc_countries()`), u tabelama se čuva ISO2 kod.
