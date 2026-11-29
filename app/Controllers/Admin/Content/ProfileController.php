<?php

declare(strict_types=1);

namespace App\Controllers\Admin\Content;

use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\MenuHero;
use App\Core\Request;
use App\Core\Response;
use App\Core\SchoolProfile;
use App\Core\Settings;
use App\Repositories\SchoolProfileRepository;
use App\Services\AuditService;

final class ProfileController extends ContentAdminController
{
    public function __construct(
        private SchoolProfileRepository $profileRepo,
        private AuditService $audit
    ) {}

    public function index(Request $request): void
    {
        $profile = $this->profileRepo->get();

        $this->render('profile', [
            'title' => 'Profil Sekolah',
            'activeMenu' => 'content_profile',
            'profile' => $profile,
            'settings' => Settings::all(),
            'social' => SchoolProfile::social(),
        ]);
    }

    public function update(Request $request): void
    {
        Csrf::verify($request->csrfToken());

        $name = trim((string)$request->input('name', ''));
        $email = trim((string)$request->input('email', ''));
        $website = trim((string)$request->input('website', ''));
        $mapsUrl = trim((string)$request->input('maps_url', ''));
        $whatsapp = trim((string)$request->input('whatsapp', ''));

        $errors = [];
        if (mb_strlen($name) < 3) {
            $errors[] = 'Nama sekolah wajib diisi minimal 3 karakter.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email sekolah tidak valid.';
        }
        foreach (['website' => $website, 'maps_url' => $mapsUrl] as $label => $url) {
            if ($url !== '' && !preg_match('#^https?://#i', $url)) {
                $errors[] = 'Tautan ' . $label . ' harus dimulai dengan http:// atau https://.';
            }
        }
        if ($whatsapp !== '' && !preg_match('/^\+?[0-9][0-9\s\-()]{5,19}$/', $whatsapp)) {
            $errors[] = 'Nomor WhatsApp tidak valid. Contoh: 081234567890.';
        }

        $social = [];
        foreach (['facebook', 'instagram', 'youtube', 'tiktok'] as $key) {
            $value = trim((string)$request->input('social_' . $key, ''));
            if ($value === '') {
                continue;
            }
            if (!preg_match('#^https?://#i', $value)) {
                $errors[] = 'Tautan ' . ucfirst($key) . ' harus dimulai dengan http:// atau https://.';
                continue;
            }
            $social[$key] = $value;
        }

        $foundedYear = trim((string)$request->input('founded_year', ''));
        if ($foundedYear !== '' && (!ctype_digit($foundedYear) || (int)$foundedYear < 1000 || (int)$foundedYear > 9999)) {
            $errors[] = 'Tahun berdiri harus berupa empat digit angka, misalnya 1998.';
        }

        // Koordinat GPS opsional (dipakai JSON-LD lokasi sekolah).
        $latitude = trim((string)$request->input('latitude', ''));
        $longitude = trim((string)$request->input('longitude', ''));
        if ($latitude !== '' && !is_numeric($latitude)) {
            $errors[] = 'Latitude harus berupa angka koordinat, misalnya -6.2088.';
        }
        if ($longitude !== '' && !is_numeric($longitude)) {
            $errors[] = 'Longitude harus berupa angka koordinat, misalnya 106.8456.';
        }
        if ($latitude !== '' && is_numeric($latitude) && ((float)$latitude < -90 || (float)$latitude > 90)) {
            $errors[] = 'Latitude harus di antara -90 sampai 90.';
        }
        if ($longitude !== '' && is_numeric($longitude) && ((float)$longitude < -180 || (float)$longitude > 180)) {
            $errors[] = 'Longitude harus di antara -180 sampai 180.';
        }

        $current = $this->profileRepo->get();
        $principalPhoto = (string)($current['principal_photo_path'] ?? '');

        // Hapus foto kepala sekolah bila diminta.
        if ($request->input('remove_principal_photo') === '1' && $principalPhoto !== '') {
            $this->deleteStoredImage('avatars', $principalPhoto);
            $principalPhoto = '';
        }

        // Unggah foto kepala sekolah baru (JPG/PNG/WEBP/GIF, maks 2 MB).
        if (!empty($_FILES['principal_photo']) && ($_FILES['principal_photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            try {
                $stored = $this->storeImage($_FILES['principal_photo'], 'avatars');
                if ($principalPhoto !== '') {
                    $this->deleteStoredImage('avatars', $principalPhoto);
                }
                $principalPhoto = '/media/avatar/' . $stored;
            } catch (HttpException $e) {
                $errors[] = 'Foto kepala sekolah: ' . $e->getMessage();
            }
        }

        // Foto hero per menu navigasi utama. Disimpan di folder branding agar
        // dapat dilayani lewat /media/branding/{file} tanpa migrasi baru.
        $menuHeroValues = [];
        foreach (array_keys(MenuHero::MENUS) as $key) {
            $field = 'menu_hero_' . $key;
            $path = MenuHero::current($key);

            if ($request->input('remove_' . $field) === '1' && $path !== '') {
                $this->deleteStoredImagePath('branding', $path);
                $path = '';
            }

            if (!empty($_FILES[$field]) && (($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK)) {
                try {
                    $stored = $this->storeImage($_FILES[$field], 'branding', 5 * 1024 * 1024);
                    if ($path !== '') {
                        $this->deleteStoredImagePath('branding', $path);
                    }
                    $path = '/media/branding/' . $stored;
                } catch (HttpException $e) {
                    $errors[] = 'Foto menu ' . MenuHero::MENUS[$key] . ': ' . $e->getMessage();
                }
            }

            $menuHeroValues[$field] = $path;
            $menuHeroValues[$field . '_alt'] = mb_substr(trim((string)$request->input($field . '_alt', '')), 0, 255);
        }

        if ($errors !== []) {
            $this->error(implode(' ', $errors));
            Response::redirect('/admin/konten/profil');
        }

        $current = $this->profileRepo->get();

        $profile = [
            'name' => $name,
            'short_name' => trim((string)$request->input('short_name', '')),
            'npsn' => trim((string)$request->input('npsn', '')),
            'accreditation' => trim((string)$request->input('accreditation', '')),
            'motto' => trim((string)$request->input('motto', '')),
            'address' => trim((string)$request->input('address', '')),
            'village' => trim((string)$request->input('village', '')),
            'district' => trim((string)$request->input('district', '')),
            'city' => trim((string)$request->input('city', '')),
            'province' => trim((string)$request->input('province', '')),
            'postal_code' => trim((string)$request->input('postal_code', '')),
            'phone' => trim((string)$request->input('phone', '')),
            'whatsapp' => $whatsapp,
            'email' => $email,
            'website' => $website,
            'maps_url' => $mapsUrl,
            'founded_year' => $foundedYear !== '' ? (int)$foundedYear : null,
            'principal_name' => trim((string)$request->input('principal_name', '')),
            'principal_photo_path' => $principalPhoto !== '' ? $principalPhoto : null,
            'latitude' => $latitude !== '' && is_numeric($latitude) ? (float)$latitude : null,
            'longitude' => $longitude !== '' && is_numeric($longitude) ? (float)$longitude : null,
            'vision' => trim((string)$request->input('vision', '')),
            'mission' => trim((string)$request->input('mission', '')),
            'social_json' => $social !== [] ? json_encode($social, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
        ];

        $this->profileRepo->update($profile);

        Settings::setMany(array_merge([
            'school_name' => $name,
            'home_hero_title' => trim((string)$request->input('home_hero_title', '')),
            'home_hero_lead' => trim((string)$request->input('home_hero_lead', '')),
            'home_welcome' => trim((string)$request->input('home_welcome', '')),
        ], $menuHeroValues));
        SchoolProfile::reset();

        $this->audit->log('content_profile_update', 'school_profile', 1, ['name' => $name]);
        $this->success('Profil sekolah dan pengaturan beranda disimpan.');
        Response::redirect('/admin/konten/profil');
    }

    /**
     * Simpan gambar unggahan ke storage/uploads/{folder} dengan nama acak.
     * Dilayani publik via /media/avatar/{filename} atau /media/branding/{filename}
     * (AvatarController). Pola sama dengan SettingsController::storeImage.
     */
    private function storeImage(array $file, string $folder, int $maxBytes = 2 * 1024 * 1024): string
    {
        if (($file['size'] ?? 0) > $maxBytes) {
            throw new HttpException(413, 'Ukuran gambar maksimal ' . (int)ceil($maxBytes / 1048576) . ' MB.');
        }

        if (PHP_SAPI !== 'cli' && !is_uploaded_file((string)$file['tmp_name'])) {
            throw new HttpException(422, 'File tidak valid.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string)$file['tmp_name']);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        if (!isset($allowed[$mime])) {
            throw new HttpException(415, 'Format gambar tidak diizinkan. Gunakan JPG, PNG, WEBP, atau GIF.');
        }

        $dir = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 3)) . '/storage/uploads/' . $folder;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new HttpException(500, 'Folder penyimpanan gambar tidak dapat dibuat.');
        }

        $name = 'p_' . bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $target = $dir . DIRECTORY_SEPARATOR . $name;

        $moved = PHP_SAPI === 'cli'
            ? copy((string)$file['tmp_name'], $target)
            : move_uploaded_file((string)$file['tmp_name'], $target);

        if (!$moved) {
            throw new HttpException(500, 'Gagal menyimpan gambar yang diunggah.');
        }

        // Kompres otomatis gambar profil / hero menu menjaga rasio asli
        try {
            $maxDim = $folder === 'avatars' ? 800 : 1920;
            \App\Core\ImageCompressor::optimize($target, $target, $maxDim, 82);
        } catch (\Throwable) {
            // Abaikan jika fallback
        }

        return $name;
    }

    /** Hapus file gambar tersimpan (nama file polos, tanpa path). */
    private function deleteStoredImage(string $folder, string $name): void
    {
        $name = basename($name);
        if ($name === '' || !preg_match('/^[a-zA-Z0-9._-]+$/', $name)) {
            return;
        }
        $path = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 3)) . '/storage/uploads/' . $folder . '/' . $name;
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /** Hapus file dari path publik (mis. /media/branding/xxx.jpg). */
    private function deleteStoredImagePath(string $folder, string $publicPath): void
    {
        $name = basename((string)(parse_url($publicPath, PHP_URL_PATH) ?: ''));
        if ($name === '' || !preg_match('/^[a-zA-Z0-9._-]+$/', $name)) {
            return;
        }
        $path = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 3)) . '/storage/uploads/' . $folder . '/' . $name;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
