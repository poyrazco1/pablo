<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Models\User;

final class SettingsController extends Controller
{
    public function index(): string
    {
        return $this->view('settings/index', [
            'title'    => 'Ayarlar',
            '_active'  => 'settings',
            'settings' => User::settings(Auth::id()),
        ]);
    }

    public function update(): string
    {
        $userId = Auth::id();
        $db = Database::instance();

        // Tema hızlı değişimi (JS'ten AJAX)
        if ($this->input('_only') === 'theme') {
            $theme = $this->input('theme') === 'dark' ? 'dark' : 'light';
            User::settings($userId); // satırın varlığını garanti et
            $db->update('user_settings', ['theme' => $theme], ['user_id' => $userId]);
            if ($this->wantsJson()) return $this->json(['ok' => true]);
            $this->back();
        }

        $theme = $this->input('theme') === 'dark' ? 'dark' : 'light';
        User::settings($userId);
        $db->update('user_settings', [
            'theme'        => $theme,
            'email_notify' => !empty($this->input('email_notify')) ? 1 : 0,
        ], ['user_id' => $userId]);

        Session::flash('success', 'Ayarların kaydedildi.');
        $this->redirect('/settings');
    }
}
