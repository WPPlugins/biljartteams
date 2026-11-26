<?php
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

final class BTWP_Options
{
    public const API_URL = 'bt_api_url';
    public const API_VERSION = 'bt_api_version';
    public const CACHE_TTL = 'bt_cache_ttl';
    public const LEAGUES = 'bt_leagues';
    public const ARCHIVED_ACTIVITIES = 'bt_archived_activities';
    public const DEBUG = 'bt_debug';

    public static function activate(): void
    {
        foreach (self::defaults() as $name => $value) {
            if (get_option($name, null) === null) {
                add_option($name, $value);
            }
        }
    }

    public static function defaults(): array
    {
        return [
            self::API_URL => 'https://leagues.biljartmanager.nl/',
            self::API_VERSION => '4.0',
            self::CACHE_TTL => 600,
            self::LEAGUES => [],
            self::ARCHIVED_ACTIVITIES => [],
            self::DEBUG => false,
        ];
    }

    public static function get(string $name): mixed
    {
        $defaults = self::defaults();
        return get_option($name, $defaults[$name] ?? null);
    }

    public static function get_api_url(): string
    {
        $url = trim((string) self::get(self::API_URL));
        return $url !== '' ? $url : self::defaults()[self::API_URL];
    }

    public static function get_api_version(): string
    {
        $version = trim((string) self::get(self::API_VERSION));
        return $version !== '' ? $version : self::defaults()[self::API_VERSION];
    }

    public static function get_cache_ttl(): int
    {
        return max(0, (int) self::get(self::CACHE_TTL));
    }

    public static function is_debug(): bool
    {
        return (bool) self::get(self::DEBUG);
    }

    public static function get_leagues(): array
    {
        $leagues = self::get(self::LEAGUES);
        return is_array($leagues) ? array_values($leagues) : [];
    }

    public static function get_archived_activities(): array
    {
        $activities = self::get(self::ARCHIVED_ACTIVITIES);
        if (!is_array($activities)) {
            return [];
        }

        return array_values(array_filter($activities, 'is_string'));
    }

    public static function find_league(string $name): ?array
    {
        $needle = self::normalize_lookup_value($name);
        if ($needle === '') {
            return null;
        }

        foreach (self::get_leagues() as $league) {
            if (
                self::normalize_lookup_value($league['name'] ?? '') === $needle
                || self::normalize_lookup_value($league['guid'] ?? '') === $needle
                || self::normalize_lookup_value($league['bt-code'] ?? '') === $needle
                || self::normalize_lookup_value($league['btcode'] ?? '') === $needle
            ) {
                return $league;
            }
        }

        return null;
    }

    private static function normalize_lookup_value(mixed $value): string
    {
        $normalized = html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = trim((string) preg_replace('/\s+/u', ' ', $normalized));

        return function_exists('mb_strtolower')
            ? mb_strtolower($normalized, 'UTF-8')
            : strtolower($normalized);
    }
}
