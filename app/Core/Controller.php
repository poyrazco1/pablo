<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Controller — Tüm denetleyicilerin temel sınıfı.
 * Görünüm oluşturma, yönlendirme, JSON yanıtı ve girdi yardımcıları sağlar.
 */
abstract class Controller
{
    protected function view(string $template, array $data = [], ?string $layout = 'app'): string
    {
        // Ortak layout verilerini enjekte et
        if ($layout !== null && $layout !== 'auth') {
            $data['_user'] = Auth::user();
            $data['_flashes'] = Session::getFlashes();
            if (Auth::check()) {
                $data['_unread_notifications'] = \App\Models\Notification::unreadCount(Auth::id());
            }
        } else {
            $data['_flashes'] = Session::getFlashes();
        }
        $data['_csrf'] = Csrf::token();
        $data['_active'] = $data['_active'] ?? '';
        return View::render($template, $data, $layout);
    }

    protected function json(array $data, int $status = 200): string
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    protected function redirect(string $to): never
    {
        $base = rtrim((string)Config::get('app.base_url', ''), '/');
        header('Location: ' . $base . $to);
        exit;
    }

    protected function back(): never
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '/dashboard';
        header('Location: ' . $ref);
        exit;
    }

    protected function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    protected function all(): array
    {
        return array_merge($_GET, $_POST);
    }

    protected function isPost(): bool
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    protected function wantsJson(): bool
    {
        return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    }

    /** Kullanıcı sahipliği kontrolü — başka kullanıcının verisine erişimi engeller. */
    protected function authorizeOwnership(?array $record, string $userKey = 'user_id'): void
    {
        if ($record === null || (int)($record[$userKey] ?? 0) !== Auth::id()) {
            if (!Auth::isAdmin()) {
                http_response_code(403);
                exit('Bu kayda erişim yetkiniz yok.');
            }
        }
    }
}
