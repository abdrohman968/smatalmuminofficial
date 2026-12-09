<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\MenuHero;
use App\Core\Response;
use App\Core\SchoolProfile;
use App\Core\Settings;
use App\Core\Url;
use App\Repositories\FaqRepository;
use App\Repositories\PageRepository;
use App\Repositories\PostRepository;

/**
 * Kerangka bersama halaman publik.
 *
 * Semua controller situs mewarisi kelas ini agar layout, navigasi, SEO,
 * status SPMB, dan pesan flash konsisten di seluruh halaman.
 */
abstract class SiteController
{
    public function __construct(
        protected PageRepository $pages,
        protected PostRepository $posts,
        protected FaqRepository $faqs
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    protected function render(string $view, array $data = [], int $status = 200): void
    {
        $shared = $this->sharedData($data);

        if ($status !== 200 && !headers_sent()) {
            http_response_code($status);
        }

        $inner = Response::renderView('site/' . $view, array_merge($shared, $data));
        Response::view('layouts/public', array_merge($shared, $data, ['content' => $inner]));
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function sharedData(array $data = []): array
    {
        $settings = Settings::all();
        $profile = SchoolProfile::all();
        $spmb = SchoolProfile::spmb();
        $currentPath = $this->currentPath();

        $flashSuccess = $_SESSION['flash_success'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        $metaTitle = (string)($data['metaTitle'] ?? '');
        $metaDescription = (string)($data['metaDescription'] ?? '');
        $canonical = (string)($data['canonical'] ?? $this->absoluteUrl($currentPath));

        $jsonLd = $data['jsonLd'] ?? $this->schoolJsonLd($profile, $settings);
        $breadcrumbs = $data['breadcrumbs'] ?? [];

        // Foto pembuka: halaman boleh menimpa dengan hero_path sendiri,
        // selain itu memakai foto menu aktif (diatur dari admin).
        $hero = MenuHero::resolve(
            (string)($data['active'] ?? ''),
            (string)($data['heroPath'] ?? ''),
            (string)($data['heroAlt'] ?? '')
        );

        return [
            'settings' => $settings,
            'profile' => $profile,
            'spmb' => $spmb,
            'hero' => $hero,
            'navPages' => $this->pages->nav(),
            'profilePages' => $this->pages->navByPrefix('/profil'),
            'informationPages' => $this->pages->navByPrefix('/informasi'),
            // Footer legal: tautan Kebijakan Privasi hanya ditampilkan bila
            // halamannya sudah terbit, agar tidak ada tautan mati (404).
            'privacyPage' => $this->pages->findByPath('/kebijakan-privasi'),
            'currentPath' => $currentPath,
            'csrf' => Csrf::token(),
            'user' => Auth::user(),
            'flashSuccess' => is_string($flashSuccess) ? $flashSuccess : null,
            'flashError' => is_string($flashError) ? $flashError : null,
            'maintenance' => Settings::bool('maintenance_mode'),
            'metaTitle' => $metaTitle,
            'metaDescription' => $metaDescription,
            'canonical' => $canonical,
            'ogImage' => (string)($data['ogImage'] ?? ''),
            'jsonLd' => $jsonLd,
            'breadcrumbs' => is_array($breadcrumbs) ? $breadcrumbs : [],
            'active' => (string)($data['active'] ?? ''),
            'bodyClass' => (string)($data['bodyClass'] ?? ''),
        ];
    }

    protected function currentPath(): string
    {
        $path = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
        $base = Url::base();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base)) ?: '/';
        }

        return $path === '/' ? '/' : '/' . trim($path, '/');
    }

    protected function absoluteUrl(string $path): string
    {
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        $scheme = Url::scheme();
        $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');

        return $scheme . '://' . $host . Url::to($path);
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function renderNotFound(string $message = 'Halaman yang Anda cari tidak ditemukan.'): void
    {
        $this->render('not-found', [
            'title' => 'Halaman Tidak Ditemukan',
            'metaTitle' => 'Halaman Tidak Ditemukan | ' . SchoolProfile::name(),
            'metaDescription' => $message,
            'breadcrumbs' => [
                ['label' => 'Beranda', 'href' => '/'],
                ['label' => 'Halaman tidak ditemukan'],
            ],
        ], 404);
    }

    protected function schoolJsonLd(array $profile, array $settings): array
    {
        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'School',
            'name' => (string)($profile['name'] ?? $settings['school_name'] ?? ''),
            'url' => $this->absoluteUrl('/'),
        ];

        foreach ([
            'logo' => SchoolProfile::logoPath(),
            'email' => (string)($profile['email'] ?? ''),
            'telephone' => (string)($profile['phone'] ?? ''),
            'foundingDate' => (string)($profile['founded_year'] ?? ''),
        ] as $key => $value) {
            if ($value !== '') {
                $data[$key] = $key === 'logo' ? $this->absoluteUrl($value) : $value;
            }
        }

        // Alamat lengkap + koordinat (diisi dari form Profil Sekolah — Fase 2).
        $addressParts = [];
        $street = SchoolProfile::addressLine();
        if ($street !== '') {
            $addressParts['streetAddress'] = $street;
        }
        foreach ([
            'addressLocality' => 'city',
            'addressRegion' => 'province',
            'postalCode' => 'postal_code',
        ] as $ldKey => $profileKey) {
            $value = trim((string)($profile[$profileKey] ?? ''));
            if ($value !== '') {
                $addressParts[$ldKey] = $value;
            }
        }
        if ($addressParts !== []) {
            $addressParts['@type'] = 'PostalAddress';
            $addressParts['addressCountry'] = 'ID';
            $data['address'] = $addressParts;
        }

        $lat = trim((string)($profile['latitude'] ?? ''));
        $lng = trim((string)($profile['longitude'] ?? ''));
        if ($lat !== '' && $lng !== '' && is_numeric($lat) && is_numeric($lng)) {
            $data['geo'] = [
                '@type' => 'GeoCoordinates',
                'latitude' => (float)$lat,
                'longitude' => (float)$lng,
            ];
        }

        $mapsUrl = trim((string)($profile['maps_url'] ?? ''));
        if ($mapsUrl !== '' && preg_match('#^https?://#i', $mapsUrl)) {
            $data['hasMap'] = $mapsUrl;
        }

        $social = SchoolProfile::social();
        if ($social !== []) {
            $data['sameAs'] = array_values($social);
        }

        return $data;
    }
}
