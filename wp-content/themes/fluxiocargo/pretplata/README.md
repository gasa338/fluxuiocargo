# Modul Pretplata

Folder `pretplata/`. Učitava se iz `functions.php` (`require_once FC_DIR . '/pretplata/pretplata.php'`).

| Fajl | Šta radi |
|---|---|
| `pretplata.php` | učitavanje, ekran `[fc_pretplata]` |
| `inc/promo.php` | generalni promo period – efektivni kraj pretplate = max(pretplata, kraj promo-a) |
| `inc/pravila.php` | statusi (trial, active, promo, grace, expired), produženje, istorija uplata, preusmerenje na plaćanje |
| `inc/woocommerce.php` | proizvod pretplate, „Plati” → checkout, primena plaćene porudžbine (jednom) |
| `inc/podsetnici.php` | dnevni cron: 7/3/1 dan pre, na dan kraja, svaki gratis dan, blokada; bez duplikata |
| `views/cenovnik.php` | gost: javni cenovnik; član: status (`views/status.php`) u okviru „Moj nalog” |
| `views/status.php` | status, plaćanje online, istorija uplata |
| `views/baner.php` | upozorenje: ističe / gratis dani / isteklo / promo |
| `views/oznaka.php` | mala oznaka statusa u gornjoj traci zaglavlja |

Pravila, WooCommerce podešavanje i cron: [docs/NAPLATA.md](../docs/NAPLATA.md).
Generalni promo: [docs/PROMO-I-PRIJAVE.md](../docs/PROMO-I-PRIJAVE.md).
