<?php
declare(strict_types=1);

namespace App\Services\AI;

use App\Core\Config;
use App\Core\Database;

/**
 * AIContentService — İçerik Robotunun beyni.
 * Sağlayıcı seçer, prompt şablonunu doldurur, çağrı yapar, JSON doğrular,
 * hata/anahtar yokluğunda şablon üreticiye düşer ve kullanımı loglar.
 *
 * Güvenlik: API anahtarları YALNIZCA sunucu tarafındadır (config.php).
 * Tarayıcıya, JS'e veya HTML kaynağına asla gönderilmez.
 */
final class AIContentService
{
    public static function generate(int $userId, string $toolKey, array $inputs): array
    {
        $template = PromptTemplateService::get($toolKey);
        $vars = self::buildVars($userId, $inputs);

        $enabled = self::aiEnabled();
        $providerName = self::defaultProvider();
        $providerCfg = Config::get('ai.providers.' . $providerName, []);

        $result = null;
        $isFallback = true;
        $usedProvider = null;
        $usedModel = null;
        $note = null;
        $tokens = 0;
        $status = 'fallback';
        $error = null;

        if ($enabled && $template && !empty($providerCfg['api_key']) && !empty($providerCfg['base_url'])) {
            try {
                $provider = self::factory($providerName, $providerCfg);
                $system = PromptTemplateService::render((string)$template['system_prompt'], $vars);
                $user = PromptTemplateService::render((string)$template['user_prompt'], $vars);

                $resp = $provider->complete($system, $user, [
                    'json'        => true,
                    'max_tokens'  => (int)Config::get('ai.max_tokens', 2000),
                    'temperature' => (float)Config::get('ai.temperature', 0.8),
                ]);
                $tokens = (int)($resp['tokens'] ?? 0);
                $usedProvider = $providerName;
                $usedModel = $provider->model();

                $parsed = self::parseJson($resp['text']);
                if ($parsed !== null) {
                    $result = $parsed;
                    $isFallback = false;
                    $status = 'success';
                } else {
                    // Geçersiz JSON: güvenli şekilde ham metne düş (yine de gerçek AI çıktısı)
                    $result = ['result' => trim($resp['text'])];
                    $isFallback = false;
                    $status = 'success';
                    $note = 'Yapay zekâ yanıtı yapılandırılmış JSON değildi; ham metin gösteriliyor.';
                }
            } catch (\Throwable $e) {
                $error = $e->getMessage();
                error_log('[AIContentService] ' . $error);
                $note = 'Yapay zekâ sağlayıcısına ulaşılamadı; şablon tabanlı üretim kullanıldı.';
            }
        } elseif ($enabled && (empty($providerCfg['api_key']) || empty($providerCfg['base_url']))) {
            $note = 'API anahtarı tanımlı değil; şablon tabanlı üretim kullanılıyor. (Ayarlar > Yapay Zekâ)';
        } elseif (!$enabled) {
            $note = 'Yapay zekâ devre dışı; şablon tabanlı üretim kullanılıyor.';
        }

        // Şablon fallback
        if ($result === null) {
            $result = FallbackContentGenerator::generate($toolKey, $vars);
            $isFallback = true;
            $status = $error ? 'error' : 'fallback';
        }

        // Loglama
        AIUsageLogger::log($userId, $toolKey, $usedProvider, $usedModel, $status, $tokens, $error);
        try {
            Database::instance()->insert('ai_generations', [
                'user_id'     => $userId,
                'tool_key'    => $toolKey,
                'provider'    => $usedProvider,
                'model'       => $usedModel,
                'input_json'  => json_encode($inputs, JSON_UNESCAPED_UNICODE),
                'output_json' => json_encode($result, JSON_UNESCAPED_UNICODE),
                'is_fallback' => $isFallback ? 1 : 0,
            ]);
        } catch (\Throwable $e) {
            error_log('[AIContentService] gen kaydı: ' . $e->getMessage());
        }

        return [
            'ok'          => true,
            'tool'        => $toolKey,
            'provider'    => $usedProvider,
            'model'       => $usedModel,
            'is_fallback' => $isFallback,
            'note'        => $note,
            'output'      => $result,
        ];
    }

    public static function aiEnabled(): bool
    {
        $db = Database::instance();
        $val = $db->fetchColumn("SELECT setting_value FROM system_settings WHERE setting_key='ai_enabled'");
        if ($val !== null && $val !== false) {
            return $val === '1';
        }
        return (bool)Config::get('ai.enabled', true);
    }

    public static function defaultProvider(): string
    {
        $db = Database::instance();
        $val = $db->fetchColumn("SELECT setting_value FROM system_settings WHERE setting_key='ai_default_provider'");
        if ($val) return (string)$val;
        return (string)Config::get('ai.default_provider', 'anthropic');
    }

    /** Sağlayıcı yapılandırılmış mı (anahtar var mı)? — kullanıcıya durum göstermek için. */
    public static function providerStatus(): array
    {
        $name = self::defaultProvider();
        $cfg = Config::get('ai.providers.' . $name, []);
        $configured = self::aiEnabled() && !empty($cfg['api_key']) && !empty($cfg['base_url']);
        return [
            'enabled'    => self::aiEnabled(),
            'provider'   => $name,
            'model'      => $cfg['model'] ?? '',
            'configured' => $configured,
        ];
    }

    private static function factory(string $name, array $cfg): AIProviderInterface
    {
        return match ($name) {
            'openai'    => new OpenAIProvider($cfg),
            'anthropic' => new AnthropicProvider($cfg),
            'gemini'    => new GeminiProvider($cfg),
            default     => new CustomProvider($cfg),
        };
    }

    private static function parseJson(string $text): ?array
    {
        $text = trim($text);
        // Kod bloğu işaretlerini temizle
        $text = preg_replace('/^```(?:json)?\s*/i', '', $text);
        $text = preg_replace('/\s*```$/', '', $text);
        // İlk { ve son } arasını dene
        $decoded = json_decode($text, true);
        if (is_array($decoded)) return $decoded;
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $sub = substr($text, $start, $end - $start + 1);
            $decoded = json_decode($sub, true);
            if (is_array($decoded)) return $decoded;
        }
        return null;
    }

    private static function buildVars(int $userId, array $inputs): array
    {
        $profile = Database::instance()->fetch('SELECT * FROM user_profiles WHERE user_id=:u', ['u' => $userId]) ?: [];
        $defaults = [
            'account_name'    => $profile['account_name'] ?? '',
            'pet_name'        => $profile['pet_name'] ?? '',
            'content_category'=> $profile['content_category'] ?? '',
            'target_audience' => $profile['target_audience'] ?? '',
            'brand_tone'      => $profile['brand_tone'] ?? '',
            'weekly_post_goal'=> $profile['weekly_post_goal'] ?? 4,
        ];
        // Kullanıcı girdileri boş değilse öncelikli
        $vars = $defaults;
        foreach ($inputs as $k => $val) {
            if ($val !== '' && $val !== null) {
                $vars[$k] = $val;
            }
        }
        return $vars;
    }
}
