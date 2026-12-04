<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Support\QuestionTypes;
use PDO;

/**
 * Helper bersama untuk menyusun payload pratinjau berurutan sumber dan
 * memproses edit manual baris batch import di $_SESSION sebelum commit.
 */
final class QuestionImportBatchHelper
{
    private const BATCH_TTL = 6 * 3600;

    /**
     * @param array<int, array<string, mixed>> $allRows
     * @param array<string, mixed> $meta
     * @return array<string, mixed>
     */
    public static function buildPreviewResult(
        PDO $db,
        string $imageStorageDir,
        array $allRows,
        array $meta
    ): array {
        $validRows = [];
        $needsFixRows = [];
        foreach ($allRows as $row) {
            if (($row['status'] ?? '') === 'valid') {
                $validRows[] = $row;
            } else {
                $needsFixRows[] = $row;
            }
        }

        $detector = new QuestionImportDuplicateDetector($db, $imageStorageDir);
        $classified = $detector->classify($validRows);

        $duplicateByIndex = [];
        foreach ($classified['duplicate_rows'] as $dupRow) {
            $dupRow['status'] = 'duplicate';
            $dupRow['status_label'] = 'Duplikat';
            $duplicateByIndex[(int)($dupRow['row_index'] ?? 0)] = $dupRow;
        }

        // Ambil nama guru mapel untuk setiap subject_id
        $subjectIds = array_unique(array_filter(array_column($allRows, 'subject_id')));
        $teacherNames = self::fetchTeacherNames($db, $subjectIds);

        $orderedRows = [];
        foreach ($allRows as $row) {
            $idx = (int)($row['row_index'] ?? 0);
            if (isset($duplicateByIndex[$idx])) {
                $dupRow = $duplicateByIndex[$idx];
                // Tambahkan nama guru mapel ke baris duplikat
                $subjectId = (int)($dupRow['subject_id'] ?? 0);
                $dupRow['guru_mapel'] = $teacherNames[$subjectId] ?? '-';
                $orderedRows[] = $duplicateByIndex[$idx];
                continue;
            }
            if (($row['status'] ?? '') === 'valid') {
                $row['status_label'] = 'Siap diimpor';
            } else {
                $row['status'] = 'needs_fix';
                $row['needs_fix'] = true;
                $row['status_label'] = 'Perlu perbaikan';
            }
            // Tambahkan nama guru mapel
            $subjectId = (int)($row['subject_id'] ?? 0);
            $row['guru_mapel'] = $teacherNames[$subjectId] ?? '-';
            $orderedRows[] = $row;
        }

        $sourceCount = count($orderedRows);
        $validCount = count($classified['valid_rows']);
        $duplicateCount = count($classified['duplicate_rows']);
        $needsFixCount = count($needsFixRows);

        return array_merge($meta, [
            'source_count' => $sourceCount,
            'total_rows' => $sourceCount,
            'valid_count' => $validCount,
            'duplicate_count' => $duplicateCount,
            'needs_fix_count' => $needsFixCount,
            'invalid_count' => $needsFixCount,
            'rows' => $orderedRows,
            'valid_rows' => $classified['valid_rows'],
            'duplicate_rows' => array_values($duplicateByIndex),
            'invalid_rows' => $needsFixRows,
            'warnings' => array_values(array_unique(array_merge(
                (array)($meta['warnings'] ?? []),
                $classified['warnings']
            ))),
        ]);
    }

    /**
     * Ambil nama guru mapel untuk daftar subject_id.
     *
     * @param array<int> $subjectIds
     * @return array<int, string>
     */
    private static function fetchTeacherNames(PDO $db, array $subjectIds): array
    {
        if ($subjectIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($subjectIds), '?'));
        $stmt = $db->prepare("
            SELECT ts.subject_id, u.full_name AS guru_nama
            FROM teacher_subjects ts
            JOIN teachers t ON t.id = ts.teacher_id
            JOIN users u ON u.id = t.user_id
            WHERE ts.subject_id IN (" . implode(',', array_fill(0, count($subjectIds), '?')) . ")
              AND u.is_active = 1
        ");
        $stmt->execute(array_values($subjectIds));
        $result = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $subjectId = (int)$row['subject_id'];
            $name = trim((string)$row['guru_nama']);
            if ($name === '') {
                continue;
            }
            $result[$subjectId] = isset($result[$subjectId])
                ? $result[$subjectId] . ', ' . $name
                : $name;
        }
        return $result;
    }

    /**
     * Ambil batch preview dari $_SESSION dengan validasi kepemilikan dan TTL.
     *
     * @return array<string, mixed>
     */
    public static function loadBatch(string $batchId, int $userId): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }

        $key = 'question_import_batch_' . $batchId;
        if (!isset($_SESSION[$key]) || !is_array($_SESSION[$key])) {
            throw new HttpException(404, 'Sesi preview import tidak ditemukan atau telah kadaluarsa.');
        }

        $batch = $_SESSION[$key];
        if ((int)($batch['created_at'] ?? 0) + self::BATCH_TTL < time()) {
            unset($_SESSION[$key]);
            throw new HttpException(410, 'Preview import sudah kadaluarsa. Unggah ulang file.');
        }

        $ownerId = (int)($batch['user_id'] ?? 0);
        if ($ownerId > 0 && $ownerId !== $userId) {
            throw new HttpException(403, 'Anda tidak memiliki akses ke batch preview import ini.');
        }

        return $batch;
    }

    /**
     * Perbarui satu baris pada batch $_SESSION dan validasi ulang sesuai tipe soal.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function updateRow(
        PDO $db,
        string $batchId,
        int $userId,
        int $rowIndex,
        array $input,
        ?string $imageStorageDir = null
    ): array {
        $batch = self::loadBatch($batchId, $userId);
        $rows = (array)($batch['rows'] ?? $batch['valid_rows'] ?? []);
        $targetPos = null;
        foreach ($rows as $pos => $row) {
            if ((int)($row['row_index'] ?? 0) === $rowIndex) {
                $targetPos = $pos;
                break;
            }
        }
        if ($targetPos === null) {
            throw new HttpException(404, 'Baris soal tidak ditemukan pada batch preview.');
        }

        $row = $rows[$targetPos];
        $source = (string)($batch['source'] ?? 'excel');
        $isWord = $source === 'word';

        $typeRaw = trim((string)($input['question_type'] ?? ($row['question_type'] ?? 'single_choice')));
        $questionType = QuestionTypes::normalize($typeRaw) ?? (string)($row['question_type'] ?? 'single_choice');
        $questionTextRaw = trim((string)($input['question_text'] ?? ($row['question_text'] ?? '')));
        $questionText = $isWord ? HtmlSanitizer::toHtml($questionTextRaw) : $questionTextRaw;
        $correctRaw = trim((string)($input['correct_answer'] ?? ($row['correct_answer'] ?? '')));
        $optionsRaw = trim((string)($input['options_text'] ?? ''));
        $explanation = trim((string)($input['explanation'] ?? ($row['explanation'] ?? '')));
        $topic = mb_substr(trim((string)($input['topic'] ?? ($row['topic'] ?? ''))), 0, 120);

        $errors = [];
        if ($questionText === '' || ($isWord && HtmlSanitizer::isEmpty($questionText))) {
            $errors[] = 'Teks soal tidak boleh kosong.';
        }

        $options = [];
        $correctDisplay = '';

        if ($questionType === QuestionTypes::SINGLE_CHOICE || $questionType === QuestionTypes::MULTIPLE_CHOICE) {
            $parsedOptions = self::parseOptionsText($optionsRaw, $isWord);
            if ($parsedOptions === [] && $optionsRaw === '' && !empty($row['options'])) {
                $parsedOptions = (array)$row['options'];
            }
            if (count($parsedOptions) < 2) {
                $errors[] = 'Pilihan ganda minimal memiliki 2 opsi (format: A. teks opsi per baris).';
            }

            $availableKeys = array_map(
                static fn(array $opt): string => strtoupper((string)($opt['option_key'] ?? '')),
                $parsedOptions
            );

            $letters = preg_split('/[\s,;\/]+/', strtoupper($correctRaw), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $letters = array_values(array_unique(array_filter(
                $letters,
                static fn(string $v): bool => preg_match('/^[A-H]$/', $v) === 1
            )));

            if ($questionType === QuestionTypes::SINGLE_CHOICE) {
                if (count($letters) !== 1) {
                    $errors[] = 'Pilihan ganda memerlukan tepat satu huruf kunci jawaban (mis. A).';
                } elseif (!in_array($letters[0], $availableKeys, true)) {
                    $errors[] = "Kunci jawaban '{$letters[0]}' tidak sesuai dengan opsi yang tersedia.";
                }
                $correctDisplay = $letters[0] ?? '';
            } else {
                if ($letters === []) {
                    $errors[] = 'Pilihan ganda kompleks minimal memiliki satu kunci jawaban (mis. A, C).';
                } else {
                    foreach ($letters as $letter) {
                        if (!in_array($letter, $availableKeys, true)) {
                            $errors[] = "Kunci jawaban '{$letter}' tidak sesuai dengan opsi yang tersedia.";
                        }
                    }
                }
                $correctDisplay = implode(', ', $letters);
            }

            foreach ($parsedOptions as $opt) {
                $k = strtoupper((string)($opt['option_key'] ?? ''));
                $options[] = [
                    'option_key' => $k,
                    'option_text' => (string)($opt['option_text'] ?? ''),
                    'match_text' => null,
                    'is_correct' => in_array($k, $letters, true) ? 1 : 0,
                ];
            }
        } elseif ($questionType === QuestionTypes::TRUE_FALSE) {
            $tf = strtoupper($correctRaw);
            if (in_array($tf, ['BENAR', 'TRUE', 'B', '1', 'T'], true)) {
                $correctDisplay = 'BENAR';
            } elseif (in_array($tf, ['SALAH', 'FALSE', 'S', '0', 'F'], true)) {
                $correctDisplay = 'SALAH';
            } else {
                $errors[] = 'Kunci jawaban Benar/Salah harus BENAR atau SALAH.';
                $correctDisplay = $correctRaw;
            }
            $options = [
                ['option_key' => 'BENAR', 'option_text' => 'Benar', 'match_text' => null, 'is_correct' => $correctDisplay === 'BENAR' ? 1 : 0],
                ['option_key' => 'SALAH', 'option_text' => 'Salah', 'match_text' => null, 'is_correct' => $correctDisplay === 'SALAH' ? 1 : 0],
            ];
        } elseif ($questionType === QuestionTypes::MATCHING) {
            $lines = preg_split('/\R+/u', $optionsRaw) ?: [];
            $pairs = [];
            foreach ($lines as $line) {
                $line = trim((string)$line);
                if ($line === '') {
                    continue;
                }
                $line = (string)preg_replace('/^[A-Ha-h0-9]{1,2}\s*[.)]\s*/u', '', $line);
                $parts = preg_split('/\s*(?:=>|->|::)\s*/u', $line, 2);
                if (!is_array($parts) || count($parts) !== 2) {
                    $parts = preg_split('/\s*=\s*/u', $line, 2);
                }
                $left = trim((string)($parts[0] ?? ''));
                $right = trim((string)($parts[1] ?? ''));
                if ($left === '' || $right === '') {
                    continue;
                }
                $pairs[] = [
                    'option_key' => chr(65 + count($pairs)),
                    'option_text' => $isWord ? HtmlSanitizer::toHtml($left) : $left,
                    'match_text' => $isWord ? HtmlSanitizer::toHtml($right) : $right,
                    'is_correct' => 1,
                ];
            }
            if (count($pairs) < 2) {
                $errors[] = 'Soal menjodohkan minimal memiliki 2 pasangan (format: kiri => kanan per baris).';
            }
            $options = $pairs;
            $correctDisplay = count($pairs) . ' pasangan';
        } elseif ($questionType === QuestionTypes::SHORT_ANSWER) {
            $parts = preg_split('/\r\n|\r|\n|\||;|(?:\s+atau\s+|\s+\/\s+)/iu', $correctRaw) ?: [];
            $answers = [];
            $seen = [];
            foreach ($parts as $part) {
                $ans = trim((string)$part);
                if ($ans === '') {
                    continue;
                }
                $fp = mb_strtolower($ans);
                if (isset($seen[$fp])) {
                    continue;
                }
                $seen[$fp] = true;
                $answers[] = $ans;
            }
            if ($answers === []) {
                $errors[] = 'Isian singkat minimal memiliki satu kunci jawaban.';
            }
            foreach ($answers as $idx => $ans) {
                $options[] = [
                    'option_key' => 'A' . ($idx + 1),
                    'option_text' => $isWord ? HtmlSanitizer::fromPlainText($ans) : $ans,
                    'match_text' => null,
                    'is_correct' => 1,
                ];
            }
            $correctDisplay = implode(' | ', $answers);
        }

        $row['question_type'] = $questionType;
        $row['question_text'] = $questionText;
        $row['options'] = $options;
        $row['correct_answer'] = $correctDisplay;
        $row['explanation'] = $explanation;
        $row['topic'] = $topic !== '' ? $topic : null;
        $row['errors'] = $errors;
        $row['needs_fix'] = $errors !== [];
        $row['status'] = $errors === [] ? 'valid' : 'needs_fix';
        $row['status_label'] = $errors === [] ? 'Siap diimpor' : 'Perlu perbaikan';

        $rows[$targetPos] = $row;
        $batch['rows'] = $rows;
        $batch['valid_rows'] = array_values(array_filter(
            $rows,
            static fn(array $r): bool => ($r['status'] ?? '') === 'valid'
        ));
        $_SESSION['question_import_batch_' . $batchId] = $batch;

        $storage = $imageStorageDir ?? (defined('BASE_PATH')
            ? BASE_PATH . '/storage/uploads/questions'
            : dirname(__DIR__, 2) . '/storage/uploads/questions');

        return self::buildPreviewResult($db, $storage, $rows, [
            'batch_id' => $batchId,
            'source' => $source,
            'subject' => $batch['subject'] ?? null,
            'sheet_name' => $batch['sheet_name'] ?? null,
            'header_row' => $batch['header_row'] ?? null,
            'fallback' => (bool)($batch['fallback'] ?? false),
            'warnings' => (array)($batch['warnings'] ?? []),
        ]);
    }

    /**
     * @return array<int, array{option_key:string, option_text:string}>
     */
    private static function parseOptionsText(string $raw, bool $isWord): array
    {
        $lines = preg_split('/\R+/u', $raw) ?: [];
        $options = [];
        $seen = [];
        $nextIndex = 0;
        foreach ($lines as $line) {
            $line = trim((string)$line);
            if ($line === '') {
                continue;
            }
            if (preg_match('/^([A-Ha-h])\s*[.):=\-]\s*(.+)$/u', $line, $m) === 1) {
                $key = strtoupper($m[1]);
                $text = trim($m[2]);
            } else {
                if ($nextIndex >= 8) {
                    continue;
                }
                $key = chr(65 + $nextIndex);
                $text = $line;
            }
            if ($text === '' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $nextIndex++;
            $options[] = [
                'option_key' => $key,
                'option_text' => $isWord ? HtmlSanitizer::toHtml($text) : $text,
            ];
        }

        return $options;
    }

    /**
     * Hapus baris terpilih atau seluruh baris dari batch import di $_SESSION.
     *
     * @param int[] $rowIndices
     * @return array<string, mixed>
     */
    public static function deleteRows(
        PDO $db,
        string $batchId,
        int $userId,
        array $rowIndices,
        bool $deleteAll,
        string $imageStorageDir
    ): array {
        $batch = self::loadBatch($batchId, $userId);
        $rows = (array)($batch['rows'] ?? []);

        if ($deleteAll) {
            $remaining = [];
        } else {
            $drop = array_flip(array_map('intval', $rowIndices));
            $remaining = array_values(array_filter(
                $rows,
                static fn (array $r): bool => !isset($drop[(int)($r['row_index'] ?? 0)])
            ));
        }

        $_SESSION['question_import_batches'][$batchId]['rows'] = $remaining;

        $meta = [
            'batch_id' => $batchId,
            'subject_id' => $batch['subject_id'] ?? null,
            'subject_name' => $batch['subject_name'] ?? '',
            'fallback_class_id' => $batch['fallback_class_id'] ?? null,
            'fallback_class_name' => $batch['fallback_class_name'] ?? 'Semua Kelas (Umum)',
            'source_type' => $batch['source_type'] ?? 'excel',
            'warnings' => (array)($batch['warnings'] ?? []),
        ];

        return self::buildPreviewResult($db, $imageStorageDir, $remaining, $meta);
    }

    /**
     * Timpa soal aktif yang sudah ada di bank soal saat user memilih overwrite duplikat.
     *
     * @param array<string, mixed> $row
     */
    public static function overwriteQuestion(PDO $db, int $questionId, array $row): bool
    {
        if ($questionId <= 0) {
            return false;
        }
        $upd = $db->prepare(
            'UPDATE questions
             SET question_type = ?, topic = ?, question_text = ?, explanation = ?, default_points = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND is_active = 1'
        );
        $upd->execute([
            (string)($row['question_type'] ?? 'single_choice'),
            trim((string)($row['topic'] ?? '')) !== '' ? trim((string)$row['topic']) : null,
            (string)($row['question_text'] ?? ''),
            trim((string)($row['explanation'] ?? '')) !== '' ? trim((string)$row['explanation']) : null,
            (float)($row['default_points'] ?? 1),
            $questionId,
        ]);
        if ($upd->rowCount() === 0) {
            return false;
        }

        $options = (array)($row['options'] ?? []);
        if ($options !== []) {
            $db->prepare('DELETE FROM question_options WHERE question_id = ?')->execute([$questionId]);
            $insOpt = $db->prepare(
                'INSERT INTO question_options (question_id, option_key, option_text, match_text, is_correct) VALUES (?, ?, ?, ?, ?)'
            );
            foreach ($options as $idx => $opt) {
                $insOpt->execute([
                    $questionId,
                    (string)($opt['option_key'] ?? chr(65 + $idx)),
                    (string)($opt['option_text'] ?? ''),
                    isset($opt['match_text']) ? (string)$opt['match_text'] : null,
                    !empty($opt['is_correct']) ? 1 : 0,
                ]);
            }
        }

        return true;
    }
}
