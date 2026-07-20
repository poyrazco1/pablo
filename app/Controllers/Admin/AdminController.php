<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Config;
use App\Core\Session;
use App\Core\Validator;
use App\Models\ActivityLog;

final class AdminController extends Controller
{
    private function db(): Database { return Database::instance(); }

    public function dashboard(): string
    {
        $db = $this->db();
        $stats = [
            'users'    => (int)$db->fetchColumn('SELECT COUNT(*) FROM users WHERE deleted_at IS NULL'),
            'modules'  => (int)$db->fetchColumn('SELECT COUNT(*) FROM learning_modules WHERE deleted_at IS NULL'),
            'lessons'  => (int)$db->fetchColumn('SELECT COUNT(*) FROM lessons WHERE deleted_at IS NULL'),
            'quizzes'  => (int)$db->fetchColumn('SELECT COUNT(*) FROM quizzes WHERE deleted_at IS NULL'),
            'ai_calls' => (int)$db->fetchColumn('SELECT COUNT(*) FROM ai_usage_logs'),
            'scripts'  => (int)$db->fetchColumn('SELECT COUNT(*) FROM content_scripts WHERE deleted_at IS NULL'),
        ];
        $recent = $db->fetchAll(
            "SELECT a.*, u.name AS user_name FROM activity_logs a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 15");
        $aiByStatus = $db->fetchAll("SELECT status, COUNT(*) c FROM ai_usage_logs GROUP BY status");
        return $this->view('admin/dashboard', [
            'title' => 'Yönetim Paneli', '_active' => 'admin',
            'stats' => $stats, 'recent' => $recent, 'aiByStatus' => $aiByStatus,
        ]);
    }

    // ---------- Kullanıcılar ----------
    public function users(): string
    {
        $users = $this->db()->fetchAll(
            "SELECT u.*, (SELECT COUNT(*) FROM lesson_progress lp WHERE lp.user_id=u.id AND lp.status='completed') AS lessons_done
             FROM users u WHERE u.deleted_at IS NULL ORDER BY u.id DESC");
        return $this->view('admin/users', ['title' => 'Kullanıcılar', '_active' => 'admin', 'users' => $users]);
    }

    public function createUser(): string
    {
        $in = $this->all();
        $v = new Validator($in, ['name' => 'Ad', 'email' => 'E-posta', 'password' => 'Şifre']);
        if (!$v->validate(['name' => 'required|min:2', 'email' => 'required|email', 'password' => 'required|min:8'])) {
            Session::flash('error', implode(' ', $v->firstErrors()));
            $this->redirect('/admin/users');
        }
        $exists = $this->db()->fetchColumn('SELECT COUNT(*) FROM users WHERE email=:e', ['e' => $in['email']]);
        if ((int)$exists > 0) { Session::flash('error', 'Bu e-posta zaten kayıtlı.'); $this->redirect('/admin/users'); }

        $uid = $this->db()->insert('users', [
            'name'          => trim((string)$in['name']),
            'email'         => trim((string)$in['email']),
            'password_hash' => password_hash((string)$in['password'], PASSWORD_DEFAULT),
            'role'          => ($in['role'] ?? 'user') === 'admin' ? 'admin' : 'user',
            'is_active'     => 1,
            'onboarding_completed' => 0,
        ]);
        $this->db()->insert('user_progress', ['user_id' => $uid]);
        ActivityLog::record(Auth::id(), 'admin_create_user', 'user', $uid);
        Session::flash('success', 'Kullanıcı oluşturuldu. İlk girişte onboarding yapacak.');
        $this->redirect('/admin/users');
    }

    public function toggleUser(string $id): string
    {
        $db = $this->db();
        $u = $db->fetch('SELECT * FROM users WHERE id=:id', ['id' => (int)$id]);
        if (!$u) { $this->redirect('/admin/users'); }
        if ((int)$u['id'] === Auth::id()) { Session::flash('error', 'Kendi hesabını devre dışı bırakamazsın.'); $this->redirect('/admin/users'); }
        $db->update('users', ['is_active' => (int)$u['is_active'] === 1 ? 0 : 1], ['id' => (int)$id]);
        Session::flash('success', 'Kullanıcı durumu güncellendi.');
        $this->redirect('/admin/users');
    }

    // ---------- Modüller / Dersler ----------
    public function modules(): string
    {
        $modules = $this->db()->fetchAll(
            "SELECT m.*, (SELECT COUNT(*) FROM lessons l WHERE l.module_id=m.id AND l.deleted_at IS NULL) AS lesson_count
             FROM learning_modules m WHERE m.deleted_at IS NULL ORDER BY m.position");
        return $this->view('admin/modules', ['title' => 'Modüller', '_active' => 'admin', 'modules' => $modules]);
    }

    public function newModule(): string
    {
        $pos = 1 + (int)$this->db()->fetchColumn('SELECT COALESCE(MAX(position),0) FROM learning_modules');
        $id = $this->db()->insert('learning_modules', [
            'position' => $pos, 'title' => 'Yeni Modül', 'slug' => 'yeni-modul-' . $pos,
            'summary' => '', 'difficulty' => 'baslangic', 'est_minutes' => 30, 'points' => 50,
            'icon' => '📘', 'status' => 'draft',
        ]);
        $this->redirect('/admin/modules/' . $id);
    }

    public function editModule(string $id): string
    {
        $db = $this->db();
        $module = $db->fetch('SELECT * FROM learning_modules WHERE id=:id', ['id' => (int)$id]);
        if (!$module) { http_response_code(404); return $this->view('errors/404', [], 'app'); }
        $lessons = $db->fetchAll('SELECT * FROM lessons WHERE module_id=:m AND deleted_at IS NULL ORDER BY position', ['m' => (int)$id]);
        return $this->view('admin/module_edit', ['title' => 'Modül Düzenle', '_active' => 'admin', 'module' => $module, 'lessons' => $lessons]);
    }

    public function saveModule(string $id): string
    {
        $db = $this->db();
        $in = $this->all();
        $db->update('learning_modules', [
            'title'       => trim((string)($in['title'] ?? '')) ?: 'Modül',
            'summary'     => trim((string)($in['summary'] ?? '')),
            'difficulty'  => in_array($in['difficulty'] ?? '', ['baslangic','orta','ileri'], true) ? $in['difficulty'] : 'baslangic',
            'est_minutes' => (int)($in['est_minutes'] ?? 30),
            'points'      => (int)($in['points'] ?? 50),
            'icon'        => trim((string)($in['icon'] ?? '📘')) ?: '📘',
            'position'    => (int)($in['position'] ?? 0),
            'status'      => in_array($in['status'] ?? '', ['draft','published','inactive'], true) ? $in['status'] : 'draft',
        ], ['id' => (int)$id]);
        ActivityLog::record(Auth::id(), 'admin_save_module', 'module', (int)$id);
        Session::flash('success', 'Modül kaydedildi.');
        $this->redirect('/admin/modules/' . (int)$id);
    }

    public function addLesson(string $id): string
    {
        $pos = 1 + (int)$this->db()->fetchColumn('SELECT COALESCE(MAX(position),0) FROM lessons WHERE module_id=:m', ['m' => (int)$id]);
        $lid = $this->db()->insert('lessons', [
            'module_id' => (int)$id, 'position' => $pos, 'title' => 'Yeni Ders',
            'slug' => 'yeni-ders-' . $id . '-' . $pos, 'objective' => '', 'est_minutes' => 10,
            'body' => '', 'points' => 10, 'status' => 'published',
        ]);
        $this->redirect('/admin/lessons/' . $lid);
    }

    public function editLesson(string $id): string
    {
        $lesson = $this->db()->fetch('SELECT * FROM lessons WHERE id=:id', ['id' => (int)$id]);
        if (!$lesson) { http_response_code(404); return $this->view('errors/404', [], 'app'); }
        return $this->view('admin/lesson_edit', ['title' => 'Ders Düzenle', '_active' => 'admin', 'lesson' => $lesson]);
    }

    public function saveLesson(string $id): string
    {
        $db = $this->db();
        $in = $this->all();
        $db->update('lessons', [
            'title'        => trim((string)($in['title'] ?? '')) ?: 'Ders',
            'objective'    => trim((string)($in['objective'] ?? '')),
            'est_minutes'  => (int)($in['est_minutes'] ?? 10),
            'body'         => (string)($in['body'] ?? ''),
            'good_example' => trim((string)($in['good_example'] ?? '')) ?: null,
            'bad_example'  => trim((string)($in['bad_example'] ?? '')) ?: null,
            'checklist'    => trim((string)($in['checklist'] ?? '')) ?: null,
            'task_prompt'  => trim((string)($in['task_prompt'] ?? '')) ?: null,
            'points'       => (int)($in['points'] ?? 10),
            'position'     => (int)($in['position'] ?? 0),
            'status'       => in_array($in['status'] ?? '', ['draft','published'], true) ? $in['status'] : 'published',
        ], ['id' => (int)$id]);
        ActivityLog::record(Auth::id(), 'admin_save_lesson', 'lesson', (int)$id);
        Session::flash('success', 'Ders kaydedildi.');
        $this->redirect('/admin/lessons/' . (int)$id);
    }

    // ---------- Prompt şablonları ----------
    public function prompts(): string
    {
        $prompts = $this->db()->fetchAll('SELECT * FROM prompt_templates ORDER BY tool_key');
        return $this->view('admin/prompts', ['title' => 'Prompt Şablonları', '_active' => 'admin', 'prompts' => $prompts]);
    }

    public function editPrompt(string $id): string
    {
        $prompt = $this->db()->fetch('SELECT * FROM prompt_templates WHERE id=:id', ['id' => (int)$id]);
        if (!$prompt) { http_response_code(404); return $this->view('errors/404', [], 'app'); }
        return $this->view('admin/prompt_edit', ['title' => 'Prompt Düzenle', '_active' => 'admin', 'prompt' => $prompt]);
    }

    public function savePrompt(string $id): string
    {
        $db = $this->db();
        $in = $this->all();
        $current = $db->fetch('SELECT version FROM prompt_templates WHERE id=:id', ['id' => (int)$id]);
        $db->update('prompt_templates', [
            'name'          => trim((string)($in['name'] ?? '')) ?: 'Şablon',
            'system_prompt' => (string)($in['system_prompt'] ?? ''),
            'user_prompt'   => (string)($in['user_prompt'] ?? ''),
            'variables'     => trim((string)($in['variables'] ?? '')),
            'is_active'     => !empty($in['is_active']) ? 1 : 0,
            'version'       => (int)($current['version'] ?? 1) + 1,
        ], ['id' => (int)$id]);
        ActivityLog::record(Auth::id(), 'admin_save_prompt', 'prompt', (int)$id);
        Session::flash('success', 'Prompt şablonu kaydedildi (sürüm artırıldı).');
        $this->redirect('/admin/prompts/' . (int)$id);
    }

    // ---------- Yapay Zekâ Ayarları ----------
    public function aiSettings(): string
    {
        $providers = [];
        foreach (['openai','anthropic','gemini','custom'] as $p) {
            $cfg = Config::get('ai.providers.' . $p, []);
            $providers[$p] = [
                'model'    => $cfg['model'] ?? '',
                'has_key'  => !empty($cfg['api_key']),
                'base_url' => $cfg['base_url'] ?? '',
            ];
        }
        return $this->view('admin/ai', [
            'title' => 'Yapay Zekâ Ayarları', '_active' => 'admin',
            'enabled'  => \App\Services\AI\AIContentService::aiEnabled(),
            'default'  => \App\Services\AI\AIContentService::defaultProvider(),
            'providers'=> $providers,
        ]);
    }

    public function saveAiSettings(): string
    {
        $db = $this->db();
        $enabled = !empty($this->input('ai_enabled')) ? '1' : '0';
        $provider = (string)$this->input('default_provider', 'anthropic');
        if (!in_array($provider, ['openai','anthropic','gemini','custom'], true)) $provider = 'anthropic';
        $this->upsertSetting('ai_enabled', $enabled);
        $this->upsertSetting('ai_default_provider', $provider);
        ActivityLog::record(Auth::id(), 'admin_ai_settings', 'settings', null);
        Session::flash('success', 'Yapay zekâ ayarları güncellendi. (API anahtarları yalnızca config.php üzerinden yönetilir.)');
        $this->redirect('/admin/ai');
    }

    // ---------- Sistem Ayarları ----------
    public function settings(): string
    {
        $settings = $this->db()->fetchAll('SELECT * FROM system_settings ORDER BY setting_key');
        return $this->view('admin/settings', ['title' => 'Sistem Ayarları', '_active' => 'admin', 'settings' => $settings]);
    }

    public function saveSettings(): string
    {
        $in = $_POST['settings'] ?? [];
        foreach ($in as $key => $value) {
            if ($key === '_csrf') continue;
            $this->upsertSetting((string)$key, (string)$value);
        }
        ActivityLog::record(Auth::id(), 'admin_save_settings', 'settings', null);
        Session::flash('success', 'Sistem ayarları kaydedildi.');
        $this->redirect('/admin/settings');
    }

    private function upsertSetting(string $key, string $value): void
    {
        $db = $this->db();
        $exists = $db->fetchColumn('SELECT COUNT(*) FROM system_settings WHERE setting_key=:k', ['k' => $key]);
        if ((int)$exists > 0) {
            $db->update('system_settings', ['setting_value' => $value], ['setting_key' => $key]);
        } else {
            $db->insert('system_settings', ['setting_key' => $key, 'setting_value' => $value]);
        }
    }
}
