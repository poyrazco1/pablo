<?php
declare(strict_types=1);

namespace App\Helpers;

/**
 * RobotTools — İçerik Robotu araçlarının tanımları (form alanları dahil).
 * Formlar bu tanımlardan otomatik oluşturulur.
 */
final class RobotTools
{
    public static function platforms(): array
    {
        return ['Instagram Reels','TikTok','YouTube Shorts','Instagram gönderisi','Instagram hikâyesi','Carousel','UGC reklam videosu','Marka tanıtım videosu'];
    }

    public static function goals(): array
    {
        return ['Eğlendirmek','Eğitmek','Güven oluşturmak','Takipçi kazanmak','Yorum almak','Kaydetme almak','Paylaşım almak','Ürün tanıtmak','Satış yapmak','Marka dikkatini çekmek','UGC portföyü oluşturmak'];
    }

    public static function ugcFormats(): array
    {
        return ['Problem–çözüm','Deneyim aktarımı','Ürün testi','Öncesi–sonrası','Unboxing','Günlük kullanım','Yorum/testimonial','Reklam senaryosu'];
    }

    public static function messageTypes(): array
    {
        return ['İlk DM','İlk e-posta','Takip mesajı','Fiyat teklifi mesajı','Ücretsiz ürün teklifine cevap','Kullanım hakkı pazarlığı','Revizyon sınırı açıklaması','Ham görüntü ücretlendirmesi','Olumsuz teklifi reddetme'];
    }

    public static function convertFormats(): array
    {
        return ['Story serisi','Carousel gönderisi','TikTok videosu','YouTube Shorts','Marka sunumu'];
    }

    /** Tüm araç tanımları. */
    public static function all(): array
    {
        $P = self::platforms(); $G = self::goals();
        return [
            'quick_ideas' => [
                'name' => 'Hızlı Fikir Üretici', 'icon' => '💡',
                'desc' => 'Nişine uygun 10 içerik fikri üretir.',
                'fields' => [
                    ['topic', 'Ana konu', 'text', [], 'Örn: kedi bakımı, komik anlar'],
                    ['platform', 'Platform', 'select', $P],
                    ['content_goal', 'İçeriğin amacı', 'select', $G],
                ],
            ],
            'reels_script' => [
                'name' => 'Reels Senaryo Üretici', 'icon' => '🎬',
                'desc' => 'Kanca–gelişme–sonuç–CTA yapısında tam senaryo hazırlar.',
                'fields' => [
                    ['topic', 'Ana konu', 'text', [], 'Örn: kedimin sabah rutini'],
                    ['platform', 'Platform', 'select', $P],
                    ['duration', 'Video süresi (sn)', 'text', [], 'Örn: 20-30'],
                    ['content_goal', 'Amaç', 'select', $G],
                    ['brand_tone', 'Marka tonu', 'text', [], 'Örn: samimi ve eğlenceli'],
                    ['cta', 'CTA (eylem çağrısı)', 'text', [], 'Örn: Kaydet, sonra lazım olacak'],
                ],
            ],
            'hook_generator' => [
                'name' => 'Kanca Üretici', 'icon' => '🪝',
                'desc' => 'Farklı psikolojik yaklaşımlarla güçlü kancalar üretir.',
                'fields' => [
                    ['topic', 'Ana konu', 'text', [], 'Örn: kedi beslenmesi'],
                    ['platform', 'Platform', 'select', $P],
                    ['target_audience', 'Hedef kitle', 'text', [], 'Örn: yeni kedi sahipleri'],
                ],
            ],
            'caption_generator' => [
                'name' => 'Caption Üretici', 'icon' => '✍️',
                'desc' => 'Kısa, orta ve uzun açıklama seçenekleri verir.',
                'fields' => [
                    ['topic', 'Ana konu', 'text', [], ''],
                    ['platform', 'Platform', 'select', $P],
                    ['content_goal', 'Amaç', 'select', $G],
                    ['cta', 'CTA', 'text', [], ''],
                ],
            ],
            'thirty_day_plan' => [
                'name' => '30 Günlük İçerik Planı', 'icon' => '📆',
                'desc' => 'Sütunlarını dengeleyen 30 günlük takvim oluşturur.',
                'fields' => [
                    ['pillars', 'İçerik sütunları (virgülle)', 'text', [], 'Boş bırakırsan sütunların kullanılır'],
                    ['brand_tone', 'Marka tonu', 'text', [], ''],
                ],
            ],
            'weekly_shoot_plan' => [
                'name' => 'Haftalık Çekim Planı', 'icon' => '🎥',
                'desc' => 'Tek çekim gününde birden çok içerik için liste üretir.',
                'fields' => [
                    ['pillars', 'İçerik sütunları (virgülle)', 'text', [], 'Boş bırakırsan sütunların kullanılır'],
                    ['setting', 'Çekim ortamı', 'text', [], 'Örn: salon, doğal ışık'],
                    ['count', 'Kaç içerik?', 'number', [], '5'],
                ],
            ],
            'content_series' => [
                'name' => 'İçerik Serisi Üretici', 'icon' => '📚',
                'desc' => 'Aynı başlık altında en az 10 bölümlük seri tasarlar.',
                'fields' => [
                    ['topic', 'Seri konusu', 'text', [], 'Örn: kedimin halleri'],
                    ['platform', 'Platform', 'select', $P],
                ],
            ],
            'ugc_script' => [
                'name' => 'UGC Senaryo Üretici', 'icon' => '📦',
                'desc' => 'Marka için samimi UGC senaryosu hazırlar.',
                'fields' => [
                    ['brand', 'Marka', 'text', [], ''],
                    ['product', 'Ürün', 'text', [], ''],
                    ['ugc_format', 'UGC formatı', 'select', self::ugcFormats()],
                    ['content_goal', 'Amaç', 'select', $G],
                ],
            ],
            'brand_message' => [
                'name' => 'Marka İletişim Üretici', 'icon' => '✉️',
                'desc' => 'DM, e-posta, takip ve pazarlık metinleri üretir.',
                'fields' => [
                    ['message_type', 'Mesaj türü', 'select', self::messageTypes()],
                    ['brand', 'Marka', 'text', [], ''],
                    ['context', 'Bağlam / teklif detayı', 'textarea', [], 'Örn: ürün karşılığı iş birliği teklif ettiler'],
                ],
            ],
            'content_converter' => [
                'name' => 'İçerik Dönüştürücü', 'icon' => '🔄',
                'desc' => 'Bir içerik fikrini başka formatlara dönüştürür.',
                'fields' => [
                    ['source_content', 'Kaynak içerik', 'textarea', [], 'Dönüştürmek istediğin Reels fikri/senaryosu'],
                    ['target_format', 'Hedef format', 'select', self::convertFormats()],
                    ['platform', 'Platform', 'select', self::platforms()],
                ],
            ],
        ];
    }

    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }
}
