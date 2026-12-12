<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\SchoolProfile;
use App\Services\ContentSanitizer;

final class PageController extends SiteController
{
    public function profil(Request $request): void
    {
        $children = $this->pages->publishedChildren('/profil');

        $this->render('section', [
            'title' => 'Profil Sekolah',
            'metaTitle' => 'Profil Sekolah | ' . SchoolProfile::name(),
            'metaDescription' => 'Halaman ini memuat sejarah sekolah, visi dan misi, sambutan kepala sekolah, struktur organisasi, fasilitas, dan kegiatan ' . SchoolProfile::name() . '.',
            'active' => 'profil',
            'eyebrow' => 'Profil',
            'heading' => 'Sekilas tentang sekolah',
            'lead' => 'Halaman profil memuat informasi resmi tentang sekolah. Bila pengelola situs belum memperbarui suatu bagian, bagian tersebut tidak ditampilkan.',
            'pages' => $children,
            'breadcrumbs' => [
                ['label' => 'Beranda', 'href' => '/'],
                ['label' => 'Profil'],
            ],
        ]);
    }

    public function showProfil(Request $request, string $slug): void
    {
        $this->showByPath('/profil/' . $slug, 'profil');
    }

    public function informasi(Request $request): void
    {
        $children = $this->pages->publishedChildren('/informasi');

        $this->render('section', [
            'title' => 'Informasi',
            'metaTitle' => 'Informasi Sekolah | ' . SchoolProfile::name(),
            'metaDescription' => 'Informasi resmi sekolah, layanan, dan kebijakan yang perlu diketahui murid, orang tua, dan masyarakat.',
            'active' => 'informasi',
            'eyebrow' => 'Informasi',
            'heading' => 'Informasi resmi sekolah',
            'lead' => 'Halaman ini memuat informasi resmi yang diterbitkan oleh sekolah. Berita dan agenda terbaru dapat dibaca melalui menu Informasi.',
            'pages' => $children,
            'breadcrumbs' => [
                ['label' => 'Beranda', 'href' => '/'],
                ['label' => 'Informasi'],
            ],
        ]);
    }

    public function showInformasi(Request $request, string $slug): void
    {
        $this->showByPath('/informasi/' . $slug, 'informasi');
    }

    public function privacy(Request $request): void
    {
        $this->showByPath('/kebijakan-privasi', '');
    }

    /**
     * Tangkap path halaman kustom yang tidak punya rute khusus, misalnya
     * /penerimaan-siswa-baru atau /profil/struktur-organisasi.
     *
     * Rute ini didaftarkan paling akhir agar tidak menutupi rute lain.
     */
    public function fallback(Request $request, string $p1, ?string $p2 = null, ?string $p3 = null): void
    {
        $segments = array_values(array_filter([$p1, $p2, $p3], static fn($v): bool => $v !== null && $v !== ''));
        if ($segments === []) {
            $this->showByPath('/', '');
            return;
        }

        $path = '/' . implode('/', array_map(static fn(string $s): string => rawurldecode($s), $segments));
        $active = str_starts_with($path, '/profil/')
            ? 'profil'
            : (str_starts_with($path, '/informasi/') ? 'informasi' : '');

        // Permintaan berkas statis yang tidak ada jangan sampai memicu query
        // halaman; langsung 404 agar tidak membebani database.
        if (preg_match('/\.(?:ico|png|jpe?g|gif|webp|svg|css|js|map|txt|xml|woff2?)$/i', $path)) {
            throw new HttpException(404, 'Berkas tidak ditemukan.');
        }

        $page = $this->pages->findByPath($path);
        if ($page === null) {
            // Lempar 404 agar handler global tetap menjalankan pemeriksaan
            // redirect (mis. /ppdb -> /spmb) dan menampilkan halaman error.
            throw new HttpException(404, 'Halaman yang Anda cari belum tersedia atau belum diterbitkan.');
        }

        $this->showByPath($path, $active, $page);
    }

    private function showByPath(string $path, string $active, ?array $page = null): void
    {
        $page ??= $this->pages->findByPath($path);
        if ($page === null) {
            $this->renderNotFound('Halaman yang Anda cari belum tersedia atau belum diterbitkan.');
            return;
        }

        $title = (string)$page['title'];
        $description = trim((string)($page['meta_description'] ?? ''));
        if ($description === '') {
            $description = ContentSanitizer::excerpt((string)($page['body'] ?? ''), 160);
        }
        if ($description === '') {
            $description = trim((string)($page['subtitle'] ?? ''));
        }

        $breadcrumbs = [['label' => 'Beranda', 'href' => '/']];
        if ($active === 'profil') {
            $breadcrumbs[] = ['label' => 'Profil', 'href' => '/profil'];
        } elseif ($active === 'informasi') {
            $breadcrumbs[] = ['label' => 'Informasi', 'href' => '/informasi'];
        }
        $breadcrumbs[] = ['label' => $title];

        $this->render('page', [
            'title' => $title,
            'metaTitle' => trim((string)($page['meta_title'] ?? '')) ?: ($title . ' | ' . SchoolProfile::name()),
            'metaDescription' => $description,
            'ogImage' => SchoolProfile::mediaUrl((string)($page['og_path'] ?? $page['hero_path'] ?? '')),
            'active' => $active,
            'page' => $page,
            'heroPath' => (string)($page['hero_path'] ?? ''),
            'heroAlt' => (string)($page['hero_alt'] ?? ''),
            'breadcrumbs' => $breadcrumbs,
        ]);
    }
}
