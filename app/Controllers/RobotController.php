<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Helpers\RobotTools;
use App\Services\AI\AIContentService;

final class RobotController extends Controller
{
    public function index(): string
    {
        return $this->view('content/robot', [
            'title'    => 'İçerik Robotu',
            '_active'  => 'robot',
            'tools'    => RobotTools::all(),
            'status'   => AIContentService::providerStatus(),
        ]);
    }

    public function tool(string $tool): string
    {
        $def = RobotTools::get($tool);
        if (!$def) { http_response_code(404); return (new ErrorController())->notFound(); }

        // Kullanıcının sütunlarını öner (pillars alanı için)
        $pillars = Database::instance()->fetchAll(
            'SELECT name FROM content_pillars WHERE (user_id=:u OR (user_id IS NULL AND is_template=1)) AND deleted_at IS NULL ORDER BY user_id DESC, id LIMIT 12',
            ['u' => Auth::id()]
        );
        $pillarNames = array_map(fn($p) => $p['name'], $pillars);

        return $this->view('content/robot_tool', [
            'title'    => $def['name'],
            '_active'  => 'robot',
            'toolKey'  => $tool,
            'tool'     => $def,
            'status'   => AIContentService::providerStatus(),
            'pillarSuggestion' => implode(', ', array_slice($pillarNames, 0, 6)),
        ]);
    }

    public function generate(): string
    {
        $userId = Auth::id();
        $toolKey = (string)$this->input('tool', '');
        $def = RobotTools::get($toolKey);
        if (!$def) {
            return $this->json(['ok' => false, 'error' => 'Geçersiz araç.'], 422);
        }

        // Girdileri topla
        $inputs = [];
        foreach ($def['fields'] as $f) {
            $inputs[$f[0]] = trim((string)$this->input($f[0], ''));
        }
        // Ek bayraklar
        $inputs['is_collab'] = !empty($this->input('is_collab')) ? 1 : 0;
        $inputs['health_claim'] = !empty($this->input('health_claim')) ? 1 : 0;

        $result = AIContentService::generate($userId, $toolKey, $inputs);

        // Çıktıyı sunucu tarafında HTML'e render et (tutarlı görünüm)
        $html = View::renderPartial('content/robot_output', [
            'toolKey' => $toolKey,
            'output'  => $result['output'],
        ]);

        return $this->json([
            'ok'          => true,
            'is_fallback' => $result['is_fallback'],
            'note'        => $result['note'],
            'provider'    => $result['provider'],
            'model'       => $result['model'],
            'html'        => $html,
            'output_json' => json_encode($result['output'], JSON_UNESCAPED_UNICODE),
            'text'        => $this->toPlainText($result['output']),
            'title'       => $this->suggestTitle($toolKey, $inputs, $result['output']),
        ]);
    }

    private function suggestTitle(string $toolKey, array $inputs, array $output): string
    {
        $def = RobotTools::get($toolKey);
        $topic = $inputs['topic'] ?? ($inputs['brand'] ?? ($output['title'] ?? ($output['series_title'] ?? '')));
        $base = $def['name'] ?? 'İçerik';
        return trim($base . ($topic ? ' — ' . mb_substr((string)$topic, 0, 60) : ''));
    }

    /** Yapılandırılmış çıktıyı kopyalanabilir düz metne çevirir. */
    private function toPlainText(mixed $data, int $depth = 0): string
    {
        if (is_string($data) || is_numeric($data)) {
            return (string)$data;
        }
        if (!is_array($data)) return '';
        $lines = [];
        $indent = str_repeat('  ', $depth);
        foreach ($data as $key => $val) {
            $label = is_int($key) ? '•' : (self::labelFor((string)$key) . ':');
            if (is_array($val)) {
                $lines[] = $indent . $label;
                $lines[] = $this->toPlainText($val, $depth + 1);
            } else {
                $lines[] = $indent . $label . ' ' . (string)$val;
            }
        }
        return implode("\n", $lines);
    }

    private static function labelFor(string $key): string
    {
        $map = [
            'ideas'=>'Fikirler','title'=>'Başlık','hooks'=>'Kancalar','best_hook'=>'En güçlü kanca',
            'script'=>'Senaryo','hook'=>'Kanca','build'=>'Gelişme','payoff'=>'Sonuç','cta'=>'CTA',
            'shots'=>'Çekim planı','on_screen_text'=>'Ekran yazıları','voiceover'=>'Seslendirme',
            'caption'=>'Açıklama','hashtags'=>'Hashtagler','music'=>'Müzik','duration_estimate'=>'Süre',
            'edit_notes'=>'Düzenleme notları','alt_version'=>'Alternatif','risks'=>'Riskler ve uyarılar',
            'plan'=>'Plan','episodes'=>'Bölümler','series_title'=>'Seri adı','format'=>'Format',
            'short'=>'Kısa','medium'=>'Orta','long'=>'Uzun','comment_starter'=>'Yorum tetikleyici',
            'subject'=>'Konu','message'=>'Mesaj','tips'=>'İpuçları','result'=>'Sonuç','notes'=>'Notlar',
            'problem'=>'Problem','solution'=>'Çözüm','proof'=>'Kanıt','approach'=>'Yaklaşım','text'=>'Metin',
            'day'=>'Gün','pillar'=>'Sütun','goal'=>'Amaç','no'=>'No','setup'=>'Kurulum','props'=>'Aksesuar','note'=>'Not','target_format'=>'Hedef format',
        ];
        return $map[$key] ?? ucfirst($key);
    }
}
