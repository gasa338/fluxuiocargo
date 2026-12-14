# Changelog

## 1.0.0 – 14.12.2026

Prva verzija – stari PHP sajt (`/inc`, `index.php?page=...`) prepakovan u WordPress temu.

**Preuzeto sa starog sajta**
- Utovari sa dodatnim utovarima/istovarima, više tipova vozila i nadgradnji po teretu, filteri
  (države, gradovi, tip vozila, nadgradnja, dužina, težina).
- Tovarni prostor (slobodni kamioni) i skladišta.
- Firme sa više korisnika (admin firme + zaposleni), probni period 15 dana, licenca/pretplata.
- Šifarnici (5 tipova vozila, 21 nadgradnja, 7 tipova skladišta) sa ID-evima stare baze.
- Brojač pregleda, kilometraža preko Google-a, mapa rute, administracija firmi i licenci.

**Novo**
- Tri tipa naloga: nalogodavac/špediter, transportna firma, vozač sa kamionom (+ vozni park).
- Naplata isključivo online preko WooCommerce-a, 1 mesec po uplati, 2 gratis dana, automatski podsetnici mejlom.
- Aktivacija naloga mejlom, lozinke se više ne šalju mejlom, WordPress hash lozinki.
- Izmena oglasa, meko brisanje, oglas kao posebna strana sa linkom.
- Opcije teme, admin meni „Berza”, Yoast i CF7 integracija, Tailwind dizajn, mobilni prikaz.

**Bezbednost u odnosu na stari sajt**
- Svi upiti preko `$wpdb->prepare()` (stari kod je bio ranjiv na SQL injection u skoro svim upitima).
- Nonce na svim formama, provera vlasništva pri izmeni/brisanju (stari sajt je dozvoljavao brisanje tuđih oglasa).
- Google API ključevi više nisu u kodu nego u opcijama.
