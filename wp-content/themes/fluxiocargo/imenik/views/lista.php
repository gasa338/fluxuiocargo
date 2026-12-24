<?php
/**
 * Ekran "Firme" ([fc_firme]) i "Vozači" ([fc_vozaci]). Args: lista (companies|drivers).
 *
 * Gost: broj firmi i poziv na prijavu (podaci se ne prikazuju). Član: pretraga i kartice firmi sa
 * brojkama (aktivni i realizovani oglasi, pratioci) i dugmetom "Profil".
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_lista  = 'drivers' === ( $args['lista'] ?? '' ) ? 'drivers' : 'companies';
$fc_types  = fc_imenik_liste()[ $fc_lista ];
$fc_tipovi = fc_company_types();
$fc_f      = array(
	'q'        => fc_request( 'q' ),
	'country'  => fc_request( 'country' ),
	'type'     => fc_request( 'type' ),
	'verified' => fc_request( 'verified' ),
	'sort'     => fc_request( 'sort' ),
);

fc_view(
	'partials/naslov',
	array(
		'title'    => get_the_title(),
		'subtitle' => 'drivers' === $fc_lista
			? __( 'Vozači sa sopstvenim kamionom – profili, slobodni kamioni i realizovane ture.', 'fluxiocargo' )
			: __( 'Nalogodavci, špediteri i transportne firme – profili, aktivni oglasi i realizovani utovari.', 'fluxiocargo' ),
	)
);
?>
<div class="fc-container py-8">
	<?php
	if ( ! is_user_logged_in() ) :
		$fc_broj = fc_imenik_pretraga( $fc_types, array(), 1, 1 )['total'];
		?>
		<div class="fc-card mx-auto max-w-2xl py-12 text-center">
			<div class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-full bg-primary-soft text-primary"><?php echo fc_icon( 'lock', 'h-7 w-7' ); // phpcs:ignore ?></div>
			<h2 class="text-2xl"><?php printf( esc_html( 'drivers' === $fc_lista ? _n( '%s vozač na berzi', '%s vozača na berzi', $fc_broj, 'fluxiocargo' ) : _n( '%s firma na berzi', '%s firmi na berzi', $fc_broj, 'fluxiocargo' ) ), esc_html( number_format_i18n( $fc_broj ) ) ); ?></h2>
			<p class="mt-2 text-muted-foreground"><?php esc_html_e( 'Profili, kontakti i realizovani utovari vidljivi su posle prijave.', 'fluxiocargo' ); ?></p>
			<div class="mt-6 flex justify-center gap-3">
				<a class="fc-btn" href="<?php echo esc_url( fc_page_url( 'login', array( 'redirect_to' => rawurlencode( get_permalink() ) ) ) ); ?>"><?php esc_html_e( 'Prijava', 'fluxiocargo' ); ?></a>
				<a class="fc-btn-outline" href="<?php echo esc_url( fc_page_url( 'register' ) ); ?>"><?php esc_html_e( 'Otvori nalog', 'fluxiocargo' ); ?></a>
			</div>
		</div>
	</div>
		<?php
		return;
	endif;

	$fc_res   = fc_imenik_pretraga( $fc_types, $fc_f, fc_current_page_num(), 24 );
	$fc_stats = fc_company_stats_batch( wp_list_pluck( $fc_res['items'], 'id' ) );
	?>

	<form method="get" class="fc-card mb-6 grid gap-4 md:grid-cols-2 lg:grid-cols-6 lg:items-end">
		<div class="lg:col-span-2"><label class="fc-label"><?php esc_html_e( 'Naziv ili grad', 'fluxiocargo' ); ?></label><input class="fc-input" type="search" name="q" value="<?php echo esc_attr( $fc_f['q'] ); ?>"></div>
		<div><label class="fc-label"><?php esc_html_e( 'Država', 'fluxiocargo' ); ?></label><?php fc_country_select( 'country', $fc_f['country'], array( 'placeholder' => '—' ) ); ?></div>
		<?php if ( count( $fc_types ) > 1 ) : ?>
			<div><label class="fc-label"><?php esc_html_e( 'Tip', 'fluxiocargo' ); ?></label>
				<select class="fc-input" name="type"><option value=""><?php esc_html_e( 'Svi', 'fluxiocargo' ); ?></option><?php foreach ( $fc_types as $fc_t ) : ?><option value="<?php echo esc_attr( $fc_t ); ?>" <?php selected( $fc_f['type'], $fc_t ); ?>><?php echo esc_html( $fc_tipovi[ $fc_t ] ?? $fc_t ); ?></option><?php endforeach; ?></select>
			</div>
		<?php endif; ?>
		<div><label class="fc-label"><?php esc_html_e( 'Redosled', 'fluxiocargo' ); ?></label>
			<select class="fc-input" name="sort"><option value=""><?php esc_html_e( 'Proverene prvo', 'fluxiocargo' ); ?></option><option value="name" <?php selected( $fc_f['sort'], 'name' ); ?>><?php esc_html_e( 'Po nazivu', 'fluxiocargo' ); ?></option><option value="new" <?php selected( $fc_f['sort'], 'new' ); ?>><?php esc_html_e( 'Najnovije', 'fluxiocargo' ); ?></option></select>
		</div>
		<div class="flex items-center gap-3">
			<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="verified" value="1" <?php checked( $fc_f['verified'], '1' ); ?>> <?php esc_html_e( 'Samo proverene', 'fluxiocargo' ); ?></label>
			<button class="fc-btn" type="submit"><?php esc_html_e( 'Traži', 'fluxiocargo' ); ?></button>
		</div>
	</form>

	<p class="mb-4 text-sm text-muted-foreground"><?php printf( esc_html__( 'Pronađeno: %s', 'fluxiocargo' ), '<strong class="text-secondary">' . (int) $fc_res['total'] . '</strong>' ); // phpcs:ignore ?></p>

	<?php if ( ! $fc_res['items'] ) : ?>
		<div class="fc-card py-14 text-center text-muted-foreground"><?php esc_html_e( 'Nema rezultata za izabrane filtere.', 'fluxiocargo' ); ?></div>
	<?php else : ?>
		<div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
			<?php foreach ( $fc_res['items'] as $fc_c ) : ?>
				<?php $fc_s = $fc_stats[ (int) $fc_c->id ]; ?>
				<a href="<?php echo esc_url( fc_company_url( $fc_c ) ); ?>" class="group flex flex-col rounded-2xl border border-border bg-white p-5 shadow-card transition hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-lift">
					<div class="flex items-start gap-3">
						<div class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-primary-soft text-lg font-bold text-primary"><?php echo esc_html( mb_strtoupper( mb_substr( $fc_c->name, 0, 1 ) ) ); ?></div>
						<div class="min-w-0">
							<h3 class="truncate text-lg font-semibold text-secondary group-hover:text-primary"><?php echo esc_html( $fc_c->name ); ?></h3>
							<p class="flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground">
								<?php echo fc_flag( $fc_c->country ); // phpcs:ignore ?> <?php echo esc_html( $fc_c->city ); ?> · <?php echo esc_html( $fc_tipovi[ $fc_c->type ] ?? '' ); ?>
								<?php if ( $fc_c->verified ) : ?><span class="fc-badge bg-success/10 text-success"><?php echo fc_icon( 'check', 'h-3 w-3' ); // phpcs:ignore ?> <?php esc_html_e( 'Proverena', 'fluxiocargo' ); ?></span><?php endif; ?>
							</p>
						</div>
					</div>
					<dl class="mt-5 grid grid-cols-3 gap-2 text-center">
						<div class="rounded-xl bg-muted p-2"><dt class="text-[11px] text-muted-foreground"><?php esc_html_e( 'Aktivni oglasi', 'fluxiocargo' ); ?></dt><dd class="text-lg font-bold text-secondary"><?php echo (int) $fc_s['active']; ?></dd></div>
						<div class="rounded-xl bg-muted p-2"><dt class="text-[11px] text-muted-foreground"><?php esc_html_e( 'Realizovano', 'fluxiocargo' ); ?></dt><dd class="text-lg font-bold text-secondary"><?php echo (int) ( $fc_s['realized'] + $fc_s['taken'] ); ?></dd></div>
						<div class="rounded-xl bg-muted p-2"><dt class="text-[11px] text-muted-foreground"><?php esc_html_e( 'Pratioci', 'fluxiocargo' ); ?></dt><dd class="text-lg font-bold text-secondary"><?php echo (int) $fc_s['followers']; ?></dd></div>
					</dl>
					<span class="mt-4 text-sm font-semibold text-primary"><?php esc_html_e( 'Pogledaj profil', 'fluxiocargo' ); ?> →</span>
				</a>
			<?php endforeach; ?>
		</div>
		<?php fc_view( 'partials/paginacija', array( 'total' => $fc_res['total'], 'per_page' => 24 ) ); ?>
	<?php endif; ?>
</div>
