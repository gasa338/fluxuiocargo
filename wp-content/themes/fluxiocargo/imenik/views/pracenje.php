<?php
/**
 * "Moj nalog" > Praćenje: firme i vozači koje pratim (+ njihovi najnoviji oglasi).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_firme  = fc_followed_companies();
$fc_tipovi = fc_company_types();
?>
<h2 class="flex items-center gap-2 mb-1 text-2xl"><?php esc_html_e( 'Praćenje', 'fluxiocargo' ); ?> <?php echo fc_pomoc( 'pracenje' ); // phpcs:ignore ?></h2>
<p class="mb-6 text-sm text-muted-foreground"><?php esc_html_e( 'Kada firma koju pratite objavi novi oglas, dobijate mejl. Firmu pratite dugmetom „Prati firmu” na njenom profilu.', 'fluxiocargo' ); ?></p>

<?php if ( ! $fc_firme ) : ?>
	<div class="fc-card py-12 text-center">
		<p class="text-muted-foreground"><?php esc_html_e( 'Još ne pratite nijednu firmu.', 'fluxiocargo' ); ?></p>
		<div class="mt-4 flex justify-center gap-3">
			<a class="fc-btn" href="<?php echo esc_url( fc_page_url( 'companies' ) ); ?>"><?php esc_html_e( 'Firme', 'fluxiocargo' ); ?></a>
			<a class="fc-btn-outline" href="<?php echo esc_url( fc_page_url( 'drivers' ) ); ?>"><?php esc_html_e( 'Vozači', 'fluxiocargo' ); ?></a>
		</div>
	</div>
	<?php
	return;
endif;
?>
<div class="space-y-4">
	<?php foreach ( $fc_firme as $fc_c ) : ?>
		<div class="fc-card flex flex-wrap items-center justify-between gap-4">
			<a class="flex min-w-0 items-center gap-3" href="<?php echo esc_url( fc_company_url( $fc_c ) ); ?>">
				<span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-primary-soft font-bold text-primary"><?php echo esc_html( mb_strtoupper( mb_substr( $fc_c->name, 0, 1 ) ) ); ?></span>
				<span class="min-w-0">
					<span class="block truncate font-semibold text-secondary"><?php echo esc_html( $fc_c->name ); ?></span>
					<span class="block text-xs text-muted-foreground"><?php echo esc_html( ( $fc_tipovi[ $fc_c->type ] ?? '' ) . ' · ' . $fc_c->city ); ?> · <?php printf( esc_html__( 'pratite od %s', 'fluxiocargo' ), esc_html( fc_date( $fc_c->followed_at ) ) ); ?></span>
				</span>
			</a>
			<div class="flex items-center gap-2">
				<a class="fc-btn-outline fc-btn-sm" href="<?php echo esc_url( fc_company_url( $fc_c ) ); ?>"><?php esc_html_e( 'Profil i oglasi', 'fluxiocargo' ); ?></a>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'fc_follow' ); ?>
					<input type="hidden" name="action" value="fc_follow">
					<input type="hidden" name="company_id" value="<?php echo (int) $fc_c->id; ?>">
					<input type="hidden" name="follow" value="0">
					<button type="submit" class="fc-btn-danger fc-btn-sm"><?php esc_html_e( 'Prestani', 'fluxiocargo' ); ?></button>
				</form>
			</div>
		</div>
	<?php endforeach; ?>
</div>
