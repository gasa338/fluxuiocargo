<?php
/**
 * "Moj nalog" > Pregledani oglasi: oglasi koje je moja firma otvarala (ko, kada, koliko puta).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_company_id = fc_get_user_company_id();
if ( ! $fc_company_id ) {
	return;
}
$fc_kind = sanitize_key( fc_request( 'vrsta' ) );
$fc_kind = fc_listing_kind( $fc_kind ) ? $fc_kind : '';
$fc_res  = fc_company_viewed_listings( $fc_company_id, $fc_kind, fc_current_page_num(), 20 );
$fc_s    = fc_company_stats( $fc_company_id );
?>
<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
	<div>
		<h2 class="flex items-center gap-2 text-2xl"><?php esc_html_e( 'Pregledani oglasi', 'fluxiocargo' ); ?> <?php echo fc_pomoc( 'pregledani-oglasi' ); // phpcs:ignore ?></h2>
		<p class="text-sm text-muted-foreground"><?php printf( esc_html__( 'Vaša firma je pregledala %1$s utovara i realizovala %2$s (preuzeti utovari + realizovani sopstveni oglasi).', 'fluxiocargo' ), '<strong>' . (int) $fc_s['loads_viewed'] . '</strong>', '<strong>' . (int) ( $fc_s['taken'] + $fc_s['realized'] ) . '</strong>' ); // phpcs:ignore ?></p>
	</div>
	<div class="inline-flex flex-wrap rounded-full border border-border bg-white p-1">
		<a href="<?php echo esc_url( remove_query_arg( array( 'vrsta', 'pg' ) ) ); ?>" class="rounded-full px-3 py-1 text-xs font-semibold <?php echo $fc_kind ? 'text-secondary' : 'bg-primary text-white'; ?>"><?php esc_html_e( 'Sve', 'fluxiocargo' ); ?></a>
		<?php foreach ( fc_listing_kinds() as $fc_k_key => $fc_k ) : ?>
			<a href="<?php echo esc_url( add_query_arg( 'vrsta', $fc_k_key, remove_query_arg( 'pg' ) ) ); ?>" class="rounded-full px-3 py-1 text-xs font-semibold <?php echo $fc_kind === $fc_k_key ? 'bg-primary text-white' : 'text-secondary'; ?>"><?php echo esc_html( $fc_k['plural'] ); ?></a>
		<?php endforeach; ?>
	</div>
</div>

<?php if ( ! $fc_res['items'] ) : ?>
	<div class="fc-card py-12 text-center text-muted-foreground"><?php esc_html_e( 'Još niste otvarali oglase drugih firmi.', 'fluxiocargo' ); ?></div>
	<?php
	return;
endif;
?>
<div class="space-y-3">
	<?php foreach ( $fc_res['items'] as $fc_i ) : ?>
		<div>
			<p class="mb-1 text-xs text-muted-foreground">
				<?php
				$fc_u = get_userdata( $fc_i['user_id'] );
				printf(
					/* translators: 1: vreme 2: broj 3: ime */
					esc_html__( 'Poslednji pregled %1$s · %2$d× · %3$s', 'fluxiocargo' ),
					esc_html( fc_date( $fc_i['viewed_at'], 'd.m.Y H:i' ) ),
					(int) $fc_i['views'],
					esc_html( $fc_u ? $fc_u->display_name : '' )
				);
				?>
			</p>
			<?php fc_view( 'berza/views/kartica', array( 'row' => $fc_i['row'], 'raspored' => 'lista', 'can_view' => fc_user_can_view_details() ) ); ?>
		</div>
	<?php endforeach; ?>
</div>
<?php fc_view( 'partials/paginacija', array( 'total' => $fc_res['total'], 'per_page' => 20 ) ); ?>
