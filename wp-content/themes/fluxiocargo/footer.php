<?php
/**
 * Futer: o nama, brzi linkovi (meni "Meni u futeru" ili sistemske stranice), kontakt.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
?>
</main>

<footer class="mt-16 bg-secondary text-white/75">
	<div class="container grid gap-10 py-14 md:grid-cols-2 lg:grid-cols-4">
		<div class="lg:col-span-2">
			<img src="<?php echo esc_url( FC_URI . '/assets/images/logo_white.svg' ); ?>" alt="<?php bloginfo( 'name' ); ?>" class="mb-4 h-10 w-auto">
			<p class="max-w-md text-sm leading-relaxed"><?php echo esc_html( fc_option( 'footer_about' ) ); ?></p>
			<div class="mt-5 flex gap-3">
				<?php foreach ( array( 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn' ) as $fc_key => $fc_label ) : ?>
					<?php if ( fc_option( $fc_key ) ) : ?>
						<a href="<?php echo esc_url( fc_option( $fc_key ) ); ?>" class="rounded-full border border-white/20 px-3 py-1 text-xs hover:border-primary hover:text-white" target="_blank" rel="noopener"><?php echo esc_html( $fc_label ); ?></a>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		</div>

		<div>
			<h3 class="mb-4 text-sm font-semibold uppercase tracking-wider text-white"><?php esc_html_e( 'Berza', 'fluxiocargo' ); ?></h3>
			<?php
			if ( has_nav_menu( 'footer' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'footer',
						'container'      => false,
						'menu_class'     => 'space-y-2 text-sm [&_a:hover]:text-white',
						'depth'          => 1,
					)
				);
			} else {
				echo '<ul class="space-y-2 text-sm">';
				foreach ( array( 'loads', 'trucks', 'warehouses', 'pricing', 'register' ) as $fc_page ) {
					if ( fc_page_id( $fc_page ) ) {
						printf( '<li><a class="hover:text-white" href="%s">%s</a></li>', esc_url( fc_page_url( $fc_page ) ), esc_html( get_the_title( fc_page_id( $fc_page ) ) ) );
					}
				}
				echo '</ul>';
			}
			?>
		</div>

		<div>
			<h3 class="mb-4 text-sm font-semibold uppercase tracking-wider text-white"><?php esc_html_e( 'Kontakt', 'fluxiocargo' ); ?></h3>
			<ul class="space-y-3 text-sm">
				<?php if ( fc_option( 'company_address' ) ) : ?>
					<li><?php echo esc_html( fc_option( 'company_address' ) ); ?></li>
				<?php endif; ?>
				<li><a class="flex items-center gap-2 hover:text-white" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', fc_option( 'company_phone' ) ) ); ?>"><?php echo fc_icon( 'phone', 'w-4 h-4' ); // phpcs:ignore ?> <?php echo esc_html( fc_option( 'company_phone' ) ); ?></a></li>
				<li><a class="flex items-center gap-2 hover:text-white" href="mailto:<?php echo esc_attr( fc_option( 'company_email' ) ); ?>"><?php echo fc_icon( 'mail', 'w-4 h-4' ); // phpcs:ignore ?> <?php echo esc_html( fc_option( 'company_email' ) ); ?></a></li>
			</ul>
		</div>
	</div>
	<div class="border-t border-white/10">
		<div class="container flex flex-col gap-2 py-5 text-xs sm:flex-row sm:justify-between">
			<span>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?></span>
			<?php if ( fc_option( 'terms_url' ) ) : ?>
				<a class="hover:text-white" href="<?php echo esc_url( fc_option( 'terms_url' ) ); ?>" target="_blank"><?php esc_html_e( 'Uslovi korišćenja', 'fluxiocargo' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</footer>

<?php fc_template( 'listings/modal' ); ?>
<?php wp_footer(); ?>
</body>
</html>
