<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Services\Gamification;
use App\Models\ActivityLog;

final class CalendarController extends Controller
{
    public const STATUSES = [
        'idea'        => 'Fikir',
        'planned'     => 'Planlandı',
        'script_ready'=> 'Senaryo hazır',
        'to_shoot'    => 'Çekilecek',
        'shot'        => 'Çekildi',
        'editing'     => 'Düzenleniyor',
        'review'      => 'Onay bekliyor',
        'ready'       => 'Yayına hazır',
        'published'   => 'Yayınlandı',
        'cancelled'   => 'İptal edildi',
    ];

    public function index(): string
    {
        $userId = Auth::id();
        $db = Database::instance();

        $month = (string)$this->input('month', date('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = date('Y-m');
        $first = $month . '-01';
        $start = date('Y-m-d', strtotime('monday this week', strtotime($first)));
        // Takvim ızgarası: ayın ilk gününün haftası başından 6 hafta
        $gridStart = date('Y-m-d', strtotime('last monday', strtotime($first) + 86400));
        $gridEnd = date('Y-m-d', strtotime($gridStart . ' +41 days'));

        $events = $db->fetchAll(
            "SELECT * FROM content_calendar WHERE user_id=:u AND deleted_at IS NULL AND publish_date BETWEEN :a AND :b ORDER BY publish_time",
            ['u' => $userId, 'a' => $gridStart, 'b' => $gridEnd]
        );
        $byDate = [];
        foreach ($events as $ev) { $byDate[$ev['publish_date']][] = $ev; }

        // Robottan gelen prefill
        $prefill = null;
        $fromScript = (int)$this->input('from_script', 0);
        if ($fromScript) {
            $sc = $db->fetch('SELECT * FROM content_scripts WHERE id=:id AND user_id=:u AND deleted_at IS NULL', ['id' => $fromScript, 'u' => $userId]);
            if ($sc) $prefill = ['script_id' => $fromScript, 'title' => $sc['title'], 'platform' => $sc['platform'], 'goal' => $sc['goal']];
        }

        $pillars = $db->fetchAll('SELECT id, name FROM content_pillars WHERE user_id=:u AND deleted_at IS NULL ORDER BY name', ['u' => $userId]);

        return $this->view('calendar/index', [
            'title'     => 'İçerik Takvimi',
            '_active'   => 'calendar',
            'month'     => $month,
            'gridStart' => $gridStart,
            'byDate'    => $byDate,
            'statuses'  => self::STATUSES,
            'prefill'   => $prefill,
            'pillars'   => $pillars,
        ]);
    }

    public function kanban(): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $all = $db->fetchAll("SELECT * FROM content_calendar WHERE user_id=:u AND deleted_at IS NULL ORDER BY publish_date", ['u' => $userId]);
        $columns = [];
        foreach (self::STATUSES as $key => $label) { $columns[$key] = ['label' => $label, 'items' => []]; }
        foreach ($all as $c) {
            $st = isset($columns[$c['status']]) ? $c['status'] : 'idea';
            $columns[$st]['items'][] = $c;
        }
        $pillars = $db->fetchAll('SELECT id, name FROM content_pillars WHERE user_id=:u AND deleted_at IS NULL ORDER BY name', ['u' => $userId]);
        return $this->view('calendar/kanban', [
            'title'   => 'Kanban',
            '_active' => 'kanban',
            'columns' => $columns,
            'statuses'=> self::STATUSES,
            'pillars' => $pillars,
        ]);
    }

    public function store(): string
    {
        $userId = Auth::id();
        $title = trim((string)$this->input('title', ''));
        if ($title === '') { Session::flash('error', 'Başlık gerekli.'); $this->back(); }
        $status = (string)$this->input('status', 'planned');
        if (!isset(self::STATUSES[$status])) $status = 'planned';

        $id = Database::instance()->insert('content_calendar', [
            'user_id'      => $userId,
            'script_id'    => (int)$this->input('script_id', 0) ?: null,
            'pillar_id'    => (int)$this->input('pillar_id', 0) ?: null,
            'title'        => $title,
            'platform'     => trim((string)$this->input('platform', '')) ?: null,
            'format'       => trim((string)$this->input('format', '')) ?: null,
            'goal'         => trim((string)$this->input('goal', '')) ?: null,
            'publish_date' => $this->input('publish_date') ?: null,
            'publish_time' => $this->input('publish_time') ?: null,
            'status'       => $status,
            'caption'      => trim((string)$this->input('caption', '')) ?: null,
            'cta'          => trim((string)$this->input('cta', '')) ?: null,
            'shoot_note'   => trim((string)$this->input('shoot_note', '')) ?: null,
            'is_collab'    => !empty($this->input('is_collab')) ? 1 : 0,
        ]);
        Gamification::recompute($userId);
        ActivityLog::record($userId, 'calendar_create', 'calendar', $id);
        if ($this->wantsJson()) return $this->json(['ok' => true, 'id' => $id]);
        Session::flash('success', 'İçerik takvime eklendi.');
        $this->redirect('/calendar?month=' . ($this->input('publish_date') ? substr((string)$this->input('publish_date'), 0, 7) : date('Y-m')));
    }

    public function update(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $item = $db->fetch('SELECT * FROM content_calendar WHERE id=:id AND deleted_at IS NULL', ['id' => (int)$id]);
        $this->authorizeOwnership($item);

        // Sürükle-bırak ile yalnızca tarih taşıma (diğer alanlara dokunma)
        if ($this->input('_only') === 'date') {
            $db->update('content_calendar', ['publish_date' => $this->input('publish_date') ?: null], ['id' => (int)$id]);
            return $this->json(['ok' => true]);
        }

        $status = (string)$this->input('status', $item['status']);
        if (!isset(self::STATUSES[$status])) $status = $item['status'];

        $db->update('content_calendar', [
            'title'        => trim((string)$this->input('title', $item['title'])) ?: $item['title'],
            'platform'     => trim((string)$this->input('platform', '')) ?: null,
            'format'       => trim((string)$this->input('format', '')) ?: null,
            'goal'         => trim((string)$this->input('goal', '')) ?: null,
            'publish_date' => $this->input('publish_date') ?: null,
            'publish_time' => $this->input('publish_time') ?: null,
            'status'       => $status,
            'caption'      => trim((string)$this->input('caption', '')) ?: null,
            'cta'          => trim((string)$this->input('cta', '')) ?: null,
            'shoot_note'   => trim((string)$this->input('shoot_note', '')) ?: null,
            'published_url'=> trim((string)$this->input('published_url', '')) ?: null,
            'is_collab'    => !empty($this->input('is_collab')) ? 1 : 0,
        ], ['id' => (int)$id]);
        Gamification::recompute($userId);
        if ($this->wantsJson()) return $this->json(['ok' => true]);
        Session::flash('success', 'İçerik güncellendi.');
        $this->redirect('/calendar');
    }

    public function updateStatus(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $item = $db->fetch('SELECT * FROM content_calendar WHERE id=:id AND deleted_at IS NULL', ['id' => (int)$id]);
        $this->authorizeOwnership($item);
        $status = (string)$this->input('status', '');
        if (!isset(self::STATUSES[$status])) return $this->json(['ok' => false, 'error' => 'Geçersiz durum'], 422);
        $db->update('content_calendar', ['status' => $status], ['id' => (int)$id]);
        Gamification::recompute($userId);
        return $this->json(['ok' => true, 'status' => $status]);
    }

    public function delete(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $item = $db->fetch('SELECT * FROM content_calendar WHERE id=:id AND deleted_at IS NULL', ['id' => (int)$id]);
        $this->authorizeOwnership($item);
        $db->update('content_calendar', ['deleted_at' => date('Y-m-d H:i:s')], ['id' => (int)$id]);
        Gamification::recompute($userId);
        if ($this->wantsJson()) return $this->json(['ok' => true]);
        Session::flash('success', 'İçerik silindi.');
        $this->redirect('/calendar');
    }
}
