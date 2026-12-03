<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use App\Core\HttpException;
use App\Core\Database;
use App\Support\QuestionTypes;
use App\Support\SubjectMatcher;
use App\Support\UploadLimits;

final class QuestionImportService
{
    private const BATCH_TTL = 6 * 3600;

    private QuestionImportDuplicateDetector $duplicates;

    public function __construct(private PDO $db, private AuditService $audit)
    {
        $this->duplicates = new QuestionImportDuplicateDetector($db);
    }

    /** Penjelasan spesifik untuk setiap kode error unggah PHP. */
    private function uploadErrorMessage(int $error): string
    {
        $limit = (string)ini_get('upload_max_filesize');
        $postLimit = (string)ini_get('post_max_size');

        return match ($error) {
            UPLOAD_ERR_INI_SIZE => 'File terlalu besar untuk server (batas upload_max_filesize '
                . ($limit !== '' ? $limit : 'belum tersedia') . '). Kecilkan berkas atau minta pengelola menaikkan batas unggah.',
            UPLOAD_ERR_FORM_SIZE => 'File melebihi batas formulir (batas post_max_size '
                . ($postLimit !== '' ? $postLimit : 'belum tersedia') . '). Kecilkan berkas atau bagi menjadi beberapa bagian.',
            UPLOAD_ERR_PARTIAL => 'Unggahan terputus. Periksa koneksi lalu pilih berkas dan unggah kembali.',
            UPLOAD_ERR_NO_FILE => 'Belum ada berkas yang dipilih. Pilih file .xlsx, .xls, atau .csv terlebih dahulu.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'Server belum siap menyimpan unggahan sementara. Coba lagi dan laporkan ke pengelola bila tetap gagal.',
            UPLOAD_ERR_EXTENSION => 'Ekstensi PHP menghentikan unggahan. Coba format/ukuran lain atau laporkan ke pengelola.',
            default => 'Berkas gagal dikirim ke server (kode error ' . $error . '). Pilih kembali berkas dan coba lagi.',
        };
    }

    /**
     * Stage 1: Parse and validate spreadsheet without committing to DB.
     */
    public function preview(array $file, ?int $defaultSubjectId = null, ?int $defaultClassId = null, ?int $userId = null): array
    {
        $this->validateUpload($file);

        return $this->previewValidated($file, $defaultSubjectId, $defaultClassId, $userId);
    }

    /** Baca ulang berkas yang sudah tersimpan di server, misalnya saat retry pratinjau. */
    public function previewStored(string $path, string $name, ?int $defaultSubjectId = null, ?int $defaultClassId = null, ?int $userId = null): array
    {
        $file = [
            'name' => $name,
            'tmp_name' => $path,
            'error' => UPLOAD_ERR_OK,
            'size' => is_file($path) ? (int)filesize($path) : 0,
        ];
        $this->validateUpload($file, false);

        return $this->previewValidated($file, $defaultSubjectId, $defaultClassId, $userId);
    }

    private function validateUpload(array $file, bool $requireUploaded = true): void
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new HttpException(422, $this->uploadErrorMessage((int)($file['error'] ?? UPLOAD_ERR_NO_FILE)));
        }
        if (($file['size'] ?? 0) > UploadLimits::maxBytes()) {
            throw new HttpException(413, 'Ukuran file maksimal ' . UploadLimits::label() . '.');
        }
        $fileName = (string)($file['name'] ?? '');
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            throw new HttpException(422, 'Format file harus berupa .xlsx, .xls, atau .csv.');
        }
        if ($requireUploaded && PHP_SAPI !== 'cli' && !is_uploaded_file((string)$file['tmp_name'])) {
            throw new HttpException(422, 'File tidak valid.');
        }
        if (!is_file((string)($file['tmp_name'] ?? ''))) {
            throw new HttpException(422, 'Berkas unggahan tidak ditemukan di server. Coba unggah kembali.');
        }
    }

    /**
     * @param array<string, mixed> $file
     * @return array<string, mixed>
     */
    private function previewValidated(array $file, ?int $defaultSubjectId, ?int $defaultClassId, ?int $userId = null): array
    {
        $fileName = (string)($file['name'] ?? '');
        $spreadsheet = IOFactory::load($file['tmp_name']);
        $aliases = [
            'subject_code' => ['subjectcode', 'kodemapel', 'kodemp', 'mapel', 'subject'],
            'question_type' => ['questiontype', 'tipesoal', 'jenissoal', 'jenis', 'tipe', 'type'],
            'question_text' => ['questiontext', 'tekssoal', 'soal', 'pertanyaan'],
            'option_a' => ['optiona', 'opsia', 'pilihana', 'jawabana', 'a'],
            'option_b' => ['optionb', 'opsib', 'pilihanb', 'jawabanb', 'b'],
            'option_c' => ['optionc', 'opsic', 'pilihanc', 'jawabanc', 'c'],
            'option_d' => ['optiond', 'opsid', 'pilihand', 'jawaband', 'd'],
            'option_e' => ['optione', 'opsie', 'pilihane', 'jawabane', 'e'],
            'option_f' => ['optionf', 'opsif', 'pilihanf', 'jawabanf', 'f'],
            'option_g' => ['optiong', 'opsig', 'pilihang', 'jawabang', 'g'],
            'option_h' => ['optionh', 'opsih', 'pilihanh', 'jawabanh', 'h'],
            'correct_answer' => ['correctanswer', 'kunci', 'kuncijawaban', 'jawaban', 'jawabanbenar', 'answer', 'key'],
            'explanation' => ['explanation', 'pembahasan', 'keterangan'],
            'topic' => ['topic', 'topik', 'bab', 'materi'],
        ];

        $normalizeHeader = static function (string $value): string {
            // Buang BOM UTF-8 (umum pada CSV) dan pemisah nama kolom.
            $normalized = strtolower(trim($value));
            $normalized = str_replace("\u{FEFF}", '', $normalized);
            return str_replace([' ', '-', '_'], '', $normalized);
        };

        // Cari header soal di semua lembar. File yang disimpan setelah membuka
        // lembar Petunjuk sering mengubah sheet aktif, sehingga pembacaan yang
        // hanya mengandalkan getActiveSheet() salah membaca format.
        $candidate = null;
        foreach ($spreadsheet->getAllSheets() as $sheetIndex => $candidateSheet) {
            $rows = $candidateSheet->toArray(null, true, true, true);
            foreach (array_slice($rows, 0, 15, true) as $rowIndex => $row) {
                $headers = [];
                foreach ($row as $col => $val) {
                    $normalized = $normalizeHeader((string)$val);
                    if ($normalized !== '') {
                        $headers[$normalized] = $col;
                    }
                }

                $hasQuestionText = false;
                foreach ($aliases['question_text'] as $alias) {
                    if (isset($headers[$alias])) {
                        $hasQuestionText = true;
                        break;
                    }
                }
                if (!$hasQuestionText) {
                    continue;
                }

                $recognized = 0;
                foreach ($aliases as $aliasList) {
                    foreach ($aliasList as $alias) {
                        if (isset($headers[$alias])) {
                            $recognized++;
                            break;
                        }
                    }
                }
                $score = $recognized * 100 - $sheetIndex;
                if ($candidate === null || $score > $candidate['score']) {
                    $candidate = [
                        'sheet' => $candidateSheet,
                        'headers' => $headers,
                        'header_row' => (int)$rowIndex,
                        'rows' => $rows,
                        'score' => $score,
                    ];
                }
                break;
            }
        }

        if ($candidate === null) {
            throw new HttpException(422, 'Kolom wajib tidak ditemukan. Pastikan file memuat kolom Teks Soal. Kolom Kode Mapel dan Tipe Soal opsional; keduanya ditebak otomatis.');
        }

        $sheet = $candidate['sheet'];
        $headers = $candidate['headers'];
        $rawRows = [];
        foreach ($candidate['rows'] as $rowIndex => $row) {
            if ((int)$rowIndex <= $candidate['header_row']) {
                continue;
            }
            $rawRows[] = $row;
        }
        if ($rawRows === []) {
            throw new HttpException(422, 'File Excel tidak memiliki baris data soal.');
        }

        $columnMap = [];
        foreach ($aliases as $field => $aliasList) {
            foreach ($aliasList as $alias) {
                if (isset($headers[$alias])) {
                    $columnMap[$field] = $headers[$alias];
                    break;
                }
            }
        }

        if (!isset($columnMap['question_text'])) {
            throw new HttpException(422, 'Kolom wajib tidak ditemukan. Pastikan file memuat kolom Teks Soal. Kolom Kode Mapel dan Tipe Soal opsional; keduanya ditebak otomatis.');
        }

        // Buang baris kosong di bagian akhir lembar agar tidak dilaporkan sebagai baris kosong di tengah data.
        while ($rawRows !== []) {
            $lastRow = end($rawRows);
            $hasAny = false;
            foreach ($columnMap as $col) {
                if (trim((string)($lastRow[$col] ?? '')) !== '') {
                    $hasAny = true;
                    break;
                }
            }
            if ($hasAny) {
                break;
            }
            array_pop($rawRows);
        }
        if ($rawRows === []) {
            throw new HttpException(422, 'File Excel tidak memiliki baris data soal.');
        }

        // Cache active subjects: uppercase code => id & name
        $subStmt = $this->db->query("SELECT id, code, name FROM subjects WHERE is_active = 1");
        $subjects = [];
        $subjectsById = [];
        while ($sub = $subStmt->fetch(PDO::FETCH_ASSOC)) {
            $entry = [
                'id' => (int)$sub['id'],
                'code' => (string)$sub['code'],
                'name' => $sub['name'],
            ];
            $subjects[strtoupper(trim((string)$sub['code']))] = $entry;
            $subjectsById[(int)$sub['id']] = $entry;
        }
        $fileSubject = SubjectMatcher::match($fileName, array_values($subjects));

        $allRows = [];
        $validRows = [];
        $invalidRows = [];
        $blankRowWarnings = [];
        $rowNumber = $candidate['header_row'];

        foreach ($rawRows as $row) {
            $rowNumber++;

            $getValue = function (string $field) use ($columnMap, $row): string {
                if (!isset($columnMap[$field])) {
                    return '';
                }
                // Nilai sel dibaca apa adanya; proteksi formula dilakukan saat ekspor.
                return trim((string)($row[$columnMap[$field]] ?? ''));
            };

            $hasAnyValue = false;
            foreach ($columnMap as $col) {
                if (trim((string)($row[$col] ?? '')) !== '') {
                    $hasAnyValue = true;
                    break;
                }
            }
            if (!$hasAnyValue) {
                $blankRowWarnings[] = "Baris #{$rowNumber} kosong dan dilewati; periksa berkas sumber jika ada soal yang terlewat.";
                continue;
            }

            $subjectCode = strtoupper($getValue('subject_code'));
            $subjectAuto = false;
            $questionTypeRaw = strtolower($getValue('question_type'));
            $questionText = $getValue('question_text');
            $optA = $getValue('option_a');
            $optB = $getValue('option_b');
            $optC = $getValue('option_c');
            $optD = $getValue('option_d');
            $optE = $getValue('option_e');
            $optF = $getValue('option_f');
            $optG = $getValue('option_g');
            $optH = $getValue('option_h');
            $correctRaw = $getValue('correct_answer');
            $correct = strtoupper($correctRaw);
            $explanation = $getValue('explanation');
            $topic = mb_substr($getValue('topic'), 0, 120);

            $errors = [];

            // 1. Validate Subject; kolom kosong ditebak dari nama berkas.
            if ($subjectCode === '') {
                if ($fileSubject !== null) {
                    $chosenSubject = $fileSubject['subject'];
                    $subjectId = (int)$chosenSubject['id'];
                    $subjectCode = strtoupper(trim((string)$chosenSubject['code']));
                    $subjectName = (string)$chosenSubject['name'];
                    $subjectAuto = true;
                } elseif ($defaultSubjectId !== null && isset($subjectsById[$defaultSubjectId])) {
                    $subjectId = $subjectsById[$defaultSubjectId]['id'];
                    $subjectCode = strtoupper(trim($subjectsById[$defaultSubjectId]['code']));
                    $subjectName = $subjectsById[$defaultSubjectId]['name'];
                } else {
                    $errors[] = 'Kode mapel wajib diisi atau dikenali dari nama berkas';
                    $subjectId = null;
                    $subjectName = '-';
                }
            } elseif (!isset($subjects[$subjectCode])) {
                $errors[] = "Mapel '{$subjectCode}' tidak ditemukan atau non-aktif";
                $subjectId = null;
                $subjectName = '-';
            } else {
                $subjectId = $subjects[$subjectCode]['id'];
                $subjectName = $subjects[$subjectCode]['name'];
            }

            // 2. Question type: validasi bila diisi, tebak bila kosong/tidak dikenali.
            $markerType = QuestionTypes::fromMarker($questionText);
            $normalizedType = QuestionTypes::normalize($questionTypeRaw);
            $typeAuto = false;
            if ($markerType !== null) {
                $questionText = QuestionTypes::stripMarker($questionText);
            }

            // 3. Validate Question Text
            if ($questionText === '') {
                $errors[] = 'Teks soal tidak boleh kosong';
            }

            // 4. Validate Options & Correct Answer sesuai tipe soal
            $optionsData = [];
            $correctDisplay = $correct;
            $optionsList = [
                'A' => $optA,
                'B' => $optB,
                'C' => $optC,
                'D' => $optD,
                'E' => $optE,
                'F' => $optF,
                'G' => $optG,
                'H' => $optH,
            ];
            $filledOptions = [];
            foreach ($optionsList as $key => $text) {
                if ($text !== '') {
                    $filledOptions[$key] = $text;
                }
            }

            if ($normalizedType === null) {
                $normalizedType = $markerType ?? $this->detectQuestionType($questionText, $filledOptions, $correctRaw);
                $typeAuto = $normalizedType !== null;
                if ($normalizedType === null) {
                    $errors[] = "Tipe soal tidak ditemukan dan tidak dapat ditebak. Isi kolom Tipe Soal atau gunakan: pg, pg kompleks, benar/salah, menjodohkan, isian singkat, esai.";
                }
            }

            if ($normalizedType === 'single_choice' || $normalizedType === 'multiple_choice') {
                if (count($filledOptions) < 2) {
                    $errors[] = 'Pilihan ganda minimal memiliki 2 opsi (misal A dan B)';
                }

                $correctKeys = [];
                if ($normalizedType === 'multiple_choice') {
                    $correctKeys = preg_split('/[,\s;]+/', $correct, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                    $correctKeys = array_values(array_unique(array_map('strtoupper', $correctKeys)));
                    if ($correctKeys === []) {
                        $errors[] = 'Kunci jawaban belum diisi untuk tipe pilihan ganda kompleks';
                    }
                    foreach ($correctKeys as $key) {
                        if (!isset($filledOptions[$key])) {
                            $errors[] = "Kunci jawaban '{$key}' tidak sesuai dengan opsi yang tersedia (" . implode(', ', array_keys($filledOptions)) . ")";
                        }
                    }
                    $correctDisplay = implode(', ', $correctKeys);
                } else {
                    if ($correct === '') {
                        $errors[] = 'Kunci jawaban belum diisi untuk tipe pilihan ganda';
                    } elseif (!isset($filledOptions[$correct])) {
                        $errors[] = "Kunci jawaban '{$correct}' tidak sesuai dengan opsi yang tersedia (" . implode(', ', array_keys($filledOptions)) . ")";
                    }
                    $correctKeys = [$correct];
                }

                foreach ($filledOptions as $k => $text) {
                    $optionsData[] = [
                        'option_key' => $k,
                        'option_text' => $text,
                        'match_text' => null,
                        'is_correct' => in_array($k, $correctKeys, true) ? 1 : 0,
                    ];
                }
            } elseif ($normalizedType === 'true_false') {
                $tf = strtoupper($correct);
                if (in_array($tf, ['BENAR', 'TRUE', 'B', '1', 'T'], true)) {
                    $correctDisplay = 'BENAR';
                } elseif (in_array($tf, ['SALAH', 'FALSE', 'S', '0', 'F'], true)) {
                    $correctDisplay = 'SALAH';
                } else {
                    $errors[] = "Kunci jawaban benar/salah harus BENAR atau SALAH (ditemukan '{$correct}')";
                    $correctDisplay = 'BENAR';
                }
                $optionsData = [
                    ['option_key' => 'BENAR', 'option_text' => 'Benar', 'match_text' => null, 'is_correct' => $correctDisplay === 'BENAR' ? 1 : 0],
                    ['option_key' => 'SALAH', 'option_text' => 'Salah', 'match_text' => null, 'is_correct' => $correctDisplay === 'SALAH' ? 1 : 0],
                ];
            } elseif ($normalizedType === 'matching') {
                $pairs = [];
                foreach ($filledOptions as $k => $text) {
                    $parts = preg_split('/\s*(?:=>|->|::)\s*/u', $text, 2);
                    if (!is_array($parts) || count($parts) !== 2) {
                        $parts = preg_split('/\s*=\s*/u', $text, 2);
                    }
                    $left = trim((string)($parts[0] ?? ''));
                    $right = trim((string)($parts[1] ?? ''));
                    if ($left === '' || $right === '') {
                        $errors[] = "Pasangan {$k} harus ditulis 'pernyataan kiri => pasangan kanan'";
                        continue;
                    }
                    $pairs[] = [
                        'option_key' => $k,
                        'option_text' => $left,
                        'match_text' => $right,
                        'is_correct' => 1,
                    ];
                }
                if (count($pairs) < 2) {
                    $errors[] = 'Soal menjodohkan minimal memiliki 2 pasangan lengkap (format: kiri => kanan)';
                }
                $optionsData = $pairs;
                $correctDisplay = count($pairs) . ' pasangan';
            } elseif ($normalizedType === 'short_answer') {
                $alternatives = preg_split('/\r\n|\r|\n|\||;|(?:\s+atau\s+|\s+\/\s+)/iu', $correctRaw) ?: [];
                $answers = [];
                $seen = [];
                foreach ($alternatives as $line) {
                    $answer = trim((string)$line);
                    if ($answer === '') {
                        continue;
                    }
                    $fingerprint = mb_strtolower($answer);
                    if (isset($seen[$fingerprint])) {
                        continue;
                    }
                    $seen[$fingerprint] = true;
                    $answers[] = $answer;
                }
                if ($answers === []) {
                    $errors[] = 'Isian singkat minimal memiliki satu kunci jawaban yang diterima';
                }
                foreach ($answers as $i => $answer) {
                    $optionsData[] = [
                        'option_key' => 'A' . ($i + 1),
                        'option_text' => $answer,
                        'match_text' => null,
                        'is_correct' => 1,
                    ];
                }
                $correctDisplay = implode(' | ', $answers);
            } elseif ($normalizedType === 'essay') {
                $optionsData = [];
                $correctDisplay = '';
            }

            $rowData = [
                'row_index' => $rowNumber,
                'question_number' => $rowNumber,
                'subject_id' => $subjectId,
                'class_id' => $defaultClassId,
                'subject_code' => $subjectCode,
                'subject_name' => $subjectName,
                'subject_auto' => $subjectAuto,
                'question_type' => $normalizedType,
                'type_auto' => $typeAuto,
                'question_text' => $questionText,
                'options' => $optionsData,
                'correct_answer' => $correctDisplay,
                'explanation' => $explanation,
                'topic' => $topic !== '' ? $topic : null,
                'errors' => $errors,
                'needs_fix' => !empty($errors),
                'status' => empty($errors) ? 'valid' : 'needs_fix',
                'status_label' => empty($errors) ? 'Siap diimpor' : 'Perlu perbaikan',
            ];

            $allRows[] = $rowData;
            if (empty($errors)) {
                $validRows[] = $rowData;
            } else {
                $invalidRows[] = $rowData;
            }
        }

        // Simpan seluruh baris yang lolos validasi struktur. Deteksi duplikat
        // dijalankan ulang saat commit agar preview lama tidak menjadi izin
        // menulis soal ganda.
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $batchId = bin2hex(random_bytes(16));
        $_SESSION['question_import_batch_' . $batchId] = [
            'user_id' => $userId,
            'source' => 'excel',
            'rows' => $allRows,
            'valid_rows' => $validRows,
            'sheet_name' => $sheet->getTitle(),
            'header_row' => $candidate['header_row'],
            'prefill_subject_id' => $defaultSubjectId,
            'prefill_class_id' => $defaultClassId,
            'warnings' => $blankRowWarnings,
            'created_at' => time(),
        ];

        $storageDir = defined('BASE_PATH')
            ? BASE_PATH . '/storage/uploads/questions'
            : dirname(__DIR__, 2) . '/storage/uploads/questions';

        return QuestionImportBatchHelper::buildPreviewResult($this->db, $storageDir, $allRows, [
            'batch_id' => $batchId,
            'source' => 'excel',
            'sheet_name' => $sheet->getTitle(),
            'header_row' => $candidate['header_row'],
            'warnings' => $blankRowWarnings,
        ]);
    }

    /**
     * Tebak tipe soal bila kolom Tipe Soal kosong atau tidak dikenali.
     *
     * @param array<string, string> $options
     */
    private function detectQuestionType(string $text, array $options, string $correctRaw): ?string
    {
        $marker = QuestionTypes::fromMarker($text);
        if ($marker !== null) {
            return $marker;
        }

        $pairs = 0;
        foreach ($options as $option) {
            $parts = preg_split('/\s*(?:=>|->|::)\s*/u', (string)$option, 2) ?: [];
            if (count($parts) !== 2) {
                $parts = preg_split('/\s*=\s*/u', (string)$option, 2) ?: [];
            }
            if (count($parts) === 2 && trim($parts[0]) !== '' && trim($parts[1]) !== '') {
                $pairs++;
            }
        }
        if ($pairs >= 2 || (preg_match('/jodohkan|pasangkan|hubungkan|pasangan\s+(?:kata|istilah)|match/iu', $text) === 1 && count($options) >= 2)) {
            return QuestionTypes::MATCHING;
        }

        $correct = strtoupper(trim($correctRaw));
        $optionCount = count($options);
        $letters = [];
        if (preg_match_all('/\b[A-H]\b/', $correct, $matches)) {
            $letters = array_values(array_unique($matches[0]));
        }
        $isLetterChoice = $letters !== [] && $optionCount >= 2;

        $trueFalseOptions = false;
        if ($optionCount === 2) {
            $values = array_map(
                static fn(string $option): string => strtoupper(trim($option)),
                array_values($options)
            );
            sort($values);
            $trueFalseOptions = in_array($values, [['B', 'S'], ['BENAR', 'SALAH'], ['FALSE', 'TRUE']], true);
        }
        if ($trueFalseOptions
            || (!$isLetterChoice
                && in_array($correct, ['BENAR', 'TRUE', 'B', '1', 'T', 'YA', 'SALAH', 'FALSE', 'S', '0', 'F', 'TIDAK'], true)
                && $this->looksLikeTrueFalsePrompt($text))) {
            return QuestionTypes::TRUE_FALSE;
        }
        if (!$isLetterChoice
            && in_array($correct, ['BENAR', 'TRUE', 'YA', 'SALAH', 'FALSE', 'TIDAK'], true)
            && $optionCount < 2) {
            return QuestionTypes::TRUE_FALSE;
        }

        if ($this->looksLikeMultipleChoicePrompt($text) && $optionCount >= 2) {
            return QuestionTypes::MULTIPLE_CHOICE;
        }
        if (count($letters) > 1 && $optionCount >= 2) {
            return QuestionTypes::MULTIPLE_CHOICE;
        }
        if ($this->looksLikeSingleChoicePrompt($text) && $optionCount >= 2) {
            return QuestionTypes::SINGLE_CHOICE;
        }
        if ($isLetterChoice && $optionCount <= 8) {
            return QuestionTypes::SINGLE_CHOICE;
        }
        if ($optionCount >= 2) {
            return QuestionTypes::SINGLE_CHOICE;
        }
        if ($correct !== '' && preg_match('/isi\s+(?:titik|tempat)|lengkapi|jawaban\s+singkat|jawablah\s+singkat/iu', $text) === 1) {
            return QuestionTypes::SHORT_ANSWER;
        }
        if ($correct !== '') {
            return QuestionTypes::SHORT_ANSWER;
        }
        if (preg_match('/jelaskan|uraikan|analisis|bandingkan|buktikan|simpulkan|deskripsikan/iu', $text) === 1) {
            return QuestionTypes::ESSAY;
        }

        return QuestionTypes::ESSAY;
    }

    private function looksLikeTrueFalsePrompt(string $text): bool
    {
        return (bool)preg_match(
            '/\b(?:benar\s*(?:\/|atau)\s*salah|salah\s*(?:\/|atau)\s*benar'
            . '|true\s*(?:\/|atau)\s*false|false\s*(?:\/|atau)\s*true'
            . '|nyatakan(?:lah)?(?:\s+pernyataan)?'
            . '|pernyataan\s+(?:berikut\s+)?(?:benar|salah)'
            . '|pernyataan\s*[:=]|apakah\s+pernyataan\b)/iu',
            $text
        );
    }

    private function looksLikeSingleChoicePrompt(string $text): bool
    {
        return (bool)preg_match(
            '/\b(?:pilih(?:lah)?\s+(?:satu\s+)?(?:jawaban\s+)?(?:yang\s+)?(?:paling\s+)?tepat'
            . '|jawaban\s+(?:yang\s+)?(?:paling\s+)?tepat'
            . '|pernyataan\s+(?:yang\s+)?(?:paling\s+)?tepat'
            . '|pernyataan\s+tersebut\s+kurang\s+tepat\s+karena'
            . '|yang\s+paling\s+tepat\s+(?:adalah|ialah)|alasan\s+(?:yang\s+)?tepat'
            . '|manakah\s+(?:jawaban|pernyataan)\s+(?:yang\s+)?tepat)\b/iu',
            $text
        );
    }

    private function looksLikeMultipleChoicePrompt(string $text): bool
    {
        return (bool)preg_match(
            '/\b(?:pilih(?:lah)?\s+(?:dua|beberapa|semua|lebih\s+dari\s+satu)'
            . '|(?:dua|beberapa|semua)\s+(?:jawaban|opsi|pernyataan)\s+(?:yang\s+)?(?:benar|tepat|sesuai)'
            . '|jawaban\s+(?:yang\s+)?benar\s+(?:adalah|ialah))\b/iu',
            $text
        );
    }

    /**
     * Stage 2: Commit verified preview batch into database atomically.
     */
    public function commit(string $batchId, int $createdBy, array $overwriteRows = []): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $key = 'question_import_batch_' . $batchId;
        if (!isset($_SESSION[$key])) {
            throw new HttpException(404, 'Sesi preview import tidak ditemukan atau telah kadaluarsa.');
        }

        $batch = $_SESSION[$key];
        $ownerId = (int)($batch['user_id'] ?? 0);
        if ($ownerId > 0 && $ownerId !== $createdBy) {
            throw new HttpException(403, 'Anda tidak memiliki akses ke batch import ini.');
        }

        $overwriteMap = array_flip(array_map('intval', $overwriteRows));
        $duplicateOverwriteRows = [];
        if ($overwriteMap !== []) {
            foreach ((array)($batch['rows'] ?? []) as $r) {
                $rIdx = (int)($r['row_index'] ?? 0);
                if (($r['status'] ?? '') === 'duplicate' && isset($overwriteMap[$rIdx]) && (int)($r['duplicate_question_id'] ?? 0) > 0) {
                    $duplicateOverwriteRows[] = $r;
                }
            }
        }

        $validRows = array_values(array_filter(
            (array)($batch['valid_rows'] ?? []),
            static fn(array $r): bool => ($r['status'] ?? 'valid') === 'valid'
        ));

        // Sama seperti import Word: preview yang ditinggalkan terlalu lama
        // tidak boleh dipakai sebagai izin menulis ke bank soal.
        if ((int)($batch['created_at'] ?? 0) + self::BATCH_TTL < time()) {
            unset($_SESSION[$key]);
            throw new HttpException(410, 'Preview import sudah kadaluarsa. Unggah ulang file.');
        }

        if ($validRows === [] && $duplicateOverwriteRows === []) {
            throw new HttpException(422, 'Tidak ada baris valid untuk diimpor.');
        }

        $imported = 0;
        $skippedDuplicate = 0;

        $lockRows = array_merge($validRows, $duplicateOverwriteRows);
        QuestionImportDuplicateDetector::withImportLocks($this->db, $lockRows, function () use ($validRows, $duplicateOverwriteRows, $createdBy, &$imported, &$skippedDuplicate): void {
            Database::transaction(function (PDO $db) use ($validRows, $duplicateOverwriteRows, $createdBy, &$imported, &$skippedDuplicate): void {
            $detector = new QuestionImportDuplicateDetector($db);
            $classified = $detector->classify($validRows);
            $skippedDuplicate = count($classified['duplicate_rows']);
            $rowsToInsert = $classified['valid_rows'];

            foreach ($duplicateOverwriteRows as $dupRow) {
                if (QuestionImportBatchHelper::overwriteQuestion($db, (int)($dupRow['duplicate_question_id'] ?? 0), $dupRow)) {
                    $imported++;
                }
            }

            $insertQ = $db->prepare(
                "INSERT INTO questions (subject_id, class_id, created_by, question_type, question_text, explanation, topic, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $insertO = $db->prepare(
                "INSERT INTO question_options (question_id, option_key, option_text, match_text, is_correct)
                 VALUES (?, ?, ?, ?, ?)"
            );

            // Teks polos dari spreadsheet dibungkus jadi HTML aman supaya rumus dan
            // arah tulis Arab terbaca otomatis. HTML yang sudah ada dibersihkan.
            $normalizeHtml = static function (string $text): string {
                return HtmlSanitizer::toHtml(trim($text));
            };

            foreach ($rowsToInsert as $row) {
                $insertQ->execute([
                    $row['subject_id'],
                    !empty($row['class_id']) ? (int)$row['class_id'] : null,
                    $createdBy,
                    $row['question_type'],
                    $normalizeHtml((string)$row['question_text']),
                    ($row['explanation'] ?? '') !== '' ? $normalizeHtml((string)$row['explanation']) : null,
                    $row['topic'] ?? null,
                    1,
                ]);

                $questionId = (int)$db->lastInsertId();

                if (!empty($row['options'])) {
                    foreach ($row['options'] as $opt) {
                        $matchText = (string)($opt['match_text'] ?? '');
                        $insertO->execute([
                            $questionId,
                            $opt['option_key'],
                            $normalizeHtml((string)$opt['option_text']),
                            $matchText !== '' ? $normalizeHtml($matchText) : null,
                            $opt['is_correct'],
                        ]);
                    }
                }

                $imported++;
            }
            });
        });

        // Clean up session
        unset($_SESSION[$key]);

        $this->audit->log('questions.import', 'questions', null, [
            'batch_id' => $batchId,
            'imported_count' => $imported,
            'skipped_duplicate_count' => $skippedDuplicate,
        ]);

        $firstRow = $validRows[array_key_first($validRows)] ?? [];

        $message = "Diimpor {$imported} butir soal.";
        if ($skippedDuplicate > 0) {
            $message .= " {$skippedDuplicate} duplikat dilewati.";
        }

        return [
            'imported' => $imported,
            'skipped_duplicate' => $skippedDuplicate,
            'message' => $message,
            'subject_id' => (int)($firstRow['subject_id'] ?? 0),
            'class_id' => !empty($firstRow['class_id']) ? (int)$firstRow['class_id'] : 0,
        ];
    }

    /**
     * Generate Excel template with data validation and examples.
     */
    public function generateTemplate(): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Bank Soal');

        // Headers
        $headers = [
            'A1' => 'kode_mapel',
            'B1' => 'tipe_soal',
            'C1' => 'teks_soal',
            'D1' => 'opsi_a',
            'E1' => 'opsi_b',
            'F1' => 'opsi_c',
            'G1' => 'opsi_d',
            'H1' => 'opsi_e',
            'I1' => 'opsi_f',
            'J1' => 'opsi_g',
            'K1' => 'opsi_h',
            'L1' => 'kunci_jawaban',
            'M1' => 'topik',
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
            $sheet->getStyle($cell)->getFont()->setBold(true);
            $sheet->getStyle($cell)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFE8F5EE');
        }

        // Example rows memakai kode mapel aktif di aplikasi agar template bisa
        // langsung diunggah tanpa harus menebak kode mapel yang tersedia.
        $activeSubjects = [];
        $subjectStmt = $this->db->query(
            "SELECT code, name FROM subjects WHERE is_active = 1 ORDER BY name ASC"
        );
        while ($subject = $subjectStmt->fetch(PDO::FETCH_ASSOC)) {
            $activeSubjects[] = [
                'code' => (string)$subject['code'],
                'name' => (string)$subject['name'],
            ];
        }

        $pickSubjectCode = static function (array $keywords, array $subjects): string {
            foreach ($subjects as $subject) {
                $name = mb_strtolower($subject['name']);
                foreach ($keywords as $keyword) {
                    if (str_contains($name, $keyword)) {
                        return $subject['code'];
                    }
                }
            }
            return $subjects !== [] ? $subjects[0]['code'] : 'MAT-10';
        };

        $mathCode = $pickSubjectCode(['matematika', 'math'], $activeSubjects);
        $paiCode = $pickSubjectCode(['agama', 'pai'], $activeSubjects);
        $langCode = $pickSubjectCode(['indonesia', 'bahasa'], $activeSubjects);

        // Example rows
        $examples = [
            [
                $paiCode,
                'single_choice',
                'Rukun Islam yang kedua adalah...',
                'Membayar zakat',
                'Mendirikan shalat',
                'Berpuasa di bulan Ramadhan',
                'Melaksanakan ibadah haji',
                'Mengucapkan dua kalimat syahadat',
                '',
                '',
                '',
                'B',
                'Rukun Islam',
            ],
            [
                $mathCode,
                'single_choice',
                'Jika 2x + 6 = 16, maka nilai x adalah...',
                '3',
                '4',
                '5',
                '6',
                '7',
                '',
                '',
                '',
                'C',
                'Persamaan Linear',
            ],
            [
                $langCode,
                'essay',
                'Jelaskan perbedaan mendasar antara teks eksposisi dan teks argumentasi!',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                'Teks Eksposisi',
            ],
            [
                $mathCode,
                'multiple_choice',
                'Manakah yang termasuk bilangan prima? (boleh lebih dari satu)',
                '2',
                '3',
                '4',
                '9',
                '',
                '',
                '',
                '',
                'A, B',
                'Bilangan Prima',
            ],
            [
                $paiCode,
                'true_false',
                'Shalat Subuh terdiri dari empat rakaat.',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                'SALAH',
                'Rakaat Shalat',
            ],
            [
                $mathCode,
                'true_false',
                'Air mendidih pada suhu 100 derajat Celsius pada tekanan 1 atm.',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                'BENAR',
                'Titik Didih Air',
            ],
            [
                $mathCode,
                'matching',
                'Jodohkan bangun datar dengan rumus luasnya!',
                'Persegi => s x s',
                'Segitiga => 1/2 x alas x tinggi',
                'Lingkaran => pi x r x r',
                '',
                '',
                '',
                '',
                '',
                '',
                'Bangun Datar',
            ],
            [
                $langCode,
                'short_answer',
                'Sebutkan ibu kota Provinsi Jawa Barat.',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                'Bandung|Kota Bandung',
                'Geografi Jawa Barat',
            ],
        ];

        $rowIdx = 2;
        foreach ($examples as $example) {
            $colIdx = 'A';
            foreach ($example as $val) {
                // Formula injection safeguard: prefix formula-like characters with single quote
                if (is_string($val) && strlen($val) > 0 && in_array($val[0], ['=', '+', '-', '@'], true)) {
                    $val = "'" . $val;
                }
                $sheet->setCellValue($colIdx . $rowIdx, $val);
                $colIdx++;
            }
            $rowIdx++;
        }
        $lastExampleRow = $rowIdx - 1;
        $sheet->getStyle('A2:M' . $lastExampleRow)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFFFF2CC');

        // Batasi pilihan tipe soal agar tidak salah ketik; kolom boleh dikosongkan.
        $typeValidation = new DataValidation(DataValidation::TYPE_LIST);
        $typeValidation->setErrorStyle(DataValidation::STYLE_STOP);
        $typeValidation->setAllowBlank(true);
        $typeValidation->setShowDropDown(true);
        $typeValidation->setShowErrorMessage(true);
        $typeValidation->setErrorTitle('Tipe soal tidak dikenali');
        $typeValidation->setError('Pilih salah satu: ' . implode(', ', QuestionTypes::ALL));
        $typeValidation->setFormula1('"' . implode(',', QuestionTypes::ALL) . '"');
        $sheet->setDataValidation('B2:B1000', $typeValidation);

        // Auto width
        foreach (range('A', 'M') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->freezePane('A2');

        // Lembar petunjuk berbentuk tabel supaya guru bisa memindai format dengan cepat.
        $guide = $spreadsheet->createSheet();
        $guide->setTitle('Petunjuk');
        $guide->fromArray([
            ['PETUNJUK PENGISIAN'],
            ['Isi mulai baris 2 pada lembar "Template Bank Soal". Jangan ubah nama kolom baris 1.'],
            ['Baris kuning adalah contoh. Hapus atau timpa dengan soal Anda sebelum menyimpan.'],
            ['Simpan dengan nama yang memuat kode/alias mapel, misalnya SOAL PSAS PJOK KELAS 10.xlsx.'],
            ['Lembar "Petunjuk" dan "Daftar Mapel" bukan tempat mengisi soal; pratinjau tetap membaca lembar "Template Bank Soal".'],
            ['Kolom tipe_soal boleh dikosongkan; sistem menebak tipe dari opsi, kunci, dan kata kunci soal seperti pada format Word.'],
            ['Contoh di lembar data memakai tipe eksplisit. Hapus isian kolom B bila ingin mengandalkan deteksi otomatis.'],
            [],
            ['TIPE SOAL', 'YANG DIISI', 'CONTOH KUNCI'],
            ['PG (single_choice)', 'Opsional opsi_a sampai opsi_h, minimal dua opsi', 'B'],
            ['PG kompleks (multiple_choice)', 'Minimal dua opsi, kunci beberapa huruf dipisah koma', 'A, C'],
            ['Benar/Salah (true_false)', 'Tulis soal pernyataan; kolom opsi boleh kosong', 'BENAR atau SALAH'],
            ['Isian singkat (short_answer)', 'Alternatif jawaban dipisah tanda |', 'Bandung|Kota Bandung'],
            ['Menjodohkan (matching)', 'Pasangan kiri => kanan, minimal dua pasangan', 'Persegi => s x s'],
            ['Esai (essay)', 'Teks soal saja, opsi dan kunci boleh kosong', '(kosong)'],
            [],
            ['Contoh Benar/Salah: "Air mendidih pada 100 derajat Celsius" kuncinya BENAR; "Subuh empat rakaat" kuncinya SALAH.'],
            ['Topik opsional, contoh: Aljabar.'],
            ['Periksa pratinjau sebelum menyimpan. Baris yang perlu perbaikan dapat langsung diedit di layar pratinjau.'],
        ]);
        $guide->mergeCells('A1:C1');
        $guide->mergeCells('A2:C2');
        $guide->mergeCells('A3:C3');
        $guide->mergeCells('A4:C4');
        $guide->mergeCells('A5:C5');
        $guide->mergeCells('A17:C17');
        $guide->mergeCells('A18:C18');
        $guide->mergeCells('A19:C19');
        $guide->getStyle('A1')->getFont()->setBold(true);
        $guide->getStyle('A9:C9')->getFont()->setBold(true);
        $guide->getStyle('A9:C9')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE8F5EE');
        $guide->getColumnDimension('A')->setWidth(34);
        $guide->getColumnDimension('B')->setWidth(66);
        $guide->getColumnDimension('C')->setWidth(30);

        // Lembar referensi kode mapel aktif agar guru tidak salah menulis kode.
        $subjectSheet = $spreadsheet->createSheet();
        $subjectSheet->setTitle('Daftar Mapel');
        $subjectSheet->fromArray([['KODE MAPEL', 'NAMA MAPEL']], null, 'A1');
        $subjectSheet->getStyle('A1:B1')->getFont()->setBold(true);
        $subjectSheet->getStyle('A1:B1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE8F5EE');
        $rowIndex = 2;
        foreach ($activeSubjects as $subject) {
            $subjectSheet->setCellValue('A' . $rowIndex, $subject['code']);
            $subjectSheet->setCellValue('B' . $rowIndex, $subject['name']);
            $rowIndex++;
        }
        if ($activeSubjects === []) {
            $subjectSheet->setCellValue('A2', 'Belum ada mapel aktif');
        }
        $subjectSheet->getColumnDimension('A')->setWidth(20);
        $subjectSheet->getColumnDimension('B')->setWidth(55);
        $subjectSheet->freezePane('A2');

        // Buka kembali lembar data sebagai sheet aktif saat file dibuka.
        $spreadsheet->setActiveSheetIndex(0);

        // Temporary file
        $tempFile = tempnam(sys_get_temp_dir(), 'tpl_q_') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempFile);

        return $tempFile;
    }
}
