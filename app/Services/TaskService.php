<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * TaskService — Günlük görev üretimi ve 7 günlük program başlatma.
 * Görevler üç kaynaktan gelir: rehber (daily şablonlar), kullanıcı, robot.
 */
final class TaskService
{
    /** Bugüne ait rehber önerisi günlük görevler yoksa oluşturur (günde bir kez). */
    public static function ensureDailyTasks(int $userId): void
    {
        $db = Database::instance();
        $today = date('Y-m-d');
        $templates = $db->fetchAll("SELECT * FROM task_templates WHERE program='daily' AND status='active' ORDER BY position");

        foreach ($templates as $tpl) {
            $exists = $db->fetchColumn(
                'SELECT COUNT(*) FROM tasks WHERE user_id=:u AND template_id=:t AND due_date=:d AND deleted_at IS NULL',
                ['u' => $userId, 't' => $tpl['id'], 'd' => $today]
            );
            if ((int)$exists > 0) continue;

            $db->insert('tasks', [
                'user_id'     => $userId,
                'template_id' => $tpl['id'],
                'module_id'   => $tpl['module_id'],
                'source'      => 'guide',
                'title'       => $tpl['title'],
                'description' => $tpl['description'],
                'category'    => $tpl['category'],
                'priority'    => $tpl['priority'],
                'est_minutes' => $tpl['est_minutes'],
                'due_date'    => $today,
                'status'      => 'todo',
                'points'      => 5,
            ]);
        }
    }

    /** İlk 7 gün programını kullanıcının görev listesine ekler (bir kez). */
    public static function startSevenDay(int $userId): int
    {
        $db = Database::instance();
        // Zaten başlatılmış mı?
        $started = $db->fetchColumn(
            "SELECT COUNT(*) FROM tasks WHERE user_id=:u AND source='seven_day' AND deleted_at IS NULL",
            ['u' => $userId]
        );
        if ((int)$started > 0) {
            return 0;
        }

        $templates = $db->fetchAll("SELECT * FROM task_templates WHERE program='seven_day' AND status='active' ORDER BY day_no, position");
        $count = 0;
        $start = new \DateTime('today');
        foreach ($templates as $tpl) {
            $due = (clone $start)->modify('+' . ((int)$tpl['day_no'] - 1) . ' days');
            $db->insert('tasks', [
                'user_id'     => $userId,
                'template_id' => $tpl['id'],
                'module_id'   => $tpl['module_id'],
                'source'      => 'seven_day',
                'title'       => $tpl['title'],
                'description' => $tpl['description'],
                'category'    => $tpl['category'],
                'priority'    => $tpl['priority'],
                'est_minutes' => $tpl['est_minutes'],
                'due_date'    => $due->format('Y-m-d'),
                'day_no'      => $tpl['day_no'],
                'status'      => 'todo',
                'points'      => 10,
            ]);
            $count++;
        }
        return $count;
    }

    public static function sevenDayStarted(int $userId): bool
    {
        return (int)Database::instance()->fetchColumn(
            "SELECT COUNT(*) FROM tasks WHERE user_id=:u AND source='seven_day' AND deleted_at IS NULL",
            ['u' => $userId]
        ) > 0;
    }
}
