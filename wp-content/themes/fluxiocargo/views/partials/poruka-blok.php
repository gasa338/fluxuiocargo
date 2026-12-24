<?php
/**
 * Poruka posle akcije (?fc_notice=) na stranicama od blokova (npr. početna) – blok "fc_poruka".
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
$fc_html = fc_notice_html();
if ( $fc_html ) {
	echo '<div class="fc-container pt-6">' . $fc_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
}
