<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Services\LearningService;
use App\Services\Gamification;
use App\Models\ActivityLog;

final class LearningController extends Controller
{
    public function roadmap(): string
    {
        $userId = Auth::id();
        $modules = LearningService::modulesWithProgress($userId);
        $overall = LearningService::overallProgress($userId);
        return $this->view('learning/roadmap', [
            'title'   => 'Yol Haritam',
            '_active' => 'roadmap',
            'modules' => $modules,
            'overall' => $overall,
        ]);
    }

    public function modules(): string
    {
        $userId = Auth::id();
        $modules = LearningService::modulesWithProgress($userId);
        $overall = LearningService::overallProgress($userId);
        return $this->view('learning/modules', [
            'title'   => 'Rehber',
            '_active' => 'guide',
            'modules' => $modules,
            'overall' => $overall,
        ]);
    }

    public function module(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $module = $db->fetch("SELECT * FROM learning_modules WHERE id=:id AND status='published' AND deleted_at IS NULL", ['id' => (int)$id]);
        if (!$module) {
            http_response_code(404);
            return (new ErrorController())->notFound();
        }
        $lessons = $db->fetchAll(
            "SELECT l.*, lp.status AS progress_status FROM lessons l
             LEFT JOIN lesson_progress lp ON lp.lesson_id=l.id AND lp.user_id=:u
             WHERE l.module_id=:m AND l.status='published' AND l.deleted_at IS NULL ORDER BY l.position",
            ['u' => $userId, 'm' => (int)$id]
        );
        $quiz = $db->fetch("SELECT * FROM quizzes WHERE module_id=:m AND status='published' AND deleted_at IS NULL LIMIT 1", ['m' => (int)$id]);
        $quizBest = null; $quizPassed = false;
        if ($quiz) {
            $quizBest = $db->fetchColumn("SELECT MAX(score) FROM quiz_attempts WHERE user_id=:u AND quiz_id=:q", ['u'=>$userId,'q'=>$quiz['id']]);
            $quizPassed = (int)$db->fetchColumn("SELECT COUNT(*) FROM quiz_attempts WHERE user_id=:u AND quiz_id=:q AND passed=1", ['u'=>$userId,'q'=>$quiz['id']]) > 0;
        }
        return $this->view('learning/module', [
            'title'      => $module['title'],
            '_active'    => 'guide',
            'module'     => $module,
            'lessons'    => $lessons,
            'quiz'       => $quiz,
            'quizBest'   => $quizBest !== null ? (int)$quizBest : null,
            'quizPassed' => $quizPassed,
        ]);
    }

    public function lesson(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $lesson = $db->fetch(
            "SELECT l.*, m.title AS module_title, m.id AS module_id FROM lessons l
             JOIN learning_modules m ON m.id=l.module_id
             WHERE l.id=:id AND l.status='published' AND l.deleted_at IS NULL", ['id' => (int)$id]
        );
        if (!$lesson) {
            http_response_code(404);
            return (new ErrorController())->notFound();
        }

        // İlerleme kaydını al/oluştur (görüntülemede "devam ediyor")
        $progress = $db->fetch('SELECT * FROM lesson_progress WHERE user_id=:u AND lesson_id=:l', ['u' => $userId, 'l' => (int)$id]);
        if (!$progress) {
            $db->insert('lesson_progress', ['user_id' => $userId, 'lesson_id' => (int)$id, 'status' => 'in_progress']);
            $progress = $db->fetch('SELECT * FROM lesson_progress WHERE user_id=:u AND lesson_id=:l', ['u' => $userId, 'l' => (int)$id]);
        } elseif ($progress['status'] === 'not_started') {
            $db->update('lesson_progress', ['status' => 'in_progress'], ['id' => $progress['id']]);
        }

        // Bu modülün dersleri (içindekiler + navigasyon)
        $siblings = $db->fetchAll(
            "SELECT id, title, position FROM lessons WHERE module_id=:m AND status='published' AND deleted_at IS NULL ORDER BY position",
            ['m' => $lesson['module_id']]
        );
        $prev = null; $next = null;
        foreach ($siblings as $i => $s) {
            if ((int)$s['id'] === (int)$id) {
                $prev = $siblings[$i - 1] ?? null;
                $next = $siblings[$i + 1] ?? null;
            }
        }
        // Notlar
        $notes = $db->fetchAll('SELECT * FROM user_notes WHERE user_id=:u AND lesson_id=:l ORDER BY created_at DESC', ['u' => $userId, 'l' => (int)$id]);

        return $this->view('learning/lesson', [
            'title'    => $lesson['title'],
            '_active'  => 'guide',
            'lesson'   => $lesson,
            'progress' => $progress,
            'siblings' => $siblings,
            'prev'     => $prev,
            'next'     => $next,
            'notes'    => $notes,
        ]);
    }

    public function complete(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $lesson = $db->fetch("SELECT * FROM lessons WHERE id=:id AND status='published' AND deleted_at IS NULL", ['id' => (int)$id]);
        if (!$lesson) return $this->json(['ok' => false], 404);

        $taskOutput = trim((string)$this->input('task_output', ''));

        $progress = $db->fetch('SELECT * FROM lesson_progress WHERE user_id=:u AND lesson_id=:l', ['u' => $userId, 'l' => (int)$id]);
        $wasCompleted = $progress && $progress['status'] === 'completed';
        $data = [
            'status'       => 'completed',
            'task_output'  => $taskOutput ?: ($progress['task_output'] ?? null),
            'completed_at' => $wasCompleted ? ($progress['completed_at']) : date('Y-m-d H:i:s'),
        ];
        if ($progress) {
            $db->update('lesson_progress', $data, ['id' => $progress['id']]);
        } else {
            $db->insert('lesson_progress', array_merge(['user_id' => $userId, 'lesson_id' => (int)$id], $data));
        }

        if (!$wasCompleted) {
            Gamification::touchStreak($userId);
            ActivityLog::record($userId, 'lesson_complete', 'lesson', (int)$id);
        }
        Gamification::recompute($userId);

        if ($this->wantsJson()) {
            return $this->json(['ok' => true, 'points' => (int)$lesson['points']]);
        }
        Session::flash('success', 'Ders tamamlandı! (+' . (int)$lesson['points'] . ' puan)');
        // Sonraki derse veya modüle dön
        $next = $db->fetch("SELECT id FROM lessons WHERE module_id=:m AND position > :p AND status='published' AND deleted_at IS NULL ORDER BY position LIMIT 1",
            ['m' => $lesson['module_id'], 'p' => $lesson['position']]);
        $this->redirect($next ? '/lessons/' . (int)$next['id'] : '/modules/' . (int)$lesson['module_id']);
    }

    public function saveProgress(string $id): string
    {
        $userId = Auth::id();
        $pos = max(0, min(100, (int)$this->input('scroll_pos', 0)));
        $db = Database::instance();
        $progress = $db->fetch('SELECT id FROM lesson_progress WHERE user_id=:u AND lesson_id=:l', ['u' => $userId, 'l' => (int)$id]);
        if ($progress) {
            $db->update('lesson_progress', ['scroll_pos' => $pos], ['id' => $progress['id']]);
        }
        return $this->json(['ok' => true]);
    }

    public function saveNote(string $id): string
    {
        $userId = Auth::id();
        $body = trim((string)$this->input('body', ''));
        if ($body === '') {
            if ($this->wantsJson()) return $this->json(['ok' => false, 'error' => 'Boş not kaydedilemez'], 422);
            $this->back();
        }
        $noteId = Database::instance()->insert('user_notes', [
            'user_id'   => $userId,
            'lesson_id' => (int)$id ?: null,
            'title'     => trim((string)$this->input('title', '')) ?: null,
            'body'      => $body,
        ]);
        ActivityLog::record($userId, 'note_create', 'note', $noteId);
        if ($this->wantsJson()) return $this->json(['ok' => true, 'id' => $noteId, 'body' => $body, 'created' => 'az önce']);
        Session::flash('success', 'Not kaydedildi.');
        $this->back();
    }

    public function notes(): string
    {
        $userId = Auth::id();
        $notes = Database::instance()->fetchAll(
            "SELECT n.*, l.title AS lesson_title FROM user_notes n
             LEFT JOIN lessons l ON l.id=n.lesson_id
             WHERE n.user_id=:u ORDER BY n.created_at DESC", ['u' => $userId]
        );
        return $this->view('learning/notes', [
            'title'   => 'Notlarım',
            '_active' => 'notes',
            'notes'   => $notes,
        ]);
    }

    public function deleteNote(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $note = $db->fetch('SELECT * FROM user_notes WHERE id=:id', ['id' => (int)$id]);
        $this->authorizeOwnership($note);
        $db->delete('user_notes', ['id' => (int)$id]);
        if ($this->wantsJson()) return $this->json(['ok' => true]);
        Session::flash('success', 'Not silindi.');
        $this->back();
    }
}
