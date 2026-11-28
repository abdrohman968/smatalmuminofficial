<?php

declare(strict_types=1);

namespace App\Controllers\Admin\Content;

use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\PostCategoryRepository;
use App\Services\AuditService;

final class CategoriesController extends ContentAdminController
{
    public function __construct(
        private PostCategoryRepository $categories,
        private AuditService $audit
    ) {}

    public function index(Request $request): void
    {
        $this->render('categories/index', [
            'title' => 'Kategori Konten',
            'activeMenu' => 'content_categories',
            'categories' => $this->categories->all(),
        ]);
    }

    public function store(Request $request): void
    {
        Csrf::verify($request->csrfToken());

        $name = trim((string)$request->input('name', ''));
        $slug = trim((string)$request->input('slug', ''));
        if ($slug === '') {
            $slug = $this->slugify($name);
        }

        $errors = [];
        if (mb_strlen($name) < 2) {
            $errors[] = 'Nama kategori minimal 2 karakter.';
        }
        if (mb_strlen($name) > 120) {
            $errors[] = 'Nama kategori maksimal 120 karakter.';
        }
        if (mb_strlen($this->slugify($slug)) > 120) {
            $errors[] = 'Slug kategori maksimal 120 karakter.';
        }
        if (mb_strlen(trim((string)$request->input('description', ''))) > 255) {
            $errors[] = 'Deskripsi kategori maksimal 255 karakter.';
        }
        if ($this->categories->slugExists($this->slugify($slug))) {
            $errors[] = 'Slug kategori sudah dipakai.';
        }

        if ($errors !== []) {
            $this->error(implode(' ', $errors));
            Response::redirect('/admin/konten/kategori');
        }

        $id = $this->categories->create([
            'name' => $name,
            'slug' => $this->slugify($slug),
            'description' => trim((string)$request->input('description', '')),
            'sort_order' => (int)$request->input('sort_order', 0),
        ]);

        $this->audit->log('content_category_create', 'post_categories', $id, ['name' => $name]);
        $this->success('Kategori "' . $name . '" dibuat.');
        Response::redirect('/admin/konten/kategori');
    }

    public function update(Request $request, string $id): void
    {
        Csrf::verify($request->csrfToken());

        $categoryId = (int)$id;
        $category = $this->categories->find($categoryId);
        if ($category === null) {
            throw new HttpException(404, 'Kategori tidak ditemukan.');
        }

        $name = trim((string)$request->input('name', ''));
        $slug = $this->slugify((string)$request->input('slug', $name));

        $errors = [];
        if (mb_strlen($name) < 2) {
            $errors[] = 'Nama kategori minimal 2 karakter.';
        }
        if (mb_strlen($name) > 120) {
            $errors[] = 'Nama kategori maksimal 120 karakter.';
        }
        if (mb_strlen($slug) > 120) {
            $errors[] = 'Slug kategori maksimal 120 karakter.';
        }
        if (mb_strlen(trim((string)$request->input('description', ''))) > 255) {
            $errors[] = 'Deskripsi kategori maksimal 255 karakter.';
        }
        if ($this->categories->slugExists($slug, $categoryId)) {
            $errors[] = 'Slug kategori sudah dipakai.';
        }

        if ($errors !== []) {
            $this->error(implode(' ', $errors));
            Response::redirect('/admin/konten/kategori');
        }

        $this->categories->update($categoryId, [
            'name' => $name,
            'slug' => $slug,
            'description' => trim((string)$request->input('description', '')),
            'sort_order' => (int)$request->input('sort_order', 0),
        ]);

        $this->audit->log('content_category_update', 'post_categories', $categoryId, ['name' => $name]);
        $this->success('Kategori diperbarui.');
        Response::redirect('/admin/konten/kategori');
    }

    public function delete(Request $request, string $id): void
    {
        Csrf::verify($request->csrfToken());

        $categoryId = (int)$id;
        $category = $this->categories->find($categoryId);
        if ($category === null) {
            throw new HttpException(404, 'Kategori tidak ditemukan.');
        }

        if ($this->categories->postsCount($categoryId) > 0) {
            $this->error('Kategori tidak dapat dihapus karena masih dipakai konten. Pindahkan konten ke kategori lain terlebih dahulu.');
            Response::redirect('/admin/konten/kategori');
        }

        $this->categories->delete($categoryId);
        $this->audit->log('content_category_delete', 'post_categories', $categoryId, ['name' => $category['name']]);
        $this->success('Kategori dihapus.');
        Response::redirect('/admin/konten/kategori');
    }
}
