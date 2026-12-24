<?php
/**
 * Tab ISTORIJA I PODACI ([fc_istorija]): šta se kada desilo u firmi (inc/istorija.php) + izvoz CSV.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_company_id = fc_get_user_company_id();
if ( ! $fc_company_id ) {
	echo '<div class="fc-card">' . esc_html__( 'Nalog nije povezan sa firmom.', 'fluxiocargo' ) . '</div>';
	return;
}
$fc_data = fc_istorija( $fc_company_id, fc_current_page_num(), 50 );
$fc_csv  = wp_nonce_url( admin_url( 'admin-post.php?action=fc_istorija_izvoz' ), 'fc_istorija_izvoz' );
?>
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
	<h2 class="flex items-center gap-2 text-2xl"><?php esc_html_e( 'Istorija i podaci', 'fluxiocargo' ); ?> <?php echo fc_pomoc( 'istorija' ); // phpcs:ignore ?></h2>
	<a class="fc-btn-outline" href="<?php echo esc_url( $fc_csv ); ?>"><?php esc_html_e( 'Preuzmi CSV (istorija + oglasi)', 'fluxiocargo' ); ?></a>
</div>

<div class="overflow-x-auto rounded-lg border border-border bg-white">
	<table class="fc-table">
		<thead><tr><th class="w-40"><?php esc_html_e( 'Vreme', 'fluxiocargo' ); ?></th><th><?php esc_html_e( 'Događaj', 'fluxiocargo' ); ?></th><th class="hidden md:table-cell"><?php esc_html_e( 'Korisnik', 'fluxiocargo' ); ?></th></tr></thead>
		<tbody>
		<?php if ( ! $fc_data['items'] ) : ?>
			<tr><td colspan="3" class="py-8 text-center text-muted-foreground"><?php esc_html_e( 'Još nema zabeleženih događaja.', 'fluxiocargo' ); ?></td></tr>
		<?php endif; ?>
		<?php foreach ( $fc_data['items'] as $fc_h ) : ?>
			<tr>
				<td class="whitespace-nowrap text-muted-foreground"><?php echo esc_html( fc_date( $fc_h->created_at, 'd.m.Y H:i' ) ); ?></td>
				<td><?php echo esc_html( $fc_h->message ); ?></td>
				<td class="hidden text-muted-foreground md:table-cell"><?php echo esc_html( $fc_h->display_name ? $fc_h->display_name : __( 'sistem', 'fluxiocargo' ) ); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
<?php
fc_view(
	'partials/paginacija',
	array(
		'total'    => $fc_data['total'],
		'per_page' => 50,
	)
);
