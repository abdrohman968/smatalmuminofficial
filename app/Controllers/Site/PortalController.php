<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\SchoolProfile;

final class PortalController extends SiteController
{
    public function index(Request $request): void
    {
        $user = Auth::user();
        $role = (string)($user['role'] ?? '');

        $this->render('portal', [
            'title' => 'Portal',
            'metaTitle' => 'Portal Sekolah | ' . SchoolProfile::name(),
            'metaDescription' => 'Portal ini menjadi pintu masuk bagi murid, guru, dan administrator ' . SchoolProfile::name() . '.',
            'active' => '',
            'dashboardUrl' => $role === 'student' ? '/student/dashboard' : ($role !== '' ? '/admin/dashboard' : ''),
            'breadcrumbs' => [
                ['label' => 'Beranda', 'href' => '/'],
                ['label' => 'Portal'],
            ],
        ]);
    }

    public function login(Request $request): never
    {
        Response::redirect('/login', 302);
    }
}
