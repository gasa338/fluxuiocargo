# Modul Admin (meni „Berza”)

Folder `admin/`. Učitava se samo u administraciji (`is_admin()`).

| Stavka menija | Fajl | Šta radi |
|---|---|---|
| Firme | `firme.php` | lista sa pretragom i statusom pretplate, izmena firme, verifikacija, blokada, ručna uplata, korisnici, istorija uplata, „Pokreni podsetnike sada” |
| Promocije i pravila | `promo.php` | generalni promo, isticanje oglasa, prijave, režim preuzimanja + **tabela firmi** sa pravilima po firmi |
| Utovari / Slobodni kamioni / Skladišta / Ostale usluge | `oglasi.php` | WP liste CPT-ova: kolone (šifra, firma, pregledi, promo, prijave), akcije („+X h”, ukloni promo, ponovo otvori), meta box |
| Šifarnici | `sifarnici.php` | tipovi vozila, nadgradnje, skladišta, usluga (naziv sr/en, redosled, aktivno) |
| Uvoz | `uvoz.php` | migracija sa starog sajta, oglasi iz postmeta (v1.1), test CSV/JSON, demo podaci, poništavanje migracije |
| Podešavanja | `inc/opcije.php` | opcije teme (i Izgled → Opcije teme) |

`admin.php` – meni, poruke posle akcija (`?fc_msg=`), `fc_admin_verify()`, paginacija, i obaveštenje dok postoje
oglasi iz v1.1 koji nisu preneti u tabele.
