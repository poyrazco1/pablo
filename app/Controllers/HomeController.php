<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;

final class HomeController extends Controller
{
    public function index(): string
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user && (int)($user['onboarding_completed'] ?? 0) === 0) {
                $this->redirect('/onboarding');
            }
            $this->redirect('/dashboard');
        }
        $this->redirect('/login');
    }
}
