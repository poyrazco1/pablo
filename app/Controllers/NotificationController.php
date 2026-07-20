<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Models\Notification;

final class NotificationController extends Controller
{
    public function index(): string
    {
        $userId = Auth::id();
        \App\Services\NotificationService::generateFor($userId);
        $notifications = Notification::forUser($userId, 60);
        return $this->view('notifications/index', [
            'title'         => 'Bildirimler',
            '_active'       => 'notifications',
            'notifications' => $notifications,
        ]);
    }

    public function markRead(string $id): string
    {
        Notification::markRead((int)$id, Auth::id());
        if ($this->wantsJson()) return $this->json(['ok' => true]);
        $this->back();
    }

    public function markAllRead(): string
    {
        Notification::markAllRead(Auth::id());
        if ($this->wantsJson()) return $this->json(['ok' => true]);
        $this->back();
    }
}
