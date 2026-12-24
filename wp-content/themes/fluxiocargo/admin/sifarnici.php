<?php
/**
 * Admin: Berza > Šifarnici - tipovi vozila, nadgradnje/prikolice, tipovi skladišta.
 * Dodavanje, izmena naziva (sr/en), redosled, aktivno/neaktivno, brisanje.
 *
 * Savet: stavku koja je korišćena u oglasima bolje je deaktivirati nego obrisati
 * (stari oglasi tada i dalje prikazuju naziv).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stranica.
 */
function fc_admin_lookups_page() {
	$groups = fc_lookup_groups();
	$group  = sanitize_key( $_GET['group'] ?? 'vehicle_type' ); // phpcs:ignore WordPress.Security.NonceVerification
	$group  = isset( $groups[ $group ] ) ? $group : 'vehicle_type';
	$items  = array_filter(
		fc_all_lookups(),
		function ( $row ) use ( $group ) {
			return $row->group_key === $group;
		}
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Šifarnici', 'fluxiocargo' ); ?></h1>
		<nav class="nav-tab-wrapper">
			<?php foreach ( $groups as $key => $label ) : ?>
				<a class="nav-tab <?php echo $key === $group ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=fc-lookups&group=' . $key ) ); ?>"><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</nav>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'fc_admin_save_lookups' ); ?>
			<input type="hidden" name="action" value="fc_admin_save_lookups">
			<input type="hidden" name="group" value="<?php echo esc_attr( $group ); ?>">
			<table class="wp-list-table widefat fixed striped" style="margin-top:12px;max-width:900px;">
				<thead><tr>
					<th style="width:50px">ID</th>
					<th><?php esc_html_e( 'Naziv (sr)', 'fluxiocargo' ); ?></th>
					<th><?php esc_html_e( 'Naziv (en)', 'fluxiocargo' ); ?></th>
					<th style="width:80px"><?php esc_html_e( 'Redosled', 'fluxiocargo' ); ?></th>
					<th style="width:70px"><?php esc_html_e( 'Aktivno', 'fluxiocargo' ); ?></th>
					<th style="width:70px"><?php esc_html_e( 'Obriši', 'fluxiocargo' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $items as $row ) : ?>
					<tr>
						<td><?php echo (int) $row->id; ?></td>
						<td><input class="widefat" name="items[<?php echo (int) $row->id; ?>][name]" value="<?php echo esc_attr( $row->name ); ?>"></td>
						<td><input class="widefat" name="items[<?php echo (int) $row->id; ?>][name_en]" value="<?php echo esc_attr( $row->name_en ); ?>"></td>
						<td><input type="number" style="width:70px" name="items[<?php echo (int) $row->id; ?>][sort]" value="<?php echo (int) $row->sort; ?>"></td>
						<td><input type="checkbox" name="items[<?php echo (int) $row->id; ?>][active]" value="1" <?php checked( $row->active, 1 ); ?>></td>
						<td><input type="checkbox" name="delete[]" value="<?php echo (int) $row->id; ?>"></td>
					</tr>
				<?php endforeach; ?>
					<tr style="background:#f0f6fc">
						<td><strong>+</strong></td>
						<td><input class="widefat" name="new[name]" placeholder="<?php esc_attr_e( 'Nova stavka', 'fluxiocargo' ); ?>"></td>
						<td><input class="widefat" name="new[name_en]" placeholder="New item"></td>
						<td><input type="number" style="width:70px" name="new[sort]" value="<?php echo count( $items ) + 1; ?>"></td>
						<td colspan="2"></td>
					</tr>
				</tbody>
			</table>
			<?php submit_button( __( 'Sačuvaj izmene', 'fluxiocargo' ) ); ?>
		</form>
	</div>
	<?php
}

add_action(
	'admin_post_fc_admin_save_lookups',
	function () {
		fc_admin_verify( 'fc_admin_save_lookups' );
		$group = sanitize_key( $_POST['group'] ?? '' );
		$raw   = wp_unslash( $_POST );

		foreach ( (array) ( $raw['items'] ?? array() ) as $id => $item ) {
			fc_update_lookup(
				absint( $id ),
				array(
					'name'    => sanitize_text_field( $item['name'] ?? '' ),
					'name_en' => sanitize_text_field( $item['name_en'] ?? '' ),
					'sort'    => (int) ( $item['sort'] ?? 0 ),
					'active'  => empty( $item['active'] ) ? 0 : 1,
				)
			);
		}
		foreach ( (array) ( $raw['delete'] ?? array() ) as $id ) {
			fc_delete_lookup( absint( $id ) );
		}
		if ( ! empty( $raw['new']['name'] ) && isset( fc_lookup_groups()[ $group ] ) ) {
			fc_insert_lookup( $group, $raw['new']['name'], $raw['new']['name_en'] ?? '', (int) ( $raw['new']['sort'] ?? 0 ) );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=fc-lookups&group=' . $group . '&fc_msg=saved' ) );
		exit;
	}
);
