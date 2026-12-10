<?php

declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\NotificationRepository;

final class NotificationController
{
    public function __construct(private NotificationRepository $notifications) {}

    public function index(Request $request): void
    {
        $user = Auth::requireRole('student');
        $userId = (int)$user['id'];

        Response::view('student/notifikasi', [
            'title' => 'Notifikasi',
            'activeMenu' => 'notifications',
            'items' => $this->notifications->forUser($userId, 60),
            'unread' => $this->notifications->unreadCount($userId),
            'csrf' => Csrf::token(),
        ]);
    }

    public function markAll(Request $request): never
    {
        $user = Auth::requireRole('student');
        Csrf::verify($request->csrfToken());

        $this->notifications->markAllRead((int)$user['id']);

        Response::redirect('/student/notifikasi?success=' . urlencode('Semua notifikasi ditandai sudah dibaca.'));
    }
}