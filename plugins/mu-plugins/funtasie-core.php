<?php
/**
 * Plugin Name: Funtasie Core
 * Description: Fachlogik für funtasie-tattoo.de – Künstler, Studio-Daten, SEO, Upload-Limits, Hardening, SMTP. Theme-unabhängig.
 * Version: 1.3.2
 * Author: DuxAquila
 * Author URI: https://duxaquila.de/
 * Requires PHP: 8.1
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

final class Funtasie_Core
{
    public const OPTION = 'funtasie_studio';
    private const DAYS = [1 => 'Montag', 2 => 'Dienstag', 3 => 'Mittwoch', 4 => 'Donnerstag', 5 => 'Freitag', 6 => 'Samstag', 7 => 'Sonntag'];
    private const DAY_CODES = [1 => 'Mo', 2 => 'Tu', 3 => 'We', 4 => 'Th', 5 => 'Fr', 6 => 'Sa', 7 => 'Su'];

    public static function boot(): void
    {
        add_action('init', [self::class, 'register_content']);
        add_action('init', [self::class, 'register_shortcodes']);
        add_action('admin_menu', [self::class, 'admin_page']);
        add_action('admin_init', [self::class, 'register_setting']);
        add_action('update_option_' . self::OPTION, [self::class, 'purge_cache']);
        add_action('add_option_' . self::OPTION, [self::class, 'purge_cache']);
        add_action('add_meta_boxes', [self::class, 'artist_meta_box']);
        add_action('save_post_artist', [self::class, 'save_artist_meta']);
        add_filter('wp_insert_post_data', [self::class, 'artist_menu_order']);
        add_filter('query_loop_block_query_vars', [self::class, 'artist_query_order'], 10, 2);
        add_action('pre_get_posts', [self::class, 'artist_archive_order']);
        add_action('wp_head', [self::class, 'head_meta'], 1);
        add_action('wp_head', [self::class, 'json_ld'], 20);
        add_filter('document_title_separator', static fn(): string => '·');

        self::uploads();
        self::svg();
        self::hardening();
        self::smtp();
    }

    /* ---------------------------------------------------------------------
     * Studio-Daten (eine Quelle für Shortcodes, Action-Bar und JSON-LD)
     * ------------------------------------------------------------------- */

    public static function defaults(): array
    {
        return [
            'name'      => 'Funtasie Tattoo & Piercing',
            'street'    => 'Luruper Hauptstraße 136',
            'zip'       => '22547',
            'city'      => 'Hamburg',
            'phone'     => '',
            'email'     => '',
            'instagram' => '',
            'facebook'  => 'https://www.facebook.com/funtasieHH',
            'maps_url'  => '',
            'shop_b2b'  => 'https://funtasie-collection.de',
            'hours'     => [
                1 => ['10:00', '18:00'],
                2 => ['10:00', '18:00'],
                3 => ['10:00', '18:00'],
                4 => ['10:00', '18:00'],
                5 => ['10:00', '18:00'],
                6 => ['12:00', '17:00'],
                7 => ['', ''],
            ],
        ];
    }

    public static function data(): array
    {
        $saved = get_option(self::OPTION, []);
        $data = array_replace(self::defaults(), is_array($saved) ? $saved : []);
        if ($data['maps_url'] === '') {
            $data['maps_url'] = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode("{$data['name']}, {$data['street']}, {$data['zip']} {$data['city']}");
        }
        return $data;
    }

    /** @return array<int, array{0:string,1:string}> nur geöffnete Tage */
    private static function open_hours(): array
    {
        return array_filter(self::data()['hours'], static fn($h): bool => is_array($h) && $h[0] !== '' && $h[1] !== '');
    }

    /** Studio-Daten stehen auf jeder Seite (Footer, Status, Route) – nach dem Speichern Seiten-Cache leeren. */
    public static function purge_cache(): void
    {
        if (function_exists('wp_cache_clear_cache')) {
            wp_cache_clear_cache(); // WP Super Cache
        }
        do_action('cache_enabler_clear_complete_cache'); // Cache Enabler, falls mal gewechselt wird
    }

    public static function register_setting(): void
    {
        register_setting('funtasie_studio', self::OPTION, [
            'type'              => 'array',
            'sanitize_callback' => [self::class, 'sanitize'],
            'default'           => self::defaults(),
        ]);
        // Redakteure dürfen Öffnungszeiten & Kontakt pflegen, ohne Admin zu sein.
        add_filter('option_page_capability_funtasie_studio', static fn(): string => 'edit_pages');
    }

    public static function sanitize(mixed $input): array
    {
        $input = is_array($input) ? $input : [];
        $out = self::defaults();

        foreach (['name', 'street', 'zip', 'city', 'phone'] as $key) {
            $out[$key] = sanitize_text_field((string) ($input[$key] ?? ''));
        }
        $out['email'] = sanitize_email((string) ($input['email'] ?? ''));
        foreach (['instagram', 'facebook', 'maps_url', 'shop_b2b'] as $key) {
            $out[$key] = esc_url_raw((string) ($input[$key] ?? ''));
        }

        foreach (array_keys(self::DAYS) as $day) {
            $open = (string) ($input['hours'][$day][0] ?? '');
            $close = (string) ($input['hours'][$day][1] ?? '');
            $valid = static fn(string $t): bool => (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t);
            $out['hours'][$day] = ($valid($open) && $valid($close) && $open < $close) ? [$open, $close] : ['', ''];
        }
        return $out;
    }

    public static function admin_page(): void
    {
        add_menu_page('Studio-Daten', 'Studio-Daten', 'edit_pages', 'funtasie-studio', [self::class, 'render_admin_page'], 'dashicons-store', 3);
    }

    public static function render_admin_page(): void
    {
        $d = self::data();
        $field = static function (string $key, string $label, string $type = 'text') use ($d): void {
            printf(
                '<tr><th scope="row"><label for="fs-%1$s">%2$s</label></th><td><input type="%3$s" id="fs-%1$s" name="%4$s[%1$s]" value="%5$s" class="regular-text"></td></tr>',
                esc_attr($key), esc_html($label), esc_attr($type), esc_attr(self::OPTION), esc_attr((string) $d[$key])
            );
        };
        ?>
        <div class="wrap">
            <h1>Studio-Daten</h1>
            <p>Diese Angaben erscheinen automatisch auf der ganzen Website (Öffnungszeiten, Kontakt, Buttons unten auf dem Handy) und bei Google.</p>
            <form method="post" action="options.php">
                <?php settings_fields('funtasie_studio'); ?>
                <h2>Öffnungszeiten</h2>
                <p class="description">Leer lassen = geschlossen. Format 10:00.</p>
                <table class="form-table" role="presentation">
                    <?php foreach (self::DAYS as $n => $label): ?>
                        <tr>
                            <th scope="row"><?php echo esc_html($label); ?></th>
                            <td>
                                <input type="time" name="<?php echo esc_attr(self::OPTION); ?>[hours][<?php echo $n; ?>][0]" value="<?php echo esc_attr($d['hours'][$n][0] ?? ''); ?>">
                                –
                                <input type="time" name="<?php echo esc_attr(self::OPTION); ?>[hours][<?php echo $n; ?>][1]" value="<?php echo esc_attr($d['hours'][$n][1] ?? ''); ?>">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
                <h2>Kontakt</h2>
                <table class="form-table" role="presentation">
                    <?php
                    $field('name', 'Name des Studios');
                    $field('street', 'Straße & Nr.');
                    $field('zip', 'PLZ');
                    $field('city', 'Ort');
                    $field('phone', 'Telefon', 'tel');
                    $field('email', 'E-Mail', 'email');
                    ?>
                </table>
                <h2>Links</h2>
                <table class="form-table" role="presentation">
                    <?php
                    $field('instagram', 'Instagram (URL)', 'url');
                    $field('facebook', 'Facebook (URL)', 'url');
                    $field('maps_url', 'Routen-Link (leer = Google Maps)', 'url');
                    $field('shop_b2b', 'Großhandels-Shop (URL)', 'url');
                    ?>
                </table>
                <?php submit_button('Speichern'); ?>
            </form>
        </div>
        <?php
    }

    /* ---------------------------------------------------------------------
     * Künstler
     * ------------------------------------------------------------------- */

    public static function register_content(): void
    {
        add_post_type_support('page', 'excerpt');

        register_post_type('artist', [
            'labels' => [
                'name'          => 'Künstler',
                'singular_name' => 'Künstler',
                'add_new'       => 'Künstler hinzufügen',
                'add_new_item'  => 'Neuen Künstler hinzufügen',
                'edit_item'     => 'Künstler bearbeiten',
                'all_items'     => 'Alle Künstler',
                'menu_name'     => 'Künstler',
                'featured_image'        => 'Porträtfoto',
                'set_featured_image'    => 'Porträtfoto festlegen',
                'remove_featured_image' => 'Porträtfoto entfernen',
                'use_featured_image'    => 'Als Porträtfoto verwenden',
            ],
            'public'        => true,
            'show_in_rest'  => true,
            'menu_icon'     => 'dashicons-art',
            'menu_position' => 4,
            'has_archive'   => 'kuenstler',
            'rewrite'       => ['slug' => 'kuenstler', 'with_front' => false],
            'supports'      => ['title', 'editor', 'thumbnail', 'revisions'],
            'template'      => [
                ['core/paragraph', ['placeholder' => 'Ein paar Sätze über dich: Stil, Erfahrung, was du am liebsten stichst …']],
                ['core/gallery', ['className' => 'fx-gallery', 'columns' => 3, 'linkTo' => 'none', 'sizeSlug' => 'medium_large']],
            ],
        ]);

        register_taxonomy('style', ['artist'], [
            'labels' => [
                'name'          => 'Stile',
                'singular_name' => 'Stil',
                'menu_name'     => 'Stile',
                'add_new_item'  => 'Neuen Stil hinzufügen',
                'new_item_name' => 'Name des Stils',
                'parent_item'   => 'Übergeordneter Stil',
            ],
            'public'            => true,
            'show_in_rest'      => true,
            'show_admin_column' => true,
            // hierarchisch = Häkchen-Liste im Editor statt Freitextfeld
            'hierarchical'      => true,
            'rewrite'           => ['slug' => 'stil', 'with_front' => false],
        ]);

        self::seed_styles();

        register_post_meta('artist', 'instagram', [
            'type'              => 'string',
            'single'            => true,
            'show_in_rest'      => true,
            'sanitize_callback' => [self::class, 'sanitize_handle'],
            'auth_callback'     => static fn(): bool => current_user_can('edit_posts'),
        ]);
    }

    public static function sanitize_handle(mixed $value): string
    {
        $value = trim((string) $value);
        $value = preg_replace('~^(https?://)?(www\.)?instagram\.com/~i', '', $value) ?? '';
        return preg_replace('/[^A-Za-z0-9._]/', '', ltrim($value, '@/')) ?? '';
    }

    /** Gängige Stile einmalig anlegen, damit man nur noch Häkchen setzen muss. */
    private static function seed_styles(): void
    {
        if (get_option('funtasie_styles_seeded')) {
            return;
        }
        $styles = ['Fine Line', 'Dotwork', 'Blackwork', 'Dark Chaos', 'Realistic', 'Color', 'Neo Traditional', 'Traditional', 'Lettering', 'Mandala', 'Ornamental', 'Cover-up', 'Piercing'];
        foreach ($styles as $name) {
            if (!term_exists($name, 'style')) {
                wp_insert_term($name, 'style');
            }
        }
        update_option('funtasie_styles_seeded', 1, false);
    }

    public static function artist_meta_box(): void
    {
        add_meta_box('funtasie-artist', 'Steckbrief', static function (WP_Post $post): void {
            wp_nonce_field('funtasie_artist', 'funtasie_artist_nonce');
            printf(
                '<p><label for="fa-ig"><strong>Instagram-Name</strong> (ohne @)</label><br><input id="fa-ig" name="funtasie_instagram" value="%s" class="widefat" placeholder="z. B. funtasie_tattoo"></p>',
                esc_attr((string) get_post_meta($post->ID, 'instagram', true))
            );
            printf(
                '<p><label for="fa-order"><strong>Reihenfolge</strong></label><br><input id="fa-order" type="number" name="funtasie_menu_order" value="%d" class="small-text" min="0" step="1"> <span class="description">kleinere Zahl = weiter vorne</span></p>',
                (int) $post->menu_order
            );
            echo '<p class="description">Porträtfoto: oben in dieser Seitenleiste unter „Porträtfoto festlegen“.<br>Stile: im Bereich „Stile“ Häkchen setzen.</p>';
        }, 'artist', 'side', 'high');
    }

    private static function artist_nonce_ok(): bool
    {
        return isset($_POST['funtasie_artist_nonce'])
            && wp_verify_nonce(sanitize_key(wp_unslash($_POST['funtasie_artist_nonce'])), 'funtasie_artist');
    }

    /** Reihenfolge direkt in menu_order schreiben (ohne zweites Speichern). */
    public static function artist_menu_order(array $data): array
    {
        if ($data['post_type'] === 'artist' && isset($_POST['funtasie_menu_order']) && self::artist_nonce_ok()) {
            $data['menu_order'] = max(0, (int) $_POST['funtasie_menu_order']);
        }
        return $data;
    }

    public static function save_artist_meta(int $post_id): void
    {
        if (
            !self::artist_nonce_ok()
            || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
            || !current_user_can('edit_post', $post_id)
        ) {
            return;
        }
        update_post_meta($post_id, 'instagram', self::sanitize_handle(wp_unslash($_POST['funtasie_instagram'] ?? '')));
    }

    /** Künstler im Query-Loop-Block nach „Reihenfolge“ sortieren. */
    public static function artist_query_order(array $query, WP_Block $block): array
    {
        if (in_array($query['post_type'] ?? '', ['artist', 'team'], true)) {
            $query['orderby'] = ['menu_order' => 'ASC', 'title' => 'ASC'];
            unset($query['order']);
        }
        return $query;
    }

    public static function artist_archive_order(WP_Query $q): void
    {
        if (!is_admin() && $q->is_main_query() && ($q->is_post_type_archive(['artist', 'team']) || $q->is_tax('style'))) {
            $q->set('orderby', ['menu_order' => 'ASC', 'title' => 'ASC']);
            $q->set('posts_per_page', 50);
        }
    }

    /* ---------------------------------------------------------------------
     * Shortcodes (im Editor über den Block „Shortcode“ einsetzbar)
     * ------------------------------------------------------------------- */

    public static function register_shortcodes(): void
    {
        // Shortcode-Blöcke sofort beim Rendern auflösen. Sonst laufen sie erst über das fertige
        // Template – dann zeigt jeder Eintrag in einer Abfrage-Schleife die Daten des ersten Beitrags.
        // (Gilt für Seiteninhalte; in Templates führt WordPress Shortcodes schon vor den Blöcken aus –
        // dort werden Felder pro Eintrag deshalb über Block-Bindungen ausgegeben.)
        add_filter('render_block_core/shortcode', static fn(string $html): string => do_shortcode(
            preg_replace('#^\s*<p>\s*(\[[^\]]+\])\s*</p>\s*$#', '$1', $html) ?? $html
        ));

        add_shortcode('studio_status', [self::class, 'sc_status']);
        add_shortcode('studio_hours', [self::class, 'sc_hours']);
        add_shortcode('studio_contact', [self::class, 'sc_contact']);
        add_shortcode('studio_actionbar', [self::class, 'sc_actionbar']);
        add_shortcode('artist_instagram', [self::class, 'sc_artist_instagram']);
        add_shortcode('year', static fn(): string => wp_date('Y'));
    }

    public static function sc_status(): string
    {
        $hours = self::open_hours();
        return sprintf(
            '<span class="fx-status" data-hours="%s" aria-live="polite">Öffnungszeiten</span>',
            esc_attr((string) wp_json_encode((object) $hours))
        );
    }

    public static function sc_hours(): string
    {
        $hours = self::data()['hours'];
        $rows = '';
        foreach (self::DAYS as $n => $label) {
            $h = $hours[$n] ?? ['', ''];
            $open = $h[0] !== '' && $h[1] !== '';
            $rows .= sprintf(
                '<tr data-day="%d"><th scope="row">%s</th><td%s>%s</td></tr>',
                $n,
                esc_html($label),
                $open ? '' : ' class="is-closed"',
                $open ? esc_html("{$h[0]} – {$h[1]} Uhr") : 'geschlossen'
            );
        }
        return '<table class="fx-hours"><tbody>' . $rows . '</tbody></table>';
    }

    public static function sc_contact(): string
    {
        $d = self::data();
        $items = [];
        $items[] = sprintf('<li><a href="%s" target="_blank" rel="noopener">%s<br>%s %s</a></li>', esc_url($d['maps_url']), esc_html($d['street']), esc_html($d['zip']), esc_html($d['city']));
        if ($d['phone'] !== '') {
            $items[] = sprintf('<li><a href="tel:%s">%s</a></li>', esc_attr(preg_replace('/[^\d+]/', '', $d['phone']) ?? ''), esc_html($d['phone']));
        }
        if ($d['email'] !== '') {
            $items[] = sprintf('<li><a href="mailto:%1$s">%1$s</a></li>', esc_html(antispambot($d['email'])));
        }
        return '<ul class="fx-contact">' . implode('', $items) . '</ul>';
    }

    public static function sc_actionbar(): string
    {
        $d = self::data();
        $icon = static fn(string $path): string => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';

        $links = [];
        if ($d['phone'] !== '') {
            $links[] = sprintf('<a href="tel:%s">%s<span>Anrufen</span></a>', esc_attr(preg_replace('/[^\d+]/', '', $d['phone']) ?? ''), $icon('<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>'));
        }
        $links[] = sprintf('<a href="%s" target="_blank" rel="noopener">%s<span>Route</span></a>', esc_url($d['maps_url']), $icon('<path d="M12 22s7-6.1 7-12a7 7 0 1 0-14 0c0 5.9 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>'));
        if ($d['instagram'] !== '') {
            $links[] = sprintf('<a href="%s" target="_blank" rel="noopener">%s<span>Instagram</span></a>', esc_url($d['instagram']), $icon('<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".6" fill="currentColor"/>'));
        } elseif ($d['email'] !== '') {
            $links[] = sprintf('<a href="mailto:%s">%s<span>E-Mail</span></a>', esc_attr(antispambot($d['email'])), $icon('<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>'));
        }

        $style = count($links) !== 3 ? sprintf(' style="grid-template-columns:repeat(%d,1fr)"', count($links)) : '';
        return '<nav class="fx-actionbar" aria-label="Schnellzugriff"' . $style . '>' . implode('', $links) . '</nav>';
    }

    public static function sc_artist_instagram(): string
    {
        $handle = (string) get_post_meta((int) get_the_ID(), 'instagram', true);
        if ($handle === '') {
            return '';
        }
        return sprintf(
            '<div class="wp-block-buttons"><div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="https://www.instagram.com/%1$s/" target="_blank" rel="noopener">@%1$s auf Instagram</a></div></div>',
            esc_attr($handle)
        );
    }

    /* ---------------------------------------------------------------------
     * SEO: Meta-Description, Open Graph, LocalBusiness-Schema
     * ------------------------------------------------------------------- */

    private static function description(): string
    {
        $text = '';
        if (is_singular()) {
            $post = get_queried_object();
            $text = has_excerpt($post) ? get_the_excerpt($post) : wp_strip_all_tags(strip_shortcodes((string) $post->post_content));
        } elseif (is_post_type_archive('artist')) {
            $text = 'Unsere Tattoo-Künstler in Hamburg-Lurup – Stile, Arbeiten und Kontakt.';
        } elseif (is_tax() || is_category()) {
            $text = term_description();
        }
        if (trim($text) === '' || is_front_page()) {
            $text = has_excerpt((int) get_option('page_on_front')) ? get_the_excerpt((int) get_option('page_on_front')) : get_bloginfo('description');
        }
        return wp_html_excerpt(trim(preg_replace('/\s+/', ' ', wp_strip_all_tags($text)) ?? ''), 158, '…');
    }

    public static function head_meta(): void
    {
        if (is_404() || is_search()) {
            echo '<meta name="robots" content="noindex">' . "\n";
            return;
        }
        $desc = self::description();
        $title = wp_get_document_title();
        global $wp;
        $url = is_singular() ? get_permalink() : home_url(user_trailingslashit((string) $wp->request));
        $img = is_singular() && has_post_thumbnail() ? get_the_post_thumbnail_url(null, 'large') : get_site_icon_url(512);

        if ($desc !== '') {
            printf('<meta name="description" content="%s">' . "\n", esc_attr($desc));
            printf('<meta property="og:description" content="%s">' . "\n", esc_attr($desc));
        }
        printf('<meta property="og:title" content="%s">' . "\n", esc_attr($title));
        printf('<meta property="og:type" content="%s">' . "\n", is_singular('post') ? 'article' : 'website');
        printf('<meta property="og:url" content="%s">' . "\n", esc_url((string) $url));
        printf('<meta property="og:site_name" content="%s">' . "\n", esc_attr(get_bloginfo('name')));
        echo '<meta property="og:locale" content="de_DE">' . "\n";
        if ($img) {
            printf('<meta property="og:image" content="%s">' . "\n", esc_url($img));
        }
        // Browserleisten-Farbe = Hintergrundfarbe des aktiven Themes (hell oder Black)
        $bg = '#FFFBF6';
        foreach ((array) wp_get_global_settings(['color', 'palette', 'theme']) as $c) {
            if (($c['slug'] ?? '') === 'base') {
                $bg = (string) $c['color'];
            }
        }
        printf('<meta name="theme-color" content="%s">' . "\n", esc_attr($bg));
    }

    public static function json_ld(): void
    {
        if (!is_front_page()) {
            return;
        }
        $d = self::data();
        $hours = [];
        foreach (self::open_hours() as $day => [$open, $close]) {
            $hours[] = self::DAY_CODES[$day] . " {$open}-{$close}";
        }
        $schema = array_filter([
            '@context'     => 'https://schema.org',
            '@type'        => ['TattooParlor', 'HealthAndBeautyBusiness'],
            'name'         => $d['name'],
            'url'          => home_url('/'),
            'image'        => get_site_icon_url(512) ?: null,
            'telephone'    => $d['phone'] ?: null,
            'email'        => $d['email'] ?: null,
            'address'      => [
                '@type'           => 'PostalAddress',
                'streetAddress'   => $d['street'],
                'postalCode'      => $d['zip'],
                'addressLocality' => $d['city'],
                'addressCountry'  => 'DE',
            ],
            'openingHours' => $hours,
            'sameAs'       => array_values(array_filter([$d['instagram'], $d['facebook']])),
        ]);
        echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
    }

    /* ---------------------------------------------------------------------
     * Uploads: Handyfotos zähmen
     * ------------------------------------------------------------------- */

    private static function uploads(): void
    {
        add_filter('big_image_size_threshold', static fn(): int => 2400);
        add_filter('wp_editor_set_quality', static fn(): int => 80);
        add_filter('upload_size_limit', static fn(int $bytes): int => min($bytes, 20 * MB_IN_BYTES));
        // JPEG/PNG-Zwischengrößen als WebP ausliefern, wenn der Server das kann.
        add_filter('image_editor_output_format', static function (array $formats): array {
            if (wp_image_editor_supports(['mime_type' => 'image/webp'])) {
                $formats['image/jpeg'] = 'image/webp';
                $formats['image/png'] = 'image/webp';
            }
            return $formats;
        });
        // Unnötige Größen weg – spart Speicher.
        add_filter('intermediate_image_sizes_advanced', static function (array $sizes): array {
            unset($sizes['1536x1536'], $sizes['2048x2048']);
            return $sizes;
        });
    }

    /* ---------------------------------------------------------------------
     * SVG-Uploads – nur für Administratoren, mit Sicherheitsprüfung
     * Redakteure (Studio) dürfen weiterhin keine SVGs hochladen.
     * ------------------------------------------------------------------- */

    private static function svg(): void
    {
        add_filter('upload_mimes', static function (array $mimes): array {
            if (current_user_can('manage_options')) {
                $mimes['svg'] = 'image/svg+xml';
            }
            return $mimes;
        });

        // WordPress erkennt den Dateityp sonst je nach Server nicht als SVG.
        add_filter('wp_check_filetype_and_ext', static function (array $data, string $file, string $filename): array {
            if (str_ends_with(strtolower($filename), '.svg') && current_user_can('manage_options')) {
                $data['ext'] = 'svg';
                $data['type'] = 'image/svg+xml';
                $data['proper_filename'] = $filename;
            }
            return $data;
        }, 10, 3);

        // Gefährliche Inhalte ablehnen: Skripte, Event-Handler, javascript:-Links, eingebettete Fremdinhalte.
        $check = static function (array $file): array {
            if (!str_ends_with(strtolower((string) $file['name']), '.svg')) {
                return $file;
            }
            $svg = (string) file_get_contents((string) $file['tmp_name']);
            $bad = '~<\s*script|<\s*foreignObject|<\s*iframe|<\s*embed|<\s*object|\son[a-z]+\s*=|javascript\s*:|<!ENTITY|xlink:href\s*=\s*["\']\s*(?!#)|href\s*=\s*["\']\s*(?!#)~i';
            if (!str_contains($svg, '<svg') || preg_match($bad, $svg)) {
                $file['error'] = 'Diese SVG-Datei enthält Skripte oder externe Verweise und wurde aus Sicherheitsgründen abgelehnt.';
            }
            return $file;
        };
        add_filter('wp_handle_upload_prefilter', $check);
        add_filter('wp_handle_sideload_prefilter', $check);

        // Mediathek: SVG-Vorschau mit Breite/Höhe aus der viewBox, damit nichts auf 0 × 0 schrumpft.
        add_filter('wp_generate_attachment_metadata', static function (array $meta, int $id): array {
            if (get_post_mime_type($id) !== 'image/svg+xml') {
                return $meta;
            }
            $svg = (string) file_get_contents((string) get_attached_file($id));
            if (preg_match('~viewBox\s*=\s*["\']\s*[\d.\-]+[\s,]+[\d.\-]+[\s,]+([\d.]+)[\s,]+([\d.]+)~i', $svg, $m)) {
                $meta['width'] = (int) round((float) $m[1]);
                $meta['height'] = (int) round((float) $m[2]);
            }
            return $meta;
        }, 10, 2);
    }

    /* ---------------------------------------------------------------------
     * Hardening & Ballast
     * ------------------------------------------------------------------- */

    private static function hardening(): void
    {
        add_filter('xmlrpc_enabled', '__return_false');
        add_filter('wp_headers', static function (array $h): array {
            unset($h['X-Pingback']);
            return $h;
        });
        remove_action('wp_head', 'wp_generator');
        remove_action('wp_head', 'rsd_link');
        remove_action('wp_head', 'wlwmanifest_link');
        remove_action('wp_head', 'wp_shortlink_wp_head');
        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('wp_print_styles', 'print_emoji_styles');
        remove_action('admin_print_scripts', 'print_emoji_detection_script');
        remove_action('admin_print_styles', 'print_emoji_styles');

        // Benutzernamen nicht über REST oder Autorenseiten preisgeben.
        add_filter('rest_endpoints', static function (array $endpoints): array {
            if (!is_user_logged_in()) {
                unset($endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)']);
            }
            return $endpoints;
        });
        add_action('template_redirect', static function (): void {
            if (is_author() || isset($_GET['author'])) {
                wp_safe_redirect(home_url('/'), 301);
                exit;
            }
        });
        add_filter('wp_sitemaps_add_provider', static fn($provider, string $name) => $name === 'users' ? false : $provider, 10, 2);

        // Kommentare komplett aus – braucht das Studio nicht, spart Spam.
        add_filter('comments_open', '__return_false', 20);
        add_filter('pings_open', '__return_false', 20);
        add_filter('comments_array', '__return_empty_array', 10);
        add_action('admin_menu', static fn() => remove_menu_page('edit-comments.php'));
        add_action('admin_bar_menu', static fn(WP_Admin_Bar $bar) => $bar->remove_node('comments'), 999);
        add_action('init', static function (): void {
            foreach (['post', 'page'] as $type) {
                remove_post_type_support($type, 'comments');
                remove_post_type_support($type, 'trackbacks');
            }
        }, 100);
    }

    /* ---------------------------------------------------------------------
     * SMTP – Zugangsdaten gehören in die wp-config.php, nicht in die DB:
     *   define('FUNTASIE_SMTP_HOST', 'mail.example.de');
     *   define('FUNTASIE_SMTP_USER', 'web@example.de');
     *   define('FUNTASIE_SMTP_PASS', '…');
     *   define('FUNTASIE_SMTP_PORT', 587);           // optional
     *   define('FUNTASIE_SMTP_FROM', 'web@example.de'); // optional
     * ------------------------------------------------------------------- */

    private static function smtp(): void
    {
        if (!defined('FUNTASIE_SMTP_HOST')) {
            return;
        }
        add_action('phpmailer_init', static function ($mailer): void {
            $mailer->isSMTP();
            $mailer->Host = FUNTASIE_SMTP_HOST;
            $mailer->Port = defined('FUNTASIE_SMTP_PORT') ? (int) FUNTASIE_SMTP_PORT : 587;
            $mailer->SMTPSecure = $mailer->Port === 465 ? 'ssl' : 'tls';
            $mailer->SMTPAuth = defined('FUNTASIE_SMTP_USER');
            if ($mailer->SMTPAuth) {
                $mailer->Username = FUNTASIE_SMTP_USER;
                $mailer->Password = defined('FUNTASIE_SMTP_PASS') ? FUNTASIE_SMTP_PASS : '';
            }
            $from = defined('FUNTASIE_SMTP_FROM') ? FUNTASIE_SMTP_FROM : (defined('FUNTASIE_SMTP_USER') ? FUNTASIE_SMTP_USER : '');
            if ($from !== '') {
                $mailer->setFrom($from, get_bloginfo('name'), false);
            }
        });
    }
}

Funtasie_Core::boot();

/**
 * Team: Festangestellte – Piercing, Empfang, Shop-Management, Ausbildung, Azubis
 * und festangestellte Tattoo-Artists. Eigene Übersicht /team/ und Einzelseite mit Kontakt.
 */
final class Funtasie_Team
{
    private const FIELDS = ['role', 'focus', 'email', 'phone', 'instagram', 'artist_id'];

    public static function boot(): void
    {
        add_action('init', [self::class, 'register']);
        add_action('init', [self::class, 'shortcodes']);
        add_action('add_meta_boxes', [self::class, 'meta_box']);
        add_action('save_post_team', [self::class, 'save']);
        add_filter('wp_insert_post_data', [self::class, 'menu_order']);
        add_filter('manage_team_posts_columns', static fn(array $c): array => array_slice($c, 0, 2, true) + ['team_role' => 'Rolle'] + array_slice($c, 2, null, true));
        add_action('manage_team_posts_custom_column', static function (string $col, int $id): void {
            if ($col === 'team_role') {
                echo esc_html((string) get_post_meta($id, 'role', true));
            }
        }, 10, 2);
    }

    public static function register(): void
    {
        register_post_type('team', [
            'labels' => [
                'name'                  => 'Team',
                'singular_name'         => 'Team-Mitglied',
                'add_new'               => 'Person hinzufügen',
                'add_new_item'          => 'Neue Person hinzufügen',
                'edit_item'             => 'Person bearbeiten',
                'all_items'             => 'Ganzes Team',
                'menu_name'             => 'Team',
                'featured_image'        => 'Porträtfoto',
                'set_featured_image'    => 'Porträtfoto festlegen',
                'remove_featured_image' => 'Porträtfoto entfernen',
                'use_featured_image'    => 'Als Porträtfoto verwenden',
            ],
            'public'        => true,
            'show_in_rest'  => true,
            'menu_icon'     => 'dashicons-groups',
            'menu_position' => 5,
            'has_archive'   => 'team',
            'rewrite'       => ['slug' => 'team', 'with_front' => false],
            'supports'      => ['title', 'editor', 'thumbnail', 'revisions'],
            'template'      => [
                ['core/paragraph', ['placeholder' => 'Wer bist du, was machst du bei Funtasie, worin bist du richtig gut? Aufgaben, Schwerpunkte, ein bisschen Persönliches …']],
            ],
        ]);

        $text = static fn(string $label): array => [
            'type' => 'string', 'single' => true, 'show_in_rest' => true, 'description' => $label,
            'auth_callback' => static fn(): bool => current_user_can('edit_posts'),
        ];
        register_post_meta('team', 'role', $text('Rolle') + ['sanitize_callback' => 'sanitize_text_field']);
        register_post_meta('team', 'focus', $text('Schwerpunkte') + ['sanitize_callback' => 'sanitize_text_field']);
        register_post_meta('team', 'email', $text('E-Mail') + ['sanitize_callback' => 'sanitize_email']);
        register_post_meta('team', 'phone', $text('Telefon') + ['sanitize_callback' => 'sanitize_text_field']);
        register_post_meta('team', 'instagram', $text('Instagram') + ['sanitize_callback' => [Funtasie_Core::class, 'sanitize_handle']]);
        register_post_meta('team', 'artist_id', [
            'type' => 'integer', 'single' => true, 'show_in_rest' => true, 'sanitize_callback' => 'absint',
            'auth_callback' => static fn(): bool => current_user_can('edit_posts'),
        ]);
    }

    public static function meta_box(): void
    {
        add_meta_box('funtasie-team', 'Steckbrief', static function (WP_Post $post): void {
            wp_nonce_field('funtasie_team', 'funtasie_team_nonce');
            $v = static fn(string $k): string => esc_attr((string) get_post_meta($post->ID, $k, true));
            $row = static function (string $key, string $label, string $placeholder, string $type = 'text', string $hint = '') use ($v): void {
                printf(
                    '<p><label for="ft-%1$s"><strong>%2$s</strong></label><br><input id="ft-%1$s" type="%3$s" name="funtasie_team[%1$s]" value="%4$s" class="widefat" placeholder="%5$s">%6$s</p>',
                    esc_attr($key), esc_html($label), esc_attr($type), $v($key), esc_attr($placeholder),
                    $hint !== '' ? '<span class="description">' . esc_html($hint) . '</span>' : ''
                );
            };
            $row('role', 'Rolle', 'z. B. Piercerin, Empfang, Auszubildende');
            $row('focus', 'Schwerpunkte', 'z. B. Ohrpiercings, Beratung, Schmuckwechsel', 'text', 'Mit Komma trennen – wird als Chips angezeigt.');
            $row('email', 'E-Mail', 'name@funtasie-tattoo.de', 'email');
            $row('phone', 'Telefon', '040 …', 'tel');
            $row('instagram', 'Instagram-Name', 'ohne @');

            $artists = get_posts(['post_type' => 'artist', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'post_status' => ['publish', 'draft']]);
            $current = (int) get_post_meta($post->ID, 'artist_id', true);
            echo '<p><label for="ft-artist_id"><strong>Künstlerprofil</strong></label><br><select id="ft-artist_id" name="funtasie_team[artist_id]" class="widefat"><option value="0">– keins –</option>';
            foreach ($artists as $a) {
                printf('<option value="%d"%s>%s</option>', $a->ID, selected($current, $a->ID, false), esc_html($a->post_title));
            }
            echo '</select><span class="description">Nur für Tattoo-Artists: verlinkt Galerie & Stile.</span></p>';

            printf(
                '<p><label for="ft-order"><strong>Reihenfolge</strong></label><br><input id="ft-order" type="number" name="funtasie_team_order" value="%d" class="small-text" min="0" step="1"> <span class="description">kleinere Zahl = weiter vorne</span></p>',
                (int) $post->menu_order
            );
            echo '<p class="description">E-Mail und Telefon erscheinen öffentlich auf der Seite der Person – nur mit deren Einverständnis eintragen.</p>';
        }, 'team', 'side', 'high');
    }

    private static function nonce_ok(): bool
    {
        return isset($_POST['funtasie_team_nonce'])
            && wp_verify_nonce(sanitize_key(wp_unslash($_POST['funtasie_team_nonce'])), 'funtasie_team');
    }

    public static function menu_order(array $data): array
    {
        if ($data['post_type'] === 'team' && isset($_POST['funtasie_team_order']) && self::nonce_ok()) {
            $data['menu_order'] = max(0, (int) $_POST['funtasie_team_order']);
        }
        return $data;
    }

    public static function save(int $post_id): void
    {
        if (!self::nonce_ok() || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post', $post_id)) {
            return;
        }
        $in = is_array($_POST['funtasie_team'] ?? null) ? wp_unslash($_POST['funtasie_team']) : [];
        foreach (self::FIELDS as $key) {
            // sanitize_callback aus register_post_meta greift automatisch
            update_post_meta($post_id, $key, $key === 'artist_id' ? absint($in[$key] ?? 0) : (string) ($in[$key] ?? ''));
        }
    }

    /* --- Ausgabe ------------------------------------------------------- */

    public static function shortcodes(): void
    {
        add_shortcode('team_role', [self::class, 'sc_role']);
        add_shortcode('team_focus', [self::class, 'sc_focus']);
        add_shortcode('team_contact', [self::class, 'sc_contact']);
    }

    private static function meta(string $key): string
    {
        return trim((string) get_post_meta((int) get_the_ID(), $key, true));
    }

    public static function sc_role(): string
    {
        $role = self::meta('role');
        return $role === '' ? '' : '<div class="fx-role">' . esc_html($role) . '</div>';
    }

    public static function sc_focus(): string
    {
        $items = array_filter(array_map('trim', explode(',', self::meta('focus'))));
        if (!$items) {
            return '';
        }
        $chips = array_map(static fn(string $i): string => '<span>' . esc_html($i) . '</span>', $items);
        return '<div class="fx-chips is-large is-static">' . implode('', $chips) . '</div>';
    }

    public static function sc_contact(): string
    {
        // $href wird vom Aufrufer bereits escaped übergeben
        $btn = static fn(string $href, string $label, string $style = 'outline', bool $ext = false): string => sprintf(
            '<div class="wp-block-button is-style-%s"><a class="wp-block-button__link wp-element-button" href="%s"%s>%s</a></div>',
            esc_attr($style), $href, $ext ? ' target="_blank" rel="noopener"' : '', esc_html($label)
        );
        $out = [];
        if (($mail = self::meta('email')) !== '') {
            $out[] = $btn('mailto:' . antispambot(sanitize_email($mail)), 'E-Mail schreiben', 'coral');
        }
        if (($phone = self::meta('phone')) !== '') {
            $out[] = $btn(esc_attr('tel:' . preg_replace('/[^\d+]/', '', $phone)), 'Anrufen · ' . $phone);
        }
        if (($ig = self::meta('instagram')) !== '') {
            $out[] = $btn(esc_url("https://www.instagram.com/{$ig}/"), '@' . $ig, 'outline', true);
        }
        $artist = (int) self::meta('artist_id');
        if ($artist && get_post_status($artist) === 'publish') {
            $out[] = $btn(esc_url((string) get_permalink($artist)), 'Arbeiten & Stile ansehen →');
        }
        return $out ? '<div class="wp-block-buttons fx-team-contact">' . implode('', $out) . '</div>' : '';
    }
}

Funtasie_Team::boot();
