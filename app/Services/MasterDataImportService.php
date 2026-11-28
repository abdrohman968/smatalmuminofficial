<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use App\Core\HttpException;
use App\Core\Settings;
use App\Core\Database;
use App\Core\SubjectGroup;

/**
 * Import massal data master (Jurusan, Kelas, Mata Pelajaran) dari file Excel.
 * Pola sama dengan import siswa/guru: preview validasi dulu, lalu commit.
 */
final class MasterDataImportService
{
    public function __construct(private PDO $db, private AuditService $audit) {}

    // =====================================================================
    // Jurusan
    // =====================================================================

    public function previewMajors(array $file): array
    {
        [$headers, $rows] = $this->readRows($file, 'jurusan');
        $map = $this->mapColumns($headers, [
            'code' => ['kode', 'kodejurusan', 'code', 'singkatan'],
            'name' => ['nama', 'namajurusan', 'jurusan', 'programkeahlian', 'name'],
            'status' => ['status', 'statusaktif', 'isactive', 'aktif'],
        ]);

        if (!isset($map['name'])) {
            throw new HttpException(422, 'Kolom wajib tidak ditemukan. Pastikan file memuat kolom: Nama Jurusan.');
        }

        $existingCodes = $this->db->query('SELECT code FROM majors')->fetchAll(PDO::FETCH_COLUMN);
        $existingCodeMap = array_fill_keys(array_map('strtoupper', $existingCodes), true);

        $existingNames = $this->db->query('SELECT name FROM majors')->fetchAll(PDO::FETCH_COLUMN);
        $existingNameMap = array_fill_keys(array_map('strtoupper', $existingNames), true);

        $validRows = [];
        $invalidRows = [];
        $seenCodes = [];
        $seenNames = [];
        $rowNumber = 1;

        foreach ($rows as $row) {
            $rowNumber++;
            $codeRaw = strtoupper($this->value($row, $map, 'code'));
            $name = $this->value($row, $map, 'name');
            $status = $this->parseStatus($this->value($row, $map, 'status'));

            if ($codeRaw === '' && $name === '') {
                continue;
            }

            $errors = [];
            if ($name === '') {
                $errors[] = 'Nama jurusan kosong';
            } elseif (mb_strlen($name) > 120) {
                $errors[] = 'Nama jurusan maksimal 120 karakter';
            }

            if ($codeRaw !== '' && mb_strlen($codeRaw) > 20) {
                $errors[] = 'Kode jurusan maksimal 20 karakter';
            }

            $code = $codeRaw !== ''
                ? $codeRaw
                : $this->makeCode($name, 'majors', 'JRS', 16, $seenCodes);

            if ($code !== '' && isset($seenCodes[$code])) {
                $errors[] = "Kode '{$code}' duplikat di dalam file Excel";
            } else {
                $seenCodes[$code] = true;
            }

            $nameUpper = strtoupper($name);
            if ($name !== '') {
                if (isset($seenNames[$nameUpper])) {
                    $errors[] = "Nama '{$name}' duplikat di dalam file Excel";
                } else {
                    $seenNames[$nameUpper] = true;
                }
            }

            $isExistingCode = $code !== '' && isset($existingCodeMap[$code]);
            $isExistingName = $name !== '' && isset($existingNameMap[$nameUpper]);

            $rowData = [
                'row_number' => $rowNumber,
                'code' => $code,
                'name' => $name,
                'is_active' => $status,
                'is_existing' => $isExistingCode,
                'existing_notes' => ($isExistingCode ? 'Kode sudah terdaftar. ' : '')
                    . ($isExistingName ? 'Nama sudah terdaftar. ' : ''),
            ];

            if (!empty($errors)) {
                $rowData['errors'] = implode('; ', $errors);
                $invalidRows[] = $rowData;
            } else {
                $validRows[] = $rowData;
            }
        }

        return $this->finishPreview('majors', $validRows, $invalidRows);
    }

    public function commitMajors(string $batchId, string $strategy = 'skip'): array
    {
        $rows = $this->loadBatch('majors', $batchId);
        $imported = 0;
        $updated = 0;
        $skipped = 0;

        Database::transaction(function (PDO $pdo) use ($rows, $strategy, &$imported, &$updated, &$skipped) {
            $find = $pdo->prepare('SELECT id FROM majors WHERE code = ? LIMIT 1');
            $insert = $pdo->prepare('INSERT INTO majors (code, name, is_active) VALUES (?, ?, ?)');
            $update = $pdo->prepare('UPDATE majors SET name = ?, is_active = ? WHERE id = ?');

            foreach ($rows as $r) {
                $find->execute([$r['code']]);
                $existingId = $find->fetchColumn();

                if ($existingId) {
                    if ($strategy === 'skip') {
                        $skipped++;
                        continue;
                    }
                    if ($strategy === 'update') {
                        $update->execute([$r['name'], $r['is_active'], $existingId]);
                        $updated++;
                        continue;
                    }
                }

                $insert->execute([$r['code'], $r['name'], $r['is_active']]);
                $imported++;
            }
        });

        $this->finishCommit('majors', $batchId, $imported, $updated, $skipped, $strategy);

        return ['imported' => $imported, 'updated' => $updated, 'skipped' => $skipped];
    }

    public function templateMajors(): string
    {
        return $this->template('Data Jurusan', ['Kode', 'Nama Jurusan', 'Status'], [
            ['TKR', 'Teknik Kendaraan Ringan', 'Aktif'],
            ['AKL', 'Akuntansi dan Keuangan Lembaga', 'Aktif'],
        ], [
            ['PETUNJUK IMPORT DATA JURUSAN'],
            ['1. Isi data mulai baris 2. Jangan mengubah nama kolom pada baris 1.'],
            ['2. Nama Jurusan wajib diisi dan tidak boleh sama dengan jurusan yang sudah ada.'],
            ['3. Kode opsional; jika kosong dibuat otomatis dari nama jurusan.'],
            ['4. Status diisi "Aktif" atau "Nonaktif". Kosong berarti Aktif.'],
            ['5. Periksa pratinjau sebelum menyimpan; baris bermasalah tidak akan diimpor.'],
        ]);
    }

    // =====================================================================
    // Kelas
    // =====================================================================

    public function previewClasses(array $file): array
    {
        [$headers, $rows] = $this->readRows($file, 'kelas');
        $map = $this->mapColumns($headers, [
            'name' => ['nama', 'namakelas', 'kelas', 'class', 'classname', 'rombel'],
            'major' => ['jurusan', 'programkeahlian', 'major', 'kodejurusan'],
            'year' => ['tahunajaran', 'tahun', 'academicyear', 'year'],
            'status' => ['status', 'statusaktif', 'isactive', 'aktif'],
        ]);

        if (!isset($map['name'])) {
            throw new HttpException(422, 'Kolom wajib tidak ditemukan. Pastikan file memuat kolom: Nama Kelas dan Jurusan.');
        }

        $majors = [];
        foreach ($this->db->query('SELECT id, code, name FROM majors') as $m) {
            $majors[strtoupper(trim((string)$m['name']))] = (int)$m['id'];
            $majors[strtoupper(trim((string)$m['code']))] = (int)$m['id'];
        }

        $activeYear = (string)Settings::get('academic_year_active', date('Y') . '/' . ((int)date('Y') + 1));

        $existing = [];
        foreach ($this->db->query('SELECT id, name, academic_year FROM classes') as $c) {
            $existing[strtoupper($c['name']) . '|' . $c['academic_year']] = (int)$c['id'];
        }

        $validRows = [];
        $invalidRows = [];
        $seen = [];
        $rowNumber = 1;

        foreach ($rows as $row) {
            $rowNumber++;
            $name = $this->value($row, $map, 'name');
            $majorRaw = $this->value($row, $map, 'major');
            $year = $this->value($row, $map, 'year') ?: $activeYear;
            $status = $this->parseStatus($this->value($row, $map, 'status'));

            if ($name === '' && $majorRaw === '') {
                continue;
            }

            $errors = [];
            if ($name === '') {
                $errors[] = 'Nama kelas kosong';
            } elseif (mb_strlen($name) > 80) {
                $errors[] = 'Nama kelas maksimal 80 karakter';
            }

            $majorId = null;
            if ($majorRaw === '') {
                $errors[] = 'Jurusan wajib diisi';
            } else {
                $majorId = $majors[strtoupper(trim($majorRaw))] ?? null;
                if ($majorId === null) {
                    $errors[] = "Jurusan '{$majorRaw}' tidak ditemukan";
                }
            }

            if ($year === '' || mb_strlen($year) > 20) {
                $errors[] = 'Tahun ajaran tidak valid';
            }

            $key = strtoupper($name) . '|' . $year;
            if ($name !== '') {
                if (isset($seen[$key])) {
                    $errors[] = "Kelas '{$name}' tahun ajaran '{$year}' duplikat di dalam file Excel";
                } else {
                    $seen[$key] = true;
                }
            }

            $isExisting = isset($existing[$key]);

            $rowData = [
                'row_number' => $rowNumber,
                'name' => $name,
                'major_name' => $majorRaw,
                'major_id' => $majorId,
                'academic_year' => $year,
                'grade_level' => $this->deriveGrade($name),
                'is_active' => $status,
                'is_existing' => $isExisting,
                'existing_notes' => $isExisting ? 'Kelas untuk tahun ajaran ini sudah terdaftar. ' : '',
            ];

            if (!empty($errors)) {
                $rowData['errors'] = implode('; ', $errors);
                $invalidRows[] = $rowData;
            } else {
                $validRows[] = $rowData;
            }
        }

        return $this->finishPreview('classes', $validRows, $invalidRows);
    }

    public function commitClasses(string $batchId, string $strategy = 'skip'): array
    {
        $rows = $this->loadBatch('classes', $batchId);
        $imported = 0;
        $updated = 0;
        $skipped = 0;

        Database::transaction(function (PDO $pdo) use ($rows, $strategy, &$imported, &$updated, &$skipped) {
            $find = $pdo->prepare('SELECT id FROM classes WHERE name = ? AND academic_year = ? LIMIT 1');
            $insert = $pdo->prepare('INSERT INTO classes (major_id, name, academic_year, grade_level, is_active) VALUES (?, ?, ?, ?, ?)');
            $update = $pdo->prepare('UPDATE classes SET major_id = ?, grade_level = ?, is_active = ? WHERE id = ?');

            foreach ($rows as $r) {
                $find->execute([$r['name'], $r['academic_year']]);
                $existingId = $find->fetchColumn();

                if ($existingId) {
                    if ($strategy === 'skip') {
                        $skipped++;
                        continue;
                    }
                    if ($strategy === 'update') {
                        $update->execute([$r['major_id'], $r['grade_level'], $r['is_active'], $existingId]);
                        $updated++;
                        continue;
                    }
                }

                $insert->execute([
                    $r['major_id'],
                    $r['name'],
                    $r['academic_year'],
                    $r['grade_level'],
                    $r['is_active'],
                ]);
                $imported++;
            }
        });

        $this->finishCommit('classes', $batchId, $imported, $updated, $skipped, $strategy);

        return ['imported' => $imported, 'updated' => $updated, 'skipped' => $skipped];
    }

    public function templateClasses(): string
    {
        $activeYear = (string)Settings::get('academic_year_active', date('Y') . '/' . ((int)date('Y') + 1));

        return $this->template('Data Kelas', ['Nama Kelas', 'Jurusan', 'Tahun Ajaran', 'Status'], [
            ['X TKJ 1', 'Teknik Komputer dan Jaringan', $activeYear, 'Aktif'],
            ['XI AKL 2', 'Akuntansi dan Keuangan Lembaga', $activeYear, 'Aktif'],
        ], [
            ['PETUNJUK IMPORT DATA KELAS'],
            ['1. Isi data mulai baris 2. Jangan mengubah nama kolom pada baris 1.'],
            ['2. Nama Kelas dan Jurusan wajib diisi. Jurusan harus sudah ada di menu Jurusan.'],
            ['3. Tahun Ajaran opsional; jika kosong memakai tahun ajaran aktif di pengaturan.'],
            ['4. Nama kelas + tahun ajaran harus unik.'],
            ['5. Status diisi "Aktif" atau "Nonaktif". Kosong berarti Aktif.'],
            ['6. Periksa pratinjau sebelum menyimpan; baris bermasalah tidak akan diimpor.'],
        ]);
    }

    // =====================================================================
    // Mata Pelajaran
    // =====================================================================

    public function previewSubjects(array $file): array
    {
        [$headers, $rows] = $this->readRows($file, 'mata pelajaran');
        $map = $this->mapColumns($headers, [
            'code' => ['kode', 'kodemapel', 'code', 'singkatan'],
            'name' => ['nama', 'namamapel', 'namamatapelajaran', 'matapelajaran', 'mapel', 'name'],
            'major' => ['jurusan', 'programkeahlian', 'major', 'kodejurusan'],
            'class' => ['kelas', 'class', 'rombel', 'namakelas'],
            'group' => ['grup', 'group', 'kurikulum', 'curriculum', 'kelompok', 'grupmapel'],
            'status' => ['status', 'statusaktif', 'isactive', 'aktif'],
        ]);

        if (!isset($map['name'])) {
            throw new HttpException(422, 'Kolom wajib tidak ditemukan. Pastikan file memuat kolom: Nama Mata Pelajaran.');
        }

        $majors = [];
        foreach ($this->db->query('SELECT id, code, name FROM majors') as $m) {
            $majors[strtoupper(trim((string)$m['name']))] = (int)$m['id'];
            $majors[strtoupper(trim((string)$m['code']))] = (int)$m['id'];
        }

        $activeYear = (string)Settings::get('academic_year_active', date('Y') . '/' . ((int)date('Y') + 1));
        $classes = [];
        foreach ($this->db->query('SELECT id, name, academic_year FROM classes') as $c) {
            $classes[strtoupper(trim((string)$c['name']))][] = [
                'id' => (int)$c['id'],
                'academic_year' => (string)$c['academic_year'],
            ];
        }

        $existingCodes = $this->db->query('SELECT code FROM subjects')->fetchAll(PDO::FETCH_COLUMN);
        $existingCodeMap = array_fill_keys(array_map('strtoupper', $existingCodes), true);

        $validRows = [];
        $invalidRows = [];
        $seenCodes = [];
        $seenNames = [];
        $rowNumber = 1;

        foreach ($rows as $row) {
            $rowNumber++;
            $codeRaw = strtoupper($this->value($row, $map, 'code'));
            $name = $this->value($row, $map, 'name');
            $majorRaw = $this->value($row, $map, 'major');
            $classRaw = $this->value($row, $map, 'class');
            $groupRaw = $this->value($row, $map, 'group');
            $group = SubjectGroup::parse($groupRaw);
            $status = $this->parseStatus($this->value($row, $map, 'status'));

            if ($codeRaw === '' && $name === '') {
                continue;
            }

            $errors = [];
            if ($name === '') {
                $errors[] = 'Nama mata pelajaran kosong';
            } elseif (mb_strlen($name) > 120) {
                $errors[] = 'Nama mata pelajaran maksimal 120 karakter';
            }

            if ($codeRaw !== '' && mb_strlen($codeRaw) > 30) {
                $errors[] = 'Kode mata pelajaran maksimal 30 karakter';
            }
            if ($group === null) {
                $errors[] = "Grup '{$groupRaw}' tidak dikenal. Isi Dinas/Umum atau Pesantren";
            }

            $code = $codeRaw !== ''
                ? $codeRaw
                : $this->makeCode($name, 'subjects', 'MPL', 24, $seenCodes);

            if ($code !== '' && isset($seenCodes[$code])) {
                $errors[] = "Kode '{$code}' duplikat di dalam file Excel";
            } else {
                $seenCodes[$code] = true;
            }

            $nameUpper = strtoupper($name);
            $nameGroupKey = SubjectGroup::normalize($group) . '|' . $nameUpper;
            if ($name !== '') {
                if (isset($seenNames[$nameGroupKey])) {
                    $errors[] = "Nama '{$name}' duplikat di grup '{$groupRaw}' di dalam file Excel";
                } else {
                    $seenNames[$nameGroupKey] = true;
                }
            }

            $majorId = null;
            if ($majorRaw !== '') {
                $majorId = $majors[strtoupper(trim($majorRaw))] ?? null;
                if ($majorId === null) {
                    $errors[] = "Jurusan '{$majorRaw}' tidak ditemukan";
                }
            }

            $classId = null;
            if ($classRaw !== '') {
                $matches = $classes[strtoupper(trim($classRaw))] ?? [];
                if (count($matches) === 0) {
                    $errors[] = "Kelas '{$classRaw}' tidak ditemukan";
                } elseif (count($matches) === 1) {
                    $classId = $matches[0]['id'];
                } else {
                    foreach ($matches as $match) {
                        if ($match['academic_year'] === $activeYear) {
                            $classId = $match['id'];
                            break;
                        }
                    }
                    if ($classId === null) {
                        $errors[] = "Kelas '{$classRaw}' ada di beberapa tahun ajaran; gunakan kelas pada tahun ajaran aktif";
                    }
                }
            }

            $isExisting = $code !== '' && isset($existingCodeMap[$code]);

            $rowData = [
                'row_number' => $rowNumber,
                'code' => $code,
                'name' => $name,
                'curriculum_group' => SubjectGroup::normalize($group),
                'group_label' => $groupRaw !== '' && $group !== null
                    ? SubjectGroup::label($group)
                    : ($groupRaw !== '' ? $groupRaw : SubjectGroup::label(null)),
                'group_raw' => $groupRaw,
                'major_name' => $majorRaw,
                'major_id' => $majorId,
                'class_name' => $classRaw,
                'class_id' => $classId,
                'is_active' => $status,
                'is_existing' => $isExisting,
                'existing_notes' => $isExisting ? 'Kode sudah terdaftar. ' : '',
            ];

            if (!empty($errors)) {
                $rowData['errors'] = implode('; ', $errors);
                $invalidRows[] = $rowData;
            } else {
                $validRows[] = $rowData;
            }
        }

        return $this->finishPreview('subjects', $validRows, $invalidRows);
    }

    public function commitSubjects(string $batchId, string $strategy = 'skip'): array
    {
        $rows = $this->loadBatch('subjects', $batchId);
        $imported = 0;
        $updated = 0;
        $skipped = 0;

        Database::transaction(function (PDO $pdo) use ($rows, $strategy, &$imported, &$updated, &$skipped) {
            $find = $pdo->prepare('SELECT id FROM subjects WHERE code = ? LIMIT 1');
            $insert = $pdo->prepare('INSERT INTO subjects (code, name, curriculum_group, major_id, class_id, is_active) VALUES (?, ?, ?, ?, ?, ?)');
            $update = $pdo->prepare('UPDATE subjects SET name = ?, curriculum_group = ?, major_id = ?, class_id = ?, is_active = ? WHERE id = ?');

            foreach ($rows as $r) {
                $find->execute([$r['code']]);
                $existingId = $find->fetchColumn();

                if ($existingId) {
                    if ($strategy === 'skip') {
                        $skipped++;
                        continue;
                    }
                    if ($strategy === 'update') {
                        $update->execute([
                            $r['name'],
                            $r['curriculum_group'],
                            $r['major_id'],
                            $r['class_id'],
                            $r['is_active'],
                            $existingId,
                        ]);
                        $updated++;
                        continue;
                    }
                }

                $insert->execute([
                    $r['code'],
                    $r['name'],
                    $r['curriculum_group'],
                    $r['major_id'],
                    $r['class_id'],
                    $r['is_active'],
                ]);
                $imported++;
            }
        });

        $this->finishCommit('subjects', $batchId, $imported, $updated, $skipped, $strategy);

        return ['imported' => $imported, 'updated' => $updated, 'skipped' => $skipped];
    }

    public function templateSubjects(): string
    {
        return $this->template('Data Mata Pelajaran', ['Kode', 'Nama Mata Pelajaran', 'Grup', 'Jurusan', 'Kelas', 'Status'], [
            ['MTK', 'Matematika', 'Dinas/Umum', '', '', 'Aktif'],
            ['MTK-PES', 'Matematika Pesantren', 'Pesantren', '', '', 'Aktif'],
        ], [
            ['PETUNJUK IMPORT DATA MATA PELAJARAN'],
            ['1. Isi data mulai baris 2. Jangan mengubah nama kolom pada baris 1.'],
            ['2. Nama Mata Pelajaran wajib diisi.'],
            ['3. Kode opsional; jika kosong dibuat otomatis dari nama mata pelajaran.'],
            ['4. Grup wajib diisi: Dinas/Umum atau Pesantren. Kosong berarti Dinas/Umum.'],
            ['5. Kode harus unik. Mapel dengan nama sama di grup berbeda harus memakai kode berbeda.'],
            ['6. Jurusan dan Kelas opsional; jika diisi harus sudah ada di menu masing-masing.'],
            ['7. Jika nama kelas dipakai di beberapa tahun ajaran, kelas pada tahun ajaran aktif yang dipilih.'],
            ['8. Status diisi "Aktif" atau "Nonaktif". Kosong berarti Aktif.'],
            ['9. Periksa pratinjau sebelum menyimpan; baris bermasalah tidak akan diimpor.'],
        ]);
    }

    // =====================================================================
    // Shared helpers
    // =====================================================================

    /**
     * @return array{0: array<string,string>, 1: array<int,array<string,mixed>>}
     */
    private function readRows(array $file, string $label): array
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
        $rawRows = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);

        if (count($rawRows) < 2) {
            throw new HttpException(422, "File Excel tidak memiliki baris data {$label}.");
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

        return [$headers, $rawRows];
    }

    /**
     * @param array<string,string> $headers
     * @param array<string,array<int,string>> $aliases
     * @return array<string,string>
     */
    private function mapColumns(array $headers, array $aliases): array
    {
        $map = [];
        foreach ($aliases as $field => $list) {
            foreach ($list as $alias) {
                if (isset($headers[$alias])) {
                    $map[$field] = $headers[$alias];
                    break;
                }
            }
        }
        return $map;
    }

    /**
     * @param array<string,mixed> $row
     * @param array<string,string> $map
     */
    private function value(array $row, array $map, string $field): string
    {
        if (!isset($map[$field])) {
            return '';
        }
        return trim((string)($row[$map[$field]] ?? ''));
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

    private function deriveGrade(string $name): int
    {
        $name = trim($name);

        if (preg_match('/^(XII|XI|X)(?![A-Za-z])/i', $name, $m)) {
            return ['X' => 10, 'XI' => 11, 'XII' => 12][strtoupper($m[1])];
        }

        if (preg_match('/^(\d{1,2})(?!\d)/', $name, $m)) {
            $grade = (int)$m[1];
            if ($grade >= 7 && $grade <= 13) {
                return $grade;
            }
        }

        return 10;
    }

    /**
     * @param array<string,bool> $reserved
     */
    private function makeCode(string $name, string $table, string $fallback, int $maxBase, array $reserved): string
    {
        $base = strtoupper(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $name) ?? ''));
        $base = trim($base, '-');
        $base = substr($base, 0, $maxBase);
        if ($base === '') {
            $base = $fallback;
        }

        $code = $base;
        $counter = 1;
        $stmt = $this->db->prepare("SELECT 1 FROM {$table} WHERE code = ? LIMIT 1");

        while (isset($reserved[$code])) {
            $code = substr($base, 0, max(1, $maxBase - 3)) . '-' . (++$counter);
        }
        while (true) {
            $stmt->execute([$code]);
            if (!$stmt->fetchColumn()) {
                break;
            }
            $code = substr($base, 0, max(1, $maxBase - 3)) . '-' . (++$counter);
        }

        return $code;
    }

    private function finishPreview(string $entity, array $validRows, array $invalidRows): array
    {
        if (empty($validRows) && empty($invalidRows)) {
            throw new HttpException(422, 'File tidak memiliki baris data.');
        }

        $batchId = bin2hex(random_bytes(16));
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $_SESSION['import_' . $entity . '_batches'][$batchId] = [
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

    private function loadBatch(string $entity, string $batchId): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }

        $key = 'import_' . $entity . '_batches';
        $batch = $_SESSION[$key][$batchId] ?? null;
        if (!$batch || empty($batch['valid_rows'])) {
            throw new HttpException(422, 'Sesi import tidak valid atau telah kedaluwarsa. Silakan unggah kembali file Excel Anda.');
        }

        return $batch['valid_rows'];
    }

    private function finishCommit(string $entity, string $batchId, int $imported, int $updated, int $skipped, string $strategy): void
    {
        unset($_SESSION['import_' . $entity . '_batches'][$batchId]);

        $this->audit->log('import_' . $entity, $entity, null, [
            'imported' => $imported,
            'updated' => $updated,
            'skipped' => $skipped,
            'strategy' => $strategy,
        ]);
    }

    /**
     * @param array<int,string> $headers
     * @param array<int,array<int,string>> $examples
     * @param array<int,array<int,string>> $guideLines
     */
    private function template(string $sheetTitle, array $headers, array $examples, array $guideLines): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($sheetTitle);

        foreach ($headers as $index => $text) {
            $cell = chr(65 + $index) . '1';
            $sheet->setCellValue($cell, $text);
            $sheet->getStyle($cell)->getFont()->setBold(true);
            $sheet->getStyle($cell)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFE8F5EE');
        }

        $rowIdx = 2;
        foreach ($examples as $example) {
            foreach ($example as $colIdx => $value) {
                $sheet->setCellValue(chr(65 + $colIdx) . $rowIdx, $value);
            }
            $rowIdx++;
        }

        foreach (range('A', chr(64 + count($headers))) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->freezePane('A2');

        $guide = $spreadsheet->createSheet();
        $guide->setTitle('Petunjuk');
        $guide->fromArray($guideLines);
        $guide->getStyle('A1')->getFont()->setBold(true);
        $guide->getColumnDimension('A')->setWidth(105);

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        return ob_get_clean() ?: '';
    }
}
