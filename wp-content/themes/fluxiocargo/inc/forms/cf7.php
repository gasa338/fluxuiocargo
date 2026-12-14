<?php
/**
 * Contact Form 7 integracija.
 *
 *  - fc_contact_form()  ispisuje formu izabranu u Opcijama teme > Forme (koristi se na stranici "Kontakt")
 *  - CF7 polja dobijaju Tailwind klase teme (filter wpcf7_form_elements) - nije potrebno ručno stilizovanje
 *  - Ako je korisnik ulogovan, polja [your-name] i [your-email] se automatski popunjavaju
 *  - CF7 CSS/JS se učitavaju samo na stranicama gde ima forme
 *
 * Preporučena forma (CF7 > Dodaj novu):
 *   <label>Ime i prezime [text* your-name]</label>
 *   <label>Email [email* your-email]</label>
 *   <label>Telefon [tel your-phone]</label>
 *   <label>Poruka [textarea* your-message]</label>
 *   [submit "Pošalji"]
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ispisuje kontakt formu.
 */
function fc_contact_form() {
	$form_id = (int) fc_option( 'cf7_contact_form' );
	if ( $form_id && shortcode_exists( 'contact-form-7' ) ) {
		echo do_shortcode( '[contact-form-7 id="' . $form_id . '"]' );
		return;
	}
	if ( current_user_can( 'manage_options' ) ) {
		echo '<p class="fc-alert fc-alert-info">' . esc_html__( 'Instalirajte Contact Form 7 i izaberite formu u Opcijama teme > Forme.', 'fluxiocargo' ) . '</p>';
	}
}

/**
 * Tailwind klase na CF7 poljima.
 */
add_filter(
	'wpcf7_form_elements',
	function ( $html ) {
		$html = str_replace( 'wpcf7-form-control wpcf7-text', 'wpcf7-form-control wpcf7-text fc-input', $html );
		$html = str_replace( 'wpcf7-form-control wpcf7-email', 'wpcf7-form-control wpcf7-email fc-input', $html );
		$html = str_replace( 'wpcf7-form-control wpcf7-tel', 'wpcf7-form-control wpcf7-tel fc-input', $html );
		$html = str_replace( 'wpcf7-form-control wpcf7-textarea', 'wpcf7-form-control wpcf7-textarea fc-input', $html );
		$html = str_replace( 'wpcf7-form-control wpcf7-select', 'wpcf7-form-control wpcf7-select fc-input', $html );
		$html = str_replace( 'wpcf7-form-control wpcf7-submit', 'wpcf7-form-control wpcf7-submit fc-btn', $html );
		return $html;
	}
);

/**
 * Popunjava ime i email za ulogovane korisnike.
 */
add_filter(
	'wpcf7_form_tag',
	function ( $tag ) {
		if ( ! is_user_logged_in() ) {
			return $tag;
		}
		$user = wp_get_current_user();
		if ( 'your-name' === $tag['name'] ) {
			$tag['values'] = array( $user->display_name );
		}
		if ( 'your-email' === $tag['name'] ) {
			$tag['values'] = array( $user->user_email );
		}
		return $tag;
	}
);

/**
 * CF7 assets samo gde treba (stranica Kontakt ili sadržaj sa shortcode-om).
 */
add_filter( 'wpcf7_load_js', 'fc_cf7_needed' );
add_filter( 'wpcf7_load_css', 'fc_cf7_needed' );

/**
 * Da li trenutna strana koristi CF7.
 *
 * @return bool
 */
function fc_cf7_needed() {
	if ( fc_is_page( 'contact' ) ) {
		return true;
	}
	$post = get_post();
	return $post && has_shortcode( $post->post_content, 'contact-form-7' );
}
