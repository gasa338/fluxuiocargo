# Modul WHATSAPP – plaćena obaveštenja o novim utovarima

Preuzet iz projekta Smena (slanje preko Meta WhatsApp Cloud API-ja, format broja, dnevnik) i prerađen:
umesto obaveštenja o porukama u četu, **firma plaća paket i dobija nove utovare za svoju rutu**.

| Paket | Kada stiže | Cena |
|---|---|---|
| `instant` – Odmah | čim se objavi utovar za rutu (najviše N dnevno, podešava se) | Berza → WhatsApp → Paketi |
| `daily` – Dnevni pregled | jednom dnevno (npr. 08:00): broj novih utovara + link na filtriranu listu | 〃 |
| `multi` – Više puta dnevno | u više termina (npr. 08, 13, 18 h) | 〃 |

**Firma** (vlasnik ili administrator naloga): Moj nalog → **Obaveštenja** – paket, broj mobilnog, ruta
(države utovara i istovara, tip vozila), uključi/pauziraj, „Izaberi i plati”.

**Plaćanje**: za svaki paket virtuelan WooCommerce proizvod; u proizvodu (tab Opšte) izabrati „WhatsApp paket”
(i opciono „Pretplata – broj meseci”, prazno = 1). Plaćena porudžbina → paket važi do (danas ili nastavak) + N meseci,
mejl `wa-package`, upis u istoriju naloga.

**Slanje**: instant na `fc_listing_saved` (nov utovar); pregledi preko cron-a `fc_wa_cron` (svakog sata).
Na produkciji podesiti pravi cron servera (kao za podsetnike pretplate).

## Meta podešavanje (jednom)
1. business.facebook.com – poslovni nalog i potvrda firme.
2. developers.facebook.com – aplikacija „Business” + WhatsApp; broj pošiljaoca → **Phone number ID**.
3. System user → trajni token (`whatsapp_business_messaging`, `whatsapp_business_management`).
4. Dva šablona, kategorija Utility, jezik sr:
   - `utovar_odmah`: „Novi utovar na Transportnoj berzi: {{1}}, {{2}}. Detalji: {{3}}”
   - `utovari_pregled`: „Transportna berza: {{1}} novih utovara za {{2}}. Pogledaj: {{3}}”
5. Berza → WhatsApp: podaci, uključi, probna poruka.

Meta naplaćuje šablonske poruke po poruci – cene paketa treba da pokriju trošak.

Pretplata je u meta poljima firme (`_fc_wa_package`, `_fc_wa_phone`, `_fc_wa_filters`, `_fc_wa_active`, `_fc_wa_paid_until`, `_fc_wa_last_sent`, `_fc_wa_last_post`), opcije `fc_whatsapp`, `fc_wa_paketi`, `fc_wa_dnevnik`.
