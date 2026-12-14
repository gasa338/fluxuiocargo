<?php
/**
 * Zaglavlje sajta: gornja traka (kontakt), logo, glavni meni, dugmad za nalog.
 * Meni se podešava u Izgled > Meniji (lokacija "Glavni meni"); dok ga nema, prikazuje se fc_fallback_menu().
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="sr-only focus:not-sr-only" href="#content"><?php esc_html_e( 'Preskoči na sadržaj', 'fluxiocargo' ); ?></a>

<div class="bg-secondary text-white/80 text-xs">
	<div class="container flex items-center justify-between py-2">
		<div class="flex items-center gap-5">
			<?php if ( fc_option( 'company_phone' ) ) : ?>
				<a class="flex items-center gap-1.5 hover:text-white" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', fc_option( 'company_phone' ) ) ); ?>"><?php echo fc_icon( 'phone', 'w-4 h-4' ); // phpcs:ignore ?> <?php echo esc_html( fc_option( 'company_phone' ) ); ?></a>
			<?php endif; ?>
			<?php if ( fc_option( 'company_email' ) ) : ?>
				<a class="hidden sm:flex items-center gap-1.5 hover:text-white" href="mailto:<?php echo esc_attr( fc_option( 'company_email' ) ); ?>"><?php echo fc_icon( 'mail', 'w-4 h-4' ); // phpcs:ignore ?> <?php echo esc_html( fc_option( 'company_email' ) ); ?></a>
			<?php endif; ?>
		</div>
		<?php fc_template( 'common/subscription-pill' ); ?>
	</div>
</div>

<header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur">
	<div class="container flex items-center justify-between gap-6 py-3">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex shrink-0 items-center" rel="home">
			<?php if ( has_custom_logo() ) : ?>
				<?php echo wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'full', false, array( 'class' => 'h-11 w-auto' ) ); ?>
			<?php else : ?>
				<img src="<?php echo esc_url( FC_URI . '/assets/images/logotb8.png' ); ?>" alt="<?php bloginfo( 'name' ); ?>" class="h-11 w-auto">
			<?php endif; ?>
		</a>

		<nav id="fc-nav" class="fixed inset-x-0 top-[var(--fc-header-h,64px)] hidden max-h-[80vh] overflow-y-auto border-b border-slate-200 bg-white p-4 shadow-lg lg:static lg:block lg:max-h-none lg:overflow-visible lg:border-0 lg:p-0 lg:shadow-none" aria-label="<?php esc_attr_e( 'Glavni meni', 'fluxiocargo' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'fc-menu flex flex-col lg:flex-row gap-1 lg:gap-6',
					'fallback_cb'    => 'fc_fallback_menu',
					'depth'          => 2,
				)
			);
			?>
			<div class="mt-4 flex flex-col gap-2 border-t border-slate-100 pt-4 lg:hidden">
				<?php fc_template( 'common/account-buttons' ); ?>
			</div>
		</nav>

		<div class="flex items-center gap-2">
			<div class="hidden items-center gap-2 lg:flex">
				<?php fc_template( 'common/account-buttons' ); ?>
			</div>
			<button type="button" class="rounded-lg p-2 text-secondary lg:hidden" data-toggle="#fc-nav" aria-label="<?php esc_attr_e( 'Meni', 'fluxiocargo' ); ?>">
				<?php echo fc_icon( 'menu', 'w-7 h-7' ); // phpcs:ignore ?>
			</button>
		</div>
	</div>
</header>

<main id="content" class="min-h-[60vh]">
