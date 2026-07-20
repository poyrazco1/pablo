<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Notification
{
    public static function create(int $userId, string $type, string $title, string $body = '', string $link = ''): int
    {
        return Database::instance()->insert('notifications', [
            'user_id' => $userId,
            'type'    => $type,
            'title'   => $title,
            'body'    => $body,
            'link'    => $link,
        ]);
    }

    /** Aynı başlıklı okunmamış bildirim varsa tekrar oluşturma (spam önleme). */
    public static function createUnique(int $userId, string $type, string $title, string $body = '', string $link = ''): void
    {
        $exists = Database::instance()->fetchColumn(
            'SELECT COUNT(*) FROM notifications WHERE user_id = :u AND title = :t AND is_read = 0',
            ['u' => $userId, 't' => $title]
        );
        if ((int)$exists === 0) {
            self::create($userId, $type, $title, $body, $link);
        }
    }

    public static function unreadCount(int $userId): int
    {
        return (int)Database::instance()->fetchColumn(
            'SELECT COUNT(*) FROM notifications WHERE user_id = :u AND is_read = 0',
            ['u' => $userId]
        );
    }

    public static function forUser(int $userId, int $limit = 50): array
    {
        return Database::instance()->fetchAll(
            'SELECT * FROM notifications WHERE user_id = :u ORDER BY created_at DESC LIMIT ' . (int)$limit,
            ['u' => $userId]
        );
    }

    public static function markRead(int $id, int $userId): void
    {
        Database::instance()->run(
            'UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :u',
            ['id' => $id, 'u' => $userId]
        );
    }

    public static function markAllRead(int $userId): void
    {
        Database::instance()->run(
            'UPDATE notifications SET is_read = 1 WHERE user_id = :u',
            ['u' => $userId]
        );
    }
}
