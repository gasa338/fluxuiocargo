# Promocije, prijave na oglase i ekskluzivno preuzimanje

Sve se kontroliše na jednom mestu: **Berza > Promocije i pravila** (`admin/promo.php`).
Stranica ima opšta podešavanja na vrhu i **generalnu tabelu firmi** ispod, gde se pravila menjaju firmu po firmu
i čuvaju jednim klikom.

Fajlovi: `pretplata/inc/promo.php`, `berza/inc/isticanje.php`, `berza/inc/prijave.php`,
ekrani `berza/views/prijava-box.php`, `forma-opcije.php`, `dashboard/views/prijave.php`,
mejlovi `views/mejlovi/application-new.php`, `application-status.php`, `listing-claimed.php`.

---

## 1. Generalni promo period

Besplatan pun pristup berzi u periodu **od – do**.

| Opcija | Značenje |
|---|---|
| Generalni promo period uključen | glavni prekidač |
| Promo od / Promo do | prvi i poslednji dan |
| Promo važi za | **sve firme** ili **samo firme registrovane u promo periodu** |
| Tekst promo banera | prazno = „PROMO: besplatno korišćenje berze do {do}.” |

Kako se uklapa sa pretplatom:

```
efektivni kraj pretplate = MAX( plaćeno/probno do , poslednji dan promo-a )
```

Sve ostalo se računa od tog datuma – **isto kao za običnu pretplatu**:

- podsetnici mejlom 7, 3 i 1 dan pre kraja i na dan kraja (mejl kaže da ističe *promo period*),
- **2 gratis dana** posle kraja (sa mejlom svakog dana),
- mejl i blokada posle gratis perioda.

Uplata u toku promo-a se nastavlja na kraj promo-a – klijent ne gubi plaćene dane.
Status pretplate u toku promo-a je **„Promo period”** (ljubičasta oznaka). Dok promo traje, svi (i gosti) vide promo baner.

## 2. Promo oglasa – „istaknut X sati”

Istaknut oglas je **na vrhu liste** (pre svih ostalih), obojen i označen sa „★ Istaknuto”, dok ne istekne.

| Gde | Šta |
|---|---|
| Opšte: *Promo oglasa – podrazumevano sati* | broj sati za sve (npr. 24) |
| Opšte: *Svaki novi oglas automatski dobija promo* | uključi za sve |
| Tabela firmi: *Promo sati za oglase* | broj sati samo za tu firmu (prazno = podrazumevano) |
| Tabela firmi: *Automatski promo novih oglasa* | Podrazumevano / Da / Ne – po firmi |
| Lista oglasa (Berza > Utovari …), kolona **Promo** | „+X h” jednim klikom (X = sati te firme), „Ukloni” |
| Izmena oglasa u adminu, meta box | proizvoljan broj sati („Dodaj sati promo-a”) |

Ako je oglas već istaknut, novi sati se **dodaju** na postojeći kraj.

## 3. Prijave na oglase

Član sa aktivnim pristupom na tuđem oglasu vidi formu **„Pošalji prijavu / ponudu”** (poruka + cena).

1. Vlasnik oglasa dobija mejl i prijavu vidi u **Moj nalog → Prijave > Primljene**.
2. **Prihvati** → oglas se zatvara za ostale (oznaka „Preuzeto”), ostale prijave se automatski odbijaju, svi dobijaju mejl.
3. **Odbij** → firma dobija mejl.
4. Firma koja se prijavila vidi status u **Moj nalog → Prijave > Poslate** i može da povuče prijavu dok je na čekanju.

Isključuje se za celu berzu opcijom *Prijave na oglase uključene*.

## 4. Ekskluzivno preuzimanje (automatska prijava)

Dugme **„Preuzmi ekskluzivno”**: firma jednim klikom preuzima oglas.

- Oglas **ostaje vidljiv** u listi i na svojoj stranici, označen „Preuzeto”.
- **Niko drugi** ne može da se prijavi, preuzme ga niti vidi kontakt oglašivača.
- Vlasnik i firma koja je preuzela dobijaju mejl; kontakt vide samo njih dve (i administrator).
- Vlasnik (ili admin) može da klikne **„Ponovo otvori oglas”** – oglas je opet otvoren za sve.

Kontrola:

| Nivo | Podešavanje |
|---|---|
| Cela berza | *Ekskluzivno preuzimanje oglasa*: **Isključeno za sve** / **Dozvoljeno svima (osim zabranjenih u tabeli)** / **Dozvoljeno samo firmama označenim u tabeli** |
| Firma | tabela firmi, kolona *Ekskluzivno preuzimanje*: Podrazumevano / Dozvoljeno / Zabranjeno |
| Oglas | vlasnik u formi oglasa: „Dozvoli ekskluzivno preuzimanje” (vidi se samo kad preuzimanje nije isključeno) |
| Pojedinačni slučaj | admin: Berza > Utovari … kolona *Prijave* → „Ponovo otvori” |

Dve firme koje kliknu u istoj sekundi: pobeđuje prva (upis je atomski – `UPDATE … SET claim_company = X WHERE claim_company = 0`, `fc_listing_claim_lock()`).
