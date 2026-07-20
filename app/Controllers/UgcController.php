<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Services\Gamification;
use App\Models\ActivityLog;

final class UgcController extends Controller
{
    public function index(): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $projects = $db->fetchAll('SELECT * FROM ugc_projects WHERE user_id=:u AND deleted_at IS NULL ORDER BY created_at DESC', ['u' => $userId]);
        $brands = $db->fetchAll('SELECT id, name FROM brands WHERE user_id=:u AND deleted_at IS NULL ORDER BY name', ['u' => $userId]);
        $paid = 0; $portfolio = 0;
        foreach ($projects as $p) { if ((int)$p['is_paid']) $paid++; if ((int)$p['in_portfolio']) $portfolio++; }
        return $this->view('ugc/index', [
            'title'     => 'UGC Portföyü',
            '_active'   => 'ugc',
            'projects'  => $projects,
            'brands'    => $brands,
            'paidCount' => $paid,
            'portfolioCount' => $portfolio,
        ]);
    }

    public function store(): string
    {
        $userId = Auth::id();
        $name = trim((string)$this->input('name', ''));
        if ($name === '') { Session::flash('error', 'Proje adı gerekli.'); $this->back(); }
        $id = Database::instance()->insert('ugc_projects', [
            'user_id'      => $userId,
            'brand_id'     => (int)$this->input('brand_id', 0) ?: null,
            'name'         => $name,
            'brand_name'   => trim((string)$this->input('brand_name', '')) ?: null,
            'product'      => trim((string)$this->input('product', '')) ?: null,
            'video_type'   => trim((string)$this->input('video_type', '')) ?: null,
            'script'       => trim((string)$this->input('script', '')) ?: null,
            'video_link'   => trim((string)$this->input('video_link', '')) ?: null,
            'result'       => trim((string)$this->input('result', '')) ?: null,
            'in_portfolio' => !empty($this->input('in_portfolio')) ? 1 : 0,
            'is_paid'      => !empty($this->input('is_paid')) ? 1 : 0,
        ]);
        Gamification::recompute($userId);
        ActivityLog::record($userId, 'ugc_create', 'ugc', $id);
        Session::flash('success', 'UGC projesi eklendi.');
        $this->back();
    }

    public function delete(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $project = $db->fetch('SELECT * FROM ugc_projects WHERE id=:id AND deleted_at IS NULL', ['id' => (int)$id]);
        $this->authorizeOwnership($project);
        $db->update('ugc_projects', ['deleted_at' => date('Y-m-d H:i:s')], ['id' => (int)$id]);
        Gamification::recompute($userId);
        Session::flash('success', 'UGC projesi silindi.');
        $this->back();
    }
}
