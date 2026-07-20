<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Config — Uygulama yapılandırmasına merkezi erişim.
 * config.php dizisini yükler ve "nokta notasyonu" ile okuma sağlar.
 * Örn: Config::get('db.host'), Config::get('ai.default_provider').
 */
final class Config
{
    private static array $items = [];

    public static function load(array $config): void
    {
        self::$items = $config;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $segments = explode('.', $key);
        $value = self::$items;
        foreach ($segments as $segment) {
            if (is_array($value) && array_key_exists($segment, $value)) {
                $value = $value[$segment];
            } else {
                return $default;
            }
        }
        return $value;
    }

    public static function set(string $key, mixed $value): void
    {
        $segments = explode('.', $key);
        $ref =& self::$items;
        foreach ($segments as $i => $segment) {
            if ($i === count($segments) - 1) {
                $ref[$segment] = $value;
            } else {
                if (!isset($ref[$segment]) || !is_array($ref[$segment])) {
                    $ref[$segment] = [];
                }
                $ref =& $ref[$segment];
            }
        }
    }

    public static function all(): array
    {
        return self::$items;
    }
}
