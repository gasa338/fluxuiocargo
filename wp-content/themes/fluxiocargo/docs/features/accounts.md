# Nalozi: registracija, aktivacija, prijava, firme, korisnici, vozni park

Fajlovi: `inc/accounts/*.php`, šabloni `template-parts/account/`, `template-parts/dashboard/`.

## Model

```
WP korisnik (wp_users, uloga fc_member)
      │  fc_members (member_role: owner | employee, telefon, pozicija)
      ▼
Firma (fc_companies: tip, PIB, adresa, subscription_until)
      ├─ vozila (fc_vehicles)
      └─ oglasi (fc_loads, fc_trucks, fc_warehouses)
```

- Pretplata je na **firmi** – važi za sve njene korisnike.
- Vozač-preduzetnik je takođe „firma” (tip `driver`) sa jednim korisnikom.
- Vlasnik (`owner`) dodaje/uklanja korisnike, menja podatke firme i plaća. Zaposleni (`employee`) objavljuje i pregleda.

## Registracija (`inc/accounts/registration.php`)

Stranica **Registracija** → `template-parts/account/register-form.php` → `admin-post.php?action=fc_register`.

1. Korisnik bira tip naloga – polja se menjaju bez reload-a (`data-show-for`, `data-required-for` u `app.js`):
   - **Nalogodavac / Transportna firma**: naziv, PIB, adresa obavezni.
   - **Vozač sa kamionom**: naziv radnje i PIB opcioni, **tip vozila obavezan**; kamion se upisuje u vozni park.
   - **Transportna firma** može odmah uneti prvi kamion (opciono).
2. Provere (`fc_validate_registration()`): obavezna polja, email, lozinka ≥ 8, uslovi korišćenja,
   jedinstven email i **jedinstven PIB** (druga osoba iz iste firme se dodaje kroz „Korisnici”).
3. Zaštita od botova: skriveno polje `website_hp` + nonce.
4. Pravi se WP korisnik, firma sa **probnim periodom** (opcija `trial_days`, podrazumevano 15 dana – kao na starom sajtu) i veza sa aktivacionim ključem.
5. Šalju se mejlovi: link za aktivaciju korisniku + obaveštenje administratoru.
6. Kod greške korisnik se vraća na formu sa porukom i **unete vrednosti ostaju** (`fc_redirect_with_input()` / `fc_old()`).

## Aktivacija

Link `/?fc_activate=KLJUČ&u=ID` → briše ključ, **automatski prijavljuje** korisnika, šalje mejl dobrodošlice,
vodi na „Moj nalog”. Dok ključ postoji, prijava vraća „Nalog još nije aktiviran” (filter `authenticate`).

## Prijava / odjava (`inc/accounts/login.php`)

- Stranica **Prijava** koristi `wp_signon()` – rade sve WordPress zaštite i pluginovi za bezbednost.
- Zaboravljena lozinka: standardni WordPress tok.
- Član posle prijave ide na „Moj nalog”; administrator u wp-admin.
- Članovi **ne ulaze u wp-admin** (preusmerenje) i ne vide admin bar.
- Ulogovan korisnik koji otvori Prijavu/Registraciju ide na „Moj nalog”.

## Moj nalog (`page-templates/tpl-dashboard.php`)

Tabovi (`fc_dashboard_tabs()` u `inc/accounts/profile.php`):

| Tab | Šablon | Ko |
|---|---|---|
| Pregled | `dashboard/overview.php` | svi |
| Moji utovari / kamioni / skladišta | `dashboard/listings.php` (+ `?action=new|edit`) | svi |
| Vozni park | `dashboard/vehicles.php` | svi |
| Firma | `dashboard/company.php` | vlasnik menja, ostali vide |
| Korisnici | `dashboard/users.php` | samo vlasnik |
| Profil i lozinka | `dashboard/profile.php` | svi |
| Pretplata | `dashboard/billing.php` | svi |

Akcije (sve `admin-post.php`, sa nonce-om istog imena):
`fc_save_company`, `fc_add_member`, `fc_remove_member`, `fc_save_profile`, `fc_change_password`,
`fc_vehicle_save`, `fc_vehicle_delete`.

**Dodavanje korisnika:** vlasnik unese ime i email → novi korisnik dobija mejl sa WordPress linkom za
postavljanje lozinke (lozinka se nikad ne šalje mejlom – za razliku od starog sajta).

**Tip firme i PIB** menja samo administrator sajta (Berza > Firme), radi kontrole.

## Pristup (`inc/accounts/access.php`)

| Ko | Lista oglasa | Detalji + kontakt | Objava |
|---|---|---|---|
| Gost | da (bez firme; opcija) | ne – poziv na registraciju | ne |
| Član, pretplata aktivna/probna/gratis | da | da | da |
| Član, pretplata istekla ili firma blokirana | da | ne – poziv na plaćanje | ne |
| Administrator | da | da | da |

Sve provere su u jednoj datoteci i svaka ima filter istog imena.
