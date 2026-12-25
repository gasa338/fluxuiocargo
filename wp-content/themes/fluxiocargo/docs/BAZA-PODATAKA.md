# Baza podataka

Šema: `inc/baza.php` (`fc_db_install()`, WordPress `dbDelta`). Verzija: `FC_DB_VERSION` u `functions.php`.

## Model oglasa: CPT + meta polja (izvor) + tabela-indeks za pretragu

> v2.0: sva polja oglasa su post meta `_fc_*` (spisak: [META-POLJA.md](META-POLJA.md)); tabele `wp_fc_listing_*` su indeks koji puni `fc_listing_index_sync()`. Firme, prijave, poslovi i vozila su CPT-ovi (`cpt/`), korisnici firme user meta, šifarnici taksonomije.

```
wp_posts (fc_load | fc_truck | fc_warehouse | fc_service)      wp_fc_listing_loads (post_id PK)
  ID ─────────────────────────────────────────────────────────►  code, company_id, from_country, from_city,
  post_title, post_name (URL), post_content (opis),               from_date, active_until, weight_t, length_m,
  post_author, post_status (publish/trash), post_date             price, views, promo_until, claim_*, legacy_id…
                                                                 wp_fc_listing_stops         (više mesta, utovar)
                                                                 wp_fc_listing_requirements  (tipovi vozila/nadgradnje)
```

- **Post** daje: URL oglasa (`/utovar/beograd-rs-munchen-de-kx7qa2/`), naslov, opis, autora, otpad (meko brisanje
  i vraćanje), WordPress admin listu, Yoast i sitemap.
- **Ravna tabela** daje: brzu pretragu – sva polja su kolone sa indeksima (država+datum, važenje, firma, promo).
  Lista od 30 oglasa = 2 upita (broj + ID-evi) + 1 upit po vrsti za redove + 2 za zahteve/mesta.
  Sa `wp_postmeta` bi svaki filter bio poseban JOIN po meta ključu – sporo kod desetina hiljada utovara.
- Sve čitanje/pisanje ide kroz `berza/inc/skladistenje.php` – ostatak koda ne zna gde su polja.

| Funkcija | Šta radi |
|---|---|
| `fc_store_listing( $kind, $clean, $id, $extra )` | upis posta + reda (samo polja koja postoje kao kolone) + zahtevi + mesta |
| `fc_listing_row( $post )` / `fc_listing_rows( $ids )` | objekat sa svim poljima (keš u toku zahteva) |
| `fc_listing_field( $id, $kolona )` / `fc_listing_update( $id, [...] )` | jedna kolona / izmena kolona |
| `fc_listing_increment( $id, 'views' )` | atomsko +1 |
| `fc_listing_claim_lock( $id, $firma )` | atomsko preuzimanje (`UPDATE … WHERE claim_company = 0`) |
| `fc_run_listing_query( $kind, $where, $args )` | pretraga: promo prvi, pa sortiranje, pa najnoviji |
| `fc_mq_in / fc_mq_like / fc_mq_cmp` | delovi WHERE uslova (alias `l` = tabela oglasa) |

Trajno brisanje posta (iz otpada) briše i red, zahteve i mesta (`before_delete_post`).

## Sve tabele (prefiks `wp_fc_`)

| Tabela | Sadržaj |
|---|---|
| `listing_loads` | utovari: mesta i periodi utovara/istovara, `active_until`, kilometraža, težina, LDM, visina, zapremina, palete, cena |
| `listing_trucks` | slobodni kamioni: vozilo iz voznog parka, tip, nadgradnja, gde je slobodan, pravac, period, nosivost |
| `listing_warehouses` | skladišta: tip, lokacija, površina, cena, slobodno od |
| `listing_services` | ostale usluge: tip usluge, naslov, lokacija, područje, cena |
| `listing_stops` | dodatna mesta utovara/istovara (post_id, stop_type, država, grad, PTT, datumi) |
| `listing_requirements` | traženi tipovi vozila / nadgradnje (post_id, kind, lookup_id) |
| `companies` | firme; pretplata (`subscription_until`), pravila po firmi (`promo_hours`, `promo_auto`, `can_claim`) |
| `members` | WP korisnik ↔ firma (owner/employee), telefon, pozicija, aktivacioni ključ |
| `vehicles` | vozni park |
| `applications` | prijave na oglase i ekskluzivna preuzimanja |
| `lookups` | šifarnici: `vehicle_type`, `trailer_type`, `warehouse_type`, `service_type` |
| `postal_codes` | poštanski brojevi |
| `payments` | istorija uplata |
| `email_log` | poslati podsetnici (UNIQUE firma+tip+datum – nema duplih mejlova) |
| `history` | istorija naloga (`inc/istorija.php`) |

Zajedničke kolone svih tabela oglasa: `post_id, code, company_id, contact_pref, views, promo_until, allow_claim,
claim_company, claim_type, claim_at, legacy_id, import_tag`.
`legacy_id` = ID iz stare baze (migracija bez duplikata), `import_tag` = oznaka test/demo uvoza.

## Novo polje oglasa

1. Kolona u `inc/baza.php` (u tabeli vrste) + povećaj `FC_DB_VERSION`.
2. Polje u `fc_save_{vrsta}()` (`berza/inc/*.php`) – upisuje se automatski jer postoji kao kolona.
3. Polje u formi (`berza/views/forma-{vrsta}.php`) i prikazu (`detalj-`, `tabela-`).
4. Pretraga: uslov u `fc_query_{vrste}()` preko `fc_mq_*`.

## Nadogradnja i stare tabele

- v1.0 je imala `wp_fc_loads`, `wp_fc_trucks`, `wp_fc_warehouses`, `wp_fc_load_stops`, `wp_fc_load_requirements`
  (ključ `id`) – više se ne koriste.
- v1.1 je oglase čuvala u `wp_postmeta` (`_fc_*`). Prenos: **Berza → Uvoz → „Oglasi iz postmeta”** (ili
  `wp fc migracija --korak=postmeta`). Dok nije urađeno, admin prikazuje upozorenje sa brojem oglasa.
