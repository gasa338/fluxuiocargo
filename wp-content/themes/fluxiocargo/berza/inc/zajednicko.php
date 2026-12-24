<?php
/**
 * Zajedničke funkcije za sve vrste oglasa.
 *
 * Svaka vrsta oglasa je ZASEBAN Custom Post Type (inc/listings/storage.php):
 *
 *   load       fc_load        Utovari (ponuda tereta)
 *   truck      fc_truck       Slobodni kamioni (ponuda tovarnog prostora)
 *   warehouse  fc_warehouse   Skladišta
 *   service    fc_service     Ostale usluge (carinjenje, špedicija, osiguranje ...)
 *
 * Nova vrsta = novi red u fc_listing_kinds() + fajl sa fc_save_{kind}/fc_query_{kind}s
 * + šabloni listings/{form,table,detail,filters}-{kind}.php + sistemska stranica.
 *
 *   fc_listing_kinds()                    opis vrsta oglasa
 *   fc_get_listing( $kind, $id )          jedan oglas (objekat "row")
 *   fc_delete_listing( $kind, $id )       "meko" brisanje (post ide u otpad)
 *   fc_count_view( $kind, $row )          +1 pregled (ne računa vlasnika)
 *   fc_listing_contact( $row )            podaci o firmi i korisniku koji je objavio oglas
 *   fc_contact_prefs() / fc_currencies()
 *   fc_current_page_num() / fc_per_page()
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Vrste oglasa.
 *
 * Ključevi:
 *   post_type   CPT
 *   slug        URL oglasa (/utovar/beograd-minhen-kx7qa2/)
 *   page        ključ sistemske stranice sa listom
 *   tab         tab na "Moj nalog"
 *   days_back   opcija "prikazuj X dana unazad" ('' = bez ograničenja)
 *
 * @return array
 */
function fc_listing_kinds() {
	return apply_filters(
		'fc_listing_kinds',
		array(
			'load'      => array(
				'post_type' => 'fc_load',
				'slug'      => 'utovar',
				'table'     => 'loads',
				'page'      => 'loads',
				'tab'       => 'loads',
				'days_back' => 'loads_days_back',
				'icon'      => 'box',
				'label'     => __( 'Utovar', 'fluxiocargo' ),
				'plural'    => __( 'Utovari', 'fluxiocargo' ),
				'mine'      => __( 'Moji utovari', 'fluxiocargo' ),
				'add'       => __( 'Objavi teret', 'fluxiocargo' ),
				'saved'     => 'load_saved',
				'deleted'   => 'load_deleted',
			),
			'truck'     => array(
				'post_type' => 'fc_truck',
				'slug'      => 'slobodan-kamion',
				'table'     => 'trucks',
				'page'      => 'trucks',
				'tab'       => 'trucks',
				'days_back' => 'trucks_days_back',
				'icon'      => 'truck',
				'label'     => __( 'Slobodan kamion', 'fluxiocargo' ),
				'plural'    => __( 'Slobodni kamioni', 'fluxiocargo' ),
				'mine'      => __( 'Moji kamioni', 'fluxiocargo' ),
				'add'       => __( 'Objavi slobodan kamion', 'fluxiocargo' ),
				'saved'     => 'truck_saved',
				'deleted'   => 'truck_deleted',
			),
			'warehouse' => array(
				'post_type' => 'fc_warehouse',
				'slug'      => 'skladiste',
				'table'     => 'warehouses',
				'page'      => 'warehouses',
				'tab'       => 'warehouses',
				'days_back' => '',
				'icon'      => 'building',
				'label'     => __( 'Skladište', 'fluxiocargo' ),
				'plural'    => __( 'Skladišta', 'fluxiocargo' ),
				'mine'      => __( 'Moja skladišta', 'fluxiocargo' ),
				'add'       => __( 'Objavi skladište', 'fluxiocargo' ),
				'saved'     => 'warehouse_saved',
				'deleted'   => 'warehouse_deleted',
			),
			'service'   => array(
				'post_type' => 'fc_service',
				'slug'      => 'usluga',
				'table'     => 'services',
				'page'      => 'services',
				'tab'       => 'services',
				'days_back' => '',
				'icon'      => 'key',
				'label'     => __( 'Usluga', 'fluxiocargo' ),
				'plural'    => __( 'Ostale usluge', 'fluxiocargo' ),
				'mine'      => __( 'Moje usluge', 'fluxiocargo' ),
				'add'       => __( 'Objavi uslugu', 'fluxiocargo' ),
				'saved'     => 'service_saved',
				'deleted'   => 'service_deleted',
			),
		)
	);
}

/**
 * Podaci o vrsti oglasa.
 *
 * @param string $kind load|truck|warehouse|service.
 * @return array|null
 */
function fc_listing_kind( $kind ) {
	$kinds = fc_listing_kinds();
	return $kinds[ $kind ] ?? null;
}

/**
 * Vrsta oglasa po tabu na "Moj nalog" (loads -> load).
 *
 * @param string $tab Tab.
 * @return string
 */
function fc_listing_kind_by_tab( $tab ) {
	foreach ( fc_listing_kinds() as $kind => $k ) {
		if ( $k['tab'] === $tab ) {
			return $kind;
		}
	}
	return '';
}

/**
 * Jedan oglas po ID-u (sa nazivom firme). Obrisani (otpad) se ne vraćaju.
 *
 * @param string $kind Vrsta.
 * @param int    $id   ID posta.
 * @return object|null
 */
function fc_get_listing( $kind, $id ) {
	$k = fc_listing_kind( $kind );
	if ( ! $k || ! $id ) {
		return null;
	}
	$post = get_post( (int) $id );
	if ( ! $post || $post->post_type !== $k['post_type'] || ! in_array( $post->post_status, array( 'publish', 'private' ), true ) ) {
		return null;
	}
	return fc_listing_row( $post );
}

/**
 * Meko brisanje oglasa - post ide u otpad (ostaje u bazi radi statistike, admin može da ga vrati).
 *
 * @param string $kind Vrsta.
 * @param int    $id   ID.
 */
function fc_delete_listing( $kind, $id ) {
	$k    = fc_listing_kind( $kind );
	$post = get_post( (int) $id );
	if ( ! $k || ! $post || $post->post_type !== $k['post_type'] ) {
		return;
	}
	wp_trash_post( $post->ID );
	do_action( 'fc_listing_deleted', $kind, (int) $id );
}

/**
 * Broji pregled oglasa (ne računa pregled firme koja je objavila oglas).
 *
 * @param string $kind Vrsta.
 * @param object $row  Oglas.
 */
function fc_count_view( $kind, $row ) {
	if ( ! $row || (int) $row->company_id === fc_get_user_company_id() ) {
		return;
	}
	fc_listing_increment( $row->id, 'views' );
	do_action( 'fc_listing_viewed', $kind, $row ); // imenik/inc/pregledi.php beleži koja firma je pregledala oglas.
}

/**
 * Kontakt podaci za oglas: firma + korisnik koji je objavio.
 *
 * @param object $row Oglas.
 * @return array [company => object|null, user => WP_User|false, member => object|null]
 */
function fc_listing_contact( $row ) {
	return array(
		'company' => fc_get_company( $row->company_id ),
		'user'    => get_userdata( (int) $row->user_id ),
		'member'  => fc_get_member( (int) $row->user_id ),
	);
}

/**
 * Način kontakta.
 *
 * @return array
 */
function fc_contact_prefs() {
	return apply_filters(
		'fc_contact_prefs',
		array(
			0 => __( 'Telefon ili email', 'fluxiocargo' ),
			1 => __( 'Samo telefon', 'fluxiocargo' ),
			2 => __( 'Samo email', 'fluxiocargo' ),
		)
	);
}

/**
 * Valute.
 *
 * @return array
 */
function fc_currencies() {
	return apply_filters( 'fc_currencies', array( 'EUR' => 'EUR', 'RSD' => 'RSD', 'BAM' => 'KM', 'USD' => 'USD' ) );
}

/**
 * Pripremljen "IN (...)" SQL fragment.
 *
 * @param array  $values Vrednosti.
 * @param string $format %s ili %d.
 * @return string Npr. "('RS','DE')".
 */
function fc_sql_in( $values, $format = '%s' ) {
	global $wpdb;
	$values = array_values( (array) $values );
	if ( ! $values ) {
		return '(NULL)';
	}
	$placeholders = implode( ',', array_fill( 0, count( $values ), $format ) );
	return $wpdb->prepare( "($placeholders)", $values ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/**
 * Trenutna strana paginacije (?pg=2).
 *
 * @return int
 */
function fc_current_page_num() {
	return max( 1, absint( fc_request( 'pg', 1 ) ) );
}

/**
 * Broj oglasa po strani iz opcija.
 *
 * @return int
 */
function fc_per_page() {
	return max( 5, (int) fc_option( 'per_page' ) );
}

/**
 * Prikaz rute "Beograd (RS) → München (DE)".
 *
 * @param string $from_city    Grad.
 * @param string $from_country Država.
 * @param string $to_city      Grad.
 * @param string $to_country   Država.
 * @return string
 */
function fc_route_label( $from_city, $from_country, $to_city = '', $to_country = '' ) {
	$label = $from_city . ' (' . $from_country . ')';
	if ( $to_city || $to_country ) {
		$label .= ' → ' . ( $to_city ? $to_city : fc_country_name( $to_country ) ) . ' (' . $to_country . ')';
	}
	return $label;
}

/**
 * Raspon datuma "12.03." ili "12.03. – 14.03.".
 *
 * @param string $from   Datum od.
 * @param string $to     Datum do.
 * @param string $format Format.
 * @return string
 */
function fc_date_range( $from, $to = '', $format = 'd.m.' ) {
	$a = fc_date( $from, $format );
	$b = fc_date( $to, $format );
	return ( $b && $b !== $a ) ? $a . ' – ' . $b : $a;
}

/**
 * Link ka oglasu (stranica oglasa - CPT permalink).
 *
 * @param object|int $row Oglas ili ID.
 * @return string
 */
function fc_listing_url( $row ) {
	return (string) get_permalink( is_object( $row ) ? $row->id : (int) $row );
}

/**
 * Oznake oglasa za tabele i detalje: "Istaknuto" (promo) i "Preuzeto" (zatvoren za ostale).
 *
 * @param object $row Oglas.
 * @return string HTML.
 */
function fc_listing_badges( $row ) {
	$html = '';
	if ( fc_listing_is_promoted( $row ) ) {
		$html .= '<span class="fc-badge bg-primary text-white" title="' . esc_attr( fc_promo_left_label( $row ) ) . '">★ ' . esc_html__( 'Istaknuto', 'fluxiocargo' ) . '</span>';
	}
	// Status slobodan/preuzet – kontroliše Berza → Promocije i pravila → "Prikaz statusa oglasa".
	$status = (string) fc_option( 'taken_status_show', 'taken' );
	if ( fc_listing_claim( $row ) && 'off' !== $status ) {
		$html .= '<span class="fc-badge bg-slate-700 text-white">' . fc_icon( 'lock', 'w-3 h-3' ) . ' ' . esc_html__( 'Preuzeto', 'fluxiocargo' ) . '</span>';
	} elseif ( 'both' === $status && in_array( $row->kind ?? '', array( 'load', 'truck' ), true ) ) {
		$html .= '<span class="fc-badge bg-success/10 text-success">' . esc_html__( 'Slobodno', 'fluxiocargo' ) . '</span>';
	}
	return $html ? '<span class="ml-1 inline-flex flex-wrap gap-1 align-middle">' . $html . '</span>' : '';
}

/**
 * CSS klase reda tabele (istaknut / zatvoren oglas).
 *
 * @param object $row Oglas.
 * @return string
 */
function fc_listing_row_class( $row ) {
	$classes = array();
	if ( fc_listing_is_promoted( $row ) ) {
		$classes[] = 'fc-row-promo';
	}
	if ( fc_listing_claim( $row ) ) {
		$classes[] = 'fc-row-closed';
	}
	return implode( ' ', $classes );
}
