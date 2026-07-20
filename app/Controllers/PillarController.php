<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Models\ActivityLog;

final class PillarController extends Controller
{
    public function index(): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $pillars = $db->fetchAll('SELECT * FROM content_pillars WHERE user_id=:u AND deleted_at IS NULL ORDER BY id', ['u' => $userId]);
        $templates = $db->fetchAll('SELECT * FROM content_pillars WHERE user_id IS NULL AND is_template=1 AND deleted_at IS NULL ORDER BY id');

        // Bu hafta sütun kullanımı (denge kontrolü)
        $weekStart = date('Y-m-d', strtotime('monday this week'));
        $weekEnd = date('Y-m-d', strtotime('sunday this week'));
        foreach ($pillars as &$p) {
            $p['week_count'] = (int)$db->fetchColumn(
                "SELECT COUNT(*) FROM content_calendar WHERE user_id=:u AND pillar_id=:p AND deleted_at IS NULL AND publish_date BETWEEN :a AND :b",
                ['u' => $userId, 'p' => $p['id'], 'a' => $weekStart, 'b' => $weekEnd]
            );
        }
        unset($p);

        // Denge uyarısı: bu hafta hiç kullanılmayan sütunlar
        $unused = array_values(array_filter($pillars, fn($p) => (int)$p['week_count'] === 0));

        return $this->view('content/pillars', [
            'title'     => 'İçerik Sütunları',
            '_active'   => 'pillars',
            'pillars'   => $pillars,
            'templates' => $templates,
            'unused'    => $unused,
        ]);
    }

    public function store(): string
    {
        $userId = Auth::id();
        $name = trim((string)$this->input('name', ''));
        if ($name === '') { Session::flash('error', 'Sütun adı gerekli.'); $this->back(); }
        $id = Database::instance()->insert('content_pillars', [
            'user_id'         => $userId,
            'name'            => $name,
            'purpose'         => trim((string)$this->input('purpose', '')) ?: null,
            'target_audience' => trim((string)$this->input('target_audience', '')) ?: null,
            'weekly_freq'     => max(0, (int)$this->input('weekly_freq', 1)),
            'examples'        => trim((string)$this->input('examples', '')) ?: null,
            'color'           => trim((string)$this->input('color', '#6c5ce7')) ?: '#6c5ce7',
            'is_template'     => 0,
        ]);
        ActivityLog::record($userId, 'pillar_create', 'pillar', $id);
        Session::flash('success', 'İçerik sütunu eklendi.');
        $this->back();
    }

    public function importTemplates(): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $templates = $db->fetchAll('SELECT * FROM content_pillars WHERE user_id IS NULL AND is_template=1 AND deleted_at IS NULL ORDER BY id');
        $imported = 0;
        foreach ($templates as $t) {
            // Aynı isim zaten varsa atla
            $exists = $db->fetchColumn('SELECT COUNT(*) FROM content_pillars WHERE user_id=:u AND name=:n AND deleted_at IS NULL', ['u' => $userId, 'n' => $t['name']]);
            if ((int)$exists > 0) continue;
            $db->insert('content_pillars', [
                'user_id'         => $userId,
                'name'            => $t['name'],
                'purpose'         => $t['purpose'],
                'target_audience' => $t['target_audience'],
                'weekly_freq'     => $t['weekly_freq'],
                'examples'        => $t['examples'],
                'color'           => $t['color'],
                'is_template'     => 0,
            ]);
            $imported++;
        }
        Session::flash('success', $imported > 0 ? "$imported sütun içe aktarıldı." : 'İçe aktarılacak yeni sütun yok.');
        $this->back();
    }

    public function delete(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $pillar = $db->fetch('SELECT * FROM content_pillars WHERE id=:id AND deleted_at IS NULL', ['id' => (int)$id]);
        $this->authorizeOwnership($pillar);
        $db->update('content_pillars', ['deleted_at' => date('Y-m-d H:i:s')], ['id' => (int)$id]);
        Session::flash('success', 'Sütun silindi.');
        $this->back();
    }
}
