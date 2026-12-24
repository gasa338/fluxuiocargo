<?php
/**
 * Zaglavlje sajta ([fc_header] u parts/header.html): traka generalnog promo perioda (pretplata/inc/promo.php), gornja traka (kontakt + status
 * pretplate), logo, glavni meni i dugmad naloga.
 *
 * Meni: Izgled → Meniji → lokacija "Glavni meni" (pravi se automatski pri aktivaciji teme).
 * Ako meni ne postoji, prikazuju se stranice berze (fc_meni_stavke() u inc/info-stranice.php).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_tel = fc_option( 'company_phone' );
?>
<?php if ( fc_general_promo_message() ) : ?>
	<div class="bg-accent text-center text-sm font-semibold text-secondary"><div class="fc-container py-2"><?php echo esc_html( fc_general_promo_message() ); ?></div></div>
<?php endif; ?>
<a class="sr-only focus:not-sr-only" href="#fc-main"><?php esc_html_e( 'Preskoči na sadržaj', 'fluxiocargo' ); ?></a>

<div class="bg-secondary text-xs text-white/80">
	<div class="fc-container flex items-center justify-between py-2">
		<div class="flex items-center gap-5">
			<?php if ( $fc_tel ) : ?>
				<a class="flex items-center gap-1.5 hover:text-white" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $fc_tel ) ); ?>"><?php echo fc_icon( 'phone', 'h-4 w-4' ); // phpcs:ignore ?> <?php echo esc_html( $fc_tel ); ?></a>
			<?php endif; ?>
			<?php if ( fc_option( 'company_email' ) ) : ?>
				<a class="hidden items-center gap-1.5 hover:text-white sm:flex" href="mailto:<?php echo esc_attr( fc_option( 'company_email' ) ); ?>"><?php echo fc_icon( 'mail', 'h-4 w-4' ); // phpcs:ignore ?> <?php echo esc_html( fc_option( 'company_email' ) ); ?></a>
			<?php endif; ?>
		</div>
		<?php fc_view( 'pretplata/views/oznaka' ); ?>
	</div>
</div>

<div class="border-b border-border bg-white/95 backdrop-blur" data-fc-header>
	<div class="fc-container flex items-center justify-between gap-6 py-3">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex shrink-0 items-center" rel="home">
			<?php if ( has_custom_logo() ) : ?>
				<?php echo wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'full', false, array( 'class' => 'h-11 w-auto' ) ); ?>
			<?php else : ?>
				<img src="<?php echo esc_url( FC_URI . '/assets/images/logotb8.png' ); ?>" alt="<?php bloginfo( 'name' ); ?>" class="h-11 w-auto">
			<?php endif; ?>
		</a>

		<nav id="fc-nav" class="fixed inset-x-0 top-(--fc-header-h,64px) hidden max-h-[80vh] overflow-y-auto border-b border-border bg-white p-4 shadow-lg lg:static lg:block lg:max-h-none lg:overflow-visible lg:border-0 lg:p-0 lg:shadow-none" aria-label="<?php esc_attr_e( 'Glavni meni', 'fluxiocargo' ); ?>">
			<ul class="fc-menu flex flex-col gap-1 lg:flex-row lg:gap-6">
				<?php foreach ( fc_meni_stavke( 'fc_glavni' ) as $fc_item ) : ?>
					<li class="<?php echo $fc_item[2] ? 'current-menu-item' : ''; ?>"><a href="<?php echo esc_url( $fc_item[1] ); ?>"><?php echo esc_html( $fc_item[0] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
			<div class="mt-4 flex flex-col gap-2 border-t border-border pt-4 lg:hidden">
				<?php fc_view( 'partials/dugmad-naloga' ); ?>
			</div>
		</nav>

		<div class="flex items-center gap-2">
			<div class="hidden items-center gap-2 lg:flex">
				<?php fc_view( 'partials/dugmad-naloga' ); ?>
			</div>
			<button type="button" class="rounded-lg p-2 text-secondary lg:hidden" data-toggle="#fc-nav" aria-label="<?php esc_attr_e( 'Meni', 'fluxiocargo' ); ?>">
				<?php echo fc_icon( 'menu', 'h-7 w-7' ); // phpcs:ignore ?>
			</button>
		</div>
	</div>
</div>
