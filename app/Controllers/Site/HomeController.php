<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Core\Request;
use App\Core\SchoolProfile;
use App\Core\Settings;
use App\Repositories\FaqRepository;
use App\Repositories\MajorRepository;
use App\Repositories\PageRepository;
use App\Repositories\PostRepository;
use App\Services\ContentSanitizer;

final class HomeController extends SiteController
{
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
        $profile = SchoolProfile::all();

        $welcomePage = $this->pages->findByPath('/profil/sambutan-kepala-sekolah');
        $welcome = trim((string)Settings::get('home_welcome', ''));
        if ($welcome === '' && $welcomePage !== null) {
            $welcome = (string)($welcomePage['body'] ?? '');
        }

        $heroTitle = trim((string)Settings::get('home_hero_title', ''));
        if ($heroTitle === '') {
            $heroTitle = SchoolProfile::name();
        }

        $heroLead = trim((string)Settings::get('home_hero_lead', ''));
        if ($heroLead === '') {
            $heroLead = 'Situs ini memuat profil sekolah, informasi penerimaan murid baru, berita, agenda, serta panduan dan pintu masuk ujian berbasis komputer (CBT).';
        }

        $news = $this->posts->latest('news', 6);
        $announcements = $this->posts->latest('announcement', 3);
        $agenda = $this->posts->upcomingAgenda(4);
        $gallery = $this->posts->latest('gallery', 4);
        $faqs = $this->faqs->active('spmb', 5);
        $programs = $this->majors->allActive();

        $this->render('home', [
            'title' => SchoolProfile::name(),
            'metaTitle' => SchoolProfile::name() . ' | Website Resmi Sekolah',
            'metaDescription' => 'Website resmi ' . SchoolProfile::name() . '. Profil sekolah, informasi SPMB, berita, agenda, dan layanan CBT.',
            'active' => 'home',
            'bodyClass' => 'page-home',
            'heroTitle' => $heroTitle,
            'heroLead' => $heroLead,
            'welcome' => $welcome,
            'welcomePage' => $welcomePage,
            'news' => $news,
            'announcements' => $announcements,
            'agenda' => $agenda,
            'gallery' => $gallery,
            'faqs' => $faqs,
            'programs' => $programs,
            'profile' => $profile,
            'heroSlides' => $this->heroSlides($gallery),
        ]);
    }

    /**
     * Slide beranda: utamakan foto galeri yang sudah diterbitkan. Bila belum
     * ada, tampilkan ilustrasi bermerek agar beranda tetap memiliki visual
     * tanpa mengarang foto atau kegiatan sekolah.
     *
     * @param array<int, array<string, mixed>> $gallery
     * @return array<int, array<string, string>>
     */
    private function heroSlides(array $gallery): array
    {
        $slides = [];

        foreach ($gallery as $album) {
            $cover = trim((string)($album['cover_path'] ?? ''));
            $title = trim((string)($album['title'] ?? ''));
            if ($cover === '' || $title === '') {
                continue;
            }

            $excerpt = trim((string)($album['excerpt'] ?? ''));
            if ($excerpt === '') {
                $excerpt = ContentSanitizer::excerpt((string)($album['body'] ?? ''), 130);
            }

            $slides[] = [
                'image' => SchoolProfile::mediaUrl($cover),
                'alt' => trim((string)($album['cover_alt'] ?? '')) ?: $title,
                'kicker' => 'Galeri sekolah',
                'title' => $title,
                'text' => $excerpt,
                'href' => '/galeri/' . (string)($album['slug'] ?? ''),
                'cta' => 'Lihat galeri',
            ];

            if (count($slides) >= 4) {
                break;
            }
        }

        if ($slides !== []) {
            return $slides;
        }

        return [
            [
                'image' => '/assets/img/hero/hero-spmb.svg',
                'alt' => '',
                'kicker' => 'SPMB',
                'title' => 'Penerimaan murid baru',
                'text' => 'Di halaman ini dibahas alur pendaftaran, syarat dokumen, dan jadwal penerimaan murid baru.',
                'href' => '/spmb',
                'cta' => 'Lihat informasi SPMB',
            ],
            [
                'image' => '/assets/img/hero/hero-cbt.svg',
                'alt' => '',
                'kicker' => 'CBT',
                'title' => 'Ujian berbasis komputer',
                'text' => 'Halaman ini memuat panduan untuk peserta ujian dan pintu masuk ke halaman CBT sesuai jadwal dari sekolah.',
                'href' => '/cbt',
                'cta' => 'Buka halaman CBT',
            ],
            [
                'image' => '/assets/img/hero/hero-informasi.svg',
                'alt' => '',
                'kicker' => 'Informasi',
                'title' => 'Kabar dan agenda sekolah',
                'text' => 'Berita, pengumuman, dan agenda yang diterbitkan pengelola situs dapat dibaca di halaman informasi.',
                'href' => '/informasi',
                'cta' => 'Baca informasi',
            ],
        ];
    }
}
