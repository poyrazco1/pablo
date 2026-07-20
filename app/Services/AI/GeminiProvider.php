<?php
declare(strict_types=1);

namespace App\Services\AI;

/**
 * GeminiProvider — Google Gemini generateContent API.
 */
final class GeminiProvider extends BaseHttpProvider
{
    public function name(): string { return 'gemini'; }

    public function complete(string $systemPrompt, string $userPrompt, array $options = []): array
    {
        $model = $this->model();
        $url = rtrim((string)$this->config['base_url'], '/') . '/models/' . $model . ':generateContent?key=' . urlencode((string)$this->config['api_key']);

        if (!empty($options['json'])) {
            $userPrompt .= "\n\nYalnızca geçerli JSON döndür.";
        }

        $payload = [
            'system_instruction' => ['parts' => [['text' => $systemPrompt]]],
            'contents' => [
                ['role' => 'user', 'parts' => [['text' => $userPrompt]]],
            ],
            'generationConfig' => [
                'maxOutputTokens' => (int)($options['max_tokens'] ?? 2000),
                'temperature'     => (float)($options['temperature'] ?? 0.8),
            ],
        ];
        if (!empty($options['json'])) {
            $payload['generationConfig']['responseMimeType'] = 'application/json';
        }

        $resp = $this->httpPost($url, ['Content-Type: application/json'], $payload);

        $text = '';
        foreach (($resp['candidates'][0]['content']['parts'] ?? []) as $part) {
            $text .= $part['text'] ?? '';
        }
        $tokens = $resp['usageMetadata']['totalTokenCount'] ?? $this->estimateTokens($text);
        return ['text' => $text, 'tokens' => (int)$tokens];
    }
}
