<?php
/**
 * Registracija: CPT fc_kb i taksonomije baze znanja.
 *
 *   fc_kb             /baza-znanja/ (arhiva) i /baza-znanja/{clanak}/   – Gutenberg, izvod, redosled (menu_order)
 *   fc_kb_kategorija  /baza-znanja/oblast/{oblast}/   hijerarhijska: Prvi koraci, Oglasi › Utovari, Poslovi…
 *   fc_kb_uloga       /baza-znanja/za/{uloga}/        nalogodavac, prevoznik, vozač, administrator naloga
 *   fc_kb_oznaka      /baza-znanja/oznaka/{oznaka}/   slobodne oznake (CMR, ADR, PDF…)
 *   meta _fc_kb_kljucevi   ključevi "?" uputstava u aplikaciji (zarezom), meta _fc_kb_ukratko – tekst popup-a
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		// Taksonomije PRE CPT-a: njihova rewrite pravila (baza-znanja/oblast/…) moraju biti ispred pravila članka (baza-znanja/…).
		$tax = array(
			'fc_kb_kategorija' => array( __( 'Oblasti', 'fluxiocargo' ), __( 'Oblast', 'fluxiocargo' ), 'baza-znanja/oblast', true ),
			'fc_kb_uloga'      => array( __( 'Za koga', 'fluxiocargo' ), __( 'Uloga', 'fluxiocargo' ), 'baza-znanja/za', false ),
			'fc_kb_oznaka'     => array( __( 'Oznake', 'fluxiocargo' ), __( 'Oznaka', 'fluxiocargo' ), 'baza-znanja/oznaka', false ),
		);
		foreach ( $tax as $key => $t ) {
			register_taxonomy(
				$key,
				'fc_kb',
				array(
					'labels'            => array(
						'name'          => $t[0],
						'singular_name' => $t[1],
						'menu_name'     => $t[0],
						'add_new_item'  => $t[1] . ' – ' . __( 'dodaj', 'fluxiocargo' ),
					),
					'public'            => true,
					'hierarchical'      => $t[3],
					'show_in_rest'      => true,
					'show_admin_column' => true,
					'rewrite'           => array(
						'slug'         => $t[2],
						'with_front'   => false,
						'hierarchical' => $t[3],
					),
				)
			);
		}

		register_post_type(
			'fc_kb',
			array(
				'labels'        => array(
					'name'          => __( 'Baza znanja', 'fluxiocargo' ),
					'singular_name' => __( 'Uputstvo', 'fluxiocargo' ),
					'menu_name'     => __( 'Baza znanja', 'fluxiocargo' ),
					'all_items'     => __( 'Sva uputstva', 'fluxiocargo' ),
					'add_new'       => __( 'Dodaj uputstvo', 'fluxiocargo' ),
					'add_new_item'  => __( 'Novo uputstvo', 'fluxiocargo' ),
					'edit_item'     => __( 'Izmena uputstva', 'fluxiocargo' ),
					'search_items'  => __( 'Pretraga uputstava', 'fluxiocargo' ),
					'not_found'     => __( 'Nema uputstava.', 'fluxiocargo' ),
				),
				'public'        => true,
				'show_in_rest'  => true,
				'menu_icon'     => 'dashicons-book-alt',
				'menu_position' => 26,
				'has_archive'   => 'baza-znanja',
				'rewrite'       => array(
					'slug'       => 'baza-znanja',
					'with_front' => false,
				),
				'supports'      => array( 'title', 'editor', 'excerpt', 'page-attributes', 'revisions', 'custom-fields' ),
			)
		);

		foreach ( array( '_fc_kb_kljucevi', '_fc_kb_ukratko' ) as $meta ) {
			register_post_meta(
				'fc_kb',
				$meta,
				array(
					'type'          => 'string',
					'single'        => true,
					'show_in_rest'  => true,
					'auth_callback' => fn() => current_user_can( 'edit_posts' ),
				)
			);
		}
	}
);

/**
 * Posle prve registracije (ili promene slug-ova) osveži rewrite pravila jednom.
 */
add_action(
	'init',
	function () {
		if ( get_option( 'fc_kb_rewrite' ) !== '1.1' ) {
			flush_rewrite_rules( false );
			update_option( 'fc_kb_rewrite', '1.1' );
		}
	},
	99
);

/**
 * Meta box: ključevi uputstava i kratak tekst za popup.
 */
add_action(
	'add_meta_boxes_fc_kb',
	function () {
		add_meta_box(
			'fc_kb_kljucevi',
			__( 'Uputstvo u aplikaciji („?” pored opcije)', 'fluxiocargo' ),
			function ( $post ) {
				wp_nonce_field( 'fc_kb_meta', 'fc_kb_meta_nonce' );
				?>
				<p><label for="fc_kb_kljucevi"><strong><?php esc_html_e( 'Ključevi (zarezom)', 'fluxiocargo' ); ?></strong></label><br>
				<input type="text" class="widefat" id="fc_kb_kljucevi" name="fc_kb_kljucevi" value="<?php echo esc_attr( (string) get_post_meta( $post->ID, '_fc_kb_kljucevi', true ) ); ?>" placeholder="nalog-za-prevoz, potvrda-prevoza"></p>
				<p class="description"><?php esc_html_e( 'Svako dugme „?” sa ovim ključem (fc_pomoc( \'kljuc\' ) u kodu) otvara ovo uputstvo. Spisak ključeva koji postoje u aplikaciji: baza-znanja/README.md.', 'fluxiocargo' ); ?></p>
				<p><label for="fc_kb_ukratko"><strong><?php esc_html_e( 'Ukratko (tekst u popup-u)', 'fluxiocargo' ); ?></strong></label><br>
				<textarea class="widefat" rows="4" id="fc_kb_ukratko" name="fc_kb_ukratko"><?php echo esc_textarea( (string) get_post_meta( $post->ID, '_fc_kb_ukratko', true ) ); ?></textarea></p>
				<p class="description"><?php esc_html_e( 'Prazno = izvod ili uvodni deo članka (do prvog podnaslova).', 'fluxiocargo' ); ?></p>
				<?php
			},
			'fc_kb',
			'side'
		);
	}
);

add_action(
	'save_post_fc_kb',
	function ( $post_id ) {
		if ( ! isset( $_POST['fc_kb_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['fc_kb_meta_nonce'] ), 'fc_kb_meta' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, '_fc_kb_kljucevi', fc_kb_clean_keys( sanitize_text_field( wp_unslash( $_POST['fc_kb_kljucevi'] ?? '' ) ) ) );
		update_post_meta( $post_id, '_fc_kb_ukratko', sanitize_textarea_field( wp_unslash( $_POST['fc_kb_ukratko'] ?? '' ) ) );
	}
);

// Mapa ključ → članak se pravi ponovo posle svake izmene članka.
add_action( 'save_post_fc_kb', fn() => delete_transient( 'fc_kb_mapa' ), 20 );
add_action( 'deleted_post', fn() => delete_transient( 'fc_kb_mapa' ) );
add_action( 'trashed_post', fn() => delete_transient( 'fc_kb_mapa' ) );

/**
 * Normalizuje listu ključeva: "Nalog za prevoz, potvrda" → "nalog-za-prevoz,potvrda".
 *
 * @param string $text Unos.
 * @return string
 */
function fc_kb_clean_keys( $text ) {
	return implode( ',', array_unique( array_filter( array_map( 'sanitize_title', explode( ',', (string) $text ) ) ) ) );
}

/**
 * Kolona "Ključevi" u listi uputstava.
 */
add_filter(
	'manage_fc_kb_posts_columns',
	function ( $cols ) {
		$cols['fc_kljucevi'] = __( 'Ključevi „?”', 'fluxiocargo' );
		return $cols;
	}
);
add_action(
	'manage_fc_kb_posts_custom_column',
	function ( $col, $post_id ) {
		if ( 'fc_kljucevi' === $col ) {
			echo '<code>' . esc_html( str_replace( ',', ', ', (string) get_post_meta( $post_id, '_fc_kb_kljucevi', true ) ) ) . '</code>';
		}
	},
	10,
	2
);

/**
 * Arhiva i taksonomije: članci po redosledu (menu_order), pa po naslovu; više članaka po strani.
 */
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() || ! $q->is_main_query() ) {
			return;
		}
		if ( $q->is_post_type_archive( 'fc_kb' ) || $q->is_tax( array( 'fc_kb_kategorija', 'fc_kb_uloga', 'fc_kb_oznaka' ) ) ) {
			$q->set( 'orderby', array( 'menu_order' => 'ASC', 'title' => 'ASC' ) );
			$q->set( 'posts_per_page', 100 );
		}
	}
);

/**
 * Naslov arhive bez prefiksa "Archives:" / "Kategorija:" (putanja i <title>).
 */
add_filter(
	'get_the_archive_title_prefix',
	function ( $prefix ) {
		return ( is_post_type_archive( 'fc_kb' ) || is_tax( array( 'fc_kb_kategorija', 'fc_kb_uloga', 'fc_kb_oznaka' ) ) ) ? '' : $prefix;
	}
);
