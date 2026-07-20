<?php
declare(strict_types=1);

namespace App\Services\AI;

/**
 * FallbackContentGenerator — API anahtarı yokken çalışan ŞABLON TABANLI üretici.
 *
 * ÖNEMLİ: Buradan üretilen çıktı yapay zekâ çıktısı gibi sunulmaz; kullanıcıya
 * "şablon tabanlı" olduğu açıkça bildirilir. Yine de gerçek ve uygulanabilir
 * bir başlangıç iskeleti üretir (boş/sahte içerik değildir).
 */
final class FallbackContentGenerator
{
    public static function generate(string $toolKey, array $v): array
    {
        $method = 'gen_' . $toolKey;
        if (method_exists(self::class, $method)) {
            return self::$method($v);
        }
        return ['result' => 'Bu araç için şablon üretici bulunamadı.'];
    }

    private static function subject(array $v): string
    {
        $topic = trim((string)($v['topic'] ?? ''));
        $pet = trim((string)($v['pet_name'] ?? ''));
        if ($topic !== '') return $topic;
        if ($pet !== '') return $pet;
        return 'içeriğin';
    }

    private static function gen_quick_ideas(array $v): array
    {
        $s = self::subject($v);
        $pet = $v['pet_name'] ?? 'karakterin';
        $ideas = [
            "$s hakkında “kimsenin anlatmadığı 3 gerçek” videosu",
            "$pet ile beklenmedik bir “öncesi–sonrası” anı",
            "Takipçilerin en çok sorduğu soruya 20 saniyede yanıt: $s",
            "$s konusunda yapılan en yaygın 3 hata ve doğrusu",
            "$pet in bir günü: hızlandırılmış mini vlog",
            "“$s dersen bunu dene” formatında pratik ipucu",
            "$pet in komik tepkisi + ilişkilendirilebilir bir başlık",
            "Trend bir sesi $s temasına uyarlayan kısa video",
            "$s ile ilgili bir mit yıkma: “Herkes yanlış biliyor”",
            "Topluluk sorusu: “$s konusunda seninki de böyle mi?”",
        ];
        return ['ideas' => $ideas];
    }

    private static function gen_reels_script(array $v): array
    {
        $s = self::subject($v);
        $pet = $v['pet_name'] ?? 'karakterin';
        $cta = $v['cta'] ?? 'Aynısını yaşayan varsa yorumla';
        $dur = $v['duration'] ?? '20-30';
        $hooks = [
            "İlk 3 saniye: “$s hakkında bunu bilmiyordun.”",
            "İlk 3 saniye: güçlü bir $pet görüntüsü + “Sonuna kadar izle.”",
            "İlk 3 saniye: “Herkes $s konusunda aynı hatayı yapıyor.”",
        ];
        return [
            'title'  => ucfirst($s) . ' — kısa video senaryosu',
            'hooks'  => $hooks,
            'best_hook' => $hooks[0],
            'script' => [
                'hook'   => $hooks[0],
                'build'  => "Gelişme: $pet ile $s temasını göster. Merakı besleyen tek bir soru bırak, ritmi düşürme, gereksiz boşlukları kes.",
                'payoff' => "Sonuç: İzleyiciye net bir ödül/çözüm ver ($s ile ilgili tatmin edici an).",
                'cta'    => $cta,
            ],
            'shots' => [
                'Sahne 1 (0-3sn): Kanca görüntüsü — yakın çekim',
                'Sahne 2 (3-15sn): Gelişme — orta çekim, hareket',
                'Sahne 3 (son 3-5sn): Ödül anı + CTA metni',
            ],
            'on_screen_text' => ['Kanca cümlesi', 'Merak sorusu', $cta],
            'voiceover' => "Kısa, enerjik anlatım: $s temasını 2-3 cümlede özetle.",
            'caption'   => ucfirst($s) . " 🐾 " . $cta,
            'hashtags'  => self::hashtags($v),
            'music'     => 'Enerjik/trend bir ses; kanca anında vurgu.',
            'duration_estimate' => $dur . ' sn',
            'edit_notes' => 'İlk kareyi en güçlü görüntü yap. Alt yazı ekle. İlk 3 saniyede kesme kullan.',
            'alt_version' => "Alternatif: aynı fikri “liste” formatında (3 madde) kur.",
            'risks' => RiskDetector::analyze($s . ' ' . ($v['topic'] ?? ''), !empty($v['is_collab']), !empty($v['health_claim'])),
        ];
    }

    private static function gen_hook_generator(array $v): array
    {
        $s = self::subject($v);
        $approaches = [
            'merak'            => "“$s hakkında bunu bilmiyordun…”",
            'çatışma'         => "“Herkes $s konusunda yanılıyor.”",
            'beklenmedik sonuç'=> "Güçlü bir görüntüyle aç: “Sonu seni şaşırtacak.”",
            'hata'             => "“$s yapanların %90ı bu hatayı yapıyor.”",
            'liste'            => "“$s için 3 hızlı ipucu.”",
            'hikâye'          => "“Şunu yaşadım ve $s hakkındaki her şeyi değiştirdi…”",
            'meydan okuma'     => "“$s konusunda 7 gün dene, farkı gör.”",
            'öncesi–sonrası'  => "İlk saniyede öncesi/sonrası dönüşümünü göster.",
        ];
        $hooks = [];
        foreach ($approaches as $ap => $text) {
            $hooks[] = ['approach' => $ap, 'text' => $text];
        }
        return ['hooks' => $hooks, 'best_hook' => $hooks[0]['text']];
    }

    private static function gen_caption_generator(array $v): array
    {
        $s = self::subject($v);
        $cta = $v['cta'] ?? 'Kaydet, sonra lazım olacak';
        return [
            'short'  => ucfirst($s) . " 🐾",
            'medium' => ucfirst($s) . " — küçük ama işe yarar bir an. $cta.",
            'long'   => ucfirst($s) . " hakkında kısa bir hatırlatma:\n\nBu içeriği hazırlarken amacım sana pratik bir fayda bırakmaktı. Sen de deniyorsan yorumda paylaş.\n\n$cta 👇",
            'hashtags' => self::hashtags($v),
            'comment_starter' => "Seninki de böyle mi? Evet / Hayır 👇",
        ];
    }

    private static function gen_thirty_day_plan(array $v): array
    {
        $pillars = self::pillarList($v);
        $goals = ['Takipçi kazanmak', 'Kaydetme almak', 'Yorum almak', 'Güven oluşturmak', 'Eğlendirmek'];
        $formats = ['Reels', 'Carousel', 'Story serisi', 'Kısa video'];
        $plan = [];
        for ($day = 1; $day <= 30; $day++) {
            $pillar = $pillars[($day - 1) % count($pillars)];
            $plan[] = [
                'day'    => $day,
                'pillar' => $pillar,
                'title'  => "$pillar — $day. gün içeriği",
                'goal'   => $goals[($day - 1) % count($goals)],
                'format' => $formats[($day - 1) % count($formats)],
            ];
        }
        return ['plan' => $plan];
    }

    private static function gen_weekly_shoot_plan(array $v): array
    {
        $pillars = self::pillarList($v);
        $pet = $v['pet_name'] ?? 'karakterin';
        $count = max(3, (int)($v['count'] ?? 5));
        $shots = [];
        for ($i = 1; $i <= $count; $i++) {
            $pillar = $pillars[($i - 1) % count($pillars)];
            $shots[] = [
                'title' => "$pillar için klip #$i",
                'pillar'=> $pillar,
                'setup' => "Aynı ışık/mekân kurulumu; $pet ile doğal an.",
                'props' => 'Gerekli aksesuar / ürün',
                'note'  => 'Yatay + dikey çek; birden çok kanca dene.',
            ];
        }
        return ['shots' => $shots];
    }

    private static function gen_content_series(array $v): array
    {
        $s = self::subject($v);
        $episodes = [];
        for ($i = 1; $i <= 10; $i++) {
            $episodes[] = [
                'no'    => $i,
                'title' => "Bölüm $i: $s — yeni bir varyasyon",
                'hook'  => "“$s serisinin $i. bölümü — bunu kaçırma.”",
            ];
        }
        return [
            'series_title' => ucfirst($s) . ' serisi',
            'format'       => 'Sabit kalıp + her bölümde değişen tema',
            'episodes'     => $episodes,
        ];
    }

    private static function gen_ugc_script(array $v): array
    {
        $product = $v['product'] ?? 'ürün';
        $brand = $v['brand'] ?? 'marka';
        $format = $v['ugc_format'] ?? 'Problem–çözüm';
        return [
            'format' => $format,
            'script' => [
                'hook'    => "“$product ile ilgili şunu fark ettim…”",
                'problem' => "Karşılaştığın gerçek bir sorunu samimi biçimde anlat.",
                'solution'=> "$brand — $product ürününün bu sorunu nasıl kolaylaştırdığını göster.",
                'proof'   => "Gerçek bir kullanım anı / öncesi–sonrası (abartısız).",
                'cta'     => "Denemek isteyen profildeki bağlantıya bakabilir.",
            ],
            'shots' => ['Ürünü elde tutan yakın çekim', 'Kullanım anı', 'Sonuç/tepki'],
            'on_screen_text' => ['Sorun', 'Çözüm', 'Sonuç'],
            'risks' => array_merge(
                ['UGC samimi olmalı; kurumsal reklam gibi okunmasın.'],
                RiskDetector::analyze("$product $brand " . ($v['topic'] ?? ''), true, !empty($v['health_claim']))
            ),
        ];
    }

    private static function gen_brand_message(array $v): array
    {
        $type = $v['message_type'] ?? 'İlk DM';
        $account = $v['account_name'] ?? 'hesabım';
        $brand = $v['brand'] ?? '[marka]';
        $cat = $v['content_category'] ?? 'içerik';
        $templates = [
            'İlk DM' => [
                'subject' => 'İş birliği önerisi',
                'message' => "Merhaba $brand ekibi! Ben $account — $cat üzerine içerik üretiyorum. Markanızı gerçekten takip ediyorum ve sizin için samimi bir UGC deneyim videosu hazırlayabilirim. Örnek işlerimi paylaşabilir miyim? Uygun olur mu?",
            ],
            'İlk e-posta' => [
                'subject' => "İş birliği: $account x $brand",
                'message' => "Merhaba,\n\nBen $account. $cat alanında içerik üretiyorum. $brand için ürününüzü öne çıkaran 30 saniyelik bir UGC videosu önermek istiyorum.\n\nPortföyümü ve koşulları ekte paylaşabilirim. Görüşmek isterseniz çok memnun olurum.\n\nSaygılarımla,\n$account",
            ],
            'Takip mesajı' => [
                'subject' => 'Kısa bir hatırlatma',
                'message' => "Merhaba, geçen hafta ilettiğim iş birliği önerisiyle ilgili nazikçe hatırlatmak istedim. İlginizi çekerse memnuniyetle detay paylaşırım. İyi çalışmalar!",
            ],
            'Ücretsiz ürün teklifine cevap' => [
                'subject' => 'Teklif hakkında',
                'message' => "Teklifiniz için teşekkürler! Ürünü memnuniyetle denerim. Reklam kullanım hakkı içeren işler için süreli ve ücretli bir yapı uyguluyorum; ham görüntü talep edilirse ayrı ücretlendiriyorum. Size uygun bir paket önerebilir miyim?",
            ],
            'Kullanım hakkı pazarlığı' => [
                'subject' => 'Kullanım hakkı',
                'message' => "İçeriğin reklam olarak kullanımı için süreli bir lisans öneriyorum (ör. 3 ay). Süresiz kullanım ayrı değerlendirilir. Bu şekilde ilerleyebilir miyiz?",
            ],
        ];
        $t = $templates[$type] ?? $templates['İlk DM'];
        return [
            'subject' => $t['subject'],
            'message' => $t['message'],
            'tips'    => [
                'Markaya özel 1 detay ekle (gerçekten incelediğini göster).',
                'Net bir sonraki adım bırak (portföy linki + “uygun mu?”).',
                'Haklarını koru: süresiz/ücretsiz kullanım ve ham görüntüden kaçın.',
            ],
        ];
    }

    private static function gen_content_converter(array $v): array
    {
        $src = $v['source_content'] ?? 'kaynak içerik';
        $target = $v['target_format'] ?? 'Story serisi';
        return [
            'target_format' => $target,
            'result' => "“" . mb_substr($src, 0, 120) . "” içeriğini $target formatına uyarlama:\n\n"
                . "1) Ana mesajı koru, uzunluğu hedef formata göre ayarla.\n"
                . "2) $target için uygun kanca ve görsel akışı kur.\n"
                . "3) CTA'yı platforma uygun biçimde yeniden yaz.",
            'notes' => 'Her platformun izleyici beklentisi farklıdır; birebir kopyalama yerine uyarlama yap.',
        ];
    }

    // -------- yardımcılar --------
    private static function pillarList(array $v): array
    {
        $raw = $v['pillars'] ?? '';
        if (is_array($raw)) $raw = implode(',', $raw);
        $list = array_values(array_filter(array_map('trim', explode(',', (string)$raw))));
        if (empty($list)) {
            $list = ['Eğlenceli anlar', 'Günlük yaşam', 'Bilgilendirici', 'Ürün deneyimleri'];
        }
        return $list;
    }

    private static function hashtags(array $v): array
    {
        $cat = mb_strtolower((string)($v['content_category'] ?? 'içerik'), 'UTF-8');
        $base = ['#kedi', '#catsofinstagram', '#reels', '#keşfet', '#pati'];
        $base[] = '#' . preg_replace('/[^a-z0-9]/', '', str_replace(' ', '', $cat));
        return array_values(array_unique($base));
    }
}
