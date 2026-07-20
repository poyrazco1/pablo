<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Middleware — Rota öncesi kontroller (auth, admin, guest).
 */
final class Middleware
{
    public static function run(string $name): void
    {
        switch ($name) {
            case 'auth':
                if (!Auth::check()) {
                    Session::flash('error', 'Devam etmek için giriş yapmalısınız.');
                    self::redirect('/login');
                }
                break;

            case 'admin':
                if (!Auth::check()) {
                    self::redirect('/login');
                }
                if (!Auth::isAdmin()) {
                    http_response_code(403);
                    Session::flash('error', 'Bu alana erişim yetkiniz yok.');
                    self::redirect('/dashboard');
                }
                break;

            case 'guest':
                if (Auth::check()) {
                    self::redirect('/dashboard');
                }
                break;

            case 'onboarded':
                // Onboarding tamamlanmamışsa sihirbaza yönlendir
                if (Auth::check()) {
                    $user = Auth::user();
                    if ($user && (int)($user['onboarding_completed'] ?? 0) === 0) {
                        self::redirect('/onboarding');
                    }
                }
                break;
        }
    }

    private static function redirect(string $to): void
    {
        $base = rtrim((string)Config::get('app.base_url', ''), '/');
        header('Location: ' . $base . $to);
        exit;
    }
}
