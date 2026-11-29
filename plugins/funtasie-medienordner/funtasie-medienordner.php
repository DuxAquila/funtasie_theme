<?php
/**
 * Plugin Name: Funtasie Medienordner
 * Description: Ordner für die Mediathek – Website, Künstler, Team, Flyer (automatisch nach Jahr/Monat). Künstler- und Team-Ordner entstehen automatisch.
 * Version: 1.0.0
 * Requires at least: 6.6
 * Requires PHP: 8.1
 * Author: DuxAquila
 * Author URI: https://duxaquila.de/
 * Text Domain: funtasie-medienordner
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

final class Funtasie_Medienordner
{
    public const TAX = 'media_folder';
    private const VERSION = '1.0.0';
    private const META_DATE = 'fmf_by_date';      // Ordner sortiert nach Jahr/Monat
    private const META_POST = 'fmf_post_id';      // Ordner gehört zu Künstler/Team-Beitrag
    private const META_ROLE = 'fmf_role';         // website | artists | team | flyer
    private const USER_UPLOAD = 'fmf_upload_folder';
    private const NONE = '__none';
    private const MONTHS = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
    /** Beitragstypen mit eigenem Ordner => Rolle des Elternordners */
    private const OWNER_TYPES = ['artist' => 'artists', 'team' => 'team'];

    public static function boot(): void
    {
        add_action('init', [self::class, 'register']);
        register_activation_hook(__FILE__, [self::class, 'activate']);
        // Falls das Plugin ohne Aktivierung geladen wird (z. B. als mu-plugin): Standardordner einmalig anlegen.
        add_action('admin_init', static function (): void {
            if (get_option('fmf_defaults') !== self::VERSION && current_user_can('upload_files')) {
                self::ensure_defaults();
                update_option('fmf_defaults', self::VERSION, false);
            }
        });

        // Zuordnung
        add_action('add_attachment', [self::class, 'on_upload']);
        add_action('save_post', [self::class, 'sync_owner_folder'], 20, 2);
        add_action('before_delete_post', [self::class, 'forget_owner_folder']);

        // Mediathek: Listenansicht
        add_action('pre_get_posts', [self::class, 'filter_list_query']);
        add_action('restrict_manage_posts', [self::class, 'list_dropdown']);
        add_filter('bulk_actions-upload', [self::class, 'bulk_actions']);
        add_filter('handle_bulk_actions-upload', [self::class, 'handle_bulk'], 10, 3);
        add_action('admin_notices', [self::class, 'bulk_notice']);

        // Mediathek: Rasteransicht + Medien-Dialog
        add_filter('ajax_query_attachments_args', [self::class, 'filter_grid_query']);
        add_filter('attachment_fields_to_edit', [self::class, 'edit_field'], 10, 2);
        add_filter('attachment_fields_to_save', [self::class, 'save_field'], 10, 2);
        add_action('wp_enqueue_media', [self::class, 'enqueue']);
        add_action('admin_enqueue_scripts', [self::class, 'enqueue_library']);
        add_action('all_admin_notices', [self::class, 'folder_bar']);
        add_action('wp_ajax_fmf_set_upload_folder', [self::class, 'ajax_set_upload_folder']);
        add_action('admin_post_fmf_sort_existing', [self::class, 'sort_existing']);

        // Ordner-Verwaltung: Option „nach Jahr/Monat“
        add_action(self::TAX . '_add_form_fields', [self::class, 'term_field_add']);
        add_action(self::TAX . '_edit_form_fields', [self::class, 'term_field_edit']);
        add_action('created_' . self::TAX, [self::class, 'term_field_save']);
        add_action('edited_' . self::TAX, [self::class, 'term_field_save']);
        add_filter('manage_edit-' . self::TAX . '_columns', static fn(array $c): array => $c + ['fmf_date' => 'Jahr/Monat']);
        add_filter('manage_' . self::TAX . '_custom_column', static function (string $out, string $col, int $term_id): string {
            return $col === 'fmf_date' && get_term_meta($term_id, self::META_DATE, true) ? '✓' : $out;
        }, 10, 3);
    }

    /* ======================================================================
     * Grundlagen
     * ==================================================================== */

    public static function register(): void
    {
        register_taxonomy(self::TAX, 'attachment', [
            'labels' => [
                'name'              => 'Ordner',
                'singular_name'     => 'Ordner',
                'menu_name'         => 'Ordner',
                'all_items'         => 'Alle Ordner',
                'edit_item'         => 'Ordner bearbeiten',
                'add_new_item'      => 'Neuen Ordner anlegen',
                'new_item_name'     => 'Name des Ordners',
                'parent_item'       => 'Übergeordneter Ordner',
                'search_items'      => 'Ordner durchsuchen',
                'not_found'         => 'Keine Ordner gefunden.',
            ],
            'hierarchical'          => true,
            'public'                => false,
            'show_ui'               => true,
            'show_in_menu'          => true,
            'show_admin_column'     => true,
            'show_in_rest'          => true,
            'query_var'             => self::TAX,
            'rewrite'               => false,
            // Anhänge haben den Status „inherit“ – Standardzählung würde sie ignorieren.
            'update_count_callback' => '_update_generic_term_count',
            'capabilities'          => [
                'manage_terms' => 'upload_files',
                'edit_terms'   => 'upload_files',
                'delete_terms' => 'manage_options',
                'assign_terms' => 'upload_files',
            ],
        ]);
    }

    public static function activate(): void
    {
        self::register();
        self::ensure_defaults();
    }

    /** Standardordner anlegen (idempotent). */
    private static function ensure_defaults(): void
    {
        foreach (['website' => 'Website', 'artists' => 'Künstler', 'team' => 'Team', 'flyer' => 'Flyer'] as $role => $name) {
            if (self::role_term($role)) {
                continue;
            }
            $t = wp_insert_term($name, self::TAX);
            if (is_wp_error($t)) {
                $existing = get_term_by('name', $name, self::TAX);
                $id = $existing ? (int) $existing->term_id : 0;
            } else {
                $id = (int) $t['term_id'];
            }
            if ($id) {
                update_term_meta($id, self::META_ROLE, $role);
                if ($role === 'flyer') {
                    update_term_meta($id, self::META_DATE, 1);
                }
            }
        }
        // Ordner für bereits vorhandene Künstler/Team-Beiträge
        foreach (array_keys(self::OWNER_TYPES) as $type) {
            if (!post_type_exists($type)) {
                continue;
            }
            foreach (get_posts(['post_type' => $type, 'numberposts' => -1, 'post_status' => ['publish', 'draft', 'private']]) as $p) {
                self::owner_folder($p);
            }
        }
    }

    private static function role_term(string $role): int
    {
        $ids = get_terms(['taxonomy' => self::TAX, 'hide_empty' => false, 'fields' => 'ids', 'meta_key' => self::META_ROLE, 'meta_value' => $role]);
        return is_array($ids) && $ids ? (int) $ids[0] : 0;
    }

    /** Liefert (und legt an) den Ordner eines Künstler-/Team-Beitrags. */
    private static function owner_folder(WP_Post $post): int
    {
        $role = self::OWNER_TYPES[$post->post_type] ?? null;
        if (!$role) {
            return 0;
        }
        $parent = self::role_term($role);
        if (!$parent) {
            self::ensure_defaults();
            $parent = self::role_term($role);
        }
        $name = trim(wp_strip_all_tags($post->post_title)) ?: 'Ohne Namen #' . $post->ID;

        $ids = get_terms(['taxonomy' => self::TAX, 'hide_empty' => false, 'fields' => 'ids', 'meta_key' => self::META_POST, 'meta_value' => $post->ID]);
        if (is_array($ids) && $ids) {
            $id = (int) $ids[0];
            $term = get_term($id, self::TAX);
            if ($term && !is_wp_error($term) && $term->name !== $name) {
                wp_update_term($id, self::TAX, ['name' => $name]); // Umbenennen, wenn sich der Name ändert
            }
            return $id;
        }
        $t = wp_insert_term($name, self::TAX, ['parent' => $parent, 'slug' => sanitize_title($role . '-' . $name)]);
        if (is_wp_error($t)) {
            $id = (int) ($t->get_error_data('term_exists') ?: 0);
        } else {
            $id = (int) $t['term_id'];
        }
        if ($id) {
            update_term_meta($id, self::META_POST, $post->ID);
        }
        return $id;
    }

    public static function sync_owner_folder(int $post_id, WP_Post $post): void
    {
        if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id) || !isset(self::OWNER_TYPES[$post->post_type])) {
            return;
        }
        if (in_array($post->post_status, ['auto-draft', 'trash'], true) || trim($post->post_title) === '') {
            return;
        }
        $folder = self::owner_folder($post);
        if (!$folder) {
            return;
        }
        // Porträtfoto und Bilder im Text des Beitrags in den Ordner legen, sofern sie noch keinen Ordner haben
        foreach (self::images_of_post($post) as $att) {
            if (!wp_get_object_terms($att, self::TAX, ['fields' => 'ids'])) {
                wp_set_object_terms($att, [$folder], self::TAX);
            }
        }
    }

    /** Ordner bleibt beim Löschen eines Künstlers erhalten (Bilder gehen nicht verloren), verliert aber die Verknüpfung. */
    public static function forget_owner_folder(int $post_id): void
    {
        $ids = get_terms(['taxonomy' => self::TAX, 'hide_empty' => false, 'fields' => 'ids', 'meta_key' => self::META_POST, 'meta_value' => $post_id]);
        foreach ((array) $ids as $id) {
            delete_term_meta((int) $id, self::META_POST);
        }
    }

    /** @return int[] Anhang-IDs: Beitragsbild, im Text verwendete Bilder, hochgeladene Anhänge */
    private static function images_of_post(WP_Post $post): array
    {
        $ids = [];
        if ($thumb = (int) get_post_thumbnail_id($post)) {
            $ids[] = $thumb;
        }
        if (preg_match_all('/wp-image-(\d+)|"id":(\d+)/', (string) $post->post_content, $m)) {
            foreach (array_merge($m[1], $m[2]) as $id) {
                if ((int) $id) {
                    $ids[] = (int) $id;
                }
            }
        }
        foreach (get_children(['post_parent' => $post->ID, 'post_type' => 'attachment', 'fields' => 'ids']) as $id) {
            $ids[] = (int) $id;
        }
        return array_values(array_filter(array_unique($ids), static fn(int $id): bool => get_post_type($id) === 'attachment'));
    }

    /* ======================================================================
     * Einsortieren
     * ==================================================================== */

    /** Legt ein Bild in einen Ordner – bei „nach Jahr/Monat“-Ordnern automatisch in den passenden Unterordner. */
    public static function assign(int $att_id, int $folder): void
    {
        if ($folder <= 0) {
            wp_delete_object_term_relationships($att_id, self::TAX);
            return;
        }
        if (get_term_meta($folder, self::META_DATE, true)) {
            $folder = self::date_folder($folder, (string) get_post_field('post_date', $att_id));
        }
        wp_set_object_terms($att_id, [$folder], self::TAX);
    }

    private static function date_folder(int $parent, string $date): int
    {
        $ts = strtotime($date) ?: time();
        $year = self::child_term($parent, wp_date('Y', $ts), 'y');
        $m = (int) wp_date('n', $ts);
        return self::child_term($year, sprintf('%02d · %s', $m, self::MONTHS[$m]), 'm');
    }

    private static function child_term(int $parent, string $name, string $prefix): int
    {
        $found = get_terms(['taxonomy' => self::TAX, 'hide_empty' => false, 'parent' => $parent, 'name' => $name, 'fields' => 'ids']);
        if (is_array($found) && $found) {
            return (int) $found[0];
        }
        $slug = sanitize_title(get_term_field('slug', $parent, self::TAX) . '-' . $prefix . '-' . $name);
        $t = wp_insert_term($name, self::TAX, ['parent' => $parent, 'slug' => $slug]);
        return is_wp_error($t) ? (int) ($t->get_error_data('term_exists') ?: $parent) : (int) $t['term_id'];
    }

    /**
     * Neuer Upload: Ziel bestimmen.
     * 1. Hochgeladen in einem Künstler-/Team-Beitrag → dessen Ordner
     * 2. Hochgeladen in einer Seite/einem Beitrag → „Website“
     * 3. Hochgeladen in der Mediathek → der dort gewählte Upload-Ordner
     */
    public static function on_upload(int $att_id): void
    {
        $parent = (int) get_post_field('post_parent', $att_id);
        $folder = 0;
        if ($parent && ($p = get_post($parent))) {
            if (isset(self::OWNER_TYPES[$p->post_type])) {
                $folder = self::owner_folder($p);
            } elseif (in_array($p->post_type, ['page', 'post', 'wp_block', 'wp_template', 'wp_template_part'], true)) {
                $folder = self::role_term('website');
            }
        }
        if (!$folder) {
            $folder = (int) get_user_meta(get_current_user_id(), self::USER_UPLOAD, true);
            if ($folder && !term_exists($folder, self::TAX)) {
                $folder = 0;
            }
        }
        if ($folder) {
            self::assign($att_id, $folder);
        }
    }

    /** Einmalig: Bilder ohne Ordner anhand ihrer Verwendung einsortieren. */
    public static function sort_existing(): void
    {
        if (!current_user_can('upload_files') || !check_admin_referer('fmf_sort_existing')) {
            wp_die('Keine Berechtigung.');
        }
        self::ensure_defaults();
        $done = 0;
        // 1. Künstler & Team
        foreach (array_keys(self::OWNER_TYPES) as $type) {
            if (!post_type_exists($type)) {
                continue;
            }
            foreach (get_posts(['post_type' => $type, 'numberposts' => -1, 'post_status' => 'any']) as $p) {
                $folder = self::owner_folder($p);
                foreach (self::images_of_post($p) as $att) {
                    if (!wp_get_object_terms($att, self::TAX, ['fields' => 'ids'])) {
                        wp_set_object_terms($att, [$folder], self::TAX);
                        $done++;
                    }
                }
            }
        }
        // 2. Seiten, Beiträge, Vorlagen → Website
        $website = self::role_term('website');
        foreach (get_posts(['post_type' => ['page', 'post', 'wp_template', 'wp_template_part', 'wp_block'], 'numberposts' => -1, 'post_status' => 'any']) as $p) {
            foreach (self::images_of_post($p) as $att) {
                if (!wp_get_object_terms($att, self::TAX, ['fields' => 'ids'])) {
                    wp_set_object_terms($att, [$website], self::TAX);
                    $done++;
                }
            }
        }
        // 3. Logo & Website-Icon
        foreach ([(int) get_option('site_logo'), (int) get_option('site_icon'), (int) get_theme_mod('custom_logo')] as $att) {
            if ($att && get_post_type($att) === 'attachment' && !wp_get_object_terms($att, self::TAX, ['fields' => 'ids'])) {
                wp_set_object_terms($att, [$website], self::TAX);
                $done++;
            }
        }
        wp_safe_redirect(add_query_arg(['fmf_sorted' => $done], admin_url('upload.php')));
        exit;
    }

    /* ======================================================================
     * Mediathek – Listenansicht
     * ==================================================================== */

    public static function filter_list_query(WP_Query $q): void
    {
        if (!is_admin() || !$q->is_main_query() || ($GLOBALS['pagenow'] ?? '') !== 'upload.php') {
            return;
        }
        $folder = isset($_GET[self::TAX]) ? sanitize_text_field(wp_unslash($_GET[self::TAX])) : '';
        if ($folder === self::NONE) {
            $q->set(self::TAX, '');
            $q->set('tax_query', [['taxonomy' => self::TAX, 'operator' => 'NOT EXISTS']]);
        }
    }

    public static function list_dropdown(string $post_type): void
    {
        if ($post_type !== 'attachment' && ($GLOBALS['pagenow'] ?? '') !== 'upload.php') {
            return;
        }
        $current = isset($_GET[self::TAX]) ? sanitize_text_field(wp_unslash($_GET[self::TAX])) : '';
        echo '<label for="fmf-list-filter" class="screen-reader-text">Nach Ordner filtern</label><select name="' . esc_attr(self::TAX) . '" id="fmf-list-filter">';
        printf('<option value="">Alle Ordner</option><option value="%s"%s>Ohne Ordner</option>', esc_attr(self::NONE), selected($current, self::NONE, false));
        foreach (self::flat_tree() as $t) {
            printf('<option value="%s"%s>%s</option>', esc_attr($t['slug']), selected($current, $t['slug'], false), esc_html(str_repeat('— ', $t['depth']) . $t['name']));
        }
        echo '</select>';
    }

    public static function bulk_actions(array $actions): array
    {
        $actions['fmf_none'] = 'Ordner: entfernen';
        foreach (self::flat_tree() as $t) {
            $actions['fmf_' . $t['id']] = 'In Ordner: ' . str_repeat('— ', $t['depth']) . $t['name'];
        }
        return $actions;
    }

    public static function handle_bulk(string $redirect, string $action, array $ids): string
    {
        if (!str_starts_with($action, 'fmf_') || !current_user_can('upload_files')) {
            return $redirect;
        }
        $folder = $action === 'fmf_none' ? 0 : (int) substr($action, 4);
        foreach ($ids as $id) {
            if (current_user_can('edit_post', (int) $id)) {
                self::assign((int) $id, $folder);
            }
        }
        return add_query_arg('fmf_moved', count($ids), $redirect);
    }

    public static function bulk_notice(): void
    {
        if (($GLOBALS['pagenow'] ?? '') !== 'upload.php') {
            return;
        }
        if (isset($_GET['fmf_moved'])) {
            printf('<div class="notice notice-success is-dismissible"><p>%d Datei(en) verschoben.</p></div>', (int) $_GET['fmf_moved']);
        }
        if (isset($_GET['fmf_sorted'])) {
            printf('<div class="notice notice-success is-dismissible"><p>%d Datei(en) automatisch einsortiert.</p></div>', (int) $_GET['fmf_sorted']);
        }
    }

    /* ======================================================================
     * Mediathek – Raster & Medien-Dialog
     * ==================================================================== */

    public static function filter_grid_query(array $query): array
    {
        $raw = isset($_REQUEST['query'][self::TAX]) ? sanitize_text_field(wp_unslash($_REQUEST['query'][self::TAX])) : '';
        if ($raw === '') {
            return $query;
        }
        // WordPress reicht den Ordner auch selbst als Abfragevariable durch – durch eine eigene,
        // eindeutige Bedingung ersetzen (sonst scheitert „Ohne Ordner“ an einem unbekannten Slug).
        unset($query[self::TAX]);
        $query['tax_query'] = $raw === self::NONE
            ? [['taxonomy' => self::TAX, 'operator' => 'NOT EXISTS']]
            : [['taxonomy' => self::TAX, 'field' => 'slug', 'terms' => $raw, 'include_children' => true]];
        return $query;
    }

    public static function edit_field(array $fields, WP_Post $post): array
    {
        $current = wp_get_object_terms($post->ID, self::TAX, ['fields' => 'ids']);
        $current = is_array($current) && $current ? (int) $current[0] : 0;
        $name = "attachments[{$post->ID}][fmf_folder]";
        $html = '<select name="' . esc_attr($name) . '" id="' . esc_attr($name) . '" class="fmf-folder-select"><option value="0">– kein Ordner –</option>';
        foreach (self::flat_tree() as $t) {
            $html .= sprintf('<option value="%d"%s>%s</option>', $t['id'], selected($current, $t['id'], false), esc_html(str_repeat('— ', $t['depth']) . $t['name']));
        }
        $html .= '</select>';
        unset($fields[self::TAX]); // Standard-Textfeld der Taxonomie ausblenden
        $fields['fmf_folder'] = [
            'label' => 'Ordner',
            'input' => 'html',
            'html'  => $html,
            'helps' => 'Flyer werden automatisch nach Jahr und Monat einsortiert.',
        ];
        return $fields;
    }

    public static function save_field(array $post, array $attachment): array
    {
        if (isset($attachment['fmf_folder']) && current_user_can('edit_post', (int) $post['ID'])) {
            $new = (int) $attachment['fmf_folder'];
            $old = wp_get_object_terms((int) $post['ID'], self::TAX, ['fields' => 'ids']);
            $old = is_array($old) && $old ? (int) $old[0] : 0;
            // Nur reagieren, wenn wirklich ein anderer Ordner gewählt wurde (sonst würde ein Monatsordner neu berechnet)
            if ($new !== $old) {
                self::assign((int) $post['ID'], $new);
            }
        }
        return $post;
    }

    /** Ordnerfilter im Raster und in jedem Medien-Dialog. */
    public static function enqueue(): void
    {
        $url = plugin_dir_url(__FILE__);
        wp_enqueue_style('fmf', $url . 'assets/admin.css', [], self::VERSION);
        wp_enqueue_script('fmf', $url . 'assets/admin.js', ['media-views', 'jquery'], self::VERSION, true);
        wp_localize_script('fmf', 'fmfData', [
            'folders' => array_map(static fn(array $t): array => ['slug' => $t['slug'], 'label' => str_repeat('— ', $t['depth']) . $t['name']], self::flat_tree()),
            'none'    => self::NONE,
            'ajax'    => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('fmf_upload_folder'),
        ]);
    }

    public static function enqueue_library(string $hook): void
    {
        if ($hook === 'upload.php') {
            wp_enqueue_media();
        }
    }

    /** Ordnerleiste oben in Medien → Mediathek. */
    public static function folder_bar(): void
    {
        $screen = get_current_screen();
        if (!$screen || $screen->id !== 'upload') {
            return;
        }
        $tree = self::flat_tree();
        $mode = get_user_option('media_library_mode', get_current_user_id()) ?: 'grid';
        if (isset($_GET['mode']) && in_array($_GET['mode'], ['grid', 'list'], true)) {
            $mode = sanitize_key($_GET['mode']);
        }
        $current = isset($_GET[self::TAX]) ? sanitize_text_field(wp_unslash($_GET[self::TAX])) : '';
        $upload = (int) get_user_meta(get_current_user_id(), self::USER_UPLOAD, true);
        $none = (int) (new WP_Query(['post_type' => 'attachment', 'post_status' => 'inherit', 'fields' => 'ids', 'posts_per_page' => 1, 'tax_query' => [['taxonomy' => self::TAX, 'operator' => 'NOT EXISTS']]]))->found_posts;

        $link = static function (string $slug, string $label, int $count, int $depth = 0) use ($mode, $current): string {
            $href = add_query_arg(array_filter([self::TAX => $slug, 'mode' => $mode]), admin_url('upload.php'));
            return sprintf(
                '<a href="%s" class="fmf-folder depth-%d%s" data-slug="%s"><span class="fmf-icon" aria-hidden="true"></span>%s<span class="fmf-count">%d</span></a>',
                esc_url($href), $depth, $current === $slug ? ' is-current' : '', esc_attr($slug), esc_html($label), $count
            );
        };
        echo '<div class="fmf-bar" data-mode="' . esc_attr($mode) . '"><div class="fmf-tree"><div class="fmf-group">';
        echo $link('', 'Alle Dateien', (int) wp_count_posts('attachment')->inherit);
        echo $link(self::NONE, 'Ohne Ordner', $none);
        echo '</div>';
        // Jeder Hauptordner bekommt eine eigene Zeile, Unterordner stehen dahinter
        $open = false;
        foreach ($tree as $t) {
            if ($t['depth'] === 0) {
                echo ($open ? '</div>' : '') . '<div class="fmf-group">';
                $open = true;
            }
            echo $link($t['slug'], $t['name'], $t['count'], $t['depth'] + 1);
        }
        echo ($open ? '</div>' : '') . '</div><div class="fmf-tools"><label>Neue Uploads landen in <select id="fmf-upload-target"><option value="0">– keinem Ordner –</option>';
        foreach ($tree as $t) {
            printf('<option value="%d" data-slug="%s"%s>%s</option>', $t['id'], esc_attr($t['slug']), selected($upload, $t['id'], false), esc_html(str_repeat('— ', $t['depth']) . $t['name']));
        }
        echo '</select></label>';
        printf(
            ' <a class="button" href="%s">Vorhandene Bilder einsortieren</a> <a class="button-link" href="%s">Ordner verwalten</a>',
            esc_url(wp_nonce_url(admin_url('admin-post.php?action=fmf_sort_existing'), 'fmf_sort_existing')),
            esc_url(admin_url('edit-tags.php?taxonomy=' . self::TAX . '&post_type=attachment'))
        );
        echo '</div></div>';
    }

    public static function ajax_set_upload_folder(): void
    {
        check_ajax_referer('fmf_upload_folder', 'nonce');
        if (!current_user_can('upload_files')) {
            wp_send_json_error(null, 403);
        }
        $folder = isset($_POST['folder']) ? sanitize_text_field(wp_unslash($_POST['folder'])) : '0';
        if (!ctype_digit($folder)) { // Slug aus dem Raster-Filter → ID
            $term = get_term_by('slug', $folder, self::TAX);
            $folder = $term ? (string) $term->term_id : '0';
        }
        update_user_meta(get_current_user_id(), self::USER_UPLOAD, (int) $folder);
        wp_send_json_success(['folder' => (int) $folder]);
    }

    /* ======================================================================
     * Ordner-Verwaltung
     * ==================================================================== */

    public static function term_field_add(): void
    {
        echo '<div class="form-field"><label><input type="checkbox" name="fmf_by_date" value="1"> Automatisch nach Jahr/Monat sortieren</label><p>Dateien landen dann in Unterordnern wie „2026 → 11 · November“.</p></div>';
    }

    public static function term_field_edit(WP_Term $term): void
    {
        printf(
            '<tr class="form-field"><th scope="row">Jahr/Monat</th><td><label><input type="checkbox" name="fmf_by_date" value="1"%s> Automatisch nach Jahr/Monat sortieren</label></td></tr>',
            checked((bool) get_term_meta($term->term_id, self::META_DATE, true), true, false)
        );
    }

    public static function term_field_save(int $term_id): void
    {
        if (!current_user_can('upload_files') || !isset($_POST['_wpnonce'])) {
            return;
        }
        if (!empty($_POST['fmf_by_date'])) {
            update_term_meta($term_id, self::META_DATE, 1);
        } else {
            delete_term_meta($term_id, self::META_DATE);
        }
    }

    /* ======================================================================
     * Hilfen
     * ==================================================================== */

    /** @return array<int, array{id:int, slug:string, name:string, depth:int, count:int}> Ordnerbaum, sortiert */
    private static function flat_tree(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $terms = get_terms(['taxonomy' => self::TAX, 'hide_empty' => false, 'orderby' => 'name']);
        if (!is_array($terms)) {
            return $cache = [];
        }
        $by_parent = [];
        foreach ($terms as $t) {
            $by_parent[(int) $t->parent][] = $t;
        }
        // Standardordner zuerst in fester Reihenfolge, Jahre absteigend (neueste oben)
        $rank = ['website' => 1, 'artists' => 2, 'team' => 3, 'flyer' => 4];
        $out = [];
        $walk = static function (int $parent, int $depth) use (&$walk, &$out, $by_parent, $rank): void {
            $kids = $by_parent[$parent] ?? [];
            usort($kids, static function (WP_Term $a, WP_Term $b) use ($rank): int {
                $ra = $rank[get_term_meta($a->term_id, 'fmf_role', true)] ?? 99;
                $rb = $rank[get_term_meta($b->term_id, 'fmf_role', true)] ?? 99;
                if ($ra !== $rb) {
                    return $ra <=> $rb;
                }
                if (ctype_digit(substr($a->name, 0, 2)) && ctype_digit(substr($b->name, 0, 2))) {
                    return strnatcmp($b->name, $a->name); // Jahre/Monate: neueste zuerst
                }
                return strnatcasecmp($a->name, $b->name);
            });
            foreach ($kids as $t) {
                $out[] = ['id' => (int) $t->term_id, 'slug' => $t->slug, 'name' => $t->name, 'depth' => $depth, 'count' => self::deep_count($t, $by_parent)];
                $walk((int) $t->term_id, $depth + 1);
            }
        };
        $walk(0, 0);
        return $cache = $out;
    }

    private static function deep_count(WP_Term $t, array $by_parent): int
    {
        $n = (int) $t->count;
        foreach ($by_parent[(int) $t->term_id] ?? [] as $kid) {
            $n += self::deep_count($kid, $by_parent);
        }
        return $n;
    }
}

Funtasie_Medienordner::boot();
