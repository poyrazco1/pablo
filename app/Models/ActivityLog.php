<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class ActivityLog
{
    public static function record(?int $userId, string $action, ?string $entity = null, ?int $entityId = null, ?array $meta = null): void
    {
        try {
            Database::instance()->insert('activity_logs', [
                'user_id'    => $userId,
                'action'     => $action,
                'entity'     => $entity,
                'entity_id'  => $entityId,
                'meta'       => $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (\Throwable $e) {
            error_log('[ActivityLog] ' . $e->getMessage());
        }
    }
}
