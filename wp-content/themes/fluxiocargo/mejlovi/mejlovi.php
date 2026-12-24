<?php
/**
 * Modul MEJLOVI (folder mejlovi/) – pregled i podešavanje SVIH mejlova aplikacije na jednom mestu
 * (Berza → Mejlovi), po uzoru na WooCommerce → Podešavanja → Imejlovi.
 *
 *   mejlovi/mejlovi.php      – ovaj fajl: učitavanje
 *   mejlovi/inc/tipovi.php   – SPISAK mejlova (naziv, primalac, kada, grupa, primer za pregled) + podešavanja
 *   mejlovi/inc/slanje.php   – primena podešavanja na fc_send_email() (uključen, naslov, zaglavlje, tekst), dnevnik
 *   mejlovi/inc/admin.php    – Berza → Mejlovi: lista, izmena, pregled, probni mejl, dnevnik, podešavanja
 *   mejlovi/README.md        – dokumentacija
 *
 * NAČIN SLANJA (SMTP / API) NIJE deo teme: mejlove šalje wp_mail() preko servera, a isporuku preuzima
 * server ili servis (Brevo, Postmark, SES…) preko svog dodatka ili podešavanja servera.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

foreach ( array( 'tipovi', 'slanje', 'admin' ) as $fc_mejl_deo ) {
	require_once FC_DIR . '/mejlovi/inc/' . $fc_mejl_deo . '.php';
}
