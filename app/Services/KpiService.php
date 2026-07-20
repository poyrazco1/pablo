<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * KpiService — İçerik metriklerinden oranları hesaplar ve analiz üretir.
 * Başarıyı yalnızca beğeniye göre değil, içeriğin AMACINA göre değerlendirir.
 */
final class KpiService
{
    /** Ham metriklerden oranları hesaplar (%). */
    public static function rates(array $m): array
    {
        $reach = max(1, (int)($m['reach'] ?: $m['views'] ?: 1));
        $views = max(1, (int)($m['views'] ?: $reach));
        $eng = (int)$m['likes'] + (int)$m['comments'] + (int)$m['saves'] + (int)$m['shares'];
        $watch = (float)$m['avg_watch_seconds'];

        return [
            'engagement_rate'  => round($eng / $reach * 100, 2),
            'save_rate'        => round((int)$m['saves'] / $reach * 100, 2),
            'share_rate'       => round((int)$m['shares'] / $reach * 100, 2),
            'comment_rate'     => round((int)$m['comments'] / $reach * 100, 2),
            'follower_conv'    => round((int)$m['new_followers'] / $reach * 100, 2),
            'completion_rate'  => (float)$m['completion_rate'],
        ];
    }

    /** İçeriğin amacına göre birincil metrik ve etiket. */
    public static function primaryForGoal(?string $goal, array $rates): array
    {
        return match ($goal) {
            'Kaydetme almak'    => ['key' => 'save_rate', 'label' => 'Kaydetme oranı', 'value' => $rates['save_rate']],
            'Paylaşım almak'    => ['key' => 'share_rate', 'label' => 'Paylaşım oranı', 'value' => $rates['share_rate']],
            'Yorum almak'       => ['key' => 'comment_rate', 'label' => 'Yorum oranı', 'value' => $rates['comment_rate']],
            'Takipçi kazanmak'  => ['key' => 'follower_conv', 'label' => 'Takipçiye dönüşüm', 'value' => $rates['follower_conv']],
            default             => ['key' => 'engagement_rate', 'label' => 'Etkileşim oranı', 'value' => $rates['engagement_rate']],
        };
    }

    /** Kullanıcının metrik girilmiş içeriklerini oranlarıyla döndürür. */
    public static function contentWithMetrics(int $userId, ?string $since = null): array
    {
        $db = Database::instance();
        $params = ['u' => $userId];
        $dateCond = '';
        if ($since) { $dateCond = ' AND c.publish_date >= :since'; $params['since'] = $since; }
        $rows = $db->fetchAll(
            "SELECT c.id, c.title, c.platform, c.goal, c.publish_date, c.pillar_id,
                    m.views, m.reach, m.likes, m.comments, m.saves, m.shares,
                    m.profile_visits, m.new_followers, m.link_clicks, m.avg_watch_seconds, m.completion_rate
             FROM content_calendar c JOIN content_metrics m ON m.content_id=c.id
             WHERE c.user_id=:u AND c.deleted_at IS NULL $dateCond
             ORDER BY c.publish_date DESC", $params
        );
        foreach ($rows as &$r) {
            $r['rates'] = self::rates($r);
            $r['primary'] = self::primaryForGoal($r['goal'], $r['rates']);
        }
        unset($r);
        return $rows;
    }

    /** Genel analiz özeti (dashboard bölümleri). */
    public static function analytics(int $userId): array
    {
        $db = Database::instance();
        $all = self::contentWithMetrics($userId);

        // En iyi / en kötü (etkileşim oranına göre)
        $sorted = $all;
        usort($sorted, fn($a, $b) => $b['rates']['engagement_rate'] <=> $a['rates']['engagement_rate']);
        $best = array_slice($sorted, 0, 3);
        $worst = array_slice(array_reverse($sorted), 0, 3);

        // Sütun performansı (ortalama etkileşim)
        $pillarPerf = [];
        foreach ($all as $r) {
            if (!$r['pillar_id']) continue;
            $pillarPerf[$r['pillar_id']]['sum'] = ($pillarPerf[$r['pillar_id']]['sum'] ?? 0) + $r['rates']['engagement_rate'];
            $pillarPerf[$r['pillar_id']]['n'] = ($pillarPerf[$r['pillar_id']]['n'] ?? 0) + 1;
        }
        $pillarNames = [];
        foreach ($db->fetchAll('SELECT id, name FROM content_pillars WHERE user_id=:u', ['u' => $userId]) as $p) {
            $pillarNames[$p['id']] = $p['name'];
        }
        $pillarStats = [];
        foreach ($pillarPerf as $pid => $d) {
            $pillarStats[] = ['name' => $pillarNames[$pid] ?? 'Sütun', 'avg' => round($d['sum'] / $d['n'], 2), 'count' => $d['n']];
        }
        usort($pillarStats, fn($a, $b) => $b['avg'] <=> $a['avg']);

        // Platform performansı
        $platformPerf = [];
        foreach ($all as $r) {
            $pl = $r['platform'] ?: 'Bilinmiyor';
            $platformPerf[$pl]['sum'] = ($platformPerf[$pl]['sum'] ?? 0) + $r['rates']['engagement_rate'];
            $platformPerf[$pl]['n'] = ($platformPerf[$pl]['n'] ?? 0) + 1;
        }
        $platformStats = [];
        foreach ($platformPerf as $pl => $d) {
            $platformStats[] = ['name' => $pl, 'avg' => round($d['sum'] / $d['n'], 2), 'count' => $d['n']];
        }
        usort($platformStats, fn($a, $b) => $b['avg'] <=> $a['avg']);

        // Son 7 / 30 gün + önceki döneme göre değişim
        $now = time();
        $last7 = self::sumRange($all, date('Y-m-d', $now - 7 * 86400), date('Y-m-d', $now));
        $last30 = self::sumRange($all, date('Y-m-d', $now - 30 * 86400), date('Y-m-d', $now));
        $prev30 = self::sumRange($all, date('Y-m-d', $now - 60 * 86400), date('Y-m-d', $now - 30 * 86400));
        $change = $prev30['views'] > 0 ? round(($last30['views'] - $prev30['views']) / $prev30['views'] * 100) : ($last30['views'] > 0 ? 100 : 0);

        return [
            'total'         => count($all),
            'best'          => $best,
            'worst'         => $worst,
            'pillarStats'   => $pillarStats,
            'platformStats' => $platformStats,
            'last7'         => $last7,
            'last30'        => $last30,
            'prev30'        => $prev30,
            'change'        => $change,
        ];
    }

    private static function sumRange(array $all, string $from, string $to): array
    {
        $sum = ['views'=>0,'reach'=>0,'likes'=>0,'comments'=>0,'saves'=>0,'shares'=>0,'new_followers'=>0,'count'=>0];
        foreach ($all as $r) {
            if ($r['publish_date'] && $r['publish_date'] >= $from && $r['publish_date'] <= $to) {
                foreach (['views','reach','likes','comments','saves','shares','new_followers'] as $k) {
                    $sum[$k] += (int)$r[$k];
                }
                $sum['count']++;
            }
        }
        return $sum;
    }
}
