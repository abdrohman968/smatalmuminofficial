<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Core\Request;
use App\Core\Response;
use App\Core\SchoolProfile;
use App\Core\Settings;
use App\Repositories\FaqRepository;
use App\Repositories\MajorRepository;
use App\Repositories\PageRepository;
use App\Repositories\PostRepository;

final class SpmbController extends SiteController
{
    private const SECTIONS = ['alur', 'syarat', 'program', 'biaya', 'jadwal', 'faq', 'pengumuman', 'daftar-ulang'];

    public function __construct(
        PageRepository $pages,
        PostRepository $posts,
        FaqRepository $faqs,
        private MajorRepository $majors
    ) {
        parent::__construct($pages, $posts, $faqs);
    }

    public function index(Request $request): void
    {
        $docLabels = [
            'kk' => 'Kartu Keluarga',
            'akta' => 'Akta Kelahiran',
            'ijazah' => 'Ijazah / Surat Keterangan Lulus',
            'foto' => 'Pas Foto',
        ];

        $requiredDocs = [];
        foreach ($docLabels as $field => $label) {
            if (Settings::get('ppdb_doc_required_' . $field, '0') === '1') {
                $requiredDocs[] = $label;
            }
        }

        $title = trim((string)Settings::get('ppdb_title', ''));
        if ($title === '') {
            $title = 'Penerimaan Murid Baru';
        }

        $info = trim((string)Settings::get('ppdb_info', ''));

        $this->render('spmb', [
            'title' => 'SPMB',
            'metaTitle' => 'SPMB ' . (string)($this->spmbYear()) . ' | ' . SchoolProfile::name(),
            'metaDescription' => 'Halaman ini memuat informasi mengenai alur, syarat, jadwal, dan pendaftaran SPMB ' . SchoolProfile::name() . '.',
            'active' => 'spmb',
            'ppdbTitle' => $title,
            'ppdbInfo' => $info,
            'requiredDocs' => $requiredDocs,
            'programs' => $this->majors->allActive(),
            'faqs' => $this->faqs->active('spmb', 20),
            'announcements' => $this->posts->latest('announcement', 3),
            'breadcrumbs' => [
                ['label' => 'Beranda', 'href' => '/'],
                ['label' => 'SPMB'],
            ],
        ]);
    }

    public function section(Request $request, string $section): never
    {
        if (!in_array($section, self::SECTIONS, true)) {
            Response::redirect('/spmb', 302);
        }

        Response::redirect('/spmb#' . $section, 302);
    }

    public function daftar(Request $request): never
    {
        Response::redirect('/ppdb/register', 302);
    }

    public function status(Request $request): never
    {
        Response::redirect('/ppdb/check', 302);
    }

    public function pengumuman(Request $request): never
    {
        Response::redirect('/pengumuman', 302);
    }

    public function daftarUlang(Request $request): never
    {
        Response::redirect('/spmb#daftar-ulang', 302);
    }

    private function spmbYear(): string
    {
        $year = trim((string)Settings::get('ppdb_year', ''));
        if ($year === '') {
            $year = trim((string)Settings::get('academic_year_active', ''));
        }

        return $year !== '' ? $year : (string)date('Y');
    }
}
