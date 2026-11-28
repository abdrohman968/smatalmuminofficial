<?php

declare(strict_types=1);

namespace App\Controllers\Admin\Content;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\MediaRepository;
use App\Repositories\PostCategoryRepository;
use App\Repositories\PostRepository;
use App\Services\AuditService;
use App\Services\ContentMediaService;
use App\Services\ContentSanitizer;
use App\Support\ContentTypes;

final class PostsController extends ContentAdminController
{
    public function __construct(
        private PostRepository $posts,
        private PostCategoryRepository $categories,
        private ContentMediaService $media,
        private MediaRepository $mediaRepo,
        private AuditService $audit
    ) {}

    public function index(Request $request): void
    {
        $type = ContentTypes::normalize((string)$request->query('type', ContentTypes::NEWS));
        $page = max(1, (int)$request->query('page', 1));
        $search = trim((string)$request->query('search', ''));
        $status = trim((string)$request->query('status', ''));
        $categoryId = (int)$request->query('category', 0);

        $pagination = $this->posts->paginateAdmin(
            $type,
            $page,
            15,
            $search !== '' ? $search : null,
            $status !== '' ? $status : null,
            $categoryId > 0 ? $categoryId : null
        );

        $this->render('posts/index', [
            'title' => ContentTypes::label($type),
            'activeMenu' => 'content_posts',
            'type' => $type,
            'typeLabel' => ContentTypes::label($type),
            'pagination' => $pagination,
            'search' => $search,
            'statusFilter' => $status,
            'categoryFilter' => $categoryId,
            'categories' => $this->categories->all(),
        ]);
    }

    public function create(Request $request): void
    {
        $type = ContentTypes::normalize((string)$request->query('type', ContentTypes::NEWS));
        $this->renderForm($this->emptyPost($type), [], null, $type);
    }

    public function store(Request $request): void
    {
        Csrf::verify($request->csrfToken());

        $type = ContentTypes::normalize((string)$request->input('type', ContentTypes::NEWS));
        $data = $this->payload($request, $type);
        $errors = $this->validate($data, $type, null);
        if ($errors !== []) {
            $this->renderForm($data, $errors, null, $type);
            return;
        }

        try {
            $this->handleCover($data, $request, null);
        } catch (HttpException $e) {
            $this->renderForm($data, [$e->getMessage()], null, $type);
            return;
        }

        $data['author_id'] = Auth::id();
        $id = $this->posts->create($data);

        $this->audit->log('content_post_create', 'posts', $id, ['type' => $type, 'slug' => $data['slug']]);
        $this->success(ContentTypes::label($type) . ' "' . $data['title'] . '" dibuat.');
        Response::redirect('/admin/konten/posts?type=' . $type);
    }

    public function edit(Request $request, string $id): void
    {
        $post = $this->posts->find((int)$id);
        if ($post === null) {
            throw new HttpException(404, 'Konten tidak ditemukan.');
        }

        $this->renderForm($post, [], $post, (string)$post['type']);
    }

    public function update(Request $request, string $id): void
    {
        Csrf::verify($request->csrfToken());

        $postId = (int)$id;
        $post = $this->posts->find($postId);
        if ($post === null) {
            throw new HttpException(404, 'Konten tidak ditemukan.');
        }

        $type = (string)$post['type'];
        $data = $this->payload($request, $type);
        $errors = $this->validate($data, $type, $postId);
        if ($errors !== []) {
            $data['id'] = $postId;
            $this->renderForm($data, $errors, $post, $type);
            return;
        }

        try {
            $this->handleCover($data, $request, $post);
        } catch (HttpException $e) {
            $data['id'] = $postId;
            $this->renderForm($data, [$e->getMessage()], $post, $type);
            return;
        }

        $data['author_id'] = (int)($post['author_id'] ?? Auth::id() ?? 0) ?: null;
        $this->posts->update($postId, $data);

        $this->audit->log('content_post_update', 'posts', $postId, ['type' => $type, 'slug' => $data['slug']]);
        $this->success(ContentTypes::label($type) . ' "' . $data['title'] . '" diperbarui.');
        Response::redirect('/admin/konten/posts?type=' . $type);
    }

    public function toggleStatus(Request $request, string $id): void
    {
        Csrf::verify($request->csrfToken());

        $postId = (int)$id;
        $post = $this->posts->find($postId);
        if ($post === null) {
            throw new HttpException(404, 'Konten tidak ditemukan.');
        }

        $newStatus = $post['status'] === 'published' ? 'draft' : 'published';
        $this->posts->setStatus($postId, $newStatus);
        $this->audit->log('content_post_status', 'posts', $postId, ['status' => $newStatus]);
        $this->success('Status konten diubah menjadi ' . $newStatus . '.');

        Response::redirect('/admin/konten/posts?type=' . $post['type']);
    }

    public function delete(Request $request, string $id): void
    {
        Csrf::verify($request->csrfToken());

        $postId = (int)$id;
        $post = $this->posts->find($postId);
        if ($post === null) {
            throw new HttpException(404, 'Konten tidak ditemukan.');
        }

        if (trim((string)($post['cover_path'] ?? '')) !== '') {
            $this->media->delete((string)$post['cover_path']);
            $this->mediaRepo->deleteByPath((string)$post['cover_path']);
        }

        $this->posts->delete($postId);
        $this->audit->log('content_post_delete', 'posts', $postId, ['type' => $post['type'], 'slug' => $post['slug']]);
        $this->success(ContentTypes::label((string)$post['type']) . ' "' . $post['title'] . '" dihapus.');

        Response::redirect('/admin/konten/posts?type=' . $post['type']);
    }

    /**
     * @param array<string, mixed> $post
     * @param array<int, string> $errors
     * @param array<string, mixed>|null $existing
     */
    private function renderForm(array $post, array $errors, ?array $existing, string $type): void
    {
        $this->render('posts/form', [
            'title' => ($existing !== null ? 'Edit ' : 'Tambah ') . ContentTypes::label($type),
            'activeMenu' => 'content_posts',
            'post' => $post,
            'existing' => $existing,
            'type' => $type,
            'typeLabel' => ContentTypes::label($type),
            'categories' => $this->categories->all(),
            'errors' => $errors,
        ]);
    }

    /** @return array<string, mixed> */
    private function emptyPost(string $type): array
    {
        return [
            'id' => null,
            'type' => $type,
            'category_id' => null,
            'slug' => '',
            'title' => '',
            'excerpt' => '',
            'body' => '',
            'cover_path' => '',
            'cover_alt' => '',
            'status' => 'draft',
            'published_at' => '',
            'event_start' => '',
            'event_end' => '',
            'location' => '',
            'is_featured' => 0,
            'meta_title' => '',
            'meta_description' => '',
        ];
    }

    /** @return array<string, mixed> */
    private function payload(Request $request, string $type): array
    {
        $title = trim((string)$request->input('title', ''));
        $slug = trim((string)$request->input('slug', ''));
        if ($slug === '') {
            $slug = $this->slugify($title);
        }

        $body = ContentSanitizer::sanitize((string)$request->input('body', ''));
        $excerpt = trim((string)$request->input('excerpt', ''));
        if ($excerpt === '') {
            $excerpt = ContentSanitizer::excerpt($body, 240);
        }

        $status = $this->status($request->input('status', 'draft'));
        $publishedAt = $this->dateTime((string)$request->input('published_at', ''));
        if ($status === 'published' && $publishedAt === null) {
            $publishedAt = date('Y-m-d H:i:s');
        }

        $categoryId = (int)$request->input('category_id', 0);

        return [
            'id' => null,
            'type' => $type,
            'category_id' => $categoryId > 0 ? $categoryId : null,
            'slug' => $this->slugify($slug),
            'title' => $title,
            'excerpt' => $excerpt,
            'body' => $body,
            'cover_path' => trim((string)$request->input('existing_cover_path', '')),
            'cover_alt' => trim((string)$request->input('cover_alt', '')),
            'status' => $status,
            'published_at' => $publishedAt,
            'event_start' => $this->dateTime((string)$request->input('event_start', '')),
            'event_end' => $this->dateTime((string)$request->input('event_end', '')),
            'location' => trim((string)$request->input('location', '')),
            'is_featured' => $this->isChecked($request->input('is_featured')),
            'meta_title' => trim((string)$request->input('meta_title', '')),
            'meta_description' => trim((string)$request->input('meta_description', '')),
            'og_path' => trim((string)$request->input('existing_cover_path', '')),
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @return array<int, string>
     */
    private function validate(array $data, string $type, ?int $exceptId): array
    {
        $errors = [];

        if (mb_strlen((string)$data['title']) < 3) {
            $errors[] = 'Judul minimal 3 karakter.';
        }
        if (mb_strlen((string)$data['title']) > 200) {
            $errors[] = 'Judul maksimal 200 karakter.';
        }
        if (mb_strlen((string)$data['slug']) < 3) {
            $errors[] = 'Slug minimal 3 karakter.';
        }
        if ($this->posts->slugExists($type, (string)$data['slug'], $exceptId)) {
            $errors[] = 'Slug "' . $data['slug'] . '" sudah dipakai. Gunakan slug lain.';
        }
        if (mb_strlen((string)$data['excerpt']) > 400) {
            $errors[] = 'Ringkasan maksimal 400 karakter.';
        }
        if (mb_strlen((string)$data['meta_description']) > 320) {
            $errors[] = 'Deskripsi meta maksimal 320 karakter.';
        }
        if ($type === ContentTypes::AGENDA) {
            if ($data['event_start'] === null) {
                $errors[] = 'Tanggal mulai agenda wajib diisi.';
            }
            if ($data['event_start'] !== null && $data['event_end'] !== null && $data['event_end'] < $data['event_start']) {
                $errors[] = 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.';
            }
            if (mb_strlen((string)$data['location']) > 255) {
                $errors[] = 'Lokasi maksimal 255 karakter.';
            }
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed>|null $existing
     */
    private function handleCover(array &$data, Request $request, ?array $existing): void
    {
        $file = $request->file('cover_image');
        $remove = $this->isChecked($request->input('remove_cover')) === 1;

        if ($file !== null && (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $stored = $this->media->store($file, 'konten', (string)$data['cover_alt']);
            $this->registerMedia($stored, 'konten', (string)$data['cover_alt']);
            $data['cover_path'] = $stored['path'];
            $data['og_path'] = $stored['path'];

            $old = trim((string)($existing['cover_path'] ?? ''));
            if ($old !== '' && $old !== $stored['path']) {
                $this->media->delete($old);
                $this->mediaRepo->deleteByPath($old);
            }
        } elseif ($remove && $existing !== null) {
            $this->media->delete((string)($existing['cover_path'] ?? ''));
            $this->mediaRepo->deleteByPath((string)($existing['cover_path'] ?? ''));
            $data['cover_path'] = '';
            $data['og_path'] = '';
        }

        if ($data['cover_path'] !== '' && $data['cover_alt'] === '') {
            throw new HttpException(422, 'Teks alternatif gambar wajib diisi agar konten dapat diakses pembaca layar.');
        }
    }

    /**
     * Daftarkan gambar sampul unggahan form konten ke pustaka media agar
     * muncul pada menu Media dan pemilih gambar rich editor.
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
