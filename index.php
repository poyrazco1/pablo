<?php
declare(strict_types=1);

/**
 * index.php — Ön denetleyici (front controller).
 * Tüm istekler .htaccess aracılığıyla buraya yönlendirilir.
 */

// Yerleşik PHP sunucusunda (php -S) statik dosyaları doğrudan servis et.
// Üretimde Apache/.htaccess bu işi zaten yapar; bu blok yalnızca cli-server içindir.
if (PHP_SAPI === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $file = __DIR__ . $path;
    if ($path !== '/' && is_file($file)) {
        return false;
    }
}

require __DIR__ . '/app/bootstrap.php';

use App\Core\Router;
use App\Core\Csrf;

// CSRF koruması (POST/PUT/DELETE isteklerinde)
Csrf::check();

$router = new Router();
require __DIR__ . '/app/routes.php';

$uri = $_SERVER['REQUEST_URI'] ?? '/';

// base_url alt klasör kurulumlarını destekle
$base = rtrim((string)\App\Core\Config::get('app.base_url', ''), '/');
if ($base !== '') {
    $basePath = parse_url($base, PHP_URL_PATH);
    if ($basePath && str_starts_with($uri, $basePath)) {
        $uri = substr($uri, strlen($basePath));
    }
}

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $uri === '' ? '/' : $uri);
} catch (Throwable $e) {
    error_log('[APP] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (\App\Core\Config::get('app.debug')) {
        http_response_code(500);
        echo '<pre>' . htmlspecialchars($e->getMessage() . "\n\n" . $e->getTraceAsString()) . '</pre>';
    } else {
        http_response_code(500);
        echo (new \App\Controllers\ErrorController())->serverError();
    }
}
