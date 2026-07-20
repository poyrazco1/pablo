<?php
declare(strict_types=1);

namespace App\Services\AI;

/**
 * OpenAIProvider — OpenAI Chat Completions API (ve uyumlu endpointler).
 */
final class OpenAIProvider extends BaseHttpProvider
{
    public function name(): string { return 'openai'; }

    public function complete(string $systemPrompt, string $userPrompt, array $options = []): array
    {
        $url = rtrim((string)$this->config['base_url'], '/') . '/chat/completions';
        $payload = [
            'model'       => $this->model(),
            'messages'    => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userPrompt],
            ],
            'max_tokens'  => (int)($options['max_tokens'] ?? 2000),
            'temperature' => (float)($options['temperature'] ?? 0.8),
        ];
        if (!empty($options['json'])) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $resp = $this->httpPost($url, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->config['api_key'],
        ], $payload);

        $text = $resp['choices'][0]['message']['content'] ?? '';
        $tokens = $resp['usage']['total_tokens'] ?? $this->estimateTokens($text);
        return ['text' => (string)$text, 'tokens' => (int)$tokens];
    }
}
