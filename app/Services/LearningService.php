<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * LearningService — Modül/ders ilerleme hesaplamaları.
 * Dashboard, Yol Haritası ve Rehber ekranlarınca paylaşılır.
 */
final class LearningService
{
    /** Yayınlanmış modülleri, kullanıcı ilerlemesiyle birlikte döndürür. */
    public static function modulesWithProgress(int $userId): array
    {
        $db = Database::instance();
        $modules = $db->fetchAll(
            "SELECT * FROM learning_modules WHERE status='published' AND deleted_at IS NULL ORDER BY position"
        );

        $result = [];
        $prevCompleted = true; // ilk modül daima açık
        foreach ($modules as $m) {
            $lessons = $db->fetchAll(
                "SELECT id FROM lessons WHERE module_id=:m AND status='published' AND deleted_at IS NULL ORDER BY position",
                ['m' => $m['id']]
            );
            $lessonIds = array_map(fn($l) => (int)$l['id'], $lessons);
            $totalLessons = count($lessonIds);
            $done = 0;
            if ($totalLessons > 0) {
                $in = implode(',', array_fill(0, $totalLessons, '?'));
                $params = array_merge([$userId], $lessonIds);
                $done = (int)$db->run(
                    "SELECT COUNT(*) FROM lesson_progress WHERE user_id=? AND status='completed' AND lesson_id IN ($in)",
                    $params
                )->fetchColumn();
            }
            $percent = $totalLessons > 0 ? (int)round($done / $totalLessons * 100) : 0;

            // Quiz durumu
            $quiz = $db->fetch("SELECT * FROM quizzes WHERE module_id=:m AND status='published' AND deleted_at IS NULL LIMIT 1", ['m' => $m['id']]);
            $quizBest = null;
            $quizPassed = false;
            if ($quiz) {
                $quizBest = $db->fetchColumn("SELECT MAX(score) FROM quiz_attempts WHERE user_id=:u AND quiz_id=:q", ['u'=>$userId,'q'=>$quiz['id']]);
                $quizPassed = (int)$db->fetchColumn("SELECT COUNT(*) FROM quiz_attempts WHERE user_id=:u AND quiz_id=:q AND passed=1", ['u'=>$userId,'q'=>$quiz['id']]) > 0;
            }

            // Kilit durumu: önceki modül tamamlanmadıysa kilitli (öneri amaçlı)
            $locked = !$prevCompleted;

            // Durum belirleme
            if ($totalLessons === 0) {
                $status = 'basla';
            } elseif ($done === 0) {
                $status = $locked ? 'locked' : 'not_started';
            } elseif ($done < $totalLessons) {
                $status = 'in_progress';
            } elseif ($quiz && !$quizPassed) {
                $status = 'quiz_waiting';
            } else {
                $status = 'completed';
            }

            $moduleComplete = ($totalLessons > 0 && $done === $totalLessons && (!$quiz || $quizPassed));

            $result[] = array_merge($m, [
                'total_lessons' => $totalLessons,
                'done_lessons'  => $done,
                'percent'       => $percent,
                'quiz'          => $quiz,
                'quiz_best'     => $quizBest !== null ? (int)$quizBest : null,
                'quiz_passed'   => $quizPassed,
                'locked'        => $locked,
                'status'        => $status,
                'complete'      => $moduleComplete,
            ]);

            $prevCompleted = $moduleComplete;
        }
        return $result;
    }

    public static function overallProgress(int $userId): array
    {
        $db = Database::instance();
        $total = (int)$db->fetchColumn(
            "SELECT COUNT(*) FROM lessons l JOIN learning_modules m ON m.id=l.module_id
             WHERE l.status='published' AND l.deleted_at IS NULL AND m.status='published' AND m.deleted_at IS NULL"
        );
        $done = (int)$db->fetchColumn(
            "SELECT COUNT(*) FROM lesson_progress lp JOIN lessons l ON l.id=lp.lesson_id
             WHERE lp.user_id=:u AND lp.status='completed' AND l.deleted_at IS NULL",
            ['u' => $userId]
        );
        return [
            'total'   => $total,
            'done'    => $done,
            'percent' => $total > 0 ? (int)round($done / $total * 100) : 0,
        ];
    }

    /** Kaldığı yerden devam edilecek dersi bulur. */
    public static function continueLesson(int $userId): ?array
    {
        $db = Database::instance();
        // Önce devam eden bir ders
        $inProgress = $db->fetch(
            "SELECT l.*, m.title AS module_title, m.id AS mid FROM lesson_progress lp
             JOIN lessons l ON l.id=lp.lesson_id
             JOIN learning_modules m ON m.id=l.module_id
             WHERE lp.user_id=:u AND lp.status='in_progress'
             ORDER BY lp.updated_at DESC LIMIT 1", ['u' => $userId]);
        if ($inProgress) return $inProgress;

        // Yoksa tamamlanmamış ilk ders (sıraya göre)
        return $db->fetch(
            "SELECT l.*, m.title AS module_title, m.id AS mid FROM lessons l
             JOIN learning_modules m ON m.id=l.module_id
             WHERE l.status='published' AND l.deleted_at IS NULL AND m.status='published'
             AND l.id NOT IN (SELECT lesson_id FROM lesson_progress WHERE user_id=:u AND status='completed')
             ORDER BY m.position, l.position LIMIT 1", ['u' => $userId]);
    }
}
