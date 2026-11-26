<?php
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

final class BTWP_API_Client
{
    private const ENDPOINTS = [
        'config',
        'stats',
        'teamranking',
        'playerranking',
        'results',
        'result',
        'schedule',
        'tables',
        'team',
        'player',
        'periods',
        'changes',
        'teams',
        'locations',
    ];

    public function fetch(string $endpoint, array $query): array|WP_Error
    {
        if (!in_array($endpoint, self::ENDPOINTS, true)) {
            return new WP_Error('btwp_endpoint', 'Unsupported API endpoint.');
        }

        $query = $this->normalize_query($query);
        $cache_key = $this->cache_key($endpoint, $query);
        $ttl = BTWP_Options::get_cache_ttl();

        if ($ttl > 0) {
            $cached = get_transient($cache_key);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $response = wp_remote_get($this->url($endpoint, $query), [
            'timeout' => 10,
            'headers' => [
                'Accept' => 'application/json',
            ],
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        $status = (int) wp_remote_retrieve_response_code($response);
        if ($status < 200 || $status >= 300) {
            return new WP_Error('btwp_http', 'API request failed.', ['status' => $status]);
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!is_array($data)) {
            return new WP_Error('btwp_json', 'API returned invalid JSON.');
        }

        if ($ttl > 0) {
            set_transient($cache_key, $data, $ttl);
        }

        return $data;
    }

    private function normalize_query(array $query): array
    {
        $normalized = [];

        foreach ($query as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            if (is_scalar($value)) {
                $normalized[(string) $key] = (string) $value;
            }
        }

        ksort($normalized);
        return $normalized;
    }

    private function url(string $endpoint, array $query): string
    {
        $base = trailingslashit(BTWP_Options::get_api_url());
        $version = BTWP_Options::get_api_version();
        $url = $base . "api_{$version}/{$endpoint}.php";

        if ($query === []) {
            return $url;
        }

        return $url . '?' . $this->query_string($query);
    }

    private function query_string(array $query): string
    {
        $parts = [];
        foreach ($query as $key => $value) {
            $encoded_key = rawurlencode((string) $key);
            $encoded_value = (string) $key === 'teamname'
                ? urlencode((string) $value)
                : rawurlencode((string) $value);
            $parts[] = "{$encoded_key}={$encoded_value}";
        }

        return implode('&', $parts);
    }

    private function cache_key(string $endpoint, array $query): string
    {
        return 'btwp_' . md5($endpoint . '|' . wp_json_encode($query));
    }
}
