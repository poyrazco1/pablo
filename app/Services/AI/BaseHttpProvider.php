<?php
declare(strict_types=1);

namespace App\Services\AI;

/**
 * BaseHttpProvider — cURL tabanlı ortak HTTP istek yardımcıları.
 */
abstract class BaseHttpProvider implements AIProviderInterface
{
    protected array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function model(): string
    {
        return (string)($this->config['model'] ?? '');
    }

    public function isConfigured(): bool
    {
        return !empty($this->config['api_key']) && !empty($this->config['base_url']);
    }

    protected function httpPost(string $url, array $headers, array $payload): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT        => (int)($this->config['timeout'] ?? 60),
            CURLOPT_CONNECTTIMEOUT => 15,
        ]);
        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new \RuntimeException('Bağlantı hatası: ' . $err);
        }
        $decoded = json_decode((string)$body, true);
        if ($status >= 400) {
            $msg = $decoded['error']['message'] ?? ($decoded['message'] ?? ('HTTP ' . $status));
            throw new \RuntimeException('API hatası (' . $status . '): ' . (is_string($msg) ? $msg : json_encode($msg)));
        }
        if (!is_array($decoded)) {
            throw new \RuntimeException('Geçersiz API yanıtı.');
        }
        return $decoded;
    }

    protected function estimateTokens(string $text): int
    {
        // Kaba tahmin: ~4 karakter = 1 token
        return (int)ceil(mb_strlen($text) / 4);
    }
}
