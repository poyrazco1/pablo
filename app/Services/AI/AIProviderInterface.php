<?php
declare(strict_types=1);

namespace App\Services\AI;

/**
 * AIProviderInterface — Tüm yapay zekâ sağlayıcılarının uyması gereken sözleşme.
 * Sistem tek bir firmaya bağlı değildir; sağlayıcı ayarlardan seçilir.
 */
interface AIProviderInterface
{
    /**
     * Metin üretimi yapar.
     *
     * @param string $systemPrompt Sistem talimatı
     * @param string $userPrompt   Kullanıcı istemi
     * @param array  $options       ['max_tokens' => int, 'temperature' => float, 'json' => bool]
     * @return array ['text' => string, 'tokens' => int]
     * @throws \RuntimeException Bağlantı/format hatasında
     */
    public function complete(string $systemPrompt, string $userPrompt, array $options = []): array;

    public function name(): string;
    public function model(): string;
    public function isConfigured(): bool;
}
