<?php
/** @var string $toolKey */ /** @var array $output */
if (!function_exists('robot_label')) {
    function robot_label(string $key): string {
        $map = ['ideas'=>'Fikirler','title'=>'Başlık','hooks'=>'Kancalar','best_hook'=>'⭐ En güçlü kanca','script'=>'Senaryo','hook'=>'Kanca','build'=>'Gelişme','payoff'=>'Sonuç','cta'=>'CTA','shots'=>'Çekim planı','on_screen_text'=>'Ekran yazıları','voiceover'=>'Seslendirme metni','caption'=>'Açıklama (caption)','hashtags'=>'Hashtagler','music'=>'Müzik/ses','duration_estimate'=>'Tahmini süre','edit_notes'=>'Düzenleme notları','alt_version'=>'Alternatif versiyon','risks'=>'⚠️ Riskler ve uyarılar','plan'=>'30 Günlük Plan','episodes'=>'Bölümler','series_title'=>'Seri adı','format'=>'Format','short'=>'Kısa','medium'=>'Orta','long'=>'Uzun','comment_starter'=>'Yorum tetikleyici soru','subject'=>'Konu','message'=>'Mesaj','tips'=>'İpuçları','result'=>'Sonuç','notes'=>'Notlar','problem'=>'Problem','solution'=>'Çözüm','proof'=>'Kanıt','approach'=>'Yaklaşım','text'=>'Metin','day'=>'Gün','pillar'=>'Sütun','goal'=>'Amaç','no'=>'No','setup'=>'Kurulum','props'=>'Aksesuar','note'=>'Not','target_format'=>'Hedef format'];
        return $map[$key] ?? ucwords(str_replace('_', ' ', $key));
    }
}
if (!function_exists('robot_is_list')) {
    function robot_is_list($arr): bool { return is_array($arr) && array_keys($arr) === range(0, count($arr) - 1); }
}
if (!function_exists('robot_render')) {
    function robot_render($data, int $depth = 0): string {
        // Skaler
        if (is_string($data) || is_numeric($data)) {
            return '<div class="ro-val">' . nl2br(e((string)$data)) . '</div>';
        }
        if (!is_array($data)) return '';
        $html = '';
        // Skaler listesi
        if (robot_is_list($data) && !array_filter($data, 'is_array')) {
            $html .= '<ul class="ro-list">';
            foreach ($data as $item) $html .= '<li>' . nl2br(e((string)$item)) . '</li>';
            $html .= '</ul>';
            return $html;
        }
        // Nesne listesi (ör. plan, episodes, hooks)
        if (robot_is_list($data)) {
            $html .= '<div class="ro-cards">';
            foreach ($data as $item) {
                $html .= '<div class="ro-card">' . robot_render($item, $depth + 1) . '</div>';
            }
            $html .= '</div>';
            return $html;
        }
        // Assoc
        foreach ($data as $key => $val) {
            $isRisk = ($key === 'risks');
            $html .= '<div class="ro-field ' . ($isRisk ? 'ro-risk' : '') . '">';
            $html .= '<div class="ro-key">' . e(robot_label((string)$key)) . '</div>';
            $html .= robot_render($val, $depth + 1);
            $html .= '</div>';
        }
        return $html;
    }
}
?>
<style>
.ro-field { margin-bottom: 14px; }
.ro-key { font-weight: 700; font-size: .82rem; text-transform: uppercase; letter-spacing: .03em; color: var(--primary); margin-bottom: 4px; }
.ro-val { white-space: pre-wrap; }
.ro-list { margin: 4px 0; padding-left: 1.2em; }
.ro-list li { margin-bottom: 4px; }
.ro-cards { display: grid; gap: 8px; }
.ro-card { background: var(--surface-2); border-radius: 10px; padding: 10px 12px; }
.ro-card .ro-field { margin-bottom: 6px; }
.ro-card .ro-key { font-size: .74rem; }
.ro-risk .ro-key { color: var(--warn); }
.ro-risk .ro-list li { color: var(--warn); }
</style>
<div class="robot-output"><?= robot_render($output) ?></div>
