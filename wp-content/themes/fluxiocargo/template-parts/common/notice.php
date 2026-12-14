<?php
/**
 * Poruka korisniku. Args: type (success|error|info), message.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
$fc_type = in_array( $args['type'] ?? '', array( 'success', 'error', 'info' ), true ) ? $args['type'] : 'info';
?>
<div class="fc-alert fc-alert-<?php echo esc_attr( $fc_type ); ?>" role="alert">
	<?php echo fc_icon( 'success' === $fc_type ? 'check' : 'eye', 'w-5 h-5 shrink-0' ); // phpcs:ignore ?>
	<span><?php echo esc_html( $args['message'] ?? '' ); ?></span>
</div>
