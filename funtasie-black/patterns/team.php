<?php
/**
 * Title: Team-Vorschau
 * Slug: funtasie/team
 * Categories: funtasie
 * Keywords: team, mitarbeiter, kontakt
 * Viewport Width: 1400
 * Description: Zeigt automatisch das Team (Reihenfolge über das Feld „Reihenfolge“ im Steckbrief).
 */
?>
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"},"blockGap":"var:preset|spacing|50"}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:group {"align":"wide","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"bottom"}} -->
<div class="wp-block-group alignwide"><!-- wp:group {"layout":{"type":"constrained","contentSize":"640px","justifyContent":"left"}} -->
<div class="wp-block-group"><!-- wp:heading {"level":2,"className":"is-style-eyebrow"} -->
<h2 class="wp-block-heading is-style-eyebrow">Unser Team</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"typography":{"fontFamily":"var:preset|font-family|display","fontWeight":"600","lineHeight":"1.15"}},"fontSize":"x-large"} -->
<p class="has-x-large-font-size" style="font-family:var(--wp--preset--font-family--display);font-weight:600;line-height:1.15">Die Menschen hinter Funtasie.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="/team/">Ganzes Team</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:query {"queryId":11,"query":{"perPage":4,"postType":"team","inherit":false},"align":"wide","className":"fx-artists"} -->
<div class="wp-block-query alignwide fx-artists"><!-- wp:post-template {"layout":{"type":"grid","columnCount":4,"minimumColumnWidth":"9rem"}} -->
<!-- wp:post-featured-image {"aspectRatio":"4/5","className":"fx-portrait"} /-->

<!-- wp:post-title {"textAlign":"center","isLink":true,"fontSize":"large"} /-->

<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"core/post-meta","args":{"key":"role"}}}},"align":"center","className":"fx-role"} -->
<p class="has-text-align-center fx-role"></p>
<!-- /wp:paragraph -->
<!-- /wp:post-template --></div>
<!-- /wp:query --></div>
<!-- /wp:group -->
