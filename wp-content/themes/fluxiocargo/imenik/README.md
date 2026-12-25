# Modul IMENIK – firme, vozači, profili, praćenje, pregledani oglasi

| Stranica | Ekran | Ko vidi |
|---|---|---|
| `/firme/` | lista nalogodavaca i transportnih firmi (pretraga, država, tip, samo proverene) | gost: samo broj + poziv na prijavu; član: sve |
| `/vozaci/` | lista vozača sa sopstvenim kamionom | isto |
| `/firma/{naziv}/` (CPT `fc_firma`, šablon `single-fc_firma.php`) | profil: brojke, opis, kontakt, aktivni oglasi, dugme **Prati firmu** | član; kontakt samo uz aktivnu pretplatu |
| Moj nalog → **Pregledani oglasi** | oglasi koje je moja firma otvarala (ko, kada, koliko puta) | sama firma |
| Moj nalog → **Praćenje** | firme koje pratim | korisnik |

**Brojke** (`inc/statistika.php`, jedan upit po vrsti podatka za celu stranu):
aktivni oglasi · realizovani oglasi (oglas firme preuzet ili prihvaćena prijava) · preuzeti utovari
(firma je realizovala tuđi oglas – prihvaćena prijava ili ekskluzivno preuzimanje) · pratioci ·
pregledani utovari (vidi samo sama firma).

**Pregledi**: svaki oglas ima brojač (`views`); pored toga `fc_listing_views` beleži koja firma je pregledala oglas
(akcija `fc_listing_viewed` iz `fc_count_view()`).

**Praćenje**: user meta `_fc_prati` (jedan red po praćenoj firmi). Nov oglas praćene firme → mejl `follow-new-listing` (ne pri uvozu).
