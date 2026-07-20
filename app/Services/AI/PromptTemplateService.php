<?php
declare(strict_types=1);

namespace App\Services\AI;

use App\Core\Database;

/**
 * PromptTemplateService — Prompt şablonlarını veritabanından yükler ve
 * {{degisken}} yer tutucularını doldurur. Promptlar koda gömülü değildir;
 * yönetim panelinden düzenlenebilir.
 */
final class PromptTemplateService
{
    public static function get(string $toolKey): ?array
    {
        return Database::instance()->fetch(
            "SELECT * FROM prompt_templates WHERE tool_key=:t AND is_active=1 ORDER BY version DESC LIMIT 1",
            ['t' => $toolKey]
        );
    }

    /** {{key}} yer tutucularını değerlerle değiştirir. */
    public static function render(string $template, array $vars): string
    {
        return preg_replace_callback('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', function ($m) use ($vars) {
            $key = $m[1];
            $val = $vars[$key] ?? '';
            if (is_array($val)) $val = implode(', ', $val);
            return (string)$val;
        }, $template);
    }
}
