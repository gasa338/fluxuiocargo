# Pretplata, naplata (WooCommerce) i podsetnici

Modul `pretplata/`: `inc/promo.php`, `inc/pravila.php`, `inc/woocommerce.php`, `inc/podsetnici.php`,
ekrani `views/cenovnik.php`, `status.php`, `baner.php`, `oznaka.php`; mejlovi `views/mejlovi/subscription-*.php`.

## Pravila

| Pravilo | Vrednost | Gde se menja |
|---|---|---|
| Naplata | isključivo online (WooCommerce) | – |
| Jedna uplata | 1 mesec (ili broj meseci na proizvodu) | proizvod → „Pretplata – broj meseci” |
| Gratis posle isteka | **2 dana** | Berza → Podešavanja → Pretplata → `grace_days` |
| Probni period nove registracije | 15 dana (0 = bez) | `trial_days` |
| Podsetnik pre isteka | 7, 3 i 1 dan | `reminder_days` |
| Generalni promo | od–do, za sve ili samo nove firme | Berza → Promocije i pravila |

Pretplata je na firmi: meta firme `_fc_subscription_until` = poslednji plaćeni/probni dan.
**Efektivni kraj** (`fc_subscription_until()`) = max(subscription_until, kraj generalnog promo-a).

## Statusi (`fc_subscription_status()`)

| Status | Kada | Pristup |
|---|---|---|
| `trial` | probni period, bez uplata | pun |
| `active` | plaćeno | pun |
| `promo` | pristup zahvaljujući generalnom promo periodu | pun |
| `grace` | isteklo, u gratis danima | pun + crveni baner |
| `expired` | posle gratis dana | samo prijava, „Moj nalog” i plaćanje |

Produženje (`fc_extend_subscription()`): ako pretplata/promo još traje ili je u gratis danima – nastavlja se
na efektivni kraj (ne gube se dani); ako je istekla – od danas. Kraj = početak + N meseci − 1 dan, bez
„prelivanja” meseca (31.01. + 1 mesec = 28.02.).

## WooCommerce

1. Virtuelan proizvod „Pretplata – 1 mesec”, u tabu *Opšte* polje **„Pretplata – broj meseci” = 1**.
2. Berza → Podešavanja → Pretplata → izaberi proizvod.
3. Dugme „Plati” (`fc_renew_url()`) → korpa se prazni, dodaje se proizvod, ide se na checkout (gost prvo na prijavu).
4. Porudžbina dobija `_fc_company_id`; polja računa se popunjavaju podacima firme.
5. Status **processing** ili **completed** → pretplata se produžava **tačno jednom** (`_fc_subscription_applied`).
   Uplata na račun se primenjuje kad admin porudžbinu označi plaćenom.

Ručna uplata: Berza → Firme → firma → „Ručna uplata”.

## Podsetnici (cron `fc_daily_cron`, 07:00)

| Kada | Šablon |
|---|---|
| 7, 3, 1 dan pre kraja | `subscription-reminder` |
| na dan kraja | `subscription-reminder` |
| 1. i 2. gratis dan | `subscription-grace` |
| dan posle gratis dana | `subscription-expired` |
| posle uplate | `subscription-extended` |

Kraj je efektivni – firme na promo-u dobijaju iste podsetnike pred kraj promo-a. Primaoci: email firme + email
vlasnika. Dupli mejlovi su nemogući (`fc_email_log`, UNIQUE). Ručno: Berza → Firme → „Pokreni podsetnike sada”.

Produkcija – pravi cron umesto WP crona:
```
define( 'DISABLE_WP_CRON', true );                     // wp-config.php
*/15 * * * * wget -q -O - https://transportnaberza.com/wp-cron.php?doing_wp_cron >/dev/null 2>&1
```
