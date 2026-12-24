# Modul Baza znanja

Folder `baza-znanja/`. Učitava se iz `functions.php`. Uputstva za korisnike berze kao **CPT u WordPress-u**
i mala dugmad **„?”** pored opcija u aplikaciji koja otvaraju kratko uputstvo u popup-u.

| Fajl | Šta radi |
|---|---|
| `baza-znanja.php` | učitavanje, ekrani `fc_kb_arhiva`, `fc_kb_clanak` |
| `inc/registracija.php` | CPT `fc_kb` + taksonomije, meta okvir „Uputstvo u aplikaciji”, kolona ključeva |
| `inc/pomoc.php` | `fc_pomoc( 'kljuc' )`, mapa ključ → članak (transient `fc_kb_mapa`), AJAX `fc_kb_pomoc` |
| `inc/sadrzaj.php` | početni članci → `wp_posts` (`fc_kb_seed()`), pretvaranje teksta u blokove |
| `sadrzaj/clanci.php` | tekst početnih ~30 članaka |
| `views/arhiva.php`, `views/clanak.php` | `/baza-znanja/`, oblasti/uloge/oznake, jedan članak |

Šabloni: `templates/archive-fc_kb.html`, `single-fc_kb.html`, `taxonomy-fc_kb_{kategorija|uloga|oznaka}.html`.

## Struktura

| | URL | Opis |
|---|---|---|
| CPT `fc_kb` | `/baza-znanja/{clanak}/` | Gutenberg, izvod, redosled (Atributi stranice → Redosled) |
| `fc_kb_kategorija` (hijerarhijska) | `/baza-znanja/oblast/{oblast}/` | Prvi koraci, Nalog i firma, Oglasi › Utovari / Slobodni kamioni / Skladišta i usluge, Prijave i poslovi, Pretplata, Obaveštenja, Firme i saradnja, Pravila |
| `fc_kb_uloga` | `/baza-znanja/za/{uloga}/` | nalogodavac, prevoznik, vozač, administrator naloga |
| `fc_kb_oznaka` | `/baza-znanja/oznaka/{oznaka}/` | slobodne oznake (CMR, PDF, GPS…) |
| meta `_fc_kb_kljucevi` | | ključevi „?” (zarezom) |
| meta `_fc_kb_ukratko` | | tekst popup-a (prazno = uvod članka do prvog podnaslova) |

## Dugme „?” u aplikaciji

```php
<h2 class="flex items-center gap-2">Poslovi <?php echo fc_pomoc( 'poslovi' ); ?></h2>
```

Dugme se ispisuje **samo ako postoji objavljen članak** sa tim ključem. Klik → popup (AJAX `fc_kb_pomoc`) sa
kratkim uputstvom i dugmetom **Celo uputstvo**; bez JS-a link vodi direktno na članak.

Ključevi koji se koriste u aplikaciji:

| Ključ | Gde |
|---|---|
| `moj-nalog` | Moj nalog → Pregled |
| `oglasi-load`, `oglasi-truck`, `oglasi-warehouse`, `oglasi-service` | naslov liste Moji utovari / kamioni / skladišta / usluge |
| `objava-utovara` | forma utovara – dodatna mesta |
| `adresa-koordinate` | forma utovara – adresa utovara/istovara |
| `preuzimanje` | forma oglasa – ekskluzivno preuzimanje |
| `vozni-park` | Vozni park, forma kamiona |
| `prikaz-oglasa` | lista oglasa – kartice/lista |
| `prijava` | detalj oglasa – forma prijave |
| `prijave` | Moj nalog → Prijave |
| `poslovi`, `saradnja`, `ponuda-tereta`, `nalog-za-prevoz`, `potvrda-prevoza` | Moj nalog → Poslovi |
| `firma-podaci`, `korisnici-uloge`, `istorija` | Firma, Korisnici, Istorija |
| `pretplata`, `automatska-obnova` | Pretplata |
| `whatsapp-paketi` | Obaveštenja (WhatsApp) |
| `pracenje`, `pregledani-oglasi` | Praćenje, Pregledani oglasi, profil firme |
| `usluge-stranica` | forma usluge koja ima stranicu |

Novo uputstvo: Baza znanja → Dodaj uputstvo → u okviru „Uputstvo u aplikaciji” upišite ključ. Novi ključ u kodu:
`fc_pomoc( 'moj-kljuc' )` + članak sa tim ključem.

## Početni sadržaj

`fc_kb_seed()` se pokreće jednom posle instalacije baze, a ručno: **Baza znanja → Početna uputstva** ili
`wp fc baza-znanja [--prepisi]`. Članke koje je administrator menjao ne gazi (osim „prepiši”).
Format teksta u `sadrzaj/clanci.php`: `## podnaslov`, `- lista`, `1. numerisano`, `> savet`, `**podebljano**`,
`[[kljuc|tekst]]` = link na članak sa tim ključem.
