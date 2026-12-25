# Modul Poslovi

Folder `poslovi/`. Učitava se iz `functions.php` (jedan red – modul se može isključiti). Izdvojen je jer će se
nadograđivati (ugovori, ocene, e-potpis, PDF na serveru…). Sa berzom je povezan samo preko hookova.

| Fajl | Šta radi |
|---|---|
| `poslovi.php` | tab „Poslovi” (`/poslovi/`), poruke |
| `inc/cpt-posao.php` | CPT `fc_posao`: spisak meta polja (status, strane, cena, datumi) + polja naloga `_fc_nalog_*` i potvrde `_fc_potvrda_*`, meta box-ovi i kolone u adminu |
| `inc/poslovi.php` | statusi, čitanje, prelazi, uloga firme, **saradnja** (`fc_saradnja_broj`, `fc_partneri`, `fc_saradnja_oznaka`) |
| `inc/akcije.php` | admin-post akcije, mejlovi (`fc_job_notify`) |
| `inc/integracija.php` | `fc_listing_claimed` → posao, `fc_listing_reopened` → otkaz, istorija, broj u meniju |
| `inc/dokumenti.php` | polja naloga i potvrde (nizovi – lako se menjaju), predlog iz oglasa, broj `NP-2026-00042`, štampa |
| `views/lista.php` | lista (Čeka moju radnju / U toku / Ponude / Završeni) + Partneri |
| `views/posao.php` | jedan posao: koraci, nalog, potvrda, realizovano, otkaz, praćenje partnera |
| `views/ponudi.php` | ponuda tereta izabranom prevozniku |
| `views/dokument.php` | nalog / potvrda za štampu i PDF (`?fc_dokument=ID&vrsta=nalog\|potvrda`) |

## Tok

```
prijava prihvaćena ─┐
preuzeto 1 klikom ──┼─► reserved ─► (nalog) ordered ─► (potvrda) confirmed ─► completed
ponuda prihvaćena ──┘        │              │                │
offered (ponuda) ─► declined / withdrawn    └──── cancelled (oglas se ponovo otvara) ◄──┘
```

- **Samo jedan prevoznik**: svako dodeljivanje ide kroz `fc_listing_claim_lock()` (atomski `UPDATE … WHERE claim_company = 0`).
  Prihvatanje prijave, preuzimanje i prihvatanje ponude – drugi pokušaj dobija „teret je već dodeljen”.
- Nalogodavac može isti teret ponuditi većem broju prevoznika; prvi koji prihvati dobija posao, ostale ponude → `withdrawn`.
- Utovar: oglašivač = nalogodavac. Slobodan kamion: oglašivač = prevoznik (`fc_job_sides()`).
- Saradnja = broj poslova u statusu `confirmed`/`completed` između dve firme (oba smera).

## Opcije (Berza → Promocije i pravila)

`jobs_enabled`, `direct_offers`, `jobs_payment_days`; status oglasa: `taken_status_show`, `taken_listings_list`.

## Mejlovi (Berza → Mejlovi, grupa „Poslovi”)

`posao-ponuda`, `posao-dodeljen`, `posao-nalog`, `posao-potvrda`, `posao-status` (šabloni u `views/mejlovi/`).

## Hookovi

`fc_job_created`, `fc_job_status_changed( $id, $status, $old )`, filteri `fc_job_order_fields`,
`fc_job_confirm_fields`, `fc_job_order_defaults`, `fc_job_order_number`, `fc_jobs_enabled`, `fc_direct_offers_enabled`.
