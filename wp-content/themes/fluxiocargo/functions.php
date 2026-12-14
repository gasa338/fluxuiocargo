<?php
/**
 * Fluxiocargo - glavni fajl teme.
 *
 * Ovaj fajl ne sadrži logiku. Samo definiše konstante i učitava module
 * iz foldera inc/. Svaka funkcionalnost živi u svom fajlu/folderu:
 *
 *   inc/core/          osnova teme (setup, assets, helperi, opcije teme, aktivacija)
 *   inc/data/          statični podaci (države)
 *   inc/database/      kreiranje tabela, šifarnici (lookups), početni podaci
 *   inc/accounts/      firme, članovi, registracija, prijava, profil, vozni park
 *   inc/listings/      oglasi: utovari (loads), slobodni kamioni (trucks), skladišta (warehouses)
 *   inc/subscriptions/ pretplata, WooCommerce naplata, podsetnici (cron)
 *   inc/emails/        slanje HTML mejlova preko šablona iz templates/emails/
 *   inc/seo/           Yoast SEO integracija
 *   inc/forms/         Contact Form 7 integracija
 *   inc/admin/         admin stranice (firme, oglasi, šifarnici)
 *
 * Dokumentacija: docs/README.md
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

define( 'FC_VERSION', '1.0.0' );
define( 'FC_DB_VERSION', '1.0.0' ); // Povećati kada se menja struktura tabela (inc/database/schema.php).
define( 'FC_DIR', get_template_directory() );
define( 'FC_URI', get_template_directory_uri() );

/**
 * Lista modula koji se učitavaju. Redosled je bitan: core i database prvi.
 * Novi modul = novi fajl + jedan red ovde.
 */
$fc_modules = array(
	// Osnova.
	'inc/core/helpers.php',
	'inc/core/options.php',
	'inc/core/setup.php',
	'inc/core/assets.php',
	'inc/core/notices.php',
	'inc/core/form-fields.php',
	'inc/core/activation.php',

	// Podaci i baza.
	'inc/data/countries.php',
	'inc/database/schema.php',
	'inc/database/lookups.php',
	'inc/database/seed.php',

	// Nalozi.
	'inc/accounts/companies.php',
	'inc/accounts/access.php',
	'inc/accounts/registration.php',
	'inc/accounts/login.php',
	'inc/accounts/profile.php',
	'inc/accounts/vehicles.php',

	// Oglasi.
	'inc/listings/common.php',
	'inc/listings/distance.php',
	'inc/listings/loads.php',
	'inc/listings/trucks.php',
	'inc/listings/warehouses.php',
	'inc/listings/handlers.php',
	'inc/listings/ajax.php',

	// Pretplata i naplata.
	'inc/subscriptions/subscription.php',
	'inc/subscriptions/woocommerce.php',
	'inc/subscriptions/reminders.php',

	// Mejlovi, SEO, forme.
	'inc/emails/mailer.php',
	'inc/seo/yoast.php',
	'inc/forms/cf7.php',
);

foreach ( $fc_modules as $fc_module ) {
	require_once FC_DIR . '/' . $fc_module;
}

// Admin moduli se učitavaju samo u administraciji.
if ( is_admin() ) {
	require_once FC_DIR . '/inc/admin/menu.php';
	require_once FC_DIR . '/inc/admin/companies.php';
	require_once FC_DIR . '/inc/admin/listings.php';
	require_once FC_DIR . '/inc/admin/lookups.php';
}

/**
 * Hook za child temu / dodatke: sve funkcije teme su učitane.
 */
do_action( 'fc_loaded' );
