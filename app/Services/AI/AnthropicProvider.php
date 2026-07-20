<?php
declare(strict_types=1);

namespace App\Services\AI;

/**
 * AnthropicProvider — Anthropic Messages API.
 */
final class AnthropicProvider extends BaseHttpProvider
{
    public function name(): string { return 'anthropic'; }

    public function complete(string $systemPrompt, string $userPrompt, array $options = []): array
    {
        $url = rtrim((string)$this->config['base_url'], '/') . '/messages';
        // JSON isteniyorsa modeli yönlendir
        if (!empty($options['json'])) {
            $userPrompt .= "\n\nYalnızca geçerli JSON döndür. Açıklama veya kod bloğu ekleme.";
        }
        $payload = [
            'model'      => $this->model(),
            'max_tokens' => (int)($options['max_tokens'] ?? 2000),
            'system'     => $systemPrompt,
            'messages'   => [
                ['role' => 'user', 'content' => $userPrompt],
            ],
        ];
        if (isset($options['temperature'])) {
            $payload['temperature'] = (float)$options['temperature'];
        }

        $resp = $this->httpPost($url, [
            'Content-Type: application/json',
            'x-api-key: ' . $this->config['api_key'],
            'anthropic-version: ' . ($this->config['version'] ?? '2023-06-01'),
        ], $payload);

        // Anthropic: content bir dizi bloktur
        $text = '';
        foreach (($resp['content'] ?? []) as $block) {
            if (($block['type'] ?? '') === 'text') {
                $text .= $block['text'];
            }
        }
        $inTok = $resp['usage']['input_tokens'] ?? 0;
        $outTok = $resp['usage']['output_tokens'] ?? 0;
        $tokens = ($inTok + $outTok) ?: $this->estimateTokens($text);
        return ['text' => $text, 'tokens' => (int)$tokens];
    }
}
