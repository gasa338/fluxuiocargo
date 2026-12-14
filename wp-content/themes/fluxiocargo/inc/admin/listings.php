<?php
/**
 * Admin: Berza > Oglasi - pregled svih oglasa (utovari, kamioni, skladišta) i brisanje.
 * Tabovi po vrsti oglasa, pretraga po šifri/gradu/firmi.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stranica.
 */
function fc_admin_listings_page() {
	global $wpdb;
	$kinds    = fc_listing_kinds();
	$kind     = sanitize_key( $_GET['kind'] ?? 'load' ); // phpcs:ignore WordPress.Security.NonceVerification
	$kind     = isset( $kinds[ $kind ] ) ? $kind : 'load';
	$search   = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$paged    = max( 1, absint( $_GET['paged'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$per_page = 50;
	$t        = fc_table( $kinds[ $kind ]['table'] );
	$city_col = 'warehouse' === $kind ? 'l.city' : 'l.from_city';

	$where = array( "l.status <> 'deleted'" );
	if ( $search ) {
		$like    = '%' . $wpdb->esc_like( $search ) . '%';
		$where[] = $wpdb->prepare( "(l.code LIKE %s OR $city_col LIKE %s OR c.name LIKE %s)", $like, $like, $like ); // phpcs:ignore WordPress.DB.PreparedSQL
	}
	$sql_w = implode( ' AND ', $where );
	$join  = 'LEFT JOIN ' . fc_table( 'companies' ) . ' c ON c.id = l.company_id';

	$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t l $join WHERE $sql_w" ); // phpcs:ignore WordPress.DB.PreparedSQL
	$rows  = $wpdb->get_results( "SELECT l.*, c.name AS company_name FROM $t l $join WHERE $sql_w ORDER BY l.id DESC LIMIT " . (int) ( ( $paged - 1 ) * $per_page ) . ', ' . (int) $per_page ); // phpcs:ignore WordPress.DB.PreparedSQL
	$base  = admin_url( 'admin.php?page=fc-listings&kind=' . $kind . '&s=' . rawurlencode( $search ) );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Oglasi', 'fluxiocargo' ); ?></h1>
		<nav class="nav-tab-wrapper">
			<?php foreach ( $kinds as $key => $k ) : ?>
				<a class="nav-tab <?php echo $key === $kind ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=fc-listings&kind=' . $key ) ); ?>"><?php echo esc_html( $k['plural'] ); ?></a>
			<?php endforeach; ?>
		</nav>
		<form method="get" style="margin:12px 0;">
			<input type="hidden" name="page" value="fc-listings">
			<input type="hidden" name="kind" value="<?php echo esc_attr( $kind ); ?>">
			<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Šifra, grad, firma', 'fluxiocargo' ); ?>">
			<button class="button"><?php esc_html_e( 'Traži', 'fluxiocargo' ); ?></button>
			<span style="margin-left:8px;"><?php printf( esc_html__( 'Ukupno: %d', 'fluxiocargo' ), (int) $total ); ?></span>
		</form>
		<table class="wp-list-table widefat fixed striped">
			<thead><tr>
				<th style="width:80px"><?php esc_html_e( 'Šifra', 'fluxiocargo' ); ?></th>
				<th><?php esc_html_e( 'Ruta / lokacija', 'fluxiocargo' ); ?></th>
				<th style="width:110px"><?php esc_html_e( 'Datum', 'fluxiocargo' ); ?></th>
				<th><?php esc_html_e( 'Firma', 'fluxiocargo' ); ?></th>
				<th style="width:70px"><?php esc_html_e( 'Pregleda', 'fluxiocargo' ); ?></th>
				<th style="width:130px"><?php esc_html_e( 'Objavljeno', 'fluxiocargo' ); ?></th>
				<th style="width:80px"></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<td><code><?php echo esc_html( $row->code ); ?></code></td>
					<td><?php echo esc_html( 'warehouse' === $kind ? $row->city . ' (' . $row->country . ')' : fc_route_label( $row->from_city, $row->from_country, $row->to_city, $row->to_country ) ); ?></td>
					<td><?php echo esc_html( fc_date( 'load' === $kind ? $row->from_date : $row->date_from ) ); ?></td>
					<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=fc-companies&edit=' . $row->company_id ) ); ?>"><?php echo esc_html( (string) $row->company_name ); ?></a></td>
					<td><?php echo (int) $row->views; ?></td>
					<td><?php echo esc_html( fc_date( $row->created_at, 'd.m.Y H:i' ) ); ?></td>
					<td>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Obrisati oglas?', 'fluxiocargo' ) ); ?>')">
							<?php wp_nonce_field( 'fc_admin_delete_listing' ); ?>
							<input type="hidden" name="action" value="fc_admin_delete_listing">
							<input type="hidden" name="kind" value="<?php echo esc_attr( $kind ); ?>">
							<input type="hidden" name="id" value="<?php echo (int) $row->id; ?>">
							<button class="button-link-delete"><?php esc_html_e( 'Obriši', 'fluxiocargo' ); ?></button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php fc_admin_pagination( $total, $per_page, $paged, $base ); ?>
	</div>
	<?php
}

add_action(
	'admin_post_fc_admin_delete_listing',
	function () {
		fc_admin_verify( 'fc_admin_delete_listing' );
		$kind = sanitize_key( $_POST['kind'] ?? '' );
		fc_delete_listing( $kind, absint( $_POST['id'] ?? 0 ) );
		wp_safe_redirect( admin_url( 'admin.php?page=fc-listings&kind=' . $kind . '&fc_msg=deleted' ) );
		exit;
	}
);
