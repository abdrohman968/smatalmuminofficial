<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Core\Request;
use App\Core\SchoolProfile;
use App\Repositories\FaqRepository;
use App\Repositories\PageRepository;
use App\Repositories\PostCategoryRepository;
use App\Repositories\PostRepository;
use App\Services\ContentSanitizer;
use App\Support\ContentTypes;

final class InformationController extends SiteController
{
    public function __construct(
        PageRepository $pages,
        PostRepository $posts,
        FaqRepository $faqs,
        private PostCategoryRepository $categories
    ) {
        parent::__construct($pages, $posts, $faqs);
    }

    public function index(Request $request): void
    {
        $this->render('information', [
            'title' => 'Informasi',
            'metaTitle' => 'Berita, Pengumuman, dan Agenda | ' . SchoolProfile::name(),
            'metaDescription' => 'Halaman ini memuat berita, pengumuman, agenda, dan galeri kegiatan ' . SchoolProfile::name() . '.',
            'active' => 'informasi',
            'news' => $this->posts->latest('news', 4),
            'announcements' => $this->posts->latest('announcement', 4),
            'agenda' => $this->posts->upcomingAgenda(5),
            'gallery' => $this->posts->latest('gallery', 4),
            'faqs' => $this->faqs->active(null, 5),
            'breadcrumbs' => [
                ['label' => 'Beranda', 'href' => '/'],
                ['label' => 'Informasi'],
            ],
        ]);
    }

    public function news(Request $request): void
    {
        $this->listType($request, ContentTypes::NEWS);
    }

    public function announcements(Request $request): void
    {
        $this->listType($request, ContentTypes::ANNOUNCEMENT);
    }

    public function agenda(Request $request): void
    {
        $this->listType($request, ContentTypes::AGENDA);
    }

    public function achievements(Request $request): void
    {
        $this->listType($request, ContentTypes::ACHIEVEMENT);
    }

    public function gallery(Request $request): void
    {
        $this->listType($request, ContentTypes::GALLERY);
    }

    public function faq(Request $request): void
    {
        $general = $this->faqs->active('general', 50);
        $spmb = $this->faqs->active('spmb', 50);
        $cbt = $this->faqs->active('cbt', 50);

        $this->render('faq', [
            'title' => 'Tanya Jawab',
            'metaTitle' => 'Pertanyaan yang Sering Diajukan | ' . SchoolProfile::name(),
            'metaDescription' => 'Bagian ini berisi jawaban atas pertanyaan umum tentang sekolah, SPMB, dan layanan CBT.',
            'active' => 'informasi',
            'groups' => [
                'SPMB' => $spmb,
                'Sekolah' => $general,
                'CBT' => $cbt,
            ],
            'breadcrumbs' => [
                ['label' => 'Beranda', 'href' => '/'],
                ['label' => 'Informasi', 'href' => '/informasi'],
                ['label' => 'Tanya Jawab'],
            ],
        ]);
    }

    public function showNews(Request $request, string $slug): void
    {
        $this->showPost(ContentTypes::NEWS, $slug, 'informasi');
    }

    public function showAnnouncement(Request $request, string $slug): void
    {
        $this->showPost(ContentTypes::ANNOUNCEMENT, $slug, 'informasi');
    }

    public function showAgenda(Request $request, string $slug): void
    {
        $this->showPost(ContentTypes::AGENDA, $slug, 'informasi');
    }

    public function showAchievement(Request $request, string $slug): void
    {
        $this->showPost(ContentTypes::ACHIEVEMENT, $slug, 'informasi');
    }

    public function showGallery(Request $request, string $slug): void
    {
        $this->showPost(ContentTypes::GALLERY, $slug, 'informasi');
    }

    private function listType(Request $request, string $type): void
    {
        $page = max(1, (int)$request->query('page', 1));
        $category = trim((string)$request->query('kategori', ''));
        $search = trim((string)$request->query('cari', ''));

        $pagination = $this->posts->paginatePublic(
            $type,
            $page,
            9,
            $category !== '' ? $category : null,
            $search !== '' ? $search : null
        );

        $label = ContentTypes::label($type);
        $prefix = ContentTypes::routePrefix($type);

        $this->render('posts/index', [
            'title' => $label,
            'metaTitle' => $label . ' | ' . SchoolProfile::name(),
            'metaDescription' => 'Daftar ' . strtolower($label) . ' resmi dari ' . SchoolProfile::name() . ' yang diterbitkan di situs sekolah.',
            'active' => 'informasi',
            'type' => $type,
            'label' => $label,
            'prefix' => $prefix,
            'pagination' => $pagination,
            'categories' => $this->categories->all(),
            'category' => $category,
            'search' => $search,
            'isAgenda' => $type === ContentTypes::AGENDA,
            'breadcrumbs' => [
                ['label' => 'Beranda', 'href' => '/'],
                ['label' => 'Informasi', 'href' => '/informasi'],
                ['label' => $label],
            ],
        ]);
    }

    private function showPost(string $type, string $slug, string $active): void
    {
        $post = $this->posts->findBySlug($type, $slug);
        if ($post === null) {
            $this->renderNotFound('Konten yang Anda cari tidak ditemukan atau belum diterbitkan.');
            return;
        }

        $label = ContentTypes::label($type);
        $description = trim((string)($post['meta_description'] ?? ''));
        if ($description === '') {
            $description = ContentSanitizer::excerpt((string)($post['excerpt'] ?? $post['body'] ?? ''), 160);
        }

        $this->render('posts/show', [
            'title' => (string)$post['title'],
            'metaTitle' => trim((string)($post['meta_title'] ?? '')) ?: ((string)$post['title'] . ' | ' . SchoolProfile::name()),
            'metaDescription' => $description,
            'ogImage' => SchoolProfile::mediaUrl((string)($post['og_path'] ?? $post['cover_path'] ?? '')),
            'active' => $active,
            'type' => $type,
            'label' => $label,
            'prefix' => ContentTypes::routePrefix($type),
            'post' => $post,
            'related' => $this->posts->related($post, 3),
            'isAgenda' => $type === ContentTypes::AGENDA,
            'breadcrumbs' => [
                ['label' => 'Beranda', 'href' => '/'],
                ['label' => 'Informasi', 'href' => '/informasi'],
                ['label' => $label, 'href' => ContentTypes::routePrefix($type)],
                ['label' => (string)$post['title']],
            ],
        ]);
    }
}
