<?php
/**
 * Title: Hero
 * Slug: funtasie/hero
 * Categories: funtasie
 * Keywords: hero, start, intro
 * Viewport Width: 1400
 */
?>
<!-- wp:group {"align":"full","className":"fx-hero","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull fx-hero" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:columns {"verticalAlignment":"center","align":"wide","style":{"spacing":{"blockGap":{"top":"var:preset|spacing|50","left":"var:preset|spacing|60"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"55%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:55%"><!-- wp:group {"className":"fx-rise","layout":{"type":"default"}} -->
<div class="wp-block-group fx-rise"><!-- wp:shortcode -->
[studio_status]
<!-- /wp:shortcode -->

<!-- wp:heading {"level":1,"className":"fx-scribble"} -->
<h1 class="wp-block-heading fx-scribble">Moin bei <em>Funtasie</em> – dein Studio in Lurup.</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"large"} -->
<p class="has-large-font-size">Tattoos mit Charakter, Piercings ohne Termin und eine riesige Auswahl an Schmuck. Hell, sauber und mit Leuten, die sich Zeit für dich nehmen.</p>
<!-- /wp:paragraph -->

<!-- wp:separator {"className":"is-style-ornament"} -->
<hr class="wp-block-separator has-alpha-channel-opacity is-style-ornament"/>
<!-- /wp:separator -->

<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"var:preset|spacing|40"}}}} -->
<div class="wp-block-buttons" style="margin-top:var(--wp--preset--spacing--40)"><!-- wp:button {"className":"is-style-coral"} -->
<div class="wp-block-button is-style-coral"><a class="wp-block-button__link wp-element-button" href="/kuenstler/">Künstler entdecken</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="#kontakt">So findest du uns</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="#grosshandel">Für Händler</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->

<!-- wp:paragraph {"textColor":"muted","fontSize":"small"} -->
<p class="has-muted-color has-text-color has-small-font-size">Seit rund 20 Jahren in Hamburg · direkt am Luruper Einkaufszentrum</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center"} -->
<div class="wp-block-column is-vertically-aligned-center"><!-- wp:group {"className":"fx-hero-media","layout":{"type":"default"}} -->
<div class="wp-block-group fx-hero-media"><!-- wp:image {"aspectRatio":"4/5","scale":"cover","sizeSlug":"full","linkDestination":"none","className":"is-style-blob"} -->
<figure class="wp-block-image size-full is-style-blob"><img src="<?php echo esc_url(get_theme_file_uri('assets/img/hero.jpg')); ?>" alt="Blick ins Studio" style="aspect-ratio:4/5;object-fit:cover"/></figure>
<!-- /wp:image -->

<!-- wp:shortcode -->
[funtasie_badge text="WALK-IN PIERCING • OHNE TERMIN •"]
<!-- /wp:shortcode --></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
