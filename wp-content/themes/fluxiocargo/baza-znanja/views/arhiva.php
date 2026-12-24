<?php
/**
 * Baza znanja – početna (/baza-znanja/), oblast (/baza-znanja/oblast/{x}/), uloga (/baza-znanja/za/{x}/) i oznaka.
 * Pretraga: ?pitanje= (pretražuje naslove i tekst članaka).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_term   = is_tax( array( 'fc_kb_kategorija', 'fc_kb_uloga', 'fc_kb_oznaka' ) ) ? get_queried_object() : null;
$fc_pitanje = sanitize_text_field( (string) fc_request( 'pitanje' ) );
$fc_oblasti = get_terms(
	array(
		'taxonomy'   => 'fc_kb_kategorija',
		'hide_empty' => false,
		'orderby'    => 'term_order',
	)
);
$fc_oblasti = is_wp_error( $fc_oblasti ) ? array() : $fc_oblasti;
$fc_uloge   = get_terms(
	array(
		'taxonomy'   => 'fc_kb_uloga',
		'hide_empty' => true,
	)
);
$fc_uloge   = is_wp_error( $fc_uloge ) ? array() : $fc_uloge;
$fc_ikone   = array(
	'prvi-koraci'       => 'home',
	'nalog-i-firma'     => 'building',
	'oglasi'            => 'box',
	'prijave-i-poslovi' => 'briefcase',
	'pretplata'         => 'card',
	'obavestenja'       => 'mail',
	'firme-i-saradnja'  => 'user',
	'pravila'           => 'lock',
);

// Članci: pretraga ili trenutna oblast/uloga (glavni upit).
$fc_args = array(
	'post_type'      => 'fc_kb',
	'post_status'    => 'publish',
	'posts_per_page' => 100,
	'orderby'        => array(
		'menu_order' => 'ASC',
		'title'      => 'ASC',
	),
);
if ( '' !== $fc_pitanje ) {
	$fc_args['s']       = $fc_pitanje;
	$fc_args['orderby'] = 'relevance';
}
if ( $fc_term ) {
	$fc_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
		array(
			'taxonomy' => $fc_term->taxonomy,
			'terms'    => $fc_term->term_id,
		),
	);
}
$fc_clanci = ( '' !== $fc_pitanje || $fc_term ) ? get_posts( $fc_args ) : array();

/* translators: %s: naziv oblasti */
$fc_naslov = $fc_term ? $fc_term->name : __( 'Baza znanja', 'fluxiocargo' );
fc_view(
	'partials/naslov',
	array(
		'title'    => $fc_naslov,
		'subtitle' => $fc_term ? ( $fc_term->description ? $fc_term->description : __( 'Uputstva iz baze znanja', 'fluxiocargo' ) ) : __( 'Uputstva za korišćenje berze: oglasi, prijave, poslovi, pretplata, obaveštenja i saveti za bezbedno poslovanje.', 'fluxiocargo' ),
	)
);
?>
<div class="fc-container py-10">
	<form method="get" action="<?php echo esc_url( get_post_type_archive_link( 'fc_kb' ) ); ?>" class="mx-auto mb-10 flex max-w-3xl gap-2">
		<input class="fc-input !rounded-full !px-5 !py-3 text-base" type="search" name="pitanje" value="<?php echo esc_attr( $fc_pitanje ); ?>" placeholder="<?php esc_attr_e( 'Šta vas zanima? npr. nalog za prevoz, automatska obnova…', 'fluxiocargo' ); ?>">
		<button class="fc-btn px-6" type="submit"><?php esc_html_e( 'Traži', 'fluxiocargo' ); ?></button>
	</form>

	<?php if ( $fc_uloge ) : ?>
		<div class="mb-8 flex flex-wrap items-center justify-center gap-2">
			<span class="text-sm text-muted-foreground"><?php esc_html_e( 'Za koga:', 'fluxiocargo' ); ?></span>
			<?php foreach ( $fc_uloge as $fc_u ) : ?>
				<a class="fc-badge px-3 py-1 text-sm <?php echo $fc_term && $fc_term->term_id === $fc_u->term_id ? 'bg-primary text-white' : 'bg-primary-soft text-primary hover:bg-primary hover:text-white'; ?>" href="<?php echo esc_url( get_term_link( $fc_u ) ); ?>"><?php echo esc_html( $fc_u->name ); ?></a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ( '' !== $fc_pitanje || $fc_term ) : ?>
		<div class="grid gap-8 lg:grid-cols-[260px_1fr]">
			<aside>
				<nav class="fc-card p-3 lg:sticky lg:top-[calc(var(--wp-admin--admin-bar--height,0px)+5rem)]">
					<p class="px-2 pb-2 text-xs font-semibold uppercase tracking-wider text-muted-foreground"><?php esc_html_e( 'Oblasti', 'fluxiocargo' ); ?></p>
					<ul class="space-y-0.5">
						<li><a class="block rounded-lg px-2 py-1.5 text-sm hover:bg-muted" href="<?php echo esc_url( get_post_type_archive_link( 'fc_kb' ) ); ?>"><?php esc_html_e( 'Sve oblasti', 'fluxiocargo' ); ?></a></li>
						<?php foreach ( $fc_oblasti as $fc_o ) : ?>
							<li><a class="flex justify-between rounded-lg px-2 py-1.5 text-sm <?php echo $fc_o->parent ? 'pl-6 ' : ''; ?><?php echo $fc_term && $fc_term->term_id === $fc_o->term_id ? 'bg-primary text-white' : 'hover:bg-muted'; ?>" href="<?php echo esc_url( get_term_link( $fc_o ) ); ?>"><span><?php echo esc_html( $fc_o->name ); ?></span><span class="opacity-60"><?php echo (int) $fc_o->count; ?></span></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
			</aside>
			<div>
				<?php if ( '' !== $fc_pitanje ) : ?>
					<h2 class="mb-4 text-xl"><?php echo esc_html( sprintf( /* translators: %s: pojam */ __( 'Rezultati za „%s”', 'fluxiocargo' ), $fc_pitanje ) ); ?></h2>
				<?php endif; ?>
				<?php if ( ! $fc_clanci ) : ?>
					<div class="fc-card"><?php esc_html_e( 'Nema uputstava za ovaj pojam. Pokušajte drugom rečju ili nam pišite preko stranice Kontakt.', 'fluxiocargo' ); ?></div>
				<?php endif; ?>
				<div class="grid gap-4 md:grid-cols-2">
					<?php foreach ( $fc_clanci as $fc_c ) : ?>
						<a class="fc-card block transition hover:-translate-y-0.5 hover:shadow-lg" href="<?php echo esc_url( get_permalink( $fc_c ) ); ?>">
							<h3 class="mb-2 flex items-start gap-2 text-lg text-secondary"><?php echo fc_icon( 'book', 'mt-1 h-5 w-5 shrink-0 text-primary' ); // phpcs:ignore ?> <?php echo esc_html( get_the_title( $fc_c ) ); ?></h3>
							<p class="text-sm text-muted-foreground"><?php echo esc_html( $fc_c->post_excerpt ? $fc_c->post_excerpt : wp_trim_words( wp_strip_all_tags( $fc_c->post_content ), 24 ) ); ?></p>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
	<?php else : ?>
		<div class="grid gap-5 md:grid-cols-2 xl:grid-cols-4">
			<?php foreach ( $fc_oblasti as $fc_o ) : ?>
				<?php
				if ( $fc_o->parent ) {
					continue;
				}
				$fc_u_oblasti = get_posts(
					array(
						'post_type'      => 'fc_kb',
						'posts_per_page' => 5,
						'orderby'        => array(
							'menu_order' => 'ASC',
							'title'      => 'ASC',
						),
						'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
							array(
								'taxonomy' => 'fc_kb_kategorija',
								'terms'    => $fc_o->term_id,
							),
						),
					)
				);
				?>
				<div class="fc-card flex flex-col">
					<div class="mb-3 grid h-11 w-11 place-items-center rounded-full bg-primary-soft text-primary"><?php echo fc_icon( $fc_ikone[ $fc_o->slug ] ?? 'book', 'h-5 w-5' ); // phpcs:ignore ?></div>
					<h2 class="text-lg"><a class="text-secondary hover:text-primary" href="<?php echo esc_url( get_term_link( $fc_o ) ); ?>"><?php echo esc_html( $fc_o->name ); ?></a></h2>
					<p class="mb-3 text-sm text-muted-foreground"><?php echo esc_html( $fc_o->description ); ?></p>
					<ul class="mb-4 space-y-1.5 text-sm">
						<?php foreach ( $fc_u_oblasti as $fc_c ) : ?>
							<li><a class="text-secondary hover:text-primary" href="<?php echo esc_url( get_permalink( $fc_c ) ); ?>">→ <?php echo esc_html( get_the_title( $fc_c ) ); ?></a></li>
						<?php endforeach; ?>
					</ul>
					<a class="mt-auto text-sm font-semibold text-primary" href="<?php echo esc_url( get_term_link( $fc_o ) ); ?>"><?php echo esc_html( sprintf( /* translators: %d: broj */ __( 'Sva uputstva (%d)', 'fluxiocargo' ), (int) $fc_o->count ) ); ?></a>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
