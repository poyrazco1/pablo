<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class User
{
    public static function find(int $id): ?array
    {
        return Database::instance()->fetch('SELECT * FROM users WHERE id=:id AND deleted_at IS NULL', ['id' => $id]);
    }

    public static function profile(int $userId): array
    {
        $db = Database::instance();
        $p = $db->fetch('SELECT * FROM user_profiles WHERE user_id=:u', ['u' => $userId]);
        if (!$p) {
            $db->insert('user_profiles', ['user_id' => $userId]);
            $p = $db->fetch('SELECT * FROM user_profiles WHERE user_id=:u', ['u' => $userId]);
        }
        return $p ?: [];
    }

    public static function updateProfile(int $userId, array $data): void
    {
        $db = Database::instance();
        $exists = $db->fetchColumn('SELECT COUNT(*) FROM user_profiles WHERE user_id=:u', ['u' => $userId]);
        if ((int)$exists === 0) {
            $db->insert('user_profiles', array_merge(['user_id' => $userId], $data));
        } else {
            $db->update('user_profiles', $data, ['user_id' => $userId]);
        }
    }

    public static function settings(int $userId): array
    {
        $db = Database::instance();
        $s = $db->fetch('SELECT * FROM user_settings WHERE user_id=:u', ['u' => $userId]);
        if (!$s) {
            $db->insert('user_settings', ['user_id' => $userId]);
            $s = $db->fetch('SELECT * FROM user_settings WHERE user_id=:u', ['u' => $userId]);
        }
        return $s ?: [];
    }

    public static function progress(int $userId): array
    {
        $db = Database::instance();
        $p = $db->fetch('SELECT * FROM user_progress WHERE user_id=:u', ['u' => $userId]);
        if (!$p) {
            $db->insert('user_progress', ['user_id' => $userId]);
            $p = $db->fetch('SELECT * FROM user_progress WHERE user_id=:u', ['u' => $userId]);
        }
        return $p ?: [];
    }
}
