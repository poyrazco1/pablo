<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Core\Validator;
use App\Core\Config;
use App\Models\User;
use App\Models\ActivityLog;

final class ProfileController extends Controller
{
    public function index(): string
    {
        $userId = Auth::id();
        return $this->view('profile/index', [
            'title'    => 'Profilim',
            '_active'  => 'profile',
            'user'     => Auth::user(),
            'profile'  => User::profile($userId),
        ]);
    }

    public function update(): string
    {
        $userId = Auth::id();
        $in = $this->all();

        $name = trim((string)($in['name'] ?? ''));
        $v = new Validator(['name' => $name], ['name' => 'Ad soyad']);
        if (!$v->validate(['name' => 'required|min:2|max:120'])) {
            Session::flash('error', implode(' ', $v->firstErrors()));
            $this->redirect('/profile');
        }

        Database::instance()->update('users', ['name' => $name], ['id' => $userId]);

        User::updateProfile($userId, [
            'account_name'        => trim((string)($in['account_name'] ?? '')) ?: null,
            'pet_name'            => trim((string)($in['pet_name'] ?? '')) ?: null,
            'content_category'    => trim((string)($in['content_category'] ?? '')) ?: null,
            'instagram_handle'    => trim((string)($in['instagram_handle'] ?? '')) ?: null,
            'tiktok_handle'       => trim((string)($in['tiktok_handle'] ?? '')) ?: null,
            'youtube_handle'      => trim((string)($in['youtube_handle'] ?? '')) ?: null,
            'followers_instagram' => (int)($in['followers_instagram'] ?? 0),
            'followers_tiktok'    => (int)($in['followers_tiktok'] ?? 0),
            'followers_youtube'   => (int)($in['followers_youtube'] ?? 0),
            'main_goal'           => trim((string)($in['main_goal'] ?? '')) ?: null,
            'target_audience'     => trim((string)($in['target_audience'] ?? '')) ?: null,
            'content_language'    => trim((string)($in['content_language'] ?? 'Türkçe')) ?: 'Türkçe',
            'brand_tone'          => trim((string)($in['brand_tone'] ?? '')) ?: null,
            'weekly_hours'        => (int)($in['weekly_hours'] ?? 0),
            'weekly_post_goal'    => max(1, (int)($in['weekly_post_goal'] ?? 3)),
            'wants_ugc'           => !empty($in['wants_ugc']) ? 1 : 0,
            'brand_collab_goal'   => trim((string)($in['brand_collab_goal'] ?? '')) ?: null,
            'monthly_income_goal' => (float)($in['monthly_income_goal'] ?? 0),
        ]);

        ActivityLog::record($userId, 'profile_update', 'user', $userId);
        Session::flash('success', 'Profilin güncellendi.');
        $this->redirect('/profile');
    }

    public function changePassword(): string
    {
        $userId = Auth::id();
        $current = (string)$this->input('current_password', '');
        $new = (string)$this->input('password', '');
        $min = (int)Config::get('security.password_min', 8);

        $user = Auth::user();
        if (!password_verify($current, $user['password_hash'])) {
            Session::flash('error', 'Mevcut şifren hatalı.');
            $this->redirect('/profile');
        }

        $v = new Validator(
            ['password' => $new, 'password_confirmation' => $this->input('password_confirmation')],
            ['password' => 'Yeni şifre']
        );
        if (!$v->validate(['password' => "required|min:$min|confirmed"])) {
            Session::flash('error', implode(' ', $v->firstErrors()));
            $this->redirect('/profile');
        }

        Database::instance()->update('users', ['password_hash' => password_hash($new, PASSWORD_DEFAULT)], ['id' => $userId]);
        ActivityLog::record($userId, 'password_change', 'user', $userId);
        Session::flash('success', 'Şifren güncellendi.');
        $this->redirect('/profile');
    }
}
