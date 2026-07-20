<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Services\Gamification;
use App\Models\ActivityLog;

final class BrandController extends Controller
{
    public const STATUSES = [
        'research'    => 'Araştırılacak',
        'suitable'    => 'Uygun',
        'to_contact'  => 'İletişime geçilecek',
        'dm_sent'     => 'DM gönderildi',
        'email_sent'  => 'E-posta gönderildi',
        'awaiting'    => 'Cevap bekleniyor',
        'negotiating' => 'Görüşülüyor',
        'offer_sent'  => 'Teklif gönderildi',
        'deal'        => 'Anlaşma sağlandı',
        'rejected'    => 'Reddedildi',
        'not_suitable'=> 'Uygun değil',
    ];

    public function index(): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $status = trim((string)$this->input('status', ''));
        $where = ['user_id=:u', 'deleted_at IS NULL'];
        $params = ['u' => $userId];
        if ($status !== '' && isset(self::STATUSES[$status])) { $where[] = 'status=:s'; $params['s'] = $status; }
        $brands = $db->fetchAll('SELECT * FROM brands WHERE ' . implode(' AND ', $where) . ' ORDER BY followup_date IS NULL, followup_date, created_at DESC', $params);

        // Durum sayıları
        $counts = [];
        foreach (self::STATUSES as $k => $lbl) {
            $counts[$k] = (int)$db->fetchColumn('SELECT COUNT(*) FROM brands WHERE user_id=:u AND status=:s AND deleted_at IS NULL', ['u'=>$userId,'s'=>$k]);
        }

        return $this->view('brands/index', [
            'title'    => 'Marka Araştırması',
            '_active'  => 'brands',
            'brands'   => $brands,
            'statuses' => self::STATUSES,
            'counts'   => $counts,
            'filter'   => $status,
        ]);
    }

    public function store(): string
    {
        $userId = Auth::id();
        $name = trim((string)$this->input('name', ''));
        if ($name === '') { Session::flash('error', 'Marka adı gerekli.'); $this->back(); }
        $status = (string)$this->input('status', 'research');
        if (!isset(self::STATUSES[$status])) $status = 'research';
        $id = Database::instance()->insert('brands', [
            'user_id'        => $userId,
            'name'           => $name,
            'sector'         => trim((string)$this->input('sector', '')) ?: null,
            'website'        => trim((string)$this->input('website', '')) ?: null,
            'instagram'      => trim((string)$this->input('instagram', '')) ?: null,
            'email'          => trim((string)$this->input('email', '')) ?: null,
            'contact_person' => trim((string)$this->input('contact_person', '')) ?: null,
            'fit_score'      => (int)$this->input('fit_score', 0) ?: null,
            'status'         => $status,
            'last_contact'   => $this->input('last_contact') ?: null,
            'followup_date'  => $this->input('followup_date') ?: null,
            'notes'          => trim((string)$this->input('notes', '')) ?: null,
        ]);
        Gamification::recompute($userId);
        ActivityLog::record($userId, 'brand_create', 'brand', $id);
        Session::flash('success', 'Marka eklendi.');
        $this->back();
    }

    public function show(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $brand = $db->fetch('SELECT * FROM brands WHERE id=:id AND deleted_at IS NULL', ['id' => (int)$id]);
        $this->authorizeOwnership($brand);
        $briefs = $db->fetchAll('SELECT * FROM collaboration_briefs WHERE brand_id=:b AND deleted_at IS NULL ORDER BY created_at DESC', ['b' => (int)$id]);
        $ugc = $db->fetchAll('SELECT * FROM ugc_projects WHERE brand_id=:b AND deleted_at IS NULL ORDER BY created_at DESC', ['b' => (int)$id]);
        return $this->view('brands/show', [
            'title'    => $brand['name'],
            '_active'  => 'brands',
            'brand'    => $brand,
            'statuses' => self::STATUSES,
            'briefs'   => $briefs,
            'ugc'      => $ugc,
        ]);
    }

    public function update(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $brand = $db->fetch('SELECT * FROM brands WHERE id=:id AND deleted_at IS NULL', ['id' => (int)$id]);
        $this->authorizeOwnership($brand);
        $status = (string)$this->input('status', $brand['status']);
        if (!isset(self::STATUSES[$status])) $status = $brand['status'];
        $db->update('brands', [
            'name'           => trim((string)$this->input('name', $brand['name'])) ?: $brand['name'],
            'sector'         => trim((string)$this->input('sector', '')) ?: null,
            'website'        => trim((string)$this->input('website', '')) ?: null,
            'instagram'      => trim((string)$this->input('instagram', '')) ?: null,
            'email'          => trim((string)$this->input('email', '')) ?: null,
            'contact_person' => trim((string)$this->input('contact_person', '')) ?: null,
            'fit_score'      => (int)$this->input('fit_score', 0) ?: null,
            'status'         => $status,
            'last_contact'   => $this->input('last_contact') ?: null,
            'followup_date'  => $this->input('followup_date') ?: null,
            'notes'          => trim((string)$this->input('notes', '')) ?: null,
        ], ['id' => (int)$id]);
        ActivityLog::record($userId, 'brand_update', 'brand', (int)$id);
        Session::flash('success', 'Marka güncellendi.');
        $this->redirect('/brands/' . (int)$id);
    }

    public function delete(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $brand = $db->fetch('SELECT * FROM brands WHERE id=:id AND deleted_at IS NULL', ['id' => (int)$id]);
        $this->authorizeOwnership($brand);
        $db->update('brands', ['deleted_at' => date('Y-m-d H:i:s')], ['id' => (int)$id]);
        Gamification::recompute($userId);
        Session::flash('success', 'Marka silindi.');
        $this->redirect('/brands');
    }

    public function followups(): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $today = date('Y-m-d');
        $due = $db->fetchAll("SELECT * FROM brands WHERE user_id=:u AND deleted_at IS NULL AND followup_date IS NOT NULL AND followup_date <= :t ORDER BY followup_date", ['u'=>$userId,'t'=>$today]);
        $upcoming = $db->fetchAll("SELECT * FROM brands WHERE user_id=:u AND deleted_at IS NULL AND followup_date > :t ORDER BY followup_date LIMIT 30", ['u'=>$userId,'t'=>$today]);
        $active = $db->fetchAll("SELECT * FROM brands WHERE user_id=:u AND deleted_at IS NULL AND status IN ('dm_sent','email_sent','awaiting','negotiating','offer_sent') ORDER BY last_contact DESC", ['u'=>$userId]);
        return $this->view('brands/followups', [
            'title'    => 'İletişim Takibi',
            '_active'  => 'followups',
            'due'      => $due,
            'upcoming' => $upcoming,
            'active'   => $active,
            'statuses' => self::STATUSES,
        ]);
    }
}
