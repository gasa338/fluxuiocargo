<?php
/**
 * PODNOŽJE za klasične PHP šablone – šablon-deo "footer" (parts/footer.html → patterns/podnozje.php).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
?>
</main>
<?php echo do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer","className":"fc-site-footer"} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput -- HTML blokova. ?>
</div>
<?php wp_footer(); ?>
</body>
</html>
