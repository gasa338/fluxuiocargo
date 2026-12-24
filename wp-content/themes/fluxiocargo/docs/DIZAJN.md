# Dizajn sistem

## Jedan izvor: `theme.json`

Sav izgled sajta se podešava u **`theme.json`** (ili u Izgled → Editor → Stilovi, što upisuje izmene preko njega):

| Šta | Gde u theme.json |
|---|---|
| Brend boje: primarna `#4262FF`, tamna `#050038`, žuta `#FFD02F`, pozadina `#FAFAFA`, bela `#FFFFFF` + pomoćne (svetla plava, svetla žuta, prigušen tekst, ivica, uspeh, greška) | `settings.color.palette` |
| Font **Outfit** (self-hosted, `assets/fonts/outfit/`, latin + latin-ext) | `settings.typography.fontFamilies` |
| Veličine (Sitan … Hero), razmaci (10–80), senke (Meka, Kartica, Podignuta), širine (760 / 1240) | `settings.*` |
| Dugmad (zaobljena, plava → tamna na hover), naslovi, linkovi | `styles.elements` |
| **Stilovi blokova** (biraju se u editoru → Stilovi) | `styles.blocks.{blok}.variations` |

Stilovi blokova (registracija naziva: `inc/blokovi.php`, sav CSS je u theme.json):

| Blok | Stil | Izgled (kao na referencama) |
|---|---|---|
| Pasus | Nadnaslov (oznaka) | svetloplava pilula sa crticom („\| About Us”) |
| Pasus | Uvodni tekst / Veliki broj | prigušen veći tekst / broj statistike |
| Naslov | Istaknuta reč (plava) | **podebljan** deo naslova je plav |
| Dugme | Sa strelicom / Žuto / Outline | krug sa strelicom na kraju / žuto dugme / obrub |
| Grupa | Kartica, Siva kartica, Istaknut citat, Plava statistika, Tamna sekcija, Gornja traka, Zaglavlje – zaobljena traka | kartice usluga, statistike, citat sa plavom ivicom… |
| Slika | Ikonica u krugu / Bela ivica i senka | ikonice usluga / slika preko slike |
| Lista | Čekirana lista | plave kvačice |

## Sekcije (Gutenberg patterns – čisti core blokovi)

`patterns/*.php`, kategorija „Transportna berza – sekcije”, ubacuju se iz editora (+ → Šabloni):
`hero`, `o-nama-brojke`, `usluge`, `najnovije` (dinamički utovari), `zasto-mi`, `za-korisnike`, `vrednosti`,
`cenovnik` (pretplata + WhatsApp paketi iz podešavanja), `poziv`. Zaglavlje i podnožje: `zaglavlje`, `podnozje`
(`parts/header.html`, `parts/footer.html`). Početna (`templates/front-page.html`) je sastavljena od ovih sekcija i
menja se u Izgled → Editor bez kodiranja.

Dinamički delovi (zavise od prijave i prava) su blok **„Transportna berza – ekran”** (`fc/ekran`):
`fc_promo_traka`, `fc_oznaka_pretplate`, `fc_nalog_dugmad`, `fc_najnovije`, `fc_modal`, `fc_poruka`.

## Ekrani aplikacije (Tailwind v4)

`src/tokeni.css` NE definiše boje – čita ih iz theme.json (`--primary: var(--wp--preset--color--primary)` …), pa
promena palete menja i aplikaciju bez build-a. Opcija „Boje” u podešavanjima je uklonjena.

Tailwind utility klase su **van CSS slojeva** (`src/tailwind.css`), da bi pobedile globalne WordPress stilove
elemenata (h1, a) iz theme.json. Komponente `.fc-*` (dugmad su pilule kao u blokovima): `fc-btn`, `fc-btn-outline`,
`fc-btn-accent` (žuto), `fc-card`, `fc-badge`, `fc-nadnaslov`, `fc-input`, `fc-table`, `fc-modal`…

Žuta (`accent`) je samo pozadina (sa tamnim tekstom) – nikad boja teksta na belom (kontrast); za „istovar/uspeh”
koristi se `text-success`.

## Oglasi

`berza/views/kartica.php` – jedan oglas kao **kartica** (mreža) ili **red** (lista jedan ispod drugog); prekidač
Kartice/Lista na listi se pamti (kolačić `fc_prikaz`). Istaknuto: ruta sa zastavicama, datumi utovara (plavo) i
istovara (zeleno), km, težina/LDM, vozilo, cena, broj pregleda. Klik = brzi detalj u modalu, „Detalji” = stranica
oglasa sa **Google mapom** rute (`berza/views/mapa.php`: ugrađena mapa uz API ključ, link „Otvori rutu u Google
mapama” uvek) i karticama najbitnijih podataka.

## Build

```
npm install
npm run build    # assets/css/fluxiocargo.css + assets/css/editor.css
```
