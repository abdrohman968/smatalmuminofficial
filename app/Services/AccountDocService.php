<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;

/**
 * Menjaga docs/ACCOUNTS.md tetap sinkron dengan tabel users.
 *
 * Hanya bagian di antara marker yang ditulis ulang. Bagian lain (termasuk
 * catatan manual) tetap dipertahankan.
 */
final class AccountDocService
{
    public const START_MARKER = '<!-- AUTO-ACCOUNTS:START -->';
    public const END_MARKER = '<!-- AUTO-ACCOUNTS:END -->';

    public function __construct(private PDO $db) {}

    /**
     * @return int Jumlah akun yang ditulis ke dokumentasi.
     */
    public function sync(string $path): int
    {
        $accounts = $this->accounts();
        $block = $this->renderBlock($accounts);

        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('Folder dokumentasi tidak dapat dibuat: ' . $dir);
        }

        $content = is_file($path) ? (string)file_get_contents($path) : '';
        $pattern = '/' . preg_quote(self::START_MARKER, '/') . '.*?' . preg_quote(self::END_MARKER, '/') . '/s';

        if ($content === '') {
            $content = $this->template($block);
        } elseif (preg_match($pattern, $content) === 1) {
            $content = (string)preg_replace($pattern, $block, $content, 1);
        } else {
            $content = rtrim($content) . "\n\n" . $block . "\n";
        }

        if (file_put_contents($path, $content) === false) {
            throw new RuntimeException('Gagal menulis dokumentasi akun: ' . $path);
        }

        return count($accounts);
    }

    /** @return list<array<string, mixed>> */
    private function accounts(): array
    {
        $sql = "SELECT u.username, u.full_name, u.role, u.is_active, u.email,
                       s.nisn, s.student_number, t.employee_number
                FROM users u
                LEFT JOIN students s ON s.user_id = u.id
                LEFT JOIN teachers t ON t.user_id = u.id
                ORDER BY FIELD(u.role, 'admin', 'teacher', 'student'), u.username";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @param list<array<string, mixed>> $accounts */
    private function renderBlock(array $accounts): string
    {
        $lines = [
            self::START_MARKER,
            '',
            'Diperbarui otomatis: `' . date('Y-m-d H:i') . ' Asia/Jakarta`',
            '',
            '| No | Username | Nama Lengkap | Peran | NISN / NIP | Status |',
            '|---:|---|---|---|---|---|',
        ];

        if ($accounts === []) {
            $lines[] = '| - | - | Belum ada akun | - | - | - |';
        }

        foreach ($accounts as $index => $account) {
            $role = match ((string)$account['role']) {
                'admin' => 'Administrator',
                'teacher' => 'Guru',
                'student' => 'Siswa',
                default => (string)$account['role'],
            };

            $identity = trim((string)($account['nisn'] ?? ''));
            if ($identity === '') {
                $identity = trim((string)($account['student_number'] ?? ''));
            }
            if ($identity === '') {
                $identity = trim((string)($account['employee_number'] ?? ''));
            }

            $lines[] = '| ' . ($index + 1)
                . ' | `' . $this->cell((string)$account['username']) . '`'
                . ' | ' . $this->cell((string)$account['full_name'])
                . ' | ' . $role
                . ' | ' . $this->cell($identity !== '' ? $identity : '-')
                . ' | ' . ((int)$account['is_active'] === 1 ? 'Aktif' : 'Nonaktif')
                . ' |';
        }

        $lines[] = '';
        $lines[] = self::END_MARKER;

        return implode("\n", $lines);
    }

    private function template(string $block): string
    {
        return <<<MD
# Dokumentasi Akun

Dokumen ini mencatat akun demo bawaan dan daftar akun yang terdaftar di aplikasi.

> **Penting:** jangan menyimpan password produksi di file ini. Password disimpan
> sebagai hash di database; hanya pemilik akun yang seharusnya mengetahuinya.
> Ganti seluruh password akun demo sebelum aplikasi dipakai di lingkungan nyata.

## Akun demo bawaan (hanya local/testing)

| Peran | Login | Password | Keterangan |
|---|---|---|---|
| Administrator | `admin` | Password demo lokal (tidak dicatat) | Akses penuh panel admin |
| Guru | `guru` | Password demo lokal (tidak dicatat) | Panel guru dan pengawasan ujian |
| Siswa | `siswa` atau NISN `0081234567` | Password demo lokal (tidak dicatat) | Portal ujian siswa |

Akun demo hanya dibuat oleh `php bin/console seed` saat `APP_ENV` bukan
`production`, atau bila `SEED_DEMO_ACCOUNTS=true`. Di produksi seeder tidak
membuat akun demo dan tidak mereset password akun yang sudah ada. Buat admin
pertama dengan `SEED_ADMIN_PASSWORD` atau `php bin/console user:create`.

## Daftar akun tersinkron

Bagian di antara marker diperbarui otomatis dari tabel `users`.

Jalankan `php bin/console accounts:sync` setelah menambah atau mengubah akun
lewat panel admin. Perintah `seed` dan `user:create` juga menjalankan
sinkronisasi ini secara otomatis.

{$block}

## Catatan manual

Tambahkan catatan akun di bagian ini. Isi di luar marker tidak akan diubah oleh
sinkronisasi otomatis.

- 

MD;
    }

    private function cell(string $value): string
    {
        return str_replace(['|', "\r", "\n"], ['\\|', ' ', ' '], $value);
    }
}
