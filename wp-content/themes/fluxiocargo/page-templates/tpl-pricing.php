<?php
/**
 * Template Name: Berza - Cenovnik
 *
 * Cena dolazi iz WooCommerce proizvoda pretplate (ili iz opcije "price_label"),
 * stavke paketa iz Opcije teme > Pretplata > "Stavke paketa".
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
get_header();
fc_template( 'layout/page-header', array( 'title' => get_the_title() ) );

$fc_features = array_filter( array_map( 'trim', explode( "\n", (string) fc_option( 'pricing_features' ) ) ) );
$fc_cta      = is_user_logged_in() ? fc_renew_url() : fc_page_url( 'register' );
?>
<div class="container py-14">
	<div class="mx-auto grid max-w-5xl items-center gap-10 lg:grid-cols-2">
		<div>
			<?php
			while ( have_posts() ) {
				the_post();
				echo '<div class="fc-prose">';
				the_content();
				echo '</div>';
			}
			?>
			<ul class="mt-6 space-y-3 text-slate-700">
				<li class="flex gap-3"><span class="text-accent"><?php echo fc_icon( 'check' ); // phpcs:ignore ?></span><?php esc_html_e( 'Plaćanje isključivo online, karticom - pretplata se aktivira odmah.', 'fluxiocargo' ); ?></li>
				<li class="flex gap-3"><span class="text-accent"><?php echo fc_icon( 'check' ); // phpcs:ignore ?></span><?php esc_html_e( 'Jedna uplata važi mesec dana, bez automatskog skidanja novca.', 'fluxiocargo' ); ?></li>
				<?php if ( fc_grace_days() ) : ?>
					<li class="flex gap-3"><span class="text-accent"><?php echo fc_icon( 'check' ); // phpcs:ignore ?></span><?php printf( esc_html__( '%d dana gratis nakon isteka, uz podsetnik emailom.', 'fluxiocargo' ), (int) fc_grace_days() ); ?></li>
				<?php endif; ?>
				<?php if ( (int) fc_option( 'trial_days' ) ) : ?>
					<li class="flex gap-3"><span class="text-accent"><?php echo fc_icon( 'check' ); // phpcs:ignore ?></span><?php printf( esc_html__( 'Prvih %d dana besplatno za nove naloge.', 'fluxiocargo' ), (int) fc_option( 'trial_days' ) ); ?></li>
				<?php endif; ?>
			</ul>
		</div>

		<div class="fc-card relative overflow-hidden border-2 border-primary p-8 text-center">
			<span class="fc-badge absolute right-4 top-4 bg-primary text-white"><?php esc_html_e( 'Sve uključeno', 'fluxiocargo' ); ?></span>
			<p class="text-sm font-semibold uppercase tracking-wider text-primary"><?php esc_html_e( 'Mesečna pretplata', 'fluxiocargo' ); ?></p>
			<p class="mt-3 text-5xl font-extrabold text-secondary"><?php echo wp_kses_post( fc_subscription_price_html() ); ?></p>
			<p class="text-sm text-slate-500"><?php esc_html_e( 'po firmi, mesečno', 'fluxiocargo' ); ?></p>
			<ul class="my-8 space-y-3 text-left">
				<?php foreach ( $fc_features as $fc_feature ) : ?>
					<li class="flex gap-3 text-sm"><span class="text-accent"><?php echo fc_icon( 'check', 'w-5 h-5' ); // phpcs:ignore ?></span><?php echo esc_html( $fc_feature ); ?></li>
				<?php endforeach; ?>
			</ul>
			<a class="fc-btn w-full py-3 text-base" href="<?php echo esc_url( $fc_cta ); ?>"><?php echo is_user_logged_in() ? esc_html__( 'Plati pretplatu', 'fluxiocargo' ) : esc_html__( 'Otvori nalog', 'fluxiocargo' ); ?></a>
		</div>
	</div>
</div>
<?php
get_footer();
