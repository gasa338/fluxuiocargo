<?php
/**
 * "Ponudi teret prevozniku": nalogodavac bira SVOJ slobodan utovar i prevoznika (partneri, praćene firme
 * ili pretraga po nazivu/gradu) i šalje ponudu. Prevoznik dobija mejl; prvi koji prihvati dobija posao.
 * URL: Poslovi ?ponudi=1 [&post_id=] [&company_id=] [&q=pretraga]
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

if ( ! fc_direct_offers_enabled() ) {
	echo '<div class="fc-card">' . esc_html__( 'Ponuda tereta izabranom prevozniku je trenutno isključena.', 'fluxiocargo' ) . '</div>';
	return;
}

global $wpdb;
$fc_company = fc_current_company();
$fc_post_id = absint( fc_request( 'post_id' ) );
$fc_izabran = absint( fc_request( 'company_id' ) );
$fc_q       = sanitize_text_field( (string) fc_request( 'q' ) );

// Moji slobodni (nedodeljeni) aktivni utovari.
$fc_utovari = fc_run_listing_query(
	'load',
	array(
		'l.claim_company = 0',
		$wpdb->prepare( 'l.active_until >= %s', wp_date( 'Y-m-d' ) ),
	),
	array(
		'company_id' => $fc_company->id,
		'per_page'   => 100,
	)
)['items'];

// Prevoznici: izabran, partneri, praćeni, rezultat pretrage.
$fc_kandidati = array();
$fc_dodaj     = function ( $id, $izvor ) use ( &$fc_kandidati, $fc_company ) {
	$id = (int) $id;
	if ( ! $id || $id === (int) $fc_company->id ) {
		return;
	}
	if ( isset( $fc_kandidati[ $id ] ) ) {
		$fc_kandidati[ $id ]['izvor'][] = $izvor;
		return;
	}
	$c = fc_get_company( $id );
	if ( $c && ! (int) $c->blocked && 'shipper' !== $c->type ) {
		$fc_kandidati[ $id ] = array(
			'c'     => $c,
			'izvor' => array( $izvor ),
		);
	}
};
if ( $fc_izabran ) {
	$fc_dodaj( $fc_izabran, __( 'izabran', 'fluxiocargo' ) );
}
foreach ( fc_partneri( $fc_company->id, 20 ) as $fc_p ) {
	$fc_dodaj( $fc_p->partner_id, __( 'partner', 'fluxiocargo' ) );
}
if ( function_exists( 'fc_followed_companies' ) ) {
	foreach ( (array) fc_followed_companies() as $fc_f ) {
		$fc_dodaj( is_object( $fc_f ) ? ( $fc_f->id ?? $fc_f->company_id ?? 0 ) : $fc_f, __( 'pratite', 'fluxiocargo' ) );
	}
}
if ( mb_strlen( $fc_q ) >= 2 ) {
	// Pretraga firmi po nazivu (WP pretraga naslova) i po gradu (meta).
	$fc_po_nazivu = fc_company_ids( array(), array( 's' => $fc_q, 'posts_per_page' => 20 ) );
	$fc_po_gradu  = fc_company_ids( array( array( 'key' => '_fc_city', 'value' => $fc_q, 'compare' => 'LIKE' ) ), array( 'posts_per_page' => 20 ) );
	foreach ( array_unique( array_merge( $fc_po_nazivu, $fc_po_gradu ) ) as $fc_id ) {
		$fc_dodaj( $fc_id, __( 'pretraga', 'fluxiocargo' ) );
	}
}
$fc_tipovi = fc_company_types();
?>
<p class="mb-3"><a class="text-sm font-semibold text-primary" href="<?php echo esc_url( fc_page_url( 'jobs' ) ); ?>">&larr; <?php esc_html_e( 'Svi poslovi', 'fluxiocargo' ); ?></a></p>
<h2 class="mb-2 flex items-center gap-2 text-2xl"><?php esc_html_e( 'Ponudi teret prevozniku', 'fluxiocargo' ); ?> <?php echo fc_pomoc( 'ponuda-tereta' ); // phpcs:ignore ?></h2>
<p class="mb-6 max-w-3xl text-sm text-muted-foreground"><?php esc_html_e( 'Izaberite svoj slobodan utovar i prevoznika kome ga nudite. Isti teret možete ponuditi većem broju prevoznika – posao dobija prvi koji prihvati, a ostale ponude se automatski povlače.', 'fluxiocargo' ); ?></p>

<?php if ( ! $fc_utovari ) : ?>
	<div class="fc-card">
		<p class="mb-3"><?php esc_html_e( 'Nemate aktivan slobodan utovar koji možete ponuditi.', 'fluxiocargo' ); ?></p>
		<a class="fc-btn" href="<?php echo esc_url( fc_dashboard_url( 'loads', array( 'action' => 'new' ) ) ); ?>"><?php esc_html_e( 'Objavi teret', 'fluxiocargo' ); ?></a>
	</div>
	<?php
	return;
endif;
?>

<form method="get" action="<?php echo esc_url( fc_page_url( 'jobs' ) ); ?>" class="fc-card mb-6 flex flex-wrap items-end gap-3">
	<input type="hidden" name="ponudi" value="1">
	<?php if ( $fc_post_id ) : ?><input type="hidden" name="post_id" value="<?php echo (int) $fc_post_id; ?>"><?php endif; ?>
	<div class="min-w-64 flex-1">
		<label class="fc-label"><?php esc_html_e( 'Pronađi prevoznika (naziv ili grad)', 'fluxiocargo' ); ?></label>
		<input class="fc-input" name="q" value="<?php echo esc_attr( $fc_q ); ?>" placeholder="<?php esc_attr_e( 'npr. Trans ili Novi Sad', 'fluxiocargo' ); ?>">
	</div>
	<button class="fc-btn-outline" type="submit"><?php esc_html_e( 'Traži', 'fluxiocargo' ); ?></button>
</form>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="grid gap-6 xl:grid-cols-2">
	<?php wp_nonce_field( 'fc_job_offer' ); ?>
	<input type="hidden" name="action" value="fc_job_offer">

	<fieldset class="fc-card">
		<legend class="fc-legend"><?php esc_html_e( '1. Teret', 'fluxiocargo' ); ?></legend>
		<div class="max-h-[28rem] space-y-2 overflow-y-auto pr-1">
			<?php foreach ( $fc_utovari as $fc_i => $fc_u ) : ?>
				<label class="flex cursor-pointer items-start gap-3 rounded-xl border border-border p-3 hover:border-primary has-[:checked]:border-primary has-[:checked]:bg-primary-soft">
					<input type="radio" name="post_id" value="<?php echo (int) $fc_u->id; ?>" class="mt-1" required <?php checked( $fc_post_id ? $fc_post_id === (int) $fc_u->id : 0 === $fc_i ); ?>>
					<span>
						<span class="block font-semibold text-secondary"><?php echo esc_html( $fc_u->title ); ?></span>
						<span class="text-xs text-muted-foreground"><?php echo esc_html( $fc_u->code . ' · ' . fc_date_range( $fc_u->from_date, $fc_u->from_date_to ) . ( (float) $fc_u->weight_t ? ' · ' . fc_format_num( $fc_u->weight_t ) . ' t' : '' ) . ( (float) $fc_u->price ? ' · ' . fc_format_num( $fc_u->price ) . ' ' . $fc_u->currency : '' ) ); ?></span>
					</span>
				</label>
			<?php endforeach; ?>
		</div>
	</fieldset>

	<fieldset class="fc-card">
		<legend class="fc-legend"><?php esc_html_e( '2. Prevoznik', 'fluxiocargo' ); ?></legend>
		<?php if ( ! $fc_kandidati ) : ?>
			<p class="text-sm text-muted-foreground"><?php esc_html_e( 'Pronađite prevoznika pretragom iznad ili ga izaberite na listi firmi (dugme „Ponudi teret” na profilu).', 'fluxiocargo' ); ?></p>
		<?php endif; ?>
		<div class="max-h-[28rem] space-y-2 overflow-y-auto pr-1">
			<?php foreach ( $fc_kandidati as $fc_id => $fc_k ) : ?>
				<label class="flex cursor-pointer items-start gap-3 rounded-xl border border-border p-3 hover:border-primary has-[:checked]:border-primary has-[:checked]:bg-primary-soft">
					<input type="radio" name="company_id" value="<?php echo (int) $fc_id; ?>" class="mt-1" required <?php checked( $fc_izabran, $fc_id ); ?>>
					<span class="min-w-0 flex-1">
						<span class="flex flex-wrap items-center gap-2"><span class="font-semibold text-secondary"><?php echo esc_html( $fc_k['c']->name ); ?></span> <?php echo fc_saradnja_oznaka( $fc_id ); // phpcs:ignore ?></span>
						<span class="text-xs text-muted-foreground"><?php echo esc_html( ( $fc_tipovi[ $fc_k['c']->type ] ?? '' ) . ' · ' . trim( $fc_k['c']->city . ', ' . $fc_k['c']->country, ', ' ) . ' · ' . implode( ', ', array_unique( $fc_k['izvor'] ) ) ); ?></span>
					</span>
				</label>
			<?php endforeach; ?>
		</div>
	</fieldset>

	<fieldset class="fc-card xl:col-span-2">
		<legend class="fc-legend"><?php esc_html_e( '3. Uslovi ponude', 'fluxiocargo' ); ?></legend>
		<div class="grid gap-4 md:grid-cols-4">
			<div><label class="fc-label"><?php esc_html_e( 'Cena (prazno = iz oglasa)', 'fluxiocargo' ); ?></label><input class="fc-input" type="number" step="0.01" min="0" name="price"></div>
			<div><label class="fc-label"><?php esc_html_e( 'Valuta', 'fluxiocargo' ); ?></label><?php fc_select( 'currency', fc_currencies(), 'EUR' ); ?></div>
			<div class="md:col-span-2"><label class="fc-label"><?php esc_html_e( 'Poruka prevozniku', 'fluxiocargo' ); ?></label><input class="fc-input" name="message" maxlength="500" placeholder="<?php esc_attr_e( 'npr. Utovar ujutru od 7h, potrebna cerada', 'fluxiocargo' ); ?>"></div>
		</div>
		<button class="fc-btn mt-4" type="submit" <?php disabled( ! $fc_kandidati ); ?>><?php echo fc_icon( 'send', 'w-4 h-4' ); // phpcs:ignore ?> <?php esc_html_e( 'Pošalji ponudu', 'fluxiocargo' ); ?></button>
	</fieldset>
</form>
