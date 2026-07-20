<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Core\Validator;
use App\Core\Config;
use App\Models\ActivityLog;

final class AuthController extends Controller
{
    public function showLogin(): string
    {
        return $this->view('auth/login', ['title' => 'Giriş Yap'], 'auth');
    }

    public function login(): string
    {
        $email = trim((string)$this->input('email', ''));
        $password = (string)$this->input('password', '');

        $v = new Validator(['email' => $email, 'password' => $password], ['email' => 'E-posta', 'password' => 'Şifre']);
        if (!$v->validate(['email' => 'required|email', 'password' => 'required'])) {
            Session::flash('error', 'Lütfen e-posta ve şifrenizi doğru girin.');
            $_SESSION['_old'] = ['email' => $email];
            $this->redirect('/login');
        }

        // Rate limiting
        if (Auth::tooManyAttempts($email)) {
            $secs = Auth::secondsUntilUnlock($email);
            Session::flash('error', 'Çok fazla başarısız deneme. Lütfen ' . ceil($secs / 60) . ' dakika sonra tekrar deneyin.');
            $this->redirect('/login');
        }

        if (Auth::attempt($email, $password)) {
            Auth::clearAttempts($email);
            ActivityLog::record(Auth::id(), 'login', 'user', Auth::id());
            $user = Auth::user();
            if ($user && (int)($user['onboarding_completed'] ?? 0) === 0) {
                $this->redirect('/onboarding');
            }
            $this->redirect('/dashboard');
        }

        Auth::recordFailedAttempt($email);
        Session::flash('error', 'E-posta veya şifre hatalı.');
        $_SESSION['_old'] = ['email' => $email];
        $this->redirect('/login');
    }

    public function logout(): string
    {
        if (Auth::check()) {
            ActivityLog::record(Auth::id(), 'logout', 'user', Auth::id());
        }
        Auth::logout();
        Session::start();
        Session::flash('success', 'Çıkış yaptınız. Görüşmek üzere!');
        $this->redirect('/login');
    }

    public function showForgot(): string
    {
        return $this->view('auth/forgot', ['title' => 'Şifremi Unuttum'], 'auth');
    }

    public function forgot(): string
    {
        $email = trim((string)$this->input('email', ''));
        $db = Database::instance();
        $user = $db->fetch('SELECT id FROM users WHERE email = :e AND deleted_at IS NULL', ['e' => $email]);

        if ($user) {
            $token = bin2hex(random_bytes(32));
            $db->update('users', [
                'reset_token'      => hash('sha256', $token),
                'reset_expires_at' => date('Y-m-d H:i:s', time() + 3600),
            ], ['id' => $user['id']]);

            $link = url('/reset-password?token=' . $token . '&email=' . urlencode($email));
            // E-posta gönderimi bu sürümde yapılandırılmamıştır (bkz. README > Bilinen Sınırlamalar).
            // Sıfırlama bağlantısı sunucu loguna yazılır; yönetici buradan iletebilir.
            error_log('[PASSWORD RESET] ' . $email . ' -> ' . $link);
        }

        // Güvenlik: e-postanın kayıtlı olup olmadığını açık etme
        Session::flash('success', 'Eğer bu e-posta kayıtlıysa, şifre sıfırlama bağlantısı oluşturuldu. Yöneticinizle iletişime geçin.');
        $this->redirect('/login');
    }

    public function showReset(): string
    {
        $token = (string)$this->input('token', '');
        $email = (string)$this->input('email', '');
        return $this->view('auth/reset', [
            'title' => 'Şifre Sıfırla',
            'token' => $token,
            'email' => $email,
        ], 'auth');
    }

    public function reset(): string
    {
        $token = (string)$this->input('token', '');
        $email = (string)$this->input('email', '');
        $password = (string)$this->input('password', '');

        $min = (int)Config::get('security.password_min', 8);
        $v = new Validator(
            ['password' => $password, 'password_confirmation' => $this->input('password_confirmation')],
            ['password' => 'Şifre']
        );
        if (!$v->validate(['password' => "required|min:$min|confirmed"])) {
            Session::flash('error', implode(' ', $v->firstErrors()));
            $this->redirect('/reset-password?token=' . urlencode($token) . '&email=' . urlencode($email));
        }

        $db = Database::instance();
        $user = $db->fetch(
            'SELECT id FROM users WHERE email = :e AND reset_token = :t AND reset_expires_at > :now AND deleted_at IS NULL',
            ['e' => $email, 't' => hash('sha256', $token), 'now' => date('Y-m-d H:i:s')]
        );

        if (!$user) {
            Session::flash('error', 'Sıfırlama bağlantısı geçersiz veya süresi dolmuş.');
            $this->redirect('/login');
        }

        $db->update('users', [
            'password_hash'    => password_hash($password, PASSWORD_DEFAULT),
            'reset_token'      => null,
            'reset_expires_at' => null,
        ], ['id' => $user['id']]);

        ActivityLog::record((int)$user['id'], 'password_reset', 'user', (int)$user['id']);
        Session::flash('success', 'Şifreniz güncellendi. Yeni şifrenizle giriş yapabilirsiniz.');
        $this->redirect('/login');
    }
}
