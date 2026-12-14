<?php
/**
 * Komentari (blog).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;
if ( post_password_required() ) {
	return;
}
?>
<div id="comments" class="fc-card">
	<?php if ( have_comments() ) : ?>
		<h2 class="mb-4 text-xl"><?php comments_number(); ?></h2>
		<ol class="space-y-4"><?php wp_list_comments( array( 'style' => 'ol', 'short_ping' => true ) ); ?></ol>
		<?php the_comments_pagination(); ?>
	<?php endif; ?>
	<?php comment_form( array( 'class_submit' => 'fc-btn' ) ); ?>
</div>
