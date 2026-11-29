<?php

declare(strict_types=1);

namespace App\Controllers\Admin\Content;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\SchoolProfile;
use App\Repositories\MediaRepository;
use App\Services\AuditService;
use App\Services\ContentMediaService;

final class MediaController extends ContentAdminController
{
    public function __construct(
        private MediaRepository $mediaRepo,
        private ContentMediaService $media,
        private AuditService $audit
    ) {}

    public function index(Request $request): void
    {
        $page = max(1, (int)$request->query('page', 1));
        $folder = trim((string)$request->query('folder', ''));
        $search = trim((string)$request->query('search', ''));

        $pagination = $this->mediaRepo->paginate(
            $page,
            24,
            $folder !== '' ? $folder : null,
            $search !== '' ? $search : null
        );

        $paths = array_map(static fn(array $item): string => (string)$item['path'], $pagination['data'] ?? []);

        $this->render('media/index', [
            'title' => 'Media',
            'activeMenu' => 'content_media',
            'pagination' => $pagination,
            'folders' => $this->mediaRepo->folders(),
            'folder' => $folder,
            'search' => $search,
            'usage' => $this->mediaRepo->usageMap($paths),
        ]);
    }

    /**
     * API JSON untuk picker gambar di rich editor (berita/halaman).
     * Mengembalikan gambar terbaru dengan URL siap pakai + alt.
     */
    public function api(Request $request): never
    {
        $search = trim((string)$request->query('search', ''));
        $page = max(1, (int)$request->query('page', 1));

        $pagination = $this->mediaRepo->paginate($page, 30, null, $search !== '' ? $search : null);

        $items = array_map(static fn(array $item): array => [
            'id' => (int)$item['id'],
            'url' => SchoolProfile::mediaUrl((string)$item['path']),
            'filename' => (string)$item['filename'],
            'alt' => (string)($item['alt'] ?? ''),
        ], $pagination['data'] ?? []);

        Response::json([
            'ok' => true,
            'items' => $items,
            'page' => $page,
            'total' => (int)($pagination['total'] ?? count($items)),
            'last_page' => (int)($pagination['last_page'] ?? 1),
        ]);
    }

    public function upload(Request $request): void
    {
        Csrf::verify($request->csrfToken());

        $folder = $this->media->normalizeFolder((string)$request->input('folder', 'umum'));
        $alt = trim((string)$request->input('alt', ''));
        $caption = trim((string)$request->input('caption', ''));
        $credit = trim((string)$request->input('credit', ''));

        if (mb_strlen($alt) > 255 || mb_strlen($caption) > 255 || mb_strlen($credit) > 160) {
            $this->error('Teks alternatif/keterangan maksimal 255 karakter dan kredit maksimal 160 karakter.');
            Response::redirect('/admin/konten/media');
        }

        $files = $this->normalizeFiles($request->file('images'));
        if ($files === []) {
            $this->error('Pilih minimal satu gambar untuk diunggah.');
            Response::redirect('/admin/konten/media');
        }

        $saved = 0;
        $errors = [];
        foreach (array_slice($files, 0, 12) as $file) {
            if ((int)($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            try {
                $stored = $this->media->store($file, $folder, $alt);
                $id = $this->mediaRepo->create([
                    'path' => $stored['path'],
                    'filename' => $stored['filename'],
                    'mime' => $stored['mime'],
                    'width' => $stored['width'],
                    'height' => $stored['height'],
                    'bytes' => $stored['bytes'],
                    'alt' => $alt !== '' ? $alt : null,
                    'caption' => $caption !== '' ? $caption : null,
                    'credit' => $credit !== '' ? $credit : null,
                    'folder' => $folder,
                    'created_by' => Auth::id(),
                ]);
                $this->audit->log('content_media_upload', 'media', $id, ['path' => $stored['path']]);
                $saved++;
            } catch (HttpException $e) {
                $errors[] = $e->getMessage();
            }
        }

        if ($saved > 0 && $errors === []) {
            $this->success($saved . ' gambar berhasil diunggah.');
        }
        if ($errors !== []) {
            $failed = count($errors);
            $prefix = $saved > 0
                ? $saved . ' gambar tersimpan, ' . $failed . ' gagal. '
                : '';
            $this->error($prefix . implode(' ', array_unique($errors)));
        }

        Response::redirect('/admin/konten/media');
    }

    public function update(Request $request, string $id): void
    {
        Csrf::verify($request->csrfToken());

        $mediaId = (int)$id;
        $item = $this->mediaRepo->find($mediaId);
        if ($item === null) {
            throw new HttpException(404, 'Media tidak ditemukan.');
        }

        $alt = trim((string)$request->input('alt', ''));
        $caption = trim((string)$request->input('caption', ''));
        $credit = trim((string)$request->input('credit', ''));
        if (mb_strlen($alt) > 255 || mb_strlen($caption) > 255 || mb_strlen($credit) > 160) {
            $this->error('Teks alternatif/keterangan maksimal 255 karakter dan kredit maksimal 160 karakter.');
            Response::redirect('/admin/konten/media');
        }

        $this->mediaRepo->updateMeta($mediaId, [
            'alt' => $alt,
            'caption' => $caption,
            'credit' => $credit,
        ]);
        $this->audit->log('content_media_update', 'media', $mediaId);
        $this->success('Keterangan media diperbarui.');

        Response::redirect('/admin/konten/media');
    }

    public function delete(Request $request, string $id): void
    {
        Csrf::verify($request->csrfToken());

        $mediaId = (int)$id;
        $item = $this->mediaRepo->find($mediaId);
        if ($item === null) {
            throw new HttpException(404, 'Media tidak ditemukan.');
        }

        $used = $this->mediaRepo->usageCount((string)$item['path']);
        if ($used > 0) {
            $this->error('Media tidak dapat dihapus karena masih dipakai pada ' . $used . ' halaman/konten. Lepaskan dari konten terlebih dahulu.');
            Response::redirect('/admin/konten/media');
        }

        $this->media->delete((string)$item['path']);
        $this->mediaRepo->delete($mediaId);
        $this->audit->log('content_media_delete', 'media', $mediaId, ['path' => $item['path']]);
        $this->success('Media dihapus.');

        Response::redirect('/admin/konten/media');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function normalizeFiles(?array $files): array
    {
        if ($files === null || !isset($files['name'])) {
            return [];
        }

        if (!is_array($files['name'])) {
            return [$files];
        }

        $out = [];
        foreach ($files['name'] as $index => $name) {
            $out[] = [
                'name' => $name,
                'type' => $files['type'][$index] ?? '',
                'tmp_name' => $files['tmp_name'][$index] ?? '',
                'error' => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                'size' => $files['size'][$index] ?? 0,
            ];
        }

        return $out;
    }
}
