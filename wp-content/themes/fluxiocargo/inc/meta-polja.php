<?php
/**
 * META POLJA – registracija, meta box i čuvanje preko standardnih WordPress funkcija.
 *
 * Svaki CPT (folder cpt/) ima SVOJ SPISAK meta polja – jednostavan niz:
 *
 *   '_fc_city' => array(
 *       'label'   => 'Grad',
 *       'type'    => 'text',        // text | textarea | number | date | email | url | select | checkbox | hidden
 *       'options' => array(),       // samo za select: vrednost => naziv
 *       'default' => '',
 *       'opis'    => '',            // kratko objašnjenje ispod polja
 *       'grupa'   => 'Osnovno',     // naslov grupe u meta box-u
 *   ),
 *
 * Isti spisak se koristi za:
 *   register_post_meta()  – fc_meta_registruj( $post_type, $polja )
 *   add_meta_box() prikaz – fc_meta_box( $post, $polja )
 *   save_post čuvanje     – fc_meta_sacuvaj( $post_id, $polja )
 *
 * Izgled polja u adminu: assets/css/backend-meta.css (klase .fc-meta-*), na sajtu: assets/css/frontend-meta.css.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registruje meta polja za post type (register_post_meta).
 *
 * @param string $post_type Post type.
 * @param array  $polja     Spisak polja.
 */
function fc_meta_registruj( $post_type, $polja ) {
	foreach ( $polja as $kljuc => $polje ) {
		$tip = 'string';
		if ( 'number' === $polje['type'] ) {
			$tip = 'number';
		} elseif ( 'checkbox' === $polje['type'] ) {
			$tip = 'integer';
		}
		register_post_meta(
			$post_type,
			$kljuc,
			array(
				'type'          => $tip,
				'single'        => true,
				'default'       => $polje['default'] ?? ( 'string' === $tip ? '' : 0 ),
				'description'   => $polje['label'],
				'show_in_rest'  => true,
				'auth_callback' => function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}
}

/**
 * Ispisuje polja u meta box-u (grupisana po 'grupa').
 *
 * @param WP_Post $post  Post.
 * @param array   $polja Spisak polja.
 */
function fc_meta_box( $post, $polja ) {
	wp_nonce_field( 'fc_meta_' . $post->post_type, 'fc_meta_nonce' );
	$grupa = null;
	echo '<div class="fc-meta">';
	foreach ( $polja as $kljuc => $polje ) {
		if ( 'hidden' === $polje['type'] ) {
			continue;
		}
		$naziv_grupe = $polje['grupa'] ?? '';
		if ( $naziv_grupe !== $grupa ) {
			if ( null !== $grupa ) {
				echo '</div>';
			}
			$grupa = $naziv_grupe;
			echo $grupa ? '<h4 class="fc-meta-grupa">' . esc_html( $grupa ) . '</h4>' : '';
			echo '<div class="fc-meta-red">';
		}
		$vrednost = get_post_meta( $post->ID, $kljuc, true );
		if ( '' === $vrednost && ! metadata_exists( 'post', $post->ID, $kljuc ) ) {
			$vrednost = $polje['default'] ?? '';
		}
		fc_meta_polje_html( $kljuc, $polje, $vrednost );
	}
	if ( null !== $grupa ) {
		echo '</div>';
	}
	echo '</div>';
}

/**
 * HTML jednog polja (admin i forme na sajtu koriste iste klase).
 *
 * @param string $kljuc    Meta ključ (i ime polja u formi).
 * @param array  $polje    Definicija.
 * @param mixed  $vrednost Vrednost.
 */
function fc_meta_polje_html( $kljuc, $polje, $vrednost ) {
	$id   = 'fc-meta-' . sanitize_key( $kljuc );
	$ime  = 'fc_meta[' . $kljuc . ']';
	$siro = in_array( $polje['type'], array( 'textarea' ), true ) || ! empty( $polje['siroko'] );
	echo '<div class="fc-meta-polje' . ( $siro ? ' fc-meta-polje-siroko' : '' ) . '">';
	if ( 'checkbox' === $polje['type'] ) {
		echo '<label class="fc-meta-cekiraj"><input type="hidden" name="' . esc_attr( $ime ) . '" value="0"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $ime ) . '" value="1"' . checked( 1, (int) $vrednost, false ) . '> ' . esc_html( $polje['label'] ) . '</label>';
	} else {
		echo '<label class="fc-meta-oznaka" for="' . esc_attr( $id ) . '">' . esc_html( $polje['label'] ) . '</label>';
		if ( 'textarea' === $polje['type'] ) {
			echo '<textarea class="fc-meta-unos" id="' . esc_attr( $id ) . '" name="' . esc_attr( $ime ) . '" rows="3">' . esc_textarea( (string) $vrednost ) . '</textarea>';
		} elseif ( 'select' === $polje['type'] ) {
			echo '<select class="fc-meta-unos" id="' . esc_attr( $id ) . '" name="' . esc_attr( $ime ) . '">';
			foreach ( (array) ( $polje['options'] ?? array() ) as $opcija => $naziv ) {
				echo '<option value="' . esc_attr( $opcija ) . '"' . selected( (string) $opcija, (string) $vrednost, false ) . '>' . esc_html( $naziv ) . '</option>';
			}
			echo '</select>';
		} else {
			$korak = 'number' === $polje['type'] ? ' step="any"' : '';
			echo '<input class="fc-meta-unos" type="' . esc_attr( $polje['type'] ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $ime ) . '" value="' . esc_attr( (string) $vrednost ) . '"' . $korak . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}
	if ( ! empty( $polje['opis'] ) ) {
		echo '<p class="fc-meta-opis">' . esc_html( $polje['opis'] ) . '</p>';
	}
	echo '</div>';
}

/**
 * Čisti vrednost po tipu polja.
 *
 * @param array $polje    Definicija.
 * @param mixed $vrednost Unos.
 * @return mixed
 */
function fc_meta_ocisti( $polje, $vrednost ) {
	switch ( $polje['type'] ) {
		case 'number':
			return '' === trim( (string) $vrednost ) ? 0 : (float) str_replace( ',', '.', (string) $vrednost );
		case 'checkbox':
			return empty( $vrednost ) ? 0 : 1;
		case 'date':
			return (string) fc_clean_date( $vrednost );
		case 'email':
			return sanitize_email( $vrednost );
		case 'url':
			return esc_url_raw( $vrednost );
		case 'textarea':
			return sanitize_textarea_field( $vrednost );
		case 'select':
			return isset( $polje['options'][ $vrednost ] ) ? (string) $vrednost : (string) ( $polje['default'] ?? '' );
		default:
			return sanitize_text_field( $vrednost );
	}
}

/**
 * Čuva polja iz meta box-a (poziva se u save_post_{post_type}).
 *
 * @param int   $post_id Post.
 * @param array $polja   Spisak polja.
 * @return bool Da li je nešto sačuvano.
 */
function fc_meta_sacuvaj( $post_id, $polja ) {
	$post_type = get_post_type( $post_id );
	if ( ! isset( $_POST['fc_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['fc_meta_nonce'] ), 'fc_meta_' . $post_type ) ) {
		return false;
	}
	if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return false;
	}
	$unos = (array) wp_unslash( $_POST['fc_meta'] ?? array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	foreach ( $polja as $kljuc => $polje ) {
		if ( 'hidden' === $polje['type'] || ! array_key_exists( $kljuc, $unos ) ) {
			continue;
		}
		update_post_meta( $post_id, $kljuc, fc_meta_ocisti( $polje, $unos[ $kljuc ] ) );
	}
	return true;
}

/**
 * Upisuje niz vrednosti u meta (iz koda – forme na sajtu, uvoz). Ključevi bez prefiksa se dopunjuju sa "_fc_".
 *
 * @param int   $post_id  Post.
 * @param array $vrednosti kolona => vrednost (npr. 'city' => 'Beograd').
 */
function fc_meta_upisi( $post_id, $vrednosti ) {
	foreach ( $vrednosti as $kljuc => $vrednost ) {
		$kljuc = 0 === strpos( $kljuc, '_fc_' ) ? $kljuc : '_fc_' . $kljuc;
		update_post_meta( $post_id, $kljuc, null === $vrednost ? '' : $vrednost );
	}
}

/**
 * Sva "_fc_" meta polja posta kao niz bez prefiksa ( 'city' => 'Beograd' ).
 *
 * @param int $post_id Post.
 * @return array
 */
function fc_meta_sve( $post_id ) {
	$out = array();
	foreach ( (array) get_post_meta( $post_id ) as $kljuc => $vrednosti ) {
		if ( 0 === strpos( $kljuc, '_fc_' ) ) {
			$out[ substr( $kljuc, 4 ) ] = maybe_unserialize( $vrednosti[0] );
		}
	}
	return $out;
}

/**
 * CSS meta polja: admin (backend-meta.css) – samo na ekranima tema CPT-ova i profila korisnika.
 */
add_action(
	'admin_enqueue_scripts',
	function () {
		$ekran = get_current_screen();
		if ( $ekran && ( 0 === strpos( (string) $ekran->post_type, 'fc_' ) || in_array( $ekran->base, array( 'profile', 'user-edit' ), true ) ) ) {
			wp_enqueue_style( 'fc-backend-meta', FC_URI . '/assets/css/backend-meta.css', array(), FC_VERSION );
		}
	}
);

/**
 * CSS meta polja na sajtu (frontend-meta.css) – prikaz podataka oglasa, firme, posla.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'fc-frontend-meta', FC_URI . '/assets/css/frontend-meta.css', array(), FC_VERSION );
	}
);
