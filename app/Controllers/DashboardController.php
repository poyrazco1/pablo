<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Models\User;
use App\Services\Gamification;
use App\Services\LearningService;
use App\Services\TaskService;
use App\Services\NotificationService;

final class DashboardController extends Controller
{
    public function index(): string
    {
        $userId = Auth::id();
        $user = Auth::user();
        $db = Database::instance();

        // Gerçek verilerden ilerlemeyi ve bildirimleri tazele
        Gamification::recompute($userId);
        TaskService::ensureDailyTasks($userId);
        NotificationService::generateFor($userId);
        $user = User::find($userId); // güncel puan/seviye

        $profile = User::profile($userId);
        $progress = User::progress($userId);
        $overall = LearningService::overallProgress($userId);
        $continue = LearningService::continueLesson($userId);
        $level = Gamification::levelForPoints((int)$user['total_points']);
        $nextLevel = Gamification::nextLevel((int)$user['total_points']);

        // Bugünkü görevler
        $today = date('Y-m-d');
        $todayTasks = $db->fetchAll(
            "SELECT * FROM tasks WHERE user_id=:u AND deleted_at IS NULL
             AND (due_date=:today OR (due_date IS NULL AND status IN ('todo','in_progress')) OR (due_date < :today AND status IN ('todo','in_progress')))
             ORDER BY (status='done'), FIELD(priority,'yuksek','orta','dusuk'), due_date LIMIT 8",
            ['u' => $userId, 'today' => $today]
        );
        $todayDone = 0;
        foreach ($todayTasks as $t) { if ($t['status'] === 'done') $todayDone++; }

        // Bu haftanın içerik planı (durum sayıları)
        $weekStart = date('Y-m-d', strtotime('monday this week'));
        $weekEnd = date('Y-m-d', strtotime('sunday this week'));
        $planCounts = [];
        $statuses = ['idea'=>'Fikir','planned'=>'Planlandı','to_shoot'=>'Çekilecek','editing'=>'Düzenlenecek','ready'=>'Yayına hazır','published'=>'Yayınlandı'];
        foreach ($statuses as $key => $label) {
            $planCounts[$key] = [
                'label' => $label,
                'count' => (int)$db->fetchColumn(
                    "SELECT COUNT(*) FROM content_calendar WHERE user_id=:u AND status=:s AND deleted_at IS NULL",
                    ['u' => $userId, 's' => $key]
                ),
            ];
        }

        // Bu hafta yayınlanan içerik sayısı (haftalık hedefe karşı)
        $weekPublished = (int)$db->fetchColumn(
            "SELECT COUNT(*) FROM content_calendar WHERE user_id=:u AND status='published' AND deleted_at IS NULL AND publish_date BETWEEN :a AND :b",
            ['u' => $userId, 'a' => $weekStart, 'b' => $weekEnd]
        );

        // Bekleyen quizler (modül dersleri bitmiş ama quiz geçilmemiş)
        $pendingQuizzes = $db->fetchAll(
            "SELECT q.* FROM quizzes q
             WHERE q.status='published' AND q.deleted_at IS NULL
             AND q.id NOT IN (SELECT quiz_id FROM quiz_attempts WHERE user_id=:u AND passed=1)
             ORDER BY q.id LIMIT 3", ['u' => $userId]);

        // Son 30 gün gelişimi (tamamlanan görev + yayınlanan içerik)
        $since = date('Y-m-d H:i:s', strtotime('-30 days'));
        $last30 = [
            'tasks'   => (int)$db->fetchColumn("SELECT COUNT(*) FROM tasks WHERE user_id=:u AND status='done' AND completed_at >= :s", ['u'=>$userId,'s'=>$since]),
            'content' => (int)$db->fetchColumn("SELECT COUNT(*) FROM content_calendar WHERE user_id=:u AND status='published' AND updated_at >= :s AND deleted_at IS NULL", ['u'=>$userId,'s'=>$since]),
            'lessons' => (int)$db->fetchColumn("SELECT COUNT(*) FROM lesson_progress WHERE user_id=:u AND status='completed' AND completed_at >= :s", ['u'=>$userId,'s'=>$since]),
        ];

        // Yaklaşan takip tarihleri (markalar)
        $followups = $db->fetchAll(
            "SELECT * FROM brands WHERE user_id=:u AND deleted_at IS NULL AND followup_date IS NOT NULL AND followup_date <= :d
             ORDER BY followup_date LIMIT 5", ['u'=>$userId, 'd'=>date('Y-m-d', strtotime('+3 days'))]);

        return $this->view('dashboard/index', [
            'title'          => 'Panel',
            '_active'        => 'dashboard',
            'user'           => $user,
            'profile'        => $profile,
            'progress'       => $progress,
            'overall'        => $overall,
            'continue'       => $continue,
            'level'          => $level,
            'nextLevel'      => $nextLevel,
            'todayTasks'     => $todayTasks,
            'todayDone'      => $todayDone,
            'planCounts'     => $planCounts,
            'weekPublished'  => $weekPublished,
            'weekGoal'       => (int)($profile['weekly_post_goal'] ?? 0),
            'pendingQuizzes' => $pendingQuizzes,
            'last30'         => $last30,
            'followups'      => $followups,
        ]);
    }
}
