# Modul MEJLOVI

Pregled i podešavanje **svih mejlova aplikacije** na jednom mestu: **Berza → Mejlovi**
(po uzoru na WooCommerce → Podešavanja → Imejlovi). Preuzeto iz projekta Smena i prilagođeno berzi.

> Način slanja (SMTP / API / provera porta) je namerno **izbačen**: tema samo poziva `wp_mail()`,
> a isporuku radi server ili servis (Brevo, Postmark, Amazon SES…) preko svog dodatka ili podešavanja servera.

| Tab | Šta radi |
|---|---|
| **Mejlovi** | spisak svih mejlova: status, grupa, primalac, kada se šalje, broj poslatih, „Uredi” i „Pregled”; ispod WooCommerce mejlovi sa linkom na njihova podešavanja |
| Izmena mejla | uključen/isključen, **naslov**, **zaglavlje**, **tekst** sa oznakama (`{ime}`, `{firma}`, `{sadrzaj}`, `{sajt}`, `{url}`), pregled, probni mejl na adresu administratora, „Vrati podrazumevano” |
| **Poslato** | dnevnik poslednjih 300 mejlova: vreme, vrsta, primalac, naslov, status (poslat / greška / isključen) |
| **Podešavanja** | format (HTML u brend bojama ili običan tekst), ime i adresa pošiljaoca, podnožje |

## Kako radi

Svaki mejl je PHP šablon `views/mejlovi/{ključ}.php` (postavlja `$subject`, ispisuje telo). `fc_send_email( $za, $ključ, $args )`:

1. ako je mejl isključen → ne šalje, upis „isključen” u dnevnik;
2. renderuje šablon (`fc_email_render()`), primenjuje izmene iz administracije (`fc_mejl_primeni()`):
   sopstveni tekst admina može da sadrži `{sadrzaj}` = ceo sadržaj šablona (detalji, dugmad);
3. umotava u `views/mejlovi/layout.php` (boje iz `theme.json`), šalje `wp_mail()`, upisuje u dnevnik.

## Mejlovi (16)

Nalog: `activation`, `welcome`, `member-invite`, `member-role`, `admin-new-company` ·
Pretplata: `subscription-reminder`, `subscription-grace`, `subscription-expired`, `subscription-extended`,
`auto-renew-changed`, `auto-renew-invoice` · Oglasi: `application-new`, `application-status`, `listing-claimed`,
`follow-new-listing` · Obaveštenja: `wa-package`.

Novi mejl: šablon u `views/mejlovi/` + red u `inc/tipovi.php` (ili filter `fc_mejl_tipovi`) sa primerom za pregled.

Opcije: `fc_mejlovi` (po mejlu), `fc_mejl_podesavanja`, `fc_mejl_dnevnik` (bez autoload-a).
