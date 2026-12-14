<?php
/**
 * Layout za sve mejlove. Promenljive: $content (HTML tela), $subject.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
$fc_primary   = fc_option( 'color_primary' );
$fc_secondary = fc_option( 'color_secondary' );
?>
<!doctype html>
<html lang="sr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title><?php echo esc_html( $subject ); ?></title></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:24px 12px;">
	<tr><td align="center">
		<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;">
			<tr><td style="background:<?php echo esc_attr( $fc_secondary ); ?>;padding:20px 28px;color:#ffffff;font-size:20px;font-weight:bold;">
				<?php echo esc_html( get_bloginfo( 'name' ) ); ?>
				<div style="height:3px;width:48px;background:<?php echo esc_attr( $fc_primary ); ?>;margin-top:8px;"></div>
			</td></tr>
			<tr><td style="padding:28px;font-size:15px;line-height:1.6;">
				<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput -- šabloni sami escape-uju vrednosti. ?>
			</td></tr>
			<tr><td style="padding:18px 28px;background:#f8fafc;color:#64748b;font-size:12px;line-height:1.5;">
				<?php echo esc_html( get_bloginfo( 'name' ) ); ?> · <a href="<?php echo esc_url( home_url( '/' ) ); ?>" style="color:#64748b;"><?php echo esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ); ?></a><br>
				<?php echo esc_html( fc_option( 'company_phone' ) ); ?> · <?php echo esc_html( fc_option( 'company_email' ) ); ?>
			</td></tr>
		</table>
	</td></tr>
</table>
</body>
</html>
