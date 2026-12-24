<?php
/**
 * Poslednja kolona reda u tabeli oglasa. Args: row, mine (bool – "Moj nalog"), can_view (bool).
 *
 *  - javna lista: strelica (stranica oglasa) ili katanac (bez pristupa)
 *  - "Moj nalog": [Ponudi prevozniku | Posao], Izmeni (forma se otvara ISPOD reda – assets/js initInlineEdit),
 *    stranica oglasa, Obriši
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_row = $args['row'];
if ( empty( $args['mine'] ) ) : ?>
	<a href="<?php echo esc_url( fc_listing_url( $fc_row ) ); ?>" class="inline-flex text-slate-400 hover:text-primary" aria-label="<?php esc_attr_e( 'Detalji', 'fluxiocargo' ); ?>"><?php echo fc_icon( ! empty( $args['can_view'] ) ? 'arrow' : 'lock', 'w-5 h-5' ); // phpcs:ignore ?></a>
	<?php
	return;
endif;
?>
<span class="inline-flex items-center gap-1">
	<?php if ( 'load' === $fc_row->kind && ! fc_listing_claim( $fc_row ) && function_exists( 'fc_direct_offers_enabled' ) && fc_direct_offers_enabled() ) : ?>
		<a class="fc-ikona-dugme" href="<?php echo esc_url( fc_job_offer_url( array( 'post_id' => (int) $fc_row->id ) ) ); ?>" title="<?php esc_attr_e( 'Ponudi teret prevozniku', 'fluxiocargo' ); ?>" aria-label="<?php esc_attr_e( 'Ponudi teret prevozniku', 'fluxiocargo' ); ?>"><?php echo fc_icon( 'send', 'w-5 h-5' ); // phpcs:ignore ?></a>
	<?php elseif ( fc_listing_claim( $fc_row ) && function_exists( 'fc_active_job_for_listing' ) && ( $fc_posao = fc_active_job_for_listing( (int) $fc_row->id ) ) ) : // phpcs:ignore ?>
		<a class="fc-ikona-dugme text-primary" href="<?php echo esc_url( fc_job_url( $fc_posao ) ); ?>" title="<?php esc_attr_e( 'Otvori posao', 'fluxiocargo' ); ?>" aria-label="<?php esc_attr_e( 'Otvori posao', 'fluxiocargo' ); ?>"><?php echo fc_icon( 'briefcase', 'w-5 h-5' ); // phpcs:ignore ?></a>
	<?php endif; ?>
	<button type="button" class="fc-ikona-dugme" data-edit-toggle title="<?php esc_attr_e( 'Izmeni ispod reda', 'fluxiocargo' ); ?>" aria-label="<?php esc_attr_e( 'Izmeni', 'fluxiocargo' ); ?>"><?php echo fc_icon( 'edit', 'w-5 h-5' ); // phpcs:ignore ?></button>
	<a class="fc-ikona-dugme" href="<?php echo esc_url( fc_listing_url( $fc_row ) ); ?>" title="<?php esc_attr_e( 'Stranica oglasa', 'fluxiocargo' ); ?>" aria-label="<?php esc_attr_e( 'Stranica oglasa', 'fluxiocargo' ); ?>"><?php echo fc_icon( 'eye', 'w-5 h-5' ); // phpcs:ignore ?></a>
	<?php fc_delete_listing_button( $fc_row->kind, $fc_row->id, 'fc-ikona-dugme fc-ikona-dugme-opasno', true ); ?>
</span>
