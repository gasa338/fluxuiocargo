<?php
/**
 * UPUTSTVA "?" U APLIKACIJI.
 *
 *   echo fc_pomoc( 'nalog-za-prevoz' );
 *
 * ispisuje malo okruglo dugme "?" – klik otvara popup sa kratkim uputstvom (AJAX fc_kb_pomoc) i linkom
 * "Celo uputstvo" na članak u bazi znanja. Dugme se ispisuje SAMO ako postoji objavljen članak sa tim
 * ključem (meta _fc_kb_kljucevi), pa nema mrtvih ikonica. Mapa ključ → članak je keširana (transient).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Mapa ključ uputstva → ID članka.
 *
 * @return array
 */
function fc_kb_mapa() {
	$mapa = get_transient( 'fc_kb_mapa' );
	if ( false === $mapa ) {
		global $wpdb;
		$mapa = array();
		$rows = $wpdb->get_results( "SELECT p.ID, m.meta_value FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_fc_kb_kljucevi' WHERE p.post_type = 'fc_kb' AND p.post_status = 'publish' ORDER BY p.menu_order, p.ID" );
		foreach ( (array) $rows as $r ) {
			foreach ( array_filter( explode( ',', (string) $r->meta_value ) ) as $k ) {
				if ( ! isset( $mapa[ $k ] ) ) {
					$mapa[ $k ] = (int) $r->ID;
				}
			}
		}
		set_transient( 'fc_kb_mapa', $mapa, DAY_IN_SECONDS );
	}
	return (array) $mapa;
}

/**
 * Članak za ključ.
 *
 * @param string $kljuc Ključ.
 * @return WP_Post|null
 */
function fc_kb_po_kljucu( $kljuc ) {
	$mapa = fc_kb_mapa();
	$id   = $mapa[ sanitize_title( $kljuc ) ] ?? 0;
	$post = $id ? get_post( $id ) : null;
	return $post && 'publish' === $post->post_status ? $post : null;
}

/**
 * Dugme "?" pored opcije.
 *
 * @param string $kljuc Ključ uputstva.
 * @param string $class Dodatne klase.
 * @return string HTML (prazno ako nema članka).
 */
function fc_pomoc( $kljuc, $class = '' ) {
	$post = fc_kb_po_kljucu( $kljuc );
	if ( ! $post ) {
		return '';
	}
	return sprintf(
		'<a href="%1$s" class="fc-pomoc %2$s" data-pomoc="%3$s" title="%4$s" aria-label="%4$s">?</a>',
		esc_url( get_permalink( $post ) ),
		esc_attr( $class ),
		esc_attr( sanitize_title( $kljuc ) ),
		/* translators: %s: naslov uputstva */
		esc_attr( sprintf( __( 'Uputstvo: %s', 'fluxiocargo' ), get_the_title( $post ) ) )
	);
}

/**
 * Kratak tekst za popup: polje "Ukratko", pa izvod + uvodni deo članka (do prvog podnaslova).
 *
 * @param WP_Post $post Članak.
 * @return string HTML.
 */
function fc_kb_ukratko_html( $post ) {
	$ukratko = (string) get_post_meta( $post->ID, '_fc_kb_ukratko', true );
	if ( '' !== trim( $ukratko ) ) {
		return wpautop( esc_html( $ukratko ) );
	}
	$html = '';
	foreach ( parse_blocks( $post->post_content ) as $blok ) {
		if ( 'core/heading' === $blok['blockName'] ) {
			break;
		}
		if ( $blok['blockName'] ) {
			$html .= render_block( $blok );
		}
	}
	if ( '' === trim( wp_strip_all_tags( $html ) ) && $post->post_excerpt ) {
		$html = wpautop( esc_html( $post->post_excerpt ) );
	}
	return wp_kses_post( $html );
}

add_action( 'wp_ajax_fc_kb_pomoc', 'fc_ajax_kb_pomoc' );
add_action( 'wp_ajax_nopriv_fc_kb_pomoc', 'fc_ajax_kb_pomoc' );

/**
 * HTML popup-a uputstva.
 */
function fc_ajax_kb_pomoc() {
	$post = fc_kb_po_kljucu( sanitize_title( wp_unslash( $_GET['kljuc'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! $post ) {
		wp_send_json_error( array( 'html' => '<div class="fc-pomoc-box"><p>' . esc_html__( 'Uputstvo nije pronađeno.', 'fluxiocargo' ) . '</p><button type="button" class="fc-btn-outline fc-btn-sm mt-4" data-pomoc-close>' . esc_html__( 'Zatvori', 'fluxiocargo' ) . '</button></div>' ), 404 );
	}
	$oblasti = get_the_terms( $post, 'fc_kb_kategorija' );
	ob_start();
	?>
	<div class="fc-pomoc-box">
		<div class="mb-3 flex items-start justify-between gap-4">
			<div>
				<p class="text-xs font-semibold uppercase tracking-wider text-primary"><?php echo fc_icon( 'book', 'mr-1 inline h-4 w-4' ); // phpcs:ignore ?><?php esc_html_e( 'Uputstvo', 'fluxiocargo' ); ?><?php echo $oblasti && ! is_wp_error( $oblasti ) ? ' · ' . esc_html( $oblasti[0]->name ) : ''; ?></p>
				<h3 class="mt-1 text-xl"><?php echo esc_html( get_the_title( $post ) ); ?></h3>
			</div>
			<button type="button" class="fc-ikona-dugme" data-pomoc-close aria-label="<?php esc_attr_e( 'Zatvori', 'fluxiocargo' ); ?>"><?php echo fc_icon( 'x', 'h-5 w-5' ); // phpcs:ignore ?></button>
		</div>
		<div class="fc-pomoc-tekst"><?php echo fc_kb_ukratko_html( $post ); // phpcs:ignore WordPress.Security.EscapeOutput -- wp_kses_post. ?></div>
		<div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-border pt-4">
			<a class="fc-btn fc-btn-sm" href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php esc_html_e( 'Celo uputstvo', 'fluxiocargo' ); ?> →</a>
			<a class="text-sm font-semibold text-primary" href="<?php echo esc_url( get_post_type_archive_link( 'fc_kb' ) ); ?>"><?php esc_html_e( 'Baza znanja', 'fluxiocargo' ); ?></a>
		</div>
	</div>
	<?php
	wp_send_json_success( array( 'html' => ob_get_clean() ) );
}
