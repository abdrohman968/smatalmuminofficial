<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Core\Request;
use App\Core\Response;
use App\Core\SchoolProfile;

final class CbtController extends SiteController
{
    public function index(Request $request): void
    {
        $this->render('cbt', [
            'title' => 'CBT',
            'metaTitle' => 'Computer Based Test | ' . SchoolProfile::name(),
            'metaDescription' => 'Halaman ini memuat panduan peserta dan pintu masuk ke layanan ujian berbasis komputer di ' . SchoolProfile::name() . '.',
            'active' => 'cbt',
            'faqs' => $this->faqs->active('cbt', 10),
            'announcements' => $this->posts->latest('announcement', 3),
            'breadcrumbs' => [
                ['label' => 'Beranda', 'href' => '/'],
                ['label' => 'CBT'],
            ],
        ]);
    }

    public function section(Request $request, string $section): never
    {
        if (!in_array($section, ['panduan', 'jadwal', 'hasil'], true)) {
            Response::redirect('/cbt', 302);
        }

        Response::redirect('/cbt#' . $section, 302);
    }

    public function results(Request $request): never
    {
        Response::redirect('/login', 302);
    }
}
