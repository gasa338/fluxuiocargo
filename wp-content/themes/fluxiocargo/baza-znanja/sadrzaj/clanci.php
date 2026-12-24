<?php
/**
 * POČETNI ČLANCI BAZE ZNANJA (upisuje ih baza-znanja/inc/sadrzaj.php → fc_kb_seed()).
 *
 * Svaki red: [ slug, naslov, oblast, [uloge], [ključevi "?"], izvod, tekst, [oznake] ]
 * Format teksta: ## podnaslov, ### manji podnaslov, "- " lista, "1. " numerisana lista, "> " savet,
 * **podebljano**, [[kljuc|tekst linka]] – link na članak sa tim ključem.
 *
 * Posle izmene ovog fajla: Baza znanja → Početna uputstva → "Upiši" (članci menjani u adminu se ne gaze).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$sve = array( 'nalogodavac', 'prevoznik', 'vozac', 'administrator-naloga' );

return array(

	/* ------------------------------------------------------------------ PRVI KORACI */
	array(
		'kako-funkcionise-berza',
		'Kako funkcioniše Transportna berza',
		'prvi-koraci',
		$sve,
		array( 'berza', 'pocetak' ),
		'Pregled svega što berza nudi: utovari, slobodni kamioni, skladišta, usluge, prijave, poslovi i obaveštenja.',
		<<<'TXT'
Transportna berza je mesto gde se sreću oni koji imaju robu za prevoz i oni koji imaju slobodan kamion. Nalogodavci i špediteri objavljuju **utovare**, transportne firme i vozači objavljuju **slobodne kamione**, a svi zajedno mogu da ponude i **skladišta** i **ostale usluge** (carinjenje, osiguranje, špediciju…).

Berza ne uzima proviziju i ne stoji između vas i partnera. Dogovor je uvek direktan, a aplikacija vam daje alate da ga brzo i uredno završite.

## Šta možete da radite

- pretražujete utovare i kamione po državi, gradu, datumu, vozilu i nadgradnji
- objavljujete sopstvene oglase za par minuta i menjate ih bilo kada
- šaljete prijavu na tuđi oglas (poruka + cena) ili, gde je dozvoljeno, preuzmete oglas jednim klikom
- nudite svoj teret izabranom prevozniku i birate kome ga dajete
- razmenjujete **nalog za prevoz** i **potvrdu prevoza** i tako rezervišete posao
- pratite firme i dobijate mejl kad objave novi oglas
- dobijate nove utovare na WhatsApp (plaćeni paketi)

## Ko koristi berzu

- **Nalogodavci i špediteri** – objavljuju teret i biraju prevoznika.
- **Transportne firme** – traže teret za svoje kamione i objavljuju slobodan prostor.
- **Vozači sa sopstvenim kamionom** – rade kao mala firma: traže ture i povratne utovare.

## Šta vidi gost, a šta član

Gosti vide listu oglasa bez detalja i bez naziva firme. Kontakt, detalji, mapa rute, lista firmi i vozača vidljivi su samo članovima sa aktivnom pretplatom (ili u probnom periodu).

> Nova firma dobija probni period sa punim pristupom – dovoljno da isprobate sve funkcije pre plaćanja.

## Gde dalje

- [[registracija|Registracija i aktivacija naloga]]
- [[oglasi-load|Kako se objavljuje utovar]]
- [[poslovi|Poslovi: od prijave do potvrđenog prevoza]]
TXT
		,
		array( 'početak' ),
	),

	array(
		'registracija-i-aktivacija',
		'Registracija i aktivacija naloga',
		'prvi-koraci',
		$sve,
		array( 'registracija', 'aktivacija' ),
		'Kako da otvorite nalog za firmu ili kao vozač, potvrdite mejl i započnete probni period.',
		<<<'TXT'
Registracija traje dva minuta. Nalog se otvara za **firmu** (nalogodavac ili transportna firma) ili za **vozača sa kamionom** (preduzetnik). Osoba koja otvori nalog postaje **vlasnik naloga** firme.

## Koraci

1. Kliknite **Otvori nalog** u zaglavlju sajta.
2. Izaberite tip naloga: nalogodavac / špediter, transportna firma ili vozač.
3. Upišite podatke firme (naziv, PIB, adresa) i svoje podatke (ime, telefon, mejl, lozinka).
4. Otvorite mejl koji ste dobili i kliknite na link za aktivaciju.
5. Prijavite se – probni period počinje odmah.

## Šta ako mejl ne stigne

- proverite folder za neželjenu poštu (spam, promocije)
- sačekajte par minuta – neki serveri kasne sa isporukom
- javite nam se preko stranice Kontakt i aktiviraćemo nalog ručno

## PIB i tip naloga

PIB i tip naloga menja samo administrator berze, jer od njih zavise pravila pristupa. Ako ste pogrešili pri registraciji, pišite nam.

> Jedna firma = jedan nalog. Kolege dodajte kao korisnike u tabu **Korisnici** umesto da otvarate nove naloge – svi tada vide iste oglase i prijave firme.
TXT
		,
	),

	array(
		'moj-nalog-pregled',
		'Moj nalog: snalaženje u kontrolnoj tabli',
		'prvi-koraci',
		$sve,
		array( 'moj-nalog', 'pregled' ),
		'Šta se nalazi u kom tabu kontrolne table i kako se brzo menjaju oglasi bez napuštanja liste.',
		<<<'TXT'
Kontrolna tabla (**Moj nalog**) je vaše radno mesto. Prikazuje se preko cele širine ekrana, a levo je meni sa tabovima.

## Tabovi

- **Pregled** – stanje pretplate, broj oglasa, prijave na čekanju i prečice.
- **Moji utovari / Moji kamioni / Moja skladišta / Moje usluge** – vaši oglasi.
- **Prijave** – prijave drugih firmi na vaše oglase i vaše prijave na tuđe.
- **Poslovi** – dodeljeni tereti, ponude, nalozi za prevoz i potvrde.
- **Pregledani oglasi** i **Praćenje** – šta ste gledali i koje firme pratite.
- **Vozni park** – kamioni i prikolice (popunjavaju oglas slobodnog kamiona).
- **Firma**, **Korisnici**, **Istorija i podaci**, **Profil i lozinka**, **Pretplata**.

## Izmena bez iskačućih prozora

U listama oglasa klik na red (ili na olovku) otvara **formu za izmenu odmah ispod reda**. Izmenite polja i sačuvajte – ili kliknite **Odustani** i red se zatvara. Dugme **Objavi** otvara formu za novi oglas iznad liste.

## Znak „?”

Pored važnih opcija nalazi se mali krug sa upitnikom. Klik otvara kratko uputstvo, a link **Celo uputstvo** vodi u bazu znanja.
TXT
		,
	),

	/* ------------------------------------------------------------------ NALOG I FIRMA */
	array(
		'podaci-o-firmi',
		'Podaci o firmi i profil firme',
		'nalog-i-firma',
		array( 'administrator-naloga' ),
		array( 'firma-podaci', 'profil-firme' ),
		'Koje podatke firme vidi ko, ko sme da ih menja i zašto je važan opis firme.',
		<<<'TXT'
Podaci firme (naziv, adresa, telefon, mejl, sajt i opis) prikazuju se na **profilu firme** koji vide ulogovani članovi berze, u oglasima i u dokumentima posla (nalog za prevoz, potvrda).

## Ko menja podatke

- **Vlasnik naloga** menja sve podatke osim PIB-a i tipa naloga.
- **Administrator naloga** vodi oglase i nalog, ali **ne može** da menja podatke firme.
- **Zaposleni** vide podatke, ali ih ne menjaju.
- PIB i tip naloga menja administrator berze.

## Saveti za dobar profil

- upišite tačnu adresu i telefon – ulaze u nalog za prevoz
- u opisu navedite vozni park, rute na kojima radite, ADR, hladnjače, sertifikate
- dodajte sajt – raste poverenje partnera

> Oznaku **Proverena firma** dodeljuje administrator berze posle provere dokumentacije. Pišite nam ako želite proveru.
TXT
		,
	),

	array(
		'korisnici-i-uloge',
		'Korisnici firme i uloge (vlasnik, administrator naloga, zaposleni)',
		'nalog-i-firma',
		array( 'administrator-naloga' ),
		array( 'korisnici-uloge', 'administrator-naloga' ),
		'Kako dodati kolege, šta sme vlasnik, a šta administrator naloga i zaposleni.',
		<<<'TXT'
U jednu firmu možete dodati neograničen broj korisnika. Svako ima svoju lozinku, a svi rade nad istim oglasima, prijavama i poslovima firme.

## Uloge

- **Vlasnik** – otvorio je nalog. Upravlja svim: podaci firme, korisnici, pretplata, automatska obnova.
- **Administrator naloga** (najviše jedan) – vodi nalog umesto vlasnika: dodaje i skida oglase, upravlja prijavama i poslovima, dodaje korisnike. **Ne menja podatke firme.**
- **Zaposleni** – objavljuje i menja svoje oglase, šalje prijave, vidi oglase firme.

## Dodavanje korisnika

1. Otvorite **Moj nalog → Korisnici**.
2. Upišite ime, mejl i telefon kolege.
3. Kolega dobija mejl sa linkom za postavljanje lozinke.

## Postavljanje administratora naloga

Vlasnik u listi korisnika klikne **Postavi za administratora naloga**. Firma može imati samo jednog administratora naloga – postavljanjem drugog, prethodni se vraća na zaposlenog. Obe strane dobijaju mejl o promeni.
TXT
		,
	),

	array(
		'vozni-park',
		'Vozni park: kamioni i prikolice',
		'nalog-i-firma',
		array( 'prevoznik', 'vozac' ),
		array( 'vozni-park' ),
		'Unesite vozila jednom – pri objavi slobodnog kamiona i potvrdi prevoza podaci se popune sami.',
		<<<'TXT'
U voznom parku čuvate svoja vozila: registraciju, tip vozila, nadgradnju, nosivost, dužinu, visinu, zapreminu, broj paleta i ADR.

## Zašto je korisno

- pri objavi **slobodnog kamiona** izaberete vozilo i polja se popune sama
- u **potvrdi prevoza** registracija se predlaže iz voznog parka
- profil firme pokazuje kakva vozila imate

## Dodavanje i izmena

Novo vozilo dodajete u kartici desno. Za izmenu kliknite olovku pored vozila – forma se otvara **ispod reda**, bez napuštanja strane.
TXT
		,
	),

	array(
		'istorija-i-izvoz',
		'Istorija naloga i izvoz podataka',
		'nalog-i-firma',
		array( 'administrator-naloga' ),
		array( 'istorija' ),
		'Ko je šta i kada uradio na nalogu firme i kako da preuzmete podatke u CSV.',
		<<<'TXT'
Tab **Istorija i podaci** beleži sve važne događaje: objavu i brisanje oglasa, prijave, dodelu tereta, naloge, potvrde, promene pretplate i korisnika.

- svaki red ima vreme, korisnika i opis
- dugme **Izvoz CSV** preuzima istoriju za Excel
- istorija pomaže kad više kolega radi na istom nalogu

> Istorija se ne može menjati ni brisati iz aplikacije – služi kao pouzdan zapis.
TXT
		,
	),

	/* ------------------------------------------------------------------ OGLASI */
	array(
		'objava-utovara',
		'Kako se objavljuje utovar',
		'utovari',
		array( 'nalogodavac', 'prevoznik' ),
		array( 'oglasi-load', 'objava-utovara' ),
		'Korak po korak: mesto i datum utovara i istovara, dodatna mesta, vozilo, teret, cena i opcije oglasa.',
		<<<'TXT'
Utovar (ponudu tereta) objavljujete u **Moj nalog → Moji utovari → Objavi teret**. Forma se otvara iznad liste i ima nekoliko celina.

## 1. Utovar i istovar

- **Država i grad** su obavezni. Ako je unet Google ključ, grad se bira iz predloga i automatski se popune država i poštanski broj.
- **Datum od–do**: period u kome je moguć utovar (dovoljno je „od”).
- **Adresa** (ulica i broj) je opciona, ali preporučena – vidi [[adresa-koordinate|Adresa i koordinate]].

## 2. Dodatna mesta

Za zbirne ture dodajte više mesta utovara ili istovara. Svako mesto ima svoj grad, datum i adresu. Prevoznik ih vidi redom na detalju oglasa.

## 3. Vozilo i teret

- traženi tipovi vozila i nadgradnje (može više)
- težina, dužina/LDM, visina, zapremina, broj paleta
- opis robe i napomene (ADR, temperatura, termin utovara…)

## 4. Cena i kontakt

Cenu možete ostaviti praznu – u oglasu piše „po dogovoru”. Način kontakta određuje da li se prvo zove telefon ili piše mejl.

## 5. Opcije oglasa

- **Dozvoli preuzimanje jednim klikom** – vidi [[preuzimanje|Ekskluzivno preuzimanje]]
- **Istakni oglas** – vidi [[isticanje|Isticanje oglasa]]

> Kilometraža se računa automatski kada su poznata mesta utovara i istovara, i prikazuje se u listi i na mapi rute.
TXT
		,
	),

	array(
		'adresa-i-koordinate',
		'Adresa i koordinate utovara (mapa utovara)',
		'utovari',
		array( 'nalogodavac', 'prevoznik' ),
		array( 'adresa-koordinate', 'koordinate' ),
		'Zašto upisati tačnu adresu, kako se popunjavaju koordinate i čemu služe.',
		<<<'TXT'
Pored države i grada, svako mesto utovara i istovara može imati **adresu** (ulica i broj) i **koordinate** (geografska širina i dužina).

## Zašto je važno

- ruta na mapi ide do **tačne lokacije**, ne do centra grada
- prevoznik odmah vidi gde je utovar i koliko je daleko od njegovog kamiona
- berza priprema **mapu utovara** – utovari bez koordinata se na njoj neće videti
- adresa se automatski prenosi u **nalog za prevoz**

## Kako se popunjavaju koordinate

1. Počnite da kucate adresu i izaberite je iz predloga – koordinate se upišu same.
2. Ako izaberete samo grad, upisuju se koordinate centra grada.
3. Možete i ručno nalepiti koordinate iz Google mapa (desni klik na mesto → kopirajte brojeve), u obliku **44.8125, 20.4612**.
4. Ako ostavite prazno, berza pokušava da pronađe koordinate po adresi i gradu pri čuvanju.

> Koordinate vidi samo član koji vidi detalje oglasa – kao i adresu.
TXT
		,
		array( 'mapa', 'gps' ),
	),

	array(
		'objava-slobodnog-kamiona',
		'Kako se objavljuje slobodan kamion',
		'slobodni-kamioni',
		array( 'prevoznik', 'vozac' ),
		array( 'oglasi-truck' ),
		'Ponudite slobodan tovarni prostor: gde je kamion, od kada je slobodan i kuda ide.',
		<<<'TXT'
Slobodan kamion objavljujete u **Moj nalog → Moji kamioni → Objavi kamion**.

1. Izaberite vozilo iz **voznog parka** – tip, nadgradnja i kapacitet se popune sami.
2. Upišite gde se kamion nalazi (država, grad) i od kog datuma je slobodan.
3. Ako znate pravac, upišite odredište – nalogodavci traže upravo povratne ture.
4. Dodajte napomenu (ADR, hladnjača, mogućnost zbirnog tereta…).

## Kada nalogodavac odgovori

Na slobodan kamion nalogodavac šalje prijavu sa svojim teretom i cenom. Kada je prihvatite, nastaje **posao** – vi ste prevoznik, a nalogodavac vam šalje nalog za prevoz.

> Kamion je u javnoj listi vidljiv do isteka datuma „slobodan do” (ili nekoliko dana posle „od”).
TXT
		,
	),

	array(
		'skladista-i-usluge',
		'Skladišta i ostale usluge',
		'skladista-i-usluge',
		array( 'nalogodavac', 'prevoznik' ),
		array( 'oglasi-warehouse', 'oglasi-service' ),
		'Oglasi za skladišni prostor i usluge kao što su carinjenje, špedicija, osiguranje i pretovar.',
		<<<'TXT'
Pored tereta i kamiona, berza ima oglase za **skladišta** i **ostale usluge**.

## Skladišta

Navedite tip skladišta (grejano, hladno, carinsko, ADR, otvoreno), površinu, lokaciju i od kada je prostor slobodan.

## Ostale usluge

Carinjenje, špedicija, osiguranje robe, pretovar, šlep služba, iznajmljivanje vozila i slično. Upišite tip usluge, naslov, područje rada i cenu (ili „po dogovoru”).

## Stranica usluge

Za firme koje žele detaljnu prezentaciju, administrator berze može napraviti **stranicu usluge** od gotovih sekcija (opis, šta je uključeno, kako radimo, područje, kontakt). Stranica je povezana sa vašim nalogom i prikazuje se na oglasu usluge. Pošaljite nam tekst, slike i podatke – vidi [[usluge-stranica|Stranica usluge firme]].
TXT
		,
	),

	array(
		'stranica-usluge-firme',
		'Stranica usluge firme (prezentacija)',
		'skladista-i-usluge',
		array( 'nalogodavac', 'prevoznik', 'administrator-naloga' ),
		array( 'usluge-stranica' ),
		'Šta je stranica usluge, šta nam treba od vas i kako izgleda.',
		<<<'TXT'
Stranica usluge je lepo uređena prezentacija vaše dodatne usluge (npr. carinjenje, zbirni transport, skladištenje). Pravi je administrator berze prema gotovom šablonu, a vlasnik je vaša firma: prikazuje se u vašim uslugama i na profilu firme.

## Šta nam pošaljite

- naziv usluge i kratak opis (2–3 rečenice)
- šta je uključeno (5–8 stavki)
- kako izgleda saradnja, korak po korak
- područje rada (države, granični prelazi, gradovi)
- sertifikate, licence, osiguranje
- fotografiju (skladište, vozila, tim) i logo
- kontakt osobu za upite

## Šta možete sami da menjate

Osnovne podatke oglasa (tip, lokacija, cena, kontakt) menjate u **Moje usluge**. Sadržaj stranice menja administrator berze – pišite nam kad želite izmenu.
TXT
		,
	),

	array(
		'pretraga-i-prikaz-oglasa',
		'Pretraga, filteri i prikaz oglasa (kartice ili lista)',
		'oglasi',
		$sve,
		array( 'filteri', 'prikaz-oglasa' ),
		'Kako da brzo nađete pravi teret ili kamion i izaberete prikaz koji vam odgovara.',
		<<<'TXT'
Liste utovara i kamiona imaju filtere iznad oglasa: država i grad utovara i istovara, datum, tip vozila, nadgradnja, težina i dužina.

## Saveti

- filtrirajte po **državi utovara** i datumu – najbrži put do tereta za vaš kamion
- link sa filterima možete sačuvati ili poslati kolegi
- istaknuti oglasi su uvek na vrhu liste

## Kartice ili lista

Prekidačem iznad liste birate **kartice** (pregledno, sa istaknutim rutom i datumom) ili **listu** (više oglasa na ekranu). Izbor se pamti. Klik na oglas otvara brzi pregled, a strelica celu stranicu oglasa sa mapom.
TXT
		,
	),

	array(
		'isticanje-oglasa',
		'Isticanje oglasa (promo)',
		'oglasi',
		array( 'nalogodavac', 'prevoznik' ),
		array( 'isticanje', 'promo' ),
		'Istaknut oglas je na vrhu liste i označen zvezdicom tokom zadatog broja sati.',
		<<<'TXT'
Istaknut oglas se prikazuje **na vrhu liste**, sa oznakom ★ Istaknuto, tokom broja sati koji odredi berza (npr. 24 h).

- trajanje i pravo na isticanje podešava administrator berze, i može ga dati pojedinačnim firmama
- tokom promocija svi novi oglasi mogu biti istaknuti automatski
- preostalo vreme isticanja vidi se kada pređete mišem preko oznake
TXT
		,
	),

	array(
		'brojac-pregleda',
		'Broj pregleda oglasa i pregledani oglasi',
		'oglasi',
		$sve,
		array( 'pregledi-oglasa', 'pregledani-oglasi' ),
		'Koliko puta je vaš oglas pogledan i gde da nađete oglase koje ste vi gledali.',
		<<<'TXT'
Svaki oglas ima brojač pregleda. Pregled se broji kada **druga firma** otvori detalj oglasa – vaši pregledi i pregledi vaših kolega se ne broje.

- broj pregleda vidite u listi svojih oglasa (ikonica oka)
- tab **Pregledani oglasi** čuva oglase koje je vaša firma otvarala, da im se lako vratite
- na profilu firme vidi se koliko je oglasa firma pregledala i realizovala
TXT
		,
	),

	array(
		'status-oglasa',
		'Status oglasa: slobodan ili preuzet',
		'oglasi',
		$sve,
		array( 'status-oglasa' ),
		'Šta znači oznaka „Preuzeto”, kada se pojavljuje i šta mogu ostali da vide.',
		<<<'TXT'
Oglas je **preuzet** kada je dodeljen jednoj firmi: oglašivač je prihvatio prijavu, prevoznik je prihvatio ponuđeni teret ili je oglas preuzet jednim klikom.

- preuzet oglas je **zatvoren** za nove prijave
- kontakt vide samo oglašivač i firma kojoj je oglas dodeljen
- da li se oznake „Slobodno” i „Preuzeto” prikazuju i da li preuzeti oglasi ostaju u listi (na svom mestu, na kraju liste ili se ne prikazuju) određuje administrator berze

Ako se posao otkaže, oglas se automatski ponovo otvara.
TXT
		,
	),

	/* ------------------------------------------------------------------ PRIJAVE I POSLOVI */
	array(
		'prijava-na-oglas',
		'Prijava na oglas',
		'prijave-i-poslovi',
		array( 'prevoznik', 'vozac', 'nalogodavac' ),
		array( 'prijave', 'prijava' ),
		'Kako da pošaljete ponudu na tuđi oglas i kako oglašivač bira jednu prijavu.',
		<<<'TXT'
Na detalju tuđeg oglasa nalazi se forma **Prijavi se**: kratka poruka i vaša cena. Oglašivač dobija mejl i vidi prijavu u tabu **Prijave**.

## Šta se dalje dešava

1. Oglašivač poredi prijave – vidi cenu, poruku i koliko puta je ranije **sarađivao** sa svakom firmom.
2. Prihvata **samo jednu** prijavu. Oglas se zatvara, a ostale prijave se automatski odbijaju (i te firme dobijaju mejl).
3. Nastaje **posao** u tabu Poslovi – sledeći korak je nalog za prevoz.

## Povlačenje prijave

Dok je prijava na čekanju, možete je povući u tabu Prijave → Poslate.

> Dve prijave nikako ne mogu biti prihvaćene za isti oglas – čak ni ako dvoje kolega klikne „Prihvati” u istoj sekundi.
TXT
		,
	),

	array(
		'ekskluzivno-preuzimanje',
		'Ekskluzivno preuzimanje oglasa jednim klikom',
		'prijave-i-poslovi',
		array( 'prevoznik', 'vozac', 'nalogodavac' ),
		array( 'preuzimanje' ),
		'Kada je dozvoljeno, prevoznik može odmah preuzeti oglas – ostaje vidljiv, ali zatvoren za ostale.',
		<<<'TXT'
Preuzimanje jednim klikom je najbrži način da dobijete teret: oglas odmah postaje vaš, a ostali ga vide sa oznakom **Preuzeto** i ne mogu se prijaviti.

## Kada je moguće

- administrator berze uključuje preuzimanje za sve ili samo za izabrane firme
- oglašivač pri objavi bira da li dozvoljava preuzimanje za taj oglas
- oglas ne sme već biti dodeljen

## Šta posle

Oglašivač dobija mejl, a u tabu **Poslovi** nastaje posao. Oglašivač šalje nalog za prevoz, vi potvrdu.

> Ako oglašivač ponovo otvori oglas, preuzimanje se poništava i posao otkazuje.
TXT
		,
	),

	array(
		'poslovi-od-prijave-do-potvrde',
		'Poslovi: od prijave do potvrđenog prevoza',
		'prijave-i-poslovi',
		$sve,
		array( 'poslovi', 'posao' ),
		'Tok posla korak po korak: dogovor, dodela, nalog za prevoz, potvrda prevoza, realizacija.',
		<<<'TXT'
Posao nastaje kada je teret dodeljen jednom prevozniku. U tabu **Poslovi** vidite sve poslove, grupisane na: **Čeka moju radnju**, **U toku**, **Ponude tereta** i **Završeni**.

## Koraci posla

1. **Dogovor** – prijava prihvaćena, oglas preuzet ili je prevoznik prihvatio ponuđeni teret.
2. **Dodeljeno** – oglas je zatvoren za ostale. Teret može biti dodeljen samo jednom.
3. **Nalog za prevoz** – nalogodavac proverava polja (popunjena iz oglasa) i šalje nalog.
4. **Potvrda prevoza** – prevoznik upisuje kamion, prikolicu, vozača i telefon i potvrđuje. **Posao je rezervisan.**
5. **Realizovano** – posle isporuke bilo koja strana označava posao kao realizovan.

## Ko je nalogodavac, a ko prevoznik

- kod **utovara**: oglašivač je nalogodavac, firma koja se prijavila je prevoznik
- kod **slobodnog kamiona**: oglašivač je prevoznik, firma koja se prijavila je nalogodavac

## Otkazivanje

Posao u toku može otkazati bilo koja strana, uz razlog. Oglas se tada ponovo otvara na berzi, a druga strana dobija mejl.

> Svaki korak stiže drugoj strani i na mejl, a beleži se u istoriji naloga obe firme.
TXT
		,
		array( 'nalog', 'potvrda' ),
	),

	array(
		'ponuda-tereta-prevozniku',
		'Ponuda tereta izabranom prevozniku',
		'prijave-i-poslovi',
		array( 'nalogodavac' ),
		array( 'ponuda-tereta' ),
		'Nalogodavac sam bira kome nudi teret – partnerima, praćenim firmama ili pronađenim prevoznicima.',
		<<<'TXT'
Ne morate čekati prijave. U tabu **Poslovi → Ponudi teret prevozniku** (ili dugmetom na profilu firme) izaberite svoj slobodan utovar i prevoznika.

## Kome možete ponuditi

- **partnerima** – firmama sa kojima ste već radili (vidi se broj saradnji)
- firmama koje **pratite**
- bilo kom prevozniku ili vozaču koga nađete pretragom po nazivu ili gradu

## Kako teče

1. Izaberete teret, prevoznika, cenu (ili ostavite cenu iz oglasa) i poruku.
2. Prevoznik dobija mejl i u tabu Poslovi bira **Prihvatam teret** ili **Odbij**.
3. Isti teret možete ponuditi većem broju prevoznika. **Posao dobija prvi koji prihvati**, a ostale ponude se automatski povlače.
4. Ponudu možete povući dok čeka odgovor.

> Funkciju uključuje administrator berze (Ponuda tereta izabranom prevozniku).
TXT
		,
	),

	array(
		'nalog-za-prevoz',
		'Nalog za prevoz',
		'prijave-i-poslovi',
		array( 'nalogodavac' ),
		array( 'nalog-za-prevoz' ),
		'Šta sadrži nalog za prevoz, kako se popunjava i šalje, i kako se štampa ili čuva kao PDF.',
		<<<'TXT'
Nalog za prevoz je dokument kojim nalogodavac prevozniku daje sve uslove prevoza. Polja su unapred popunjena iz oglasa i prihvaćene ponude – vi ih proverite i dopunite.

## Šta sadrži

- mesto i adresa, datum, vreme i kontakt osoba na **utovaru** i **istovaru**
- roba, težina, LDM, broj paleta, traženo vozilo
- **cena prevoza**, valuta i rok plaćanja
- carinjenje, potrebna dokumenta (CMR, faktura, sertifikati)
- posebni uslovi i napomena

## Slanje i ispravka

Kliknite **Pošalji nalog prevozniku** – nalog dobija broj (npr. NP-2026-00042), a prevoznik mejl. Dok prevoznik ne potvrdi, nalog možete ispraviti i ponovo poslati.

## Štampa i PDF

Dugme **Štampa / PDF** otvara dokument sa podacima obe firme i mestom za potpis. U dijalogu za štampu izaberite „Sačuvaj kao PDF”.

> Proverite adrese i kontakte na utovaru – to je najčešći razlog kašnjenja kamiona.
TXT
		,
		array( 'nalog', 'PDF' ),
	),

	array(
		'potvrda-prevoza',
		'Potvrda prevoza',
		'prijave-i-poslovi',
		array( 'prevoznik', 'vozac' ),
		array( 'potvrda-prevoza' ),
		'Prevoznik potvrđuje nalog podacima o vozilu i vozaču – tada je posao rezervisan.',
		<<<'TXT'
Kada dobijete nalog za prevoz, proverite uslove i pošaljite **potvrdu prevoza**.

## Šta upisujete

- registraciju kamiona i prikolice (predlog iz voznog parka)
- ime i telefon vozača
- planirani dolazak na utovar
- napomenu (npr. „vozač govori nemački”)
- potvrdu da prihvatate uslove iz naloga

Posle potvrde posao ima status **Potvrđeno – posao rezervisan**, a nalogodavac dobija mejl sa podacima o vozilu i vozaču. Potvrdu takođe možete odštampati ili sačuvati kao PDF.

> Ako uslovi iz naloga ne odgovaraju dogovoru, nemojte potvrđivati – javite se nalogodavcu da ispravi nalog.
TXT
		,
	),

	array(
		'saradnja-i-partneri',
		'Saradnja i partneri',
		'firme-i-saradnja',
		$sve,
		array( 'saradnja', 'partneri' ),
		'Koliko puta ste radili sa nekom firmom i kako da pratite proverene partnere.',
		<<<'TXT'
Svaki potvrđen i realizovan posao broji se u **saradnju** dve firme. Broj vidite:

- u listi prijava pored svake firme („Sarađivali ste 3 puta”)
- pri izboru prevoznika za ponudu tereta
- na profilu firme i u poslu
- u bočnoj kartici **Partneri** u tabu Poslovi

## Praćenje partnera

Nalogodavac može da **prati prevoznika** sa kojim radi (i obrnuto) – direktno iz posla ili sa liste partnera. Praćenjem dobijate mejl čim firma objavi novi oglas.
TXT
		,
	),

	/* ------------------------------------------------------------------ PRETPLATA */
	array(
		'pretplata-i-placanje',
		'Pretplata, plaćanje i gratis dani',
		'pretplata',
		array( 'administrator-naloga' ),
		array( 'pretplata', 'placanje' ),
		'Koliko traje pretplata, kako se plaća, koji su podsetnici i šta se dešava posle isteka.',
		<<<'TXT'
Pristup detaljima oglasa, kontaktima i imeniku firmi zahteva aktivnu pretplatu. Pretplata važi **mesec dana** i plaća se isključivo preko sajta.

## Plaćanje

1. Otvorite **Moj nalog → Pretplata** (ili Cenovnik).
2. Kliknite **Plati / produži** i završite porudžbinu.
3. Posle uplate pretplata se produžava od dana isteka (ne gubite preostale dane).

## Podsetnici i gratis dani

- mejl stiže nekoliko dana pre isteka, i na dan isteka
- posle isteka imate **2 gratis dana** sa punim pristupom – i tada stiže mejl svakog dana
- posle gratis perioda pristup detaljima se obustavlja dok ne platite; oglasi i podaci ostaju sačuvani

## Promo periodi

Berza povremeno uvodi promo period sa besplatnim korišćenjem – tada se na vrhu sajta vidi promo traka sa datumom kraja.
TXT
		,
	),

	array(
		'automatska-obnova',
		'Automatska obnova pretplate',
		'pretplata',
		array( 'administrator-naloga' ),
		array( 'automatska-obnova' ),
		'Kako uključiti ili isključiti automatsku obnovu i zašto stiže zvanična potvrda mejlom.',
		<<<'TXT'
Vlasnik naloga u **Moj nalog → Pretplata** može da uključi **automatsku obnovu**. Tada se nekoliko dana pre isteka pravi porudžbina za sledeći mesec i pokušava naplata (ili stiže mejl sa linkom za plaćanje).

- svaka promena (uključeno / isključeno) potvrđuje se **zvaničnim mejlom** vlasniku i na mejl firme, sa vremenom i imenom ko je promenio
- promena se beleži u istoriji naloga
- isključivanjem obnove pretplata važi do kraja plaćenog perioda

> Ako ne želite da se pretplata produži, isključite obnovu pre datuma iz mejla – tako izbegavate nesporazume.
TXT
		,
	),

	/* ------------------------------------------------------------------ OBAVEŠTENJA */
	array(
		'whatsapp-obavestenja',
		'WhatsApp obaveštenja o novim utovarima',
		'obavestenja',
		array( 'prevoznik', 'vozac' ),
		array( 'whatsapp-paketi', 'obavestenja' ),
		'Paketi: odmah, jednom dnevno ili više puta dnevno – izbor ruta i vozila, plaćanje i podešavanje.',
		<<<'TXT'
Uz pretplatu možete doplatiti **WhatsApp obaveštenja**: novi utovari koji odgovaraju vašim filterima stižu na telefon.

## Paketi

- **Odmah** – poruka čim se pojavi odgovarajući utovar
- **Jednom dnevno** – pregled novih utovara u izabrano vreme
- **Više puta dnevno** – pregled nekoliko puta dnevno

## Podešavanje

1. Otvorite **Moj nalog → Obaveštenja (WhatsApp)**.
2. Izaberite paket i platite ga.
3. Upišite broj telefona i filtere: države utovara i istovara, tip vozila, nadgradnju.
4. Sačuvajte – obaveštenja počinju odmah.

> Filtere menjate bilo kada; broj telefona mora imati WhatsApp nalog.
TXT
		,
	),

	array(
		'pracenje-firmi',
		'Praćenje firmi i vozača',
		'obavestenja',
		$sve,
		array( 'pracenje' ),
		'Pratite firmu ili vozača i dobijte mejl čim objavi novi oglas.',
		<<<'TXT'
Na profilu firme ili vozača kliknite **Prati**. Kada ta firma objavi novi oglas, dobijate mejl sa linkom.

- sve praćene firme vidite u tabu **Praćenje** i tu možete prestati da ih pratite
- broj pratilaca se vidi na profilu firme
- nalogodavac može da prati prevoznika direktno iz posla
TXT
		,
	),

	/* ------------------------------------------------------------------ FIRME */
	array(
		'imenik-firmi-i-vozaca',
		'Lista firmi i vozača (imenik)',
		'firme-i-saradnja',
		$sve,
		array( 'imenik', 'profil' ),
		'Ko je na berzi, šta piše na profilu i šta znače brojevi na profilu firme.',
		<<<'TXT'
Liste **Firme** i **Vozači** vidljive su samo prijavljenim članovima. Pretražujte po nazivu, gradu, državi i tipu.

## Profil firme

- kontakt podaci i opis firme
- aktivni oglasi firme
- **realizovani utovari** – oglasi firme koji su dodeljeni prevozniku
- **preuzeti utovari** – tuđi oglasi koje je firma dobila
- broj pratilaca i pregledanih oglasa
- vaša saradnja sa tom firmom

Sa profila možete **pratiti** firmu ili joj **ponuditi teret**.
TXT
		,
	),

	/* ------------------------------------------------------------------ PRAVILA */
	array(
		'bezbedno-poslovanje',
		'Bezbedno poslovanje i zaštita od prevara',
		'pravila',
		$sve,
		array( 'bezbednost' ),
		'Proverite partnera pre utovara: profil, saradnja, dokumenta i znaci upozorenja.',
		<<<'TXT'
Berza ne učestvuje u ugovornom odnosu između nalogodavca i prevoznika. Zato je važno da partnera proverite pre utovara.

## Pre dogovora

- pogledajte profil: oznaka **Proverena firma**, realizovani utovari, broj saradnji
- proverite PIB i matični broj u javnom registru privrednih subjekata
- tražite licencu za prevoz i polisu osiguranja robe (CMR osiguranje)

## Znaci upozorenja

- cena znatno ispod tržišne, uz pritisak da se odmah dogovori
- traženje avansa ili uplate na lični račun
- promena podataka firme ili broja telefona neposredno pred utovar
- odbijanje da se pošalje potvrda prevoza sa registracijom i vozačem

## Dokumentujte posao

Uvek razmenite **nalog za prevoz** i **potvrdu prevoza** preko aplikacije – dokumenti ostaju sačuvani i mogu se odštampati.

> Sumnjivu firmu prijavite preko stranice Kontakt – administrator može blokirati nalog.
TXT
		,
	),

	array(
		'cesta-pitanja',
		'Česta pitanja',
		'pravila',
		$sve,
		array( 'cesta-pitanja', 'faq' ),
		'Kratki odgovori na pitanja koja nam najčešće postavljate.',
		<<<'TXT'
## Da li berza uzima proviziju?

Ne. Plaćate samo mesečnu pretplatu (i, po želji, WhatsApp paket). Dogovor i plaćanje prevoza su direktno između vas i partnera.

## Mogu li da prihvatim dve prijave za isti oglas?

Ne. Teret može biti dodeljen samo jednom prevozniku. Kada prihvatite prijavu, oglas se zatvara, a ostale prijave se automatski odbijaju.

## Šta ako se dogovor raspadne?

Otkažite posao u tabu Poslovi i upišite razlog – oglas se ponovo otvara, a možete ga ponuditi drugom prevozniku.

## Zašto ne vidim kontakt na oglasu?

Kontakt vide članovi sa aktivnom pretplatom. Ako je oglas preuzet, kontakt vide samo oglašivač i firma kojoj je dodeljen.

## Kako da promenim PIB ili tip naloga?

Pišite nam preko stranice Kontakt – te podatke menja administrator berze.

## Mogu li da koristim berzu sa telefona?

Da. Sajt je prilagođen telefonu, a uz WhatsApp paket nove utovare dobijate direktno u poruci.
TXT
		,
	),
);
