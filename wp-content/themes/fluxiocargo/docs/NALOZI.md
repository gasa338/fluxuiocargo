# Nalozi: registracija, aktivacija, prijava, firme, korisnici, pristup

Fajlovi: `inc/auth.php`, `inc/firme.php`, `inc/pristup.php`, modul `dashboard/` (`inc/nalog.php`,
`inc/vozni-park.php`), ekrani `views/registracija.php`, `views/prijava.php`, `dashboard/views/*`.

## Model

```
WP korisnik (uloga fc_member) ──user meta _fc_firma_id, _fc_uloga (owner|manager|employee), _fc_telefon…──► Firma (CPT fc_firma)
                                                                                                      ├─ vozila (CPT fc_vozilo)
                                                                                                      └─ oglasi (CPT, company_id u tabeli)
```

- Tipovi naloga: **nalogodavac/špediter** (`shipper`), **transportna firma** (`carrier`), **vozač sa kamionom** (`driver`).
- Pretplata je na firmi – važi za sve njene korisnike. Vlasnik (`owner`) dodaje/uklanja korisnike i menja firmu.

## Registracija → aktivacija → prijava

1. `[fc_registracija]` – tip naloga menja vidljiva polja bez reload-a (`data-show-for`). Vozaču PIB nije obavezan,
   ali tip vozila jeste (kamion ide u vozni park). Provera jedinstvenog emaila i PIB-a, honeypot, nonce;
   posle greške unete vrednosti ostaju (`fc_old()`).
2. Pravi se WP korisnik, firma sa probnim periodom i veza sa aktivacionim ključem; mejl korisniku i administratoru.
3. Link `/?fc_activate=KLJUČ&u=ID` aktivira nalog i prijavljuje korisnika. Dok nije aktiviran – prijava odbijena.
4. `[fc_prijava]` koristi `wp_signon()`; član ide na „Moj nalog”, administrator u wp-admin. Članovi ne vide wp-admin ni admin bar.

## Moj nalog (modul dashboard/)

Svaki tab je posebna stranica (`dashboard/inc/tabovi.php`); okvir (naslov, baner pretplate, bočni meni) se dodaje
automatski oko ekrana. Stranice traže prijavu i nisu indeksirane (osim Cenovnika, koji je i javan).

| Tab | Stranica | Ekran |
|---|---|---|
| Pregled | `/moj-nalog/` | `dashboard/views/pregled.php` |
| Moji utovari / kamioni / skladišta / usluge | `/moji-utovari/` … `/moje-usluge/` | `dashboard/views/oglasi.php` (+ `?action=new|edit&id=`) |
| Prijave | `/prijave/` | `dashboard/views/prijave.php` (primljene i poslate) |
| Vozni park | `/vozni-park/` | `dashboard/views/vozni-park.php` |
| Firma | `/moja-firma/` | `dashboard/views/firma.php` (menja samo vlasnik) |
| Korisnici | `/korisnici/` | `dashboard/views/korisnici.php` (samo vlasnik) |
| Istorija i podaci | `/istorija/` | `dashboard/views/istorija.php` + CSV |
| Profil i lozinka | `/profil/` | `dashboard/views/profil.php` |
| Pretplata | `/cenovnik/` | `pretplata/views/status.php` |

Stari linkovi `moj-nalog/?tab=loads&action=new` se 301 preusmeravaju na `/moji-utovari/?action=new`.

## Pristup (`inc/pristup.php`)

| Ko | Lista | Detalji i kontakt | Objava |
|---|---|---|---|
| Gost | da (bez firme; opcija) | ne – poziv na registraciju | ne |
| Član: probni, aktivna, promo, gratis dani | da | da | da |
| Član: istekla pretplata ili blokirana firma | da | ne – poziv na plaćanje | ne |
| Administrator | da | da | da |
