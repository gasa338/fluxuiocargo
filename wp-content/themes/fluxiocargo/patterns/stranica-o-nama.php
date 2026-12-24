<?php
/**
 * Title: Stranica – O nama
 * Slug: fluxiocargo/stranica-o-nama
 * Categories: fc-sekcije
 * Post Types: page
 * Keywords: o nama, misija, vrednosti
 * Viewport Width: 1400
 * Description: Ceo sadržaj stranice "O nama": priča, misija i brojke, vrednosti, zašto mi.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

echo fc_b_zaglavlje_stranice( 'O nama', 'Iskustvo iz transporta, <strong>alat za transport</strong>', 'Transportna berza je nastala iz prakse: napravili smo alat kakav je nama trebao – brz, jednostavan i bez posrednika.' ); // phpcs:ignore WordPress.Security.EscapeOutput
?>
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"backgroundColor":"white","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-white-background-color has-background" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)"><!-- wp:columns {"verticalAlignment":"center","align":"wide","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|60"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"55%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:55%"><!-- wp:paragraph {"className":"is-style-fc-nadnaslov"} -->
<p class="is-style-fc-nadnaslov">Naša priča</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Od telefona i tabela do jedne berze</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"textColor":"muted"} -->
<p class="has-muted-color has-text-color">Godinama smo ture dogovarali telefonom, mejlom i preko tabela. Kamioni su se vraćali prazni, a dobri tereti su odlazili onome ko se prvi javi. Zato smo napravili berzu na kojoj su utovari, slobodni kamioni i skladišta na jednom mestu, sa svim podacima potrebnim za brzu odluku.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"textColor":"muted"} -->
<p class="has-muted-color has-text-color">Danas berzu koriste nalogodavci, špediteri, transportne firme i vozači sa sopstvenim kamionom iz cele regije. Ne uzimamo proviziju i ne stojimo između vas i partnera – dogovor je uvek direktan.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"45%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:45%"><!-- wp:image {"sizeSlug":"large","className":"is-style-fc-okvir"} -->
<figure class="wp-block-image size-large is-style-fc-okvir"><img src="<?php echo fc_img( 'banner_slider.jpg' ); // phpcs:ignore ?>" alt="Kamioni na putu"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:pattern {"slug":"fluxiocargo/vrednosti"} /-->

<?php
echo fc_b_sekcija_centar( // phpcs:ignore WordPress.Security.EscapeOutput
	'Vrednosti',
	'Do čega nam je stalo',
	'',
	fc_b_kartice(
		array(
			array( 'route', 'Direktno', 'Bez posrednika i provizije. Kontakt oglašivača je u oglasu, dogovor je vaš.' ),
			array( 'shield', 'Provereno', 'Profili firmi, oznaka „Proverena firma” i istorija realizovanih utovara grade poverenje.' ),
			array( 'clock', 'Jednostavno', 'Objava za par minuta, jasna pretplata, podsetnici pre svakog isteka – bez iznenađenja.' ),
		)
	),
	'base'
);
?>
<!-- wp:pattern {"slug":"fluxiocargo/zasto-mi"} /-->

<!-- wp:pattern {"slug":"fluxiocargo/poziv"} /-->
