<?php
/**
 * Paginacija za liste oglasa (?pg=N). Args: total, per_page.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_pages   = (int) ceil( ( $args['total'] ?? 0 ) / max( 1, $args['per_page'] ?? 30 ) );
$fc_current = fc_current_page_num();
if ( $fc_pages < 2 ) {
	return;
}
?>
<nav class="mt-6 flex flex-wrap items-center justify-center gap-1" aria-label="<?php esc_attr_e( 'Strane', 'fluxiocargo' ); ?>">
	<?php for ( $fc_i = 1; $fc_i <= $fc_pages; $fc_i++ ) : ?>
		<?php if ( $fc_i <= 2 || $fc_i > $fc_pages - 2 || abs( $fc_i - $fc_current ) <= 2 ) : ?>
			<a href="<?php echo esc_url( add_query_arg( 'pg', $fc_i ) ); ?>" class="min-w-[2.25rem] rounded-lg border px-3 py-1.5 text-center text-sm font-medium <?php echo $fc_i === $fc_current ? 'border-primary bg-primary text-white' : 'border-slate-200 bg-white hover:border-primary'; ?>"><?php echo (int) $fc_i; ?></a>
		<?php elseif ( 3 === $fc_i || $fc_pages - 2 === $fc_i ) : ?>
			<span class="px-1 text-slate-400">…</span>
		<?php endif; ?>
	<?php endfor; ?>
</nav>
