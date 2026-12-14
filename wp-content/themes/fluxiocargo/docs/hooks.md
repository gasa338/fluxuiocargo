# Hookovi teme

Tema je napravljena da se proširuje bez menjanja postojećih fajlova – iz child teme, plugina
ili novog modula u `inc/`. Svi hookovi imaju prefiks `fc_`.

## Actions (događaji)

| Hook | Argumenti | Kada |
|---|---|---|
| `fc_loaded` | – | sve funkcije teme su učitane |
| `fc_theme_activated` | – | posle aktivacije teme |
| `fc_db_installed` | – | posle kreiranja/ažuriranja tabela |
| `fc_registered` | `$user_id, $company_id, $data` | nova registracija |
| `fc_account_activated` | `$user_id` | klik na aktivacioni link |
| `fc_logged_in` | `$user` | prijava preko stranice „Prijava” |
| `fc_company_created` / `fc_company_updated` | `$id, $data` | |
| `fc_member_added` | `$user_id, $company_id, $role` | |
| `fc_member_removed` | `$user_id, $company_id` | |
| `fc_vehicle_saved` / `fc_vehicle_deleted` | `$id[, $data]` | |
| `fc_load_saved` | `$id, $data, $is_new` | utovar sačuvan |
| `fc_truck_saved` | `$id, $data, $is_new` | |
| `fc_warehouse_saved` | `$id, $data, $is_new` | |
| `fc_listing_deleted` | `$kind, $id` | bilo koji oglas obrisan |
| `fc_subscription_extended` | `$company_id, $until, $payment_id, $args` | pretplata produžena (WooCommerce ili ručno) |
| `fc_wc_subscription_applied` | `$order, $company_id, $until` | primenjena WooCommerce porudžbina |
| `fc_subscription_email_sent` | `$company, $type, $days_left` | poslat podsetnik |

## Filters (izmene vrednosti)

| Hook | Šta menja |
|---|---|
| `fc_system_pages` | lista sistemskih stranica |
| `fc_option_fields` | polja opcija teme (dodavanje novih opcija) |
| `fc_notice_messages` | tekstovi poruka (`?fc_notice=`) |
| `fc_company_types` | tipovi naloga |
| `fc_countries` | lista država |
| `fc_lookup_groups`, `fc_default_lookups` | šifarnici |
| `fc_listing_kinds` | vrste oglasa (nazivi, tabele, stranice) |
| `fc_contact_prefs`, `fc_currencies` | izbori u formama |
| `fc_dashboard_tabs` | tabovi „Moj nalog” |
| `fc_home_sections` | sekcije početne strane i redosled |
| `fc_user_has_access` | da li korisnik ima pristup berzi |
| `fc_user_can_view_details` | da li vidi detalje/kontakt |
| `fc_user_can_post` | da li sme da objavi oglas (`$kind`, `$company`) |
| `fc_user_can_manage_listing` | izmena/brisanje oglasa |
| `fc_guests_can_see_list` | gosti vide listu |
| `fc_register_validate` | dodatna validacija registracije (vrati kod greške) |
| `fc_login_redirect_url` | gde ide korisnik posle prijave |
| `fc_load_data`, `fc_truck_data`, `fc_warehouse_data` | podaci oglasa pre upisa |
| `fc_query_loads_where`, `fc_query_trucks_where`, `fc_query_warehouses_where` | WHERE uslovi pretrage |
| `fc_listing_save_callback` | funkcija koja čuva oglas određene vrste |
| `fc_calculate_distance` | drugi servis za kilometražu (vrati broj km) |
| `fc_subscription_status` | status pretplate |
| `fc_subscription_new_until` | novi datum isteka pri produženju |
| `fc_company_emails` | adrese za obaveštenja o pretplati |
| `fc_email_args`, `fc_email_headers`, `fc_email_from_name`, `fc_email_from_address` | mejlovi |
| `fc_is_private_page` | noindex stranice |
| `fc_icons` | dodavanje SVG ikonica |
| `fc_db_schema` | dodatne tabele |

## Primeri

**Vozač ne može da objavi utovar (samo kamion):**
```php
add_filter( 'fc_user_can_post', function ( $can, $kind, $company ) {
	if ( $company && 'driver' === $company->type && 'load' === $kind ) {
		return false;
	}
	return $can;
}, 10, 3 );
```

**Novi tab na „Moj nalog”:**
```php
add_filter( 'fc_dashboard_tabs', function ( $tabs ) {
	// ključ => [ naziv, ikonica, template-part, samo za vlasnika ]
	$tabs['stats'] = array( 'Statistika', 'eye', 'dashboard/stats', false );
	return $tabs;
} );
// + fajl template-parts/dashboard/stats.php
```

**Obaveštenje administratoru kad stigne uplata:**
```php
add_action( 'fc_subscription_extended', function ( $company_id, $until ) {
	wp_mail( get_option( 'admin_email' ), 'Nova uplata', fc_get_company( $company_id )->name . ' do ' . $until );
}, 10, 2 );
```

**Nova opcija teme:**
```php
add_filter( 'fc_option_fields', function ( $tabs ) {
	$tabs['exchange']['fields']['max_loads_per_day'] = array(
		'type' => 'number', 'label' => 'Max. utovara dnevno', 'default' => 50,
	);
	return $tabs;
} );
// čitanje: fc_option( 'max_loads_per_day' )
```
