# Automatski uvoz utovara i slobodnih kamiona iz JSON-a (cron)

> Status: **specifikacija – v1.1 (predlog)**. v1.1: adresa i koordinate mesta (`address`, `lat`, `lng`) za mapu utovara. Baza i administracija su pripremljene (odobrenje firmi, `source` i
> `external_id` na oglasima). Sam uvoznik se pravi kada stigne prvi stvarni JSON – ovaj dokument je dogovor o formatu
> sa izvorom podataka. JSON šema za automatsku proveru: [json-uvoz.schema.json](json-uvoz.schema.json).

## 1. Kako radi

```
izvor (partner / druga berza)          Transportna berza
  JSON fajl na HTTPS adresi   ──cron──►  uvoznik  ──►  samo ODOBRENE firme  ──►  utovari / slobodni kamioni
  (ili fajl na serveru)                     │                                     (isti oglasi kao sa sajta)
                                            └──►  neodobrene firme → lista "Čekaju odobrenje" (Berza → Uvoz)
```

1. Server pokreće uvoz na svakih **15 minuta** (podešava se): `wp fc json-uvoz` (WP-CLI) ili URL sa tajnim ključem.
2. Uvoznik preuzme JSON, proveri format i za svaki oglas pronađe firmu.
3. **Uvoze se samo oglasi firmi koje je administrator odobrio** (Berza → Firme → kolona „JSON uvoz” / izmena firme →
   „Odobri uvoz…”). Ostali se preskaču, a nepoznate firme se beleže u listu „Čekaju odobrenje”, odakle ih administrator
   jednim klikom povezuje sa postojećom firmom ili pravi novu i odobrava.
4. Novi oglas se pravi, postojeći (isti `external_id`) se ažurira, obrisani se sklanjaju (otpad).
5. Uvezeni oglasi su **potpuno isti kao oglasi sa sajta** (lista, kartice, detalj, mapa, prijave, preuzimanje,
   brojač pregleda, WhatsApp obaveštenja), uz oznaku izvora u administraciji.
6. Svako pokretanje upisuje izveštaj: preuzeto / novo / izmenjeno / obrisano / preskočeno (neodobrena firma) / greške.

Unos na sajtu radi paralelno – firma može i sama da objavljuje oglase; uvoz dira samo oglase sa `source = json`.

## 2. Prepoznavanje firme i odobrenje

| Redosled | Polje u JSON-u | Polje u bazi |
|---|---|---|
| 1 | `companies[].external_id` (= `company_external_id` u oglasu) | meta firme `_fc_external_id` |
| 2 | `companies[].tax_id` (PIB, bez razmaka) | meta firme `_fc_tax_id` |

- Firma je prepoznata **i** `import_approved = 1` → oglasi se uvoze, oglas pripada toj firmi (kontakt = vlasnik firme
  ili `contact` iz oglasa).
- Prepoznata, ali nije odobrena → oglasi se preskaču (u izveštaju „neodobrena firma”).
- Nije prepoznata → upis u „Čekaju odobrenje” (naziv, PIB, external_id, broj oglasa); ništa se ne objavljuje.
- Administrator može u svakom trenutku da **ukine** odobrenje: novi oglasi te firme se više ne uvoze, a već uvezeni
  ostaju dok ne isteknu (ili se brišu – izbor u podešavanjima uvoza).
- Uvoz **nikad ne menja** podatke firme na berzi (naziv, kontakt, pretplatu) – `companies` služi samo za prepoznavanje
  i za listu „Čekaju odobrenje”.

## 3. Struktura JSON-a

Kodiranje UTF-8, `Content-Type: application/json`. Jedan dokument po preuzimanju.

```json
{
  "version": "1.0",
  "source": "partner-berza",
  "generated_at": "2026-12-23T08:00:00+01:00",
  "mode": "delta",
  "companies": [ … ],
  "loads": [ … ],
  "trucks": [ … ],
  "deleted": { "loads": [ "L-1001" ], "trucks": [ "T-55" ] }
}
```

| Polje | Tip | Obavezno | Opis |
|---|---|---|---|
| `version` | string | da | verzija formata, sada `"1.0"` |
| `source` | string `[a-z0-9-]{2,20}` | da | ime izvora; zajedno sa `external_id` čini jedinstven ključ oglasa |
| `generated_at` | datetime (ISO 8601) | da | vreme pravljenja fajla; stariji fajl od poslednjeg uvezenog se ignoriše |
| `mode` | `"delta"` \| `"full"` | ne (delta) | `delta` = samo novo/izmenjeno + `deleted`; `full` = kompletno stanje: aktivni oglasi izvora kojih nema u fajlu se brišu |
| `companies` | niz | da | firme koje se pominju u oglasima |
| `loads` | niz | ne | utovari |
| `trucks` | niz | ne | slobodni kamioni |
| `deleted` | objekat | ne | `external_id` oglasa koji se brišu |

### 3.1 `companies[]`

| Polje | Tip | Obavezno | Napomena |
|---|---|---|---|
| `external_id` | string ≤ 64 | da | ID firme u izvoru |
| `name` | string ≤ 190 | da | |
| `tax_id` | string ≤ 30 | preporučeno | PIB – drugi način prepoznavanja |
| `reg_number` | string ≤ 30 | ne | matični broj |
| `type` | `shipper` \| `carrier` \| `driver` | ne | nalogodavac / transportna firma / vozač |
| `country` | ISO 3166-1 alpha-2 | da | npr. `RS` |
| `city`, `address`, `zip` | string | ne | |
| `phone`, `email`, `website` | string | ne | samo za listu „Čekaju odobrenje” |

### 3.2 `loads[]` – utovari

| Polje | Tip | Obavezno | Kolona u bazi |
|---|---|---|---|
| `external_id` | string ≤ 64 | da | `external_id` (+ `source`) |
| `company_external_id` | string | da | → `company_id` (preko odobrene firme) |
| `updated_at` | datetime | da | izmena se primenjuje samo ako je novije od uvezenog |
| `status` | `active` \| `deleted` | ne (active) | `deleted` = brisanje |
| `from.country` | ISO2 | da | `from_country` |
| `from.city` | string ≤ 100 | da | `from_city` |
| `from.zip` | string ≤ 20 | ne | `from_zip` |
| `from.date` | date `YYYY-MM-DD` | da | `from_date` |
| `from.date_to` | date | ne | `from_date_to` (kraj perioda utovara) |
| `to.country` | ISO2 | da | `to_country` |
| `to.city` | string ≤ 100 | da | `to_city` |
| `to.zip` | string ≤ 20 | ne | `to_zip` |
| `to.date` / `to.date_to` | date | ne | `to_date` / `to_date_to`; bez datuma = „po dogovoru” |
| `from.address` / `to.address` | string ≤ 190 | ne (preporučeno) | `from_address` / `to_address` – ulica i broj |
| `from.lat`, `from.lng` / `to.lat`, `to.lng` | broj (WGS84, decimalni stepeni) | ne (preporučeno) | `from_lat`/`from_lng`, `to_lat`/`to_lng` – **mapa utovara**; bez koordinata uvoznik pokušava geokodiranje adrese/grada (Google, keš) |
| `stops[]` | niz | ne | dodatna mesta: `type` (`pickup`\|`delivery`), `country`, `city`, `zip`, `date`, `date_to`, `address`, `lat`, `lng` |
| `cargo.weight_t` | broj (t) | ne | `weight_t` |
| `cargo.length_m` | broj (m, LDM) | ne | `length_m` |
| `cargo.height_m` | broj (m) | ne | `height_m` |
| `cargo.volume_m3` | broj | ne | `volume_m3` |
| `cargo.pallets` | ceo broj | ne | `pallets` |
| `cargo.description` | string ≤ 2000 | ne | opis oglasa |
| `vehicle_types[]` | niz šifara (vidi 4.) | ne | traženi tipovi vozila |
| `trailer_types[]` | niz šifara (vidi 4.) | ne | tražene nadgradnje |
| `price.amount` | broj | ne | `price`; 0 ili bez = „po dogovoru” |
| `price.currency` | `EUR` \| `RSD` \| `BAM` \| `USD` | ne (EUR) | `currency` |
| `distance_km` | ceo broj | ne | ako nije poslato, računa se preko Google-a (ako postoji ključ) |
| `contact.name` / `contact.phone` / `contact.email` | string | ne | kontakt za ovaj oglas; bez = kontakt firme |
| `contact.preference` | `any` \| `phone` \| `email` | ne (any) | `contact_pref` 0/1/2 |

### 3.3 `trucks[]` – slobodni kamioni

| Polje | Tip | Obavezno | Kolona u bazi |
|---|---|---|---|
| `external_id`, `company_external_id`, `updated_at`, `status` | | kao kod utovara | |
| `vehicle_type` | šifra (vidi 4.) | da | `vehicle_type_id` |
| `trailer_type` | šifra | ne | `trailer_type_id` |
| `from.country` / `from.city` / `from.zip` | | country i city da | gde je kamion slobodan |
| `to.country` / `to.city` / `to.zip` | | ne | pravac (prazno = bilo gde) |
| `date_from` | date | da | slobodan od |
| `date_to` | date | ne | slobodan do |
| `capacity.weight_t` / `capacity.length_m` / `capacity.height_m` | broj | ne | `weight_t`, `length_m`, `height_m` |
| `description` | string ≤ 2000 | ne | |
| `contact` | objekat | ne | kao kod utovara |

### 3.4 Pravila za vrednosti

- **Datumi**: `YYYY-MM-DD`; vremena ISO 8601 sa zonom (`2026-12-23T08:00:00+01:00`). Vremenska zona sajta: Europe/Belgrade.
- **Države**: ISO 3166-1 alpha-2, velika slova (`RS`, `DE`, `BA`, `ME`, `MK`, `HR`…).
- **Brojevi**: decimalna tačka (`13.6`), bez jedinica i razmaka.
- **Prazne vrednosti**: polje izostaviti ili `null` (ne `""` za brojeve i datume).
- Oglas sa datumom utovara starijim od 14 dana (opcija berze) se uvozi, ali se ne prikazuje u javnoj listi.
- Neispravan oglas (fale obavezna polja, nepoznata država) se preskače i upisuje u izveštaj – ostatak fajla se uvozi.

## 4. Šifarnici (tip vozila i nadgradnja)

Prihvata se **bilo koja** od vrednosti: `id` berze, `legacy_id` (ID starog sajta) ili naziv (srpski ili engleski,
bez obzira na velika/mala slova). Preporuka: `legacy_id` kao broj ili engleski naziv kao string. Nepoznata vrednost se
zanemaruje (oglas se uvozi bez nje) i navodi se u izveštaju.

**Tip vozila (`vehicle_types`, `vehicle_type`)**

| id | legacy_id | naziv | name_en |
|---|---|---|---|
| 1 | 1 | Vozilo do 3,5t | Vehicle up to 3.5t |
| 2 | 2 | Kamion do 7,5t | Truck up to 7.5t |
| 3 | 3 | Kamion do 12t | Truck up to 12t |
| 4 | 4 | Prikoličar | Truck with trailer |
| 5 | 5 | Šleper | Semi-trailer truck |

**Nadgradnja (`trailer_types`, `trailer_type`)**

| id | legacy_id | naziv | name_en |
|---|---|---|---|
| 6 | 1 | Autopodizač | Forklift |
| 7 | 2 | Autotransporter | Car transporter |
| 8 | 3 | Cerada | Tarpaulin |
| 9 | 4 | Cisterna | Tank |
| 10 | 5 | Coil korito | Coil trough |
| 11 | 6 | Hladnjača | Frigo |
| 12 | 7 | Jumbo | Jumbo |
| 13 | 8 | Kiper | Dump truck |
| 14 | 10 | Kontejner | Container |
| 15 | 11 | Labudica | Low loader |
| 16 | 12 | Mega | Mega |
| 17 | 13 | Otvoren kamion | Open truck |
| 18 | 14 | Platforma | Platform |
| 19 | 15 | Pokretni pod | Walking floor |
| 20 | 17 | Sandučar | Box |
| 21 | 18 | Silos | Silo |
| 22 | 19 | Specijalan kamion | Special truck |
| 23 | 20 | Tautlajner | Tautliner |
| 24 | 21 | Tegljač | Towing truck |
| 25 | 23 | Termo | Thermo |
| 26 | 24 | Tandem | Tandem |

(Šifarnici se uređuju u Berza → Šifarnici; ova tabela važi za trenutnu bazu.)

## 5. Primer

```json
{
  "version": "1.0",
  "source": "partner-berza",
  "generated_at": "2026-12-23T08:00:00+01:00",
  "mode": "delta",
  "companies": [
    { "external_id": "TB-286", "name": "Kontinental Logistik d.o.o.", "tax_id": "101234567", "type": "carrier", "country": "RS", "city": "Beograd" }
  ],
  "loads": [
    {
      "external_id": "L-1001",
      "company_external_id": "TB-286",
      "updated_at": "2026-12-23T07:55:00+01:00",
      "status": "active",
      "from": { "country": "RS", "city": "Beograd", "zip": "11000", "date": "2026-12-27", "date_to": "2026-12-28",
                "address": "Autoput za Zagreb 22", "lat": 44.8125, "lng": 20.4612 },
      "to":   { "country": "DE", "city": "München", "zip": "80331", "date": "2026-12-30", "lat": 48.1374, "lng": 11.5755 },
      "stops": [ { "type": "pickup", "country": "RS", "city": "Novi Sad", "zip": "21000", "date": "2026-12-28" } ],
      "cargo": { "weight_t": 24, "length_m": 13.6, "pallets": 33, "description": "Paletizovana roba, 33 EUR palete" },
      "vehicle_types": [ 5 ],
      "trailer_types": [ "Tarpaulin", "Tautliner" ],
      "price": { "amount": 1450, "currency": "EUR" },
      "contact": { "name": "Marko Petrović", "phone": "+381 64 123 4567", "preference": "any" }
    }
  ],
  "trucks": [
    {
      "external_id": "T-55",
      "company_external_id": "TB-286",
      "updated_at": "2026-12-23T07:50:00+01:00",
      "vehicle_type": 5,
      "trailer_type": "Frigo",
      "from": { "country": "DE", "city": "Hamburg" },
      "to":   { "country": "RS" },
      "date_from": "2026-12-26",
      "date_to": "2026-12-28",
      "capacity": { "weight_t": 24, "length_m": 13.6, "height_m": 2.7 },
      "description": "Slobodan za povratnu turu prema Srbiji."
    }
  ],
  "deleted": { "loads": [ "L-0990" ], "trucks": [] }
}
```

## 6. Cron (server)

Preporuka – WP-CLI, svakih 15 minuta, sa zaključavanjem da se dva pokretanja ne preklope:

```
*/15 * * * * cd /var/www/transportnaberza && flock -n /tmp/fc-json.lock wp fc json-uvoz --quiet >> /var/log/fc-json-uvoz.log 2>&1
```

Ako WP-CLI nije dostupan – URL sa tajnim ključem (ključ se pravi u Berza → Uvoz → JSON):

```
*/15 * * * * curl -fsS "https://transportnaberza.com/wp-admin/admin-post.php?action=fc_json_uvoz&kljuc=TAJNI_KLJUC" > /dev/null
```

Podešavanja (Berza → Uvoz → JSON uvoz):

| Podešavanje | Opis |
|---|---|
| Adresa izvora | HTTPS URL JSON-a (ili putanja do fajla na serveru) |
| Autorizacija | `Authorization: Bearer <token>` ili korisnik/lozinka (Basic) |
| Učestalost | informativno – stvarnu učestalost određuje cron servera |
| Obaveštenja za uvezene oglase | da li novi uvezeni utovari pokreću WhatsApp „odmah” i mejl pratiocima (podrazumevano: da) |
| Ukidanje odobrenja | ostavi uvezene oglase da isteknu / odmah ih ukloni |
| Najveći fajl | podrazumevano 20 MB; veći fajl se odbija |

## 7. Šta se čuva u bazi

| Gde | Šta |
|---|---|
| meta firme `_fc_import_approved` | 1 = administrator je odobrio uvoz za firmu |
| meta firme `_fc_external_id` | ID firme u izvoru (prepoznavanje) |
| `fc_listing_loads.source` / `fc_listing_trucks.source` | `site` (objavljeno na sajtu) ili ime izvora (`json` / `partner-berza`) |
| `…external_id` | ID oglasa u izvoru; (`source`, `external_id`) je jedinstven ključ za izmene i brisanje |
| `fc_listing_loads.from_address/_lat/_lng`, `to_…` | adresa i koordinate (NULL = nepoznato); `fc_listing_stops.address/lat/lng` za dodatna mesta |
| WordPress post | oglas je CPT (`fc_load` / `fc_truck`) kao i oglas sa sajta – URL, SEO, admin lista |

## 8. Otvorena pitanja za izvor podataka

1. Da li izvor može da šalje `mode: "full"` (kompletno stanje) ili samo promene?
2. Da li firme imaju stabilan ID (`external_id`) i PIB?
3. Da li se šalje kontakt osoba po oglasu ili važi kontakt firme?
4. Koliko oglasa dnevno i koliko često se fajl osvežava?
5. Šifre tipova vozila i nadgradnji u izvoru (da napravimo mapu ako se razlikuju od tabele u 4.).
