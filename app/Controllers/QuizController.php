<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Services\Gamification;
use App\Models\ActivityLog;

final class QuizController extends Controller
{
    public function index(): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $quizzes = $db->fetchAll(
            "SELECT q.*, m.title AS module_title,
                (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id=q.id) AS question_count,
                (SELECT MAX(score) FROM quiz_attempts qa WHERE qa.quiz_id=q.id AND qa.user_id=:u) AS best_score,
                (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.quiz_id=q.id AND qa.user_id=:u) AS attempt_count,
                (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.quiz_id=q.id AND qa.user_id=:u AND qa.passed=1) AS passed_count
             FROM quizzes q LEFT JOIN learning_modules m ON m.id=q.module_id
             WHERE q.status='published' AND q.deleted_at IS NULL ORDER BY q.id",
            ['u' => $userId]
        );
        return $this->view('quiz/index', [
            'title'   => 'Quizler',
            '_active' => 'quizzes',
            'quizzes' => $quizzes,
        ]);
    }

    public function show(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $quiz = $db->fetch("SELECT * FROM quizzes WHERE id=:id AND status='published' AND deleted_at IS NULL", ['id' => (int)$id]);
        if (!$quiz) { http_response_code(404); return (new ErrorController())->notFound(); }

        $questions = $db->fetchAll('SELECT * FROM quiz_questions WHERE quiz_id=:q ORDER BY position, id', ['q' => (int)$id]);
        foreach ($questions as &$qq) {
            // Cevap şıklarını doğru bilgisini SIZDIRMADAN yükle
            $qq['answers'] = $db->fetchAll('SELECT id, answer_text FROM quiz_answers WHERE question_id=:q ORDER BY position, id', ['q' => $qq['id']]);
        }
        unset($qq);

        $prevAttempts = $db->fetchAll('SELECT * FROM quiz_attempts WHERE user_id=:u AND quiz_id=:q ORDER BY created_at DESC LIMIT 5', ['u'=>$userId,'q'=>(int)$id]);

        return $this->view('quiz/show', [
            'title'        => $quiz['title'],
            '_active'      => 'quizzes',
            'quiz'         => $quiz,
            'questions'    => $questions,
            'prevAttempts' => $prevAttempts,
        ]);
    }

    public function submit(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $quiz = $db->fetch("SELECT * FROM quizzes WHERE id=:id AND status='published' AND deleted_at IS NULL", ['id' => (int)$id]);
        if (!$quiz) { http_response_code(404); return (new ErrorController())->notFound(); }

        $questions = $db->fetchAll('SELECT * FROM quiz_questions WHERE quiz_id=:q ORDER BY position, id', ['q' => (int)$id]);
        $submitted = $_POST['answers'] ?? [];

        $totalPoints = 0; $earnedPoints = 0;
        $grading = []; // per question

        foreach ($questions as $q) {
            $qid = (int)$q['id'];
            $pts = (int)$q['points'];
            $totalPoints += $pts;

            $correctIds = array_map(fn($r) => (int)$r['id'],
                $db->fetchAll('SELECT id FROM quiz_answers WHERE question_id=:q AND is_correct=1', ['q' => $qid]));
            sort($correctIds);

            $selected = $submitted[$qid] ?? [];
            if (!is_array($selected)) $selected = [$selected];
            $selected = array_values(array_unique(array_map('intval', $selected)));
            sort($selected);

            $isCorrect = ($selected === $correctIds && !empty($correctIds));
            if ($isCorrect) $earnedPoints += $pts;

            $grading[] = ['qid' => $qid, 'selected' => $selected, 'correct_ids' => $correctIds, 'is_correct' => $isCorrect];
        }

        $score = $totalPoints > 0 ? (int)round($earnedPoints / $totalPoints * 100) : 0;
        $passed = $score >= (int)$quiz['pass_score'];
        $attemptNo = 1 + (int)$db->fetchColumn('SELECT COUNT(*) FROM quiz_attempts WHERE user_id=:u AND quiz_id=:q', ['u'=>$userId,'q'=>(int)$id]);

        $attemptId = $db->insert('quiz_attempts', [
            'user_id'    => $userId,
            'quiz_id'    => (int)$id,
            'score'      => $score,
            'passed'     => $passed ? 1 : 0,
            'attempt_no' => $attemptNo,
        ]);
        foreach ($grading as $g) {
            $db->insert('quiz_attempt_answers', [
                'attempt_id'   => $attemptId,
                'question_id'  => $g['qid'],
                'selected_ids' => implode(',', $g['selected']),
                'is_correct'   => $g['is_correct'] ? 1 : 0,
            ]);
        }

        Gamification::recompute($userId);
        ActivityLog::record($userId, 'quiz_submit', 'quiz', (int)$id, ['score' => $score, 'passed' => $passed]);

        $this->redirect('/attempts/' . $attemptId);
    }

    public function result(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $attempt = $db->fetch('SELECT * FROM quiz_attempts WHERE id=:id', ['id' => (int)$id]);
        $this->authorizeOwnership($attempt);

        $quiz = $db->fetch('SELECT * FROM quizzes WHERE id=:q', ['q' => $attempt['quiz_id']]);
        $questions = $db->fetchAll('SELECT * FROM quiz_questions WHERE quiz_id=:q ORDER BY position, id', ['q' => $attempt['quiz_id']]);

        $answerRows = $db->fetchAll('SELECT * FROM quiz_attempt_answers WHERE attempt_id=:a', ['a' => (int)$id]);
        $byQ = [];
        foreach ($answerRows as $r) { $byQ[(int)$r['question_id']] = $r; }

        $wrongModules = [];
        foreach ($questions as &$q) {
            $q['answers'] = $db->fetchAll('SELECT * FROM quiz_answers WHERE question_id=:q ORDER BY position, id', ['q' => $q['id']]);
            $q['user_answer'] = $byQ[(int)$q['id']] ?? null;
            $q['selected_ids'] = $q['user_answer'] ? array_filter(array_map('intval', explode(',', (string)$q['user_answer']['selected_ids']))) : [];
        }
        unset($q);

        // En iyi skor & deneme sayısı
        $best = (int)$db->fetchColumn('SELECT MAX(score) FROM quiz_attempts WHERE user_id=:u AND quiz_id=:q', ['u'=>$userId,'q'=>$attempt['quiz_id']]);
        $attemptCount = (int)$db->fetchColumn('SELECT COUNT(*) FROM quiz_attempts WHERE user_id=:u AND quiz_id=:q', ['u'=>$userId,'q'=>$attempt['quiz_id']]);

        // Modül dersleri (tekrar önerisi için)
        $lessons = [];
        if ($quiz['module_id'] && !$attempt['passed']) {
            $lessons = $db->fetchAll("SELECT id, title FROM lessons WHERE module_id=:m AND status='published' AND deleted_at IS NULL ORDER BY position", ['m'=>$quiz['module_id']]);
        }

        return $this->view('quiz/result', [
            'title'        => 'Quiz Sonucu',
            '_active'      => 'quizzes',
            'attempt'      => $attempt,
            'quiz'         => $quiz,
            'questions'    => $questions,
            'best'         => $best,
            'attemptCount' => $attemptCount,
            'lessons'      => $lessons,
        ]);
    }
}
