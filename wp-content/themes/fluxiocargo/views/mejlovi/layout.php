<?php
/**
 * Layout za sve mejlove (brend boje iz theme.json). Promenljive: $content (HTML tela), $subject,
 * $heading (zaglavlje iz Berza → Mejlovi, opciono), $podnozje (tekst podnožja, opciono).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
$fc_primary   = fc_brand_color( 'primary' );
$fc_secondary = fc_brand_color( 'secondary' );
$fc_accent    = fc_brand_color( 'accent' );
?>
<!doctype html>
<html lang="sr-Latn">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?php echo esc_html( $subject ); ?></title></head>
<body style="margin:0;padding:0;background:#FAFAFA;font-family:Outfit,'Segoe UI',Arial,Helvetica,sans-serif;color:<?php echo esc_attr( $fc_secondary ); ?>;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FAFAFA;padding:24px 12px;">
	<tr><td align="center">
		<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;">
			<tr><td style="background:<?php echo esc_attr( $fc_secondary ); ?>;border-radius:16px 16px 0 0;padding:20px 28px;">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" style="color:#ffffff;text-decoration:none;font-size:20px;font-weight:700;"><?php echo esc_html( get_bloginfo( 'name' ) ); ?><span style="color:<?php echo esc_attr( $fc_accent ); ?>">.</span></a>
				<div style="height:3px;width:48px;background:<?php echo esc_attr( $fc_primary ); ?>;margin-top:8px;border-radius:3px;"></div>
			</td></tr>
			<tr><td style="background:#ffffff;padding:28px;font-size:15px;line-height:1.65;border-radius:0 0 16px 16px;">
				<?php if ( ! empty( $heading ) ) : ?>
					<h1 style="margin:0 0 16px;font-size:21px;line-height:1.3;color:<?php echo esc_attr( $fc_secondary ); ?>;"><?php echo esc_html( $heading ); ?></h1>
				<?php endif; ?>
				<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput -- šabloni sami escape-uju vrednosti. ?>
			</td></tr>
			<tr><td style="padding:18px 28px;color:#5B5D7A;font-size:12px;line-height:1.6;text-align:center;">
				<?php if ( ! empty( $podnozje ) ) : ?><?php echo nl2br( esc_html( $podnozje ) ); ?><br><?php endif; ?>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" style="color:#5B5D7A;"><?php echo esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ); ?></a>
				<?php if ( fc_option( 'company_phone' ) ) : ?> · <?php echo esc_html( fc_option( 'company_phone' ) ); ?><?php endif; ?>
			</td></tr>
		</table>
	</td></tr>
</table>
</body>
</html>
