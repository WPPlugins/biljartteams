<?php
/**
 * Copyright 2026 F.W. Dillema
 * 
 * This program is free software: you can redistribute it and/or modify it under the terms of
 * the GNU General Public License as published by the Free Software Foundation, either version
 * 3 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; 
 * without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. 
 * See the GNU General Public License for more details.
 * 
 * You should have received a copy of the GNU General Public License along with this program.
 * If not, see <https://www.gnu.org/licenses/>.
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

final class BTWP_Admin
{
    public static function register(): void
    {
        add_action('admin_menu', [self::class, 'admin_menu']);
        add_action('admin_init', [self::class, 'settings']);
        add_action('admin_enqueue_scripts', [self::class, 'enqueue_assets']);
        add_action('admin_post_btwp_archive_activity', [self::class, 'archive_activity']);
        add_filter('plugin_action_links_' . plugin_basename(BTWP_PLUGIN_FILE), [self::class, 'plugin_action_links']);
    }

    public static function enqueue_assets(string $hook_suffix): void
    {
        if ($hook_suffix !== 'settings_page_biljartteams') {
            return;
        }

        wp_enqueue_style(
            'btwp-admin',
            BTWP_PLUGIN_URL . 'assets/css/biljartteams-admin.css',
            [],
            '0.1.0'
        );
        wp_enqueue_script(
            'btwp-admin',
            BTWP_PLUGIN_URL . 'assets/js/biljartteams-admin.js',
            [],
            '0.1.0',
            true
        );
    }

    public static function admin_menu(): void
    {
        add_options_page(
            'Biljartteams',
            'Biljartteams',
            'manage_options',
            'biljartteams',
            [self::class, 'render_page']
        );
    }

    public static function settings(): void
    {
        register_setting('btwp', BTWP_Options::API_URL, [
            'type' => 'string',
            'sanitize_callback' => 'esc_url_raw',
            'default' => BTWP_Options::defaults()[BTWP_Options::API_URL],
        ]);

        register_setting('btwp', BTWP_Options::API_VERSION, [
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => BTWP_Options::defaults()[BTWP_Options::API_VERSION],
        ]);

        register_setting('btwp', BTWP_Options::CACHE_TTL, [
            'type' => 'integer',
            'sanitize_callback' => 'absint',
            'default' => BTWP_Options::defaults()[BTWP_Options::CACHE_TTL],
        ]);

        register_setting('btwp', BTWP_Options::DEBUG, [
            'type' => 'boolean',
            'sanitize_callback' => [self::class, 'sanitize_boolean'],
            'default' => false,
        ]);

        register_setting('btwp', BTWP_Options::LEAGUES, [
            'type' => 'array',
            'sanitize_callback' => [self::class, 'sanitize_leagues'],
            'default' => [],
        ]);

        register_setting('btwp', BTWP_Options::ARCHIVED_ACTIVITIES, [
            'type' => 'array',
            'sanitize_callback' => [self::class, 'sanitize_archived_activities'],
            'default' => [],
        ]);
    }

    public static function archive_activity(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized.');
        }

        check_admin_referer('btwp_archive_activity');
        // The activity-code sanitizer preserves the API's restricted ID alphabet, including percent signs.
        // phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by sanitize_activity_code() below.
        $raw_code = isset($_GET['bt_code']) && is_string($_GET['bt_code'])
            ? wp_unslash($_GET['bt_code'])
            : '';
        // phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $code = self::sanitize_activity_code($raw_code);

        if ($code !== '') {
            $archived = BTWP_Options::get_archived_activities();
            if (!in_array($code, $archived, true)) {
                $archived[] = $code;
                update_option(BTWP_Options::ARCHIVED_ACTIVITIES, $archived);
            }
        }

        wp_safe_redirect(admin_url('options-general.php?page=biljartteams'));
        exit;
    }

    public static function render_page(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This read-only tab selector does not change data.
        $tab = isset($_GET['tab']) && is_string($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'settings';
        $leagues = self::leagues_for_admin(BTWP_Options::get_leagues());
        $archived = self::archived_for_admin(BTWP_Options::get_archived_activities());
        $archived_codes = array_column($archived, 'bt-code');
        $labels = self::admin_labels();
        ?>
        <div class="wrap">
            <h1>Biljartteams</h1>
            <?php self::render_tabs($tab); ?>
            <?php if ($tab === 'documentation') : ?>
                <?php self::render_documentation(); ?>
            <?php else : ?>
                <form method="post" action="options.php">
                    <?php settings_fields('btwp'); ?>
                    <input name="bt_api_url" type="hidden" value="<?php echo esc_attr(BTWP_Options::get_api_url()); ?>">
                    <input name="bt_api_version" type="hidden" value="<?php echo esc_attr(BTWP_Options::get_api_version()); ?>">
                    <input name="bt_cache_ttl" type="hidden" value="<?php echo esc_attr((string) BTWP_Options::get_cache_ttl()); ?>">
                    <h2><?php echo esc_html($labels['activities']); ?></h2>
                    <p><?php echo esc_html($labels['activities_description']); ?></p>
                    <input type="hidden" name="bt_leagues[__empty]" value="">
                    <div class="btwp-activities-wrap" data-next-index="<?php echo esc_attr((string) count($leagues)); ?>">
                        <table class="widefat striped btwp-activities-table">
                            <thead>
                                <tr>
                                    <th scope="col"><?php echo esc_html($labels['activity_name']); ?></th>
                                    <th scope="col"><?php echo esc_html($labels['bt_code']); ?></th>
                                    <th scope="col"><?php echo esc_html($labels['team_name']); ?></th>
                                    <th scope="col" class="btwp-activity-actions"><?php echo esc_html($labels['actions']); ?></th>
                                </tr>
                            </thead>
                            <tbody id="btwp-activity-rows">
                                <?php foreach ($leagues as $index => $league) : ?>
                                    <?php self::render_activity_row((string) $index, $league, $labels, in_array($league['bt-code'], $archived_codes, true)); ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <p class="btwp-empty-activities<?php echo $leagues === [] ? '' : ' hidden'; ?>"><?php echo esc_html($labels['no_activities']); ?></p>
                        <p>
                            <button type="button" class="button button-secondary" id="btwp-add-activity">
                                <?php echo esc_html($labels['add_activity']); ?>
                            </button>
                        </p>
                    </div>
                    <template id="btwp-activity-row-template">
                        <?php self::render_activity_row('__INDEX__', [], $labels); ?>
                    </template>
                    <h2><?php echo esc_html($labels['archive']); ?></h2>
                    <p><?php echo esc_html($labels['archive_description']); ?></p>
                    <input type="hidden" name="bt_archived_activities[__empty]" value="">
                    <div class="btwp-archive-wrap" data-next-index="<?php echo esc_attr((string) count($archived)); ?>">
                        <table class="widefat striped btwp-archive-table">
                            <thead>
                                <tr>
                                    <th scope="col"><?php echo esc_html($labels['archived_activity']); ?></th>
                                    <th scope="col"><?php echo esc_html($labels['bt_code']); ?></th>
                                    <th scope="col" class="btwp-activity-actions"><?php echo esc_html($labels['actions']); ?></th>
                                </tr>
                            </thead>
                            <tbody id="btwp-archive-rows">
                                <?php foreach ($archived as $index => $activity) : ?>
                                    <?php self::render_archived_activity_row((string) $index, $activity, $labels); ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <p class="btwp-empty-archive<?php echo $archived === [] ? '' : ' hidden'; ?>"><?php echo esc_html($labels['no_archived_activities']); ?></p>
                        <p>
                            <button type="button" class="button button-secondary" id="btwp-add-archived-activity">
                                <?php echo esc_html($labels['add_archived_activity']); ?>
                            </button>
                        </p>
                    </div>
                    <template id="btwp-archive-row-template">
                        <?php self::render_archived_activity_row('__INDEX__', [], $labels); ?>
                    </template>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><?php echo esc_html($labels['debug']); ?></th>
                            <td><label><input name="bt_debug" type="checkbox" value="1" <?php checked(BTWP_Options::is_debug()); ?>> <?php echo esc_html($labels['debug_description']); ?></label></td>
                        </tr>
                    </table>
                    <?php submit_button(); ?>
                </form>
                <?php self::render_documentation_summary(); ?>
            <?php endif; ?>
        </div>
        <?php
    }

    private static function render_activity_row(string $index, array $league, array $labels, bool $is_archived = false): void
    {
        $name = (string) ($league['name'] ?? '');
        $code = (string) ($league['bt-code'] ?? $league['guid'] ?? '');
        $team_filter = (string) ($league['team_filter'] ?? '');
        ?>
        <tr class="btwp-activity-row">
            <td>
                <label class="screen-reader-text" for="btwp-activity-name-<?php echo esc_attr($index); ?>"><?php echo esc_html($labels['activity_name']); ?></label>
                <input class="regular-text btwp-activity-field" id="btwp-activity-name-<?php echo esc_attr($index); ?>" name="bt_leagues[<?php echo esc_attr($index); ?>][name]" type="text" value="<?php echo esc_attr($name); ?>" required>
            </td>
            <td>
                <label class="screen-reader-text" for="btwp-activity-code-<?php echo esc_attr($index); ?>"><?php echo esc_html($labels['bt_code']); ?></label>
                <input class="regular-text code btwp-activity-field" id="btwp-activity-code-<?php echo esc_attr($index); ?>" name="bt_leagues[<?php echo esc_attr($index); ?>][bt-code]" type="text" value="<?php echo esc_attr($code); ?>" required>
            </td>
            <td>
                <label class="screen-reader-text" for="btwp-activity-team-<?php echo esc_attr($index); ?>"><?php echo esc_html($labels['team_name']); ?></label>
                <input class="regular-text btwp-activity-field" id="btwp-activity-team-<?php echo esc_attr($index); ?>" name="bt_leagues[<?php echo esc_attr($index); ?>][team_filter]" type="text" value="<?php echo esc_attr($team_filter); ?>">
            </td>
            <td class="btwp-activity-actions">
                <div class="btwp-row-actions">
                    <?php if ($code !== '') : ?>
                        <?php if ($is_archived) : ?>
                            <span><?php echo esc_html($labels['archived']); ?></span>
                        <?php else : ?>
                            <a href="<?php echo esc_url(self::archive_activity_url($code)); ?>"><?php echo esc_html($labels['archive_action']); ?></a>
                        <?php endif; ?>
                    <?php endif; ?>
                    <button type="button" class="button-link-delete btwp-delete-activity"><?php echo esc_html($labels['delete_activity']); ?></button>
                </div>
            </td>
        </tr>
        <?php
    }

    private static function render_archived_activity_row(string $index, array $activity, array $labels): void
    {
        $code = (string) ($activity['bt-code'] ?? '');
        $name = (string) ($activity['name'] ?? '');
        ?>
        <tr class="btwp-archive-row">
            <td class="btwp-archive-name"><?php echo esc_html($name); ?></td>
            <td>
                <label class="screen-reader-text" for="btwp-archive-code-<?php echo esc_attr($index); ?>"><?php echo esc_html($labels['bt_code']); ?></label>
                <input class="regular-text code btwp-activity-field" id="btwp-archive-code-<?php echo esc_attr($index); ?>" name="bt_archived_activities[<?php echo esc_attr($index); ?>]" type="text" value="<?php echo esc_attr($code); ?>" required>
            </td>
            <td class="btwp-activity-actions">
                <button type="button" class="button-link-delete btwp-delete-archived-activity"><?php echo esc_html($labels['delete_activity']); ?></button>
            </td>
        </tr>
        <?php
    }

    private static function archive_activity_url(string $code): string
    {
        $url = add_query_arg([
            'action' => 'btwp_archive_activity',
            'bt_code' => $code,
        ], admin_url('admin-post.php'));

        return wp_nonce_url($url, 'btwp_archive_activity');
    }

    public static function plugin_action_links(array $links): array
    {
        $labels = self::admin_labels();
        $settings_url = admin_url('options-general.php?page=biljartteams');
        $documentation_url = admin_url('options-general.php?page=biljartteams&tab=documentation');

        array_unshift(
            $links,
            '<a href="' . esc_url($settings_url) . '">' . esc_html($labels['settings']) . '</a>',
            '<a href="' . esc_url($documentation_url) . '">' . esc_html($labels['documentation']) . '</a>'
        );

        return $links;
    }

    private static function render_tabs(string $active): void
    {
        $labels = self::admin_labels();
        $tabs = [
            'settings' => [
                'label' => $labels['settings'],
                'url' => admin_url('options-general.php?page=biljartteams'),
            ],
            'documentation' => [
                'label' => $labels['documentation'],
                'url' => admin_url('options-general.php?page=biljartteams&tab=documentation'),
            ],
        ];
        ?>
        <nav class="nav-tab-wrapper" aria-label="Biljartteams">
            <?php foreach ($tabs as $tab => $item) : ?>
                <a class="<?php echo esc_attr('nav-tab ' . ($active === $tab ? 'nav-tab-active' : '')); ?>" href="<?php echo esc_url($item['url']); ?>">
                    <?php echo esc_html($item['label']); ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <?php
    }

    private static function render_documentation_summary(): void
    {
        $labels = self::admin_labels();
        ?>
        <hr>
        <h2><?php echo esc_html($labels['documentation']); ?></h2>
        <p><?php echo esc_html($labels['summary']); ?></p>
        <pre><code>[biljartteams_nav]

[biljartteams name="Main Competition"]</code></pre>
        <p>
            <a class="button button-secondary" href="<?php echo esc_url(admin_url('options-general.php?page=biljartteams&tab=documentation')); ?>">
                <?php echo esc_html($labels['open_documentation']); ?>
            </a>
        </p>
        <?php
    }

    private static function render_documentation(): void
    {
        $doc = self::documentation_markdown();
        echo '<div class="btwp-admin-documentation">';
        echo wp_kses_post(self::markdown_to_html($doc));
        echo '</div>';
    }

    private static function documentation_markdown(): string
    {
        $language = self::documentation_language();
        $localized = BTWP_PLUGIN_DIR . "assets/txt/README-{$language}.md";
        $fallback = BTWP_PLUGIN_DIR . 'assets/txt/README-en.md';
        $legacy = BTWP_PLUGIN_DIR . 'assets/txt/README.md';

        foreach ([$localized, $fallback, $legacy] as $path) {
            if (is_readable($path)) {
                return (string) file_get_contents($path);
            }
        }

        return '# Biljartteams';
    }

    private static function documentation_language(): string
    {
        $locale = get_locale();
        $language = strtolower(substr((string) $locale, 0, 2));
        $supported = ['de', 'en', 'fr', 'nl'];

        return in_array($language, $supported, true) ? $language : 'en';
    }

    private static function admin_labels(): array
    {
        $labels = [
            'en' => [
                'settings' => 'Settings',
                'documentation' => 'Documentation',
                'activities' => 'Activities',
                'activities_description' => 'Add each competition or tournament that you want to show on this website.',
                'activity_name' => 'Name',
                'bt_code' => 'BT code',
                'team_name' => 'Team name (optional)',
                'actions' => 'Actions',
                'add_activity' => 'Add activity',
                'delete_activity' => 'Delete',
                'no_activities' => 'No activities have been added yet.',
                'archive' => 'Archive',
                'archive_description' => 'Archived activities are shown on the archive page. Their names are loaded from BiljartManager.',
                'archived_activity' => 'Activity',
                'archive_action' => 'Archive',
                'archived' => 'Archived',
                'add_archived_activity' => 'Add archived activity',
                'no_archived_activities' => 'No archived activities have been added yet.',
                'debug' => 'Debug',
                'debug_description' => 'Show technical API errors on the front end',
                'summary' => 'Use these shortcodes on a WordPress page after adding at least one activity above.',
                'open_documentation' => 'Open full documentation',
            ],
            'nl' => [
                'settings' => 'Instellingen',
                'documentation' => 'Documentatie',
                'activities' => 'Activiteiten',
                'activities_description' => 'Voeg elke competitie of elk toernooi toe dat u op deze website wilt tonen.',
                'activity_name' => 'Naam',
                'bt_code' => 'BT-code',
                'team_name' => 'Teamnaam (optioneel)',
                'actions' => 'Acties',
                'add_activity' => 'Activiteit toevoegen',
                'delete_activity' => 'Verwijderen',
                'no_activities' => 'Er zijn nog geen activiteiten toegevoegd.',
                'archive' => 'Archief',
                'archive_description' => 'Gearchiveerde activiteiten worden op de archiefpagina getoond. De namen worden uit BiljartManager geladen.',
                'archived_activity' => 'Activiteit',
                'archive_action' => 'Archiveer',
                'archived' => 'Gearchiveerd',
                'add_archived_activity' => 'Gearchiveerde activiteit toevoegen',
                'no_archived_activities' => 'Er zijn nog geen gearchiveerde activiteiten toegevoegd.',
                'debug' => 'Debug',
                'debug_description' => 'Technische API-fouten op de website tonen',
                'summary' => 'Gebruik deze shortcodes op een WordPress-pagina nadat u hierboven ten minste één activiteit hebt toegevoegd.',
                'open_documentation' => 'Volledige documentatie openen',
            ],
            'fr' => [
                'settings' => 'Réglages',
                'documentation' => 'Documentation',
                'activities' => 'Activités',
                'activities_description' => 'Ajoutez chaque compétition ou tournoi que vous souhaitez afficher sur ce site.',
                'activity_name' => 'Nom',
                'bt_code' => 'Code BT',
                'team_name' => "Nom de l'équipe (facultatif)",
                'actions' => 'Actions',
                'add_activity' => 'Ajouter une activité',
                'delete_activity' => 'Supprimer',
                'no_activities' => "Aucune activité n'a encore été ajoutée.",
                'archive' => 'Archives',
                'archive_description' => 'Les activités archivées sont affichées sur la page des archives. Leurs noms sont chargés depuis BiljartManager.',
                'archived_activity' => 'Activité',
                'archive_action' => 'Archiver',
                'archived' => 'Archivée',
                'add_archived_activity' => 'Ajouter une activité archivée',
                'no_archived_activities' => "Aucune activité archivée n'a encore été ajoutée.",
                'debug' => 'Débogage',
                'debug_description' => "Afficher les erreurs techniques de l'API sur le site public",
                'summary' => 'Utilisez ces shortcodes sur une page WordPress après avoir ajouté au moins une activité ci-dessus.',
                'open_documentation' => 'Ouvrir la documentation complète',
            ],
            'de' => [
                'settings' => 'Einstellungen',
                'documentation' => 'Dokumentation',
                'activities' => 'Aktivitäten',
                'activities_description' => 'Fügen Sie jeden Wettbewerb oder jedes Turnier hinzu, das Sie auf dieser Website anzeigen möchten.',
                'activity_name' => 'Name',
                'bt_code' => 'BT-Code',
                'team_name' => 'Teamname (optional)',
                'actions' => 'Aktionen',
                'add_activity' => 'Aktivität hinzufügen',
                'delete_activity' => 'Löschen',
                'no_activities' => 'Es wurden noch keine Aktivitäten hinzugefügt.',
                'archive' => 'Archiv',
                'archive_description' => 'Archivierte Aktivitäten werden auf der Archivseite angezeigt. Ihre Namen werden aus BiljartManager geladen.',
                'archived_activity' => 'Aktivität',
                'archive_action' => 'Archivieren',
                'archived' => 'Archiviert',
                'add_archived_activity' => 'Archivierte Aktivität hinzufügen',
                'no_archived_activities' => 'Es wurden noch keine archivierten Aktivitäten hinzugefügt.',
                'debug' => 'Debug',
                'debug_description' => 'Technische API-Fehler auf der Website anzeigen',
                'summary' => 'Verwenden Sie diese Shortcodes auf einer WordPress-Seite, nachdem Sie oben mindestens eine Aktivität hinzugefügt haben.',
                'open_documentation' => 'Vollständige Dokumentation öffnen',
            ],
        ];

        return $labels[self::documentation_language()] ?? $labels['en'];
    }

    private static function leagues_for_admin(array $leagues): array
    {
        return array_map(
            static fn (array $league): array => [
                'name' => (string) ($league['name'] ?? ''),
                'bt-code' => (string) ($league['guid'] ?? $league['bt-code'] ?? ''),
                'team_filter' => (string) ($league['team_filter'] ?? ''),
            ],
            $leagues
        );
    }

    private static function archived_for_admin(array $codes): array
    {
        $client = new BTWP_API_Client();
        $activities = [];

        foreach ($codes as $code) {
            $code = self::sanitize_activity_code((string) $code);
            if ($code === '') {
                continue;
            }

            $config = $client->fetch('config', ['id' => $code]);
            $name = '';
            if (!is_wp_error($config)) {
                $name = trim((string) ($config['league'] ?? '') . ' ' . (string) ($config['season'] ?? ''));
            }

            $activities[] = [
                'name' => $name !== '' ? $name : $code,
                'bt-code' => $code,
            ];
        }

        return $activities;
    }

    private static function markdown_to_html(string $markdown): string
    {
        $lines = preg_split('/\R/', $markdown) ?: [];
        $html = '';
        $paragraph = [];
        $in_code = false;
        $code = [];
        $list_type = null;

        $flush_paragraph = static function () use (&$html, &$paragraph): void {
            if ($paragraph === []) {
                return;
            }
            $html .= '<p>' . self::inline_markdown(implode(' ', $paragraph)) . '</p>';
            $paragraph = [];
        };
        $close_list = static function () use (&$html, &$list_type): void {
            if ($list_type === null) {
                return;
            }
            $html .= '</' . $list_type . '>';
            $list_type = null;
        };

        foreach ($lines as $line) {
            $trimmed = trim($line);

            if (str_starts_with($trimmed, '```')) {
                if ($in_code) {
                    $html .= '<pre><code>' . esc_html(implode("\n", $code)) . '</code></pre>';
                    $code = [];
                    $in_code = false;
                } else {
                    $flush_paragraph();
                    $close_list();
                    $in_code = true;
                }
                continue;
            }

            if ($in_code) {
                $code[] = $line;
                continue;
            }

            if ($trimmed === '') {
                $flush_paragraph();
                $close_list();
                continue;
            }

            if (preg_match('/^(#{1,3})\s+(.+)$/', $trimmed, $matches)) {
                $flush_paragraph();
                $close_list();
                $level = min(3, strlen($matches[1]) + 1);
                $html .= '<h' . $level . '>' . self::inline_markdown($matches[2]) . '</h' . $level . '>';
                continue;
            }

            if (preg_match('/^-\s+(.+)$/', $trimmed, $matches)) {
                $flush_paragraph();
                if ($list_type !== 'ul') {
                    $close_list();
                    $html .= '<ul class="ul-disc">';
                    $list_type = 'ul';
                }
                $html .= '<li>' . self::inline_markdown($matches[1]) . '</li>';
                continue;
            }

            if (preg_match('/^\d+\.\s+(.+)$/', $trimmed, $matches)) {
                $flush_paragraph();
                if ($list_type !== 'ol') {
                    $close_list();
                    $html .= '<ol>';
                    $list_type = 'ol';
                }
                $html .= '<li>' . self::inline_markdown($matches[1]) . '</li>';
                continue;
            }

            $close_list();
            $paragraph[] = $trimmed;
        }

        if ($in_code) {
            $html .= '<pre><code>' . esc_html(implode("\n", $code)) . '</code></pre>';
        }
        $flush_paragraph();
        $close_list();

        return $html;
    }

    private static function inline_markdown(string $text): string
    {
        $escaped = esc_html($text);
        $escaped = (string) preg_replace('/`([^`]+)`/', '<code>$1</code>', $escaped);
        return (string) preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $escaped);
    }

    public static function sanitize_boolean(mixed $value): bool
    {
        return (bool) $value;
    }

    public static function sanitize_leagues(mixed $value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : [];
        }

        if (!is_array($value)) {
            return [];
        }

        $leagues = [];
        foreach ($value as $league) {
            if (!is_array($league)) {
                continue;
            }

            $raw_code = (string) ($league['bt-code'] ?? $league['bt_code'] ?? $league['btcode'] ?? $league['guid'] ?? '');
            $guid = self::sanitize_activity_code($raw_code);
            if ($guid === '') {
                continue;
            }

            $leagues[] = [
                'name' => sanitize_text_field((string) ($league['name'] ?? '')),
                'guid' => $guid,
                'team_filter' => sanitize_text_field((string) ($league['team_filter'] ?? '')),
            ];
        }

        return $leagues;
    }

    public static function sanitize_archived_activities(mixed $value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : [];
        }

        if (!is_array($value)) {
            return [];
        }

        $codes = [];
        foreach ($value as $raw_code) {
            if (!is_scalar($raw_code)) {
                continue;
            }

            $code = self::sanitize_activity_code((string) $raw_code);
            if ($code !== '' && !in_array($code, $codes, true)) {
                $codes[] = $code;
            }
        }

        return $codes;
    }

    private static function sanitize_activity_code(string $value): string
    {
        return strtolower((string) preg_replace('/[^a-zA-Z0-9\$%\*\+\-\.\/:]/', '', $value));
    }
}
