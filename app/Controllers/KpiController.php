<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Services\KpiService;
use App\Services\Gamification;
use App\Models\ActivityLog;

final class KpiController extends Controller
{
    public function index(): string
    {
        $userId = Auth::id();
        $db = Database::instance();

        // Yayınlanmış içerikler (KPI girilebilir) + mevcut metrik durumu
        $contents = $db->fetchAll(
            "SELECT c.*, (SELECT COUNT(*) FROM content_metrics m WHERE m.content_id=c.id) AS has_metrics
             FROM content_calendar c WHERE c.user_id=:u AND c.deleted_at IS NULL AND c.status='published'
             ORDER BY c.publish_date DESC", ['u' => $userId]
        );
        $withMetrics = KpiService::contentWithMetrics($userId);
        $metricsByContent = [];
        foreach ($withMetrics as $wm) { $metricsByContent[$wm['id']] = $wm; }

        // Metrik girilecek içerik (formu açmak için ?content=)
        $editContentId = (int)$this->input('content', 0);
        $editMetrics = null;
        if ($editContentId) {
            $editMetrics = $db->fetch('SELECT * FROM content_metrics WHERE content_id=:c AND user_id=:u', ['c' => $editContentId, 'u' => $userId]);
        }

        return $this->view('kpi/index', [
            'title'          => 'KPI Takibi',
            '_active'        => 'kpi',
            'contents'       => $contents,
            'metricsByContent' => $metricsByContent,
            'analytics'      => KpiService::analytics($userId),
            'editContentId'  => $editContentId,
            'editMetrics'    => $editMetrics,
        ]);
    }

    public function store(): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $contentId = (int)$this->input('content_id', 0);
        $content = $db->fetch('SELECT * FROM content_calendar WHERE id=:id AND deleted_at IS NULL', ['id' => $contentId]);
        $this->authorizeOwnership($content);

        $data = [
            'views'             => (int)$this->input('views', 0),
            'reach'             => (int)$this->input('reach', 0),
            'likes'             => (int)$this->input('likes', 0),
            'comments'          => (int)$this->input('comments', 0),
            'saves'             => (int)$this->input('saves', 0),
            'shares'            => (int)$this->input('shares', 0),
            'profile_visits'    => (int)$this->input('profile_visits', 0),
            'new_followers'     => (int)$this->input('new_followers', 0),
            'link_clicks'       => (int)$this->input('link_clicks', 0),
            'avg_watch_seconds' => (float)$this->input('avg_watch_seconds', 0),
            'completion_rate'   => (float)$this->input('completion_rate', 0),
            'followers_at_post' => (int)$this->input('followers_at_post', 0),
            'recorded_at'       => $this->input('recorded_at') ?: date('Y-m-d'),
        ];

        $existing = $db->fetch('SELECT id FROM content_metrics WHERE content_id=:c AND user_id=:u', ['c' => $contentId, 'u' => $userId]);
        if ($existing) {
            $db->update('content_metrics', $data, ['id' => $existing['id']]);
        } else {
            $db->insert('content_metrics', array_merge(['user_id' => $userId, 'content_id' => $contentId], $data));
        }
        Gamification::recompute($userId);
        ActivityLog::record($userId, 'kpi_save', 'content', $contentId);
        Session::flash('success', 'KPI sonuçları kaydedildi.');
        $this->redirect('/kpi');
    }

    public function weekly(): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $weekStart = date('Y-m-d', strtotime('monday this week'));
        $current = $db->fetch('SELECT * FROM weekly_reviews WHERE user_id=:u AND week_start=:w', ['u' => $userId, 'w' => $weekStart]);
        $past = $db->fetchAll('SELECT * FROM weekly_reviews WHERE user_id=:u ORDER BY week_start DESC LIMIT 8', ['u' => $userId]);

        // Bu haftanın yayın sayısı
        $weekEnd = date('Y-m-d', strtotime('sunday this week'));
        $published = (int)$db->fetchColumn(
            "SELECT COUNT(*) FROM content_calendar WHERE user_id=:u AND status='published' AND deleted_at IS NULL AND publish_date BETWEEN :a AND :b",
            ['u' => $userId, 'a' => $weekStart, 'b' => $weekEnd]);

        return $this->view('kpi/weekly', [
            'title'     => 'Haftalık Değerlendirme',
            '_active'   => 'weekly',
            'current'   => $current,
            'past'      => $past,
            'weekStart' => $weekStart,
            'published' => $published,
        ]);
    }

    public function saveWeekly(): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $weekStart = date('Y-m-d', strtotime('monday this week'));
        $data = [
            'published_count' => (int)$this->input('published_count', 0),
            'best_content'    => trim((string)$this->input('best_content', '')) ?: null,
            'worst_content'   => trim((string)$this->input('worst_content', '')) ?: null,
            'best_hook'       => trim((string)$this->input('best_hook', '')) ?: null,
            'most_saved'      => trim((string)$this->input('most_saved', '')) ?: null,
            'most_shared'     => trim((string)$this->input('most_shared', '')) ?: null,
            'retry_next'      => trim((string)$this->input('retry_next', '')) ?: null,
            'stop_doing'      => trim((string)$this->input('stop_doing', '')) ?: null,
            'improve'         => trim((string)$this->input('improve', '')) ?: null,
        ];
        $existing = $db->fetch('SELECT id FROM weekly_reviews WHERE user_id=:u AND week_start=:w', ['u' => $userId, 'w' => $weekStart]);
        if ($existing) {
            $db->update('weekly_reviews', $data, ['id' => $existing['id']]);
        } else {
            $db->insert('weekly_reviews', array_merge(['user_id' => $userId, 'week_start' => $weekStart], $data));
        }
        Gamification::recompute($userId);
        ActivityLog::record($userId, 'weekly_review', 'review', null);

        // Robot önerisi: gelecek hafta için (retry_next temel alınarak görev üret)
        if (!empty($data['retry_next'])) {
            $db->insert('tasks', [
                'user_id' => $userId, 'source' => 'robot', 'title' => 'Bu hafta tekrar dene: ' . $data['retry_next'],
                'category' => 'icerik', 'priority' => 'orta', 'due_date' => date('Y-m-d', strtotime('+1 day')),
                'status' => 'todo', 'points' => 5,
            ]);
        }
        Session::flash('success', 'Haftalık değerlendirmen kaydedildi. Gelecek hafta için öneri görevi eklendi.');
        $this->redirect('/weekly-review');
    }

    public function reports(): string
    {
        $userId = Auth::id();
        return $this->view('kpi/reports', [
            'title'     => 'Gelişim Raporları',
            '_active'   => 'reports',
            'analytics' => KpiService::analytics($userId),
            'progress'  => \App\Models\User::progress($userId),
        ]);
    }
}
