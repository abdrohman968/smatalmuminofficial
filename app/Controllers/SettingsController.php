<?php

declare(strict_types=1);

namespace App\Controllers;

use PDO;
use App\Core\Auth;
use App\Core\Crypto;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\SchoolProfile;
use App\Core\Settings;
use App\Services\AuditService;
use App\Services\DatabaseBackupService;

final class SettingsController
{
    public function __construct(private PDO $db) {}

    public function index(): void
    {
        Auth::requireRole('admin');

        Response::view('admin/settings', [
            'title' => 'Pengaturan Sistem',
            'settings' => Settings::all(),
            'csrf' => Csrf::token(),
        ]);
    }

    /** Unduh cadangan seluruh isi database sebagai file .sql. */
    public function backup(Request $request): void
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        (new AuditService($this->db))->log('backup_database', 'database', null, [
            'database' => $this->dbName(),
        ]);

        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="backup-' . $this->dbName() . '-' . date('Ymd-His') . '.sql"');
        header('Cache-Control: private, no-store');

        (new DatabaseBackupService($this->db))->dumpToFile('php://output');

        if (!Response::$exitOnSend) {
            return;
        }
        exit;
    }

    private function dbName(): string
    {
        return (string)$this->db->query('SELECT DATABASE()')->fetchColumn();
    }

    public function update(Request $request): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $schoolName = trim((string)$request->input('school_name', ''));
        $appName = trim((string)$request->input('app_name', ''));
        $themeColor = trim((string)$request->input('theme_color', '#2D5C44'));
        $academicYear = trim((string)$request->input('academic_year_active', ''));
        $maintenance = $request->input('maintenance_mode') ? '1' : '0';
        $adminName = trim((string)$request->input('admin_name', ''));
        $adminWhatsapp = trim((string)$request->input('admin_whatsapp', ''));

        if ($schoolName === '' || $appName === '') {
            throw new HttpException(422, 'Nama sekolah dan nama aplikasi wajib diisi.');
        }

        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $themeColor)) {
            throw new HttpException(422, 'Format warna tema tidak valid. Gunakan format heksadesimal, misalnya #2D5C44.');
        }

        if ($adminWhatsapp !== '' && !preg_match('/^\+?[0-9][0-9\s\-()]{5,19}$/', $adminWhatsapp)) {
            throw new HttpException(422, 'Nomor WhatsApp admin tidak valid. Contoh: 081234567890.');
        }

        $values = [
            'school_name' => $schoolName,
            'app_name' => $appName,
            'theme_color' => strtoupper($themeColor),
            'maintenance_mode' => $maintenance,
            'admin_name' => $adminName,
            'admin_whatsapp' => $adminWhatsapp,
            'academic_year_active' => $academicYear, // boleh kosong: berarti pakai default otomatis
        ];

        $old = Settings::all();
        foreach (['logo', 'favicon'] as $kind) {
            $file = $request->file($kind);
            if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $name = $this->storeImage($file, 'branding');
                $values[$kind . '_path'] = '/media/branding/' . $name;
                $this->deleteStoredImage('branding', (string)($old[$kind . '_path'] ?? ''), $name);
            }
        }

        Settings::setMany($values);

        // Nama sekolah dipakai di dua tempat: school_settings (sidebar admin,
        // judul aplikasi) dan school_profile (judul situs publik, SEO). Simpan
        // ke keduanya agar tidak terjadi data yang tidak sinkron.
        $sync = $this->db->prepare(
            'INSERT INTO school_profile (id, name) VALUES (1, ?)
             ON DUPLICATE KEY UPDATE name = VALUES(name)'
        );
        $sync->execute([$schoolName]);
        SchoolProfile::reset();

        // Jejak audit: admin mengubah pengaturan sistem.
        $changed = [];
        foreach ($values as $key => $value) {
            if ((string)($old[$key] ?? '') !== (string)$value) {
                $changed[] = $key;
            }
        }
        (new AuditService($this->db))->log(
            'settings_update',
            'school_settings',
            null,
            ['changed' => $changed, 'maintenance_mode' => $maintenance]
        );

        $_SESSION['flash_success'] = 'Pengaturan disimpan.';
        Response::redirect('/admin/settings');
    }

    public function account(): void
    {
        $user = Auth::requireLogin();
        $stmt = $this->db->prepare('SELECT id, username, full_name, role, photo_path, bio, created_at FROM users WHERE id = ?');
        $stmt->execute([(int)$user['id']]);
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$profile) {
            throw new HttpException(404, 'Akun tidak ditemukan.');
        }

        Response::view('account', [
            'title' => 'Pengaturan Akun',
            'profile' => $profile,
            'csrf' => Csrf::token(),
        ]);
    }

    public function updateAccount(Request $request): never
    {
        $user = Auth::requireLogin();
        Csrf::verify($request->csrfToken());

        $username = trim((string)$request->input('username', ''));
        $fullName = trim((string)$request->input('full_name', ''));
        $bio = trim((string)$request->input('bio', ''));
        $password = (string)$request->input('password', '');

        if ($username === '' || $fullName === '') {
            throw new HttpException(422, 'Username dan nama lengkap wajib diisi.');
        }

        if (!preg_match('/^[a-zA-Z0-9._-]{3,80}$/', $username)) {
            throw new HttpException(422, 'Username hanya boleh huruf, angka, titik, garis bawah, atau strip (3-80 karakter).');
        }

        if (mb_strlen($bio) > 255) {
            throw new HttpException(422, 'Bio maksimal 255 karakter.');
        }

        // Penggantian password: wajib verifikasi password saat ini + minimal 8
        // karakter, sehingga sesi yang lupa dikunci / HP pinjaman tidak bisa
        // mengganti password tanpa tahu password lama.
        $currentPassword = (string)$request->input('current_password', '');
        if ($password !== '') {
            if (mb_strlen($password) < 8) {
                throw new HttpException(422, 'Password baru minimal 8 karakter.');
            }

            $hashStmt = $this->db->prepare('SELECT password_hash FROM users WHERE id = ?');
            $hashStmt->execute([(int)$user['id']]);
            $storedHash = (string)$hashStmt->fetchColumn();
            if ($currentPassword === '' || !password_verify($currentPassword, $storedHash)) {
                throw new HttpException(422, 'Password saat ini tidak sesuai. Perubahan password dibatalkan.');
            }
        }

        $check = $this->db->prepare('SELECT COUNT(*) FROM users WHERE username = ? AND id != ?');
        $check->execute([$username, (int)$user['id']]);
        if ((int)$check->fetchColumn() > 0) {
            throw new HttpException(422, 'Username sudah digunakan oleh pengguna lain.');
        }

        $fields = ['username = ?', 'full_name = ?', 'bio = ?'];
        $params = [$username, $fullName, $bio !== '' ? $bio : null];

        if ($password !== '') {
            $fields[] = 'password_hash = ?';
            $params[] = password_hash($password, PASSWORD_DEFAULT);
            $fields[] = 'password_recovery = ?';
            $params[] = (($user['role'] ?? '') === 'student') ? Crypto::encrypt($password) : null;
        }

        $file = $request->file('photo');
        $newPhoto = null;
        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $currentStmt = $this->db->prepare('SELECT photo_path FROM users WHERE id = ?');
            $currentStmt->execute([(int)$user['id']]);
            $oldPhoto = (string)$currentStmt->fetchColumn();

            $name = $this->storeImage($file, 'avatars');
            $newPhoto = '/media/avatar/' . $name;
            $this->deleteStoredImage('avatars', $oldPhoto, $name);
            $fields[] = 'photo_path = ?';
            $params[] = $newPhoto;
        }

        $params[] = (int)$user['id'];
        $stmt = $this->db->prepare('UPDATE users SET ' . implode(', ', $fields) . ', updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $stmt->execute($params);

        // Jejak audit perubahan akun.
        $audit = new AuditService($this->db);
        $audit->log('account_update', 'user', (int)$user['id'], [
            'username' => $username,
            'photo_updated' => $newPhoto !== null,
            'password_changed' => $password !== '',
        ]);
        if ($password !== '') {
            $audit->log('account_password_change', 'user', (int)$user['id'], []);
        }

        $stmt = $this->db->prepare('SELECT id, username, full_name, role, photo_path, bio FROM users WHERE id = ?');
        $stmt->execute([(int)$user['id']]);
        $fresh = $stmt->fetch(PDO::FETCH_ASSOC);

        Auth::login($fresh ?: [
            'id' => (int)$user['id'],
            'username' => $username,
            'full_name' => $fullName,
            'role' => (string)$user['role'],
            'photo_path' => $newPhoto,
            'bio' => $bio,
        ]);

        $_SESSION['flash_success'] = 'Profil diperbarui.';
        Response::redirect('/account');
    }

    private function storeImage(array $file, string $folder): string
    {
        if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
            throw new HttpException(413, 'Ukuran gambar maksimal 2 MB.');
        }

        if (PHP_SAPI !== 'cli' && !is_uploaded_file((string)$file['tmp_name'])) {
            throw new HttpException(422, 'File tidak valid.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string)$file['tmp_name']);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        if (!isset($allowed[$mime])) {
            throw new HttpException(415, 'Format gambar tidak diizinkan. Gunakan JPG, PNG, WEBP, atau GIF.');
        }

        $dir = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2)) . '/storage/uploads/' . $folder;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new HttpException(500, 'Folder penyimpanan gambar tidak dapat dibuat.');
        }

        $name = $folder[0] . '_' . bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $target = $dir . DIRECTORY_SEPARATOR . $name;

        $moved = PHP_SAPI === 'cli'
            ? copy((string)$file['tmp_name'], $target)
            : move_uploaded_file((string)$file['tmp_name'], $target);

        if (!$moved) {
            throw new HttpException(500, 'Gagal menyimpan gambar yang diunggah.');
        }

        // Kompres otomatis gambar branding / avatar
        try {
            $maxDim = $folder === 'avatars' ? 800 : 1200;
            \App\Core\ImageCompressor::optimize($target, $target, $maxDim, 85);
        } catch (\Throwable) {
            // Abaikan jika fallback
        }

        return $name;
    }

    /** Hapus file gambar lama bila digantikan file baru yang berbeda. */
    private function deleteStoredImage(string $folder, string $publicPath, string $newName): void
    {
        $oldName = basename(parse_url($publicPath, PHP_URL_PATH) ?: '');
        if ($oldName === '' || $oldName === $newName || !preg_match('/^[a-zA-Z0-9._-]+$/', $oldName)) {
            return;
        }

        $dir = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2)) . '/storage/uploads/' . $folder;
        $target = $dir . DIRECTORY_SEPARATOR . $oldName;
        if (is_file($target)) {
            @unlink($target);
        }
    }
}
