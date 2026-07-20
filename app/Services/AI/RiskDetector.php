<?php
declare(strict_types=1);

namespace App\Services\AI;

/**
 * RiskDetector — İçerik ve tekliflerdeki kırmızı bayrakları tespit eder (spec §19).
 * Kesin hukuki/veterinerlik tavsiyesi vermez; farkındalık uyarısı üretir.
 */
final class RiskDetector
{
    private const HEALTH_TERMS = ['tedavi', 'iyileştir', 'hastalığı geçir', 'kanser', 'ilaç yerine', 'şifa', 'garanti eder', 'kesin çözüm', 'yan etkisiz'];
    private const COLLAB_TERMS = ['süresiz', 'sınırsız kullanım', 'ham görüntü', 'tüm haklar', 'sınırsız revizyon', 'telifsiz'];

    /** Metinlerde sağlık iddiası var mı? */
    public static function hasHealthClaim(string $text): bool
    {
        $lower = mb_strtolower($text, 'UTF-8');
        foreach (self::HEALTH_TERMS as $term) {
            if (str_contains($lower, $term)) return true;
        }
        return false;
    }

    /** Verilen metin(ler)e göre uyarı listesi üretir. */
    public static function analyze(string $text, bool $isCollab = false, bool $healthClaimFlag = false): array
    {
        $warnings = [];
        $lower = mb_strtolower($text, 'UTF-8');

        if ($healthClaimFlag || self::hasHealthClaim($text)) {
            $warnings[] = 'Bu içerik sağlık iddiası içeriyor olabilir. "Tedavi eder / iyileştirir" gibi ifadelerden kaçın; bu sistem veterinerlik tavsiyesi vermez.';
        }
        foreach (self::COLLAB_TERMS as $term) {
            if (str_contains($lower, $term)) {
                $warnings[] = 'Dikkat: "' . $term . '" ifadesi bir hak kaybı riski taşıyabilir. Süresiz/sınırsız kullanım hakkı ve ham görüntüleri ücretsiz vermekten kaçın.';
            }
        }
        if ($isCollab) {
            $warnings[] = 'İş birliği içeriğini gizli reklam olarak sunma; iş birliğini açıkça belirt (ör. "iş birliği").';
        }
        return array_values(array_unique($warnings));
    }
}
