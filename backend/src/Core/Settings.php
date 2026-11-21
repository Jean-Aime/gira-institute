<?php

declare(strict_types=1);

namespace Gira\Core;

/** Read/write access to the platform_settings key/value store. */
final class Settings
{
    private static ?array $cache = null;

    /** Keys that are safe to expose on the public website. */
    private const PUBLIC_KEYS = [
        'institution_name',
        'institution_full_name',
        'tagline',
        'contact_email',
        'contact_phone',
        'contact_address',
        'currency',
        'mobile_money_details',
        'bank_details',
        'payment_instructions_note',
        'about_intro',
        'about_mission',
        'about_vision',
        'about_values',
        'homepage_intro',
        'privacy_policy',
        'terms_of_service',
        'cookie_policy',
        'social_youtube',
        'social_linkedin',
        'social_facebook',
        'social_instagram',
        'social_x',
        'social_tiktok',
        'analytics_enabled',
        'certificate_prefix',
    ];

    /** @return array<string,string> */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        self::$cache = [];
        foreach (Database::all('SELECT setting_key, setting_value FROM platform_settings') as $row) {
            self::$cache[(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '');
        }
        return self::$cache;
    }

    public static function get(string $key, string $default = ''): string
    {
        $all = self::all();
        return array_key_exists($key, $all) && $all[$key] !== '' ? $all[$key] : $default;
    }

    /** @param array<string,mixed> $values */
    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            if (!preg_match('/^[a-z0-9_]{2,100}$/', (string) $key)) {
                continue;
            }
            $statement = Database::pdo()->prepare(
                'INSERT INTO platform_settings (setting_key, setting_value) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
            );
            $statement->execute([$key, is_scalar($value) ? (string) $value : json_encode($value)]);
        }
        self::$cache = null;
    }

    /** @return array<string,string> */
    public static function publicPayload(): array
    {
        $all = self::all();
        $public = [];
        foreach (self::PUBLIC_KEYS as $key) {
            $public[$key] = $all[$key] ?? '';
        }
        return $public;
    }
}
