<?php
/**
 * config.php — Merkezi yapılandırma dosyası
 * ------------------------------------------------------------------
 * Tüm ayarlar bu dosyadan yönetilir. `.env` KULLANILMAZ.
 * Bu dosyayı Plesk hosting hesabınıza yükledikten sonra veritabanı
 * bilgilerini ve (varsa) yapay zekâ API anahtarlarınızı girin.
 *
 * GÜVENLİK: API anahtarları YALNIZCA sunucu tarafında kullanılır.
 * Tarayıcıya, JavaScript'e veya HTML kaynağına asla gönderilmez.
 * ------------------------------------------------------------------
 */

declare(strict_types=1);

return [

    // ----------------------------------------------------------------
    // Uygulama Ayarları
    // ----------------------------------------------------------------
    'app' => [
        'name'      => 'İçerik Üreticisi Rehberi',
        'env'       => 'production',          // production | development
        'debug'     => false,                 // Canlıda MUTLAKA false olmalı
        'base_url'  => '',                    // Örn: https://alanadi.com veya /altklasor. Boş = otomatik algıla
        'timezone'  => 'Europe/Istanbul',
        'locale'    => 'tr',
        'key'       => '29d8bbe5263b23951a14dbc063db26c2afff36ed85095a3b6455ede52735ac82', // oturum/imza güvenliği için
    ],

    // ----------------------------------------------------------------
    // Veritabanı Ayarları (MySQL / MariaDB)
    // ----------------------------------------------------------------
    'db' => [
        'driver'    => 'mysql',               // mysql (üretim) | sqlite (yalnızca test)
        'host'      => 'localhost',
        'port'      => 3306,
        'database'  => 'yhonca',
        'username'  => 'yhoncapablo',
        'password'  => '&sqW6q~tlFVnj7b0',
        'charset'   => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        // sqlite sürücüsü için (yalnızca yerel test):
        'sqlite_path' => __DIR__ . '/storage/cache/test.sqlite',
    ],

    // ----------------------------------------------------------------
    // Oturum / Güvenlik
    // ----------------------------------------------------------------
    'security' => [
        'session_name'      => 'icerikrehberi_sess',
        'session_lifetime'  => 60 * 60 * 8,   // 8 saat (saniye)
        'cookie_secure'     => false,          // HTTPS kullanıyorsanız true yapın
        'cookie_samesite'   => 'Lax',
        'login_max_attempts'=> 5,              // rate limit: bu sayıdan sonra kilit
        'login_lockout'     => 15 * 60,        // 15 dakika kilit
        'password_min'      => 8,
    ],

    // ----------------------------------------------------------------
    // Dosya Yükleme
    // ----------------------------------------------------------------
    'uploads' => [
        'path'          => __DIR__ . '/uploads',
        'max_size'      => 5 * 1024 * 1024,    // 5 MB
        'allowed_mimes' => [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
        ],
    ],

    // ----------------------------------------------------------------
    // Yapay Zekâ Sağlayıcı Ayarları
    // ----------------------------------------------------------------
    // API anahtarı boş bırakılırsa sistem otomatik olarak ŞABLON TABANLI
    // (fallback) üretime geçer ve kullanıcıya bunu açıkça bildirir.
    // ----------------------------------------------------------------
    'ai' => [
        'enabled'          => true,            // false = her zaman şablon üretimi
        'default_provider' => 'anthropic',     // openai | anthropic | gemini | custom

        'providers' => [
            'openai' => [
                'api_key'  => '',              // sk-...
                'model'    => 'gpt-4o-mini',
                'base_url' => 'https://api.openai.com/v1',
                'timeout'  => 60,
            ],
            'anthropic' => [
                'api_key'  => '',              // sk-ant-...
                'model'    => 'claude-3-5-haiku-latest',
                'base_url' => 'https://api.anthropic.com/v1',
                'version'  => '2023-06-01',
                'timeout'  => 60,
            ],
            'gemini' => [
                'api_key'  => '',
                'model'    => 'gemini-1.5-flash',
                'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
                'timeout'  => 60,
            ],
            'custom' => [
                'api_key'  => '',
                'model'    => 'custom-model',
                'base_url' => '',              // OpenAI uyumlu /chat/completions endpointi
                'timeout'  => 60,
            ],
        ],

        'max_tokens'  => 2000,
        'temperature' => 0.8,
    ],
];
