<?php
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

final class BTWP_Shortcodes
{
    private const DEFAULT_TABLE = 'results';

    private const ENDPOINT_BY_TABLE = [
        'stats' => 'stats',
        'results' => 'results',
        'schedule' => 'schedule',
        'tables' => 'tables',
        'teamranking' => 'teamranking',
        'playerranking' => 'playerranking',
        'periods' => 'periods',
        'teams' => 'teams',
        'locations' => 'locations',
        'changes' => 'changes',
        'team' => 'team',
        'player' => 'player',
        'result' => 'result',
    ];

    public static function register(): void
    {
        add_shortcode('biljartteams', [self::class, 'table']);
        add_shortcode('biljartteams_nav', [self::class, 'navigation']);
        add_shortcode('biljartteams_archive', [self::class, 'archive']);
        add_action('wp_enqueue_scripts', [self::class, 'enqueue_assets']);
    }

    public static function enqueue_assets(): void
    {
        wp_register_style(
            'btwp',
            BTWP_PLUGIN_URL . 'assets/css/biljartteams.css',
            [],
            '0.1.1'
        );
        wp_register_script(
            'btwp-chartjs',
            BTWP_PLUGIN_URL . 'assets/js/chart.umd.min.js',
            [],
            '4.6.2',
            true
        );
        wp_register_script(
            'btwp-qrcode-styling',
            BTWP_PLUGIN_URL . 'assets/js/qr-code-styling.js',
            [],
            '1.5.0',
            true
        );
        wp_register_script(
            'btwp',
            BTWP_PLUGIN_URL . 'assets/js/biljartteams.js',
            ['btwp-chartjs', 'btwp-qrcode-styling'],
            '0.1.0',
            true
        );
    }

    public static function table(array|string $atts = []): string
    {
        wp_enqueue_style('btwp');
        wp_enqueue_script('btwp');

        $atts = shortcode_atts([
            'name' => '',
            'naam' => '',
            'nom' => '',
            'league' => '',
            'bt-code' => '',
            'bt_code' => '',
            'btcode' => '',
            'guid' => '',
            'table' => '',
            'tabel' => '',
            'tableau' => '',
            'tabelle' => '',
            'key' => '',
            'sleutel' => '',
            'cle' => '',
            'schluessel' => '',
            'team_filter' => '',
            'segment' => '',
        ], is_array($atts) ? $atts : [], 'biljartteams');

        $context = self::context($atts);
        if ($context['id'] === '') {
            return '';
        }

        $table = self::table_name(self::first_attribute($atts, ['table', 'tabel', 'tableau', 'tabelle']), $context['scope']);
        $endpoint = self::ENDPOINT_BY_TABLE[$table];
        $client = new BTWP_API_Client();
        $config = $client->fetch('config', ['id' => $context['id']]);
        if (is_wp_error($config)) {
            return self::error($config);
        }

        $data = $client->fetch($endpoint, self::endpoint_query($endpoint, $context));
        if (is_wp_error($data)) {
            return self::error($data);
        }

        return (new BTWP_Renderer())->render_table($table, $data, $config, self::link_query($context));
    }

    public static function navigation(array|string $atts = []): string
    {
        wp_enqueue_style('btwp');

        $atts = shortcode_atts([
            'name' => '',
            'naam' => '',
            'nom' => '',
            'league' => '',
            'bt-code' => '',
            'bt_code' => '',
            'btcode' => '',
            'guid' => '',
            'for' => '',
            'voor' => '',
            'pour' => '',
            'fuer' => '',
            'key' => '',
            'sleutel' => '',
            'cle' => '',
            'schluessel' => '',
            'team_filter' => '',
            'segment' => '',
        ], is_array($atts) ? $atts : [], 'biljartteams_nav');

        $target = self::first_attribute($atts, ['for', 'voor', 'pour', 'fuer']);
        $context = self::context($atts);
        if ($context['id'] === '') {
            $context = self::context(self::page_table_attributes($context['scope'], $target));
        }
        if ($context['id'] === '') {
            return '';
        }

        $client = new BTWP_API_Client();
        $config = $client->fetch('config', ['id' => $context['id']]);
        if (is_wp_error($config)) {
            return self::error($config);
        }

        return (new BTWP_Renderer())->render_navigation($config, self::link_query($context));
    }

    public static function archive(array|string $atts = []): string
    {
        wp_enqueue_style('btwp');
        wp_enqueue_script('btwp');

        $client = new BTWP_API_Client();
        $entries = [];
        foreach (BTWP_Options::get_archived_activities() as $code) {
            $config = $client->fetch('config', ['id' => $code]);
            if (is_wp_error($config)) {
                continue;
            }

            $name = self::archive_name($config);
            if ($name === '') {
                continue;
            }

            $token = self::archive_token($code);
            $entries[$token] = [
                'code' => $code,
                'config' => $config,
                'name' => $name,
            ];
        }

        $selected = self::archive_query_value();
        if ($selected !== '' && isset($entries[$selected])) {
            return self::render_archived_activity($entries[$selected], $selected, $client);
        }

        $items = [];
        foreach ($entries as $token => $entry) {
            $url = '?' . http_build_query(['bt_archive' => $token], '', '&', PHP_QUERY_RFC3986);
            $items[] = '<li class="btwp-archive-item"><a class="btwp-archive-link" href="'
                . esc_url($url) . '">' . esc_html($entry['name']) . '</a></li>';
        }

        return $items === [] ? '' : '<div class="btwp"><ul class="btwp-archive-list">' . implode('', $items) . '</ul></div>';
    }

    private static function render_archived_activity(array $entry, string $token, BTWP_API_Client $client): string
    {
        $context = self::context(['bt-code' => $entry['code']]);
        $table = self::table_name('', '');
        $endpoint = self::ENDPOINT_BY_TABLE[$table];
        $data = $client->fetch($endpoint, self::endpoint_query($endpoint, $context));
        if (is_wp_error($data)) {
            return self::error($data);
        }

        $query = self::link_query($context);
        $query['bt_archive'] = $token;
        $renderer = new BTWP_Renderer();

        return $renderer->render_navigation($entry['config'], $query)
            . $renderer->render_table($table, $data, $entry['config'], $query);
    }

    private static function archive_name(array $config): string
    {
        $league = is_string($config['league'] ?? null) ? trim($config['league']) : '';
        $season = is_string($config['season'] ?? null) ? trim($config['season']) : '';

        return trim($league . ' ' . $season);
    }

    private static function archive_token(string $code): string
    {
        return substr(hash('sha256', $code), 0, 16);
    }

    private static function archive_query_value(): string
    {
        $value = self::query_value('bt_archive');

        return preg_match('/^[a-f0-9]{16}$/D', $value) === 1 ? $value : '';
    }

    private static function context(array $atts): array
    {
        $league = self::first_attribute($atts, ['name', 'naam', 'nom', 'league']);
        $configured = $league !== '' ? BTWP_Options::find_league($league) : null;
        $guid = (string) (($atts['bt-code'] ?? '') ?: ($atts['bt_code'] ?? '') ?: ($atts['btcode'] ?? '') ?: ($atts['guid'] ?? '') ?: ($configured['guid'] ?? ''));
        $scope = self::scope($atts);
        if ($scope === '' && $league !== '' && count(self::page_table_attribute_sets()) > 1) {
            $scope = sanitize_key($league);
        }
        $team_filter = self::query_value('teamname', $scope);
        if ($team_filter === '') {
            $team_filter = (string) (($atts['team_filter'] ?? '') ?: ($configured['team_filter'] ?? ''));
        }

        return [
            'id' => self::sanitize_api_id($guid),
            'scope' => $scope,
            'teamname' => sanitize_text_field($team_filter),
            'tid' => self::query_api_id('tid', $scope),
            'pid' => self::query_api_id('pid', $scope),
            'mid' => self::sanitize_match_id(self::query_value('mid', $scope)),
            'round' => self::query_value('round', $scope) !== '' ? absint(self::query_value('round', $scope)) : null,
            'segment' => self::sanitize_segment(
                self::query_value('segment', $scope) ?: (string) ($atts['segment'] ?? '')
            ),
        ];
    }

    private static function scope(array $atts): string
    {
        $scope = self::first_attribute($atts, ['for', 'voor', 'pour', 'fuer', 'key', 'sleutel', 'cle', 'schluessel']);

        return sanitize_key($scope);
    }

    private static function first_attribute(array $atts, array $names): string
    {
        foreach ($names as $name) {
            $value = (string) ($atts[$name] ?? '');
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    private static function page_table_attributes(string $scope = '', string $league = ''): array
    {
        $attribute_sets = self::page_table_attribute_sets();
        if ($attribute_sets === []) {
            return [];
        }

        if ($scope === '') {
            return $attribute_sets[0];
        }

        foreach ($attribute_sets as $atts) {
            if (self::scope($atts) === $scope) {
                return $atts;
            }
        }

        if ($league !== '') {
            foreach ($attribute_sets as $atts) {
                if (self::first_attribute($atts, ['name', 'naam', 'nom', 'league']) === $league) {
                    return $atts;
                }
            }
        }

        return [];
    }

    private static function page_table_attribute_sets(): array
    {
        global $post;

        if (
            !is_object($post)
            || !isset($post->post_content)
            || !is_string($post->post_content)
            || !function_exists('get_shortcode_regex')
            || !function_exists('shortcode_parse_atts')
        ) {
            return [];
        }

        $pattern = get_shortcode_regex(['biljartteams']);
        if (!preg_match_all('/' . $pattern . '/s', $post->post_content, $matches, PREG_SET_ORDER)) {
            return [];
        }

        $attribute_sets = [];
        foreach ($matches as $match) {
            if (($match[2] ?? '') !== 'biljartteams') {
                continue;
            }

            $atts = shortcode_parse_atts($match[3] ?? '');
            if (!is_array($atts)) {
                continue;
            }

            $attribute_sets[] = $atts;
        }

        return $attribute_sets;
    }

    private static function endpoint_query(string $endpoint, array $context): array
    {
        $query = [
            'id' => $context['id'],
        ];

        foreach (['teamname', 'tid', 'pid', 'mid', 'round', 'segment'] as $key) {
            if (!empty($context[$key])) {
                $query[$key] = $context[$key];
            }
        }

        if ($endpoint === 'tables') {
            return ['id' => $context['id']];
        }

        if ($endpoint === 'team') {
            unset($query['pid'], $query['mid']);
        } elseif ($endpoint === 'player') {
            unset($query['tid'], $query['mid']);
        } elseif ($endpoint === 'result') {
            unset($query['tid'], $query['pid'], $query['teamname'], $query['round'], $query['segment']);
        } elseif ($endpoint === 'teamranking') {
            unset($query['tid'], $query['pid'], $query['mid'], $query['teamname']);
        } elseif (!in_array($endpoint, ['schedule', 'results', 'teamranking'], true)) {
            unset($query['tid'], $query['pid'], $query['mid'], $query['round'], $query['segment']);
        }

        return $query;
    }

    private static function link_query(array $context): array
    {
        $query = [
            '__btwp_scope' => $context['scope'],
            '__btwp_league_id' => $context['id'],
        ];
        if ($context['teamname'] !== '') {
            $query[self::query_key('teamname', $context['scope'])] = $context['teamname'];
        }
        if ($context['segment'] !== '') {
            $query[self::query_key('segment', $context['scope'])] = $context['segment'];
        }

        return $query;
    }

    private static function table_name(string $default, string $scope): string
    {
        $requested = sanitize_key(self::query_value('table', $scope));
        $table = $requested !== '' ? $requested : sanitize_key($default);

        return isset(self::ENDPOINT_BY_TABLE[$table]) ? $table : self::DEFAULT_TABLE;
    }

    private static function query_value(string $key, string $scope = ''): string
    {
        // Public, read-only navigation parameters do not require a nonce.
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        foreach (self::query_keys($key, $scope) as $query_key) {
            if (isset($_GET[$query_key]) && !is_array($_GET[$query_key])) {
                return sanitize_text_field(wp_unslash((string) $_GET[$query_key]));
            }
        }
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        return '';
    }

    private static function query_api_id(string $key, string $scope): string
    {
        $raw = self::raw_query_value($key, $scope);
        if ($raw !== '') {
            return self::sanitize_api_id(self::decode_api_id_query_value($raw));
        }

        return self::sanitize_api_id(str_replace(' ', '+', self::query_value($key, $scope)));
    }

    private static function query_key(string $key, string $scope): string
    {
        if ($scope === '') {
            return $key;
        }

        if (in_array($key, ['table', 'tabel', 'tableau', 'tabelle'], true)) {
            return "{$scope}_{$key}";
        }

        return "bt_{$scope}_{$key}";
    }

    private static function query_keys(string $key, string $scope): array
    {
        $keys = [self::query_key($key, $scope)];

        if ($key === 'table') {
            foreach (['tabel', 'tableau', 'tabelle', 'bt_table'] as $alias) {
                $keys[] = self::query_key($alias, $scope);
            }

            if ($scope !== '') {
                $keys[] = "bt_{$scope}_table";
            }
        }

        return array_values(array_unique($keys));
    }

    private static function raw_query_value(string $key, string $scope): string
    {
        $request_uri = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI'])
            ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI']))
            : '';
        $query = (string) wp_parse_url($request_uri, PHP_URL_QUERY);
        if ($query === '') {
            return '';
        }

        foreach (self::query_keys($key, $scope) as $query_key) {
            foreach (explode('&', $query) as $part) {
                [$name, $value] = array_pad(explode('=', $part, 2), 2, '');
                if (rawurldecode($name) === $query_key) {
                    return $value;
                }
            }
        }

        return '';
    }

    private static function decode_api_id_query_value(string $value): string
    {
        $value = str_replace('+', '%2B', $value);

        return (string) preg_replace_callback(
            '/%([0-9A-Fa-f]{2})/',
            static function (array $matches): string {
                $char = chr(hexdec($matches[1]));
                return preg_match('/[A-Za-z0-9\$%\*\+\-\.\/:]/', $char) === 1 ? $char : $matches[0];
            },
            $value
        );
    }

    private static function sanitize_api_id(string $value): string
    {
        return strtolower((string) preg_replace('/[^a-zA-Z0-9\$%\*\+\-\.\/:]/', '', $value));
    }

    private static function sanitize_match_id(string $value): string
    {
        return strtolower((string) preg_replace('/[^a-zA-Z0-9\-_\/]/', '', $value));
    }

    private static function sanitize_segment(string $value): string
    {
        $value = strtolower(trim($value));
        if (in_array($value, ['all', 'main', 'playoffs'], true)) {
            return $value;
        }
        if (preg_match('/^(poule|preround)_([1-8])$/D', $value) === 1) {
            return $value;
        }

        return '';
    }

    private static function error(WP_Error $error): string
    {
        if (!BTWP_Options::is_debug()) {
            return '';
        }

        return '<pre class="btwp-error">' . esc_html($error->get_error_message()) . '</pre>';
    }
}
