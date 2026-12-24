<?php
/**
 * "Moj nalog" > Prijave
 *
 *  - Primljene: prijave i preuzimanja na oglase moje firme (prihvati JEDNU / odbij, ponovo otvori oglas),
 *               uz svaku firmu broj dosadašnjih saradnji (modul poslovi/); prihvatanjem nastaje posao
 *  - Poslate:   moje prijave na tuđe oglase (status, povlačenje dok je na čekanju)
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_company = fc_current_company();
if ( ! $fc_company ) {
	return;
}
$fc_received = fc_get_applications( array( 'owner_company_id' => $fc_company->id ) );
$fc_sent     = fc_get_applications( array( 'company_id' => $fc_company->id ) );
$fc_statuses = fc_application_statuses();
$fc_colors   = array(
	'pending'   => 'bg-amber-100 text-amber-700',
	'accepted'  => 'bg-success/10 text-success',
	'rejected'  => 'bg-red-100 text-red-700',
	'withdrawn' => 'bg-slate-100 text-slate-600',
);

/**
 * Ćelija sa naslovom oglasa (link ili "obrisan").
 *
 * @param object $app Prijava.
 */
$fc_listing_cell = function ( $app ) {
	if ( 'publish' === $app->listing_status ) {
		printf( '<a class="font-semibold text-secondary hover:text-primary" href="%s">%s</a>', esc_url( get_permalink( $app->post_id ) ), esc_html( $app->listing_title ) );
	} else {
		printf( '<span class="text-slate-400">%s</span> <em class="text-xs text-slate-400">(%s)</em>', esc_html( (string) $app->listing_title ), esc_html__( 'obrisan', 'fluxiocargo' ) );
	}
};
?>
<h2 class="flex items-center gap-2 mb-4 text-2xl"><?php esc_html_e( 'Prijave', 'fluxiocargo' ); ?> <?php echo fc_pomoc( 'prijave' ); // phpcs:ignore ?></h2>

<?php if ( ! fc_applications_enabled() && 'off' === fc_claims_mode() ) : ?>
	<div class="fc-alert fc-alert-info"><?php esc_html_e( 'Prijave na oglase su trenutno isključene na berzi.', 'fluxiocargo' ); ?></div>
<?php endif; ?>

<section class="mb-10">
	<h3 class="mb-3 text-lg"><?php esc_html_e( 'Primljene - na moje oglase', 'fluxiocargo' ); ?></h3>
	<div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
		<table class="fc-table">
			<thead><tr>
				<th><?php esc_html_e( 'Oglas', 'fluxiocargo' ); ?></th>
				<th><?php esc_html_e( 'Firma', 'fluxiocargo' ); ?></th>
				<th><?php esc_html_e( 'Ponuda', 'fluxiocargo' ); ?></th>
				<th><?php esc_html_e( 'Status', 'fluxiocargo' ); ?></th>
				<th class="w-48"></th>
			</tr></thead>
			<tbody>
			<?php if ( ! $fc_received ) : ?>
				<tr><td colspan="5" class="py-8 text-center text-slate-500"><?php esc_html_e( 'Još nema prijava na vaše oglase.', 'fluxiocargo' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $fc_received as $fc_app ) : ?>
				<?php $fc_user = get_userdata( (int) $fc_app->user_id ); ?>
				<tr>
					<td><?php $fc_listing_cell( $fc_app ); ?><div class="text-xs text-slate-400"><?php echo esc_html( fc_date( $fc_app->created_at, 'd.m.Y H:i' ) ); ?></div></td>
					<td>
						<span class="font-medium"><?php echo esc_html( (string) $fc_app->company_name ); ?></span>
						<?php if ( function_exists( 'fc_saradnja_oznaka' ) ) : ?><div class="my-1"><?php echo fc_saradnja_oznaka( (int) $fc_app->company_id ); // phpcs:ignore ?></div><?php endif; ?>
						<?php if ( $fc_user ) : ?>
							<div class="text-xs text-slate-500"><?php echo esc_html( $fc_user->display_name ); ?> · <a class="hover:text-primary" href="mailto:<?php echo esc_attr( $fc_user->user_email ); ?>"><?php echo esc_html( $fc_user->user_email ); ?></a></div>
						<?php endif; ?>
					</td>
					<td class="max-w-xs">
						<?php if ( 'claim' === $fc_app->type ) : ?>
							<span class="fc-badge bg-slate-700 text-white"><?php esc_html_e( 'Preuzeto odmah', 'fluxiocargo' ); ?></span>
						<?php endif; ?>
						<?php if ( (float) $fc_app->price ) : ?>
							<strong><?php echo esc_html( fc_format_num( $fc_app->price ) . ' ' . $fc_app->currency ); ?></strong>
						<?php endif; ?>
						<?php if ( $fc_app->message ) : ?>
							<p class="whitespace-pre-line text-xs text-slate-600"><?php echo esc_html( $fc_app->message ); ?></p>
						<?php endif; ?>
					</td>
					<td><span class="fc-badge <?php echo esc_attr( $fc_colors[ $fc_app->status ] ?? '' ); ?>"><?php echo esc_html( $fc_statuses[ $fc_app->status ] ?? $fc_app->status ); ?></span></td>
					<td class="text-right">
						<?php if ( 'pending' === $fc_app->status && 'publish' === $fc_app->listing_status ) : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="inline-flex gap-1">
								<?php wp_nonce_field( 'fc_application_decide' ); ?>
								<input type="hidden" name="action" value="fc_application_decide">
								<input type="hidden" name="application_id" value="<?php echo (int) $fc_app->id; ?>">
								<button type="submit" name="decision" value="accept" class="fc-btn-accent fc-btn-sm"><?php echo fc_icon( 'check', 'w-4 h-4' ); // phpcs:ignore ?> <?php esc_html_e( 'Prihvati', 'fluxiocargo' ); ?></button>
								<button type="submit" name="decision" value="reject" class="fc-btn-danger fc-btn-sm"><?php esc_html_e( 'Odbij', 'fluxiocargo' ); ?></button>
							</form>
						<?php elseif ( 'accepted' === $fc_app->status && 'publish' === $fc_app->listing_status ) : ?>
							<?php $fc_posao = function_exists( 'fc_active_job_for_listing' ) ? fc_active_job_for_listing( (int) $fc_app->post_id ) : null; ?>
							<?php if ( $fc_posao ) : ?>
								<a class="fc-btn fc-btn-sm mb-1" href="<?php echo esc_url( fc_job_url( $fc_posao ) ); ?>"><?php echo fc_icon( 'briefcase', 'w-4 h-4' ); // phpcs:ignore ?> <?php esc_html_e( 'Posao', 'fluxiocargo' ); ?></a>
							<?php endif; ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="inline" data-confirm>
								<?php wp_nonce_field( 'fc_listing_reopen' ); ?>
								<input type="hidden" name="action" value="fc_listing_reopen">
								<input type="hidden" name="post_id" value="<?php echo (int) $fc_app->post_id; ?>">
								<button type="submit" class="fc-btn-outline fc-btn-sm"><?php esc_html_e( 'Ponovo otvori oglas', 'fluxiocargo' ); ?></button>
							</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</section>

<section>
	<h3 class="mb-3 text-lg"><?php esc_html_e( 'Poslate - moje prijave na tuđe oglase', 'fluxiocargo' ); ?></h3>
	<div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
		<table class="fc-table">
			<thead><tr>
				<th><?php esc_html_e( 'Oglas', 'fluxiocargo' ); ?></th>
				<th><?php esc_html_e( 'Moja ponuda', 'fluxiocargo' ); ?></th>
				<th><?php esc_html_e( 'Status', 'fluxiocargo' ); ?></th>
				<th class="w-32"></th>
			</tr></thead>
			<tbody>
			<?php if ( ! $fc_sent ) : ?>
				<tr><td colspan="4" class="py-8 text-center text-slate-500"><?php esc_html_e( 'Niste se prijavili ni na jedan oglas.', 'fluxiocargo' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $fc_sent as $fc_app ) : ?>
				<tr>
					<td><?php $fc_listing_cell( $fc_app ); ?><div class="text-xs text-slate-400"><?php echo esc_html( fc_date( $fc_app->created_at, 'd.m.Y H:i' ) ); ?></div></td>
					<td class="max-w-xs">
						<?php if ( 'claim' === $fc_app->type ) : ?>
							<span class="fc-badge bg-slate-700 text-white"><?php esc_html_e( 'Preuzeto odmah', 'fluxiocargo' ); ?></span>
						<?php endif; ?>
						<?php if ( (float) $fc_app->price ) : ?>
							<strong><?php echo esc_html( fc_format_num( $fc_app->price ) . ' ' . $fc_app->currency ); ?></strong>
						<?php endif; ?>
						<?php if ( $fc_app->message ) : ?>
							<p class="whitespace-pre-line text-xs text-slate-600"><?php echo esc_html( $fc_app->message ); ?></p>
						<?php endif; ?>
					</td>
					<td><span class="fc-badge <?php echo esc_attr( $fc_colors[ $fc_app->status ] ?? '' ); ?>"><?php echo esc_html( $fc_statuses[ $fc_app->status ] ?? $fc_app->status ); ?></span></td>
					<td class="text-right">
						<?php if ( 'pending' === $fc_app->status ) : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="inline" data-confirm>
								<?php wp_nonce_field( 'fc_application_withdraw' ); ?>
								<input type="hidden" name="action" value="fc_application_withdraw">
								<input type="hidden" name="application_id" value="<?php echo (int) $fc_app->id; ?>">
								<button type="submit" class="fc-btn-outline fc-btn-sm"><?php esc_html_e( 'Povuci', 'fluxiocargo' ); ?></button>
							</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</section>
