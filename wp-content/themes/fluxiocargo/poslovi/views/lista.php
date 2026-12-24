<?php
/**
 * "Moj nalog" > Poslovi.
 *
 *   bez parametara  lista poslova (Čeka mene / U toku / Ponude / Završeni) + partneri sa brojem saradnji
 *   ?id=ID          jedan posao (poslovi/views/posao.php)
 *   ?ponudi=1       forma "Ponudi teret prevozniku" (poslovi/views/ponudi.php; &post_id= &company_id= unapred izabrano)
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_company = fc_current_company();
if ( ! $fc_company ) {
	return;
}
if ( absint( fc_request( 'id' ) ) ) {
	fc_view( 'poslovi/views/posao', array( 'job' => fc_get_job( absint( fc_request( 'id' ) ) ) ) );
	return;
}
if ( fc_request( 'ponudi' ) ) {
	fc_view( 'poslovi/views/ponudi', array() );
	return;
}

$fc_svi    = fc_get_jobs( array( 'company_id' => $fc_company->id ) );
$fc_grupe  = array(
	'cekam'    => array( __( 'Čeka moju radnju', 'fluxiocargo' ), array() ),
	'u_toku'   => array( __( 'U toku', 'fluxiocargo' ), array() ),
	'ponude'   => array( __( 'Ponude tereta', 'fluxiocargo' ), array() ),
	'zavrseni' => array( __( 'Završeni i otkazani', 'fluxiocargo' ), array() ),
);
foreach ( $fc_svi as $fc_j ) {
	$fc_uloga = fc_job_role( $fc_j, $fc_company->id );
	$fc_moje  = ( 'carrier' === $fc_uloga && in_array( $fc_j->status, array( 'offered', 'ordered' ), true ) ) || ( 'shipper' === $fc_uloga && 'reserved' === $fc_j->status );
	if ( $fc_moje ) {
		$fc_grupe['cekam'][1][] = $fc_j;
	} elseif ( in_array( $fc_j->status, fc_job_active_statuses(), true ) ) {
		$fc_grupe['u_toku'][1][] = $fc_j;
	} elseif ( 'offered' === $fc_j->status ) {
		$fc_grupe['ponude'][1][] = $fc_j;
	} else {
		$fc_grupe['zavrseni'][1][] = $fc_j;
	}
}
$fc_partneri = fc_partneri( $fc_company->id, 12 );
?>
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
	<h2 class="flex items-center gap-2 text-2xl"><?php esc_html_e( 'Poslovi', 'fluxiocargo' ); ?> <?php echo fc_pomoc( 'poslovi' ); // phpcs:ignore ?></h2>
	<?php if ( fc_direct_offers_enabled() ) : ?>
		<a class="fc-btn" href="<?php echo esc_url( fc_job_offer_url() ); ?>"><?php echo fc_icon( 'send', 'w-4 h-4' ); // phpcs:ignore ?> <?php esc_html_e( 'Ponudi teret prevozniku', 'fluxiocargo' ); ?></a>
	<?php endif; ?>
</div>
<p class="mb-6 max-w-3xl text-sm text-muted-foreground"><?php esc_html_e( 'Kada nalogodavac prihvati prijavu (ili prevoznik prihvati ponuđeni teret), nastaje posao: nalogodavac šalje nalog za prevoz, prevoznik potvrdu prevoza – i posao je rezervisan. Teret može biti dodeljen samo jednom prevozniku.', 'fluxiocargo' ); ?></p>

<div class="grid grid-cols-1 gap-6 2xl:grid-cols-[minmax(0,1fr)_340px]">
	<div class="min-w-0 space-y-8">
		<?php foreach ( $fc_grupe as $fc_kljuc => $fc_g ) : ?>
			<?php
			if ( ! $fc_g[1] && 'cekam' !== $fc_kljuc ) {
				continue;
			}
			?>
			<section>
				<h3 class="mb-3 flex items-center gap-2 text-lg"><?php echo esc_html( $fc_g[0] ); ?> <span class="fc-badge bg-slate-100 text-slate-600"><?php echo count( $fc_g[1] ); ?></span></h3>
				<?php if ( ! $fc_g[1] ) : ?>
					<div class="fc-card text-sm text-muted-foreground"><?php esc_html_e( 'Trenutno ništa ne čeka vašu radnju.', 'fluxiocargo' ); ?></div>
				<?php else : ?>
					<div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
						<table class="fc-table">
							<thead><tr>
								<th>#</th>
								<th><?php esc_html_e( 'Oglas', 'fluxiocargo' ); ?></th>
								<th><?php esc_html_e( 'Partner', 'fluxiocargo' ); ?></th>
								<th><?php esc_html_e( 'Moja uloga', 'fluxiocargo' ); ?></th>
								<th><?php esc_html_e( 'Cena', 'fluxiocargo' ); ?></th>
								<th><?php esc_html_e( 'Status', 'fluxiocargo' ); ?></th>
								<th class="w-10"></th>
							</tr></thead>
							<tbody>
							<?php foreach ( $fc_g[1] as $fc_j ) : ?>
								<?php
								$fc_uloga   = fc_job_role( $fc_j, $fc_company->id );
								$fc_partner = 'shipper' === $fc_uloga ? $fc_j->carrier_name : $fc_j->shipper_name;
								?>
								<tr class="cursor-pointer" onclick="if(!event.target.closest('a,button,form')){location.href='<?php echo esc_js( fc_job_url( $fc_j ) ); ?>'}">
									<td class="font-mono text-xs text-slate-500"><?php echo (int) $fc_j->id; ?></td>
									<td><span class="font-semibold text-secondary"><?php echo esc_html( (string) $fc_j->listing_title ); ?></span><div class="text-xs text-slate-400"><?php echo esc_html( fc_date( $fc_j->updated_at ? $fc_j->updated_at : $fc_j->created_at, 'd.m.Y H:i' ) ); ?><?php echo $fc_j->order_no ? ' · ' . esc_html( $fc_j->order_no ) : ''; ?></div></td>
									<td><span class="font-medium"><?php echo esc_html( (string) $fc_partner ); ?></span><div class="mt-1"><?php echo fc_saradnja_oznaka( fc_job_partner_id( $fc_j, $fc_company->id ) ); // phpcs:ignore ?></div></td>
									<td class="text-sm"><?php echo 'shipper' === $fc_uloga ? esc_html__( 'Nalogodavac', 'fluxiocargo' ) : esc_html__( 'Prevoznik', 'fluxiocargo' ); ?></td>
									<td class="whitespace-nowrap font-semibold"><?php echo (float) $fc_j->price ? esc_html( fc_format_num( $fc_j->price ) . ' ' . $fc_j->currency ) : '—'; ?></td>
									<td><span class="fc-badge <?php echo esc_attr( fc_job_status_color( $fc_j->status ) ); ?>"><?php echo esc_html( fc_job_statuses()[ $fc_j->status ] ?? $fc_j->status ); ?></span></td>
									<td class="text-right"><a class="fc-ikona-dugme" href="<?php echo esc_url( fc_job_url( $fc_j ) ); ?>" aria-label="<?php esc_attr_e( 'Otvori posao', 'fluxiocargo' ); ?>"><?php echo fc_icon( 'arrow', 'w-5 h-5' ); // phpcs:ignore ?></a></td>
								</tr>
							<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
			</section>
		<?php endforeach; ?>
	</div>

	<aside class="space-y-4">
		<div class="fc-card">
			<h3 class="mb-1 flex items-center gap-2 text-lg"><?php esc_html_e( 'Partneri', 'fluxiocargo' ); ?> <?php echo fc_pomoc( 'saradnja' ); // phpcs:ignore ?></h3>
			<p class="mb-4 text-xs text-muted-foreground"><?php esc_html_e( 'Firme sa kojima ste radili preko berze i broj potvrđenih poslova.', 'fluxiocargo' ); ?></p>
			<?php if ( ! $fc_partneri ) : ?>
				<p class="text-sm text-slate-500"><?php esc_html_e( 'Još nema potvrđenih poslova.', 'fluxiocargo' ); ?></p>
			<?php endif; ?>
			<ul class="divide-y divide-border">
				<?php foreach ( $fc_partneri as $fc_p ) : ?>
					<li class="flex items-center justify-between gap-3 py-2.5">
						<div class="min-w-0">
							<a class="block truncate font-semibold text-secondary hover:text-primary" href="<?php echo esc_url( function_exists( 'fc_company_url' ) ? fc_company_url( (int) $fc_p->partner_id ) : '#' ); ?>"><?php echo esc_html( (string) $fc_p->name ); ?></a>
							<span class="text-xs text-slate-500"><?php echo esc_html( trim( $fc_p->city . ', ' . $fc_p->country, ', ' ) ); ?></span>
						</div>
						<div class="flex shrink-0 items-center gap-2">
							<span class="fc-badge bg-success/10 text-success" title="<?php esc_attr_e( 'Potvrđeni i realizovani poslovi', 'fluxiocargo' ); ?>"><?php echo (int) $fc_p->jobs; ?>×</span>
							<?php if ( function_exists( 'fc_is_following' ) ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<?php wp_nonce_field( 'fc_follow' ); ?>
									<input type="hidden" name="action" value="fc_follow">
									<input type="hidden" name="company_id" value="<?php echo (int) $fc_p->partner_id; ?>">
									<?php if ( fc_is_following( (int) $fc_p->partner_id ) ) : ?>
										<button class="fc-ikona-dugme text-primary" type="submit" title="<?php esc_attr_e( 'Pratite – klik za prestanak praćenja', 'fluxiocargo' ); ?>"><?php echo fc_icon( 'check', 'w-4 h-4' ); // phpcs:ignore ?></button>
									<?php else : ?>
										<input type="hidden" name="follow" value="1">
										<button class="fc-ikona-dugme" type="submit" title="<?php esc_attr_e( 'Prati firmu', 'fluxiocargo' ); ?>"><?php echo fc_icon( 'plus', 'w-4 h-4' ); // phpcs:ignore ?></button>
									<?php endif; ?>
								</form>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</aside>
</div>
