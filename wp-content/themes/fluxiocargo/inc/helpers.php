<?php
/**
 * Opšte pomoćne funkcije koje koriste svi moduli.
 *
 * Funkcije:
 *  fc_table( $name )                 puno ime custom tabele (sa WP prefiksom)
 *  fc_system_pages()                 stranice aplikacije (ključ => naslov, slug, shortcode)
 *  fc_page_id( $key ) / fc_page_url  ID / URL stranice aplikacije (utovari, moj-nalog, ...)
 *  fc_current_page_key()             ključ trenutne stranice aplikacije ('' ako nije)
 *  fc_view( $name, $args )           ispisuje ekran iz views/ (ili modul/views/), $args u šablonu
 *  fc_view_html( $name, $args )      isto, ali vraća HTML kao string
 *  fc_generate_code( $len )          nasumična šifra oglasa (npr. "KX7QA")
 *  fc_date( $date, $format )         formatiranje datuma iz baze (Y-m-d) u d.m.Y
 *  fc_request( $key, $default )      čita i čisti vrednost iz $_REQUEST
 *  fc_request_array( $key )          čita niz iz $_REQUEST (multi select)
 *  fc_num( $value )                  decimalni broj iz forme ("3,5" -> 3.5)
 *  fc_icon( $name )                  inline SVG ikonica
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Boja iz palete theme.json (za mejlove i mesta gde CSS promenljive ne rade).
 *
 * @param string $slug primary|secondary|accent|base|white|muted|border|success …
 * @return string HEX.
 */
function fc_brand_color( $slug ) {
	static $palette = null;
	if ( null === $palette ) {
		$palette = array();
		$colors  = function_exists( 'wp_get_global_settings' ) ? wp_get_global_settings( array( 'color', 'palette' ) ) : array();
		foreach ( array( 'default', 'theme', 'custom' ) as $origin ) {
			foreach ( (array) ( $colors[ $origin ] ?? array() ) as $c ) {
				$palette[ $c['slug'] ] = $c['color'];
			}
		}
	}
	$fallback = array( 'primary' => '#4262FF', 'secondary' => '#050038', 'accent' => '#FFD02F', 'base' => '#FAFAFA', 'white' => '#FFFFFF', 'muted' => '#5B5D7A', 'border' => '#E6E8F2', 'success' => '#15803D' );
	return $palette[ $slug ] ?? ( $fallback[ $slug ] ?? '#4262FF' );
}

/**
 * Vraća puno ime custom tabele, npr. fc_table('loads') => wp_fc_loads.
 *
 * @param string $name Kratko ime tabele bez prefiksa.
 * @return string
 */
function fc_table( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'fc_' . $name;
}

/**
 * Stranice aplikacije: ključ => [naslov, slug, shortcode ekrana].
 * Prave se pri aktivaciji teme (inc/setup.php) sa sadržajem [shortcode] i šablonom
 * "Ekran aplikacije (bez naslova)". Moduli dodaju svoje stranice filterom (npr. dashboard/).
 * Koja WP stranica je koja može da se promeni u Berza → Podešavanja → Stranice.
 *
 * @return array
 */
function fc_system_pages() {
	return apply_filters(
		'fc_system_pages',
		array(
			'loads'      => array( __( 'Utovari', 'fluxiocargo' ), 'utovari', 'fc_utovari' ),
			'trucks'     => array( __( 'Slobodni kamioni', 'fluxiocargo' ), 'slobodni-kamioni', 'fc_kamioni' ),
			'warehouses' => array( __( 'Skladišta', 'fluxiocargo' ), 'skladista', 'fc_skladista' ),
			'services'   => array( __( 'Ostale usluge', 'fluxiocargo' ), 'usluge', 'fc_usluge' ),
			'pricing'    => array( __( 'Cenovnik', 'fluxiocargo' ), 'cenovnik', 'fc_pretplata' ),
			'contact'    => array( __( 'Kontakt', 'fluxiocargo' ), 'kontakt', 'fc_kontakt' ),
			'login'      => array( __( 'Prijava', 'fluxiocargo' ), 'prijava', 'fc_prijava' ),
			'register'   => array( __( 'Registracija', 'fluxiocargo' ), 'registracija', 'fc_registracija' ),
		)
	);
}

/**
 * ID sistemske stranice.
 *
 * @param string $key Ključ iz fc_system_pages().
 * @return int
 */
function fc_page_id( $key ) {
	$pages = get_option( 'fc_pages', array() );
	return isset( $pages[ $key ] ) ? (int) $pages[ $key ] : 0;
}

/**
 * URL sistemske stranice, opciono sa query argumentima.
 *
 * @param string $key  Ključ stranice.
 * @param array  $args Query argumenti.
 * @return string
 */
function fc_page_url( $key, $args = array() ) {
	$id  = fc_page_id( $key );
	$url = $id ? get_permalink( $id ) : home_url( '/' );
	return $args ? add_query_arg( $args, $url ) : $url;
}

/**
 * Da li je trenutna stranica sistemska stranica sa datim ključem.
 *
 * @param string $key Ključ stranice.
 * @return bool
 */
function fc_is_page( $key ) {
	$id = fc_page_id( $key );
	return $id && is_page( $id );
}

/**
 * Ključ trenutne stranice aplikacije ('' ako trenutna stranica nije stranica aplikacije).
 *
 * @return string
 */
function fc_current_page_key() {
	if ( ! is_page() ) {
		return '';
	}
	$key = array_search( get_queried_object_id(), array_map( 'intval', (array) get_option( 'fc_pages', array() ) ), true );
	return false === $key ? '' : (string) $key;
}

/**
 * Ispisuje ekran/deo ekrana. Ime:
 *   'partials/naslov'        -> views/partials/naslov.php
 *   'pocetna'                -> views/pocetna.php
 *   'berza/views/lista'      -> berza/views/lista.php (ekrani modula, putanja od korena teme)
 *
 * U šablonu su podaci dostupni kao $args['kljuc'].
 * Child tema može da pregazi bilo koji ekran istom putanjom (locate_template).
 *
 * @param string $name Putanja bez .php.
 * @param array  $args Podaci za šablon.
 */
function fc_view( $name, $args = array() ) {
	$name = trim( (string) $name, '/' );
	if ( '' === $name || false !== strpos( $name, '..' ) ) {
		return;
	}
	$file = locate_template( 'views/' . $name . '.php' );
	if ( ! $file ) {
		$file = locate_template( $name . '.php' );
	}
	if ( ! $file ) {
		return;
	}
	( static function ( $__file, $args ) {
		include $__file;
	} )( $file, (array) $args );
}

/**
 * Isto kao fc_view(), ali vraća HTML.
 *
 * @param string $name Putanja.
 * @param array  $args Podaci.
 * @return string
 */
function fc_view_html( $name, $args = array() ) {
	ob_start();
	fc_view( $name, $args );
	return ob_get_clean();
}
/**
 * Nasumična šifra (velika slova + brojevi, bez slova koja liče na brojeve).
 *
 * @param int $length Dužina.
 * @return string
 */
function fc_generate_code( $length = 6 ) {
	$chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
	$code  = '';
	for ( $i = 0; $i < $length; $i++ ) {
		$code .= $chars[ wp_rand( 0, strlen( $chars ) - 1 ) ];
	}
	return $code;
}

/**
 * Formatira datum iz baze. Prazan ili "0000-00-00" vraća ''.
 *
 * @param string $date   Datum (Y-m-d ili Y-m-d H:i:s).
 * @param string $format PHP format.
 * @return string
 */
function fc_date( $date, $format = 'd.m.Y' ) {
	if ( empty( $date ) || str_starts_with( $date, '0000' ) ) {
		return '';
	}
	return date_i18n( $format, strtotime( $date ) );
}

/**
 * Čita jednu tekstualnu vrednost iz zahteva (GET/POST) i čisti je.
 *
 * @param string $key     Ime polja.
 * @param mixed  $default Podrazumevano.
 * @return mixed
 */
function fc_request( $key, $default = '' ) {
	if ( ! isset( $_REQUEST[ $key ] ) || is_array( $_REQUEST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return $default;
	}
	return sanitize_text_field( wp_unslash( $_REQUEST[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification
}

/**
 * Čita niz vrednosti iz zahteva (npr. name="from[]").
 *
 * @param string $key Ime polja.
 * @return array
 */
function fc_request_array( $key ) {
	if ( empty( $_REQUEST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return array();
	}
	$values = (array) wp_unslash( $_REQUEST[ $key ] ); // phpcs:ignore WordPress.Security.NonceVerification
	$values = array_map( 'sanitize_text_field', $values );
	return array_values( array_filter( $values, 'strlen' ) );
}

/**
 * Pretvara unos iz forme u broj (prihvata zarez kao decimalni separator).
 *
 * @param mixed $value Vrednost.
 * @return float
 */
function fc_num( $value ) {
	$value = str_replace( ',', '.', (string) $value );
	return is_numeric( $value ) ? (float) $value : 0.0;
}

/**
 * Formatira broj bez suvišnih nula (24.00 -> 24, 13.60 -> 13.6).
 *
 * @param mixed $value Broj.
 * @return string
 */
function fc_format_num( $value ) {
	if ( '' === $value || null === $value ) {
		return '';
	}
	return rtrim( rtrim( number_format( (float) $value, 2, '.', '' ), '0' ), '.' );
}

/**
 * Validan datum u formatu Y-m-d ili null.
 *
 * @param string $value Unos.
 * @return string|null
 */
function fc_clean_date( $value ) {
	$d = DateTime::createFromFormat( 'Y-m-d', (string) $value );
	return ( $d && $d->format( 'Y-m-d' ) === $value ) ? $value : null;
}

/**
 * Inline SVG ikonice (Heroicons outline). Dodavanje nove ikonice = novi red u nizu.
 *
 * @param string $name  Ime ikonice.
 * @param string $class CSS klase.
 * @return string
 */
function fc_icon( $name, $class = 'w-5 h-5' ) {
	$paths = array(
		'truck'    => 'M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12',
		'box'      => 'm20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z',
		'building' => 'M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Z',
		'user'     => 'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z',
		'plus'     => 'M12 4.5v15m7.5-7.5h-15',
		'filter'   => 'M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v1.044a2.25 2.25 0 0 1-.659 1.591l-5.432 5.432a2.25 2.25 0 0 0-.659 1.591v2.927a2.25 2.25 0 0 1-1.244 2.013L9.75 21v-6.568a2.25 2.25 0 0 0-.659-1.591L3.659 7.409A2.25 2.25 0 0 1 3 5.818V4.774c0-.54.384-1.006.917-1.096A48.32 48.32 0 0 1 12 3Z',
		'lock'     => 'M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z',
		'arrow'    => 'M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3',
		'phone'    => 'M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z',
		'mail'     => 'M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75',
		'trash'    => 'm14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0',
		'edit'     => 'm16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125',
		'eye'      => 'M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
		'check'    => 'm4.5 12.75 6 6 9-13.5',
		'calendar' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5',
		'menu'     => 'M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5',
		'x'        => 'M6 18 18 6M6 6l12 12',
		'refresh'  => 'M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99',
		'card'     => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z',
		'home'     => 'm2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25',
		'logout'   => 'M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9',
		'key'      => 'M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z',
		'doc'      => 'M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z',
		'help'     => 'M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z',
		'book'     => 'M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25',
		'briefcase' => 'M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 0 0 .75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 0 0-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0 1 12 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 0 1-.673-.38m0 0A2.18 2.18 0 0 1 3 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 0 1 3.413-.387m7.5 0V5.25A2.25 2.25 0 0 0 13.5 3h-3a2.25 2.25 0 0 0-2.25 2.25v.894m7.5 0a48.667 48.667 0 0 0-7.5 0M12 12.75h.008v.008H12v-.008Z',
		'send'     => 'M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5',
		'pin'      => 'M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z',
		'printer'  => 'M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z',
	);
	$paths = apply_filters( 'fc_icons', $paths );
	if ( empty( $paths[ $name ] ) ) {
		return '';
	}
	return sprintf(
		'<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="%s" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="%s"/></svg>',
		esc_attr( $class ),
		esc_attr( $paths[ $name ] )
	);
}
