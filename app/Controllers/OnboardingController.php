<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Models\User;
use App\Models\ActivityLog;
use App\Services\Gamification;

final class OnboardingController extends Controller
{
    public function index(): string
    {
        $user = Auth::user();
        // Zaten tamamlandıysa panele gönder
        if ((int)($user['onboarding_completed'] ?? 0) === 1) {
            $this->redirect('/dashboard');
        }
        $profile = User::profile(Auth::id());
        return $this->view('onboarding/wizard', [
            'title'   => 'Başlangıç Sihirbazı',
            'user'    => $user,
            'profile' => $profile,
        ], 'blank');
    }

    public function save(): string
    {
        $userId = Auth::id();
        $in = $this->all();

        // Profil verileri
        $profileData = [
            'account_name'        => trim((string)($in['account_name'] ?? '')) ?: null,
            'pet_name'            => trim((string)($in['pet_name'] ?? '')) ?: null,
            'content_category'    => trim((string)($in['content_category'] ?? '')) ?: null,
            'instagram_handle'    => trim((string)($in['instagram_handle'] ?? '')) ?: null,
            'tiktok_handle'       => trim((string)($in['tiktok_handle'] ?? '')) ?: null,
            'youtube_handle'      => trim((string)($in['youtube_handle'] ?? '')) ?: null,
            'followers_instagram' => (int)($in['followers_instagram'] ?? 0),
            'followers_tiktok'    => (int)($in['followers_tiktok'] ?? 0),
            'followers_youtube'   => (int)($in['followers_youtube'] ?? 0),
            'main_goal'           => trim((string)($in['main_goal'] ?? '')) ?: null,
            'target_audience'     => trim((string)($in['target_audience'] ?? '')) ?: null,
            'content_language'    => trim((string)($in['content_language'] ?? 'Türkçe')) ?: 'Türkçe',
            'brand_tone'          => trim((string)($in['brand_tone'] ?? '')) ?: null,
            'weekly_hours'        => (int)($in['weekly_hours'] ?? 0),
            'weekly_post_goal'    => max(1, (int)($in['weekly_post_goal'] ?? 3)),
            'wants_ugc'           => !empty($in['wants_ugc']) ? 1 : 0,
            'brand_collab_goal'   => trim((string)($in['brand_collab_goal'] ?? '')) ?: null,
            'monthly_income_goal' => (float)($in['monthly_income_goal'] ?? 0),
        ];
        User::updateProfile($userId, $profileData);

        // Onboarding cevaplarını ayrı ayrı sakla
        $db = Database::instance();
        $answerKeys = ['experience_level', 'posting_regularity', 'first_30_goal', 'main_goal', 'target_audience', 'brand_tone'];
        foreach ($answerKeys as $key) {
            if (isset($in[$key]) && $in[$key] !== '') {
                $db->insert('onboarding_answers', [
                    'user_id'      => $userId,
                    'step_key'     => $key,
                    'answer_value' => is_array($in[$key]) ? implode(', ', $in[$key]) : (string)$in[$key],
                ]);
            }
        }

        // Başlangıç seviye tespiti — bu bir ÖNERİdir; gerçek seviye puanla kazanılır.
        // (Herkes dürüst şekilde 0 puanla "Başlangıç" seviyesinden başlar.)
        $recommended = $this->detectStartingLevel($in, $profileData);
        $db->insert('onboarding_answers', [
            'user_id' => $userId, 'step_key' => 'recommended_start', 'answer_value' => $recommended,
        ]);
        $db->update('users', ['onboarding_completed' => 1], ['id' => $userId]);

        // Seviye, sayaç ve rozetleri gerçek verilere göre hesapla
        Gamification::recompute($userId);
        ActivityLog::record($userId, 'onboarding_complete', 'user', $userId, ['recommended' => $recommended]);

        Session::flash('success', 'Harika! Başlangıç kurulumun tamamlandı.');
        $this->redirect('/onboarding/summary');
    }

    public function summary(): string
    {
        $userId = Auth::id();
        $user = Auth::user();
        $profile = User::profile($userId);

        $db = Database::instance();
        $answers = $db->fetchAll('SELECT step_key, answer_value FROM onboarding_answers WHERE user_id=:u ORDER BY id', ['u' => $userId]);
        $answerMap = [];
        foreach ($answers as $a) { $answerMap[$a['step_key']] = $a['answer_value']; }

        $level = Gamification::levelForPoints((int)$user['total_points']);

        // Kişiselleştirilmiş ilk 3 öncelik
        $priorities = $this->buildPriorities($profile, $answerMap);

        return $this->view('onboarding/summary', [
            'title'      => 'Başlangıç Özetin',
            'user'       => $user,
            'profile'    => $profile,
            'level'      => $level,
            'answers'    => $answerMap,
            'priorities' => $priorities,
        ], 'app');
    }

    private function detectStartingLevel(array $in, array $profile): string
    {
        $exp = (string)($in['experience_level'] ?? 'yeni');
        $regular = (string)($in['posting_regularity'] ?? 'hayir');
        $followers = (int)$profile['followers_instagram'] + (int)$profile['followers_tiktok'] + (int)$profile['followers_youtube'];

        $score = 0;
        $score += match ($exp) { 'deneyimli' => 2, 'orta' => 1, default => 0 };
        $score += $regular === 'evet' ? 1 : 0;
        if ($followers >= 5000) $score += 2; elseif ($followers >= 1000) $score += 1;

        return match (true) {
            $score >= 4 => 'icerik_uretici',
            $score >= 2 => 'duzen_kurucu',
            default     => 'baslangic',
        };
    }

    private function buildPriorities(array $profile, array $answers): array
    {
        $p = [];
        if (empty($profile['account_name']) || empty($profile['content_category'])) {
            $p[] = 'Marka konumlandırmanı netleştir: hesabının tek cümlelik amacını yaz.';
        } else {
            $p[] = 'Konumlandırman hazır — ilk içerik sütunlarını (3-5) belirleyerek yayın düzenini kur.';
        }
        $p[] = 'İlk 7 Gün programını başlat ve ilk iki Reels senaryonu İçerik Robotu ile üret.';
        if (!empty($profile['wants_ugc'])) {
            $p[] = 'UGC hedefin var: evindeki bir ürünle ilk örnek UGC senaryonu hazırla ve portföye ekle.';
        } else {
            $p[] = 'İlk içeriğini yayınla ve sonuçlarını KPI Takibi ile ölçmeye başla.';
        }
        return array_slice($p, 0, 3);
    }
}
