<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Models\ActivityLog;
use App\Services\AI\RiskDetector;

final class BriefController extends Controller
{
    public function index(): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $briefs = $db->fetchAll(
            "SELECT b.*, br.name AS brand_real FROM collaboration_briefs b
             LEFT JOIN brands br ON br.id=b.brand_id
             WHERE b.user_id=:u AND b.deleted_at IS NULL ORDER BY b.created_at DESC", ['u' => $userId]);
        $brands = $db->fetchAll('SELECT id, name FROM brands WHERE user_id=:u AND deleted_at IS NULL ORDER BY name', ['u' => $userId]);
        return $this->view('brands/briefs', [
            'title'   => 'İş Birliği Briefleri',
            '_active' => 'briefs',
            'briefs'  => $briefs,
            'brands'  => $brands,
        ]);
    }

    public function store(): string
    {
        $userId = Auth::id();
        $brandName = trim((string)$this->input('brand_name', ''));
        if ($brandName === '' && !$this->input('brand_id')) { Session::flash('error', 'Marka gerekli.'); $this->back(); }
        $id = Database::instance()->insert('collaboration_briefs', $this->collectFields($userId));
        ActivityLog::record($userId, 'brief_create', 'brief', $id);
        Session::flash('success', 'Brief oluşturuldu.');
        $this->redirect('/briefs/' . $id);
    }

    public function show(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $brief = $db->fetch('SELECT * FROM collaboration_briefs WHERE id=:id AND deleted_at IS NULL', ['id' => (int)$id]);
        $this->authorizeOwnership($brief);
        $brands = $db->fetchAll('SELECT id, name FROM brands WHERE user_id=:u AND deleted_at IS NULL ORDER BY name', ['u' => $userId]);

        // Kırmızı bayrak taraması
        $scanText = implode(' ', [
            $brief['usage_rights'] ?? '', $brief['ad_usage_period'] ?? '',
            $brief['forbidden'] ?? '', $brief['key_message'] ?? '',
            ($brief['raw_footage'] ? 'ham görüntü' : ''),
        ]);
        $warnings = RiskDetector::analyze($scanText, true, false);
        if (empty($brief['usage_rights'])) {
            $warnings[] = 'Kullanım hakkı belirtilmemiş. Reklam kullanımını süreli ve ücretli tanımla.';
        }
        if ((int)$brief['revisions'] > 3) {
            $warnings[] = 'Revizyon sayısı yüksek (' . (int)$brief['revisions'] . '). Fazla revizyon emeğini sömürebilir.';
        }
        if ((int)$brief['raw_footage'] === 1) {
            $warnings[] = 'Ham görüntü talebi var. Ham görüntüleri ücretsiz vermekten kaçın; ayrı ücretlendir.';
        }

        return $this->view('brands/brief_detail', [
            'title'    => 'Brief · ' . ($brief['brand_name'] ?: '—'),
            '_active'  => 'briefs',
            'brief'    => $brief,
            'brands'   => $brands,
            'warnings' => array_values(array_unique($warnings)),
        ]);
    }

    public function update(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $brief = $db->fetch('SELECT * FROM collaboration_briefs WHERE id=:id AND deleted_at IS NULL', ['id' => (int)$id]);
        $this->authorizeOwnership($brief);
        $db->update('collaboration_briefs', $this->collectFields($userId), ['id' => (int)$id]);
        ActivityLog::record($userId, 'brief_update', 'brief', (int)$id);
        Session::flash('success', 'Brief güncellendi.');
        $this->redirect('/briefs/' . (int)$id);
    }

    public function approve(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $brief = $db->fetch('SELECT * FROM collaboration_briefs WHERE id=:id AND deleted_at IS NULL', ['id' => (int)$id]);
        $this->authorizeOwnership($brief);

        // Onay için minimum koşullar (çekime başlamadan önce brief net olmalı)
        if (empty($brief['deliverables']) || empty($brief['usage_rights'])) {
            Session::flash('error', 'Brief onaylanamaz: teslim edilecekler ve kullanım hakkı alanları doldurulmalı. (Brief onaylanmadan çekime başlanmamalı.)');
            $this->redirect('/briefs/' . (int)$id);
        }
        $db->update('collaboration_briefs', ['is_approved' => 1], ['id' => (int)$id]);
        ActivityLog::record($userId, 'brief_approve', 'brief', (int)$id);
        Session::flash('success', 'Brief onaylandı. Artık çekime başlayabilirsin.');
        $this->redirect('/briefs/' . (int)$id);
    }

    public function delete(string $id): string
    {
        $userId = Auth::id();
        $db = Database::instance();
        $brief = $db->fetch('SELECT * FROM collaboration_briefs WHERE id=:id AND deleted_at IS NULL', ['id' => (int)$id]);
        $this->authorizeOwnership($brief);
        $db->update('collaboration_briefs', ['deleted_at' => date('Y-m-d H:i:s')], ['id' => (int)$id]);
        Session::flash('success', 'Brief silindi.');
        $this->redirect('/briefs');
    }

    private function collectFields(int $userId): array
    {
        return [
            'user_id'        => $userId,
            'brand_id'       => (int)$this->input('brand_id', 0) ?: null,
            'brand_name'     => trim((string)$this->input('brand_name', '')) ?: null,
            'campaign_goal'  => trim((string)$this->input('campaign_goal', '')) ?: null,
            'product'        => trim((string)$this->input('product', '')) ?: null,
            'target_audience'=> trim((string)$this->input('target_audience', '')) ?: null,
            'platform'       => trim((string)$this->input('platform', '')) ?: null,
            'deliverables'   => trim((string)$this->input('deliverables', '')) ?: null,
            'video_duration' => trim((string)$this->input('video_duration', '')) ?: null,
            'key_message'    => trim((string)$this->input('key_message', '')) ?: null,
            'must_say'       => trim((string)$this->input('must_say', '')) ?: null,
            'forbidden'      => trim((string)$this->input('forbidden', '')) ?: null,
            'cta'            => trim((string)$this->input('cta', '')) ?: null,
            'shoot_date'     => $this->input('shoot_date') ?: null,
            'delivery_date'  => $this->input('delivery_date') ?: null,
            'revisions'      => (int)$this->input('revisions', 2),
            'usage_rights'   => trim((string)$this->input('usage_rights', '')) ?: null,
            'ad_usage_period'=> trim((string)$this->input('ad_usage_period', '')) ?: null,
            'raw_footage'    => !empty($this->input('raw_footage')) ? 1 : 0,
            'fee'            => (float)$this->input('fee', 0),
            'payment_date'   => $this->input('payment_date') ?: null,
        ];
    }
}
