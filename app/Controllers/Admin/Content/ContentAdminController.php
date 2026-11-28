<?php

declare(strict_types=1);

namespace App\Controllers\Admin\Content;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Response;

abstract class ContentAdminController
{
    protected function guard(): void
    {
        Auth::requireRole('admin');
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function render(string $view, array $data = []): void
    {
        $this->guard();

        Response::view('admin/content/' . $view, array_merge([
            'csrf' => Csrf::token(),
            'activeMenu' => (string)($data['activeMenu'] ?? 'content'),
        ], $data));
    }

    protected function success(string $message): void
    {
        $_SESSION['flash_success'] = $message;
    }

    protected function error(string $message): void
    {
        $_SESSION['flash_error'] = $message;
    }

    protected function slugify(string $value): string
    {
        $value = trim(mb_strtolower($value));
        $value = preg_replace('/[^\p{L}\p{N}]+/u', '-', $value) ?? '';
        $value = trim($value, '-');

        return $value !== '' ? mb_substr($value, 0, 140) : 'konten-' . date('YmdHis');
    }

    protected function normalizePath(string $path): string
    {
        $path = trim(mb_strtolower($path));
        $path = str_replace('\\', '/', $path);
        $path = preg_replace('/[^a-z0-9\/_-]+/', '-', $path) ?? '';
        $path = preg_replace('#/+#', '/', $path) ?? '';
        $path = '/' . trim($path, '/');

        return $path === '/' ? '/beranda' : $path;
    }

    protected function dateTime(?string $value): ?string
    {
        $value = trim((string)$value);
        if ($value === '') {
            return null;
        }

        $timestamp = strtotime($value);

        return $timestamp !== false ? date('Y-m-d H:i:s', $timestamp) : null;
    }

    protected function isChecked(mixed $value): int
    {
        return $value !== null && $value !== '' && $value !== '0' ? 1 : 0;
    }

    protected function status(mixed $value): string
    {
        $value = (string)$value;

        return in_array($value, ['draft', 'published', 'archived'], true) ? $value : 'draft';
    }
}
