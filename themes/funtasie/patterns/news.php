<?php
/**
 * Title: Neueste Beiträge
 * Slug: funtasie/news
 * Categories: funtasie
 * Keywords: beiträge, aktuelles, news, blog
 * Viewport Width: 1400
 * Description: Die drei neuesten Beiträge als Karten – z. B. für die Startseite.
 */
?>
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"},"blockGap":"var:preset|spacing|50"}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:group {"align":"wide","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"bottom"}} -->
<div class="wp-block-group alignwide"><!-- wp:group {"layout":{"type":"constrained","contentSize":"640px","justifyContent":"left"}} -->
<div class="wp-block-group"><!-- wp:paragraph {"className":"is-style-eyebrow"} -->
<p class="is-style-eyebrow">Aktuelles</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2,"className":"fx-scribble"} -->
<h2 class="wp-block-heading fx-scribble">Neues aus dem <em>Studio</em></h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="/aktuelles/">Alle Beiträge</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:query {"queryId":22,"query":{"inherit":false,"perPage":3,"postType":"post","order":"desc","orderBy":"date"},"align":"wide","className":"fx-posts"} -->
<div class="wp-block-query alignwide fx-posts"><!-- wp:post-template {"layout":{"type":"grid","columnCount":3,"minimumColumnWidth":"18rem"}} -->
<!-- wp:group {"className":"is-style-card fx-post-card fx-has-link","style":{"spacing":{"padding":{"top":"0","bottom":"var:preset|spacing|40","left":"0","right":"0"},"blockGap":"0.6rem"},"dimensions":{"minHeight":"100%"}},"layout":{"type":"default"}} -->
<div class="wp-block-group is-style-card fx-post-card fx-has-link" style="min-height:100%;padding-top:0;padding-right:0;padding-bottom:var(--wp--preset--spacing--40);padding-left:0"><!-- wp:post-featured-image {"aspectRatio":"16/10"} /-->

<!-- wp:group {"className":"fx-post-card__body","layout":{"type":"default"}} -->
<div class="wp-block-group fx-post-card__body"><!-- wp:post-date {"format":"j. F Y","className":"fx-post-date"} /-->

<!-- wp:post-title {"isLink":true,"className":"fx-stretch","fontSize":"large"} /-->

<!-- wp:post-excerpt {"excerptLength":24} /-->

<!-- wp:paragraph {"className":"fx-more"} -->
<p class="fx-more">Weiterlesen →</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
<!-- /wp:post-template -->

<!-- wp:query-no-results -->
<!-- wp:paragraph {"fontSize":"large"} -->
<p class="has-large-font-size">Hier gibt es bald Neuigkeiten. Bis dahin findest du uns auf Instagram.</p>
<!-- /wp:paragraph -->
<!-- /wp:query-no-results --></div>
<!-- /wp:query --></div>
<!-- /wp:group -->
