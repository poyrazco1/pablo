<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Services\Gamification;
use App\Models\ActivityLog;

final class ContentController extends Controller
{
    public function ideas(): string
    {
        $userId = Auth::id();
        $ideas = Database::instance()->fetchAll(
            "SELECT * FROM content_ideas WHERE user_id=:u AND deleted_at IS NULL ORDER BY created_at DESC",
            ['u' => $userId]
        );
        return $this->view('content/ideas', ['title' => 'Fikirler', '_active' => 'ideas', 'ideas' => $ideas]);
    }

    public function scripts(): string
    {
        $userId = Auth::id();
        $scripts = Database::instance()->fetchAll(
            "SELECT * FROM content_scripts WHERE user_id=:u AND deleted_at IS NULL ORDER BY created_at DESC",
            ['u' => $userId]
        );
        return $this->view('content/scripts', ['title' => 'Senaryolar', '_active' => 'scripts', 'scripts' => $scripts]);
    }

    public function library(): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $q = trim((string)$this->input('q', ''));
        $platform = trim((string)$this->input('platform', ''));
        $status = trim((string)$this->input('status', ''));

        $where = ['user_id = :u', 'deleted_at IS NULL'];
        $params = ['u' => $userId];
        if ($q !== '') { $where[] = 'title LIKE :q'; $params['q'] = '%' . $q . '%'; }
        if ($platform !== '') { $where[] = 'platform = :p'; $params['p'] = $platform; }
        if ($status !== '') { $where[] = 'status = :s'; $params['s'] = $status; }
        $whereSql = implode(' AND ', $where);

        $scripts = $db->fetchAll("SELECT * FROM content_scripts WHERE $whereSql ORDER BY created_at DESC", $params);

        // Benzer içerik uyarısı: aynı başlığın birden çok kaydı
        $dupes = $db->fetchAll(
            "SELECT title, COUNT(*) c FROM content_scripts WHERE user_id=:u AND deleted_at IS NULL GROUP BY title HAVING c > 1",
            ['u' => $userId]);

        return $this->view('content/library', [
            'title'   => 'İçerik Kütüphanesi',
            '_active' => 'library',
            'scripts' => $scripts,
            'dupes'   => $dupes,
            'filters' => ['q' => $q, 'platform' => $platform, 'status' => $status],
        ]);
    }

    public function storeIdea(): string
    {
        $userId = Auth::id();
        $title = trim((string)$this->input('title', ''));
        if ($title === '') { Session::flash('error', 'Fikir başlığı gerekli.'); $this->back(); }
        $id = Database::instance()->insert('content_ideas', [
            'user_id'  => $userId,
            'title'    => $title,
            'platform' => trim((string)$this->input('platform', '')) ?: null,
            'goal'     => trim((string)$this->input('goal', '')) ?: null,
            'hook'     => trim((string)$this->input('hook', '')) ?: null,
            'notes'    => trim((string)$this->input('notes', '')) ?: null,
            'source'   => $this->input('source', 'user') === 'robot' ? 'robot' : 'user',
            'status'   => 'idea',
        ]);
        ActivityLog::record($userId, 'idea_create', 'idea', $id);
        if ($this->wantsJson()) return $this->json(['ok' => true, 'id' => $id]);
        Session::flash('success', 'Fikir kaydedildi.');
        $this->back();
    }

    public function saveScript(): string
    {
        $userId = Auth::id();
        $title = trim((string)$this->input('title', '')) ?: 'İsimsiz senaryo';
        $outputJson = (string)$this->input('output_json', '');
        // is_fallback bilgisini output ile birlikte tutuyoruz; provider bilgisini son üretimden alalım
        $isFallback = 0;
        $provider = null;
        $lastGen = Database::instance()->fetch(
            'SELECT provider, is_fallback FROM ai_generations WHERE user_id=:u ORDER BY id DESC LIMIT 1', ['u' => $userId]);
        if ($lastGen) { $isFallback = (int)$lastGen['is_fallback']; $provider = $lastGen['provider']; }

        $id = Database::instance()->insert('content_scripts', [
            'user_id'     => $userId,
            'tool'        => trim((string)$this->input('tool', 'reels_script')),
            'title'       => $title,
            'platform'    => trim((string)$this->input('platform', '')) ?: null,
            'goal'        => trim((string)$this->input('goal', '')) ?: null,
            'output_json' => $outputJson ?: null,
            'output_text' => trim((string)$this->input('output_text', '')) ?: null,
            'ai_provider' => $provider,
            'is_fallback' => $isFallback,
            'status'      => 'draft',
        ]);
        Gamification::recompute($userId);
        ActivityLog::record($userId, 'script_save', 'script', $id);
        if ($this->wantsJson()) return $this->json(['ok' => true, 'id' => $id]);
        Session::flash('success', 'Senaryo kaydedildi.');
        $this->redirect('/scripts');
    }

    public function showScript(string $id): string
    {
        $userId = Auth::id();
        $script = Database::instance()->fetch('SELECT * FROM content_scripts WHERE id=:id AND deleted_at IS NULL', ['id' => (int)$id]);
        $this->authorizeOwnership($script);
        $output = $script['output_json'] ? json_decode($script['output_json'], true) : null;
        return $this->view('content/script_detail', [
            'title'   => $script['title'],
            '_active' => 'scripts',
            'script'  => $script,
            'output'  => is_array($output) ? $output : null,
        ]);
    }

    public function updateScript(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $script = $db->fetch('SELECT * FROM content_scripts WHERE id=:id AND deleted_at IS NULL', ['id' => (int)$id]);
        $this->authorizeOwnership($script);
        $db->update('content_scripts', [
            'title'       => trim((string)$this->input('title', $script['title'])) ?: $script['title'],
            'output_text' => trim((string)$this->input('output_text', '')) ?: null,
            'status'      => trim((string)$this->input('status', $script['status'])) ?: $script['status'],
        ], ['id' => (int)$id]);
        Session::flash('success', 'Senaryo güncellendi.');
        $this->redirect('/content/script/' . (int)$id);
    }

    public function deleteScript(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $script = $db->fetch('SELECT * FROM content_scripts WHERE id=:id AND deleted_at IS NULL', ['id' => (int)$id]);
        $this->authorizeOwnership($script);
        $db->update('content_scripts', ['deleted_at' => date('Y-m-d H:i:s')], ['id' => (int)$id]);
        Gamification::recompute($userId);
        if ($this->wantsJson()) return $this->json(['ok' => true]);
        Session::flash('success', 'Senaryo silindi.');
        $this->redirect('/scripts');
    }

    public function deleteIdea(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $idea = $db->fetch('SELECT * FROM content_ideas WHERE id=:id AND deleted_at IS NULL', ['id' => (int)$id]);
        $this->authorizeOwnership($idea);
        $db->update('content_ideas', ['deleted_at' => date('Y-m-d H:i:s')], ['id' => (int)$id]);
        if ($this->wantsJson()) return $this->json(['ok' => true]);
        Session::flash('success', 'Fikir silindi.');
        $this->back();
    }

    public function ideaToCalendar(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $idea = $db->fetch('SELECT * FROM content_ideas WHERE id=:id AND deleted_at IS NULL', ['id' => (int)$id]);
        $this->authorizeOwnership($idea);
        $calId = $db->insert('content_calendar', [
            'user_id'  => $userId,
            'idea_id'  => (int)$id,
            'title'    => $idea['title'],
            'platform' => $idea['platform'],
            'goal'     => $idea['goal'],
            'status'   => 'planned',
            'publish_date' => date('Y-m-d', strtotime('+1 day')),
        ]);
        ActivityLog::record($userId, 'idea_to_calendar', 'calendar', $calId);
        Session::flash('success', 'Fikir içerik takvimine eklendi.');
        $this->redirect('/calendar');
    }

    public function ideaToTask(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $idea = $db->fetch('SELECT * FROM content_ideas WHERE id=:id AND deleted_at IS NULL', ['id' => (int)$id]);
        $this->authorizeOwnership($idea);
        $taskId = $db->insert('tasks', [
            'user_id'  => $userId,
            'source'   => 'robot',
            'title'    => 'İçerik üret: ' . $idea['title'],
            'category' => 'icerik',
            'priority' => 'orta',
            'due_date' => date('Y-m-d'),
            'status'   => 'todo',
            'points'   => 5,
        ]);
        ActivityLog::record($userId, 'idea_to_task', 'task', $taskId);
        Session::flash('success', 'Fikir göreve dönüştürüldü.');
        $this->redirect('/tasks');
    }
}
