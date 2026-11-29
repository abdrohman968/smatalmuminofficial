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

final class StudentImportService
{
    public function __construct(private PDO $db, private AuditService $audit) {}

    public function preview(array $file, ?int $targetClassId = null): array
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

        if (count($rawRows) < 1) {
            throw new HttpException(422, 'File tidak memiliki baris data.');
        }

        // Cache existing classes
        $classesStmt = $this->db->query("SELECT id, name FROM classes WHERE is_active = 1");
        $classes = [];
        while ($row = $classesStmt->fetch(PDO::FETCH_ASSOC)) {
            $classes[strtoupper(trim($row['name']))] = (int)$row['id'];
        }

        $targetClassName = null;
        if ($targetClassId !== null && $targetClassId > 0) {
            $targetStmt = $this->db->prepare('SELECT id, name FROM classes WHERE id = ? AND is_active = 1');
            $targetStmt->execute([$targetClassId]);
            $targetClass = $targetStmt->fetch(PDO::FETCH_ASSOC);
            if (!$targetClass) {
                throw new HttpException(422, 'Kelas tujuan tidak ditemukan atau sudah nonaktif.');
            }
            $targetClassName = (string)$targetClass['name'];
        }

        // Deteksi header: jika salah satu sel di baris pertama mengandung kata kunci header
        $firstRow = reset($rawRows) ?: [];
        $firstRowText = strtolower(implode(' ', array_map('strval', $firstRow)));
        $hasHeader = str_contains($firstRowText, 'nis')
            || str_contains($firstRowText, 'nama')
            || str_contains($firstRowText, 'nomor')
            || str_contains($firstRowText, 'kelamin');

        if ($hasHeader) {
            $rawHeaders = array_shift($rawRows) ?: [];
            $headers = [];
            foreach ($rawHeaders as $col => $val) {
                $normalized = strtolower(trim((string)$val));
                $normalized = preg_replace('/[^a-z0-9]/', '', $normalized);
                if ($normalized !== '') {
                    $headers[$normalized] = $col;
                }
            }

            $aliases = [
                'nis' => ['nis', 'studentnumber', 'nomorinduk', 'noinduk', 'nisn'],
                'nisn' => ['nisn', 'nomorinduksiswa', 'nomorinduksiswanasional'],
                'nama' => ['nama', 'namalengkap', 'fullname', 'name', 'namasiswa', 'namapeserta'],
                'kelas' => ['kelas', 'namakelas', 'classname', 'rombel', 'tingkat'],
                'gender' => ['gender', 'jeniskelamin', 'jeniskelaminlp', 'jk', 'jklp', 'sex', 'latau p', 'lp'],
                'username' => ['username', 'user', 'akun', 'idpengguna'],
                'password' => ['password', 'katasandi', 'pass', 'sandi'],
                'email' => ['email', 'surel'],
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

            // Jika ada kolom yang mengandung 'kelamin' atau 'gender' tapi belum masuk ke columnMap
            if (!isset($columnMap['gender'])) {
                foreach ($headers as $normHead => $colLetter) {
                    if (str_contains($normHead, 'kelamin') || str_contains($normHead, 'gender') || $normHead === 'jk' || str_starts_with($normHead, 'jk')) {
                        $columnMap['gender'] = $colLetter;
                        break;
                    }
                }
            }

            if (!isset($columnMap['nis']) || !isset($columnMap['nama'])) {
                throw new HttpException(422, 'Kolom wajib tidak ditemukan. Pastikan file memuat kolom: NIS dan Nama.');
            }

            if (!isset($columnMap['kelas']) && $targetClassName === null) {
                throw new HttpException(422, 'Kolom Kelas tidak ditemukan. Tambahkan kolom Kelas atau pilih kelas tujuan.');
            }
        } else {
            if ($targetClassName === null) {
                throw new HttpException(422, 'Kolom wajib tidak ditemukan. Pastikan file memuat header NIS, Nama, dan Kelas, atau pilih kelas tujuan.');
            }
            $columnMap = ['nis' => 'A', 'nama' => 'B'];
        }

        if (count($rawRows) < 1) {
            throw new HttpException(422, 'File tidak memiliki baris data.');
        }

        // Cache existing students & users to detect conflicts
        $existingNis = $this->db->query("SELECT student_number FROM students")->fetchAll(PDO::FETCH_COLUMN);
        $existingNisMap = array_fill_keys(array_map('strval', $existingNis), true);

        $existingNisn = $this->db->query("SELECT nisn FROM students WHERE nisn IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
        $existingNisnMap = array_fill_keys(array_map('strval', $existingNisn), true);

        $existingUsers = $this->db->query("SELECT username FROM users")->fetchAll(PDO::FETCH_COLUMN);
        $existingUsersMap = array_fill_keys(array_map('strval', $existingUsers), true);

        $seenNis = [];
        $seenNisn = [];
        $seenUsernames = [];

        $validRows = [];
        $invalidRows = [];

        foreach ($rawRows as $rowIndex => $row) {
            $rowNum = (int)$rowIndex;
            $nis = trim((string)($row[$columnMap['nis']] ?? ''));
            $nama = trim((string)($row[$columnMap['nama']] ?? ''));
            $kelasName = isset($columnMap['kelas'])
                ? trim((string)($row[$columnMap['kelas']] ?? ''))
                : '';
            if ($kelasName === '' && $targetClassName !== null) {
                $kelasName = (string)$targetClassName;
            }

            if ($nis === '' && $nama === '') {
                continue; // Skip empty row
            }

            $nisn = isset($columnMap['nisn']) ? trim((string)($row[$columnMap['nisn']] ?? '')) : '';
            $genderRaw = isset($columnMap['gender']) ? strtoupper(trim((string)($row[$columnMap['gender']] ?? ''))) : '';
            if (in_array($genderRaw, ['P', 'PEREMPUAN', 'PR', 'WANITA', 'F', 'FEMALE'], true)
                || str_starts_with($genderRaw, 'P')
                || str_starts_with($genderRaw, 'WAN')
                || str_starts_with($genderRaw, 'FEM')) {
                $gender = 'F';
            } elseif (in_array($genderRaw, ['L', 'LAKI', 'LAKI-LAKI', 'LK', 'PRIA', 'M', 'MALE'], true)
                || str_starts_with($genderRaw, 'L')
                || str_starts_with($genderRaw, 'PRIA')
                || str_starts_with($genderRaw, 'MAL')) {
                $gender = 'M';
            } else {
                // Fallback default bila kosong atau tidak terisi
                $gender = 'M';
            }

            $username = isset($columnMap['username']) && trim((string)$row[$columnMap['username']]) !== ''
                ? trim((string)$row[$columnMap['username']])
                : $nis;

            $providedPassword = isset($columnMap['password'])
                ? (string)($row[$columnMap['password']] ?? '')
                : '';
            $passwordGenerated = trim($providedPassword) === '';
            $password = $passwordGenerated ? Password::temporary() : $providedPassword;

            $email = isset($columnMap['email']) ? trim((string)($row[$columnMap['email']] ?? '')) : '';

            $rowErrors = [];

            if (!$passwordGenerated && mb_strlen($password) < 6) {
                $rowErrors[] = 'Password minimal 6 karakter atau kosongkan agar dibuat otomatis';
            }

            if ($nis === '') {
                $rowErrors[] = 'NIS kosong';
            }
            if ($nama === '') {
                $rowErrors[] = 'Nama kosong';
            }

            $classUpper = strtoupper($kelasName);
            $rowClassId = $classes[$classUpper] ?? null;

            if ($rowClassId === null) {
                $rowErrors[] = $kelasName === ''
                    ? 'Kelas kosong'
                    : "Kelas '{$kelasName}' tidak ditemukan di sistem";
            }

            // Check duplicate in file
            if (isset($seenNis[$nis])) {
                $rowErrors[] = "NIS '{$nis}' duplikat di dalam file Excel";
            } else {
                $seenNis[$nis] = true;
            }

            if ($nisn !== '') {
                if (isset($seenNisn[$nisn])) {
                    $rowErrors[] = "NISN '{$nisn}' duplikat di dalam file Excel";
                } else {
                    $seenNisn[$nisn] = true;
                }
            }

            if (isset($seenUsernames[$username])) {
                $rowErrors[] = "Username '{$username}' duplikat di dalam file Excel";
            } else {
                $seenUsernames[$username] = true;
            }

            // Check duplicate in database
            $isExistingStudent = isset($existingNisMap[$nis]);
            $isExistingUsername = isset($existingUsersMap[$username]);
            $isExistingNisn = $nisn !== '' && isset($existingNisnMap[$nisn]);

            $rowData = [
                'row_number' => $rowNum,
                'nis' => $nis,
                'nisn' => $nisn ?: null,
                'nama' => $nama,
                'kelas_name' => $kelasName,
                'class_id' => $rowClassId,
                'gender' => $gender,
                'username' => $username,
                'password' => $password,
                'password_generated' => $passwordGenerated,
                'email' => $email ?: null,
                'is_existing' => $isExistingStudent || $isExistingUsername,
                'existing_notes' => ($isExistingStudent ? 'NIS sudah terdaftar. ' : '') . ($isExistingUsername ? 'Username sudah digunakan. ' : ''),
            ];

            if (!empty($rowErrors)) {
                $rowData['errors'] = implode('; ', $rowErrors);
                $invalidRows[] = $rowData;
            } else {
                $validRows[] = $rowData;
            }
        }

        $batchId = bin2hex(random_bytes(16));
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $_SESSION['import_student_batches'][$batchId] = [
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

        $batch = $_SESSION['import_student_batches'][$batchId] ?? null;
        if (!$batch || empty($batch['valid_rows'])) {
            throw new HttpException(422, 'Sesi import tidak valid atau telah kedaluwarsa. Silakan upload kembali file Excel Anda.');
        }

        $rows = $batch['valid_rows'];
        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $credentials = [];

        Database::transaction(function (PDO $pdo) use ($rows, $strategy, &$imported, &$updated, &$skipped, &$credentials) {
            $stmtFindStudent = $pdo->prepare("SELECT s.id, s.user_id FROM students s WHERE s.student_number = ? LIMIT 1");
            $stmtFindUser = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");

            $stmtInsertUser = $pdo->prepare("INSERT INTO users (username, email, password_hash, password_recovery, full_name, role, is_active)
                VALUES (?, ?, ?, ?, ?, 'student', 1)");

            $stmtInsertStudent = $pdo->prepare("INSERT INTO students (user_id, class_id, student_number, nisn, gender)
                VALUES (?, ?, ?, ?, ?)");

            $stmtUpdateUser = $pdo->prepare("UPDATE users SET full_name = ?, email = COALESCE(?, email) WHERE id = ?");
            $stmtUpdatePassword = $pdo->prepare("UPDATE users SET password_hash = ?, password_recovery = ? WHERE id = ?");
            $stmtUpdateStudent = $pdo->prepare("UPDATE students SET class_id = ?, nisn = COALESCE(?, nisn), gender = ? WHERE id = ?");

            foreach ($rows as $r) {
                $stmtFindStudent->execute([$r['nis']]);
                $existingStudent = $stmtFindStudent->fetch(PDO::FETCH_ASSOC);

                if ($existingStudent) {
                    if ($strategy === 'skip') {
                        $skipped++;
                        continue;
                    }

                    if ($strategy === 'update') {
                        $stmtUpdateUser->execute([$r['nama'], $r['email'], $existingStudent['user_id']]);
                        if (empty($r['password_generated'])) {
                            $stmtUpdatePassword->execute([
                                password_hash((string)$r['password'], PASSWORD_DEFAULT),
                                Crypto::encrypt((string)$r['password']),
                                $existingStudent['user_id'],
                            ]);
                        }
                        $stmtUpdateStudent->execute([$r['class_id'], $r['nisn'], $r['gender'], $existingStudent['id']]);
                        $updated++;
                        continue;
                    }
                }

                $stmtFindUser->execute([$r['username']]);
                $existingUserId = $stmtFindUser->fetchColumn();

                if ($existingUserId) {
                    // Username sudah dipakai akun lain yang bukan siswa dengan NIS
                    // ini. Jangan menimpa akun yang tidak jelas: lewati baris.
                    $skipped++;
                    continue;
                }

                $passwordHash = password_hash($r['password'], PASSWORD_DEFAULT);
                $stmtInsertUser->execute([
                    $r['username'],
                    $r['email'],
                    $passwordHash,
                    Crypto::encrypt((string)$r['password']),
                    $r['nama'],
                ]);
                $userId = (int)$pdo->lastInsertId();

                $stmtInsertStudent->execute([$userId, $r['class_id'], $r['nis'], $r['nisn'], $r['gender']]);
                $imported++;

                $credentials[] = [
                    'nis' => (string)$r['nis'],
                    'nisn' => (string)($r['nisn'] ?? ''),
                    'nama' => (string)$r['nama'],
                    'kelas' => (string)$r['kelas_name'],
                    'username' => (string)$r['username'],
                    'password' => (string)$r['password'],
                    'source' => !empty($r['password_generated']) ? 'generated' : 'file',
                ];
            }
        });

        unset($_SESSION['import_student_batches'][$batchId]);
        $this->storeCredentials($credentials);

        $this->audit->log('import_students', 'students', null, [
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

    /**
     * Password awal hanya disimpan di sesi admin, tidak pernah di database
     * dalam bentuk teks biasa. Kedaluwarsa satu jam agar tidak menumpuk.
     *
     * @param list<array<string, string>> $rows
     */
    private function storeCredentials(array $rows): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }

        if ($rows === []) {
            unset($_SESSION['import_student_credentials']);
            return;
        }

        $_SESSION['import_student_credentials'] = [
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

        $batch = $_SESSION['import_student_credentials'] ?? null;
        if (!is_array($batch) || empty($batch['rows']) || !is_array($batch['rows'])) {
            return [];
        }

        if (time() - (int)($batch['created_at'] ?? 0) > 3600) {
            unset($_SESSION['import_student_credentials']);
            return [];
        }

        return array_values($batch['rows']);
    }

    public function clearCredentials(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        unset($_SESSION['import_student_credentials']);
    }

    /**
     * Berkas Excel berisi kredensial awal. Sengaja tidak disimpan ke disk;
     * hanya dikirim langsung ke admin yang sedang login.
     *
     * @param list<array<string, string>> $rows
     */
    public function generateCredentialsFile(array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Password Awal');

        $headers = ['No', 'NIS', 'NISN', 'Nama Lengkap', 'Kelas', 'Username', 'Password', 'Sumber'];
        $sheet->fromArray($headers, null, 'A1');

        $lastCol = 'H';
        $sheet->getStyle('A1:' . $lastCol . '1')->getFont()->setBold(true);
        $sheet->getStyle('A1:' . $lastCol . '1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE8F5EE');

        $rowNo = 2;
        foreach (array_values($rows) as $index => $row) {
            $sheet->fromArray([
                $index + 1,
                (string)($row['nis'] ?? ''),
                (string)($row['nisn'] ?? ''),
                (string)($row['nama'] ?? ''),
                (string)($row['kelas'] ?? ''),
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
            ['PASSWORD AWAL SISWA'],
            ['1. Bagikan password hanya kepada siswa yang bersangkutan.'],
            ['2. File ini tidak disimpan di server; unduh dan simpan di tempat aman.'],
            ['3. Setelah sesi admin ditutup atau kedaluwarsa (1 jam), password tidak dapat ditampilkan lagi.'],
            ['4. Untuk mengganti password, gunakan tombol Reset Password pada Data Siswa.'],
            ['5. Mintalah siswa segera mengganti password setelah login pertama.'],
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
        $sheet->setTitle('Data Siswa');

        $headers = [
            'A1' => 'NIS',
            'B1' => 'NISN',
            'C1' => 'Nama Lengkap',
            'D1' => 'Kelas',
            'E1' => 'Jenis Kelamin (L/P)',
            'F1' => 'Username',
            'G1' => 'Password',
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
            $sheet->getStyle($cell)->getFont()->setBold(true);
            $sheet->getStyle($cell)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFE8F5EE');
        }

        // Contoh baris
        $sheet->setCellValue('A2', '20261001');
        $sheet->setCellValue('B2', '0081234567');
        $sheet->setCellValue('C2', 'Muhammad Zaidan');
        $sheet->setCellValue('D2', 'XII-UMUM-1');
        $sheet->setCellValue('E2', 'L');
        $sheet->setCellValue('F2', 'zaidan');
        $sheet->setCellValue('G2', 'Zaidan#2026');

        $sheet->setCellValue('A3', '20261002');
        $sheet->setCellValue('B3', '0081234568');
        $sheet->setCellValue('C3', 'Aisyah Humaira');
        $sheet->setCellValue('D3', 'XII-UMUM-1');
        $sheet->setCellValue('E3', 'P');
        $sheet->setCellValue('F3', 'aisyah');
        $sheet->setCellValue('G3', 'Aisyah#2026');

        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->freezePane('A2');

        $guide = $spreadsheet->createSheet();
        $guide->setTitle('Petunjuk');
        $guide->fromArray([
            ['PETUNJUK IMPORT DATA SISWA'],
            ['1. Isi data mulai baris 2. Jangan mengubah nama kolom pada baris 1.'],
            ['2. NIS dan Nama Lengkap wajib diisi; NIS harus unik.'],
            ['3. Kolom Kelas wajib diisi sesuai nama kelas yang ada di aplikasi, kecuali memilih kelas tujuan saat import.'],
            ['4. Jenis Kelamin diisi L (laki-laki) atau P (perempuan). Kosong berarti L.'],
            ['5. Username opsional; jika kosong dipakai NIS. Password opsional; jika kosong sistem membuat password acak dan menampilkannya sekali setelah import.'],
            ['6. Password yang diisi minimal 6 karakter dan sepenuhnya dikendalikan admin.'],
            ['7. Periksa pratinjau sebelum menyimpan; baris bermasalah tidak akan diimpor.'],
        ]);
        $guide->getStyle('A1')->getFont()->setBold(true);
        $guide->getColumnDimension('A')->setWidth(100);

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        return ob_get_clean() ?: '';
    }
}

