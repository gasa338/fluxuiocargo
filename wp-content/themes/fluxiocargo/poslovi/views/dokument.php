<?php
/**
 * Dokument za štampu (samostalna strana, bez zaglavlja sajta): NALOG ZA PREVOZ ili POTVRDA PREVOZA.
 * "Sačuvaj kao PDF" u dijalogu za štampu pregledača. Args: job, vrsta (nalog|potvrda).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

$fc_job     = $args['job'];
$fc_nalog   = 'nalog' === $args['vrsta'];
$fc_row     = fc_listing_row( (int) $fc_job->post_id );
$fc_shipper = fc_get_company( (int) $fc_job->shipper_company_id );
$fc_carrier = fc_get_company( (int) $fc_job->carrier_company_id );
$fc_naslov  = $fc_nalog ? __( 'NALOG ZA PREVOZ', 'fluxiocargo' ) : __( 'POTVRDA PREVOZA', 'fluxiocargo' );
$fc_polja   = $fc_nalog ? fc_job_order_fields() : fc_job_confirm_fields();
$fc_vred    = $fc_nalog ? $fc_job->order : $fc_job->confirm;
$fc_datum   = $fc_nalog ? $fc_job->order_at : $fc_job->confirmed_at;
$fc_korisn  = get_userdata( (int) ( $fc_nalog ? $fc_job->order_user_id : $fc_job->confirm_user_id ) );
$fc_boja    = function_exists( 'fc_brand_color' ) ? fc_brand_color( 'primary' ) : '#4262FF';

$fc_firma = function ( $c ) {
	if ( ! $c ) {
		return '—';
	}
	$redovi = array_filter(
		array(
			'<strong>' . esc_html( $c->name ) . '</strong>',
			esc_html( trim( $c->address . ', ' . $c->zip . ' ' . $c->city . ', ' . fc_country_name( $c->country ), ' ,' ) ),
			$c->tax_id ? esc_html( 'PIB: ' . $c->tax_id ) . ( $c->reg_number ? esc_html( ' · MB: ' . $c->reg_number ) : '' ) : '',
			esc_html( trim( $c->phone . ' · ' . $c->email, ' ·' ) ),
		)
	);
	return implode( '<br>', $redovi );
};
?><!doctype html>
<html lang="sr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?php echo esc_html( $fc_naslov . ' ' . $fc_job->order_no ); ?></title>
<style>
	* { box-sizing: border-box; }
	body { font: 13px/1.5 "Outfit", Arial, sans-serif; color: #050038; margin: 0; background: #f2f3f8; }
	.list { max-width: 820px; margin: 24px auto; background: #fff; padding: 40px 44px; box-shadow: 0 10px 40px -20px rgba(5,0,56,.4); }
	header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid <?php echo esc_attr( $fc_boja ); ?>; padding-bottom: 16px; margin-bottom: 20px; }
	h1 { font-size: 22px; margin: 0; letter-spacing: .04em; }
	.meta { text-align: right; font-size: 12px; color: #5b5d7a; }
	.strane { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px; }
	.strana { border: 1px solid #e6e8f2; border-radius: 8px; padding: 12px 14px; }
	.strana small { display: block; text-transform: uppercase; letter-spacing: .08em; color: <?php echo esc_attr( $fc_boja ); ?>; font-weight: 700; font-size: 10px; margin-bottom: 4px; }
	table { width: 100%; border-collapse: collapse; }
	th, td { text-align: left; vertical-align: top; padding: 8px 10px; border-bottom: 1px solid #e6e8f2; }
	th { width: 38%; color: #5b5d7a; font-weight: 500; }
	td { white-space: pre-line; font-weight: 600; }
	.potpisi { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-top: 48px; }
	.potpisi div { border-top: 1px solid #050038; padding-top: 6px; font-size: 12px; color: #5b5d7a; }
	.napomena { margin-top: 24px; font-size: 11px; color: #5b5d7a; }
	.alati { max-width: 820px; margin: 16px auto 0; text-align: right; }
	.alati button { background: <?php echo esc_attr( $fc_boja ); ?>; color: #fff; border: 0; border-radius: 999px; padding: 10px 22px; font: inherit; font-weight: 600; cursor: pointer; }
	@media print { body { background: #fff; } .list { box-shadow: none; margin: 0; padding: 0; max-width: none; } .alati { display: none; } }
</style>
</head>
<body>
<div class="alati"><button type="button" onclick="window.print()"><?php esc_html_e( 'Štampaj / sačuvaj PDF', 'fluxiocargo' ); ?></button></div>
<div class="list">
	<header>
		<div>
			<h1><?php echo esc_html( $fc_naslov ); ?></h1>
			<div><?php echo esc_html( FC_NAZIV ); ?> · <?php echo esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ); ?></div>
		</div>
		<div class="meta">
			<?php esc_html_e( 'Broj', 'fluxiocargo' ); ?>: <strong><?php echo esc_html( $fc_job->order_no ); ?></strong><br>
			<?php esc_html_e( 'Datum', 'fluxiocargo' ); ?>: <?php echo esc_html( fc_date( $fc_datum, 'd.m.Y H:i' ) ); ?><br>
			<?php esc_html_e( 'Posao', 'fluxiocargo' ); ?> #<?php echo (int) $fc_job->id; ?><?php echo $fc_row ? ' · ' . esc_html__( 'oglas', 'fluxiocargo' ) . ' ' . esc_html( $fc_row->code ) : ''; ?>
		</div>
	</header>

	<div class="strane">
		<div class="strana"><small><?php esc_html_e( 'Nalogodavac', 'fluxiocargo' ); ?></small><?php echo $fc_firma( $fc_shipper ); // phpcs:ignore ?></div>
		<div class="strana"><small><?php esc_html_e( 'Prevoznik', 'fluxiocargo' ); ?></small><?php echo $fc_firma( $fc_carrier ); // phpcs:ignore ?></div>
	</div>

	<?php if ( ! $fc_nalog && $fc_job->order ) : ?>
		<p><?php echo esc_html( sprintf( /* translators: %s: broj naloga */ __( 'Prevoznik potvrđuje prijem naloga za prevoz broj %s i prihvata prevoz pod navedenim uslovima.', 'fluxiocargo' ), $fc_job->order_no ) ); ?></p>
		<table>
			<?php foreach ( array( 'utovar_adresa', 'utovar_datum', 'istovar_adresa', 'cena' ) as $fc_k ) : ?>
				<?php
				$fc_f = fc_job_order_fields()[ $fc_k ] ?? null;
				if ( ! $fc_f ) {
					continue;
				}
				$fc_v = fc_job_field_display( $fc_f, (string) ( $fc_job->order[ $fc_k ] ?? '' ) ) . ( 'cena' === $fc_k ? ' ' . ( $fc_job->order['valuta'] ?? '' ) : '' );
				?>
				<tr><th><?php echo esc_html( $fc_f[0] ); ?></th><td><?php echo esc_html( $fc_v ); ?></td></tr>
			<?php endforeach; ?>
		</table>
		<h3 style="margin-top:20px;"><?php esc_html_e( 'Vozilo i vozač', 'fluxiocargo' ); ?></h3>
	<?php endif; ?>

	<table>
		<?php foreach ( $fc_polja as $fc_k => $fc_f ) : ?>
			<tr><th><?php echo esc_html( $fc_f[0] ); ?></th><td><?php echo esc_html( fc_job_field_display( $fc_f, (string) ( $fc_vred[ $fc_k ] ?? '' ) ) ); ?></td></tr>
		<?php endforeach; ?>
	</table>

	<div class="potpisi">
		<div><?php echo $fc_nalog ? esc_html__( 'Za nalogodavca', 'fluxiocargo' ) : esc_html__( 'Za prevoznika', 'fluxiocargo' ); ?><?php echo $fc_korisn ? ': ' . esc_html( $fc_korisn->display_name ) : ''; ?></div>
		<div><?php esc_html_e( 'M.P.', 'fluxiocargo' ); ?></div>
	</div>

	<p class="napomena"><?php echo esc_html( sprintf( /* translators: %s: naziv aplikacije */ __( 'Dokument je elektronski razmenjen između strana preko aplikacije %s. Berza ne učestvuje u ugovornom odnosu između nalogodavca i prevoznika.', 'fluxiocargo' ), FC_NAZIV ) ); ?></p>
</div>
</body>
</html>
