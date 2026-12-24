<?php
/**
 * Ekran CENOVNIK / PRETPLATA ([fc_pretplata]).
 *
 *  - Gost (ili korisnik bez firme): javni cenovnik – indeksira se (SEO).
 *  - Član firme: status pretplate, plaćanje i istorija uplata (pretplata/views/status.php),
 *    u okviru "Moj nalog" (tab Pretplata).
 *
 * Cena: WooCommerce proizvod pretplate (ili opcija "price_label"); stavke paketa: opcija "pricing_features".
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

if ( is_user_logged_in() && fc_current_company() ) {
	fc_view( 'pretplata/views/status' );
	return;
}

$fc_features = array_filter( array_map( 'trim', explode( "\n", (string) fc_option( 'pricing_features' ) ) ) );
$fc_trial    = (int) fc_option( 'trial_days' );

fc_view( 'partials/naslov', array( 'title' => __( 'Cenovnik', 'fluxiocargo' ), 'subtitle' => __( 'Jedna cena za celu firmu – svi korisnici, sve sekcije berze.', 'fluxiocargo' ) ) );
?>
<div class="fc-container py-14">
	<div class="mx-auto grid max-w-5xl items-center gap-10 lg:grid-cols-2">
		<ul class="space-y-3 text-foreground">
			<li class="flex gap-3"><span class="text-success"><?php echo fc_icon( 'check' ); // phpcs:ignore ?></span><?php esc_html_e( 'Plaćanje isključivo online – pretplata se aktivira odmah.', 'fluxiocargo' ); ?></li>
			<li class="flex gap-3"><span class="text-success"><?php echo fc_icon( 'check' ); // phpcs:ignore ?></span><?php esc_html_e( 'Jedna uplata važi mesec dana, bez automatskog skidanja novca.', 'fluxiocargo' ); ?></li>
			<?php if ( fc_grace_days() ) : ?>
				<li class="flex gap-3"><span class="text-success"><?php echo fc_icon( 'check' ); // phpcs:ignore ?></span><?php printf( esc_html__( '%d dana gratis nakon isteka, uz podsetnik emailom.', 'fluxiocargo' ), (int) fc_grace_days() ); ?></li>
			<?php endif; ?>
			<?php if ( $fc_trial ) : ?>
				<li class="flex gap-3"><span class="text-success"><?php echo fc_icon( 'check' ); // phpcs:ignore ?></span><?php printf( esc_html__( 'Prvih %d dana besplatno za nove naloge.', 'fluxiocargo' ), (int) $fc_trial ); ?></li>
			<?php endif; ?>
		</ul>

		<div class="fc-card relative overflow-hidden border-2 border-primary p-8 text-center">
			<span class="fc-badge absolute right-4 top-4 bg-primary text-white"><?php esc_html_e( 'Sve uključeno', 'fluxiocargo' ); ?></span>
			<p class="text-sm font-semibold uppercase tracking-wider text-primary"><?php esc_html_e( 'Mesečna pretplata', 'fluxiocargo' ); ?></p>
			<p class="mt-3 text-5xl font-extrabold text-secondary"><?php echo wp_kses_post( fc_subscription_price_html() ); ?></p>
			<p class="text-sm text-muted-foreground"><?php esc_html_e( 'po firmi, mesečno', 'fluxiocargo' ); ?></p>
			<ul class="my-8 space-y-3 text-left">
				<?php foreach ( $fc_features as $fc_feature ) : ?>
					<li class="flex gap-3 text-sm"><span class="text-success"><?php echo fc_icon( 'check', 'h-5 w-5' ); // phpcs:ignore ?></span><?php echo esc_html( $fc_feature ); ?></li>
				<?php endforeach; ?>
			</ul>
			<a class="fc-btn w-full py-3 text-base" href="<?php echo esc_url( fc_page_url( 'register' ) ); ?>"><?php esc_html_e( 'Otvori nalog', 'fluxiocargo' ); ?></a>
		</div>
	</div>
</div>
