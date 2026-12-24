<?php
/**
 * Jedan posao: strane, oglas, koraci (ponuda → dodeljeno → nalog → potvrda → realizovano),
 * nalog za prevoz i potvrda prevoza (forma ili prikaz), akcije po ulozi. Args: job.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_job = $args['job'] ?? null;
if ( ! $fc_job || ! fc_user_can_see_job( $fc_job ) ) {
	echo '<div class="fc-card">' . esc_html__( 'Posao ne postoji ili nemate pristup.', 'fluxiocargo' ) . '</div>';
	return;
}

$fc_uloga   = fc_job_role( $fc_job );
$fc_moze    = fc_user_can_act_on_job( $fc_job );
$fc_row     = fc_listing_row( (int) $fc_job->post_id );
$fc_shipper = fc_get_company( (int) $fc_job->shipper_company_id );
$fc_carrier = fc_get_company( (int) $fc_job->carrier_company_id );
$fc_partner = 'shipper' === $fc_uloga ? $fc_carrier : $fc_shipper;
$fc_status  = $fc_job->status;

// Koraci (vremenska linija).
$fc_koraci = array(
	array( __( 'Dogovor', 'fluxiocargo' ), 'offer' === $fc_job->origin ? __( 'Nalogodavac je ponudio teret', 'fluxiocargo' ) : ( 'claim' === $fc_job->origin ? __( 'Prevoznik je preuzeo oglas', 'fluxiocargo' ) : __( 'Prijava prevoznika prihvaćena', 'fluxiocargo' ) ), $fc_job->created_at ),
	array( __( 'Dodeljeno', 'fluxiocargo' ), __( 'Teret je zatvoren za ostale', 'fluxiocargo' ), in_array( $fc_status, array( 'offered', 'declined', 'withdrawn' ), true ) ? '' : ( $fc_job->updated_at ? $fc_job->updated_at : $fc_job->created_at ) ),
	array( __( 'Nalog za prevoz', 'fluxiocargo' ), __( 'Šalje nalogodavac', 'fluxiocargo' ), (string) $fc_job->order_at ),
	array( __( 'Potvrda prevoza', 'fluxiocargo' ), __( 'Šalje prevoznik', 'fluxiocargo' ), (string) $fc_job->confirmed_at ),
	array( __( 'Realizovano', 'fluxiocargo' ), __( 'Posao je završen', 'fluxiocargo' ), (string) $fc_job->completed_at ),
);

/**
 * Forma sa jednim dugmetom (akcija posla).
 */
$fc_dugme = function ( $action, $label, $class = 'fc-btn', $extra = '', $confirm = false ) use ( $fc_job ) {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="inline"<?php echo $confirm ? ' data-confirm' : ''; ?>>
		<?php wp_nonce_field( $action ); ?>
		<input type="hidden" name="action" value="<?php echo esc_attr( $action ); ?>">
		<input type="hidden" name="job_id" value="<?php echo (int) $fc_job->id; ?>">
		<?php echo $extra; // phpcs:ignore WordPress.Security.EscapeOutput -- skrivena polja iz šablona. ?>
		<button type="submit" class="<?php echo esc_attr( $class ); ?>"><?php echo esc_html( $label ); ?></button>
	</form>
	<?php
};

/**
 * Polja dokumenta (forma).
 */
$fc_polja = function ( $fields, $name, $values ) {
	echo '<div class="grid gap-4 md:grid-cols-2">';
	foreach ( $fields as $key => $f ) {
		$v    = (string) ( $values[ $key ] ?? '' );
		$req  = $f[2] ? ' required' : '';
		$span = 2 === (int) $f[3] ? ' md:col-span-2' : '';
		$ime  = $name . '[' . $key . ']';
		echo '<div class="' . esc_attr( trim( $span ) ) . '">';
		if ( 'checkbox' === $f[1] ) {
			echo '<label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="' . esc_attr( $ime ) . '" value="1"' . checked( '1', $v, false ) . esc_attr( $req ) . '> ' . esc_html( $f[0] ) . '</label>';
		} else {
			echo '<label class="fc-label' . ( $f[2] ? ' fc-required' : '' ) . '">' . esc_html( $f[0] ) . '</label>';
			if ( 'textarea' === $f[1] ) {
				echo '<textarea class="fc-input" rows="3" name="' . esc_attr( $ime ) . '"' . esc_attr( $req ) . '>' . esc_textarea( $v ) . '</textarea>';
			} elseif ( 'select' === $f[1] ) {
				fc_select( $ime, $f[4], $v );
			} else {
				$tip = 'number' === $f[1] ? 'number" step="0.01" min="0' : $f[1];
				echo '<input class="fc-input" type="' . $tip . '" name="' . esc_attr( $ime ) . '" value="' . esc_attr( $v ) . '"' . esc_attr( $req ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
		}
		echo '</div>';
	}
	echo '</div>';
};

/**
 * Prikaz popunjenog dokumenta.
 */
$fc_prikaz = function ( $fields, $values ) {
	echo '<dl class="grid gap-x-6 gap-y-3 sm:grid-cols-2">';
	foreach ( $fields as $key => $f ) {
		echo '<div class="' . ( 2 === (int) $f[3] ? 'sm:col-span-2' : '' ) . '"><dt class="text-xs text-slate-500">' . esc_html( $f[0] ) . '</dt><dd class="whitespace-pre-line font-medium text-secondary">' . esc_html( fc_job_field_display( $f, (string) ( $values[ $key ] ?? '' ) ) ) . '</dd></div>';
	}
	echo '</dl>';
};
?>
<p class="mb-3"><a class="text-sm font-semibold text-primary" href="<?php echo esc_url( fc_page_url( 'jobs' ) ); ?>">&larr; <?php esc_html_e( 'Svi poslovi', 'fluxiocargo' ); ?></a></p>

<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
	<div>
		<p class="text-xs font-semibold uppercase tracking-wider text-primary"><?php esc_html_e( 'Posao', 'fluxiocargo' ); ?> #<?php echo (int) $fc_job->id; ?><?php echo $fc_job->order_no ? ' · ' . esc_html( $fc_job->order_no ) : ''; ?></p>
		<h2 class="mt-1 text-2xl"><?php echo esc_html( $fc_row ? $fc_row->title : (string) $fc_job->listing_title ); ?></h2>
		<p class="mt-1 text-sm text-muted-foreground">
			<?php echo 'shipper' === $fc_uloga ? esc_html__( 'Vi ste nalogodavac', 'fluxiocargo' ) : ( 'carrier' === $fc_uloga ? esc_html__( 'Vi ste prevoznik', 'fluxiocargo' ) : esc_html__( 'Pregled administratora', 'fluxiocargo' ) ); ?>
			<?php if ( $fc_row ) : ?> · <a class="font-semibold text-primary" href="<?php echo esc_url( fc_listing_url( $fc_row ) ); ?>"><?php esc_html_e( 'Oglas', 'fluxiocargo' ); ?> <?php echo esc_html( $fc_row->code ); ?></a><?php endif; ?>
		</p>
	</div>
	<span class="fc-badge px-4 py-1.5 text-sm <?php echo esc_attr( fc_job_status_color( $fc_status ) ); ?>"><?php echo esc_html( fc_job_statuses()[ $fc_status ] ?? $fc_status ); ?></span>
</div>

<?php // Koraci. ?>
<ol class="mb-6 grid gap-2 sm:grid-cols-5">
	<?php foreach ( $fc_koraci as $fc_i => $fc_k ) : ?>
		<?php $fc_gotov = '' !== (string) $fc_k[2] && ! in_array( $fc_status, array( 'declined', 'withdrawn' ), true ); ?>
		<li class="rounded-xl border p-3 <?php echo $fc_gotov ? 'border-success/30 bg-success/5' : 'border-border bg-white'; ?>">
			<div class="flex items-center gap-2">
				<span class="grid h-6 w-6 place-items-center rounded-full text-xs font-bold <?php echo $fc_gotov ? 'bg-success text-white' : 'bg-slate-100 text-slate-500'; ?>"><?php echo $fc_gotov ? '✓' : (int) ( $fc_i + 1 ); ?></span>
				<span class="text-sm font-semibold text-secondary"><?php echo esc_html( $fc_k[0] ); ?></span>
			</div>
			<p class="mt-1 text-xs text-muted-foreground"><?php echo esc_html( $fc_gotov ? fc_date( $fc_k[2], 'd.m.Y H:i' ) : $fc_k[1] ); ?></p>
		</li>
	<?php endforeach; ?>
</ol>

<?php if ( 'cancelled' === $fc_status ) : ?>
	<div class="fc-alert fc-alert-info mb-6"><?php esc_html_e( 'Posao je otkazan.', 'fluxiocargo' ); ?> <?php echo $fc_job->cancel_reason ? esc_html( $fc_job->cancel_reason ) : ''; ?> <?php echo $fc_job->cancelled_at ? '(' . esc_html( fc_date( $fc_job->cancelled_at, 'd.m.Y H:i' ) ) . ')' : ''; ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
	<div class="min-w-0 space-y-6">

		<?php // 1. Ponuda tereta (čeka odgovor prevoznika). ?>
		<?php if ( 'offered' === $fc_status ) : ?>
			<div class="fc-card border-t-4 border-t-accent">
				<h3 class="mb-2 text-lg"><?php esc_html_e( 'Ponuda tereta', 'fluxiocargo' ); ?></h3>
				<p class="mb-3 text-sm"><?php echo (float) $fc_job->price ? '<strong>' . esc_html( fc_format_num( $fc_job->price ) . ' ' . $fc_job->currency ) . '</strong> · ' : ''; ?><?php echo esc_html( $fc_job->message ? $fc_job->message : __( 'Bez poruke.', 'fluxiocargo' ) ); ?></p>
				<?php if ( $fc_moze && 'carrier' === $fc_uloga ) : ?>
					<p class="mb-4 text-sm text-muted-foreground"><?php esc_html_e( 'Prihvatanjem teret postaje vaš i zatvara se za ostale. Teret može dobiti samo jedan prevoznik – ako ga je neko već prihvatio, dobićete obaveštenje.', 'fluxiocargo' ); ?></p>
					<div class="flex flex-wrap gap-2">
						<?php $fc_dugme( 'fc_job_offer_answer', __( 'Prihvatam teret', 'fluxiocargo' ), 'fc-btn', '<input type="hidden" name="answer" value="accept">' ); ?>
						<?php $fc_dugme( 'fc_job_offer_answer', __( 'Odbij', 'fluxiocargo' ), 'fc-btn-outline', '<input type="hidden" name="answer" value="decline">' ); ?>
					</div>
				<?php elseif ( $fc_moze && 'shipper' === $fc_uloga ) : ?>
					<p class="mb-4 text-sm text-muted-foreground"><?php esc_html_e( 'Čeka se odgovor prevoznika.', 'fluxiocargo' ); ?></p>
					<?php $fc_dugme( 'fc_job_offer_answer', __( 'Povuci ponudu', 'fluxiocargo' ), 'fc-btn-outline', '<input type="hidden" name="answer" value="withdraw">', true ); ?>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php // 2. Nalog za prevoz. ?>
		<?php if ( ! in_array( $fc_status, array( 'offered', 'declined', 'withdrawn' ), true ) ) : ?>
			<div class="fc-card border-t-4 border-t-primary">
				<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
					<h3 class="flex items-center gap-2 text-lg"><?php echo fc_icon( 'doc', 'h-5 w-5 text-primary' ); // phpcs:ignore ?> <?php esc_html_e( 'Nalog za prevoz', 'fluxiocargo' ); ?> <?php echo fc_pomoc( 'nalog-za-prevoz' ); // phpcs:ignore ?></h3>
					<?php if ( $fc_job->order_at ) : ?>
						<a class="fc-btn-outline fc-btn-sm" href="<?php echo esc_url( fc_job_document_url( $fc_job, 'nalog' ) ); ?>" target="_blank"><?php echo fc_icon( 'printer', 'h-4 w-4' ); // phpcs:ignore ?> <?php esc_html_e( 'Štampa / PDF', 'fluxiocargo' ); ?></a>
					<?php endif; ?>
				</div>
				<?php
				$fc_moze_nalog = $fc_moze && 'shipper' === $fc_uloga && in_array( $fc_status, array( 'reserved', 'ordered' ), true );
				if ( $fc_moze_nalog ) :
					?>
					<?php if ( 'ordered' === $fc_status ) : ?>
						<details class="mb-4"><summary class="cursor-pointer text-sm font-semibold text-primary"><?php esc_html_e( 'Poslat nalog – prikaži', 'fluxiocargo' ); ?></summary><div class="mt-3"><?php $fc_prikaz( fc_job_order_fields(), $fc_job->order ); ?></div></details>
						<p class="mb-3 text-sm text-muted-foreground"><?php esc_html_e( 'Dok prevoznik ne potvrdi, nalog možete ispraviti i ponovo poslati:', 'fluxiocargo' ); ?></p>
					<?php else : ?>
						<p class="mb-4 text-sm text-muted-foreground"><?php esc_html_e( 'Polja su popunjena iz oglasa i prihvaćene ponude – proverite, dopunite adrese, vreme i kontakte i pošaljite nalog prevozniku.', 'fluxiocargo' ); ?></p>
					<?php endif; ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="space-y-4">
						<?php wp_nonce_field( 'fc_job_order' ); ?>
						<input type="hidden" name="action" value="fc_job_order">
						<input type="hidden" name="job_id" value="<?php echo (int) $fc_job->id; ?>">
						<?php $fc_polja( fc_job_order_fields(), 'nalog', $fc_job->order ? $fc_job->order : fc_job_order_defaults( $fc_job ) ); ?>
						<button type="submit" class="fc-btn"><?php echo fc_icon( 'send', 'w-4 h-4' ); // phpcs:ignore ?> <?php echo 'ordered' === $fc_status ? esc_html__( 'Pošalji ispravljen nalog', 'fluxiocargo' ) : esc_html__( 'Pošalji nalog prevozniku', 'fluxiocargo' ); ?></button>
					</form>
				<?php elseif ( $fc_job->order_at ) : ?>
					<p class="mb-4 text-xs text-muted-foreground"><?php echo esc_html( $fc_job->order_no ); ?> · <?php echo esc_html( fc_date( $fc_job->order_at, 'd.m.Y H:i' ) ); ?></p>
					<?php $fc_prikaz( fc_job_order_fields(), $fc_job->order ); ?>
				<?php else : ?>
					<p class="text-sm text-muted-foreground"><?php esc_html_e( 'Nalogodavac još nije poslao nalog za prevoz. Dobićete mejl čim ga pošalje.', 'fluxiocargo' ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php // 3. Potvrda prevoza. ?>
		<?php if ( $fc_job->order_at ) : ?>
			<div class="fc-card border-t-4 border-t-success">
				<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
					<h3 class="flex items-center gap-2 text-lg"><?php echo fc_icon( 'check', 'h-5 w-5 text-success' ); // phpcs:ignore ?> <?php esc_html_e( 'Potvrda prevoza', 'fluxiocargo' ); ?> <?php echo fc_pomoc( 'potvrda-prevoza' ); // phpcs:ignore ?></h3>
					<?php if ( $fc_job->confirmed_at ) : ?>
						<a class="fc-btn-outline fc-btn-sm" href="<?php echo esc_url( fc_job_document_url( $fc_job, 'potvrda' ) ); ?>" target="_blank"><?php echo fc_icon( 'printer', 'h-4 w-4' ); // phpcs:ignore ?> <?php esc_html_e( 'Štampa / PDF', 'fluxiocargo' ); ?></a>
					<?php endif; ?>
				</div>
				<?php if ( $fc_moze && 'carrier' === $fc_uloga && 'ordered' === $fc_status ) : ?>
					<p class="mb-4 text-sm text-muted-foreground"><?php esc_html_e( 'Proverite nalog iznad i potvrdite prevoz podacima o vozilu i vozaču. Potvrdom je posao rezervisan.', 'fluxiocargo' ); ?></p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="space-y-4">
						<?php wp_nonce_field( 'fc_job_confirm' ); ?>
						<input type="hidden" name="action" value="fc_job_confirm">
						<input type="hidden" name="job_id" value="<?php echo (int) $fc_job->id; ?>">
						<?php $fc_polja( fc_job_confirm_fields(), 'potvrda', fc_job_confirm_defaults( $fc_job ) ); ?>
						<button type="submit" class="fc-btn"><?php echo fc_icon( 'check', 'w-4 h-4' ); // phpcs:ignore ?> <?php esc_html_e( 'Potvrđujem prevoz', 'fluxiocargo' ); ?></button>
					</form>
				<?php elseif ( $fc_job->confirmed_at ) : ?>
					<p class="mb-4 text-xs text-muted-foreground"><?php echo esc_html( fc_date( $fc_job->confirmed_at, 'd.m.Y H:i' ) ); ?></p>
					<?php $fc_prikaz( fc_job_confirm_fields(), $fc_job->confirm ); ?>
				<?php else : ?>
					<p class="text-sm text-muted-foreground"><?php esc_html_e( 'Čeka se potvrda prevoznika.', 'fluxiocargo' ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php // Završni koraci. ?>
		<?php if ( $fc_moze && in_array( $fc_status, fc_job_active_statuses(), true ) ) : ?>
			<div class="fc-card flex flex-wrap items-end justify-between gap-4">
				<?php if ( 'confirmed' === $fc_status ) : ?>
					<div>
						<p class="mb-2 text-sm text-muted-foreground"><?php esc_html_e( 'Kada je roba isporučena, označite posao kao realizovan – broji se u saradnju i na profilima obe firme.', 'fluxiocargo' ); ?></p>
						<?php $fc_dugme( 'fc_job_complete', __( 'Označi kao realizovano', 'fluxiocargo' ), 'fc-btn-accent' ); ?>
					</div>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="flex flex-wrap items-end gap-2" data-confirm>
					<?php wp_nonce_field( 'fc_job_cancel' ); ?>
					<input type="hidden" name="action" value="fc_job_cancel">
					<input type="hidden" name="job_id" value="<?php echo (int) $fc_job->id; ?>">
					<div><label class="fc-label"><?php esc_html_e( 'Razlog otkazivanja', 'fluxiocargo' ); ?></label><input class="fc-input" name="reason" maxlength="200"></div>
					<button type="submit" class="fc-btn-danger"><?php esc_html_e( 'Otkaži posao', 'fluxiocargo' ); ?></button>
				</form>
			</div>
		<?php endif; ?>
	</div>

	<aside class="space-y-4">
		<?php foreach ( array( array( __( 'Nalogodavac', 'fluxiocargo' ), $fc_shipper ), array( __( 'Prevoznik', 'fluxiocargo' ), $fc_carrier ) ) as $fc_strana ) : ?>
			<?php if ( ! $fc_strana[1] ) { continue; } ?>
			<div class="fc-card">
				<p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground"><?php echo esc_html( $fc_strana[0] ); ?></p>
				<p class="mt-1 text-lg font-bold text-secondary"><?php echo esc_html( $fc_strana[1]->name ); ?></p>
				<p class="text-sm text-muted-foreground"><?php echo esc_html( trim( $fc_strana[1]->address . ', ' . $fc_strana[1]->zip . ' ' . $fc_strana[1]->city . ', ' . fc_country_name( $fc_strana[1]->country ), ' ,' ) ); ?></p>
				<?php if ( $fc_strana[1]->tax_id ) : ?><p class="text-sm"><?php echo esc_html( 'PIB: ' . $fc_strana[1]->tax_id ); ?></p><?php endif; ?>
				<?php if ( $fc_strana[1]->phone ) : ?><p class="text-sm"><a class="text-primary" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $fc_strana[1]->phone ) ); ?>"><?php echo esc_html( $fc_strana[1]->phone ); ?></a></p><?php endif; ?>
				<?php if ( $fc_strana[1]->email ) : ?><p class="text-sm"><a class="text-primary" href="mailto:<?php echo esc_attr( $fc_strana[1]->email ); ?>"><?php echo esc_html( $fc_strana[1]->email ); ?></a></p><?php endif; ?>
			</div>
		<?php endforeach; ?>
		<?php if ( $fc_partner && $fc_uloga ) : ?>
			<div class="fc-card">
				<p class="mb-2 text-sm font-semibold text-secondary"><?php esc_html_e( 'Saradnja sa ovom firmom', 'fluxiocargo' ); ?></p>
				<p class="mb-3"><?php echo fc_saradnja_oznaka( (int) $fc_partner->id ); // phpcs:ignore ?></p>
				<?php if ( function_exists( 'fc_is_following' ) ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'fc_follow' ); ?>
						<input type="hidden" name="action" value="fc_follow">
						<input type="hidden" name="company_id" value="<?php echo (int) $fc_partner->id; ?>">
						<?php if ( fc_is_following( (int) $fc_partner->id ) ) : ?>
							<button type="submit" class="fc-btn-outline fc-btn-sm w-full"><?php echo fc_icon( 'check', 'w-4 h-4' ); // phpcs:ignore ?> <?php esc_html_e( 'Pratite ovu firmu', 'fluxiocargo' ); ?></button>
						<?php else : ?>
							<input type="hidden" name="follow" value="1">
							<button type="submit" class="fc-btn fc-btn-sm w-full"><?php echo fc_icon( 'plus', 'w-4 h-4' ); // phpcs:ignore ?> <?php echo 'shipper' === $fc_uloga ? esc_html__( 'Prati prevoznika', 'fluxiocargo' ) : esc_html__( 'Prati nalogodavca', 'fluxiocargo' ); ?></button>
						<?php endif; ?>
					</form>
					<p class="mt-2 text-xs text-muted-foreground"><?php esc_html_e( 'Praćenjem dobijate mejl kada firma objavi novi oglas.', 'fluxiocargo' ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</aside>
</div>
