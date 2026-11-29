<?php
/**
 * Title: Öffnungszeiten & Kontakt
 * Slug: funtasie/contact
 * Categories: funtasie
 * Keywords: kontakt, öffnungszeiten, adresse, anfahrt
 * Viewport Width: 1400
 * Description: Daten kommen aus „Studio-Daten“ im Menü links.
 */
?>
<!-- wp:group {"anchor":"kontakt","align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"},"blockGap":"var:preset|spacing|50"}},"layout":{"type":"constrained"}} -->
<div id="kontakt" class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:heading {"textAlign":"center","level":2,"className":"fx-scribble"} -->
<h2 class="wp-block-heading has-text-align-center fx-scribble">Wann &amp; <em>wo</em>?</h2>
<!-- /wp:heading -->

<!-- wp:separator {"className":"is-style-ornament"} -->
<hr class="wp-block-separator has-alpha-channel-opacity is-style-ornament"/>
<!-- /wp:separator -->

<!-- wp:columns {"align":"wide","className":"fx-reveal","style":{"spacing":{"blockGap":{"top":"var:preset|spacing|40","left":"var:preset|spacing|40"}}}} -->
<div class="wp-block-columns alignwide fx-reveal"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"is-style-card","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40","right":"var:preset|spacing|40"}},"dimensions":{"minHeight":"100%"}},"layout":{"type":"default"}} -->
<div class="wp-block-group is-style-card" style="min-height:100%;padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)"><!-- wp:group {"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->
<div class="wp-block-group"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Öffnungszeiten</h3>
<!-- /wp:heading -->

<!-- wp:shortcode -->
[studio_status]
<!-- /wp:shortcode --></div>
<!-- /wp:group -->

<!-- wp:shortcode -->
[studio_hours]
<!-- /wp:shortcode -->

<!-- wp:paragraph {"textColor":"muted","fontSize":"small"} -->
<p class="has-muted-color has-text-color has-small-font-size">Piercing ohne Termin. Für Tattoos melde dich vorher kurz für eine Beratung.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"is-style-card","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40","right":"var:preset|spacing|40"}},"dimensions":{"minHeight":"100%"}},"backgroundColor":"blush","layout":{"type":"default"}} -->
<div class="wp-block-group is-style-card has-blush-background-color has-background" style="min-height:100%;padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">So erreichst du uns</h3>
<!-- /wp:heading -->

<!-- wp:shortcode -->
[studio_contact]
<!-- /wp:shortcode -->

<!-- wp:paragraph -->
<p>Direkt am Luruper Einkaufszentrum. Bus-Haltestelle und Parkplätze sind gleich um die Ecke.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
