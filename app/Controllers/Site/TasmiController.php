<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Core\Request;
use App\Core\SchoolProfile;
use App\Repositories\FaqRepository;
use App\Repositories\PageRepository;
use App\Repositories\PostRepository;
use App\Repositories\TasmiRepository;

/**
 * Halaman publik program Tasmi'.
 *
 * Statistik yang tampil hanya dihitung dari setoran berstatus verified, dan
 * jadwal hanya yang berstatus published + ditandai publik. Tidak ada angka
 * atau agenda contoh.
 */
final class TasmiController extends SiteController
{
    public function __construct(
        PageRepository $pages,
        PostRepository $posts,
        FaqRepository $faqs,
        private TasmiRepository $tasmi
    ) {
        parent::__construct($pages, $posts, $faqs);
    }

    public function index(Request $request): void
    {
        $stats = $this->tasmi->publicStats();
        $schedules = $this->tasmi->publicSchedules(6);

        $this->render('tasmi', [
            'title' => "Program Tasmi'",
            'metaTitle' => "Program Tasmi' | " . SchoolProfile::name(),
            'metaDescription' => "Informasi program tasmi' (setoran hafalan Al-Qur'an), jadwal kegiatan, dan capaian hafalan yang sudah diverifikasi.",
            'active' => 'tasmi',
            'bodyClass' => 'page-tasmi',
            'stats' => $stats,
            'schedules' => $schedules,
            'breadcrumbs' => [
                ['label' => 'Beranda', 'href' => '/'],
                ['label' => "Tasmi'"],
            ],
        ]);
    }
}
