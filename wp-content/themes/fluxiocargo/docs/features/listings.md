# Oglasi: utovari, slobodni kamioni, skladišta

Fajlovi: `inc/listings/*.php`, šabloni `template-parts/listings/`, stranice `page-templates/tpl-loads.php`,
`tpl-trucks.php`, `tpl-warehouses.php`.

## Vrste oglasa (`fc_listing_kinds()`)

| kind | tabela | stranica | čuvanje | pretraga | filteri iz URL-a |
|---|---|---|---|---|---|
| `load` | `fc_loads` (+ `fc_load_stops`, `fc_load_requirements`) | Utovari | `fc_save_load()` | `fc_query_loads()` | `fc_load_filters_from_request()` |
| `truck` | `fc_trucks` | Slobodni kamioni | `fc_save_truck()` | `fc_query_trucks()` | `fc_truck_filters_from_request()` |
| `warehouse` | `fc_warehouses` | Skladišta | `fc_save_warehouse()` | `fc_query_warehouses()` | `fc_warehouse_filters_from_request()` |

Zajedničko (`inc/listings/common.php`): `fc_get_listing()`, `fc_delete_listing()` (meko brisanje),
`fc_count_view()`, `fc_listing_contact()`, `fc_sql_in()`, paginacija `?pg=N`.

## Lista (stranica berze)

`template-parts/listings/page.php`:
1. Zaglavlje + dugme „Objavi …” (član sa pristupom → forma, bez pretplate → plaćanje, gost → registracija).
2. Baner o pretplati (ističe za ≤ 7 dana / gratis / istekla).
3. Filteri (GET forma – URL sa filterima može da se sačuva ili pošalje kolegi):
   - **Utovari:** države utovara/istovara (više), gradovi, tip vozila, nadgradnja, težina od–do, dužina od–do, datum, sortiranje.
   - **Kamioni:** država/grad gde je slobodan, pravac, tip vozila, nadgradnja, nosivost, datum.
   - **Skladišta:** država, grad, tip, minimalna površina.
4. Tabela – klik na red otvara **detalje u modalu** (AJAX `fc_listing_detail`); strelica na kraju reda
   otvara detalj kao posebnu stranu `?view=ID` (link za deljenje, noindex).
5. Paginacija (broj po strani: opcija `per_page`).

Lista utovara prikazuje oglase čiji datum utovara (ili kraj perioda utovara) nije stariji od
`loads_days_back` dana (podrazumevano 14 – kao na starom sajtu). Isto za kamione (`trucks_days_back`).

**Performanse:** za stranu sa 30 utovara rade se ukupno 4 upita (broj, lista sa JOIN na firmu, zahtevi, stanice) –
stari sajt je radio 5–10 upita *po redu* i upisivao u bazu pri svakom prikazu.

## Detalji

`listings/detail-{kind}.php` + `listings/contact-box.php`:
- utovar/istovar sa periodom, dodatna mesta, specifikacija, opis, mapa rute (ako postoji Google ključ),
- firma (oznaka „Proverena” ako ju je admin verifikovao) i kontakt osoba,
- dugmad „Pozovi” / „Email” prema izboru oglašivača (samo telefon / samo email / oba),
- vlasnik oglasa vidi „Izmeni”, „Obriši” i broj pregleda.

Pregledi se broje samo kada detalj otvori **druga** firma.

## Objava i izmena

Na „Moj nalog” → tab → `?action=new` ili `?action=edit&id=ID`. Forme: `listings/form-{kind}.php`.
Sve šalju na `admin-post.php?action=fc_save_listing` (`inc/listings/handlers.php`):

1. provera prijave, nonce-a, prava (`fc_user_can_post`) i vlasništva pri izmeni,
2. poziv `fc_save_{kind}()` – čišćenje i validacija svih polja,
3. greška → nazad na formu sa porukom i unetim vrednostima; uspeh → lista „Moji …”.

**Utovar:**
- obavezno: država i grad utovara i istovara, datum utovara,
- period utovara/istovara (od–do), dodatna mesta utovara/istovara (dugme „Dodaj”, max iz opcija),
- više traženih tipova vozila i nadgradnji,
- težina, LDM, visina, zapremina, palete, cena (prazno = po dogovoru), valuta, način kontakta,
- kilometraža se računa automatski (Google Distance Matrix, keš 30 dana).

**Slobodan kamion:** izbor vozila iz voznog parka automatski popunjava tip, nadgradnju i dimenzije.

**Gradovi:** sa Google ključem polje grada ima autocomplete koji popunjava i državu i PTT;
bez ključa PTT se traži u tabeli `fc_postal_codes`.

## Brisanje

`fc_delete_listing_button( $kind, $id )` → `admin-post.php?action=fc_delete_listing`. Oglas dobija
`status = deleted` (ostaje u bazi radi statistike). Administrator briše iz **Berza > Oglasi**.
