# Spisak meta polja

> Generisano iz koda (definicije u `cpt/`, `poslovi/inc/cpt-posao.php`, `inc/korisnik-meta.php`). Posle izmene spiska polja ponovo generišite ovaj fajl ili ga dopunite ručno.

Sva polja su registrovana standardno (`register_post_meta` / `register_meta`), vide se i menjaju u WP adminu u meta box-ovima, a izgled im je u `assets/css/backend-meta.css` (admin) i `assets/css/frontend-meta.css` (sajt). Prefiks `_fc_` sakriva polja iz opšteg okvira „Custom Fields” (meta box-ovi teme ih prikazuju pregledno).

Taksonomije (šifarnici): `fc_tip_vozila`, `fc_nadogradnja` (utovar, kamion, vozilo), `fc_tip_skladista` (skladište), `fc_tip_usluge` (usluga) – term meta `fc_naziv_en`, `fc_legacy_id`, `fc_redosled`.
Baza znanja (`fc_kb`): `_fc_kb_kljucevi`, `_fc_kb_ukratko`, taksonomije `fc_kb_kategorija`, `fc_kb_uloga`, `fc_kb_oznaka`.

## Firma – `fc_firma`

Definicija: `cpt/firma.php → fc_firma_polja()`

| Meta ključ | Naziv | Tip | Grupa u meta box-u |
|---|---|---|---|
| `_fc_type` | Tip naloga | izbor: `shipper`, `carrier`, `driver` | Podaci firme |
| `_fc_tax_id` | PIB | tekst | Podaci firme |
| `_fc_reg_number` | Matični broj | tekst | Podaci firme |
| `_fc_address` | Adresa | tekst | Podaci firme |
| `_fc_city` | Grad | tekst | Podaci firme |
| `_fc_zip` | Poštanski broj | tekst | Podaci firme |
| `_fc_country` | Država | izbor | Podaci firme |
| `_fc_phone` | Telefon | tekst | Podaci firme |
| `_fc_email` | Email | email | Podaci firme |
| `_fc_website` | Web sajt | URL | Podaci firme |
| `_fc_subscription_until` | Pretplata do | datum | Pretplata i status |
| `_fc_auto_renew` | Automatska obnova pretplate | da/ne | Pretplata i status |
| `_fc_auto_renew_changed` | Obnova promenjena | tehničko (ne prikazuje se) |  |
| `_fc_verified` | Proverena firma | da/ne | Pretplata i status |
| `_fc_blocked` | Blokirana (bez pristupa berzi) | da/ne | Pretplata i status |
| `_fc_promo_hours` | Promo oglasa – sati | broj | Pravila za firmu |
| `_fc_promo_auto` | Automatski promo novih oglasa | izbor: `-1`, `1`, `0` | Pravila za firmu |
| `_fc_can_claim` | Ekskluzivno preuzimanje oglasa | izbor: `-1`, `1`, `0` | Pravila za firmu |
| `_fc_import_approved` | Odobren JSON uvoz (cron) | da/ne | JSON uvoz |
| `_fc_external_id` | ID firme u izvoru | tekst | JSON uvoz |
| `_fc_wa_package` | WhatsApp paket | tekst | WhatsApp obaveštenja |
| `_fc_wa_phone` | WhatsApp telefon | tekst | WhatsApp obaveštenja |
| `_fc_wa_paid_until` | WhatsApp plaćeno do | datum | WhatsApp obaveštenja |
| `_fc_wa_active` | WhatsApp aktivan | da/ne | WhatsApp obaveštenja |
| `_fc_wa_filters` | WhatsApp filteri (JSON) | tehničko (ne prikazuje se) |  |
| `_fc_wa_last_sent` | WhatsApp poslednje slanje | tehničko (ne prikazuje se) |  |
| `_fc_wa_last_post` | WhatsApp poslednji oglas | tehničko (ne prikazuje se) |  |
| `_fc_legacy_id` | ID na starom sajtu | tehničko (ne prikazuje se) |  |
| `_fc_import_tag` | Oznaka uvoza | tehničko (ne prikazuje se) |  |

## Utovar – `fc_load`

Definicija: `cpt/utovar.php → fc_utovar_polja() + zajednička polja`

| Meta ključ | Naziv | Tip | Grupa u meta box-u |
|---|---|---|---|
| `_fc_from_country` | Država | izbor | Utovar |
| `_fc_from_city` | Grad | tekst | Utovar |
| `_fc_from_zip` | Poštanski broj | tekst | Utovar |
| `_fc_from_address` | Adresa (ulica i broj) | tekst | Utovar |
| `_fc_from_date` | Datum od | datum | Utovar |
| `_fc_from_date_to` | Datum do | datum | Utovar |
| `_fc_from_lat` | Geografska širina | tekst | Utovar |
| `_fc_from_lng` | Geografska dužina | tekst | Utovar |
| `_fc_to_country` | Država | izbor | Istovar |
| `_fc_to_city` | Grad | tekst | Istovar |
| `_fc_to_zip` | Poštanski broj | tekst | Istovar |
| `_fc_to_address` | Adresa (ulica i broj) | tekst | Istovar |
| `_fc_to_date` | Datum od | datum | Istovar |
| `_fc_to_date_to` | Datum do | datum | Istovar |
| `_fc_to_lat` | Geografska širina | tekst | Istovar |
| `_fc_to_lng` | Geografska dužina | tekst | Istovar |
| `_fc_weight_t` | Težina (t) | broj | Teret i cena |
| `_fc_length_m` | Dužina / LDM (m) | broj | Teret i cena |
| `_fc_height_m` | Visina (m) | broj | Teret i cena |
| `_fc_volume_m3` | Zapremina (m³) | broj | Teret i cena |
| `_fc_pallets` | Broj paleta | broj | Teret i cena |
| `_fc_price` | Cena (0 = po dogovoru) | broj | Teret i cena |
| `_fc_currency` | Valuta | izbor: `EUR`, `RSD`, `BAM`, `USD` | Teret i cena |
| `_fc_distance_km` | Kilometraža | broj | Teret i cena |
| `_fc_active_until` | Aktivan do | datum | Teret i cena |
| `_fc_stops` | Dodatna mesta | tehničko (ne prikazuje se) |  |
| `_fc_code` | Šifra oglasa | tekst | Oglas |
| `_fc_company_id` | Firma (ID) | broj | Oglas |
| `_fc_contact_pref` | Način kontakta | izbor: `0`, `1`, `2` | Oglas |
| `_fc_allow_claim` | Dozvoli ekskluzivno preuzimanje | da/ne | Oglas |
| `_fc_views` | Broj pregleda | broj | Status |
| `_fc_promo_until` | Istaknut do (Unix vreme) | broj | Status |
| `_fc_claim_company` | Dodeljen firmi (ID) | broj | Status |
| `_fc_claim_type` | Način dodele | izbor: ``, `claim`, `accepted`, `offer` | Status |
| `_fc_claim_at` | Dodeljen | tekst | Status |
| `_fc_source` | Izvor | tekst | Uvoz |
| `_fc_external_id` | ID u izvoru | tekst | Uvoz |
| `_fc_legacy_id` | ID na starom sajtu | tehničko (ne prikazuje se) |  |
| `_fc_import_tag` | Oznaka uvoza | tehničko (ne prikazuje se) |  |

## Slobodan kamion – `fc_truck`

Definicija: `cpt/kamion.php → fc_kamion_polja() + zajednička polja`

| Meta ključ | Naziv | Tip | Grupa u meta box-u |
|---|---|---|---|
| `_fc_vehicle_id` | Vozilo iz voznog parka (ID) | broj | Kapacitet |
| `_fc_from_country` | Država (gde je kamion) | izbor | Gde i kada |
| `_fc_from_city` | Grad | tekst | Gde i kada |
| `_fc_from_zip` | Poštanski broj | tekst | Gde i kada |
| `_fc_to_country` | Željena država odredišta | izbor | Gde i kada |
| `_fc_to_city` | Željeni grad odredišta | tekst | Gde i kada |
| `_fc_to_zip` | Poštanski broj odredišta | tekst | Gde i kada |
| `_fc_date_from` | Slobodan od | datum | Gde i kada |
| `_fc_date_to` | Slobodan do | datum | Gde i kada |
| `_fc_active_until` | Aktivan do | datum | Gde i kada |
| `_fc_distance_km` | Kilometraža | broj | Gde i kada |
| `_fc_weight_t` | Nosivost (t) | broj | Kapacitet |
| `_fc_length_m` | Dužina (m) | broj | Kapacitet |
| `_fc_height_m` | Visina (m) | broj | Kapacitet |
| `_fc_code` | Šifra oglasa | tekst | Oglas |
| `_fc_company_id` | Firma (ID) | broj | Oglas |
| `_fc_contact_pref` | Način kontakta | izbor: `0`, `1`, `2` | Oglas |
| `_fc_allow_claim` | Dozvoli ekskluzivno preuzimanje | da/ne | Oglas |
| `_fc_views` | Broj pregleda | broj | Status |
| `_fc_promo_until` | Istaknut do (Unix vreme) | broj | Status |
| `_fc_claim_company` | Dodeljen firmi (ID) | broj | Status |
| `_fc_claim_type` | Način dodele | izbor: ``, `claim`, `accepted`, `offer` | Status |
| `_fc_claim_at` | Dodeljen | tekst | Status |
| `_fc_source` | Izvor | tekst | Uvoz |
| `_fc_external_id` | ID u izvoru | tekst | Uvoz |
| `_fc_legacy_id` | ID na starom sajtu | tehničko (ne prikazuje se) |  |
| `_fc_import_tag` | Oznaka uvoza | tehničko (ne prikazuje se) |  |

## Skladište – `fc_warehouse`

Definicija: `cpt/skladiste.php → fc_skladiste_polja() + zajednička polja`

| Meta ključ | Naziv | Tip | Grupa u meta box-u |
|---|---|---|---|
| `_fc_country` | Država | izbor | Skladište |
| `_fc_city` | Grad | tekst | Skladište |
| `_fc_zip` | Poštanski broj | tekst | Skladište |
| `_fc_address` | Adresa | tekst | Skladište |
| `_fc_size_m2` | Površina (m²) | broj | Skladište |
| `_fc_date_from` | Slobodno od | datum | Skladište |
| `_fc_price` | Cena (0 = po dogovoru) | broj | Skladište |
| `_fc_currency` | Valuta | izbor: `EUR`, `RSD`, `BAM`, `USD` | Skladište |
| `_fc_code` | Šifra oglasa | tekst | Oglas |
| `_fc_company_id` | Firma (ID) | broj | Oglas |
| `_fc_contact_pref` | Način kontakta | izbor: `0`, `1`, `2` | Oglas |
| `_fc_allow_claim` | Dozvoli ekskluzivno preuzimanje | da/ne | Oglas |
| `_fc_views` | Broj pregleda | broj | Status |
| `_fc_promo_until` | Istaknut do (Unix vreme) | broj | Status |
| `_fc_claim_company` | Dodeljen firmi (ID) | broj | Status |
| `_fc_claim_type` | Način dodele | izbor: ``, `claim`, `accepted`, `offer` | Status |
| `_fc_claim_at` | Dodeljen | tekst | Status |
| `_fc_source` | Izvor | tekst | Uvoz |
| `_fc_external_id` | ID u izvoru | tekst | Uvoz |
| `_fc_legacy_id` | ID na starom sajtu | tehničko (ne prikazuje se) |  |
| `_fc_import_tag` | Oznaka uvoza | tehničko (ne prikazuje se) |  |

## Usluga – `fc_service`

Definicija: `cpt/usluga.php → fc_usluga_polja() + zajednička polja`

| Meta ključ | Naziv | Tip | Grupa u meta box-u |
|---|---|---|---|
| `_fc_headline` | Naslov u listi usluga | tekst | Usluga |
| `_fc_country` | Država | izbor | Usluga |
| `_fc_city` | Grad | tekst | Usluga |
| `_fc_zip` | Poštanski broj | tekst | Usluga |
| `_fc_area` | Područje rada | tekst | Usluga |
| `_fc_price` | Cena (0 = po dogovoru) | broj | Usluga |
| `_fc_currency` | Valuta | izbor: `EUR`, `RSD`, `BAM`, `USD` | Usluga |
| `_fc_code` | Šifra oglasa | tekst | Oglas |
| `_fc_company_id` | Firma (ID) | broj | Oglas |
| `_fc_contact_pref` | Način kontakta | izbor: `0`, `1`, `2` | Oglas |
| `_fc_allow_claim` | Dozvoli ekskluzivno preuzimanje | da/ne | Oglas |
| `_fc_views` | Broj pregleda | broj | Status |
| `_fc_promo_until` | Istaknut do (Unix vreme) | broj | Status |
| `_fc_claim_company` | Dodeljen firmi (ID) | broj | Status |
| `_fc_claim_type` | Način dodele | izbor: ``, `claim`, `accepted`, `offer` | Status |
| `_fc_claim_at` | Dodeljen | tekst | Status |
| `_fc_source` | Izvor | tekst | Uvoz |
| `_fc_external_id` | ID u izvoru | tekst | Uvoz |
| `_fc_legacy_id` | ID na starom sajtu | tehničko (ne prikazuje se) |  |
| `_fc_import_tag` | Oznaka uvoza | tehničko (ne prikazuje se) |  |

## Vozilo – `fc_vozilo`

Definicija: `cpt/vozilo.php → fc_vozilo_polja()`

| Meta ključ | Naziv | Tip | Grupa u meta box-u |
|---|---|---|---|
| `_fc_company_id` | Firma (ID) | broj | Vozilo |
| `_fc_plate` | Registracija | tekst | Vozilo |
| `_fc_capacity_t` | Nosivost (t) | broj | Kapacitet |
| `_fc_length_m` | Dužina (m) | broj | Kapacitet |
| `_fc_height_m` | Visina (m) | broj | Kapacitet |
| `_fc_volume_m3` | Zapremina (m³) | broj | Kapacitet |
| `_fc_pallets` | Broj paleta | broj | Kapacitet |
| `_fc_adr` | ADR | da/ne | Kapacitet |
| `_fc_notes` | Napomena | duži tekst | Kapacitet |

## Prijava – `fc_prijava`

Definicija: `cpt/prijava.php → fc_prijava_polja()`

| Meta ključ | Naziv | Tip | Grupa u meta box-u |
|---|---|---|---|
| `_fc_kind` | Vrsta oglasa | tekst |  |
| `_fc_owner_company_id` | Firma oglašivača (ID) | broj |  |
| `_fc_company_id` | Firma koja se prijavila (ID) | broj |  |
| `_fc_type` | Vrsta prijave | izbor: `apply`, `claim` |  |
| `_fc_price` | Ponuđena cena | broj |  |
| `_fc_currency` | Valuta | izbor: `EUR`, `RSD`, `BAM`, `USD` |  |
| `_fc_status` | Status | izbor: `pending`, `accepted`, `rejected`, `withdrawn` |  |

## Posao – `fc_posao`

Definicija: `poslovi/inc/cpt-posao.php → fc_posao_polja()`

| Meta ključ | Naziv | Tip | Grupa u meta box-u |
|---|---|---|---|
| `_fc_kind` | Vrsta oglasa | tekst | Posao |
| `_fc_status` | Status | izbor: `offered`, `declined`, `withdrawn`, `reserved`, `ordered`, `confirmed`, `completed`, `cancelled` | Posao |
| `_fc_origin` | Nastao iz | izbor: `application`, `claim`, `offer` | Posao |
| `_fc_shipper_company_id` | Nalogodavac (ID firme) | broj | Posao |
| `_fc_carrier_company_id` | Prevoznik (ID firme) | broj | Posao |
| `_fc_owner_company_id` | Firma oglašivača (ID) | broj | Posao |
| `_fc_application_id` | Prijava (ID) | broj | Posao |
| `_fc_price` | Cena | broj | Posao |
| `_fc_currency` | Valuta | izbor: `EUR`, `RSD`, `BAM`, `USD` | Posao |
| `_fc_order_no` | Broj naloga | tekst | Dokumenti i tok |
| `_fc_order_at` | Nalog poslat | tekst | Dokumenti i tok |
| `_fc_order_user_id` | Nalog poslao (korisnik) | broj | Dokumenti i tok |
| `_fc_confirmed_at` | Potvrda poslata | tekst | Dokumenti i tok |
| `_fc_confirm_user_id` | Potvrdu poslao (korisnik) | broj | Dokumenti i tok |
| `_fc_completed_at` | Realizovano | tekst | Dokumenti i tok |
| `_fc_cancelled_at` | Otkazano | tekst | Dokumenti i tok |
| `_fc_cancelled_by` | Otkazala firma (ID) | broj | Dokumenti i tok |
| `_fc_cancel_reason` | Razlog otkazivanja | tekst | Dokumenti i tok |
| `_fc_import_tag` | Oznaka (demo) | tehničko (ne prikazuje se) |  |

## Posao – nalog za prevoz i potvrda

Definicija: `poslovi/inc/cpt-posao.php → fc_posao_dokument_polja() (iz poslovi/inc/dokumenti.php)`

| Meta ključ | Naziv | Tip | Grupa u meta box-u |
|---|---|---|---|
| `_fc_nalog_utovar_adresa` | Mesto i adresa utovara | tekst | Nalog za prevoz |
| `_fc_nalog_utovar_datum` | Datum utovara | tekst | Nalog za prevoz |
| `_fc_nalog_utovar_vreme` | Vreme utovara (od–do) | tekst | Nalog za prevoz |
| `_fc_nalog_utovar_kontakt` | Kontakt na utovaru (ime, telefon) | tekst | Nalog za prevoz |
| `_fc_nalog_istovar_adresa` | Mesto i adresa istovara | tekst | Nalog za prevoz |
| `_fc_nalog_istovar_datum` | Datum istovara | tekst | Nalog za prevoz |
| `_fc_nalog_istovar_vreme` | Vreme istovara (od–do) | tekst | Nalog za prevoz |
| `_fc_nalog_istovar_kontakt` | Kontakt na istovaru (ime, telefon) | tekst | Nalog za prevoz |
| `_fc_nalog_roba` | Roba (opis, pakovanje) | duži tekst | Nalog za prevoz |
| `_fc_nalog_tezina` | Težina (t) | tekst | Nalog za prevoz |
| `_fc_nalog_ldm` | Dužina / LDM (m) | tekst | Nalog za prevoz |
| `_fc_nalog_palete` | Broj paleta | tekst | Nalog za prevoz |
| `_fc_nalog_vozilo` | Traženo vozilo / nadgradnja | tekst | Nalog za prevoz |
| `_fc_nalog_cena` | Cena prevoza | tekst | Nalog za prevoz |
| `_fc_nalog_valuta` | Valuta | izbor: `EUR`, `RSD`, `BAM`, `USD` | Nalog za prevoz |
| `_fc_nalog_rok_placanja` | Rok plaćanja (dana od prijema dokumenata) | tekst | Nalog za prevoz |
| `_fc_nalog_carina` | Carinjenje (izvozno / uvozno mesto) | tekst | Nalog za prevoz |
| `_fc_nalog_dokumenta` | Potrebna dokumenta (CMR, faktura, sertifikati…) | tekst | Nalog za prevoz |
| `_fc_nalog_napomena` | Posebni uslovi i napomena | duži tekst | Nalog za prevoz |
| `_fc_potvrda_kamion` | Registracija kamiona | tekst | Potvrda prevoza |
| `_fc_potvrda_prikolica` | Registracija prikolice | tekst | Potvrda prevoza |
| `_fc_potvrda_vozac` | Ime i prezime vozača | tekst | Potvrda prevoza |
| `_fc_potvrda_telefon` | Telefon vozača | tekst | Potvrda prevoza |
| `_fc_potvrda_dolazak` | Planirani dolazak na utovar (datum i vreme) | tekst | Potvrda prevoza |
| `_fc_potvrda_napomena` | Napomena prevoznika | duži tekst | Potvrda prevoza |
| `_fc_potvrda_prihvatam` | Prihvatam uslove iz naloga za prevoz | da/ne | Potvrda prevoza |

## Korisnik (user meta)

Definicija: `inc/korisnik-meta.php → fc_korisnik_polja()`

| Meta ključ | Naziv | Tip | Grupa u meta box-u |
|---|---|---|---|
| `_fc_firma_id` | Firma (ID) | broj |  |
| `_fc_uloga` | Uloga u firmi | izbor: `owner`, `manager`, `employee` |  |
| `_fc_telefon` | Telefon | tekst |  |
| `_fc_pozicija` | Pozicija | tekst |  |
| `_fc_aktivacija` | Ključ za aktivaciju (prazno = aktiviran) | tekst |  |
| `_fc_prati` | Praćene firme (više redova, jedan po firmi) | broj |  |

