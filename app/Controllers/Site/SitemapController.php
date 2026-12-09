<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Core\Response;
use App\Core\SchoolProfile;
use App\Core\Url;
use PDO;

/**
 * Sitemap dan robots.txt sederhana. Hanya konten terbit yang dimasukkan.
 */
final class SitemapController
{
    public function __construct(private PDO $db) {}

    public function sitemap(): never
    {
        $urls = [
            ['loc' => '/', 'priority' => '1.0'],
            ['loc' => '/profil', 'priority' => '0.8'],
            ['loc' => '/informasi', 'priority' => '0.8'],
            ['loc' => '/berita', 'priority' => '0.8'],
            ['loc' => '/pengumuman', 'priority' => '0.7'],
            ['loc' => '/agenda', 'priority' => '0.7'],
            ['loc' => '/prestasi', 'priority' => '0.6'],
            ['loc' => '/galeri', 'priority' => '0.6'],
            ['loc' => '/spmb', 'priority' => '0.9'],
            ['loc' => '/cbt', 'priority' => '0.6'],
            ['loc' => '/tasmi', 'priority' => '0.7'],
            ['loc' => '/kontak', 'priority' => '0.7'],
            ['loc' => '/faq', 'priority' => '0.6'],
        ];

        $staticLocs = array_column($urls, 'loc');

        try {
            $pages = $this->db->query(
                "SELECT path FROM pages WHERE status = 'published'
                   AND (published_at IS NULL OR published_at <= NOW())
                 ORDER BY path ASC"
            )->fetchAll(PDO::FETCH_COLUMN) ?: [];
            foreach ($pages as $path) {
                if (in_array((string)$path, $staticLocs, true)) {
                    continue;
                }
                // Kebijakan privasi hanya masuk sitemap bila halamannya terbit,
                // agar sitemap tidak memuat URL yang justru membalas 404.
                $priority = (string)$path === '/kebijakan-privasi' ? '0.4' : '0.6';
                $urls[] = ['loc' => (string)$path, 'priority' => $priority];
            }

            $posts = $this->db->query(
                "SELECT type, slug, COALESCE(published_at, created_at) AS lastmod
                 FROM posts WHERE status = 'published'
                   AND (published_at IS NULL OR published_at <= NOW())
                 ORDER BY lastmod DESC LIMIT 500"
            )->fetchAll(PDO::FETCH_ASSOC) ?: [];

            foreach ($posts as $post) {
                $prefix = match ((string)$post['type']) {
                    'news' => '/berita/',
                    'announcement' => '/pengumuman/',
                    'agenda' => '/agenda/',
                    'achievement' => '/prestasi/',
                    'gallery' => '/galeri/',
                    default => '/informasi/',
                };
                $urls[] = [
                    'loc' => $prefix . $post['slug'],
                    'priority' => '0.6',
                    'lastmod' => (string)($post['lastmod'] ?? ''),
                ];
            }
        } catch (\Throwable) {
            // Sitemap tetap berisi rute statis jika tabel belum siap.
        }

        $base = $this->baseUrl();
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $url) {
            $xml .= '  <url><loc>' . htmlspecialchars($base . Url::to($url['loc']), ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>';
            if (!empty($url['lastmod'])) {
                $ts = strtotime((string)$url['lastmod']);
                if ($ts !== false) {
                    $xml .= '<lastmod>' . date('Y-m-d', $ts) . '</lastmod>';
                }
            }
            $xml .= '<priority>' . $url['priority'] . '</priority></url>' . "\n";
        }
        $xml .= '</urlset>';

        if (!headers_sent()) {
            header('Content-Type: application/xml; charset=utf-8');
        }
        echo $xml;

        if (Response::$exitOnSend) {
            exit;
        }
        throw new \Exception('EXIT_SIMULATED');
    }

    public function robots(): never
    {
        $base = $this->baseUrl();
        $body = "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /api\n\nSitemap: " . $base . Url::to('/sitemap.xml') . "\n";

        if (!headers_sent()) {
            header('Content-Type: text/plain; charset=utf-8');
        }
        echo $body;

        if (Response::$exitOnSend) {
            exit;
        }
        throw new \Exception('EXIT_SIMULATED');
    }

    private function baseUrl(): string
    {
        $scheme = Url::scheme();
        $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');

        return $scheme . '://' . $host;
    }
}
