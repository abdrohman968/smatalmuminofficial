<?php

declare(strict_types=1);

namespace Database\Seeders;

use PDO;
use RuntimeException;

final class DatabaseSeeder
{
    /**
     * Seed idempoten dan tidak merusak data yang sudah dikonfigurasi admin.
     *
     * - Pengaturan/branding yang sudah ada TIDAK ditimpa.
     * - Password akun yang sudah ada TIDAK direset.
     * - Akun demo hanya dibuat di local/testing, atau bila SEED_DEMO_ACCOUNTS=true.
     * - Di produksi, akun admin pertama wajib memakai SEED_ADMIN_PASSWORD.
     */
    public static function run(PDO $db): void
    {
        $env = (string)($_ENV['APP_ENV'] ?? 'production');
        $withDemo = $env !== 'production'
            || filter_var($_ENV['SEED_DEMO_ACCOUNTS'] ?? false, FILTER_VALIDATE_BOOL);

        // 1. Pengaturan identitas sekolah default (hanya bila belum ada).
        $settings = [
            'school_name' => "SMA Terpadu Al-Mu'min",
            'app_name' => 'SMATA-EDU V.2',
            'theme_color' => '#174B38',
            'logo_path' => null,
            'favicon_path' => null,
            'maintenance_mode' => '0',
            'academic_year_active' => '2026/2027',
            'admin_name' => 'Administrator Sekolah',
            'admin_whatsapp' => null,
        ];

        $stmtSetting = $db->prepare("INSERT INTO school_settings (setting_key, setting_value)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE setting_key = setting_key");

        foreach ($settings as $key => $val) {
            $stmtSetting->execute([$key, $val]);
        }

        // 2. Akun administrator utama.
        $stmtUser = $db->prepare("INSERT INTO users (username, email, password_hash, full_name, role, is_active)
            VALUES (?, ?, ?, ?, ?, 1)");

        if (!self::userExists($db, 'admin')) {
            $adminPassword = (string)($_ENV['SEED_ADMIN_PASSWORD'] ?? '');
            if ($adminPassword === '' && $withDemo) {
                $adminPassword = 'Admin#2026!';
            }
            if ($adminPassword === '') {
                throw new RuntimeException(
                    'Akun admin belum ada. Isi SEED_ADMIN_PASSWORD di .env, atau jalankan: '
                    . 'php bin/console user:create admin admin <password>'
                );
            }

            $stmtUser->execute([
                'admin',
                'admin@almumin.sch.id',
                password_hash($adminPassword, PASSWORD_DEFAULT),
                'Administrator Sekolah',
                'admin',
            ]);
        }

        // 3. Akun guru demo (dilewati di produksi kecuali diaktifkan eksplisit).
        if ($withDemo) {
            if (!self::userExists($db, 'guru')) {
                $stmtUser->execute([
                    'guru',
                    'guru@almumin.sch.id',
                    password_hash('Guru#2026!', PASSWORD_DEFAULT),
                    'Ustadz Ahmad Farhan, S.Pd.',
                    'teacher',
                ]);
            }

            $teacherUserId = (int)$db->query("SELECT id FROM users WHERE username = 'guru'")->fetchColumn();
            if ($teacherUserId > 0) {
                $db->prepare("INSERT INTO teachers (user_id, employee_number)
                    VALUES (?, ?)
                    ON DUPLICATE KEY UPDATE employee_number = employee_number")
                    ->execute([$teacherUserId, 'NIP-202601001']);
            }
        }

        // 4. Data master awal: jurusan. Kelas tidak dibuat di produksi.
        $db->prepare("INSERT INTO majors (code, name, is_active)
            VALUES ('UMUM', 'Umum', 1)
            ON DUPLICATE KEY UPDATE name = 'Umum', is_active = 1")->execute();
        $majorId = (int)$db->query("SELECT id FROM majors WHERE code = 'UMUM'")->fetchColumn();

        // 5. Akun siswa demo (dilewati di produksi kecuali diaktifkan eksplisit).
        if ($withDemo && !self::userExists($db, 'siswa')) {
            $stmtUser->execute([
                'siswa',
                'siswa@almumin.sch.id',
                password_hash('Siswa#2026!', PASSWORD_DEFAULT),
                'Muhammad Zaidan Pratama',
                'student',
            ]);
        }

        if ($withDemo) {
            $studentUserId = (int)$db->query("SELECT id FROM users WHERE username = 'siswa'")->fetchColumn();
            if ($studentUserId > 0) {
                $db->prepare("INSERT INTO classes (major_id, name, academic_year, grade_level, is_active)
                    VALUES (?, 'Kelas Demo', '2026/2027', 12, 1)
                    ON DUPLICATE KEY UPDATE name = name")->execute([$majorId]);
                $demoClassId = (int)$db->query("SELECT id FROM classes WHERE name = 'Kelas Demo' AND academic_year = '2026/2027'")->fetchColumn();
                if ($demoClassId > 0) {
                    $db->prepare("INSERT INTO students (user_id, class_id, student_number, nisn, gender)
                        VALUES (?, ?, ?, ?, 'M')
                        ON DUPLICATE KEY UPDATE student_number = student_number")
                        ->execute([$studentUserId, $demoClassId, '202612001', '0081234567']);
                }
            }
        }

        // 6. Mata pelajaran awal (hanya bila belum ada).
        $stmtSubject = $db->prepare("INSERT INTO subjects (code, name, is_active)
            VALUES (?, ?, 1)
            ON DUPLICATE KEY UPDATE code = code");
        $stmtSubject->execute(['PAI', 'Pendidikan Agama Islam']);
        $stmtSubject->execute(['MAT-W', 'Matematika Wajib']);

        // 7. Ujian latihan minimal (PG 5, BS 3, Esai 2) untuk kelas XI.
        PracticeExamSeeder::run($db);
    }

    private static function userExists(PDO $db, string $username): bool
    {
        $stmt = $db->prepare('SELECT 1 FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);

        return (bool)$stmt->fetchColumn();
    }
}
