<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use App\Core\HttpException;
use App\Core\Crypto;
use App\Core\Database;
use App\Core\Password;

/**
 * Import data guru & pengawas dari file Excel (.xlsx/.xls) dua tahap:
 * preview (validasi tanpa menyimpan) lalu commit (simpan ke database).
 */
final class TeacherImportService
{
    public function __construct(private PDO $db, private AuditService $audit) {}

    public function preview(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new HttpException(422, 'File Excel gagal diunggah.');
        }

        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            throw new HttpException(413, 'Ukuran file maksimal 5 MB.');
        }

        $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            throw new HttpException(422, 'Format file harus berupa .xlsx, .xls, atau .csv.');
        }

        if (PHP_SAPI !== 'cli' && !is_uploaded_file((string)$file['tmp_name'])) {
            throw new HttpException(422, 'File tidak sah.');
        }

        $spreadsheet = IOFactory::load($file['tmp_name']);
        $sheet = $spreadsheet->getActiveSheet();
        $rawRows = $sheet->toArray(null, true, true, true);

        if (count($rawRows) < 2) {
            throw new HttpException(422, 'File Excel tidak memiliki baris data guru.');
        }

        $rawHeaders = array_shift($rawRows) ?: [];
        $headers = [];
        foreach ($rawHeaders as $col => $val) {
            $normalized = strtolower(trim((string)$val));
            $normalized = str_replace([' ', '-', '_', '.', '/'], '', $normalized);
            if ($normalized !== '') {
                $headers[$normalized] = $col;
            }
        }

        $aliases = [
            'employee_number' => ['nip', 'nomorpegawai', 'employeenumber', 'noinduk', 'nipguru', 'nipy'],
            'full_name' => ['nama', 'namalengkap', 'fullname', 'name', 'namaguru'],
            'email' => ['email', 'surel', 'alamatemail'],
            'username' => ['username', 'user', 'akun'],
            'password' => ['password', 'katasandi', 'pass'],
            'status' => ['status', 'statusaktif', 'isactive', 'aktif'],
        ];

        $columnMap = [];
        foreach ($aliases as $field => $aliasList) {
            foreach ($aliasList as $alias) {
                if (isset($headers[$alias])) {
                    $columnMap[$field] = $headers[$alias];
                    break;
                }
            }
        }

        if (!isset($columnMap['employee_number']) || !isset($columnMap['full_name'])) {
            throw new HttpException(422, 'Kolom wajib tidak ditemukan. Pastikan file memuat kolom: NIP dan Nama Lengkap.');
        }

        $existingNips = $this->db->query('SELECT employee_number FROM teachers WHERE employee_number IS NOT NULL')->fetchAll(PDO::FETCH_COLUMN);
        $existingNipMap = array_fill_keys(array_map('strval', $existingNips), true);

        $existingUsernames = $this->db->query('SELECT username FROM users')->fetchAll(PDO::FETCH_COLUMN);
        $existingUserMap = array_fill_keys(array_map('strval', $existingUsernames), true);

        $existingEmails = $this->db->query('SELECT email FROM users WHERE email IS NOT NULL')->fetchAll(PDO::FETCH_COLUMN);
        $existingEmailMap = [];
        foreach ($existingEmails as $email) {
            $existingEmailMap[strtolower((string)$email)] = true;
        }

        $seenNips = [];
        $seenUsernames = [];
        $seenEmails = [];

        $validRows = [];
        $invalidRows = [];
        $rowNumber = 1;

        foreach ($rawRows as $row) {
            $rowNumber++;

            $getValue = function (string $field) use ($columnMap, $row): string {
                if (!isset($columnMap[$field])) {
                    return '';
                }
                return trim((string)($row[$columnMap[$field]] ?? ''));
            };

            $nip = $getValue('employee_number');
            $nama = $getValue('full_name');
            $email = $getValue('email');
            $username = $getValue('username') !== '' ? $getValue('username') : $nip;
            $providedPassword = $getValue('password');
            $passwordGenerated = $providedPassword === '';
            $password = $passwordGenerated ? Password::temporary() : $providedPassword;
            $statusRaw = $getValue('status');

            if ($nip === '' && $nama === '' && $email === '') {
                continue; // baris kosong
            }

            $isActive = $this->parseStatus($statusRaw);
            $errors = [];

            if ($nip === '') {
                $errors[] = 'NIP kosong';
            } elseif (mb_strlen($nip) > 40) {
                $errors[] = 'NIP maksimal 40 karakter';
            }

            if ($nama === '') {
                $errors[] = 'Nama kosong';
            } elseif (mb_strlen($nama) > 160) {
                $errors[] = 'Nama maksimal 160 karakter';
            }

            if ($username === '') {
                $errors[] = 'Username kosong';
            } elseif (mb_strlen($username) < 3 || mb_strlen($username) > 80) {
                $errors[] = 'Username harus 3-80 karakter';
            }

            if ($password === '' || mb_strlen($password) < 6) {
                $errors[] = 'Password minimal 6 karakter atau kosongkan agar dibuat otomatis';
            }

            if ($email !== '') {
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = 'Format email tidak valid';
                } elseif (mb_strlen($email) > 190) {
                    $errors[] = 'Email maksimal 190 karakter';
                }
            }

            // Duplikat di dalam file
            if ($nip !== '') {
                if (isset($seenNips[$nip])) {
                    $errors[] = "NIP '{$nip}' duplikat di dalam file Excel";
                } else {
                    $seenNips[$nip] = true;
                }
            }

            if ($username !== '') {
                if (isset($seenUsernames[strtolower($username)])) {
                    $errors[] = "Username '{$username}' duplikat di dalam file Excel";
                } else {
                    $seenUsernames[strtolower($username)] = true;
                }
            }

            if ($email !== '') {
                if (isset($seenEmails[strtolower($email)])) {
                    $errors[] = "Email '{$email}' duplikat di dalam file Excel";
                } else {
                    $seenEmails[strtolower($email)] = true;
                }
            }

            // Duplikat di database
            $isExistingTeacher = $nip !== '' && isset($existingNipMap[$nip]);
            $isExistingUsername = $username !== '' && isset($existingUserMap[$username]);
            $isExistingEmail = $email !== '' && isset($existingEmailMap[strtolower($email)]);

            $rowData = [
                'row_number' => $rowNumber,
                'nip' => $nip,
                'nama' => $nama,
                'email' => $email ?: null,
                'username' => $username,
                'password' => $password,
                'password_generated' => $passwordGenerated,
                'is_active' => $isActive,
                'is_existing' => $isExistingTeacher || $isExistingUsername,
                'existing_notes' => ($isExistingTeacher ? 'NIP sudah terdaftar. ' : '')
                    . ($isExistingUsername ? 'Username sudah digunakan. ' : '')
                    . ($isExistingEmail ? 'Email sudah digunakan. ' : ''),
            ];

            if (!empty($errors)) {
                $rowData['errors'] = implode('; ', $errors);
                $invalidRows[] = $rowData;
            } else {
                $validRows[] = $rowData;
            }
        }

        if (empty($validRows) && empty($invalidRows)) {
            throw new HttpException(422, 'File tidak memiliki baris data.');
        }

        $batchId = bin2hex(random_bytes(16));
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $_SESSION['import_teacher_batches'][$batchId] = [
            'valid_rows' => $validRows,
            'created_at' => time(),
        ];

        return [
            'batch_id' => $batchId,
            'total_rows' => count($validRows) + count($invalidRows),
            'valid_count' => count($validRows),
            'invalid_count' => count($invalidRows),
            'valid_preview' => array_slice($validRows, 0, 50),
            'invalid_rows' => $invalidRows,
        ];
    }

    public function commit(string $batchId, string $strategy = 'skip'): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }

        $batch = $_SESSION['import_teacher_batches'][$batchId] ?? null;
        if (!$batch || empty($batch['valid_rows'])) {
            throw new HttpException(422, 'Sesi import tidak valid atau telah kedaluwarsa. Silakan unggah kembali file Excel Anda.');
        }

        $rows = $batch['valid_rows'];
        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $credentials = [];

        Database::transaction(function (PDO $pdo) use ($rows, $strategy, &$imported, &$updated, &$skipped, &$credentials) {
            $employeeNumbers = array_values(array_unique(array_map(
                static fn(array $row): string => trim((string)$row['nip']),
                $rows
            )));
            $usernames = array_values(array_unique(array_map(
                static fn(array $row): string => trim((string)$row['username']),
                $rows
            )));

            $teacherByNip = [];
            if ($employeeNumbers !== []) {
                $placeholders = implode(',', array_fill(0, count($employeeNumbers), '?'));
                $teacherStmt = $pdo->prepare(
                    "SELECT t.id, t.user_id, t.employee_number
                     FROM teachers t
                     WHERE t.employee_number IN ({$placeholders})"
                );
                $teacherStmt->execute($employeeNumbers);
                foreach ($teacherStmt->fetchAll(PDO::FETCH_ASSOC) as $teacher) {
                    $teacherByNip[(string)$teacher['employee_number']] = $teacher;
                }
            }

            $userByUsername = [];
            if ($usernames !== []) {
                $placeholders = implode(',', array_fill(0, count($usernames), '?'));
                $userStmt = $pdo->prepare(
                    "SELECT id, username FROM users WHERE username IN ({$placeholders})"
                );
                $userStmt->execute($usernames);
                foreach ($userStmt->fetchAll(PDO::FETCH_ASSOC) as $user) {
                    $userByUsername[(string)$user['username']] = $user;
                }
            }

            $stmtInsertUser = $pdo->prepare("INSERT INTO users (username, email, password_hash, password_recovery, full_name, role, is_active)
                VALUES (?, ?, ?, ?, ?, 'teacher', ?)");
            $stmtInsertTeacher = $pdo->prepare('INSERT INTO teachers (user_id, employee_number) VALUES (?, ?)');

            $stmtUpdateUser = $pdo->prepare('UPDATE users SET full_name = ?, email = COALESCE(?, email), is_active = ? WHERE id = ?');
            $stmtUpdatePassword = $pdo->prepare('UPDATE users SET password_hash = ?, password_recovery = ? WHERE id = ?');

            foreach ($rows as $r) {
                $existingTeacher = $teacherByNip[(string)$r['nip']] ?? null;

                if ($existingTeacher) {
                    if ($strategy === 'skip') {
                        $skipped++;
                        continue;
                    }

                    if ($strategy === 'update') {
                        $stmtUpdateUser->execute([$r['nama'], $r['email'], $r['is_active'], $existingTeacher['user_id']]);
                        if (empty($r['password_generated'])) {
                            $stmtUpdatePassword->execute([
                                password_hash((string)$r['password'], PASSWORD_DEFAULT),
                                Crypto::encrypt((string)$r['password']),
                                $existingTeacher['user_id'],
                            ]);
                        }
                        $updated++;
                        continue;
                    }
                }

                if (isset($userByUsername[(string)$r['username']])) {
                    // Username sudah dipakai akun lain: hanya aman dilewati.
                    $skipped++;
                    continue;
                }

                $stmtInsertUser->execute([
                    $r['username'],
                    $r['email'],
                    password_hash($r['password'], PASSWORD_DEFAULT),
                    Crypto::encrypt((string)$r['password']),
                    $r['nama'],
                    $r['is_active'],
                ]);
                $userId = (int)$pdo->lastInsertId();
                $userByUsername[(string)$r['username']] = ['id' => $userId, 'username' => (string)$r['username']];

                $stmtInsertTeacher->execute([$userId, $r['nip']]);
                $teacherByNip[(string)$r['nip']] = ['id' => (int)$pdo->lastInsertId(), 'user_id' => $userId, 'employee_number' => (string)$r['nip']];
                $imported++;

                $credentials[] = [
                    'nip' => (string)$r['nip'],
                    'nama' => (string)$r['nama'],
                    'username' => (string)$r['username'],
                    'password' => (string)$r['password'],
                    'source' => !empty($r['password_generated']) ? 'generated' : 'file',
                ];
            }
        });

        unset($_SESSION['import_teacher_batches'][$batchId]);
        $this->storeCredentials($credentials);

        $this->audit->log('import_teachers', 'teachers', null, [
            'imported' => $imported,
            'updated' => $updated,
            'skipped' => $skipped,
            'strategy' => $strategy,
        ]);

        return [
            'imported' => $imported,
            'updated' => $updated,
            'skipped' => $skipped,
            'credentials' => $credentials,
        ];
    }

    private function storeCredentials(array $rows): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        if ($rows === []) {
            unset($_SESSION['import_teacher_credentials']);
            return;
        }
        $_SESSION['import_teacher_credentials'] = [
            'rows' => $rows,
            'created_at' => time(),
        ];
    }

    /** @return list<array<string, string>> */
    public function credentials(): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $batch = $_SESSION['import_teacher_credentials'] ?? null;
        if (!is_array($batch) || empty($batch['rows']) || !is_array($batch['rows'])) {
            return [];
        }
        if (time() - (int)($batch['created_at'] ?? 0) > 3600) {
            unset($_SESSION['import_teacher_credentials']);
            return [];
        }
        return array_values($batch['rows']);
    }

    public function clearCredentials(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        unset($_SESSION['import_teacher_credentials']);
    }

    public function generateCredentialsFile(array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Password Awal');

        $headers = ['No', 'NIP', 'Nama Lengkap', 'Username', 'Password', 'Sumber'];
        $sheet->fromArray($headers, null, 'A1');
        $lastCol = 'F';
        $sheet->getStyle('A1:' . $lastCol . '1')->getFont()->setBold(true);
        $sheet->getStyle('A1:' . $lastCol . '1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE8F5EE');

        $rowNo = 2;
        foreach (array_values($rows) as $index => $row) {
            $sheet->fromArray([
                $index + 1,
                (string)($row['nip'] ?? ''),
                (string)($row['nama'] ?? ''),
                (string)($row['username'] ?? ''),
                (string)($row['password'] ?? ''),
                (($row['source'] ?? '') === 'generated') ? 'Dibuat sistem' : 'Dari file',
            ], null, 'A' . $rowNo);
            $rowNo++;
        }

        foreach (range('A', $lastCol) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->freezePane('A2');

        $guide = $spreadsheet->createSheet();
        $guide->setTitle('Penting');
        $guide->fromArray([
            ['PASSWORD AWAL GURU'],
            ['1. Bagikan password hanya kepada guru yang bersangkutan.'],
            ['2. File ini tidak disimpan di server; unduh dan simpan di tempat aman.'],
            ['3. Setelah sesi admin ditutup atau kedaluwarsa (1 jam), password tidak dapat ditampilkan lagi.'],
        ]);
        $guide->getStyle('A1')->getFont()->setBold(true);
        $guide->getColumnDimension('A')->setWidth(110);

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        return ob_get_clean() ?: '';
    }

    public function generateTemplate(): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Guru');

        $headers = ['NIP', 'Nama Lengkap', 'Username', 'Password', 'Status'];
        foreach ($headers as $index => $text) {
            $cell = chr(65 + $index) . '1';
            $sheet->setCellValue($cell, $text);
            $sheet->getStyle($cell)->getFont()->setBold(true);
            $sheet->getStyle($cell)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFE8F5EE');
        }

        $examples = [
            ['NIP-202601002', 'Ustadzah Fatimah Az-Zahra, S.Pd.', 'fatimah@almunin.sch.id', 'fatimah', 'Fatimah#2026', 'Aktif'],
            ['NIP-202601003', 'Ustadz Hasan Basri, M.Pd.', 'hasan@almunin.sch.id', 'hasan', 'Hasan#2026', 'Aktif'],
        ];

        $rowIdx = 2;
        foreach ($examples as $example) {
            foreach ($example as $colIdx => $value) {
                $sheet->setCellValue(chr(65 + $colIdx) . $rowIdx, $value);
            }
            $rowIdx++;
        }

        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->freezePane('A2');

        $guide = $spreadsheet->createSheet();
        $guide->setTitle('Petunjuk');
        $guide->fromArray([
            ['PETUNJUK IMPORT DATA GURU & PENGAWAS'],
            ['1. Isi data mulai baris 2. Jangan mengubah nama kolom pada baris 1.'],
            ['2. NIP dan Nama Lengkap wajib diisi.'],
            ['3. Username opsional; jika kosong dipakai NIP. Password opsional; jika kosong sistem membuat password acak dan menampilkannya sekali setelah import. Password yang diisi minimal 6 karakter.'],
            ['4. Status diisi "Aktif" atau "Nonaktif". Kosong berarti Aktif.'],
            ['5. Periksa pratinjau sebelum menyimpan; baris bermasalah tidak akan diimpor.'],
        ]);
        $guide->getStyle('A1')->getFont()->setBold(true);
        $guide->getColumnDimension('A')->setWidth(95);

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        return ob_get_clean() ?: '';
    }

    private function parseStatus(string $raw): int
    {
        $value = strtolower(trim($raw));
        if ($value === '') {
            return 1;
        }

        return in_array($value, ['0', 'nonaktif', 'non aktif', 'tidak aktif', 'inactive', 'tidak', 'no', 'n', 'false'], true)
            ? 0
            : 1;
    }
}
