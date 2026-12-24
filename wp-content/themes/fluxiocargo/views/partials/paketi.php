<?php
/**
 * Paketi koji postoje na sajtu – UŽIVO iz podešavanja (blok "fc_paketi" na stranici Cenovnik i na početnoj).
 *
 *   1. Pretplata na berzu    cena: WooCommerce proizvod pretplate ili Berza → Podešavanja → Pretplata
 *   2. WhatsApp paketi       samo aktivni: Berza → WhatsApp → Paketi (cena iz proizvoda ili tekst)
 *
 * Dugme: gost → registracija; član → plaćanje (pretplata) ili Moj nalog → Obaveštenja (WhatsApp).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_clan   = is_user_logged_in() && fc_current_company();
$fc_trial  = (int) fc_option( 'trial_days' );
$fc_planovi = array(
	array(
		'naziv'   => __( 'Pretplata na berzu', 'fluxiocargo' ),
		'oznaka'  => __( 'Osnovni paket', 'fluxiocargo' ),
		'cena'    => wp_strip_all_tags( fc_subscription_price_html() ),
		'opis'    => $fc_trial ? sprintf( __( 'Jedna cena za celu firmu. Prvih %d dana besplatno.', 'fluxiocargo' ), $fc_trial ) : __( 'Jedna cena za celu firmu, svi korisnici.', 'fluxiocargo' ),
		'stavke'  => array_filter( array_map( 'trim', explode( "\n", (string) fc_option( 'pricing_features' ) ) ) ),
		'dugme'   => $fc_clan ? __( 'Plati / produži', 'fluxiocargo' ) : __( 'Otvori nalog', 'fluxiocargo' ),
		'url'     => $fc_clan ? fc_renew_url() : fc_page_url( 'register' ),
		'istaknut' => true,
	),
);
if ( function_exists( 'fc_wa_paketi' ) ) {
	foreach ( fc_wa_paketi() as $fc_p ) {
		if ( empty( $fc_p['aktivan'] ) ) {
			continue;
		}
		$fc_planovi[] = array(
			'naziv'    => $fc_p['naziv'],
			'oznaka'   => __( 'Dodatak – WhatsApp', 'fluxiocargo' ),
			'cena'     => $fc_p['cena_tekst'],
			'opis'     => $fc_p['opis'],
			'stavke'   => $fc_p['stavke'],
			'dugme'    => $fc_clan ? __( 'Uključi obaveštenja', 'fluxiocargo' ) : __( 'Otvori nalog', 'fluxiocargo' ),
			'url'      => $fc_clan ? fc_page_url( 'notifications' ) : fc_page_url( 'register' ),
			'istaknut' => false,
		);
	}
}
$fc_kolone = min( 4, count( $fc_planovi ) );
?>
<div class="fc-paketi grid gap-6 md:grid-cols-2 <?php echo 4 === $fc_kolone ? 'xl:grid-cols-4' : 'xl:grid-cols-3'; ?>">
	<?php foreach ( $fc_planovi as $fc_plan ) : ?>
		<div class="flex flex-col overflow-hidden rounded-2xl border bg-white shadow-card <?php echo $fc_plan['istaknut'] ? 'border-primary ring-2 ring-primary/15' : 'border-border'; ?>">
			<div class="<?php echo $fc_plan['istaknut'] ? 'bg-primary' : 'bg-secondary'; ?> border-b-8 border-white/25 px-6 py-5 text-center">
				<p class="text-xs font-semibold uppercase tracking-wider text-white/70"><?php echo esc_html( $fc_plan['oznaka'] ); ?></p>
				<h3 class="mt-1 text-xl text-white"><?php echo esc_html( $fc_plan['naziv'] ); ?></h3>
			</div>
			<div class="flex flex-1 flex-col p-6">
				<p class="text-center text-4xl font-bold leading-none text-secondary"><?php echo esc_html( $fc_plan['cena'] ); ?></p>
				<p class="mt-1 text-center text-sm text-muted-foreground"><?php esc_html_e( 'mesečno', 'fluxiocargo' ); ?></p>
				<p class="mt-4 text-center text-sm text-muted-foreground"><?php echo esc_html( $fc_plan['opis'] ); ?></p>
				<ul class="mt-5 space-y-2 border-t border-border pt-5 text-sm">
					<?php foreach ( $fc_plan['stavke'] as $fc_s ) : ?>
						<li class="flex gap-2"><span class="mt-0.5 shrink-0 text-primary"><?php echo fc_icon( 'check', 'h-4 w-4' ); // phpcs:ignore ?></span><span><?php echo esc_html( $fc_s ); ?></span></li>
					<?php endforeach; ?>
				</ul>
				<div class="mt-auto pt-6">
					<a class="<?php echo $fc_plan['istaknut'] ? 'fc-btn' : 'fc-btn-outline'; ?> w-full" href="<?php echo esc_url( $fc_plan['url'] ); ?>"><?php echo esc_html( $fc_plan['dugme'] ); ?></a>
				</div>
			</div>
		</div>
	<?php endforeach; ?>
</div>
