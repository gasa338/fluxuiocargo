<?php
/**
 * Bočni meni na "Moj nalog". Args: current (ključ aktivnog taba).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
$fc_current = $args['current'];
?>
<nav class="fc-card p-2">
	<ul class="flex gap-1 overflow-x-auto lg:flex-col">
		<?php foreach ( fc_dashboard_tabs() as $fc_key => $fc_tab ) : ?>
			<?php
			if ( $fc_tab[3] && ! fc_is_company_owner() ) {
				continue;
			}
			$fc_active = $fc_key === $fc_current;
			?>
			<li>
				<a href="<?php echo esc_url( fc_dashboard_url( $fc_key ) ); ?>" class="flex items-center gap-3 whitespace-nowrap rounded-lg px-3 py-2.5 text-sm font-medium <?php echo $fc_active ? 'bg-primary text-white' : 'text-slate-600 hover:bg-slate-100'; ?>">
					<?php echo fc_icon( $fc_tab[1], 'w-5 h-5' ); // phpcs:ignore ?> <?php echo esc_html( $fc_tab[0] ); ?>
				</a>
			</li>
		<?php endforeach; ?>
		<li class="lg:mt-2 lg:border-t lg:border-slate-100 lg:pt-2">
			<a href="<?php echo esc_url( fc_logout_url() ); ?>" class="flex items-center gap-3 whitespace-nowrap rounded-lg px-3 py-2.5 text-sm font-medium text-slate-500 hover:bg-slate-100"><?php echo fc_icon( 'logout', 'w-5 h-5' ); // phpcs:ignore ?> <?php esc_html_e( 'Odjava', 'fluxiocargo' ); ?></a>
		</li>
	</ul>
</nav>
