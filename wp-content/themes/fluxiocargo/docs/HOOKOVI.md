# Hookovi teme

Tema se proširuje bez menjanja postojećih fajlova – iz child teme, plugina ili novog fajla u modulu.
Svi hookovi imaju prefiks `fc_`.

## Actions (događaji)

| Hook | Argumenti | Kada |
|---|---|---|
| `fc_loaded` | – | sve funkcije teme su učitane (kraj `functions.php`) |
| `fc_theme_activated` | – | posle aktivacije teme |
| `fc_db_installed` | – | posle kreiranja/ažuriranja tabela (i nadogradnje) |
| `fc_registered` | `$user_id, $company_id, $data` | nova registracija |
| `fc_account_activated` | `$user_id` | klik na aktivacioni link |
| `fc_logged_in` | `$user` | prijava preko stranice „Prijava” |
| `fc_company_created` / `fc_company_updated` | `$id, $data` | |
| `fc_member_added` / `fc_member_removed` | `$user_id, $company_id[, $role]` | |
| `fc_vehicle_saved` / `fc_vehicle_deleted` | `$id[, $data]` | |
| `fc_load_saved`, `fc_truck_saved`, `fc_warehouse_saved`, `fc_service_saved` | `$id, $data, $is_new` | oglas sačuvan kroz formu |
| `fc_listing_saved` | `$id, $kind, $is_new, $clean` | bilo koji oglas upisan (post + red u tabeli) – i kod uvoza |
| `fc_listing_deleted` | `$kind, $id` | oglas obrisan (otpad) |
| `fc_listing_promoted` | `$id, $until, $hours` | oglas istaknut |
| `fc_application_created` | `$id, $row, $type` | prijava (`apply`) ili preuzimanje (`claim`) |
| `fc_application_status_changed` | `$id, $status` | prijava prihvaćena / odbijena / povučena |
| `fc_listing_claimed` / `fc_listing_reopened` | `$post_id, $company_id[, $type]` | oglas zatvoren / ponovo otvoren |
| `fc_subscription_extended` | `$company_id, $until, $payment_id, $args` | pretplata produžena |
| `fc_wc_subscription_applied` | `$order, $company_id, $until` | primenjena WooCommerce porudžbina |
| `fc_subscription_email_sent` | `$company, $type, $days_left` | poslat podsetnik |

## Filters

| Hook | Šta menja |
|---|---|
| `fc_system_pages` | stranice aplikacije: ključ => [naslov, slug, shortcode] (moduli dodaju svoje) |
| `fc_shortcodes` | ekrani: shortcode => [view, podrazumevani argumenti] |
| `fc_ekran_html` | HTML ekrana (`$html, $view, $tag`) – npr. okvir kontrolne table |
| `fc_zasticene_stranice` | ključevi stranica koje traže prijavu |
| `fc_seo_noindex_stranice` | ključevi stranica koje se ne indeksiraju |
| `fc_dashboard_tabs` | tabovi „Moj nalog”: [naziv, ikonica, stranica, samo vlasnik, shortcode, view, argumenti] |
| `fc_home_sections` | sekcije početne strane |
| `fc_info_stranice` | informativne stranice: slug => [naslov, šablon] |
| `fc_option_fields` | polja opcija teme |
| `fc_notice_messages` | tekstovi poruka `?fc_notice=` |
| `fc_company_types`, `fc_countries`, `fc_contact_prefs`, `fc_currencies` | liste izbora |
| `fc_lookup_groups`, `fc_default_lookups` | šifarnici |
| `fc_listing_kinds` | vrste oglasa (CPT, URL, tabela, stranice, nazivi) |
| `fc_listing_post_type_args` | argumenti `register_post_type` |
| `fc_listing_row` | objekat oglasa za šablone (`$row, $post`) |
| `fc_listing_title` | naslov oglasa |
| `fc_listing_multi_meta` | polja sa više vrednosti (tabela zahteva) |
| `fc_listing_query_where` | WHERE uslovi bilo koje pretrage (`$where, $kind, $args`) |
| `fc_query_loads_where`, `fc_query_trucks_where`, `fc_query_warehouses_where`, `fc_query_services_where` | uslovi pretrage po vrsti (`$where, $filters`) |
| `fc_load_data`, `fc_truck_data`, `fc_warehouse_data`, `fc_service_data` | podaci oglasa pre upisa |
| `fc_listing_save_callback` | funkcija koja čuva vrstu oglasa |
| `fc_user_has_access`, `fc_user_can_view_details`, `fc_user_can_post`, `fc_user_can_manage_listing`, `fc_guests_can_see_list` | pristup |
| `fc_applications_enabled`, `fc_company_can_claim`, `fc_user_can_apply`, `fc_user_can_claim` | prijave i preuzimanje |
| `fc_promo_applies_to` | da li generalni promo važi za firmu |
| `fc_subscription_status`, `fc_subscription_new_until`, `fc_company_emails` | pretplata |
| `fc_register_validate`, `fc_login_redirect_url` | nalog |
| `fc_calculate_distance` | drugi servis za kilometražu |
| `fc_email_args`, `fc_email_headers`, `fc_email_from_name`, `fc_email_from_address` | mejlovi |
| `fc_is_private_page`, `fc_seo_json_ld`, `fc_seo_opis_sajta` | SEO |
| `fc_uvoz_koraci` | koraci migracije |
| `fc_icons`, `fc_places_stranice`, `fc_db_schema` | ikonice, stranice sa Google Places, dodatne tabele |

## Primeri

**Vozač ne može da objavi utovar:**
```php
add_filter( 'fc_user_can_post', function ( $can, $kind, $company ) {
	return ( $company && 'driver' === $company->type && 'load' === $kind ) ? false : $can;
}, 10, 3 );
```

**Nov tab na „Moj nalog” (posebna stranica, okvir se dodaje sam):**
```php
add_filter( 'fc_dashboard_tabs', function ( $tabs ) {
	$tabs['stats'] = array( 'Statistika', 'eye', 'stats', false, 'fc_statistika', 'dashboard/views/statistika', array() );
	return $tabs;
} );
// + fajl dashboard/views/statistika.php; stranica se pravi pri sledećoj nadogradnji baze ili aktivaciji.
```

**Dodatni uslov pretrage utovara (samo sa cenom):**
```php
add_filter( 'fc_query_loads_where', function ( $where ) {
	$where[] = 'l.price > 0';
	return $where;
} );
```
