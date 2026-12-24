<?php
/**
 * Mejl firmi koja se prijavila: prijava prihvaćena / odbijena / potvrda preuzimanja.
 * Promenljive: $app, $row, $link.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

if ( 'claim' === $app->type ) {
	/* translators: %s: šifra oglasa */
	$subject = sprintf( __( 'Preuzeli ste oglas %s', 'fluxiocargo' ), $row->code );
	$fc_text = __( 'Oglas je sada zatvoren za ostale firme. Kontakt oglašivača je na stranici oglasa.', 'fluxiocargo' );
} elseif ( 'accepted' === $app->status ) {
	/* translators: %s: šifra oglasa */
	$subject = sprintf( __( 'Vaša prijava na oglas %s je prihvaćena', 'fluxiocargo' ), $row->code );
	$fc_text = __( 'Oglašivač je prihvatio vašu prijavu i oglas je zatvoren za ostale. Kontakt oglašivača je na stranici oglasa.', 'fluxiocargo' );
} else {
	/* translators: %s: šifra oglasa */
	$subject = sprintf( __( 'Prijava na oglas %s nije prihvaćena', 'fluxiocargo' ), $row->code );
	$fc_text = __( 'Nažalost, oglašivač je izabrao drugu ponudu. Na berzi vas čekaju novi oglasi.', 'fluxiocargo' );
}
?>
<p><?php esc_html_e( 'Poštovani,', 'fluxiocargo' ); ?></p>
<p><strong><?php echo esc_html( $row->title ); ?></strong></p>
<p><?php echo esc_html( $fc_text ); ?></p>
<?php echo fc_email_button( $link, __( 'Otvori oglas', 'fluxiocargo' ) ); // phpcs:ignore ?>
