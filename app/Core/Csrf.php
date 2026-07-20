<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Csrf — Cross-Site Request Forgery koruması.
 * Her oturumda bir token üretilir; POST isteklerinde doğrulanır.
 */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function verify(?string $token): bool
    {
        return is_string($token)
            && !empty($_SESSION['_csrf'])
            && hash_equals($_SESSION['_csrf'], $token);
    }

    /** POST/PUT/DELETE isteklerinde token kontrolü. Başarısızsa 419 ile durdurur. */
    public static function check(): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $token = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
            if (!self::verify($token)) {
                http_response_code(419);
                if (self::isAjax()) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['ok' => false, 'error' => 'Oturum doğrulaması başarısız (CSRF). Sayfayı yenileyin.']);
                } else {
                    echo 'Oturum doğrulaması başarısız (CSRF belirteci geçersiz). Lütfen sayfayı yenileyip tekrar deneyin.';
                }
                exit;
            }
        }
    }

    private static function isAjax(): bool
    {
        return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
    }
}
