<?php
/**
 * Ekran PROFIL FIRME / VOZAČA ([fc_profil_firme], URL /firma/12-naziv/).
 *
 *  - zaglavlje: naziv, tip, mesto, "Proverena", član od, dugme Prati / Pratiš
 *  - brojke: aktivni oglasi, realizovani kao oglašivač, preuzeti (realizovani kao prevoznik), pratioci;
 *    sopstvena firma vidi i broj pregledanih utovara (link na "Pregledani oglasi")
 *  - opis i kontakt (kontakt samo uz aktivnu pretplatu)
 *  - aktivni oglasi firme u karticama
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_c = fc_get_company( fc_imenik_trenutna_firma() );
if ( ! $fc_c || $fc_c->blocked ) {
	fc_view( 'partials/naslov', array( 'title' => __( 'Profil firme', 'fluxiocargo' ) ) );
	echo '<div class="fc-container py-8"><div class="fc-card">' . esc_html__( 'Firma ne postoji ili nije aktivna.', 'fluxiocargo' ) . ' <a href="' . esc_url( fc_page_url( 'companies' ) ) . '">' . esc_html__( 'Sve firme', 'fluxiocargo' ) . '</a></div></div>';
	return;
}

$fc_tipovi = fc_company_types();
$fc_moja   = fc_get_user_company_id() === (int) $fc_c->id;
$fc_lista  = 'driver' === $fc_c->type ? 'drivers' : 'companies';

fc_view(
	'partials/naslov',
	array(
		'title'    => $fc_c->name,
		'subtitle' => ( $fc_tipovi[ $fc_c->type ] ?? '' ) . ' · ' . trim( $fc_c->city . ', ' . fc_country_name( $fc_c->country ), ', ' ),
	)
);
?>
<div class="fc-container py-8">
	<p class="mb-4"><a class="text-sm font-semibold text-primary" href="<?php echo esc_url( fc_page_url( $fc_lista ) ); ?>">&larr; <?php echo 'drivers' === $fc_lista ? esc_html__( 'Svi vozači', 'fluxiocargo' ) : esc_html__( 'Sve firme', 'fluxiocargo' ); ?></a></p>

	<?php if ( ! is_user_logged_in() ) : ?>
		<div class="fc-card"><?php fc_view( 'partials/zakljucano' ); ?></div>
	</div>
		<?php
		return;
	endif;

	$fc_s   = fc_company_stats( $fc_c->id );
	$fc_vid = fc_user_can_view_details();
	?>
	<div class="grid gap-6 lg:grid-cols-3">
		<aside class="space-y-6">
			<div class="fc-card">
				<div class="flex items-center gap-4">
					<div class="grid h-16 w-16 shrink-0 place-items-center rounded-full bg-primary text-2xl font-bold text-white"><?php echo esc_html( mb_strtoupper( mb_substr( $fc_c->name, 0, 1 ) ) ); ?></div>
					<div class="min-w-0">
						<h2 class="text-xl"><?php echo esc_html( $fc_c->name ); ?></h2>
						<div class="mt-1 flex flex-wrap gap-1.5">
							<span class="fc-badge bg-primary-soft text-primary"><?php echo esc_html( $fc_tipovi[ $fc_c->type ] ?? '' ); ?></span>
							<?php if ( $fc_c->verified ) : ?><span class="fc-badge bg-success/10 text-success"><?php echo fc_icon( 'check', 'h-3 w-3' ); // phpcs:ignore ?> <?php esc_html_e( 'Proverena firma', 'fluxiocargo' ); ?></span><?php endif; ?>
						</div>
					</div>
				</div>
				<p class="mt-4 text-sm text-muted-foreground"><?php printf( esc_html__( 'Na berzi od %s', 'fluxiocargo' ), esc_html( fc_date( $fc_c->created_at, 'm.Y.' ) ) ); ?></p>

				<?php if ( ! $fc_moja ) : ?>
					<?php $fc_prati = fc_is_following( $fc_c->id ); ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mt-5">
						<?php wp_nonce_field( 'fc_follow' ); ?>
						<input type="hidden" name="action" value="fc_follow">
						<input type="hidden" name="company_id" value="<?php echo (int) $fc_c->id; ?>">
						<input type="hidden" name="follow" value="<?php echo $fc_prati ? 0 : 1; ?>">
						<button type="submit" class="<?php echo $fc_prati ? 'fc-btn-outline' : 'fc-btn'; ?> w-full"><?php echo fc_icon( $fc_prati ? 'check' : 'plus', 'h-4 w-4' ); // phpcs:ignore ?> <?php echo $fc_prati ? esc_html__( 'Pratiš – prestani', 'fluxiocargo' ) : esc_html__( 'Prati firmu', 'fluxiocargo' ); ?></button>
						<p class="fc-help text-center"><?php esc_html_e( 'Dobijaćete mejl kad objavi novi oglas.', 'fluxiocargo' ); ?> <?php echo fc_pomoc( 'pracenje' ); // phpcs:ignore ?></p>
					</form>
					<?php if ( function_exists( 'fc_saradnja_oznaka' ) && fc_get_user_company_id() ) : ?>
						<div class="mt-4 flex items-center justify-center gap-2"><?php echo fc_saradnja_oznaka( (int) $fc_c->id ); // phpcs:ignore ?> <?php echo fc_pomoc( 'saradnja' ); // phpcs:ignore ?></div>
					<?php endif; ?>
					<?php if ( function_exists( 'fc_direct_offers_enabled' ) && fc_direct_offers_enabled() && 'shipper' !== $fc_c->type && fc_user_has_access() ) : ?>
						<a class="fc-btn-accent mt-3 w-full" href="<?php echo esc_url( fc_job_offer_url( array( 'company_id' => (int) $fc_c->id ) ) ); ?>"><?php echo fc_icon( 'send', 'h-4 w-4' ); // phpcs:ignore ?> <?php esc_html_e( 'Ponudi teret', 'fluxiocargo' ); ?></a>
					<?php endif; ?>
				<?php else : ?>
					<a class="fc-btn-outline mt-5 w-full" href="<?php echo esc_url( fc_dashboard_url( 'company' ) ); ?>"><?php esc_html_e( 'Uredi podatke firme', 'fluxiocargo' ); ?></a>
				<?php endif; ?>
			</div>

			<div class="fc-card">
				<h3 class="mb-3 text-base"><?php esc_html_e( 'Kontakt', 'fluxiocargo' ); ?></h3>
				<?php if ( $fc_vid ) : ?>
					<ul class="space-y-2 text-sm">
						<?php if ( $fc_c->address ) : ?><li><?php echo esc_html( trim( $fc_c->address . ', ' . $fc_c->zip . ' ' . $fc_c->city, ', ' ) ); ?></li><?php endif; ?>
						<?php if ( $fc_c->phone ) : ?><li><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $fc_c->phone ) ); ?>"><?php echo esc_html( $fc_c->phone ); ?></a></li><?php endif; ?>
						<?php if ( $fc_c->email ) : ?><li><a href="mailto:<?php echo esc_attr( $fc_c->email ); ?>"><?php echo esc_html( $fc_c->email ); ?></a></li><?php endif; ?>
						<?php if ( $fc_c->website ) : ?><li><a href="<?php echo esc_url( $fc_c->website ); ?>" target="_blank" rel="noopener nofollow"><?php echo esc_html( wp_parse_url( $fc_c->website, PHP_URL_HOST ) ); ?></a></li><?php endif; ?>
						<?php if ( $fc_c->tax_id ) : ?><li class="text-muted-foreground">PIB: <?php echo esc_html( $fc_c->tax_id ); ?></li><?php endif; ?>
					</ul>
				<?php else : ?>
					<p class="text-sm text-muted-foreground"><?php esc_html_e( 'Kontakt podaci su dostupni uz aktivnu pretplatu.', 'fluxiocargo' ); ?></p>
					<a class="fc-btn fc-btn-sm mt-3" href="<?php echo esc_url( fc_renew_url() ); ?>"><?php esc_html_e( 'Aktiviraj pretplatu', 'fluxiocargo' ); ?></a>
				<?php endif; ?>
			</div>
		</aside>

		<section class="space-y-6 lg:col-span-2">
			<div class="grid grid-cols-2 gap-3 md:grid-cols-4">
				<?php
				$fc_brojke = array(
					array( __( 'Aktivni oglasi', 'fluxiocargo' ), $fc_s['active'], '' ),
					array( __( 'Realizovani oglasi', 'fluxiocargo' ), $fc_s['realized'], __( 'oglasi firme koji su preuzeti', 'fluxiocargo' ) ),
					array( __( 'Preuzeti utovari', 'fluxiocargo' ), $fc_s['taken'], __( 'tuđi oglasi koje je firma realizovala', 'fluxiocargo' ) ),
					array( __( 'Pratioci', 'fluxiocargo' ), $fc_s['followers'], '' ),
				);
				if ( $fc_moja ) {
					$fc_brojke[] = array( __( 'Pregledani utovari', 'fluxiocargo' ), $fc_s['loads_viewed'], __( 'vidi samo vaša firma', 'fluxiocargo' ) );
				}
				foreach ( $fc_brojke as $fc_b ) :
					?>
					<div class="rounded-2xl border border-border bg-white p-4 shadow-card" title="<?php echo esc_attr( $fc_b[2] ); ?>">
						<div class="text-xs font-medium text-muted-foreground"><?php echo esc_html( $fc_b[0] ); ?></div>
						<div class="mt-1 text-3xl font-bold text-secondary"><?php echo esc_html( number_format_i18n( (int) $fc_b[1] ) ); ?></div>
					</div>
				<?php endforeach; ?>
			</div>
			<?php if ( $fc_moja ) : ?>
				<p class="text-sm"><a class="font-semibold text-primary" href="<?php echo esc_url( fc_dashboard_url( 'viewed' ) ); ?>"><?php esc_html_e( 'Pogledaj koje oglase je vaša firma pregledala', 'fluxiocargo' ); ?> →</a></p>
			<?php endif; ?>

			<?php if ( $fc_c->description ) : ?>
				<div class="fc-card"><h3 class="mb-2 text-base"><?php esc_html_e( 'O firmi', 'fluxiocargo' ); ?></h3><p class="whitespace-pre-line text-sm text-muted-foreground"><?php echo esc_html( $fc_c->description ); ?></p></div>
			<?php endif; ?>

			<?php
			foreach ( fc_listing_kinds() as $fc_kind => $fc_k ) :
				$fc_fn  = 'fc_query_' . $fc_k['table'];
				$fc_res = function_exists( $fc_fn ) ? call_user_func( $fc_fn, array( 'company_id' => $fc_c->id ), 1, 6 ) : array( 'items' => array() );
				if ( ! $fc_res['items'] ) {
					continue;
				}
				?>
				<div>
					<h3 class="mb-3 text-lg"><?php echo esc_html( $fc_k['plural'] ); ?> <span class="text-sm font-normal text-muted-foreground">(<?php echo (int) $fc_res['total']; ?>)</span></h3>
					<?php fc_view( 'berza/views/kartice', array( 'items' => $fc_res['items'], 'raspored' => 'kartice', 'kolone' => 2, 'can_view' => $fc_vid ) ); ?>
				</div>
			<?php endforeach; ?>
		</section>
	</div>
</div>
