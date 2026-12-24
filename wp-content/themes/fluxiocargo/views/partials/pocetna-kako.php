<?php
/**
 * Početna: kako funkcioniše (3 koraka).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_steps = array(
	array( __( 'Otvorite nalog', 'fluxiocargo' ), __( 'Registrujte firmu, transportnu kompaniju ili sebe kao vozača sa kamionom. Aktivacija ide preko emaila.', 'fluxiocargo' ) ),
	array( __( 'Objavite ili pretražite', 'fluxiocargo' ), __( 'Objavite teret, slobodan kamion ili skladište za par minuta. Filtrirajte ponude po državi, gradu, tipu vozila i težini.', 'fluxiocargo' ) ),
	array( __( 'Dogovorite posao', 'fluxiocargo' ), __( 'Kontakt podaci su odmah vidljivi - pozovite ili pošaljite email direktno, bez posrednika.', 'fluxiocargo' ) ),
);
?>
<section class="bg-white py-16">
	<div class="fc-container">
		<div class="mx-auto max-w-2xl text-center">
			<p class="text-sm font-semibold uppercase tracking-wider text-primary"><?php esc_html_e( 'Kako funkcioniše', 'fluxiocargo' ); ?></p>
			<h2 class="mt-1 text-3xl"><?php esc_html_e( 'Tri koraka do sledeće ture', 'fluxiocargo' ); ?></h2>
		</div>
		<ol class="mt-12 grid gap-8 md:grid-cols-3">
			<?php foreach ( $fc_steps as $fc_i => $fc_step ) : ?>
				<li class="relative rounded-2xl border border-slate-200 p-6">
					<span class="absolute -top-5 left-6 flex h-10 w-10 items-center justify-center rounded-full bg-primary text-lg font-bold text-white"><?php echo (int) $fc_i + 1; ?></span>
					<h3 class="mt-4 text-lg"><?php echo esc_html( $fc_step[0] ); ?></h3>
					<p class="mt-2 text-sm text-slate-600"><?php echo esc_html( $fc_step[1] ); ?></p>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>
</section>
