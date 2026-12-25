<?php
/**
 * CPT FIRMA (fc_firma) – firma ili vozač-preduzetnik na berzi.
 *
 *   post_title    naziv firme
 *   post_content  opis firme ("O firmi")
 *   post_author   vlasnik naloga (WP korisnik)
 *   post_date     član od
 *   URL           /firma/{naziv}/ – profil firme (šablon single-fc_firma.php, vide ga samo prijavljeni članovi)
 *
 * Meta polja – spisak je u fc_firma_polja() ispod. Korisnici firme su WP korisnici sa user meta
 * _fc_firma_id i _fc_uloga (inc/korisnik-meta.php).
 *
 * Admin (Berza → Firme): kolone, filter po pretplati, grupno odobravanje JSON uvoza, meta box-ovi
 * Podaci / Pretplata i pravila / Ručna uplata / Korisnici / Uplate.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Meta polja firme.
 *
 * @return array
 */
function fc_firma_polja() {
	$podrazumevano = array(
		'-1' => __( 'Podrazumevano (opcije berze)', 'fluxiocargo' ),
		'1'  => __( 'Da / dozvoljeno', 'fluxiocargo' ),
		'0'  => __( 'Ne / zabranjeno', 'fluxiocargo' ),
	);
	return array(
		// Podaci.
		'_fc_type'               => array( 'label' => __( 'Tip naloga', 'fluxiocargo' ), 'type' => 'select', 'options' => fc_company_types(), 'default' => 'shipper', 'grupa' => __( 'Podaci firme', 'fluxiocargo' ) ),
		'_fc_tax_id'             => array( 'label' => 'PIB', 'type' => 'text', 'grupa' => __( 'Podaci firme', 'fluxiocargo' ) ),
		'_fc_reg_number'         => array( 'label' => __( 'Matični broj', 'fluxiocargo' ), 'type' => 'text', 'grupa' => __( 'Podaci firme', 'fluxiocargo' ) ),
		'_fc_address'            => array( 'label' => __( 'Adresa', 'fluxiocargo' ), 'type' => 'text', 'grupa' => __( 'Podaci firme', 'fluxiocargo' ) ),
		'_fc_city'               => array( 'label' => __( 'Grad', 'fluxiocargo' ), 'type' => 'text', 'grupa' => __( 'Podaci firme', 'fluxiocargo' ) ),
		'_fc_zip'                => array( 'label' => __( 'Poštanski broj', 'fluxiocargo' ), 'type' => 'text', 'grupa' => __( 'Podaci firme', 'fluxiocargo' ) ),
		'_fc_country'            => array( 'label' => __( 'Država', 'fluxiocargo' ), 'type' => 'select', 'options' => fc_countries(), 'default' => 'RS', 'grupa' => __( 'Podaci firme', 'fluxiocargo' ) ),
		'_fc_phone'              => array( 'label' => __( 'Telefon', 'fluxiocargo' ), 'type' => 'text', 'grupa' => __( 'Podaci firme', 'fluxiocargo' ) ),
		'_fc_email'              => array( 'label' => 'Email', 'type' => 'email', 'grupa' => __( 'Podaci firme', 'fluxiocargo' ) ),
		'_fc_website'            => array( 'label' => __( 'Web sajt', 'fluxiocargo' ), 'type' => 'url', 'grupa' => __( 'Podaci firme', 'fluxiocargo' ) ),
		// Pretplata i status.
		'_fc_subscription_until' => array( 'label' => __( 'Pretplata do', 'fluxiocargo' ), 'type' => 'date', 'grupa' => __( 'Pretplata i status', 'fluxiocargo' ), 'opis' => __( 'Ručna izmena ne pravi zapis o uplati – za uplatu koristite „Ručna uplata”.', 'fluxiocargo' ) ),
		'_fc_auto_renew'         => array( 'label' => __( 'Automatska obnova pretplate', 'fluxiocargo' ), 'type' => 'checkbox', 'grupa' => __( 'Pretplata i status', 'fluxiocargo' ), 'opis' => __( 'Menja vlasnik firme u Moj nalog → Pretplata (uz potvrdu mejlom).', 'fluxiocargo' ) ),
		'_fc_auto_renew_changed' => array( 'label' => __( 'Obnova promenjena', 'fluxiocargo' ), 'type' => 'hidden' ),
		'_fc_verified'           => array( 'label' => __( 'Proverena firma', 'fluxiocargo' ), 'type' => 'checkbox', 'grupa' => __( 'Pretplata i status', 'fluxiocargo' ) ),
		'_fc_blocked'            => array( 'label' => __( 'Blokirana (bez pristupa berzi)', 'fluxiocargo' ), 'type' => 'checkbox', 'grupa' => __( 'Pretplata i status', 'fluxiocargo' ) ),
		// Pravila po firmi.
		'_fc_promo_hours'        => array( 'label' => __( 'Promo oglasa – sati', 'fluxiocargo' ), 'type' => 'number', 'default' => -1, 'grupa' => __( 'Pravila za firmu', 'fluxiocargo' ), 'opis' => __( '-1 = podrazumevano iz Promocije i pravila.', 'fluxiocargo' ) ),
		'_fc_promo_auto'         => array( 'label' => __( 'Automatski promo novih oglasa', 'fluxiocargo' ), 'type' => 'select', 'options' => $podrazumevano, 'default' => '-1', 'grupa' => __( 'Pravila za firmu', 'fluxiocargo' ) ),
		'_fc_can_claim'          => array( 'label' => __( 'Ekskluzivno preuzimanje oglasa', 'fluxiocargo' ), 'type' => 'select', 'options' => $podrazumevano, 'default' => '-1', 'grupa' => __( 'Pravila za firmu', 'fluxiocargo' ) ),
		// JSON uvoz.
		'_fc_import_approved'    => array( 'label' => __( 'Odobren JSON uvoz (cron)', 'fluxiocargo' ), 'type' => 'checkbox', 'grupa' => __( 'JSON uvoz', 'fluxiocargo' ), 'opis' => __( 'Uvoze se samo utovari i kamioni odobrenih firmi (docs/JSON-UVOZ.md).', 'fluxiocargo' ) ),
		'_fc_external_id'        => array( 'label' => __( 'ID firme u izvoru', 'fluxiocargo' ), 'type' => 'text', 'grupa' => __( 'JSON uvoz', 'fluxiocargo' ) ),
		// WhatsApp paket obaveštenja (whatsapp/).
		'_fc_wa_package'         => array( 'label' => __( 'WhatsApp paket', 'fluxiocargo' ), 'type' => 'text', 'grupa' => __( 'WhatsApp obaveštenja', 'fluxiocargo' ), 'opis' => __( 'instant | daily | multi (prazno = bez paketa).', 'fluxiocargo' ) ),
		'_fc_wa_phone'           => array( 'label' => __( 'WhatsApp telefon', 'fluxiocargo' ), 'type' => 'text', 'grupa' => __( 'WhatsApp obaveštenja', 'fluxiocargo' ) ),
		'_fc_wa_paid_until'      => array( 'label' => __( 'WhatsApp plaćeno do', 'fluxiocargo' ), 'type' => 'date', 'grupa' => __( 'WhatsApp obaveštenja', 'fluxiocargo' ) ),
		'_fc_wa_active'          => array( 'label' => __( 'WhatsApp aktivan', 'fluxiocargo' ), 'type' => 'checkbox', 'grupa' => __( 'WhatsApp obaveštenja', 'fluxiocargo' ) ),
		'_fc_wa_filters'         => array( 'label' => __( 'WhatsApp filteri (JSON)', 'fluxiocargo' ), 'type' => 'hidden' ),
		'_fc_wa_last_sent'       => array( 'label' => __( 'WhatsApp poslednje slanje', 'fluxiocargo' ), 'type' => 'hidden' ),
		'_fc_wa_last_post'       => array( 'label' => __( 'WhatsApp poslednji oglas', 'fluxiocargo' ), 'type' => 'hidden' ),
		// Tehnička polja (uvoz sa starog sajta, test podaci).
		'_fc_legacy_id'          => array( 'label' => __( 'ID na starom sajtu', 'fluxiocargo' ), 'type' => 'hidden' ),
		'_fc_import_tag'         => array( 'label' => __( 'Oznaka uvoza', 'fluxiocargo' ), 'type' => 'hidden' ),
	);
}

add_action(
	'init',
	function () {
		register_post_type(
			'fc_firma',
			array(
				'labels'              => array(
					'name'          => __( 'Firme', 'fluxiocargo' ),
					'singular_name' => __( 'Firma', 'fluxiocargo' ),
					'menu_name'     => __( 'Firme', 'fluxiocargo' ),
					'all_items'     => __( 'Firme', 'fluxiocargo' ),
					'add_new_item'  => __( 'Nova firma', 'fluxiocargo' ),
					'edit_item'     => __( 'Izmena firme', 'fluxiocargo' ),
					'search_items'  => __( 'Pretraga firmi', 'fluxiocargo' ),
					'not_found'     => __( 'Nema firmi.', 'fluxiocargo' ),
				),
				'public'              => true,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => 'fc-companies',
				'show_in_rest'        => false,
				'has_archive'         => false,
				'rewrite'             => array(
					'slug'       => 'firma',
					'with_front' => false,
				),
				'supports'            => array( 'title', 'editor', 'author', 'thumbnail' ),
				'menu_icon'           => 'dashicons-building',
			)
		);
		fc_meta_registruj( 'fc_firma', fc_firma_polja() );
	}
);

/**
 * Meta box-ovi.
 */
add_action(
	'add_meta_boxes_fc_firma',
	function () {
		add_meta_box( 'fc_firma_podaci', __( 'Podaci, pretplata i pravila', 'fluxiocargo' ), fn( $post ) => fc_meta_box( $post, fc_firma_polja() ), 'fc_firma', 'normal', 'high' );
		add_meta_box( 'fc_firma_uplata', __( 'Ručna uplata', 'fluxiocargo' ), 'fc_firma_box_uplata', 'fc_firma', 'side' );
		add_meta_box( 'fc_firma_korisnici', __( 'Korisnici firme', 'fluxiocargo' ), 'fc_firma_box_korisnici', 'fc_firma', 'side' );
		add_meta_box( 'fc_firma_uplate', __( 'Istorija uplata', 'fluxiocargo' ), 'fc_firma_box_uplate', 'fc_firma', 'side', 'low' );
	}
);

add_action(
	'save_post_fc_firma',
	function ( $post_id ) {
		if ( fc_meta_sacuvaj( $post_id, fc_firma_polja() ) ) {
			do_action( 'fc_company_updated', (int) $post_id, array() );
		}
	}
);

/**
 * Ručna uplata (npr. uplata na račun) – produžava pretplatu i pravi zapis o uplati.
 *
 * @param WP_Post $post Firma.
 */
function fc_firma_box_uplata( $post ) {
	if ( 'auto-draft' === $post->post_status ) {
		echo '<p>' . esc_html__( 'Prvo sačuvajte firmu.', 'fluxiocargo' ) . '</p>';
		return;
	}
	$company = fc_get_company( $post->ID );
	echo '<p><strong>' . esc_html( fc_subscription_status_label( fc_subscription_status( $company ) ) ) . '</strong></p>';
	$url = wp_nonce_url( admin_url( 'admin-post.php?action=fc_admin_manual_payment&id=' . $post->ID ), 'fc_admin_manual_payment' );
	?>
	<div class="fc-meta">
		<div class="fc-meta-polje"><label class="fc-meta-oznaka" for="fc-uplata-meseci"><?php esc_html_e( 'Broj meseci', 'fluxiocargo' ); ?></label><input class="fc-meta-unos" type="number" id="fc-uplata-meseci" min="1" max="24" value="1" data-fc-uplata="months"></div>
		<div class="fc-meta-polje"><label class="fc-meta-oznaka" for="fc-uplata-iznos"><?php esc_html_e( 'Iznos', 'fluxiocargo' ); ?></label><input class="fc-meta-unos" type="number" step="0.01" id="fc-uplata-iznos" data-fc-uplata="amount"></div>
		<div class="fc-meta-polje"><label class="fc-meta-oznaka" for="fc-uplata-napomena"><?php esc_html_e( 'Napomena', 'fluxiocargo' ); ?></label><input class="fc-meta-unos" id="fc-uplata-napomena" data-fc-uplata="note" placeholder="<?php esc_attr_e( 'npr. uplata na račun 12.03.', 'fluxiocargo' ); ?>"></div>
		<p><a class="button" href="<?php echo esc_url( $url ); ?>" onclick="var u=new URL(this.href);document.querySelectorAll('[data-fc-uplata]').forEach(function(i){u.searchParams.set(i.dataset.fcUplata,i.value)});this.href=u.toString();"><?php esc_html_e( 'Produži pretplatu', 'fluxiocargo' ); ?></a></p>
	</div>
	<?php
}

/**
 * Korisnici firme (WP korisnici sa user meta _fc_firma_id).
 *
 * @param WP_Post $post Firma.
 */
function fc_firma_box_korisnici( $post ) {
	$clanovi = fc_get_company_members( $post->ID );
	if ( ! $clanovi ) {
		echo '<p>' . esc_html__( 'Nema korisnika.', 'fluxiocargo' ) . '</p>';
		return;
	}
	echo '<table class="fc-meta-tabela"><tbody>';
	foreach ( $clanovi as $m ) {
		printf(
			'<tr><td><a href="%s">%s</a><br><small>%s</small></td><td><span class="fc-meta-oznaka-status">%s</span>%s</td></tr>',
			esc_url( get_edit_user_link( $m->user_id ) ),
			esc_html( $m->display_name ),
			esc_html( $m->user_email ),
			esc_html( fc_member_roles()[ $m->member_role ] ?? $m->member_role ),
			$m->activation_key ? ' <span class="fc-meta-oznaka-status is-upozorenje">' . esc_html__( 'neaktiviran', 'fluxiocargo' ) . '</span>' : ''
		);
	}
	echo '</tbody></table>';
}

/**
 * Istorija uplata firme.
 *
 * @param WP_Post $post Firma.
 */
function fc_firma_box_uplate( $post ) {
	$uplate = fc_get_company_payments( $post->ID );
	if ( ! $uplate ) {
		echo '<p>' . esc_html__( 'Nema uplata.', 'fluxiocargo' ) . '</p>';
		return;
	}
	echo '<table class="fc-meta-tabela"><tbody>';
	foreach ( $uplate as $p ) {
		printf(
			'<tr><td>%s<br><small>%s%s</small></td><td>%s</td></tr>',
			esc_html( fc_date( $p->period_from ) . ' – ' . fc_date( $p->period_to ) ),
			esc_html( $p->source ),
			$p->order_id ? ' · <a href="' . esc_url( admin_url( 'post.php?post=' . (int) $p->order_id . '&action=edit' ) ) . '">#' . (int) $p->order_id . '</a>' : '',
			esc_html( fc_format_num( $p->amount ) . ' ' . $p->currency )
		);
	}
	echo '</tbody></table>';
}

add_action(
	'admin_post_fc_admin_manual_payment',
	function () {
		check_admin_referer( 'fc_admin_manual_payment' );
		$id = absint( $_GET['id'] ?? 0 );
		if ( ! current_user_can( 'manage_options' ) || 'fc_firma' !== get_post_type( $id ) ) {
			wp_die( esc_html__( 'Nemate pristup.', 'fluxiocargo' ) );
		}
		fc_extend_subscription(
			$id,
			max( 1, absint( $_GET['months'] ?? 1 ) ),
			array(
				'source'  => 'manual',
				'user_id' => get_current_user_id(),
				'amount'  => fc_num( wp_unslash( $_GET['amount'] ?? 0 ) ),
				'note'    => sanitize_text_field( wp_unslash( $_GET['note'] ?? '' ) ),
			)
		);
		wp_safe_redirect( admin_url( 'post.php?post=' . $id . '&action=edit&fc_msg=extended' ) );
		exit;
	}
);

/*
 * ------------------------------------------------------------------
 * Lista firmi u adminu: kolone, filter, grupne akcije
 * ------------------------------------------------------------------
 */
add_filter(
	'manage_fc_firma_posts_columns',
	function ( $cols ) {
		return array(
			'cb'           => $cols['cb'],
			'title'        => __( 'Firma', 'fluxiocargo' ),
			'fc_tip'       => __( 'Tip', 'fluxiocargo' ),
			'fc_pib'       => 'PIB',
			'fc_grad'      => __( 'Grad', 'fluxiocargo' ),
			'fc_pretplata' => __( 'Pretplata', 'fluxiocargo' ),
			'fc_uvoz'      => __( 'JSON uvoz', 'fluxiocargo' ),
			'date'         => __( 'Član od', 'fluxiocargo' ),
		);
	}
);

add_action(
	'manage_fc_firma_posts_custom_column',
	function ( $col, $post_id ) {
		$c = fc_get_company( $post_id );
		switch ( $col ) {
			case 'fc_tip':
				echo esc_html( fc_company_types()[ $c->type ] ?? '' );
				echo $c->verified ? ' <span class="fc-meta-oznaka-status is-ok">' . esc_html__( 'proverena', 'fluxiocargo' ) . '</span>' : '';
				echo $c->blocked ? ' <span class="fc-meta-oznaka-status is-greska">' . esc_html__( 'blokirana', 'fluxiocargo' ) . '</span>' : '';
				break;
			case 'fc_pib':
				echo esc_html( $c->tax_id );
				break;
			case 'fc_grad':
				echo esc_html( trim( $c->city . ', ' . $c->country, ', ' ) );
				break;
			case 'fc_pretplata':
				$status = fc_subscription_status( $c );
				$klasa  = in_array( $status, array( 'active', 'promo', 'trial' ), true ) ? 'is-ok' : ( 'grace' === $status ? 'is-upozorenje' : 'is-greska' );
				echo '<span class="fc-meta-oznaka-status ' . esc_attr( $klasa ) . '">' . esc_html( fc_subscription_status_label( $status ) ) . '</span><br><small>' . esc_html( $c->subscription_until ? fc_date( $c->subscription_until ) : '—' ) . '</small>';
				break;
			case 'fc_uvoz':
				echo $c->import_approved ? '<span class="fc-meta-oznaka-status is-ok">' . esc_html__( 'odobren', 'fluxiocargo' ) . '</span> <code>' . esc_html( $c->external_id ) . '</code>' : '—';
				break;
		}
	},
	10,
	2
);

/**
 * Filter "Pretplata" iznad liste.
 */
add_action(
	'restrict_manage_posts',
	function ( $post_type ) {
		if ( 'fc_firma' !== $post_type ) {
			return;
		}
		$izbor = sanitize_key( $_GET['fc_status'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
		$opcije = array(
			''        => __( 'Sve firme', 'fluxiocargo' ),
			'active'  => __( 'Pretplata aktivna', 'fluxiocargo' ),
			'grace'   => __( 'U gratis periodu', 'fluxiocargo' ),
			'expired' => __( 'Istekla', 'fluxiocargo' ),
			'blocked' => __( 'Blokirane', 'fluxiocargo' ),
			'import'  => __( 'JSON uvoz odobren', 'fluxiocargo' ),
		);
		echo '<select name="fc_status">';
		foreach ( $opcije as $k => $naziv ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $izbor, $k, false ) . '>' . esc_html( $naziv ) . '</option>';
		}
		echo '</select>';
	}
);

add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || 'fc_firma' !== $q->get( 'post_type' ) ) {
			return;
		}
		$danas = wp_date( 'Y-m-d' );
		$grace = wp_date( 'Y-m-d', strtotime( '-' . fc_grace_days() . ' days' ) );
		switch ( sanitize_key( $_GET['fc_status'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			case 'active':
				$mq = array( array( 'key' => '_fc_subscription_until', 'value' => $danas, 'compare' => '>=', 'type' => 'DATE' ) );
				break;
			case 'grace':
				$mq = array( array( 'key' => '_fc_subscription_until', 'value' => array( $grace, $danas ), 'compare' => 'BETWEEN', 'type' => 'DATE' ) );
				break;
			case 'expired':
				$mq = array(
					'relation' => 'OR',
					array( 'key' => '_fc_subscription_until', 'value' => $grace, 'compare' => '<', 'type' => 'DATE' ),
					array( 'key' => '_fc_subscription_until', 'value' => '' ),
				);
				break;
			case 'blocked':
				$mq = array( array( 'key' => '_fc_blocked', 'value' => 1 ) );
				break;
			case 'import':
				$mq = array( array( 'key' => '_fc_import_approved', 'value' => 1 ) );
				break;
			default:
				$mq = null;
		}
		if ( $mq ) {
			$q->set( 'meta_query', $mq ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
	}
);

/**
 * Grupne akcije: odobri / ukini JSON uvoz.
 */
add_filter(
	'bulk_actions-edit-fc_firma',
	function ( $akcije ) {
		$akcije['fc_uvoz_da'] = __( 'Odobri JSON uvoz', 'fluxiocargo' );
		$akcije['fc_uvoz_ne'] = __( 'Ukini JSON uvoz', 'fluxiocargo' );
		return $akcije;
	}
);
add_filter(
	'handle_bulk_actions-edit-fc_firma',
	function ( $url, $akcija, $ids ) {
		if ( in_array( $akcija, array( 'fc_uvoz_da', 'fc_uvoz_ne' ), true ) ) {
			foreach ( $ids as $id ) {
				update_post_meta( (int) $id, '_fc_import_approved', 'fc_uvoz_da' === $akcija ? 1 : 0 );
			}
			$url = add_query_arg( 'fc_msg', 'saved', $url );
		}
		return $url;
	},
	10,
	3
);

/**
 * Pretraga u adminu i po PIB-u, mejlu i gradu (meta), ne samo po nazivu.
 */
add_filter(
	'posts_search',
	function ( $search, $q ) {
		global $wpdb;
		$s = (string) $q->get( 's' );
		if ( ! is_admin() || ! $q->is_main_query() || 'fc_firma' !== $q->get( 'post_type' ) || '' === $s ) {
			return $search;
		}
		$like = '%' . $wpdb->esc_like( $s ) . '%';
		return $wpdb->prepare( " AND ( {$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.ID IN ( SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key IN ('_fc_tax_id','_fc_email','_fc_city') AND meta_value LIKE %s ) ) ", $like, $like );
	},
	10,
	2
);

/**
 * Link "Pokreni podsetnike sada" iznad liste (test cron-a).
 */
add_filter(
	'views_edit-fc_firma',
	function ( $views ) {
		$views['fc_podsetnici'] = '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=fc_admin_run_reminders' ), 'fc_admin_run_reminders' ) ) . '">' . esc_html__( 'Pokreni podsetnike sada', 'fluxiocargo' ) . '</a>';
		return $views;
	}
);
add_action(
	'admin_post_fc_admin_run_reminders',
	function () {
		check_admin_referer( 'fc_admin_run_reminders' );
		if ( current_user_can( 'manage_options' ) ) {
			fc_run_subscription_reminders();
		}
		wp_safe_redirect( admin_url( 'edit.php?post_type=fc_firma&fc_msg=reminders' ) );
		exit;
	}
);
