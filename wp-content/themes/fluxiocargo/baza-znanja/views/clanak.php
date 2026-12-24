<?php
/**
 * Jedan članak baze znanja: sadržaj iz blok editora, oblast i "za koga", sadržaj članka (podnaslovi),
 * ostali članci iz iste oblasti.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_post = get_queried_object();
if ( ! $fc_post instanceof WP_Post ) {
	return;
}
$fc_oblasti = get_the_terms( $fc_post, 'fc_kb_kategorija' );
$fc_oblast  = $fc_oblasti && ! is_wp_error( $fc_oblasti ) ? $fc_oblasti[0] : null;
$fc_uloge   = get_the_terms( $fc_post, 'fc_kb_uloga' );
$fc_oznake  = get_the_terms( $fc_post, 'fc_kb_oznaka' );

// Sadržaj (render blokova) + sidra za podnaslove h2.
$fc_html  = apply_filters( 'the_content', $fc_post->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
$fc_sadrz = array();
$fc_html  = preg_replace_callback(
	'/<h2([^>]*)>(.*?)<\/h2>/su',
	function ( $m ) use ( &$fc_sadrz ) {
		$id         = sanitize_title( wp_strip_all_tags( $m[2] ) );
		$fc_sadrz[] = array( $id, wp_strip_all_tags( $m[2] ) );
		return '<h2' . $m[1] . ' id="' . esc_attr( $id ) . '">' . $m[2] . '</h2>';
	},
	(string) $fc_html
);

$fc_srodni = $fc_oblast ? get_posts(
	array(
		'post_type'      => 'fc_kb',
		'posts_per_page' => 8,
		'post__not_in'   => array( $fc_post->ID ),
		'orderby'        => array(
			'menu_order' => 'ASC',
			'title'      => 'ASC',
		),
		'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'taxonomy' => 'fc_kb_kategorija',
				'terms'    => $fc_oblast->term_id,
			),
		),
	)
) : array();

fc_view(
	'partials/naslov',
	array(
		'title'    => get_the_title( $fc_post ),
		'subtitle' => $fc_post->post_excerpt,
	)
);
?>
<div class="fc-container py-10">
	<p class="mb-6 text-sm">
		<a class="font-semibold text-primary" href="<?php echo esc_url( get_post_type_archive_link( 'fc_kb' ) ); ?>"><?php esc_html_e( 'Baza znanja', 'fluxiocargo' ); ?></a>
		<?php if ( $fc_oblast ) : ?> / <a class="font-semibold text-primary" href="<?php echo esc_url( get_term_link( $fc_oblast ) ); ?>"><?php echo esc_html( $fc_oblast->name ); ?></a><?php endif; ?>
	</p>
	<div class="grid gap-8 lg:grid-cols-[1fr_300px]">
		<article class="fc-card fc-kb-sadrzaj min-w-0 p-6 text-[15px] leading-relaxed md:p-10">
			<?php echo $fc_html; // phpcs:ignore WordPress.Security.EscapeOutput -- the_content. ?>
			<div class="mt-10 flex flex-wrap items-center gap-2 border-t border-border pt-5 text-sm">
				<?php if ( $fc_uloge && ! is_wp_error( $fc_uloge ) ) : ?>
					<span class="text-muted-foreground"><?php esc_html_e( 'Za:', 'fluxiocargo' ); ?></span>
					<?php foreach ( $fc_uloge as $fc_u ) : ?><a class="fc-badge bg-primary-soft text-primary" href="<?php echo esc_url( get_term_link( $fc_u ) ); ?>"><?php echo esc_html( $fc_u->name ); ?></a><?php endforeach; ?>
				<?php endif; ?>
				<?php if ( $fc_oznake && ! is_wp_error( $fc_oznake ) ) : ?>
					<?php foreach ( $fc_oznake as $fc_t ) : ?><a class="fc-badge bg-slate-100 text-slate-600" href="<?php echo esc_url( get_term_link( $fc_t ) ); ?>">#<?php echo esc_html( $fc_t->name ); ?></a><?php endforeach; ?>
				<?php endif; ?>
				<span class="ml-auto text-xs text-muted-foreground"><?php echo esc_html( sprintf( /* translators: %s: datum */ __( 'Ažurirano %s', 'fluxiocargo' ), get_the_modified_date( 'd.m.Y', $fc_post ) ) ); ?></span>
			</div>
		</article>
		<aside class="space-y-4">
			<?php if ( count( $fc_sadrz ) > 1 ) : ?>
				<nav class="fc-card">
					<p class="mb-2 text-xs font-semibold uppercase tracking-wider text-muted-foreground"><?php esc_html_e( 'U ovom uputstvu', 'fluxiocargo' ); ?></p>
					<ul class="space-y-1.5 text-sm">
						<?php foreach ( $fc_sadrz as $fc_s ) : ?>
							<li><a class="text-secondary hover:text-primary" href="#<?php echo esc_attr( $fc_s[0] ); ?>"><?php echo esc_html( $fc_s[1] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>
			<?php if ( $fc_srodni ) : ?>
				<nav class="fc-card">
					<p class="mb-2 text-xs font-semibold uppercase tracking-wider text-muted-foreground"><?php echo esc_html( $fc_oblast->name ); ?></p>
					<ul class="space-y-1.5 text-sm">
						<?php foreach ( $fc_srodni as $fc_c ) : ?>
							<li><a class="text-secondary hover:text-primary" href="<?php echo esc_url( get_permalink( $fc_c ) ); ?>">→ <?php echo esc_html( get_the_title( $fc_c ) ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>
			<div class="fc-card bg-secondary text-white">
				<p class="mb-1 font-semibold"><?php esc_html_e( 'Niste našli odgovor?', 'fluxiocargo' ); ?></p>
				<p class="mb-3 text-sm text-white/70"><?php esc_html_e( 'Pišite nam – odgovaramo radnim danima u toku dana.', 'fluxiocargo' ); ?></p>
				<a class="fc-btn-accent fc-btn-sm" href="<?php echo esc_url( fc_page_url( 'contact' ) ); ?>"><?php esc_html_e( 'Kontakt', 'fluxiocargo' ); ?></a>
			</div>
		</aside>
	</div>
</div>
