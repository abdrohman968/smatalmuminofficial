<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Core\Request;
use App\Core\SchoolProfile;
use App\Services\ContentSanitizer;
use App\Support\ContentTypes;

final class SearchController extends SiteController
{
    public function index(Request $request): void
    {
        $query = trim((string)$request->query('q', ''));
        $results = [];

        if (mb_strlen($query) >= 2) {
            foreach ($this->pages->search($query, 15) as $page) {
                $excerpt = ContentSanitizer::excerpt((string)($page['body'] ?? ''), 180);
                if ($excerpt === '') {
                    $excerpt = trim((string)($page['subtitle'] ?? ''));
                }
                $results[] = [
                    'kind' => 'Halaman',
                    'title' => (string)$page['title'],
                    'excerpt' => $excerpt,
                    'url' => (string)$page['path'],
                    'date' => '',
                ];
            }

            foreach ($this->posts->search($query, 20) as $post) {
                $excerpt = trim((string)($post['excerpt'] ?? ''));
                if ($excerpt === '') {
                    $excerpt = ContentSanitizer::excerpt((string)($post['body'] ?? ''), 180);
                }
                $results[] = [
                    'kind' => ContentTypes::label((string)$post['type']),
                    'title' => (string)$post['title'],
                    'excerpt' => $excerpt,
                    'url' => ContentTypes::routePrefix((string)$post['type']) . '/' . $post['slug'],
                    'date' => SchoolProfile::formatDate((string)($post['published_at'] ?? $post['created_at'] ?? ''), 'j F Y'),
                ];
            }

            foreach ($this->faqs->search($query, 10) as $faq) {
                $results[] = [
                    'kind' => 'Tanya Jawab',
                    'title' => (string)$faq['question'],
                    'excerpt' => ContentSanitizer::excerpt((string)($faq['answer'] ?? ''), 180),
                    'url' => '/faq',
                    'date' => '',
                ];
            }
        }

        $this->render('search', [
            'title' => 'Pencarian',
            'metaTitle' => 'Pencarian | ' . SchoolProfile::name(),
            'metaDescription' => 'Gunakan pencarian ini untuk menemukan halaman, berita, pengumuman, agenda, dan tanya jawab di situs sekolah.',
            'active' => '',
            'query' => $query,
            'results' => $results,
            'breadcrumbs' => [
                ['label' => 'Beranda', 'href' => '/'],
                ['label' => 'Pencarian'],
            ],
        ]);
    }
}
