# İçerik Üreticisi Rehberi ve İçerik Robotu

Sosyal medya hesabı büyütme, içerik üretimi, UGC çalışmaları, marka iş birlikleri
ve gelir elde etme üzerine hazırlanmış **etkileşimli bir eğitim + üretim panelidir**.
Uzun bir rehberi okumak yerine kullanıcı; adım adım ilerler, görevlerini takip eder,
quiz çözer, içerik üretir, takvim oluşturur, markalarla çalışmayı yönetir ve
KPI sonuçlarını kaydeder.

Bu bir blog sitesi değildir; kişisel bir **eğitim paneli + görev takip sistemi +
içerik üretim asistanı + içerik planlama aracı + UGC çalışma paneli + marka iş
birliği rehberi + sosyal medya gelişim sistemidir**.

---

## Özellikler

- **Onboarding sihirbazı** (8 adım) + kişiselleştirilmiş başlangıç özeti
- **Motive edici dashboard**: ilerleme halkası, seviye, günlük seri, bugünkü görevler,
  kaldığın yerden devam, haftalık içerik planı, hızlı işlemler
- **Eğitim sistemi**: 9 modül, 18 ders, görsel yol haritası, Markdown ders içerikleri,
  iyi/kötü örnekler, kontrol listeleri, not alma, kaldığın yeri otomatik kaydetme
- **Quiz motoru**: tek/çok seçenekli, doğru-yanlış, senaryo soruları; geçme notu,
  soru bazında geri bildirim, tekrar çözme
- **Görev sistemi**: günlük görevler, gün sonu değerlendirmesi, **İlk 7 Gün programı**
- **İçerik Robotu**: 10 üretim aracı (fikir, Reels senaryo, kanca, caption, 30 günlük
  plan, çekim planı, seri, UGC senaryo, marka mesajı, dönüştürücü)
- **Servis tabanlı yapay zekâ**: OpenAI, Anthropic, Gemini ve özel (OpenAI uyumlu)
  sağlayıcılar; API anahtarı yoksa **şablon tabanlı** üretim (açıkça etiketlenir)
- **Kırmızı bayrak tespiti**: sağlık iddiası ve hak kaybı (süresiz kullanım, ham
  görüntü) uyarıları
- **İçerik yönetimi**: kütüphane (arama/filtre), içerik sütunları, aylık takvim
  (sürükle-bırak), Kanban görünümü
- **Marka & UGC**: marka araştırması, iletişim takibi, iş birliği briefi (onay kapısı),
  UGC portföyü
- **KPI takibi**: 12 metrik, otomatik oran hesaplama, amaca göre değerlendirme,
  haftalık değerlendirme, gelişim raporları
- **Oyunlaştırma**: puanlar **gerçek verilerden** hesaplanır (anti-cheat), 8 seviye,
  rozetler, günlük seri
- **Bildirim merkezi** + **yönetim paneli** (kullanıcı, modül/ders, prompt, AI, sistem)
- Açık/koyu tema, tam responsive, Türkçe arayüz

---

## Teknik Altyapı

| Bileşen | Değer |
|---|---|
| Dil | PHP 8.2+ (PHP 8.4 üzerinde test edildi) |
| Veritabanı | MySQL 5.7+ / MariaDB 10.4+ (test: MariaDB 10.11) |
| Erişim | PDO (prepared statements) |
| Ön yüz | HTML5, CSS3, Vanilla JavaScript, Fetch API |
| Karakter seti | utf8mb4 |
| Bağımlılık | **Yok** — Composer/Node/build sistemi gerekmez |

Kullanılmayanlar: Laravel, React, Vue, Node.js, Docker, `.env`, karmaşık build sistemleri.
Tüm ayarlar `config.php` üzerinden yönetilir.

---

## Kurulum

### 1. Dosyaları yükleyin
Proje dosyalarını web kök dizinine (Plesk'te `httpdocs/`) yükleyin.

### 2. Veritabanını oluşturun
Plesk > **Veritabanları** > Veritabanı ekle (utf8mb4). Ardından `install.sql`'i içe aktarın:

```bash
mysql -u KULLANICI -p VERITABANI < install.sql
```
veya Plesk > phpMyAdmin > **İçe Aktar** ile `install.sql` dosyasını yükleyin.

`install.sql` tek dosyada **tüm tabloları, örnek eğitim içeriğini ve başlangıç
kayıtlarını** oluşturur (36 tablo).

### 3. `config.php` düzenleyin
`config.php` içindeki veritabanı bilgilerini kendi hesabınıza göre güncelleyin:

```php
'db' => [
    'driver'   => 'mysql',
    'host'     => 'localhost',
    'database' => 'VERITABANI_ADINIZ',
    'username' => 'KULLANICI',
    'password' => 'ŞİFRE',
],
```
Ayrıca `app.key` değerini uzun rastgele bir dizeyle değiştirin ve canlıda
`app.debug` değerini `false` bırakın. HTTPS kullanıyorsanız `security.cookie_secure`
değerini `true` yapın.

> **Not:** İlk kurulum için `config.example.php` dosyasını `config.php` olarak
> kopyalayabilirsiniz.

### 4. Klasör izinleri
Aşağıdaki dizinler web sunucusu tarafından yazılabilir olmalıdır (genelde `755`,
gerekiyorsa `775`):

```
uploads/         (kullanıcı dosyaları)
storage/logs/    (hata logları)
storage/cache/   (önbellek)
```

### 5. Giriş yapın
Tarayıcıdan siteyi açın ve varsayılan yönetici ile giriş yapın:

- **E-posta:** `admin@example.com`
- **Şifre:** `Admin1234!`

> İlk girişten sonra **Profil > Şifre Değiştir** ile şifrenizi mutlaka değiştirin.

Yeni içerik üreticisi hesapları **Yönetim > Kullanıcılar** üzerinden eklenir;
bu hesaplar ilk girişte onboarding sihirbazından geçer.

### Alt klasöre kurulum
Site bir alt klasörde çalışacaksa (`ornek.com/uygulama`), `config.php` içinde
`app.base_url` değerini ayarlayın ve `.htaccess` içindeki `RewriteBase` satırını açın.

---

## Yapay Zekâ API Ayarları

İçerik Robotu, API anahtarı **olmadan da** çalışır (şablon tabanlı üretim). Gerçek
yapay zekâ üretimi için `config.php` içindeki `ai` bölümüne anahtarınızı girin:

```php
'ai' => [
    'enabled'          => true,
    'default_provider' => 'anthropic',   // openai | anthropic | gemini | custom
    'providers' => [
        'anthropic' => [
            'api_key' => 'sk-ant-...',    // sunucu tarafında kalır
            'model'   => 'claude-3-5-haiku-latest',
            ...
        ],
    ],
],
```

**Güvenlik:** API anahtarları yalnızca sunucu tarafında kullanılır. Tarayıcıya,
JavaScript'e veya HTML kaynağına **asla** gönderilmez. Yönetim > Yapay Zekâ Ayarları
ekranından sağlayıcı seçimi ve aktif/pasif durumu değiştirilebilir; **anahtarlar
yalnızca `config.php`'den yönetilir**.

Sağlayıcı sınıfları: `AIProviderInterface`, `OpenAIProvider`, `AnthropicProvider`,
`GeminiProvider`, `CustomProvider`, `AIContentService`, `PromptTemplateService`,
`AIUsageLogger`. Promptlar veritabanında tutulur ve Yönetim > Promptlar'dan düzenlenir.

---

## Cron (opsiyonel)

Bildirimler ve ilerleme, kullanıcı panele her girdiğinde otomatik hesaplanır; bu
nedenle **cron zorunlu değildir**. İsteğe bağlı olarak günlük bir hatırlatma taraması
için aşağıdaki gibi bir görev tanımlanabilir (ileride e-posta bildirimi eklenirse):

```
# Her sabah 08:00 (örnek — e-posta gönderimi yapılandırıldığında anlamlıdır)
0 8 * * * php /var/www/vhosts/SITE/httpdocs/index.php >/dev/null 2>&1
```

---

## Veritabanı Tabloları (özet)

| Grup | Tablolar |
|---|---|
| Kullanıcı | `users`, `user_profiles`, `user_settings`, `onboarding_answers` |
| Eğitim | `learning_modules`, `lessons`, `lesson_progress`, `user_notes` |
| Quiz | `quizzes`, `quiz_questions`, `quiz_answers`, `quiz_attempts`, `quiz_attempt_answers` |
| Görev | `tasks`, `task_templates`, `daily_reflections` |
| İlerleme | `user_progress`, `achievements`, `user_achievements` |
| İçerik | `content_pillars`, `content_ideas`, `content_scripts`, `content_calendar`, `content_metrics`, `weekly_reviews` |
| Marka/UGC | `brands`, `brand_contacts`, `brand_followups`, `ugc_projects`, `collaboration_briefs` |
| Yapay Zekâ | `prompt_templates`, `ai_generations`, `ai_usage_logs` |
| Sistem | `notifications`, `system_settings`, `activity_logs` |

Silinmesi sakıncalı kayıtlarda **soft delete** (`deleted_at`) kullanılır. Performans
için gerekli alanlarda index tanımlıdır. Foreign key ilişkileri kuruludur.

---

## Güvenlik

- PDO prepared statements (SQL injection koruması)
- CSRF token doğrulaması (tüm POST/PUT/DELETE)
- XSS kaçışı (`e()` yardımcısı ile tüm çıktılar)
- `password_hash` / `password_verify`, otomatik rehash
- Güvenli oturum yönetimi (httponly, samesite, idle timeout, session fixation koruması)
- Login rate limiting (5 deneme / 15 dk kilit)
- Yetki kontrolleri (auth/admin/onboarded middleware)
- **Kullanıcı sahipliği kontrolü**: bir kullanıcı URL'yi değiştirerek başkasının
  verisine erişemez (403)
- Dosya yükleme: MIME + boyut + güvenli ad kontrolü (`config.php`)
- `uploads/` ve `storage/` dizinlerinde PHP çalıştırma kapalı (.htaccess)
- Hassas hata mesajları kullanıcıya gösterilmez (loglanır)

---

## Test Edilenler

Test ortamı: **PHP 8.4.19 + MariaDB 10.11**. `install.sql` temiz veritabanında
sorunsuz kurulur (36 tablo). Aşağıdaki senaryolar doğrulandı:

1. ✅ Yeni kullanıcı giriş yapabiliyor, yanlış şifre reddediliyor (rate limit çalışıyor)
2. ✅ Onboarding cevapları kaydediliyor
3. ✅ Kullanıcı kaldığı dersten devam edebiliyor
4. ✅ Ders ilerlemesi doğru hesaplanıyor
5. ✅ Quiz sonucu doğru hesaplanıyor (%100 / %0 doğrulandı)
6. ✅ Başarısız quiz tekrar çözülebiliyor
7. ✅ Günlük görev tamamlanabiliyor, ilerlemeye yansıyor (+puan/rozet/seri)
8. ✅ İçerik robotu sonuç üretebiliyor (10 araç)
9. ✅ API olmadığında şablon fallback çalışıyor ve açıkça etiketleniyor
10. ✅ İçerik takvimine kayıt eklenebiliyor, Kanban durumları değişebiliyor
11. ✅ Marka takip tarihi kaydediliyor
12. ✅ KPI oranları doğru hesaplanıyor (etkileşim %13.75 doğrulandı)
13. ✅ Kullanıcı başka kullanıcının verisine erişemiyor (403)
14. ✅ Formlar CSRF korumalı (eksik token → 419)
15. ✅ Brief onaylanmadan çekime hazır işaretlenemiyor
16. ✅ 39 GET rotası 200 döndürüyor, PHP hata logunda kritik hata yok

---

## Bilinen Sınırlamalar

- **E-posta gönderimi yapılandırılmamıştır.** "Şifremi unuttum" sıfırlama bağlantısı
  üretir ve sunucu loguna yazar; SMTP entegrasyonu bu sürümde yoktur. Şifre sıfırlama
  mekanizması (token üretimi/doğrulama/süre) tam çalışır.
- Bu sistem **hukuki veya veterinerlik tavsiyesi vermez**; kırmızı bayrak uyarıları
  genel farkındalık amaçlıdır.
- Yapay zekâ üretimi için geçerli bir API anahtarı gerekir; anahtar yoksa çıktılar
  şablon tabanlıdır (ve öyle etiketlenir).

---

## Dosya Yapısı

```
/
├── index.php              # ön denetleyici (front controller)
├── config.php             # tüm ayarlar
├── config.example.php     # örnek ayar dosyası
├── install.sql            # tam kurulum (şema + veriler)
├── .htaccess              # yönlendirme + güvenlik
├── app/
│   ├── bootstrap.php       # otomatik yükleyici + başlatma
│   ├── routes.php          # yönlendirme tablosu
│   ├── Core/               # Router, Database, Auth, Csrf, View, ...
│   ├── Controllers/        # denetleyiciler (+ Admin/)
│   ├── Models/             # veri modelleri
│   ├── Services/           # iş mantığı (+ AI/ sağlayıcıları)
│   ├── Helpers/            # yardımcı fonksiyonlar + araç tanımları
│   ├── Middleware/         # (Core/Middleware.php)
│   └── Views/              # görünümler (layouts, partials, ...)
├── assets/{css,js,images}
├── uploads/               # kullanıcı dosyaları (yazılabilir)
├── storage/{logs,cache}   # log ve önbellek (yazılabilir)
└── content/guide-source.md  # rehberin kaynak metni
```

Varsayılan yönetici: `admin@example.com` / `Admin1234!` (ilk girişte değiştirin).
