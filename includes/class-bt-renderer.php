<?php
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

final class BTWP_Renderer
{
    private const TABLES = [
        'stats',
        'results',
        'schedule',
        'tables',
        'teamranking',
        'playerranking',
        'periods',
        'teams',
        'locations',
        'changes',
    ];

    public function render_table(string $table, array $data, array $config, array $query): string
    {
        $title = $this->title($config, $table);
        $data['__btwp_available_segments'] = is_array($config['segments'] ?? null) ? $config['segments'] : [];

        $content = match ($table) {
            'stats' => $this->render_stats($data, $query),
            'teamranking' => $this->render_teamranking($data, $query),
            'playerranking' => $this->render_playerranking($data, $query),
            'results' => $this->render_results($data, $query),
            'schedule' => $this->render_schedule($data, $query),
            'tables' => $this->render_tables($data),
            'teams' => $this->render_teams($data, $query),
            'locations' => $this->render_locations($data),
            'changes' => $this->render_changes($data, $query),
            'periods' => $this->render_periods($data, $query),
            'team' => $this->render_team($data, $query),
            'player' => $this->render_player($data, $query),
            'result' => $this->render_result($data, $query),
            default => '',
        };

        if ($content === '') {
            return '';
        }

        return '<div class="btwp btwp-' . esc_attr($table) . '">'
            . '<h2 class="btwp-title">' . esc_html($title) . '</h2>'
            . $content
            . '</div>';
    }

    public function render_navigation(array $config, array $query): string
    {
        $titles = $config['titles'] ?? [];
        if (!is_array($titles)) {
            return '';
        }

        $items = [];
        foreach (self::TABLES as $table) {
            $title = $titles[$table] ?? '';
            if (!is_string($title) || $title === '') {
                continue;
            }

            $url = $this->query_url($this->scoped_query($query, ['table' => $table]));
            $items[] = '<li class="btwp-nav-item"><a class="btwp-nav-link" href="' . esc_url($url) . '">' . esc_html($title) . '</a></li>';
        }

        if ($items === []) {
            return '';
        }

        return '<nav class="btwp-nav"><ul class="btwp-nav-list">' . implode('', $items) . '</ul></nav>';
    }

    private function render_stats(array $data, array $query): string
    {
        $stats = $data['stats'] ?? null;
        $txt = $data['translations'] ?? [];

        if (!is_array($stats)) {
            return '';
        }

        if (($stats['wwwenabled'] ?? true) === false) {
            return '<p class="btwp-message">' . esc_html($this->translation($txt, 'nostats')) . '</p>';
        }

        $rows = [];
        $this->add_stat_row($rows, $txt, 'nametitle', $stats['league'] ?? null);

        if (($stats['leaguetype'] ?? '') === 'league') {
            $this->add_stat_row($rows, $txt, 'seasontitle', $stats['season'] ?? null);
        } else {
            $this->add_stat_row($rows, $txt, 'datetitle', $stats['firstdate'] ?? null);
        }

        $this->add_stat_row($rows, $txt, 'statustitle', $stats['status'] ?? null);
        $this->add_stat_row($rows, $txt, 'authtitle', $stats['authority'] ?? null);
        $this->add_stat_row($rows, $txt, 'orgtitle', $stats['organizer'] ?? null);
        $this->add_stat_row($rows, $txt, 'divtitle', $stats['klasse'] ?? null);
        $this->add_stat_row($rows, $txt, 'grouptitle', $stats['poule'] ?? null);
        $this->add_stat_row($rows, $txt, 'mpstitle', $stats['mpointsystem'] ?? null);
        $this->add_stat_row($rows, $txt, 'gpstitle', $stats['pointsystem'] ?? null);
        $this->add_stat_row($rows, $txt, 'numcontestants', $stats['numteams'] ?? null);
        $this->add_stat_row($rows, $txt, 'numrounds', $stats['numrounds'] ?? null);

        if (($stats['contestanttype'] ?? '') === 'team') {
            $this->add_stat_row($rows, $txt, 'numgames', $stats['numgames'] ?? null);
        }

        if ((int) ($stats['numsets'] ?? 1) > 1) {
            $this->add_stat_row($rows, $txt, 'numsets', $stats['numsets'] ?? null);
        }

        $this->add_stat_row($rows, $txt, 'gamevariants', $stats['kinds'] ?? null);
        $this->add_stat_row($rows, $txt, 'periods', $stats['periods'] ?? null);
        $this->add_stat_row($rows, $txt, 'created', $stats['created'] ?? null);

        return $this->stats_qr_codes($stats, $txt, $query) . $this->table([], $rows, 'btwp-stats-table', '', 'btwp-leaguestat');
    }

    private function stats_qr_codes(array $stats, array $txt, array $query): string
    {
        $league_id = (string) ($query['__btwp_league_id'] ?? '');
        if ($league_id === '') {
            return '';
        }

        $league_name = (string) ($stats['league'] ?? '');
        $league_suffix = ($stats['leaguetype'] ?? '') === 'league'
            ? (string) ($stats['season'] ?? '')
            : (string) ($stats['firstdate'] ?? '');
        $encoded_name = rawurlencode(trim($league_name . ' ' . $league_suffix));
        $encoded_id = rawurlencode($league_id);
        $bc_url = 'https://leagues.biljartmanager.nl/bc.php?id=' . $encoded_id;
        $bt_url = 'https://leagues.biljartmanager.nl/bt.php?id=' . $encoded_id . '&name=' . $encoded_name;
        $asset_url = defined('BTWP_PLUGIN_URL') ? BTWP_PLUGIN_URL . 'assets/img/' : '';
        $playerlist = $this->translation($txt, 'playerlist');

        return '<div class="btwp-qrplayerlists">'
            . $this->stats_qr_code(
                $bt_url,
                'Biljartteller ' . $playerlist,
                $bt_url,
                $bt_url,
                $asset_url . 'btlogo.png'
            )
            . $this->stats_regular_link('Biljartcomputer ' . $playerlist, $bc_url)
            . '</div>';
    }

    private function stats_qr_code(string $heading_url, string $heading, string $link_url, string $qr_data, string $image_url): string
    {
        return '<div class="btwp-qrplayerlist">'
            . '<h2><a href="' . esc_url($heading_url) . '">' . esc_html($heading) . '</a></h2>'
            . '<a href="' . esc_url($link_url) . '">'
            . '<div class="btwp-qr" data-btwp-qr-data="' . esc_attr($qr_data) . '" data-btwp-qr-image="' . esc_attr($image_url) . '"></div>'
            . '</a></div>';
    }

    private function stats_regular_link(string $label, string $url): string
    {
        return '<div class="btwp-qrplayerlist">'
            . '<h2><a href="' . esc_url($url) . '">' . esc_html($label) . '</a></h2>'
            . '</div>';
    }

    private function biljartteller_logo(): string
    {
        if (!defined('BTWP_PLUGIN_URL')) {
            return '';
        }

        return '<div class="btwp-logocontainer">'
            . '<a href="https://www.biljartteller.nl">'
            . '<img class="btwp-logo" width="35%" src="' . esc_url(BTWP_PLUGIN_URL . 'assets/img/biljartteller.svg') . '" alt="Biljartteller logo">'
            . '</a></div>';
    }

    private function render_teamranking(array $data, array $query): string
    {
        $segmented = $this->render_segmented($data, $query, 'render_teamranking');
        if ($segmented !== null) return $segmented;
        $stats = $data['stats'] ?? [];
        $txt = $data['translations'] ?? [];
        $is_player = (bool) ($data['isplayer'] ?? false);

        if (!is_array($stats) || $stats === []) {
            return '<p class="btwp-message">' . esc_html($this->translation($txt, 'nomatches')) . '</p>';
        }

        $first = $stats[0][1] ?? [];
        $round = is_array($first) ? (string) ($first['roundstr'] ?? '') : '';
        $headers = [
            $this->translation($txt, 'rank'),
            $this->translation($txt, 'entity'),
            $this->translation($txt, 'games'),
            $this->translation($txt, 'points'),
        ];

        $rows = [];
        foreach ($stats as $index => $tuple) {
            $team = is_array($tuple) ? ($tuple[1] ?? []) : [];
            if (!is_array($team)) {
                continue;
            }

            $name = (string) ($team['name'] ?? '');
            $id = (string) ($team['id'] ?? ($tuple[0] ?? ''));
            $rows[] = [
                (string) ($index + 1),
                $this->entity_link('team', $id, $name, $query),
                (string) ($team['matches'] ?? 0),
                (string) ($team['points'] ?? 0) . (((float) ($team['penalty'] ?? 0)) > 0 ? ' *' : ''),
            ];
        }

        $caption = trim($this->translation($txt, 'ranking') . ' ' . $round);
        $header_classes = [
            'btwp-rank',
            $is_player ? 'btwp-player-name' : 'btwp-team-name',
            'btwp-games',
            'btwp-points',
        ];
        return $this->table($headers, $rows, 'btwp-teamranking-table', $caption, 'btwp-team', $header_classes);
    }

    private function render_playerranking(array $data, array $query): string
    {
        $stats = $data['stats'] ?? [];
        $txt = $data['translations'] ?? [];
        $show_tmoy = (bool) ($data['playerrankingshowtmoy'] ?? false);

        if (!is_array($stats) || $stats === []) {
            return '<p class="btwp-message">' . esc_html($this->translation($txt, 'nogames')) . '</p>';
        }

        $round = (string) ($stats[0]['roundstr'] ?? '');
        $headers = [
            $this->translation($txt, 'rank'),
            $this->translation($txt, 'name'),
            $this->translation($txt, 'teamsofplayer'),
            $this->translation($txt, 'games'),
            $this->translation($txt, 'points'),
            $this->translation($txt, 'avgmoy'),
        ];

        $rows = [];
        foreach ($stats as $index => $player) {
            if (!is_array($player)) {
                continue;
            }

            $player_stats = is_array($player['stats'] ?? null) ? $player['stats'] : [];
            $teams = [];
            foreach (($player['playingInTeams'] ?? []) as $team) {
                if (is_array($team)) {
                    $teams[] = $this->entity_link('team', (string) ($team['id'] ?? ''), (string) ($team['name'] ?? ''), $query);
                }
            }

            $moy = $show_tmoy ? ($player_stats['tmoy'] ?? '') : ($player_stats['moy'] ?? '');
            $rows[] = [
                (string) ($index + 1),
                $this->entity_link('player', (string) ($player['id'] ?? ''), (string) ($player['name'] ?? ''), $query),
                implode(', ', $teams),
                (string) ($player_stats['games'] ?? 0),
                (string) ($player_stats['avgpoints'] ?? ''),
                (string) $moy,
            ];
        }

        $caption = trim($this->translation($txt, 'ranking') . ' ' . $round);
        return $this->scrollable_table($this->table(
            $headers,
            $rows,
            'btwp-playerranking-table',
            $caption,
            'btwp-player',
            ['btwp-rank', 'btwp-player-name', 'btwp-teams-of-player', 'btwp-games', 'btwp-points', 'btwp-moy']
        ));
    }

    private function render_results(array $data, array $query): string
    {
        $segmented = $this->render_segmented($data, $query, 'render_results');
        if ($segmented !== null) return $segmented;
        $groups = $data['results'] ?? [];
        $txt = $data['translations'] ?? [];
        $ignore_schedule = (bool) ($data['ignoreschedule'] ?? false);

        if (!is_array($groups) || $groups === []) {
            return '<p class="btwp-message">' . esc_html($this->translation($txt, 'noresults')) . '</p>';
        }

        $html = '';
        foreach ($groups as $group) {
            $matches = is_array($group) ? ($group[1] ?? []) : [];
            if (!is_array($matches) || $matches === []) {
                continue;
            }

            $first = is_array($matches[0] ?? null) ? $matches[0] : [];
            $round = (string) ($first['roundstr'] ?? '');
            $date = (string) ($first['datestr'] ?? '');
            $caption = $ignore_schedule ? $date : trim($this->translation($txt, 'round') . ' ' . $round . ': ' . $date);
            $rows = [];

            foreach ($matches as $match) {
                if (!is_array($match)) {
                    continue;
                }

                $points = is_array($match['points'] ?? null) ? $match['points'] : [];
                $score = $points !== [] ? (($points[0] ?? '') . ' - ' . ($points[1] ?? '')) : '';
                $rows[] = [
                    $ignore_schedule ? $match['roundstr'] : (string) ($match['refstr'] ?? ''),
                    esc_html((string) (($match['teamnames'] ?? [])[0] ?? '')),
                    $this->result_link((string) ($match['id'] ?? ''), $score, $query) . $this->match_comment_note($match),
                    esc_html((string) (($match['teamnames'] ?? [])[1] ?? '')),
                ];
            }

            $html .= $this->table([], $rows, 'btwp-results-table', $caption, 'btwp-matchresult');
        }

        return $html;
    }

    private function render_schedule(array $data, array $query): string
    {
        $segmented = $this->render_segmented($data, $query, 'render_schedule');
        if ($segmented !== null) return $segmented;
        $groups = $data['schedule'] ?? [];
        $txt = $data['translations'] ?? [];
        $is_player = (bool) ($data['isplayer'] ?? false);

        if (!is_array($groups) || $groups === []) {
            return '<p class="btwp-message">' . esc_html($this->translation($txt, 'nomatches')) . '</p>';
        }

        $html = '';
        foreach ($groups as $group) {
            $matches = is_array($group) ? ($group[1] ?? []) : [];
            if (!is_array($matches) || $matches === []) {
                continue;
            }

            $playable = array_values(array_filter($matches, static function (mixed $match): bool {
                return is_array($match)
                    && (string) (($match['teamnames'] ?? [])[0] ?? '') !== ''
                    && (string) (($match['teamnames'] ?? [])[1] ?? '') !== '';
            }));

            if ($playable === []) {
                continue;
            }

            $first = $playable[0];
            $caption = trim($this->translation($txt, 'round') . ' ' . (string) ($first['roundstr'] ?? '') . ': ' . (string) ($first['datestr'] ?? ''));
            $rows = [];
            $comments = [];

            foreach ($matches as $match) {
                if (!is_array($match)) {
                    continue;
                }

                $team_ids = is_array($match['teamids'] ?? null) ? $match['teamids'] : [];
                $team_names = is_array($match['teamnames'] ?? null) ? $match['teamnames'] : [];
                $marker = '';
                if (is_string($match['comment'] ?? null) && $match['comment'] !== '') {
                    $number = esc_html($this->footnote_marker(count($comments) + 1));
                    $marker = '<sup class="btwp-comment-marker">' . $number . '</sup>';
                    $comments[] = '<div><sup>' . $number . '</sup> ' . nl2br(esc_html($match['comment'])) . '</div>';
                }
                $rows[] = [
                    (string) ($match['refstr'] ?? ''),
                    $this->entity_link($is_player ? 'player' : 'team', (string) ($team_ids[0] ?? ''), (string) ($team_names[0] ?? ''), $query),
                    $this->translation($txt, 'vs') . $marker,
                    $this->entity_link($is_player ? 'player' : 'team', (string) ($team_ids[1] ?? ''), (string) ($team_names[1] ?? ''), $query),
                ];
            }

            $html .= $this->table([], $rows, 'btwp-schedule-table', $caption, 'btwp-matchentry');
            if ($comments !== []) {
                $html .= '<div class="btwp-match-comments">' . implode('', $comments) . '</div>';
            }
        }

        return $html !== '' ? $html : '<p class="btwp-message">' . esc_html($this->translation($txt, 'nomatches')) . '</p>';
    }

    private function footnote_marker(int $sequence): string
    {
        return (string) $sequence;
    }

    private function match_comment_note(array $match): string
    {
        if (!is_string($match['comment'] ?? null) || $match['comment'] === '') return '';
        return '<details class="btwp-match-note"><summary aria-label="Opmerking">&#x1F4D3;</summary>'
            . '<span class="btwp-match-note-text">' . nl2br(esc_html($match['comment'])) . '</span></details>';
    }

    private function render_tables(array $data): string
    {
        $txt = $data['translations'] ?? [];
        $html = '';
        if (!empty($txt['message'])) {
            $html .= '<p class="btwp-message">' . esc_html($txt['message']) . '</p>';
        }
        foreach ($data['days'] ?? [] as $day) {
            $html .= '<div class="btwp-allocation-scroll"><table class="btwp-table btwp-allocation-table"><caption>'
                . esc_html($day['date']) . ' · ' . esc_html($day['timezone']);
            if ($day['overflowDate'] !== null) {
                $html .= ' · ' . esc_html($this->translation($txt, 'overflowday')) . ' ' . esc_html($day['overflowDate']);
            }
            $html .= '</caption><thead><tr><th scope="col">' . esc_html($this->translation($txt, 'time')) . '</th>';
            foreach ($day['headers'] as $header) {
                $html .= '<th scope="col">' . esc_html($header) . '</th>';
            }
            $html .= '</tr></thead><tbody>';
            foreach ($day['rows'] as $row) {
                $html .= '<tr><th scope="row">' . esc_html($row['label']) . '</th>';
                foreach ($row['cells'] as $cell) {
                    $html .= '<td class="' . esc_attr($cell['class']) . '" colspan="' . max(1, (int) $cell['colspan'])
                        . '" rowspan="' . max(1, (int) $cell['rowspan']) . '">';
                    if ($cell['isBreak']) {
                        $html .= '<div>' . esc_html($this->translation($txt, 'break')) . '</div>';
                    } elseif ($cell['isFree']) {
                        $html .= '<div>' . esc_html($this->translation($txt, 'free')) . '</div>';
                    }
                    foreach ($cell['lines'] as $line) {
                        $html .= '<div>' . esc_html($line) . '</div>';
                    }
                    $html .= '</td>';
                }
                $html .= '</tr>';
            }
            $html .= '</tbody></table></div>';
        }
        return $html;
    }

    private function render_teams(array $data, array $query): string
    {
        $teams = $data['teams'] ?? [];
        $players = $data['players'] ?? [];
        $kinds = is_array($data['ukinds'] ?? null) ? $data['ukinds'] : [];
        $kind_labels = is_array($data['ukindstrs'] ?? null) ? $data['ukindstrs'] : [];
        $txt = $data['translations'] ?? [];
        $is_player = (bool) ($data['isplayer'] ?? false);

        if (!is_array($teams) || $teams === []) {
            return '<p class="btwp-message">' . esc_html($this->translation($txt, 'noteams')) . '</p>';
        }

        $headers = [$this->translation($txt, 'name')];
        $header_classes = ['btwp-player-name'];
        foreach ($kinds as $index => $kind) {
            $suffix = isset($kind_labels[$index]) ? ' ' . (string) $kind_labels[$index] : '';
            $headers[] = $this->translation($txt, 'moy') . $suffix;
            $headers[] = $this->translation($txt, 'tmc') . $suffix;
            $header_classes[] = 'btwp-moy';
            $header_classes[] = 'btwp-tmc';
        }

        if ($is_player) {
            $round = (string) ($teams[0]['roundstr'] ?? '');
            return $this->table(
                $headers,
                $this->player_rows(is_array($players) ? $players : [], $kinds, $query, false),
                'btwp-players-table',
                trim($this->translation($txt, 'round') . ' ' . $round),
                'btwp-player',
                $header_classes
            );
        }

        $html = '';
        foreach ($teams as $team) {
            if (!is_array($team)) {
                continue;
            }

            $playing_ids = array_map(static fn (array $player): string => (string) ($player['id'] ?? ''), array_filter($team['playing'] ?? [], 'is_array'));
            $team_players = array_values(array_filter($team['players'] ?? [], static function (mixed $player) use ($playing_ids): bool {
                return is_array($player) && in_array((string) ($player['id'] ?? ''), $playing_ids, true);
            }));

            $caption = $this->entity_link('team', (string) ($team['id'] ?? ''), (string) ($team['name'] ?? ''), $query)
                . ' <span class="btwp-caption-meta">'
                . esc_html(trim($this->translation($txt, 'round') . ' ' . (string) ($team['roundstr'] ?? '')))
                . '</span>';

            $html .= $this->table($headers, $this->player_rows($team_players, $kinds, $query, true), 'btwp-teams-table', $caption, 'btwp-player', $header_classes);
        }

        return $html;
    }

    private function render_changes(array $data, array $query): string
    {
        $changes = $data['changes'] ?? [];
        $txt = $data['translations'] ?? [];
        $is_player = (bool) ($data['isplayer'] ?? false);

        if (!is_array($changes) || $changes === []) {
            return '<p class="btwp-message">' . esc_html($this->translation($txt, 'nochanges')) . '</p>';
        }

        $headers = [$this->translation($txt, 'round')];
        $header_classes = ['btwp-round'];
        if (!$is_player) {
            $headers[] = $this->translation($txt, 'team');
            $header_classes[] = 'btwp-team-name';
        }
        $headers[] = $this->translation($txt, 'name');
        $headers[] = $this->translation($txt, 'olddist');
        $headers[] = $this->translation($txt, 'newdist');
        $header_classes[] = 'btwp-player-name';
        $header_classes[] = 'btwp-tmc-old';
        $header_classes[] = 'btwp-tmc-new';

        $rows = [];
        foreach ($changes as $group) {
            $team_map = is_array($group) ? ($group[1] ?? []) : [];
            if (!is_array($team_map)) {
                continue;
            }

            foreach ($team_map as $team_changes) {
                if (!is_array($team_changes)) {
                    continue;
                }

                foreach ($team_changes as $change) {
                    if (!is_array($change) || ((float) ($change['new'] ?? 0)) <= 0) {
                        continue;
                    }

                    $row = [(string) ($change['roundstr'] ?? '')];
                    if (!$is_player) {
                        $row[] = $this->entity_link('team', (string) ($change['teamid'] ?? ''), (string) ($change['teamname'] ?? ''), $query);
                    }
                    $row[] = $this->entity_link('player', (string) ($change['id'] ?? ''), (string) ($change['name'] ?? ''), $query);
                    $row[] = (string) ($change['old'] ?? '');
                    $row[] = (string) ($change['new'] ?? '');
                    $rows[] = $row;
                }
            }
        }

        return $this->table($headers, $rows, 'btwp-changes-table', '', 'btwp-tmcchange', $header_classes);
    }

    private function render_locations(array $data): string
    {
        $locations = $data['locations'] ?? [];
        $txt = $data['translations'] ?? [];

        if (!is_array($locations) || $locations === []) {
            return '<p class="btwp-message">' . esc_html($this->translation($txt, 'nolocations')) . '</p>';
        }

        $headers = [
            $this->translation($txt, 'name'),
            $this->translation($txt, 'address'),
            $this->translation($txt, 'ntables'),
        ];
        $rows = [];

        foreach ($locations as $location) {
            if (!is_array($location)) {
                continue;
            }

            $rows[] = [
                (string) ($location['name'] ?? ''),
                (string) ($location['address'] ?? ''),
                (string) ($location['tables'] ?? 0),
            ];
        }

        return $this->table(
            $headers,
            $rows,
            'btwp-locations-table',
            '',
            'btwp-location',
            ['btwp-name', 'btwp-address', 'btwp-ntables']
        );
    }

    private function render_periods(array $data, array $query): string
    {
        $periods = $data['periods'] ?? [];
        $plens = is_array($data['periodlenghts'] ?? null)
            ? array_map('intval', $data['periodlenghts'])
            : [];
        $champions = is_array($data['champions'] ?? null) ? $data['champions'] : [];
        $txt = $data['translations'] ?? [];
        $is_player = (bool) ($data['isplayer'] ?? false);

        if (!is_array($periods) || $periods === []) {
            return '<p class="btwp-message">' . esc_html($this->translation($txt, 'noperiods')) . '</p>';
        }

        $headers = [
            $this->translation($txt, 'index'),
            $this->translation($txt, 'entity'),
            $this->translation($txt, 'matches'),
            $this->translation($txt, 'points'),
            $this->translation($txt, 'percentage'),
        ];

        $html = '<p>' . esc_html(trim(
            $this->translation($txt, 'periodduration') . ' '
            . implode(', ', $plens) . ' '
            . $this->translation($txt, 'periodentity')
        )) . '</p>';

        foreach ($champions as $index => $champion) {
            if (!is_array($champion)) {
                continue;
            }

            $ordinal = is_array($txt['ordinals'] ?? null) ? (string) ($txt['ordinals'][$index] ?? '') : '';
            $period_index = (string) ($index + 1);
            $html .= '<p class="btwp-period-champion">'
                . esc_html($period_index)
                . '<sup>' . esc_html($ordinal) . '</sup> '
                . esc_html($this->translation($txt, 'champion'))
                . ': '
                . esc_html((string) ($champion['name'] ?? ''))
                . '</p>';
        }

        foreach ($periods as $period_index => $period_stats) {
            if (!is_array($period_stats)) {
                continue;
            }
            $plength = $plens[$period_index] ?? 0;

            $rows = [];
            foreach ($period_stats as $index => $team) {
                if (!is_array($team)) {
                    continue;
                }

                $stats = is_array($team['stats'] ?? null) ? ($team['stats'][$period_index] ?? []) : [];
                if (!is_array($stats)) {
                    $stats = [];
                }

                $entity_id = $is_player ? (string) (($team['playing'][0] ?? [])['id'] ?? '') : (string) ($team['id'] ?? '');
                $rows[] = [
                    (string) ($index + 1),
                    $this->entity_link($is_player ? 'player' : 'team', $entity_id, (string) ($team['name'] ?? ''), $query),
                    (string) ($stats['nummatches'] ?? ''),
                    (string) ($stats['numpoints'] ?? ''),
                    (string) ($stats['percent'] ?? ''),
                ];
            }

            $caption = trim($this->translation($txt, 'ranking') . ' ' . (string) ($period_index + 1));
            $caption .= " ({$plength} " . $this->translation($txt, 'periodentity') . ")";
            $html .= $this->table(
                $headers,
                $rows,
                'btwp-periods-table',
                esc_html($caption),
                'btwp-team',
                [
                    'btwp-index',
                    $is_player ? 'btwp-player-name' : 'btwp-team-name',
                    'btwp-matches',
                    'btwp-points',
                    'btwp-percentage',
                ]
            );
        }

        return $html;
    }

    private function render_team(array $data, array $query): string
    {
        $team = $data['team'] ?? null;
        $txt = $data['translations'] ?? [];

        if (!is_array($team) || (string) ($team['id'] ?? '') === '') {
            return '<p class="btwp-message">' . esc_html($this->translation($txt, 'noteam')) . '</p>';
        }

        $players = $this->linked_people($team['playing'] ?? [], $query);
        $nonplayers = $this->linked_people($team['nonplaying'] ?? [], $query);
        $captains = $this->linked_people($team['captain'] ?? [], $query);

        $rows = [
            [$this->translation($txt, 'clubtitle'), (string) ($team['club'] ?? '')],
            [$this->translation($txt, 'playerstitle'), implode(', ', $players)],
            [$this->translation($txt, 'npplayerstitle'), $nonplayers === [] ? '' : implode(', ', $nonplayers)],
            [$this->translation($txt, 'captain1title'), $captains[0] ?? ''],
            [$this->translation($txt, 'captain2title'), $captains[1] ?? ''],
            [$this->translation($txt, 'penaltiestitle'), $this->team_penalties($team['penalties'] ?? [], $txt)],
            [$this->translation($txt, 'nummatchestitle'), (string) ($team['matchesdone'] ?? '')],
            [$this->translation($txt, 'matcheslefttitle'), (string) ($team['nummatches'] ?? '')],
        ];

        $caption = esc_html((string) ($team['name'] ?? ''))
            . ' <span class="btwp-caption-meta">'
            . esc_html(trim($this->translation($txt, 'penaltyround') . ' ' . (string) ($team['roundstr'] ?? '')))
            . '</span>';
        $html = $this->table([], $rows, 'btwp-team-overview-table', $caption, 'btwp-teamstat');

        $matches = is_array($team['matches'] ?? null) ? $team['matches'] : [];
        if ($matches !== []) {
            $match_rows = [];
            foreach ($matches as $match) {
                if (!is_array($match)) {
                    continue;
                }

                $team_ids = is_array($match['teamids'] ?? null) ? $match['teamids'] : [];
                $team_names = is_array($match['teamnames'] ?? null) ? $match['teamnames'] : [];
                $points = is_array($match['points'] ?? null) ? $match['points'] : [];
                $score = $points !== [] ? (($points[0] ?? '') . ' - ' . ($points[1] ?? '')) : '';
                $match_rows[] = [
                    (string) ($match['roundstr'] ?? ''),
                    $this->entity_link('team', (string) ($team_ids[0] ?? ''), (string) ($team_names[0] ?? ''), $query),
                    $this->result_link((string) ($match['id'] ?? ''), $score, $query),
                    $this->entity_link('team', (string) ($team_ids[1] ?? ''), (string) ($team_names[1] ?? ''), $query),
                ];
            }

            $html .= $this->table([], $match_rows, 'btwp-team-matches-table', $this->translation($txt, 'matches'), 'btwp-matchresult');
        }

        $graphs = $this->overview_graphs(
            is_array($team['stats'] ?? null) ? $team['stats'] : [],
            (int) ($team['round'] ?? 0),
            [
                'pnt' => $this->translation($txt, 'pnt'),
                'moy' => $this->translation($txt, 'moy'),
                'prc' => $this->translation($txt, 'prc'),
                'brt' => $this->translation($txt, 'brt'),
                'hs' => $this->translation($txt, 'hs'),
                'nop' => $this->translation($txt, 'nop'),
            ]
        );
        if ($graphs !== '') {
            $html .= $this->biljartteller_logo();
            $html .= $graphs;
        }

        return $html;
    }

    private function render_player(array $data, array $query): string
    {
        $player = $data['player'] ?? null;
        $txt = $data['translations'] ?? [];
        $has_teams = (bool) ($data['hasteams'] ?? true);

        if (!is_array($player) || (string) ($player['id'] ?? '') === '') {
            return '<p class="btwp-message">' . esc_html($this->translation($txt, 'noplayer')) . '</p>';
        }

        $rows = [];
        if ($has_teams) {
            $teams = [];
            foreach (($player['playingInTeams'] ?? []) as $team) {
                if (is_array($team)) {
                    $teams[] = $this->entity_link('team', (string) ($team['id'] ?? ''), (string) ($team['name'] ?? ''), $query);
                }
            }
            $rows[] = [$this->translation($txt, 'teamstitle'), implode(', ', $teams)];
        }

        $rows[] = [$this->translation($txt, 'disttitle'), (string) ($player['tmcsstr'] ?? '')];
        $rows[] = [$this->translation($txt, 'moytitle'), (string) ($player['moysstr'] ?? '')];
        $rows[] = [$this->translation($txt, 'newtitle'), (string) ($player['newInTeams'] ?? '')];

        if ($has_teams) {
            $rows[] = [$this->translation($txt, 'reservetitle'), (string) ($player['reserveOfTeams'] ?? '')];
            $rows[] = [$this->translation($txt, 'captaintitle'), (string) ($player['captainInTeams'] ?? '')];
        }

        $rows[] = [$this->translation($txt, 'changestitle'), $this->player_changes($player['changes'] ?? [], $txt)];

        if ((int) ($player['numgames'] ?? 0) > 0) {
            $rows[] = [$this->translation($txt, 'numgamestitle'), (string) ($player['numgamesstr'] ?? '')];
            $rows[] = [$this->translation($txt, 'cmoytitle'), (string) ($player['cmoystr'] ?? '')];
        }
        if ((int) ($player['hs'] ?? 0) > 0) {
            $rows[] = [$this->translation($txt, 'hstitle'), (string) ($player['hs'] ?? '')];
        }
        if ((int) ($player['nop'] ?? 0) > 0) {
            $rows[] = [$this->translation($txt, 'noptitle'), (string) ($player['nop'] ?? '')];
        }

        $caption = esc_html((string) ($player['name'] ?? ''))
            . ' <span class="btwp-caption-meta">'
            . esc_html(trim($this->translation($txt, 'round') . ' ' . (string) ($player['roundstr'] ?? '')))
            . '</span>';
        $html = $this->table([], $rows, 'btwp-player-overview-table', $caption, 'btwp-playerstat');

        $games = is_array($player['games'] ?? null) ? array_reverse($player['games']) : [];
        if ($games !== []) {
            $headers = $this->game_headers(is_array($txt['game'] ?? null) ? $txt['game'] : []);
            $game_rows = [];
            foreach ($games as $game) {
                if (!is_array($game)) {
                    continue;
                }

                $game_rows[] = [
                    '__btwp_cells' => [$this->translation($txt, 'gameround') . ' ' . (string) ($game['roundstr'] ?? '')],
                    '__btwp_cell_classes' => ['btwp-roundtitle'],
                    '__btwp_cell_colspans' => [count($headers)],
                ];
                $game_rows[] = $this->game_row($game, 0, $query);
                $game_rows[] = $this->game_row($game, 1, $query);
            }

            $html .= $this->scrollable_table($this->table(
                $headers,
                $game_rows,
                'btwp-player-games-table',
                '',
                'btwp-playergame',
                $this->game_header_classes()
            ));
        }

        $base_moy = null;
        if (is_array($player['moys'] ?? null) && is_array($player['moys'][0] ?? null)) {
            $base_moy = is_numeric($player['moys'][0][1] ?? null) ? (float) $player['moys'][0][1] : null;
        }

        $stat_keys = ['pnt', ($data['playerrankingshowtmoy'] ?? false) ? 'tmoy' : 'moy', 'prc', 'brt', 'hs', 'nop'];
        $graphs = $this->overview_graphs(
            is_array($player['stats'] ?? null) ? $player['stats'] : [],
            (int) ($player['round'] ?? 0),
            [
                'pnt' => $this->translation($txt, 'pnt'),
                'moy' => $this->translation($txt, 'moy'),
                'tmoy' => $this->translation($txt, 'moy'),
                'prc' => $this->translation($txt, 'prc'),
                'brt' => $this->translation($txt, 'brt'),
                'hs' => $this->translation($txt, 'hs'),
                'nop' => $this->translation($txt, 'nop'),
            ],
            $stat_keys,
            $base_moy
        );
        if ($graphs !== '') {
            $html .= $this->biljartteller_logo();
            $html .= $graphs;
        }

        return $html;
    }

    private function render_result(array $data, array $query): string
    {
        $match = $data['result'] ?? null;
        $txt = $data['translations'] ?? [];
        $is_player = (bool) ($data['isplayer'] ?? false);

        if (!is_array($match) || $match === []) {
            return '<p class="btwp-message">' . esc_html($this->translation($txt, 'noresult')) . '</p>';
        }

        $html = '';
        $team_ids = is_array($match['teamids'] ?? null) ? $match['teamids'] : [];
        $team_names = is_array($match['teamnames'] ?? null) ? $match['teamnames'] : [];
        $mpoints = is_array($match['mpoints'] ?? null) ? $match['mpoints'] : [];
        $games = is_array($match['games'] ?? null) ? $match['games'] : [];

        if (!$is_player && $team_names !== []) {
            $html .= $this->table([], [[
                $this->entity_link('team', (string) ($team_ids[0] ?? ''), (string) ($team_names[0] ?? ''), $query),
                (($mpoints[0] ?? '') . ' - ' . ($mpoints[1] ?? '')),
                $this->entity_link('team', (string) ($team_ids[1] ?? ''), (string) ($team_names[1] ?? ''), $query),
            ]], 'btwp-result-summary-table', '', 'btwp-resultteamsandpoints');
        }

        if ($games === []) {
            $home_rows = $this->result_player_rows($match['homeplayers'] ?? [], $txt, $query);
            $away_rows = $this->result_player_rows($match['awayplayers'] ?? [], $txt, $query);
            $html .= $this->table([], $home_rows, 'btwp-result-players-table', $this->entity_link('team', (string) ($team_ids[0] ?? ''), (string) ($team_names[0] ?? ''), $query), 'btwp-player');
            $html .= $this->table([], $away_rows, 'btwp-result-players-table', $this->entity_link('team', (string) ($team_ids[1] ?? ''), (string) ($team_names[1] ?? ''), $query), 'btwp-player');
            return $html;
        }

        $headers = $this->game_headers(is_array($txt['game'] ?? null) ? $txt['game'] : []);
        foreach ($games as $game) {
            if (!is_array($game)) {
                continue;
            }

            $caption = count($match['ukinds'] ?? []) > 1 ? (string) ($game['kindstr'] ?? '') : '';
            $html .= $this->scrollable_table($this->table($headers, [
                $this->game_row($game, 0, $query),
                $this->game_row($game, 1, $query),
            ], 'btwp-game-result-table', $caption, 'btwp-gameresultrow', $this->game_header_classes()));
        }

        $graphs = $this->result_graphs($games, [
            'prc' => $this->translation($txt, 'graph_prc'),
            'moy' => $this->translation($txt, 'graph_moy'),
        ]);
        if ($graphs !== '') {
            $html .= $this->biljartteller_logo();
            $html .= '<div class="btwp-result-graph-note">' . esc_html($this->translation($txt, 'selectgame')) . '</div>';
            $html .= $graphs;
        }

        return $html;
    }

    private function add_stat_row(array &$rows, array $txt, string $label_key, mixed $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (is_scalar($value)) {
            $rows[] = [$this->translation($txt, $label_key), (string) $value];
        }
    }

    private function table(
        array $headers,
        array $rows,
        string $class,
        string $caption = '',
        string $row_class = '',
        array $header_classes = []
    ): string
    {
        if ($rows === []) {
            return '';
        }

        $html = '<table class="btwp-table ' . esc_attr($class) . '">';
        if ($caption !== '') {
            $html .= '<caption>' . wp_kses_post($caption) . '</caption>';
        }

        if ($headers !== []) {
            $header_row_classes = array_filter(['btwp-tableheader-content', $row_class]);
            $html .= '<thead><tr class="' . esc_attr(implode(' ', $header_row_classes)) . '">';
            foreach ($headers as $index => $header) {
                $header_class = isset($header_classes[$index]) && $header_classes[$index] !== ''
                    ? ' class="' . esc_attr((string) $header_classes[$index]) . '"'
                    : '';
                $html .= '<th scope="col"' . $header_class . '>' . esc_html((string) $header) . '</th>';
            }
            $html .= '</tr></thead>';
        }

        $html .= '<tbody>';
        foreach ($rows as $row) {
            $row_classes = is_array($row['__btwp_row_classes'] ?? null) ? $row['__btwp_row_classes'] : [];
            if ($row_class !== '') {
                array_unshift($row_classes, $row_class);
            }
            $row_classes = array_values(array_unique($row_classes));
            $cell_classes = is_array($row['__btwp_cell_classes'] ?? null) ? $row['__btwp_cell_classes'] : [];
            $cell_colspans = is_array($row['__btwp_cell_colspans'] ?? null) ? $row['__btwp_cell_colspans'] : [];
            $cells = is_array($row['__btwp_cells'] ?? null) ? $row['__btwp_cells'] : $row;
            $row_class_attribute = $row_classes === [] ? '' : ' class="' . esc_attr(implode(' ', $row_classes)) . '"';

            $html .= '<tr' . $row_class_attribute . '>';
            foreach ($cells as $index => $cell) {
                $cell_class = isset($cell_classes[$index]) && $cell_classes[$index] !== ''
                    ? ' class="' . esc_attr((string) $cell_classes[$index]) . '"'
                    : '';
                $cell_colspan = max(1, (int) ($cell_colspans[$index] ?? 1));
                $colspan_attribute = $cell_colspan > 1 ? ' colspan="' . $cell_colspan . '"' : '';
                $html .= '<td' . $cell_class . $colspan_attribute . '>' . wp_kses_post((string) $cell) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';

        return $html;
    }

    private function scrollable_table(string $table): string
    {
        return '<div class="btwp-table-scroll">' . $table . '</div>';
    }

    private function entity_link(string $table, string $id, string $content, array $query, string $content_class = ''): string
    {
        $escaped_content = esc_html($content);
        if ($content_class !== '') {
            $escaped_content = '<span class="' . esc_attr($content_class) . '">' . $escaped_content . '</span>';
        }

        if ($id === '' || $content === '') {
            return $escaped_content;
        }

        $param = $table === 'team' ? 'tid' : 'pid';
        $url = $this->query_url($this->scoped_query($query, [
            'table' => $table,
            $param => $id,
        ]));

        return '<a href="' . esc_url($url) . '">' . $escaped_content . '</a>';
    }

    private function render_segmented(array $data, array $query, string $renderer): ?string
    {
        $segments = $data['segments'] ?? null;
        if (is_array($segments)) {
            $html = $this->segment_navigation($data, $query);
            foreach ($segments as $segment) {
                if (!is_array($segment)) continue;
                $segmentData = $data;
                unset($segmentData['segments'], $segmentData['segment']);
                $segmentData = array_merge($segmentData, $segment);
                $html .= '<section class="btwp-segment" data-btwp-segment="' . esc_attr((string) ($segment['key'] ?? '')) . '">'
                    . '<h3 class="btwp-segment-title">' . esc_html((string) ($segment['label'] ?? '')) . '</h3>'
                    . $this->{$renderer}($segmentData, $query)
                    . '</section>';
            }
            return $html;
        }

        if (is_array($data['segment'] ?? null)) {
            $segment = $data['segment'];
            $plainData = $data;
            unset($plainData['segment']);
            return $this->segment_navigation($data, $query)
                . '<h3 class="btwp-segment-title">' . esc_html((string) ($segment['label'] ?? '')) . '</h3>'
                . $this->{$renderer}($plainData, $query);
        }

        return null;
    }

    private function segment_navigation(array $data, array $query): string
    {
        $segments = $data['__btwp_available_segments'] ?? $data['segments'] ?? [];
        if (!is_array($segments) || count($segments) < 2) return '';
        $scope = (string) ($query['__btwp_scope'] ?? '');
        $segmentKey = $this->query_key('segment', $scope);
        $current = (string) ($query[$segmentKey] ?? 'all');
        $links = [];
        $items = array_merge([['key' => 'all', 'label' => 'Alles']], $segments);
        foreach ($items as $segment) {
            if (!is_array($segment)) continue;
            $key = (string) ($segment['key'] ?? '');
            $label = (string) ($segment['label'] ?? '');
            if ($key === '' || $label === '') continue;
            $selected = $current === $key || ($key === 'all' && $current === '');
            $url = $this->query_url($this->scoped_query($query, ['segment' => $key]));
            $links[] = '<a class="btwp-segment-link' . ($selected ? ' btwp-segment-current' : '') . '" href="'
                . esc_url($url) . '"' . ($selected ? ' aria-current="page"' : '') . '>' . esc_html($label) . '</a>';
        }
        return '<nav class="btwp-segment-nav" aria-label="Onderdeel">' . implode('', $links) . '</nav>';
    }

    private function result_link(string $id, string $content, array $query): string
    {
        if ($id === '' || $content === '') {
            return esc_html($content);
        }

        $url = $this->query_url($this->scoped_query($query, [
            'table' => 'result',
            'mid' => $id,
        ]));

        return '<a href="' . esc_url($url) . '">' . esc_html($content) . '</a>';
    }

    private function scoped_query(array $query, array $args): array
    {
        $scope = (string) ($query['__btwp_scope'] ?? '');
        unset($query['__btwp_scope'], $query['__btwp_league_id']);
        $query = array_filter($query, fn (mixed $_value, string $key): bool => !$this->is_state_query_key($key), ARRAY_FILTER_USE_BOTH);

        foreach ($args as $key => $value) {
            $query[$this->query_key((string) $key, $scope)] = $value;
        }

        return $query;
    }

    private function query_key(string $key, string $scope): string
    {
        if ($key === 'table') {
            $key = $this->table_query_key();
        }

        if ($scope === '') {
            return $key;
        }

        if (in_array($key, ['table', 'tabel', 'tableau', 'tabelle'], true)) {
            return "{$scope}_{$key}";
        }

        return "bt_{$scope}_{$key}";
    }

    private function table_query_key(): string
    {
        $locale = function_exists('get_locale') ? (string) get_locale() : 'en';
        $language = strtolower(substr($locale, 0, 2));

        return match ($language) {
            'nl' => 'tabel',
            'fr' => 'tableau',
            'de' => 'tabelle',
            default => 'table',
        };
    }

    private function is_state_query_key(string $key): bool
    {
        if (in_array($key, ['table', 'tabel', 'tableau', 'tabelle', 'bt_table', 'tid', 'pid', 'mid', 'round'], true)) {
            return true;
        }

        return preg_match('/^(?:bt_)?[a-z0-9_-]+_(?:table|tabel|tableau|tabelle|tid|pid|mid|round)$/', $key) === 1;
    }

    private function query_url(array $query): string
    {
        return '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    private function player_rows(array $players, array $kinds, array $query, bool $team_properties): array
    {
        $rows = [];
        foreach ($players as $player) {
            if (!is_array($player) || !($player['isPlaying'] ?? false)) {
                continue;
            }

            $row_classes = [];
            if ($team_properties && ($player['isCaptain'] ?? false)) {
                $row_classes[] = 'btwp-player-captain';
            }
            if ($team_properties && ($player['isReserve'] ?? false)) {
                $row_classes[] = 'btwp-player-reserve';
            }
            if ($player['isNew'] ?? false) {
                $row_classes[] = 'btwp-player-new';
            }

            $name_class = ($player['deceased'] ?? false) ? 'btwp-deceased' : '';
            $cell_classes = [0 => 'btwp-player-name'];
            $row = [
                $this->entity_link(
                    'player',
                    (string) ($player['id'] ?? ''),
                    (string) ($player['name'] ?? ''),
                    $query,
                    $name_class
                ),
            ];

            foreach ($kinds as $kind) {
                $row[] = $this->pair_value($player['moystrs'] ?? [], (string) $kind, '');
                $change = is_array($player['changesThisRound'] ?? null) ? ($player['changesThisRound'][$kind] ?? null) : null;
                $tmc_index = count($row);
                if (is_array($change)) {
                    $row[] = '<span class="btwp-tmc-old">' . esc_html((string) ($change['old'] ?? '')) . '</span> '
                        . '<span class="btwp-tmc-new">' . esc_html((string) ($change['new'] ?? '')) . '</span>';
                    $cell_classes[$tmc_index] = 'btwp-tmc btwp-tmcchanged';
                } else {
                    $row[] = $this->pair_value($player['tmcs'] ?? [], (string) $kind, '');
                    $cell_classes[$tmc_index] = 'btwp-tmc';
                }
            }

            $rows[] = [
                '__btwp_row_classes' => $row_classes,
                '__btwp_cell_classes' => $cell_classes,
                '__btwp_cells' => $row,
            ];
        }

        return $rows;
    }

    private function pair_value(mixed $pairs, string $key, string $fallback): string
    {
        if (!is_array($pairs)) {
            return $fallback;
        }

        foreach ($pairs as $pair) {
            if (is_array($pair) && (string) ($pair[0] ?? '') === $key) {
                return (string) ($pair[1] ?? $fallback);
            }
        }

        return $fallback;
    }

    private function linked_people(mixed $people, array $query): array
    {
        if (!is_array($people)) {
            return [];
        }

        $links = [];
        foreach ($people as $person) {
            if (is_array($person)) {
                $links[] = $this->entity_link('player', (string) ($person['id'] ?? ''), (string) ($person['name'] ?? ''), $query);
            }
        }

        return $links;
    }

    private function team_penalties(mixed $penalties, array $txt): string
    {
        if (!is_array($penalties) || $penalties === []) {
            return $this->translation($txt, 'nopenalties');
        }

        $rows = [];
        foreach ($penalties as $penalty) {
            if (!is_array($penalty)) {
                continue;
            }

            $rows[] = esc_html($this->translation($txt, 'penaltyround') . ' ' . (string) ($penalty['round'] ?? '') . ': ' . (string) ($penalty['penalty'] ?? ''));
        }

        return implode('<br>', $rows);
    }

    private function player_changes(mixed $changes, array $txt): string
    {
        if (!is_array($changes) || $changes === []) {
            return $this->translation($txt, 'nochanges');
        }

        $rows = [];
        foreach ($changes as $change) {
            if (!is_array($change)) {
                continue;
            }

            $prefix = !empty($change[0]) ? '<strong>' . esc_html((string) $change[0]) . '</strong><br>' : '';
            $rows[] = $prefix
                . esc_html($this->translation($txt, 'chground') . ' ' . (string) ($change[1] ?? '') . ': ')
                . '<span class="btwp-change-old">' . esc_html((string) ($change[2] ?? '')) . '</span>'
                . '<span class="btwp-change-new">' . esc_html((string) ($change[3] ?? '')) . '</span>';
        }

        return implode('<br>', $rows);
    }

    private function game_headers(array $txt): array
    {
        return [
            $this->translation($txt, 'tmc'),
            $this->translation($txt, 'name'),
            $this->translation($txt, 'gmc'),
            $this->translation($txt, 'brt'),
            $this->translation($txt, 'hs'),
            $this->translation($txt, 'x'),
            $this->translation($txt, 'moy'),
            $this->translation($txt, 'pnt'),
        ];
    }

    private function game_header_classes(): array
    {
        return [
            'btwp-tmc',
            'btwp-player-name',
            'btwp-gmc',
            'btwp-brt',
            'btwp-hs',
            'btwp-X',
            'btwp-moy',
            'btwp-pnt',
        ];
    }

    private function game_row(array $game, int $player_index, array $query): array
    {
        $stats = is_array($game['stats'] ?? null) ? $game['stats'] : [];
        $player_ids = is_array($game['playerid'] ?? null) ? $game['playerid'] : [];
        $names = is_array($game['name'] ?? null) ? $game['name'] : [];

        return [
            (string) (($stats['tmc'] ?? [])[$player_index] ?? ''),
            $this->entity_link('player', (string) ($player_ids[$player_index] ?? ''), (string) ($names[$player_index] ?? ''), $query),
            (string) (($stats['gmc'] ?? [])[$player_index] ?? ''),
            (string) (($stats['count'] ?? [])[$player_index] ?? ''),
            (string) (($stats['hs'] ?? [])[$player_index] ?? ''),
            (string) (($stats['nop'] ?? [])[$player_index] ?? ''),
            (string) (($stats['moy'] ?? [])[$player_index] ?? ''),
            (string) (($stats['points'] ?? [])[$player_index] ?? ''),
        ];
    }

    private function result_player_rows(mixed $players, array $txt, array $query): array
    {
        if (!is_array($players)) {
            return [];
        }

        $rows = [];
        foreach ($players as $player) {
            if (!is_array($player)) {
                continue;
            }

            $name = (string) ($player['name'] ?? '');
            if ((int) ($player['numgames'] ?? 0) === 2) {
                $name .= ' (' . $this->translation($txt, 'doublegame') . ')';
            }
            $rows[] = [$this->entity_link('player', (string) ($player['id'] ?? ''), $name, $query)];
        }

        return $rows;
    }

    private function overview_graphs(array $stats, int $round, array $titles, ?array $stat_keys = null, ?float $base_moy = null): string
    {
        $data = $this->timeline_graph_data($stats, $round, $base_moy);
        if ($data === []) {
            return '';
        }

        $stat_keys ??= ['pnt', 'moy', 'prc', 'brt', 'hs', 'nop'];
        $containers = [];
        $active = [];
        foreach ($stat_keys as $key) {
            if (!isset($data[$key])) {
                continue;
            }

            $active[] = $key;
            $containers[] = $this->chart_container($key, $titles[$key] ?? '', $data[$key]);
        }

        if ($containers === []) {
            return '';
        }

        return '<div class="btwp-overviewgraphs" data-btwp-chartnames="' . esc_attr((string) wp_json_encode($active)) . '">'
            . implode('', $containers)
            . '</div>';
    }

    private function result_graphs(array $games, array $titles): string
    {
        $data = [
            'prc' => [],
            'moy' => [],
        ];

        foreach ($games as $index => $game) {
            if (!is_array($game)) {
                continue;
            }

            $names = is_array($game['name'] ?? null) ? $game['name'] : [];
            $prcs = is_array($game['prcs'] ?? null) ? $game['prcs'] : [];
            $cmoys = is_array($game['cmoys'] ?? null) ? $game['cmoys'] : [];
            $moy = is_array($game['moy'] ?? null) ? $game['moy'] : [];

            $data['prc'][] = $this->line_dataset($index, 0, (string) ($names[0] ?? ''), is_array($prcs[0] ?? null) ? $prcs[0] : []);
            $data['prc'][] = $this->line_dataset($index, 1, (string) ($names[1] ?? ''), is_array($prcs[1] ?? null) ? $prcs[1] : []);
            $data['moy'][] = $this->line_dataset($index, 0, (string) ($names[0] ?? ''), is_array($cmoys[0] ?? null) ? $cmoys[0] : []);
            $data['moy'][] = $this->baseline_dataset($index, 0, (string) ($names[0] ?? ''), $this->base_series(is_array($cmoys[0] ?? null) ? $cmoys[0] : [], $moy[0] ?? null));
            $data['moy'][] = $this->line_dataset($index, 1, (string) ($names[1] ?? ''), is_array($cmoys[1] ?? null) ? $cmoys[1] : []);
            $data['moy'][] = $this->baseline_dataset($index, 1, (string) ($names[1] ?? ''), $this->base_series(is_array($cmoys[1] ?? null) ? $cmoys[1] : [], $moy[1] ?? null));
        }

        $containers = [];
        $active = [];
        foreach ($data as $key => $datasets) {
            $datasets = array_values(array_filter($datasets, static fn (array $dataset): bool => $dataset['data'] !== []));
            if ($datasets === []) {
                continue;
            }

            $active[] = $key;
            $containers[] = $this->chart_container($key, $titles[$key] ?? '', $datasets);
        }

        if ($containers === []) {
            return '';
        }

        return '<div class="btwp-resultgraphs" data-btwp-graphnames="' . esc_attr((string) wp_json_encode($active)) . '">'
            . implode('', $containers)
            . '</div>';
    }

    private function timeline_graph_data(array $stats, int $round, ?float $base_moy): array
    {
        if ($stats === [] || $round <= 0) {
            return [];
        }

        $slice = array_slice(array_values(array_filter($stats, 'is_array')), 0, $round);
        if ($slice === []) {
            return [];
        }

        $last = $slice[array_key_last($slice)];
        $games = (int) ($last['games'] ?? 0);
        if ($games === 0) {
            return [];
        }

        $data = [
            'pnt' => $this->timeline_dataset(array_map(static fn (array $stat): float => (float) (($stat['games'] ?? 0) > 0 ? ((float) ($stat['points'] ?? 0) / (float) $stat['games']) : 0), $slice)),
            'moy' => $this->timeline_dataset(array_map(static fn (array $stat): float => (float) ($stat['moy'] ?? 0), $slice)),
            'tmoy' => $this->timeline_dataset(array_map(static fn (array $stat): float => (float) ($stat['tmoy'] ?? 0), $slice)),
            'prc' => $this->timeline_dataset(array_map(static fn (array $stat): float => (float) (($stat['tmc'] ?? 0) > 0 ? 100 * ((float) ($stat['gmc'] ?? 0) / (float) $stat['tmc']) : 0), $slice)),
            'brt' => $this->timeline_dataset(array_map(static fn (array $stat): float => (float) (($stat['games'] ?? 0) > 0 ? ((float) ($stat['count'] ?? 0) / (float) $stat['games']) : 0), $slice)),
        ];

        if ($base_moy !== null) {
            $baseline = array_map(static fn (): float => $base_moy, $slice);
            $data['moy']['data2'] = $baseline;
            $data['tmoy']['data2'] = $baseline;
        }

        if ((float) ($last['hs'] ?? 0) > 0) {
            $data['hs'] = $this->timeline_dataset(array_map(static fn (array $stat): float => (float) ($stat['hs'] ?? 0), $slice));
        }
        if ((float) ($last['nop'] ?? 0) > 0) {
            $data['nop'] = $this->timeline_dataset(array_map(static fn (array $stat): float => (float) ($stat['nop'] ?? 0), $slice));
        }

        return $data;
    }

    private function timeline_dataset(array $values): array
    {
        return [
            'type' => 'line',
            'backgroundColor' => $this->color(1),
            'borderColor' => $this->color(1),
            'data' => array_values($values),
            'data2' => null,
        ];
    }

    private function line_dataset(int $game_index, int $player_index, string $label, array $values): array
    {
        return [
            'type' => 'line',
            'label' => $label,
            'backgroundColor' => $this->color($game_index * 2 + $player_index),
            'borderColor' => $this->color($game_index * 2 + $player_index),
            'data' => array_values($values),
        ];
    }

    private function baseline_dataset(int $game_index, int $player_index, string $label, array $values): array
    {
        return [
            'type' => 'line',
            'label' => $label,
            'pointStyle' => false,
            'pointRadius' => 0,
            'borderWidth' => 1,
            'borderDash' => [5, 5],
            'borderColor' => $this->color($game_index * 2 + $player_index),
            'backgroundColor' => $this->color($game_index * 2 + $player_index),
            'data' => array_values($values),
        ];
    }

    private function base_series(array $series, mixed $value): array
    {
        if (!is_numeric($value)) {
            return [];
        }

        return array_map(static fn (): float => (float) $value, $series);
    }

    private function chart_container(string $key, string $title, array $data): string
    {
        return '<div class="btwp-chart-container" data-btwp-chart="' . esc_attr($key) . '" data-btwp-charttitle="' . esc_attr($title) . '" data-btwp-chartdata="' . esc_attr((string) wp_json_encode($data)) . '">'
            . '<canvas id="btwp-' . esc_attr($key) . '-graph-' . esc_attr(substr(md5((string) wp_json_encode($data)), 0, 8)) . '"></canvas>'
            . '</div>';
    }

    private function color(int $index): string
    {
        $colors = [
            '#4dc9f6',
            '#f67019',
            '#f53794',
            '#537bc4',
            '#acc236',
            '#166a8f',
            '#00a950',
            '#58595b',
            '#8549ba',
        ];

        return $colors[$index % count($colors)];
    }

    private function title(array $config, string $table): string
    {
        $titles = $config['titles'] ?? [];
        $title = is_array($titles) ? ($titles[$table] ?? '') : '';

        return is_string($title) && $title !== '' ? $title : "[missing: {$table}]";
    }

    private function translation(array $translations, string $key): string
    {
        $value = $translations[$key] ?? null;
        return is_string($value) && $value !== '' ? $value : "[missing: {$key}]";
    }
}
