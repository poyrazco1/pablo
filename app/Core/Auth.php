<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Auth — Kimlik doğrulama ve oturum sahibi kullanıcı yönetimi.
 * - password_hash / password_verify kullanır.
 * - Login rate limiting (brute-force koruması).
 * - Session fixation koruması (regenerate).
 */
final class Auth
{
    private static ?array $user = null;

    public static function attempt(string $email, string $password): bool
    {
        $db = Database::instance();
        $user = $db->fetch(
            'SELECT * FROM users WHERE email = :email AND deleted_at IS NULL LIMIT 1',
            ['email' => $email]
        );

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }
        if ((int)$user['is_active'] !== 1) {
            return false;
        }

        // Şifre yeniden hashlenmeli mi?
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $db->update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], ['id' => $user['id']]);
        }

        self::login($user);
        return true;
    }

    public static function login(array $user): void
    {
        Session::regenerate(); // session fixation koruması
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_role'] = $user['role'];
        self::$user = $user;

        Database::instance()->update('users', ['last_login_at' => date('Y-m-d H:i:s')], ['id' => $user['id']]);
    }

    public static function check(): bool
    {
        return isset($_SESSION['user_id']);
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    }

    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        if (!self::check()) {
            return null;
        }
        self::$user = Database::instance()->fetch(
            'SELECT * FROM users WHERE id = :id AND deleted_at IS NULL LIMIT 1',
            ['id' => self::id()]
        );
        return self::$user;
    }

    public static function isAdmin(): bool
    {
        $user = self::user();
        return $user !== null && ($user['role'] ?? '') === 'admin';
    }

    public static function logout(): void
    {
        self::$user = null;
        Session::destroy();
    }

    // ---- Rate limiting ----
    public static function tooManyAttempts(string $email): bool
    {
        $max = (int)Config::get('security.login_max_attempts', 5);
        $key = self::attemptKey($email);
        $attempts = $_SESSION[$key] ?? ['count' => 0, 'until' => 0];
        if ($attempts['count'] >= $max && time() < $attempts['until']) {
            return true;
        }
        return false;
    }

    public static function recordFailedAttempt(string $email): void
    {
        $key = self::attemptKey($email);
        $lockout = (int)Config::get('security.login_lockout', 900);
        $attempts = $_SESSION[$key] ?? ['count' => 0, 'until' => 0];
        $attempts['count']++;
        $attempts['until'] = time() + $lockout;
        $_SESSION[$key] = $attempts;
    }

    public static function clearAttempts(string $email): void
    {
        unset($_SESSION[self::attemptKey($email)]);
    }

    public static function secondsUntilUnlock(string $email): int
    {
        $attempts = $_SESSION[self::attemptKey($email)] ?? null;
        if (!$attempts) return 0;
        return max(0, $attempts['until'] - time());
    }

    private static function attemptKey(string $email): string
    {
        return '_login_attempts_' . md5(strtolower($email));
    }
}
