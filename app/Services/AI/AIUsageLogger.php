<?php
declare(strict_types=1);

namespace App\Services\AI;

use App\Core\Database;

/**
 * AIUsageLogger — Yapay zekâ kullanım kayıtlarını tutar (spec §12).
 */
final class AIUsageLogger
{
    public static function log(
        ?int $userId,
        string $toolKey,
        ?string $provider,
        ?string $model,
        string $status,          // success | error | fallback
        int $tokens = 0,
        ?string $error = null
    ): void {
        try {
            Database::instance()->insert('ai_usage_logs', [
                'user_id'         => $userId,
                'tool_key'        => $toolKey,
                'provider'        => $provider,
                'model'           => $model,
                'status'          => $status,
                'tokens_estimate' => $tokens,
                'error_message'   => $error,
            ]);
        } catch (\Throwable $e) {
            error_log('[AIUsageLogger] ' . $e->getMessage());
        }
    }
}
