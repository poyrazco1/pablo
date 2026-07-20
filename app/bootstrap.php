<?php
declare(strict_types=1);

/**
 * bootstrap.php — Uygulama başlangıcı.
 * - Otomatik yükleyici (PSR-4 benzeri, App\ -> app/)
 * - Yapılandırma yükleme
 * - Zaman dilimi, hata raporlama, oturum
 */

use App\Core\Config;
use App\Core\Session;

define('APP_ROOT', dirname(__DIR__));
define('APP_PATH', __DIR__);

// ---- Otomatik yükleyici ----
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (str_starts_with($class, $prefix)) {
        $relative = substr($class, strlen($prefix));
        $file = APP_PATH . '/' . str_replace('\\', '/', $relative) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

// ---- Yardımcı fonksiyonlar ----
require APP_PATH . '/Helpers/functions.php';

// ---- Yapılandırma ----
$configFile = APP_ROOT . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('config.php bulunamadı. Lütfen config.example.php dosyasını config.php olarak kopyalayın.');
}
Config::load(require $configFile);

// ---- Hata raporlama ----
if (Config::get('app.debug')) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', APP_ROOT . '/storage/logs/php-error.log');
}

// ---- Zaman dilimi ----
date_default_timezone_set((string)Config::get('app.timezone', 'Europe/Istanbul'));

// ---- Oturum ----
Session::start();

// ---- JSON istek gövdesini ayrıştır ----
// Fetch API ile gönderilen application/json gövdeleri PHP tarafından $_POST'a
// yazılmaz; burada çözüp $_POST ile birleştiriyoruz (CSRF ve girdi erişimi için).
$contentType = $_SERVER['CONTENT_TYPE'] ?? ($_SERVER['HTTP_CONTENT_TYPE'] ?? '');
if (stripos($contentType, 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    if ($raw !== false && $raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $_POST = array_merge($_POST, $decoded);
        }
    }
}
