<?php
/**
 * Funtasie Theme – nur Darstellung.
 * Fachlogik (Künstler, Studio-Daten, SEO, Hardening) liegt im mu-plugin funtasie-core.
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

const FUNTASIE_VERSION = '1.0.0'; // Funtasie Black

add_action('after_setup_theme', static function (): void {
    add_theme_support('editor-styles');
    add_editor_style('assets/css/theme.css');
    remove_theme_support('core-block-patterns');
});

add_action('wp_enqueue_scripts', static function (): void {
    $dir = get_template_directory();
    $uri = get_template_directory_uri();

    wp_enqueue_style(
        'funtasie',
        $uri . '/assets/css/theme.css',
        [],
        (string) filemtime($dir . '/assets/css/theme.css')
    );

    wp_enqueue_script(
        'funtasie',
        $uri . '/assets/js/theme.js',
        [],
        (string) filemtime($dir . '/assets/js/theme.js'),
        ['strategy' => 'defer', 'in_footer' => true]
    );
});

add_action('init', static function (): void {
    register_block_pattern_category('funtasie', ['label' => 'Funtasie']);

    register_block_style('core/group', ['name' => 'card', 'label' => 'Karte']);
    register_block_style('core/group', ['name' => 'pop-card', 'label' => 'Goldrahmen']);
    register_block_style('core/image', ['name' => 'blob', 'label' => 'Blob']);
    register_block_style('core/image', ['name' => 'tilt', 'label' => 'Schräg']);
    register_block_style('core/button', ['name' => 'coral', 'label' => 'Gold']);
    register_block_style('core/heading', ['name' => 'eyebrow', 'label' => 'Pinsel-Label']);
    register_block_style('core/paragraph', ['name' => 'eyebrow', 'label' => 'Pinsel-Label']);
    register_block_style('core/separator', ['name' => 'ornament', 'label' => 'Gold-Ornament']);
});

/**
 * Rotierender Sticker: [funtasie_badge text="WALK-IN PIERCING • OHNE TERMIN •"]
 * Als Shortcode, damit das SVG nicht vom HTML-Filter beim Speichern zerlegt wird.
 */
add_shortcode('funtasie_badge', static function (array|string $atts): string {
    $atts = shortcode_atts(['text' => 'WALK-IN PIERCING • OHNE TERMIN •'], (array) $atts);
    $text = esc_html(trim((string) $atts['text']) . ' ');
    return <<<SVG
<div class="fx-badge" aria-hidden="true"><svg viewBox="0 0 200 200"><defs><path id="fx-badge-circle" d="M100,100 m-74,0 a74,74 0 1,1 148,0 a74,74 0 1,1 -148,0"/></defs><circle cx="100" cy="100" r="98" fill="#0A0C0A" stroke="#D7B25E" stroke-width="3"/><g class="fx-badge-ring"><text font-family="Manrope, sans-serif" font-size="17" font-weight="800" fill="#D7B25E"><textPath href="#fx-badge-circle" textLength="458" lengthAdjust="spacing">{$text}</textPath></text></g><circle class="fx-badge-core" cx="100" cy="100" r="44"/><path d="M100 76l6.5 16.5L124 100l-17.5 7.5L100 124l-6.5-16.5L76 100l17.5-7.5z" fill="#0A0C0A"/></svg></div>
SVG;
});

/**
 * Künstler ohne Porträtfoto: ovaler Platzhalter mit Initiale statt Lücke im Raster.
 * Auf der Einzelseite bleibt es leer – dort blendet das CSS die Spalte aus.
 */
add_filter('render_block_core/post-featured-image', static function (string $html, array $block, WP_Block $instance): string {
    $class = (string) ($block['attrs']['className'] ?? '');
    $post_id = (int) ($instance->context['postId'] ?? 0);
    if (trim($html) !== '' || !str_contains($class, 'fx-portrait') || !$post_id || (is_singular() && $post_id === get_queried_object_id())) {
        return $html;
    }
    $title = get_the_title($post_id);
    return sprintf(
        '<figure class="wp-block-post-featured-image fx-portrait fx-portrait--empty"><a href="%s" aria-label="%s"><span aria-hidden="true">%s</span></a></figure>',
        esc_url(get_permalink($post_id)),
        esc_attr($title),
        esc_html(mb_strtoupper(mb_substr(wp_strip_all_tags($title), 0, 1)))
    );
}, 10, 3);
