<?php
/**
 * Opcije teme (Izgled > Opcije teme / Berza > Podešavanja).
 *
 * Sve opcije se čuvaju u JEDNOJ WP opciji "fc_options" (niz).
 * Polja su opisana u nizu fc_option_fields() - dodavanje nove opcije
 * = jedan novi red u tom nizu, forma i čuvanje rade automatski.
 *
 * Čitanje u kodu:  fc_option( 'grace_days' )
 *
 * Tipovi polja: text, textarea, number, color, url, email, date, page, checkbox, select, image
 * Tab sa 'own_page' se prikazuje na svojoj admin stranici (npr. Berza > Promocije i pravila).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Definicija svih opcija teme po tabovima.
 *
 * @return array tab_key => [ 'label' => ..., 'fields' => [ key => [type, label, default, desc, options] ] ]
 */
function fc_option_fields() {
	$fields = array(
		'general'      => array(
			'label'  => __( 'Opšte', 'fluxiocargo' ),
			'fields' => array(
				'company_phone'   => array( 'type' => 'text', 'label' => __( 'Telefon', 'fluxiocargo' ), 'default' => '+381 64 8274 540' ),
				'company_email'   => array( 'type' => 'email', 'label' => __( 'Email', 'fluxiocargo' ), 'default' => 'office@transportnaberza.com' ),
				'company_address' => array( 'type' => 'text', 'label' => __( 'Adresa', 'fluxiocargo' ), 'default' => '' ),
				'footer_about'    => array( 'type' => 'textarea', 'label' => __( 'Tekst u futeru', 'fluxiocargo' ), 'default' => 'Transportna berza povezuje nalogodavce, transportne firme i vozače. Objavite teret, pronađite slobodan kamion ili skladište - brzo i jednostavno.' ),
				'facebook'        => array( 'type' => 'url', 'label' => 'Facebook', 'default' => '' ),
				'instagram'       => array( 'type' => 'url', 'label' => 'Instagram', 'default' => '' ),
				'linkedin'        => array( 'type' => 'url', 'label' => 'LinkedIn', 'default' => '' ),
				'terms_url'       => array( 'type' => 'url', 'label' => __( 'Link ka uslovima korišćenja', 'fluxiocargo' ), 'default' => '' ),
			),
		),
		'home'         => array(
			'label'  => __( 'Početna', 'fluxiocargo' ),
			'fields' => array(
				'hero_title' => array( 'type' => 'text', 'label' => __( 'Naslov', 'fluxiocargo' ), 'default' => 'Berza utovara, kamiona i skladišta' ),
				'hero_text'  => array( 'type' => 'textarea', 'label' => __( 'Podnaslov', 'fluxiocargo' ), 'default' => 'Objavite teret, pronađite prevoznika ili ponudite slobodan kamion. Preko 1000 transportnih kompanija i hiljade ponuda dnevno.' ),
				'hero_image' => array( 'type' => 'image', 'label' => __( 'Slika (URL)', 'fluxiocargo' ), 'default' => '' ),
				'stat_1'     => array( 'type' => 'text', 'label' => __( 'Statistika 1 (broj|opis)', 'fluxiocargo' ), 'default' => '1000+|Transportnih firmi' ),
				'stat_2'     => array( 'type' => 'text', 'label' => __( 'Statistika 2', 'fluxiocargo' ), 'default' => '2000+|Ponuda dnevno' ),
				'stat_3'     => array( 'type' => 'text', 'label' => __( 'Statistika 3', 'fluxiocargo' ), 'default' => '40|Država' ),
				'stat_4'     => array( 'type' => 'text', 'label' => __( 'Statistika 4', 'fluxiocargo' ), 'default' => '24/7|Podrška' ),
			),
		),
		'exchange'     => array(
			'label'  => __( 'Berza', 'fluxiocargo' ),
			'fields' => array(
				'per_page'          => array( 'type' => 'number', 'label' => __( 'Oglasa po strani', 'fluxiocargo' ), 'default' => 30 ),
				'loads_days_back'   => array( 'type' => 'number', 'label' => __( 'Prikazuj utovare do X dana unazad', 'fluxiocargo' ), 'default' => 14, 'desc' => __( 'Utovari sa datumom utovara starijim od ovoga se ne prikazuju.', 'fluxiocargo' ) ),
				'trucks_days_back'  => array( 'type' => 'number', 'label' => __( 'Prikazuj kamione do X dana unazad', 'fluxiocargo' ), 'default' => 14 ),
				'guests_see_list'   => array( 'type' => 'checkbox', 'label' => __( 'Gosti vide listu oglasa (bez detalja i firme)', 'fluxiocargo' ), 'default' => 1 ),
				'max_extra_stops'   => array( 'type' => 'number', 'label' => __( 'Max. dodatnih utovara/istovara', 'fluxiocargo' ), 'default' => 3 ),
				'google_maps_key'   => array( 'type' => 'text', 'label' => __( 'Google Maps API ključ', 'fluxiocargo' ), 'default' => '', 'desc' => __( 'Koristi se za autocomplete gradova, računanje kilometraže i mapu rute. Potrebni API-ji: Places, Directions, Maps Embed.', 'fluxiocargo' ) ),
			),
		),
		'subscription' => array(
			'label'  => __( 'Pretplata', 'fluxiocargo' ),
			'fields' => array(
				'subscription_product' => array( 'type' => 'select', 'label' => __( 'WooCommerce proizvod za pretplatu', 'fluxiocargo' ), 'default' => 0, 'options' => 'fc_option_products', 'desc' => __( 'Proizvod mora imati popunjeno polje "Pretplata - broj meseci" (tab Opšte u proizvodu).', 'fluxiocargo' ) ),
				'trial_days'           => array( 'type' => 'number', 'label' => __( 'Probni period nakon registracije (dana)', 'fluxiocargo' ), 'default' => 15, 'desc' => __( '0 = bez probnog perioda, nalog mora odmah da plati.', 'fluxiocargo' ) ),
				'grace_days'           => array( 'type' => 'number', 'label' => __( 'Gratis dana nakon isteka (grace period)', 'fluxiocargo' ), 'default' => 2 ),
				'reminder_days'        => array( 'type' => 'text', 'label' => __( 'Podsetnik X dana pre isteka', 'fluxiocargo' ), 'default' => '7,3,1', 'desc' => __( 'Brojevi odvojeni zarezom. Mejl se šalje i na dan isteka, svakog dana grace perioda i kada nalog bude blokiran.', 'fluxiocargo' ) ),
				'auto_renew_days'      => array( 'type' => 'number', 'label' => __( 'Automatska obnova – dana pre isteka', 'fluxiocargo' ), 'default' => 3, 'desc' => __( 'Za firme sa uključenom automatskom obnovom: toliko dana pre isteka pravi se porudžbina i pokušava naplata (ili se šalje link za plaćanje).', 'fluxiocargo' ) ),
				'price_label'          => array( 'type' => 'text', 'label' => __( 'Tekst cene na cenovniku (ako nema proizvoda)', 'fluxiocargo' ), 'default' => '2.500 RSD' ),
				'pricing_features'     => array( 'type' => 'textarea', 'label' => __( 'Stavke paketa (jedna po redu)', 'fluxiocargo' ), 'default' => "Objava i pregled domaćih utovara\nObjava i pregled međunarodnih utovara\nObjava slobodnih kamiona\nObjava i pregled skladišta\nNeograničen broj korisnika u firmi\nPodrška 24/7" ),
			),
		),
		// Prikazuje se na posebnoj stranici Berza > Promocije i pravila (inc/admin/promo.php).
		'promo'        => array(
			'label'    => __( 'Promocije i pravila', 'fluxiocargo' ),
			'own_page' => 'fc-promo',
			'fields'   => array(
				'promo_enabled'        => array( 'type' => 'checkbox', 'label' => __( 'Generalni promo period uključen', 'fluxiocargo' ), 'default' => 0, 'desc' => __( 'U promo periodu firme imaju pun pristup berzi bez plaćanja.', 'fluxiocargo' ) ),
				'promo_from'           => array( 'type' => 'date', 'label' => __( 'Promo od', 'fluxiocargo' ), 'default' => '' ),
				'promo_to'             => array( 'type' => 'date', 'label' => __( 'Promo do (poslednji dan)', 'fluxiocargo' ), 'default' => '', 'desc' => __( 'Posle ovog datuma važe ista pravila kao za istek pretplate: podsetnici mejlom, 2 gratis dana pa blokada.', 'fluxiocargo' ) ),
				'promo_scope'          => array( 'type' => 'select', 'label' => __( 'Promo važi za', 'fluxiocargo' ), 'default' => 'all', 'options' => array( 'all' => __( 'Sve firme', 'fluxiocargo' ), 'new' => __( 'Samo firme registrovane u promo periodu', 'fluxiocargo' ) ) ),
				'promo_label'          => array( 'type' => 'text', 'label' => __( 'Tekst promo banera', 'fluxiocargo' ), 'default' => '', 'desc' => __( 'Prazno = "PROMO: besplatno korišćenje berze do {do}." - {do} se menja datumom kraja.', 'fluxiocargo' ) ),
				'listing_promo_hours'  => array( 'type' => 'number', 'label' => __( 'Promo oglasa - podrazumevano sati', 'fluxiocargo' ), 'default' => 24, 'desc' => __( 'Koliko sati je oglas istaknut (na vrhu liste, označen). Može se menjati po firmi u tabeli ispod.', 'fluxiocargo' ) ),
				'listing_promo_auto'   => array( 'type' => 'checkbox', 'label' => __( 'Svaki novi oglas automatski dobija promo', 'fluxiocargo' ), 'default' => 0, 'desc' => __( 'Može se uključiti/isključiti i po firmi u tabeli ispod.', 'fluxiocargo' ) ),
				'applications_enabled' => array( 'type' => 'checkbox', 'label' => __( 'Prijave na oglase uključene', 'fluxiocargo' ), 'default' => 1, 'desc' => __( 'Članovi mogu da pošalju prijavu (poruka + cena) na tuđi oglas.', 'fluxiocargo' ) ),
				'claims_mode'          => array( 'type' => 'select', 'label' => __( 'Ekskluzivno preuzimanje oglasa', 'fluxiocargo' ), 'default' => 'off', 'options' => array( 'off' => __( 'Isključeno za sve', 'fluxiocargo' ), 'all' => __( 'Dozvoljeno svima (osim zabranjenih u tabeli)', 'fluxiocargo' ), 'selected' => __( 'Dozvoljeno samo firmama označenim u tabeli', 'fluxiocargo' ) ), 'desc' => __( 'Preuzet oglas ostaje vidljiv, ali niko drugi ne može da se prijavi niti vidi kontakt.', 'fluxiocargo' ) ),
				'taken_status_show'    => array( 'type' => 'select', 'label' => __( 'Prikaz statusa oglasa (slobodan / preuzet)', 'fluxiocargo' ), 'default' => 'taken', 'options' => array( 'off' => __( 'Ne prikazuj status', 'fluxiocargo' ), 'taken' => __( 'Samo oznaka „Preuzeto”', 'fluxiocargo' ), 'both' => __( 'Oznake „Slobodno” i „Preuzeto”', 'fluxiocargo' ) ), 'desc' => __( 'Oznaka na listi, karticama i detalju oglasa. Oglas je preuzet kada je prijava prihvaćena, ponuda prihvaćena ili je preuzet jednim klikom.', 'fluxiocargo' ) ),
				'taken_listings_list'  => array( 'type' => 'select', 'label' => __( 'Preuzeti oglasi u javnoj listi', 'fluxiocargo' ), 'default' => 'show', 'options' => array( 'show' => __( 'Prikazuj na svom mestu', 'fluxiocargo' ), 'bottom' => __( 'Prikazuj na kraju liste', 'fluxiocargo' ), 'hide' => __( 'Ne prikazuj (vide ih samo strane u poslu)', 'fluxiocargo' ) ) ),
				'jobs_enabled'         => array( 'type' => 'checkbox', 'label' => __( 'Poslovi: nalog za prevoz i potvrda', 'fluxiocargo' ), 'default' => 1, 'desc' => __( 'Kada je oglas dodeljen prevozniku, strane razmenjuju nalog za prevoz i potvrdu prevoza (tab „Poslovi” u nalogu).', 'fluxiocargo' ) ),
				'direct_offers'        => array( 'type' => 'checkbox', 'label' => __( 'Ponuda tereta izabranom prevozniku', 'fluxiocargo' ), 'default' => 1, 'desc' => __( 'Nalogodavac može sam da ponudi svoj utovar izabranom prevozniku; prvi koji prihvati dobija posao.', 'fluxiocargo' ) ),
				'jobs_payment_days'    => array( 'type' => 'number', 'label' => __( 'Podrazumevani rok plaćanja u nalogu (dana)', 'fluxiocargo' ), 'default' => 30 ),
			),
		),
		'forms'        => array(
			'label'  => __( 'Forme', 'fluxiocargo' ),
			'fields' => array(
				'cf7_contact_form' => array( 'type' => 'select', 'label' => __( 'Contact Form 7 forma za kontakt', 'fluxiocargo' ), 'default' => 0, 'options' => 'fc_option_cf7_forms' ),
			),
		),
		'pages'        => array(
			'label'  => __( 'Stranice', 'fluxiocargo' ),
			'fields' => array(), // Popunjava se ispod iz fc_system_pages().
		),
	);

	foreach ( fc_system_pages() as $key => $page ) {
		$fields['pages']['fields'][ 'page_' . $key ] = array(
			'type'    => 'page',
			'label'   => $page[0],
			'default' => 0,
		);
	}

	return apply_filters( 'fc_option_fields', $fields );
}

/**
 * Čita jednu opciju teme (sa podrazumevanom vrednošću iz definicije).
 *
 * @param string $key     Ključ opcije.
 * @param mixed  $default Ako nije zadato, koristi se 'default' iz definicije.
 * @return mixed
 */
function fc_option( $key, $default = null ) {
	// get_option() je već keširan (WordPress object cache), a ovako izmena opcija važi odmah.
	$options = (array) get_option( 'fc_options', array() );
	if ( isset( $options[ $key ] ) && '' !== $options[ $key ] ) {
		return $options[ $key ];
	}
	if ( null !== $default ) {
		return $default;
	}
	foreach ( fc_option_fields() as $tab ) {
		if ( isset( $tab['fields'][ $key ]['default'] ) ) {
			return $tab['fields'][ $key ]['default'];
		}
	}
	return '';
}

/**
 * Opcije za select: WooCommerce proizvodi.
 *
 * @return array
 */
function fc_option_products() {
	$list = array( 0 => '— ' . __( 'izaberi', 'fluxiocargo' ) . ' —' );
	if ( ! function_exists( 'wc_get_products' ) ) {
		return $list;
	}
	foreach ( wc_get_products( array( 'limit' => 100, 'status' => 'publish' ) ) as $product ) {
		$list[ $product->get_id() ] = $product->get_name();
	}
	return $list;
}

/**
 * Opcije za select: Contact Form 7 forme.
 *
 * @return array
 */
function fc_option_cf7_forms() {
	$list  = array( 0 => '— ' . __( 'izaberi', 'fluxiocargo' ) . ' —' );
	$forms = get_posts( array( 'post_type' => 'wpcf7_contact_form', 'numberposts' => 50 ) );
	foreach ( $forms as $form ) {
		$list[ $form->ID ] = $form->post_title;
	}
	return $list;
}

/**
 * Registracija opcije (Settings API) - čišćenje pri čuvanju.
 */
add_action(
	'admin_init',
	function () {
		register_setting(
			'fc_options_group',
			'fc_options',
			array( 'sanitize_callback' => 'fc_sanitize_options' )
		);
	}
);

/**
 * Čisti sve vrednosti prema tipu polja. Stranice ("page_*") se dodatno
 * prepisuju u opciju fc_pages koju koristi fc_page_url().
 *
 * @param array $input Poslato iz forme.
 * @return array
 */
function fc_sanitize_options( $input ) {
	$clean = get_option( 'fc_options', array() );
	$pages = get_option( 'fc_pages', array() );

	foreach ( fc_option_fields() as $tab ) {
		foreach ( $tab['fields'] as $key => $field ) {
			// Menjamo samo poslata polja (forma šalje sva polja, i iz drugih tabova kao hidden).
			if ( ! is_array( $input ) || ! array_key_exists( $key, $input ) ) {
				continue;
			}
			$value = $input[ $key ];
			switch ( $field['type'] ) {
				case 'number':
				case 'page':
				case 'select':
					$value = is_numeric( $value ) ? $value + 0 : sanitize_text_field( $value );
					break;
				case 'checkbox':
					$value = empty( $value ) ? 0 : 1;
					break;
				case 'textarea':
					$value = sanitize_textarea_field( $value );
					break;
				case 'url':
				case 'image':
					$value = esc_url_raw( $value );
					break;
				case 'email':
					$value = sanitize_email( $value );
					break;
				case 'color':
					$value = sanitize_hex_color( $value ) ?: $field['default'];
					break;
				case 'date':
					$value = (string) fc_clean_date( $value );
					break;
				default:
					$value = sanitize_text_field( $value );
			}
			$clean[ $key ] = $value;

			if ( 'page' === $field['type'] ) {
				$pages[ substr( $key, 5 ) ] = (int) $value;
			}
		}
	}

	update_option( 'fc_pages', $pages );
	return $clean;
}

/**
 * Trenutne vrednosti za formu opcija. Polja "page_*" se čitaju iz fc_pages
 * (tamo ih upisuje i aktivacija teme), ne iz fc_options.
 *
 * @return array
 */
function fc_options_values() {
	$values = (array) get_option( 'fc_options', array() );
	foreach ( (array) get_option( 'fc_pages', array() ) as $key => $id ) {
		$values[ 'page_' . $key ] = (int) $id;
	}
	return $values;
}

/**
 * HTML stranice sa opcijama. Poziva se iz inc/admin/menu.php i iz Izgled menija.
 */
function fc_render_options_page() {
	$tabs    = fc_option_fields();
	$current = isset( $_GET['tab'] ) && isset( $tabs[ $_GET['tab'] ] ) ? sanitize_key( $_GET['tab'] ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification
	$values  = fc_options_values();
	$page    = sanitize_key( $_GET['page'] ?? 'fc-options' ); // phpcs:ignore WordPress.Security.NonceVerification
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Fluxiocargo - opcije teme', 'fluxiocargo' ); ?></h1>
		<nav class="nav-tab-wrapper">
			<?php foreach ( $tabs as $key => $tab ) : ?>
				<?php $fc_href = ! empty( $tab['own_page'] ) ? admin_url( 'admin.php?page=' . $tab['own_page'] ) : admin_url( 'admin.php?page=' . $page . '&tab=' . $key ); ?>
				<a class="nav-tab <?php echo $key === $current ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( $fc_href ); ?>"><?php echo esc_html( $tab['label'] ); ?></a>
			<?php endforeach; ?>
		</nav>
		<form method="post" action="options.php">
			<?php settings_fields( 'fc_options_group' ); ?>
			<?php
			// Polja iz ostalih tabova šaljemo kao hidden da se ne bi obrisala.
			foreach ( $tabs as $key => $tab ) {
				if ( $key === $current ) {
					continue;
				}
				foreach ( $tab['fields'] as $fkey => $field ) {
					$val = $values[ $fkey ] ?? $field['default'];
					printf( '<input type="hidden" name="fc_options[%s]" value="%s">', esc_attr( $fkey ), esc_attr( $val ) );
				}
			}
			?>
			<table class="form-table" role="presentation">
				<?php foreach ( $tabs[ $current ]['fields'] as $key => $field ) : ?>
					<?php $val = $values[ $key ] ?? $field['default']; ?>
					<tr>
						<th scope="row"><label for="fc_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field['label'] ); ?></label></th>
						<td>
							<?php fc_render_option_field( $key, $field, $val ); ?>
							<?php if ( ! empty( $field['desc'] ) ) : ?>
								<p class="description"><?php echo esc_html( $field['desc'] ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/**
 * Jedno polje forme opcija.
 *
 * @param string $key   Ključ.
 * @param array  $field Definicija.
 * @param mixed  $val   Trenutna vrednost.
 */
function fc_render_option_field( $key, $field, $val ) {
	$name = 'fc_options[' . $key . ']';
	$id   = 'fc_' . $key;

	switch ( $field['type'] ) {
		case 'textarea':
			printf( '<textarea class="large-text" rows="5" id="%s" name="%s">%s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( $val ) );
			break;
		case 'checkbox':
			printf( '<input type="hidden" name="%1$s" value="0"><input type="checkbox" id="%2$s" name="%1$s" value="1" %3$s>', esc_attr( $name ), esc_attr( $id ), checked( $val, 1, false ) );
			break;
		case 'page':
			wp_dropdown_pages(
				array(
					'name'              => esc_attr( $name ),
					'id'                => esc_attr( $id ),
					'selected'          => (int) $val,
					'show_option_none'  => '— ' . __( 'izaberi', 'fluxiocargo' ) . ' —',
					'option_none_value' => 0,
				)
			);
			break;
		case 'select':
			$options = is_callable( $field['options'] ) ? call_user_func( $field['options'] ) : (array) $field['options'];
			printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( $name ) );
			foreach ( $options as $opt_val => $opt_label ) {
				printf( '<option value="%s" %s>%s</option>', esc_attr( $opt_val ), selected( $val, $opt_val, false ), esc_html( $opt_label ) );
			}
			echo '</select>';
			break;
		case 'color':
			printf( '<input type="color" id="%s" name="%s" value="%s">', esc_attr( $id ), esc_attr( $name ), esc_attr( $val ) );
			break;
		default:
			$type = in_array( $field['type'], array( 'number', 'email', 'url', 'date' ), true ) ? $field['type'] : 'text';
			printf( '<input type="%s" class="regular-text" id="%s" name="%s" value="%s">', esc_attr( $type ), esc_attr( $id ), esc_attr( $name ), esc_attr( $val ) );
	}
}
