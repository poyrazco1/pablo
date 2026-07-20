<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Notification;

/**
 * NotificationService — Koşullara göre akıllı bildirim üretir (spec §23).
 * Aynı okunmamış bildirim varsa tekrar üretmez (spam önleme).
 */
final class NotificationService
{
    public static function generateFor(int $userId): void
    {
        $db = Database::instance();
        $today = date('Y-m-d');

        // 1) Bekleyen quiz
        $pendingQuiz = (int)$db->fetchColumn(
            "SELECT COUNT(*) FROM quizzes q WHERE q.status='published' AND q.deleted_at IS NULL
             AND q.id NOT IN (SELECT quiz_id FROM quiz_attempts WHERE user_id=:u AND passed=1)
             AND q.module_id IN (
                SELECT m.id FROM learning_modules m
                WHERE (SELECT COUNT(*) FROM lessons l WHERE l.module_id=m.id AND l.status='published' AND l.deleted_at IS NULL) > 0
                AND (SELECT COUNT(*) FROM lessons l WHERE l.module_id=m.id AND l.status='published' AND l.deleted_at IS NULL) =
                    (SELECT COUNT(*) FROM lesson_progress lp JOIN lessons l ON l.id=lp.lesson_id WHERE l.module_id=m.id AND lp.user_id=:u AND lp.status='completed')
             )", ['u' => $userId]);
        if ($pendingQuiz > 0) {
            Notification::createUnique($userId, 'quiz', 'Quiz seni bekliyor', 'Bir modülü bitirdin — quizini çözerek puan kazan.', '/quizzes');
        }

        // 2) İçerik yayın saati yaklaşıyor (bugün yayına hazır)
        $dueToday = (int)$db->fetchColumn(
            "SELECT COUNT(*) FROM content_calendar WHERE user_id=:u AND deleted_at IS NULL AND publish_date=:d AND status IN ('ready','review','to_shoot','editing')",
            ['u' => $userId, 'd' => $today]);
        if ($dueToday > 0) {
            Notification::createUnique($userId, 'calendar', 'Bugün yayın planın var', "$dueToday içeriğin bugün için planlı. Takvimini kontrol et.", '/calendar');
        }

        // 3) Marka takip tarihi geldi
        $followDue = (int)$db->fetchColumn(
            "SELECT COUNT(*) FROM brands WHERE user_id=:u AND deleted_at IS NULL AND followup_date IS NOT NULL AND followup_date <= :d",
            ['u' => $userId, 'd' => $today]);
        if ($followDue > 0) {
            Notification::createUnique($userId, 'brand', 'Marka takip zamanı', "$followDue marka için takip tarihi geldi.", '/brands/followups');
        }

        // 4) 3 gündür görev tamamlanmadı
        $lastDone = $db->fetchColumn("SELECT MAX(completed_at) FROM tasks WHERE user_id=:u AND status='done'", ['u' => $userId]);
        if ($lastDone && strtotime($lastDone) < strtotime('-3 days')) {
            Notification::createUnique($userId, 'warn', '3 gündür görev tamamlamadın', 'Küçük bir adım bile seriyi canlı tutar. Bugünkü görevlerine göz at.', '/tasks');
        }

        // 5) KPI verisi girilmeyen yayınlanmış içerik
        $missingKpi = (int)$db->fetchColumn(
            "SELECT COUNT(*) FROM content_calendar c WHERE c.user_id=:u AND c.status='published' AND c.deleted_at IS NULL
             AND NOT EXISTS (SELECT 1 FROM content_metrics m WHERE m.content_id=c.id)", ['u' => $userId]);
        if ($missingKpi > 0) {
            Notification::createUnique($userId, 'kpi', 'KPI verisi eksik içerik var', "$missingKpi yayınlanmış içeriğin sonucu girilmemiş.", '/kpi');
        }

        // 6) İçerik stoğu azalıyor (yayına hazır < 2)
        $ready = (int)$db->fetchColumn("SELECT COUNT(*) FROM content_calendar WHERE user_id=:u AND status='ready' AND deleted_at IS NULL", ['u' => $userId]);
        $anyContent = (int)$db->fetchColumn("SELECT COUNT(*) FROM content_calendar WHERE user_id=:u AND deleted_at IS NULL", ['u' => $userId]);
        if ($anyContent > 0 && $ready < 2) {
            Notification::createUnique($userId, 'info', 'İçerik stoğun azalıyor', 'Yayına hazır içerik sayın düşük. Bir çekim planı yapmayı düşün.', '/robot/weekly_shoot_plan');
        }

        // 7) Haftalık değerlendirme zamanı (hafta sonu ve bu hafta yapılmadıysa)
        $dow = (int)date('N');
        if ($dow >= 6) {
            $weekStart = date('Y-m-d', strtotime('monday this week'));
            $hasReview = (int)$db->fetchColumn("SELECT COUNT(*) FROM weekly_reviews WHERE user_id=:u AND week_start=:w", ['u'=>$userId,'w'=>$weekStart]);
            if ($hasReview === 0) {
                Notification::createUnique($userId, 'info', 'Haftalık değerlendirme zamanı', 'Bu haftayı değerlendir ve gelecek hafta için öneriler al.', '/weekly-review');
            }
        }
    }
}
