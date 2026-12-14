# Pretplata, naplata (WooCommerce) i podsetnici

Fajlovi: `inc/subscriptions/subscription.php`, `woocommerce.php`, `reminders.php`,
mejlovi u `templates/emails/subscription-*.php`.

## Pravila

| Pravilo | Vrednost | Gde se menja |
|---|---|---|
| Naplata | isključivo online, preko WooCommerce-a | – |
| Jedna uplata | 1 mesec (ili broj meseci na proizvodu) | proizvod > „Pretplata – broj meseci” |
| Gratis period posle isteka | **2 dana** | Berza > Podešavanja > Pretplata > `grace_days` |
| Probni period nove registracije | 15 dana (0 = bez) | `trial_days` |
| Podsetnik pre isteka | 7, 3 i 1 dan | `reminder_days` |

Pretplata se vodi na firmi: `fc_companies.subscription_until` = **poslednji dan važenja**.

## Statusi (`fc_subscription_status()`)

```
           registracija            uplata
               │                     │
   ──────── trial ────────┬─────── active ────────┬── grace (2 dana) ──┬── expired
                          │                        │                    │
                    (nema uplata)            subscription_until   + grace_days
```

| Status | Pristup berzi |
|---|---|
| `trial` | pun |
| `active` | pun |
| `grace` | pun + crveni baner „platite do …” |
| `expired` | samo prijava, „Moj nalog” i plaćanje |

## Od kog datuma se računa produženje (`fc_extend_subscription()`)

- Pretplata aktivna, probna ili u gratis periodu → **nastavlja se** od `subscription_until + 1 dan`
  (korisnik ne gubi dane; uplata u gratis periodu ne poklanja 2 dana).
- Pretplata istekla → od **danas**.
- Kraj = početak + N meseci − 1 dan, bez „prelivanja” meseca (31.01. + 1 mesec = 28.02.).

Svako produženje: upis u `fc_payments`, mejl „Pretplata je produžena”, hook `fc_subscription_extended`.

## WooCommerce tok

1. Admin napravi virtuelan proizvod, upiše **„Pretplata – broj meseci” = 1** i izabere ga u opcijama.
2. Dugme „Plati / Produži” = `fc_renew_url()` → `checkout/?fc_renew=ID`:
   korpa se prazni, dodaje se proizvod, ide se pravo na plaćanje. Gost se prvo šalje na prijavu.
3. Na checkout-u: porudžbina dobija `_fc_company_id`, a polja računa se popunjavaju podacima firme.
4. Kad porudžbina pređe u **processing** ili **completed** (plaćeno) → `fc_wc_apply_subscription()`
   produžava pretplatu **tačno jednom** (meta `_fc_subscription_applied`) i dodaje belešku u porudžbinu.
5. Uplata na račun (BACS) se primenjuje tek kad admin označi porudžbinu kao plaćenu.

Refund/otkazivanje se ne vraća automatski – admin ispravi datum u **Berza > Firme**.

## Ručna uplata

**Berza > Firme > (firma) > Ručna uplata**: broj meseci, iznos, napomena → isto pravilo kao online uplata,
upisuje se kao `source = manual`.

## Mejlovi (cron `fc_daily_cron`, svaki dan u 07:00)

| Kada | Šablon | Primer naslova |
|---|---|---|
| 7, 3, 1 dan pre isteka | `subscription-reminder` | „Vaša pretplata ističe za 3 dana” |
| na dan isteka | `subscription-reminder` | „Vaša pretplata ističe danas” |
| 1. i 2. gratis dan | `subscription-grace` | „Pretplata je istekla - nalog radi još kratko” |
| dan posle gratis perioda | `subscription-expired` | „Pristup berzi je obustavljen” |
| posle svake uplate | `subscription-extended` | „Pretplata je produžena - hvala!” |

Primaoci: zvanični email firme + email vlasnika (`fc_company_emails()`).
Duplikati su nemogući: `fc_email_log` ima UNIQUE (firma, tip, datum isteka) i upis ide pre slanja.

Ručno pokretanje (test): **Berza > Firme > „Pokreni podsetnike sada”**.

### Cron na produkciji

WordPress cron radi samo kad neko poseti sajt. Za tačno slanje:
```
# wp-config.php
define( 'DISABLE_WP_CRON', true );

# crontab servera (svakih 15 min)
*/15 * * * * wget -q -O - https://transportnaberza.com/wp-cron.php?doing_wp_cron >/dev/null 2>&1
```
Za pouzdanu isporuku mejlova preporučuje se SMTP plugin (npr. WP Mail SMTP).
