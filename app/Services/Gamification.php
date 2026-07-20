<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Config;
use App\Models\Notification;

/**
 * Gamification — Puan, seviye, seri ve rozet yönetimi.
 *
 * ÖNEMLİ (anti-cheat): Puanlar her zaman GERÇEK verilerden yeniden hesaplanır.
 * Boş sayfa açmak veya aynı görevi tekrar tekrar "tamamlamak" puan kazandırmaz;
 * yalnızca gerçek tamamlanmış dersler, geçilen quizler, biten görevler,
 * yayınlanan içerikler vb. sayılır.
 */
final class Gamification
{
    // Kaynak başına puan değerleri
    private const PTS_CONTENT_PUBLISHED = 25;
    private const PTS_WEEKLY_REVIEW     = 15;
    private const PTS_KPI               = 10;
    private const PTS_BRAND             = 5;
    private const PTS_UGC               = 20;

    /** Gerçek verilerden tüm puan/seviye/sayaç/rozet durumunu yeniden hesaplar. */
    public static function recompute(int $userId): void
    {
        $db = Database::instance();
        $counters = self::computeCounters($userId);
        $base = self::computeBasePoints($userId, $counters);

        // Sayaçları güncelle (user_progress)
        $exists = $db->fetchColumn('SELECT COUNT(*) FROM user_progress WHERE user_id = :u', ['u' => $userId]);
        $data = [
            'lessons_completed' => $counters['lessons'],
            'quizzes_passed'    => $counters['quizzes'],
            'tasks_completed'   => $counters['tasks'],
            'content_published' => $counters['content'],
            'scripts_created'   => $counters['scripts'],
            'brands_contacted'  => $counters['brands'],
            'ugc_projects'      => $counters['ugc'],
        ];
        if ((int)$exists === 0) {
            $db->insert('user_progress', array_merge(['user_id' => $userId], $data));
        } else {
            $db->update('user_progress', $data, ['user_id' => $userId]);
        }

        // Rozetleri değerlendir (döngü: yeni rozet puanı başka rozet açabilir)
        for ($i = 0; $i < 5; $i++) {
            $earned = self::earnedAchievementIds($userId);
            $achPts = self::earnedAchievementPoints($userId);
            $total = $base + $achPts;
            $awardedNew = self::awardQualifyingAchievements($userId, $counters, $total, $earned);
            if (!$awardedNew) break;
        }

        $total = $base + self::earnedAchievementPoints($userId);
        $level = self::levelForPoints($total);
        $db->update('users', ['total_points' => $total, 'level_code' => $level['code']], ['id' => $userId]);
    }

    /** Günlük seri (streak) güncelleme — gerçek bir aktivite tamamlandığında çağrılır. */
    public static function touchStreak(int $userId): void
    {
        $db = Database::instance();
        $user = $db->fetch('SELECT streak_days, last_streak_date FROM users WHERE id = :u', ['u' => $userId]);
        if (!$user) return;
        $today = date('Y-m-d');
        $last = $user['last_streak_date'] ?? null;
        if ($last === $today) return; // bugün zaten sayıldı
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $streak = ($last === $yesterday) ? ((int)$user['streak_days'] + 1) : 1;
        $db->update('users', ['streak_days' => $streak, 'last_streak_date' => $today], ['id' => $userId]);
    }

    public static function levels(): array
    {
        $json = Database::instance()->fetchColumn("SELECT setting_value FROM system_settings WHERE setting_key = 'levels_json'");
        $levels = $json ? json_decode($json, true) : [];
        return is_array($levels) ? $levels : [];
    }

    public static function levelForPoints(int $points): array
    {
        $levels = self::levels();
        $current = ['code' => 'baslangic', 'name' => 'Başlangıç', 'min_points' => 0];
        foreach ($levels as $lvl) {
            if ($points >= (int)$lvl['min_points']) {
                $current = $lvl;
            }
        }
        return $current;
    }

    /** Bir sonraki seviye ve ona ulaşmak için gereken bilgi. */
    public static function nextLevel(int $points): ?array
    {
        $levels = self::levels();
        foreach ($levels as $lvl) {
            if ($points < (int)$lvl['min_points']) {
                return $lvl;
            }
        }
        return null; // en üst seviye
    }

    // ---------------------------------------------------------------
    private static function computeCounters(int $userId): array
    {
        $db = Database::instance();
        return [
            'lessons'  => (int)$db->fetchColumn("SELECT COUNT(*) FROM lesson_progress WHERE user_id=:u AND status='completed'", ['u'=>$userId]),
            'quizzes'  => (int)$db->fetchColumn("SELECT COUNT(DISTINCT quiz_id) FROM quiz_attempts WHERE user_id=:u AND passed=1", ['u'=>$userId]),
            'tasks'    => (int)$db->fetchColumn("SELECT COUNT(*) FROM tasks WHERE user_id=:u AND status='done' AND deleted_at IS NULL", ['u'=>$userId]),
            'content'  => (int)$db->fetchColumn("SELECT COUNT(*) FROM content_calendar WHERE user_id=:u AND status='published' AND deleted_at IS NULL", ['u'=>$userId]),
            'scripts'  => (int)$db->fetchColumn("SELECT COUNT(*) FROM content_scripts WHERE user_id=:u AND deleted_at IS NULL", ['u'=>$userId]),
            'brands'   => (int)$db->fetchColumn("SELECT COUNT(*) FROM brands WHERE user_id=:u AND deleted_at IS NULL", ['u'=>$userId]),
            'ugc'      => (int)$db->fetchColumn("SELECT COUNT(*) FROM ugc_projects WHERE user_id=:u AND deleted_at IS NULL", ['u'=>$userId]),
            'reviews'  => (int)$db->fetchColumn("SELECT COUNT(*) FROM weekly_reviews WHERE user_id=:u", ['u'=>$userId]),
            'kpi'      => (int)$db->fetchColumn("SELECT COUNT(*) FROM content_metrics WHERE user_id=:u", ['u'=>$userId]),
        ];
    }

    private static function computeBasePoints(int $userId, array $counters): int
    {
        $db = Database::instance();
        $lessonPts = (int)$db->fetchColumn(
            "SELECT COALESCE(SUM(l.points),0) FROM lesson_progress lp
             JOIN lessons l ON l.id = lp.lesson_id
             WHERE lp.user_id=:u AND lp.status='completed'", ['u'=>$userId]);
        // Geçilen quizler (quiz başına bir kez)
        $quizPts = (int)$db->fetchColumn(
            "SELECT COALESCE(SUM(q.points),0) FROM quizzes q
             WHERE q.id IN (SELECT DISTINCT quiz_id FROM quiz_attempts WHERE user_id=:u AND passed=1)", ['u'=>$userId]);
        $taskPts = (int)$db->fetchColumn(
            "SELECT COALESCE(SUM(points),0) FROM tasks WHERE user_id=:u AND status='done' AND deleted_at IS NULL", ['u'=>$userId]);

        $total = $lessonPts + $quizPts + $taskPts
            + $counters['content'] * self::PTS_CONTENT_PUBLISHED
            + $counters['reviews'] * self::PTS_WEEKLY_REVIEW
            + $counters['kpi'] * self::PTS_KPI
            + $counters['brands'] * self::PTS_BRAND
            + $counters['ugc'] * self::PTS_UGC;

        return $total;
    }

    private static function earnedAchievementIds(int $userId): array
    {
        $rows = Database::instance()->fetchAll('SELECT achievement_id FROM user_achievements WHERE user_id=:u', ['u'=>$userId]);
        return array_map(fn($r) => (int)$r['achievement_id'], $rows);
    }

    private static function earnedAchievementPoints(int $userId): int
    {
        return (int)Database::instance()->fetchColumn(
            "SELECT COALESCE(SUM(a.points),0) FROM user_achievements ua
             JOIN achievements a ON a.id = ua.achievement_id WHERE ua.user_id=:u", ['u'=>$userId]);
    }

    private static function awardQualifyingAchievements(int $userId, array $counters, int $total, array $earned): bool
    {
        $db = Database::instance();
        $all = $db->fetchAll('SELECT * FROM achievements');
        $awarded = false;
        foreach ($all as $a) {
            if (in_array((int)$a['id'], $earned, true)) continue;
            if (self::qualifies($a, $counters, $total)) {
                try {
                    $db->insert('user_achievements', ['user_id' => $userId, 'achievement_id' => (int)$a['id']]);
                    Notification::create($userId, 'achievement', 'Yeni rozet: ' . $a['title'], (string)$a['description'], '/dashboard');
                    $awarded = true;
                } catch (\Throwable $e) { /* yarış durumu — yut */ }
            }
        }
        return $awarded;
    }

    private static function qualifies(array $a, array $counters, int $total): bool
    {
        $t = (int)$a['threshold'];
        return match ($a['rule_type']) {
            'points'   => $total >= $t,
            'lessons'  => $counters['lessons'] >= $t,
            'quizzes'  => $counters['quizzes'] >= $t,
            'tasks'    => $counters['tasks'] >= $t,
            'content'  => $counters['content'] >= $t,
            'brands'   => $counters['brands'] >= $t,
            'ugc'      => $counters['ugc'] >= $t,
            default    => false,
        };
    }
}
