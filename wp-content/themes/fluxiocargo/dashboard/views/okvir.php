<?php
/**
 * Okvir kontrolne table oko ekrana taba (PUNA ŠIRINA ekrana – fc-container-puno): naslov, upozorenje o pretplati, bočni meni (desktop) /
 * vodoravni meni sa skrolom (mobilni) i sadržaj taba.
 *
 * Args: tab (ključ aktivnog taba), html (HTML ekrana taba).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_current = $args['tab'];
$fc_company = fc_current_company();
$fc_user    = wp_get_current_user();

fc_view(
	'partials/naslov',
	array(
		'title'    => __( 'Moj nalog', 'fluxiocargo' ),
		'subtitle' => $fc_user->display_name . ( $fc_company ? ' · ' . $fc_company->name : '' ),
		'siroko'   => true,
	)
);
?>
<div class="fc-container-puno py-8">
	<?php fc_view( 'pretplata/views/baner' ); ?>
	<div class="grid grid-cols-1 gap-6 lg:grid-cols-[230px_minmax(0,1fr)] 2xl:grid-cols-[250px_minmax(0,1fr)]">
		<aside class="min-w-0">
			<nav class="fc-card p-2 lg:sticky lg:top-[calc(var(--wp-admin--admin-bar--height,0px)+5rem)]" aria-label="<?php esc_attr_e( 'Moj nalog', 'fluxiocargo' ); ?>">
				<ul class="flex gap-1 overflow-x-auto lg:flex-col">
					<?php foreach ( fc_dashboard_tabs() as $fc_key => $fc_tab ) : ?>
						<?php
						if ( $fc_tab[3] && ! fc_can_manage_account() ) {
							continue;
						}
						$fc_active = $fc_key === $fc_current;
						?>
						<li>
							<a href="<?php echo esc_url( fc_dashboard_url( $fc_key ) ); ?>" class="flex items-center gap-3 whitespace-nowrap rounded-lg px-3 py-2.5 text-sm font-medium <?php echo $fc_active ? 'bg-primary text-white' : 'text-muted-foreground hover:bg-muted'; ?>"<?php echo $fc_active ? ' aria-current="page"' : ''; ?>>
								<?php echo fc_icon( $fc_tab[1], 'h-5 w-5' ); // phpcs:ignore ?> <?php echo esc_html( $fc_tab[0] ); ?>
							</a>
						</li>
					<?php endforeach; ?>
					<li class="lg:mt-2 lg:border-t lg:border-border lg:pt-2">
						<a href="<?php echo esc_url( fc_logout_url() ); ?>" class="flex items-center gap-3 whitespace-nowrap rounded-lg px-3 py-2.5 text-sm font-medium text-muted-foreground hover:bg-muted"><?php echo fc_icon( 'logout', 'h-5 w-5' ); // phpcs:ignore ?> <?php esc_html_e( 'Odjava', 'fluxiocargo' ); ?></a>
					</li>
				</ul>
			</nav>
		</aside>
		<section class="min-w-0">
			<?php echo str_replace( 'class="fc-container pt-6"', 'class="mb-4"', $args['html'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- HTML ekrana je već escape-ovan; poruka bez sopstvenog kontejnera. ?>
		</section>
	</div>
</div>
