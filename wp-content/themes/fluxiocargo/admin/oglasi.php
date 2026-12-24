<?php
/**
 * Admin: oglasi su CPT-ovi (Berza > Utovari / Slobodni kamioni / Skladišta / Ostale usluge).
 *
 *  - Kolone u listi: šifra, firma, pregleda, promo (istaknut do), prijave/preuzeto
 *  - Akcije u redu: "Istakni X h" (po pravilima firme), "Ukloni promo", "Ponovo otvori"
 *  - Meta box u izmeni oglasa: promo sa proizvoljnim brojem sati, stanje preuzimanja, lista prijava,
 *    link na izmenu kroz formu na sajtu (sva polja oglasa)
 *  - Brisanje = otpad (WordPress standard), vraćanje iz otpada radi normalno
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Kolone liste za sve CPT-ove oglasa.
 */
add_action(
	'admin_init',
	function () {
		foreach ( fc_listing_post_types() as $post_type ) {
			add_filter( "manage_{$post_type}_posts_columns", 'fc_admin_listing_columns' );
			add_action( "manage_{$post_type}_posts_custom_column", 'fc_admin_listing_column', 10, 2 );
			add_filter( "manage_edit-{$post_type}_sortable_columns", 'fc_admin_listing_sortable' );
		}
	}
);

/**
 * Definicija kolona.
 *
 * @param array $cols Kolone.
 * @return array
 */
function fc_admin_listing_columns( $cols ) {
	return array(
		'cb'         => $cols['cb'] ?? '',
		'fc_code'    => __( 'Šifra', 'fluxiocargo' ),
		'title'      => __( 'Oglas', 'fluxiocargo' ),
		'fc_company' => __( 'Firma', 'fluxiocargo' ),
		'fc_views'   => __( 'Pregleda', 'fluxiocargo' ),
		'fc_promo'   => __( 'Promo', 'fluxiocargo' ),
		'fc_apps'    => __( 'Prijave', 'fluxiocargo' ),
		'date'       => $cols['date'] ?? __( 'Datum', 'fluxiocargo' ),
	);
}

/**
 * Sortiranje po promo koloni.
 *
 * @param array $cols Kolone.
 * @return array
 */
function fc_admin_listing_sortable( $cols ) {
	$cols['fc_promo'] = 'fc_promo';
	$cols['fc_views'] = 'fc_views';
	return $cols;
}

// Sortiranje po promo/pregledima radi filter posts_clauses u berza/inc/skladistenje.php (ravna tabela).

/**
 * Sadržaj kolone.
 *
 * @param string $col     Kolona.
 * @param int    $post_id Oglas.
 */
function fc_admin_listing_column( $col, $post_id ) {
	$row = fc_listing_row( $post_id );
	if ( ! $row ) {
		return;
	}
	switch ( $col ) {
		case 'fc_code':
			echo '<code>' . esc_html( $row->code ) . '</code>';
			break;
		case 'fc_company':
			if ( $row->company_id ) {
				printf( '<a href="%s">%s</a>', esc_url( admin_url( 'admin.php?page=fc-companies&edit=' . $row->company_id ) ), esc_html( $row->company_name ) );
			}
			break;
		case 'fc_views':
			echo (int) $row->views;
			break;
		case 'fc_promo':
			$company = fc_get_company( $row->company_id );
			$hours   = max( 1, fc_company_promo_hours( $company ) );
			if ( fc_listing_is_promoted( $row ) ) {
				echo '<strong style="color:#c2410c">★ ' . esc_html( wp_date( 'd.m. H:i', (int) $row->promo_until ) ) . '</strong><br>';
				fc_admin_post_link( 'fc_admin_unpromote', $post_id, __( 'Ukloni', 'fluxiocargo' ) );
				echo ' | ';
			}
			/* translators: %d: sati */
			fc_admin_post_link( 'fc_admin_promote', $post_id, sprintf( __( '+%d h', 'fluxiocargo' ), $hours ), array( 'hours' => $hours ) );
			break;
		case 'fc_apps':
			$apps  = fc_get_applications( array( 'post_id' => $post_id ), 1000 );
			$claim = fc_listing_claim( $row );
			if ( $claim ) {
				echo '<span class="dashicons dashicons-lock" style="color:#475569"></span> ' . esc_html( fc_company_name_cached( $claim['company_id'] ) ) . '<br>';
				fc_admin_post_link( 'fc_admin_reopen', $post_id, __( 'Ponovo otvori', 'fluxiocargo' ) );
			} elseif ( $apps ) {
				/* translators: %d: broj */
				printf( esc_html__( '%d prijava', 'fluxiocargo' ), count( $apps ) );
			} else {
				echo '—';
			}
			break;
	}
}

/**
 * Link za admin-post akciju sa nonce-om (GET).
 *
 * @param string $action  Akcija.
 * @param int    $post_id Oglas.
 * @param string $label   Tekst.
 * @param array  $extra   Dodatni argumenti.
 */
function fc_admin_post_link( $action, $post_id, $label, $extra = array() ) {
	$url = wp_nonce_url(
		add_query_arg(
			array_merge(
				array(
					'action'  => $action,
					'post_id' => (int) $post_id,
				),
				$extra
			),
			admin_url( 'admin-post.php' )
		),
		$action . '_' . (int) $post_id
	);
	printf( '<a href="%s">%s</a>', esc_url( $url ), esc_html( $label ) );
}

/**
 * Provera za admin akcije nad oglasom.
 *
 * @param string $action Akcija.
 * @return int ID oglasa.
 */
function fc_admin_listing_action_verify( $action ) {
	$post_id = absint( $_REQUEST['post_id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		wp_die( esc_html__( 'Nemate dozvolu.', 'fluxiocargo' ) );
	}
	check_admin_referer( $action . '_' . $post_id );
	return $post_id;
}

/**
 * Povratak posle akcije (lista ili izmena oglasa).
 *
 * @param string $msg Poruka.
 */
function fc_admin_listing_back( $msg ) {
	$back = wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=fc_load' );
	wp_safe_redirect( add_query_arg( 'fc_msg', $msg, remove_query_arg( 'fc_msg', $back ) ) );
	exit;
}

add_action(
	'admin_post_fc_admin_promote',
	function () {
		$post_id = fc_admin_listing_action_verify( 'fc_admin_promote' );
		fc_promote_listing( $post_id, max( 1, absint( $_REQUEST['hours'] ?? 0 ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		fc_admin_listing_back( 'promoted' );
	}
);

add_action(
	'admin_post_fc_admin_unpromote',
	function () {
		fc_unpromote_listing( fc_admin_listing_action_verify( 'fc_admin_unpromote' ) );
		fc_admin_listing_back( 'unpromoted' );
	}
);

add_action(
	'admin_post_fc_admin_reopen',
	function () {
		fc_reopen_listing( fc_admin_listing_action_verify( 'fc_admin_reopen' ) );
		fc_admin_listing_back( 'reopened' );
	}
);

/**
 * Meta box "Berza" u izmeni oglasa.
 */
add_action(
	'add_meta_boxes',
	function () {
		foreach ( fc_listing_post_types() as $post_type ) {
			add_meta_box( 'fc_listing_box', __( 'Berza: promo, prijave, podaci', 'fluxiocargo' ), 'fc_admin_listing_metabox', $post_type, 'normal', 'high' );
		}
	}
);

/**
 * Sadržaj meta box-a.
 *
 * @param WP_Post $post Oglas.
 */
function fc_admin_listing_metabox( $post ) {
	$row = fc_listing_row( $post );
	if ( ! $row || ! $row->code ) {
		echo '<p>' . esc_html__( 'Oglasi se objavljuju kroz formu na sajtu (Moj nalog). Ovde administrator menja naslov/opis, ističe oglas i upravlja prijavama.', 'fluxiocargo' ) . '</p>';
		return;
	}
	$k        = fc_listing_kind( $row->kind );
	$company  = fc_get_company( $row->company_id );
	$claim    = fc_listing_claim( $row );
	$apps     = fc_get_applications( array( 'post_id' => $row->id ), 1000 );
	$statuses = fc_application_statuses();
	?>
	<p>
		<strong><?php esc_html_e( 'Šifra', 'fluxiocargo' ); ?>:</strong> <code><?php echo esc_html( $row->code ); ?></code>
		&nbsp; <strong><?php esc_html_e( 'Firma', 'fluxiocargo' ); ?>:</strong> <?php echo $company ? '<a href="' . esc_url( admin_url( 'admin.php?page=fc-companies&edit=' . $company->id ) ) . '">' . esc_html( $company->name ) . '</a>' : '—'; ?>
		&nbsp; <strong><?php esc_html_e( 'Pregleda', 'fluxiocargo' ); ?>:</strong> <?php echo (int) $row->views; ?>
		&nbsp; <a class="button button-small" href="<?php echo esc_url( fc_dashboard_url( $k['tab'], array( 'action' => 'edit', 'id' => $row->id ) ) ); ?>" target="_blank"><?php esc_html_e( 'Izmeni sva polja (forma na sajtu)', 'fluxiocargo' ); ?></a>
	</p>

	<h4><?php esc_html_e( 'Promo (istaknut oglas)', 'fluxiocargo' ); ?></h4>
	<p>
		<?php if ( fc_listing_is_promoted( $row ) ) : ?>
			<strong style="color:#c2410c">★ <?php printf( esc_html__( 'Istaknut do %s', 'fluxiocargo' ), esc_html( wp_date( 'd.m.Y H:i', (int) $row->promo_until ) ) ); ?></strong>
			&nbsp;<?php fc_admin_post_link( 'fc_admin_unpromote', $row->id, __( 'Ukloni promo', 'fluxiocargo' ) ); ?>
		<?php else : ?>
			<?php esc_html_e( 'Oglas trenutno nije istaknut.', 'fluxiocargo' ); ?>
		<?php endif; ?>
	</p>
	<p>
		<label><?php esc_html_e( 'Dodaj sati promo-a', 'fluxiocargo' ); ?>
			<input type="number" min="0" max="8760" name="fc_promo_hours" value="" placeholder="<?php echo esc_attr( (string) fc_company_promo_hours( $company ) ); ?>" style="width:90px">
		</label>
		<span class="description"><?php esc_html_e( 'Upisani broj sati se dodaje pri čuvanju oglasa (dugme Ažuriraj). Podrazumevano za ovu firmu:', 'fluxiocargo' ); ?> <?php echo (int) fc_company_promo_hours( $company ); ?> h</span>
	</p>
	<?php wp_nonce_field( 'fc_listing_metabox', 'fc_listing_metabox_nonce' ); ?>

	<h4><?php esc_html_e( 'Preuzimanje i prijave', 'fluxiocargo' ); ?></h4>
	<p>
		<?php if ( $claim ) : ?>
			<span class="dashicons dashicons-lock"></span>
			<?php printf( esc_html__( 'Zatvoren - pripao firmi %1$s (%2$s, %3$s).', 'fluxiocargo' ), '<strong>' . esc_html( fc_company_name_cached( $claim['company_id'] ) ) . '</strong>', esc_html( 'claim' === $claim['type'] ? __( 'preuzeto', 'fluxiocargo' ) : __( 'prihvaćena prijava', 'fluxiocargo' ) ), esc_html( fc_date( $claim['at'], 'd.m.Y H:i' ) ) ); ?>
			&nbsp;<?php fc_admin_post_link( 'fc_admin_reopen', $row->id, __( 'Ponovo otvori', 'fluxiocargo' ) ); ?>
		<?php else : ?>
			<?php esc_html_e( 'Otvoren za prijave.', 'fluxiocargo' ); ?>
			<?php echo isset( $row->allow_claim ) && '0' === (string) $row->allow_claim ? ' ' . esc_html__( '(vlasnik je isključio ekskluzivno preuzimanje)', 'fluxiocargo' ) : ''; ?>
		<?php endif; ?>
	</p>
	<?php if ( $apps ) : ?>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Firma', 'fluxiocargo' ); ?></th><th><?php esc_html_e( 'Tip', 'fluxiocargo' ); ?></th><th><?php esc_html_e( 'Ponuda', 'fluxiocargo' ); ?></th><th><?php esc_html_e( 'Status', 'fluxiocargo' ); ?></th><th><?php esc_html_e( 'Datum', 'fluxiocargo' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $apps as $app ) : ?>
				<tr>
					<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=fc-companies&edit=' . $app->company_id ) ); ?>"><?php echo esc_html( (string) $app->company_name ); ?></a></td>
					<td><?php echo 'claim' === $app->type ? esc_html__( 'Preuzimanje', 'fluxiocargo' ) : esc_html__( 'Prijava', 'fluxiocargo' ); ?></td>
					<td><?php echo (float) $app->price ? esc_html( fc_format_num( $app->price ) . ' ' . $app->currency ) : ''; ?> <?php echo esc_html( wp_trim_words( (string) $app->message, 15 ) ); ?></td>
					<td><?php echo esc_html( $statuses[ $app->status ] ?? $app->status ); ?></td>
					<td><?php echo esc_html( fc_date( $app->created_at, 'd.m.Y H:i' ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
	<?php
}

/**
 * Čuvanje meta box-a: dodavanje sati promo-a.
 */
add_action(
	'save_post',
	function ( $post_id ) {
		if ( ! isset( $_POST['fc_listing_metabox_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['fc_listing_metabox_nonce'] ), 'fc_listing_metabox' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$hours = absint( $_POST['fc_promo_hours'] ?? 0 );
		if ( $hours ) {
			fc_promote_listing( $post_id, $hours );
		}
	}
);
