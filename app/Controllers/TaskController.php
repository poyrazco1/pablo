<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Services\Gamification;
use App\Services\TaskService;
use App\Models\ActivityLog;

final class TaskController extends Controller
{
    private const STATUSES = ['todo', 'in_progress', 'done', 'postponed', 'cancelled'];

    public function index(): string
    {
        $userId = Auth::id();
        TaskService::ensureDailyTasks($userId);
        $db = Database::instance();
        $today = date('Y-m-d');

        $todayTasks = $db->fetchAll(
            "SELECT * FROM tasks WHERE user_id=:u AND deleted_at IS NULL
             AND (due_date=:t OR due_date IS NULL OR (due_date < :t AND status IN ('todo','in_progress')))
             ORDER BY (status='done'), FIELD(priority,'yuksek','orta','dusuk'), due_date",
            ['u' => $userId, 't' => $today]
        );
        $upcoming = $db->fetchAll(
            "SELECT * FROM tasks WHERE user_id=:u AND deleted_at IS NULL AND due_date > :t AND status NOT IN ('done','cancelled')
             ORDER BY due_date LIMIT 20", ['u' => $userId, 't' => $today]
        );

        $reflection = $db->fetch('SELECT * FROM daily_reflections WHERE user_id=:u AND reflect_date=:d', ['u' => $userId, 'd' => $today]);

        $doneCount = 0; foreach ($todayTasks as $t) if ($t['status']==='done') $doneCount++;

        return $this->view('tasks/index', [
            'title'      => 'Bugünkü Görevler',
            '_active'    => 'tasks',
            'todayTasks' => $todayTasks,
            'upcoming'   => $upcoming,
            'reflection' => $reflection,
            'doneCount'  => $doneCount,
            'totalCount' => count($todayTasks),
        ]);
    }

    public function store(): string
    {
        $userId = Auth::id();
        $title = trim((string)$this->input('title', ''));
        if ($title === '') {
            if ($this->wantsJson()) return $this->json(['ok' => false, 'error' => 'Başlık gerekli'], 422);
            Session::flash('error', 'Görev başlığı gerekli.');
            $this->redirect('/tasks');
        }
        $due = $this->input('due_date') ?: date('Y-m-d');
        $id = Database::instance()->insert('tasks', [
            'user_id'     => $userId,
            'source'      => 'user',
            'title'       => $title,
            'description' => trim((string)$this->input('description', '')) ?: null,
            'category'    => trim((string)$this->input('category', 'genel')) ?: 'genel',
            'priority'    => in_array($this->input('priority'), ['dusuk','orta','yuksek'], true) ? $this->input('priority') : 'orta',
            'est_minutes' => (int)$this->input('est_minutes', 0) ?: null,
            'due_date'    => $due,
            'status'      => 'todo',
            'points'      => 5,
        ]);
        ActivityLog::record($userId, 'task_create', 'task', $id);
        if ($this->wantsJson()) return $this->json(['ok' => true, 'id' => $id]);
        Session::flash('success', 'Görev eklendi.');
        $this->redirect('/tasks');
    }

    public function updateStatus(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $task = $db->fetch('SELECT * FROM tasks WHERE id=:id AND deleted_at IS NULL', ['id' => (int)$id]);
        $this->authorizeOwnership($task);

        $status = (string)$this->input('status', 'todo');
        if (!in_array($status, self::STATUSES, true)) {
            return $this->json(['ok' => false, 'error' => 'Geçersiz durum'], 422);
        }

        $data = ['status' => $status];
        $data['result_note'] = trim((string)$this->input('result_note', $task['result_note'] ?? '')) ?: null;

        $awardedPoints = 0;
        if ($status === 'done' && $task['status'] !== 'done') {
            $data['completed_at'] = date('Y-m-d H:i:s');
            $awardedPoints = (int)$task['points'];
        } elseif ($status !== 'done') {
            $data['completed_at'] = null;
        }

        $db->update('tasks', $data, ['id' => (int)$id]);

        if ($status === 'done' && $task['status'] !== 'done') {
            Gamification::touchStreak($userId);
            ActivityLog::record($userId, 'task_done', 'task', (int)$id);
        }
        Gamification::recompute($userId);

        if ($this->wantsJson()) {
            return $this->json(['ok' => true, 'status' => $status, 'points' => $awardedPoints]);
        }
        Session::flash('success', 'Görev güncellendi.');
        $this->redirect('/tasks');
    }

    public function delete(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $task = $db->fetch('SELECT * FROM tasks WHERE id=:id AND deleted_at IS NULL', ['id' => (int)$id]);
        $this->authorizeOwnership($task);
        $db->update('tasks', ['deleted_at' => date('Y-m-d H:i:s')], ['id' => (int)$id]);
        Gamification::recompute($userId);
        if ($this->wantsJson()) return $this->json(['ok' => true]);
        Session::flash('success', 'Görev silindi.');
        $this->redirect('/tasks');
    }

    public function sevenDay(): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $started = TaskService::sevenDayStarted($userId);

        $program = [];
        if ($started) {
            // Kullanıcının gerçek görevlerini günlere göre grupla
            $tasks = $db->fetchAll(
                "SELECT * FROM tasks WHERE user_id=:u AND source='seven_day' AND deleted_at IS NULL ORDER BY day_no, id",
                ['u' => $userId]);
            foreach ($tasks as $t) { $program[(int)$t['day_no']][] = $t; }
        } else {
            // Şablon önizleme
            $templates = $db->fetchAll("SELECT * FROM task_templates WHERE program='seven_day' AND status='active' ORDER BY day_no, position");
            foreach ($templates as $t) { $program[(int)$t['day_no']][] = $t; }
        }

        return $this->view('tasks/seven_day', [
            'title'   => 'İlk 7 Gün',
            '_active' => 'seven_day',
            'started' => $started,
            'program' => $program,
        ]);
    }

    public function startSevenDay(): string
    {
        $userId = Auth::id();
        $count = TaskService::startSevenDay($userId);
        if ($count > 0) {
            ActivityLog::record($userId, 'seven_day_start', 'program', null, ['tasks' => $count]);
            Session::flash('success', "İlk 7 Gün programı başlatıldı! $count görev listene eklendi.");
        } else {
            Session::flash('info', 'İlk 7 Gün programı zaten başlatılmış.');
        }
        $this->redirect('/seven-day');
    }

    public function saveReflection(): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $today = date('Y-m-d');
        $data = [
            'completed_text' => trim((string)$this->input('completed_text', '')) ?: null,
            'struggle_text'  => trim((string)$this->input('struggle_text', '')) ?: null,
            'output_text'    => trim((string)$this->input('output_text', '')) ?: null,
            'tomorrow_text'  => trim((string)$this->input('tomorrow_text', '')) ?: null,
            'energy'         => (int)$this->input('energy', 0) ?: null,
        ];
        $existing = $db->fetch('SELECT id FROM daily_reflections WHERE user_id=:u AND reflect_date=:d', ['u' => $userId, 'd' => $today]);
        if ($existing) {
            $db->update('daily_reflections', $data, ['id' => $existing['id']]);
        } else {
            $db->insert('daily_reflections', array_merge(['user_id' => $userId, 'reflect_date' => $today], $data));
        }
        ActivityLog::record($userId, 'reflection_save', 'reflection', null);
        Session::flash('success', 'Gün sonu değerlendirmen kaydedildi.');
        $this->redirect('/tasks');
    }
}
