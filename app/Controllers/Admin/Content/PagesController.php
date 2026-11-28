<?php

declare(strict_types=1);

namespace App\Controllers\Admin\Content;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\MediaRepository;
use App\Repositories\PageRepository;
use App\Services\AuditService;
use App\Services\ContentMediaService;
use App\Services\ContentSanitizer;

final class PagesController extends ContentAdminController
{
    /** Path satu tingkat yang sudah dipakai controller sistem. */
    private const RESERVED_EXACT = ['profil', 'informasi', 'kebijakan-privasi'];

    /** Awalan path yang dikelola sistem; halaman CMS tidak boleh menempatinya. */
    private const RESERVED_PREFIX = [
        'admin', 'login', 'logout', 'portal', 'cbt', 'spmb', 'ppdb', 'api',
        'media', 'student', 'health', 'account', 'cari', 'kontak', 'faq',
        'berita', 'pengumuman', 'agenda', 'prestasi', 'galeri', 'uploads',
        'sitemap.xml', 'robots.txt',
    ];

    public function __construct(
        private PageRepository $pages,
        private ContentMediaService $media,
        private MediaRepository $mediaRepo,
        private AuditService $audit
    ) {}

    public function index(Request $request): void
    {
        $page = max(1, (int)$request->query('page', 1));
        $search = trim((string)$request->query('search', ''));
        $status = trim((string)$request->query('status', ''));

        $pagination = $this->pages->paginate($page, 15, $search !== '' ? $search : null, $status !== '' ? $status : null);

        $this->render('pages/index', [
            'title' => 'Halaman Situs',
            'activeMenu' => 'content_pages',
            'pagination' => $pagination,
            'search' => $search,
            'statusFilter' => $status,
        ]);
    }

    public function create(Request $request): void
    {
        $this->renderForm($this->emptyPage(), [], null);
    }

    public function store(Request $request): void
    {
        Csrf::verify($request->csrfToken());

        $data = $this->payload($request);
        $errors = $this->validate($data, null);
        if ($errors !== []) {
            $this->renderForm($data, $errors, null);
            return;
        }

        try {
            $this->handleHero($data, $request, null);
        } catch (HttpException $e) {
            $this->renderForm($data, [$e->getMessage()], null);
            return;
        }

        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();
        $id = $this->pages->create($data);

        $this->audit->log('content_page_create', 'pages', $id, ['path' => $data['path']]);
        $this->success('Halaman "' . $data['title'] . '" dibuat.');
        Response::redirect('/admin/konten/halaman');
    }

    public function edit(Request $request, string $id): void
    {
        $page = $this->pages->find((int)$id);
        if ($page === null) {
            throw new HttpException(404, 'Halaman tidak ditemukan.');
        }

        $this->renderForm($page, [], $page);
    }

    public function update(Request $request, string $id): void
    {
        Csrf::verify($request->csrfToken());

        $pageId = (int)$id;
        $page = $this->pages->find($pageId);
        if ($page === null) {
            throw new HttpException(404, 'Halaman tidak ditemukan.');
        }

        $data = $this->payload($request);
        $errors = $this->validate($data, $pageId);
        if ($errors !== []) {
            $data['id'] = $pageId;
            $this->renderForm($data, $errors, $page);
            return;
        }

        try {
            $this->handleHero($data, $request, $page);
        } catch (HttpException $e) {
            $data['id'] = $pageId;
            $this->renderForm($data, [$e->getMessage()], $page);
            return;
        }

        $data['updated_by'] = Auth::id();
        $this->pages->update($pageId, $data);

        $this->audit->log('content_page_update', 'pages', $pageId, ['path' => $data['path']]);
        $this->success('Halaman "' . $data['title'] . '" diperbarui.');
        Response::redirect('/admin/konten/halaman');
    }

    public function toggleStatus(Request $request, string $id): void
    {
        Csrf::verify($request->csrfToken());

        $pageId = (int)$id;
        $page = $this->pages->find($pageId);
        if ($page === null) {
            throw new HttpException(404, 'Halaman tidak ditemukan.');
        }

        $newStatus = $page['status'] === 'published' ? 'draft' : 'published';
        $this->pages->setStatus($pageId, $newStatus);
        $this->audit->log('content_page_status', 'pages', $pageId, ['status' => $newStatus]);
        $this->success('Status halaman diubah menjadi ' . $newStatus . '.');

        Response::redirect('/admin/konten/halaman');
    }

    public function delete(Request $request, string $id): void
    {
        Csrf::verify($request->csrfToken());

        $pageId = (int)$id;
        $page = $this->pages->find($pageId);
        if ($page === null) {
            throw new HttpException(404, 'Halaman tidak ditemukan.');
        }

        if (trim((string)($page['hero_path'] ?? '')) !== '') {
            $this->media->delete((string)$page['hero_path']);
            $this->mediaRepo->deleteByPath((string)$page['hero_path']);
        }

        $this->pages->delete($pageId);
        $this->audit->log('content_page_delete', 'pages', $pageId, ['path' => $page['path']]);
        $this->success('Halaman "' . $page['title'] . '" dihapus.');

        Response::redirect('/admin/konten/halaman');
    }

    /**
     * @param array<string, mixed> $page
     * @param array<int, string> $errors
     * @param array<string, mixed>|null $existing
     */
    private function renderForm(array $page, array $errors, ?array $existing): void
    {
        $parents = $this->pages->allForParent($existing !== null ? (int)$existing['id'] : null);

        $this->render('pages/form', [
            'title' => $existing !== null ? 'Edit Halaman' : 'Halaman Baru',
            'activeMenu' => 'content_pages',
            'page' => $page,
            'existing' => $existing,
            'parents' => $parents,
            'errors' => $errors,
        ]);
    }

    /** @return array<string, mixed> */
    private function emptyPage(): array
    {
        return [
            'id' => null,
            'parent_id' => null,
            'path' => '/',
            'title' => '',
            'subtitle' => '',
            'body' => '',
            'hero_path' => '',
            'hero_alt' => '',
            'template' => 'default',
            'status' => 'draft',
            'show_in_nav' => 0,
            'sort_order' => 0,
            'published_at' => '',
            'meta_title' => '',
            'meta_description' => '',
        ];
    }

    /** @return array<string, mixed> */
    private function payload(Request $request): array
    {
        $path = $this->normalizePath((string)$request->input('path', ''));
        $status = $this->status($request->input('status', 'draft'));
        $publishedAt = $this->dateTime((string)$request->input('published_at', ''));
        if ($status === 'published' && $publishedAt === null) {
            $publishedAt = date('Y-m-d H:i:s');
        }

        $parentId = (int)$request->input('parent_id', 0);

        return [
            'id' => null,
            'parent_id' => $parentId > 0 ? $parentId : null,
            'path' => $path,
            'slug' => basename($path),
            'title' => trim((string)$request->input('title', '')),
            'subtitle' => trim((string)$request->input('subtitle', '')),
            'body' => ContentSanitizer::sanitize((string)$request->input('body', '')),
            'hero_path' => trim((string)$request->input('existing_hero_path', '')),
            'hero_alt' => trim((string)$request->input('hero_alt', '')),
            'template' => 'default',
            'status' => $status,
            'show_in_nav' => $this->isChecked($request->input('show_in_nav')),
            'sort_order' => (int)$request->input('sort_order', 0),
            'published_at' => $publishedAt,
            'meta_title' => trim((string)$request->input('meta_title', '')),
            'meta_description' => trim((string)$request->input('meta_description', '')),
            'og_path' => trim((string)$request->input('existing_hero_path', '')),
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @return array<int, string>
     */
    private function validate(array $data, ?int $exceptId): array
    {
        $errors = [];

        if (mb_strlen((string)$data['title']) < 3) {
            $errors[] = 'Judul halaman minimal 3 karakter.';
        }
        if (mb_strlen((string)$data['title']) > 190) {
            $errors[] = 'Judul halaman maksimal 190 karakter.';
        }
        if (mb_strlen((string)$data['subtitle']) > 255) {
            $errors[] = 'Subjudul maksimal 255 karakter.';
        }
        if ($data['path'] === '/' || !str_starts_with((string)$data['path'], '/')) {
            $errors[] = 'Path halaman tidak valid. Gunakan format seperti /profil/sejarah.';
        }
        if ($this->pages->pathExists((string)$data['path'], $exceptId)) {
            $errors[] = 'Path "' . $data['path'] . '" sudah dipakai halaman lain.';
        }
        if (mb_strlen((string)$data['meta_description']) > 320) {
            $errors[] = 'Deskripsi meta maksimal 320 karakter.';
        }

        $path = (string)$data['path'];
        $segments = array_values(array_filter(
            explode('/', trim($path, '/')),
            static fn(string $segment): bool => $segment !== ''
        ));
        if (count($segments) > 3) {
            $errors[] = 'Path halaman maksimal 3 tingkat, misalnya /informasi/layanan-sekolah.';
        }

        $existingPath = null;
        if ($exceptId !== null) {
            $existing = $this->pages->find($exceptId);
            $existingPath = $existing !== null ? (string)$existing['path'] : null;
        }

        $first = $segments[0] ?? '';
        $reserved = in_array($first, self::RESERVED_PREFIX, true)
            || (count($segments) === 1 && in_array($first, self::RESERVED_EXACT, true));
        if ($reserved && $existingPath !== $path) {
            $errors[] = 'Path "' . $path . '" berada di area yang dikelola sistem. Pilih path lain, misalnya /informasi/' . ($first !== '' ? $first : 'nama-halaman') . '.';
        }

        $parentId = (int)($data['parent_id'] ?? 0);
        if ($parentId > 0) {
            $parent = $this->pages->find($parentId);
            if ($parent === null) {
                $errors[] = 'Halaman induk yang dipilih tidak ditemukan.';
            } elseif ($exceptId !== null && ($parentId === $exceptId || $this->pages->isDescendantOf($parentId, $exceptId))) {
                $errors[] = 'Halaman induk tidak boleh dirinya sendiri atau turunannya (akan membentuk siklus).';
            }
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed>|null $existing
     */
    private function handleHero(array &$data, Request $request, ?array $existing): void
    {
        $file = $request->file('hero_image');
        $remove = $this->isChecked($request->input('remove_hero')) === 1;

        if ($file !== null && (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $stored = $this->media->store($file, 'halaman', (string)$data['hero_alt']);
            $this->registerMedia($stored, 'halaman', (string)$data['hero_alt']);
            $data['hero_path'] = $stored['path'];
            $data['og_path'] = $stored['path'];

            $old = trim((string)($existing['hero_path'] ?? ''));
            if ($old !== '' && $old !== $stored['path']) {
                $this->media->delete($old);
                $this->mediaRepo->deleteByPath($old);
            }
        } elseif ($remove && $existing !== null) {
            $this->media->delete((string)($existing['hero_path'] ?? ''));
            $this->mediaRepo->deleteByPath((string)($existing['hero_path'] ?? ''));
            $data['hero_path'] = '';
            $data['og_path'] = '';
        }

        if ($data['hero_path'] !== '' && $data['hero_alt'] === '') {
            throw new HttpException(422, 'Teks alternatif gambar wajib diisi agar halaman dapat diakses pembaca layar.');
        }
    }

    /**
     * Daftarkan gambar unggahan form halaman ke pustaka media agar ikut
     * tampil pada menu Media dan pemilih gambar rich editor.
     *
     * @param array{path:string,filename:string,mime:string,width:int,height:int,bytes:int} $stored
     */
    private function registerMedia(array $stored, string $folder, string $alt): void
    {
        if ($this->mediaRepo->findByPath($stored['path']) !== null) {
            return;
        }

        $this->mediaRepo->create([
            'path' => $stored['path'],
            'filename' => $stored['filename'],
            'mime' => $stored['mime'],
            'width' => $stored['width'],
            'height' => $stored['height'],
            'bytes' => $stored['bytes'],
            'alt' => $alt !== '' ? $alt : null,
            'folder' => $folder,
            'created_by' => Auth::id(),
        ]);
    }
}
