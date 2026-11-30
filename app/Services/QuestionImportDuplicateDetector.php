<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Deteksi duplikat import soal terhadap bank soal dan antarbaris dalam batch.
 *
 * Preview memakai detektor ini untuk menandai baris; commit menjalankan ulang
 * klasifikasi pada data terbaru sehingga preview tidak pernah menjadi satu-
 * satunya pengaman.
 */
final class QuestionImportDuplicateDetector
{
    private string $imageStorageDir;

    public function __construct(private PDO $db, ?string $imageStorageDir = null)
    {
        $this->imageStorageDir = $imageStorageDir
            ?? (defined('BASE_PATH')
                ? BASE_PATH . '/storage/uploads/questions'
                : dirname(__DIR__, 2) . '/storage/uploads/questions');
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array{
     *     valid_rows: array<int, array<string, mixed>>,
     *     duplicate_rows: array<int, array<string, mixed>>,
     *     warnings: array<int, string>
     * }
     */
    public function classify(array $rows): array
    {
        if ($rows === []) {
            return ['valid_rows' => [], 'duplicate_rows' => [], 'warnings' => []];
        }

        $existing = $this->existingIndex($rows);
        $seen = [];
        $kept = [];
        $duplicates = [];
        $warnings = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $base = QuestionImportFingerprint::base($row);
            $token = QuestionImportFingerprint::importImageToken($row);
            $reason = null;

            foreach ($existing[$base] ?? [] as $candidate) {
                if ($candidate['image'] === $token && $token !== 'unknown') {
                    $reason = 'Duplikat soal #' . $candidate['id'] . ' di bank soal'
                        . ($candidate['active'] ? '' : ' (non-aktif)') . '.';
                    break;
                }
            }

            if ($reason === null) {
                $reason = $this->sameBatchDuplicate($seen[$base] ?? [], $token, $row);
            }

            if ($reason === null) {
                $warning = $this->unverifiableImageWarning($existing[$base] ?? [], $token, $row)
                    ?? $this->unverifiableBatchWarning($seen[$base] ?? [], $token, $row);
                if ($warning !== null) {
                    $warnings[] = $warning;
                    $row['warnings'] = array_values(array_merge(
                        (array)($row['warnings'] ?? []),
                        [$warning]
                    ));
                }
            }

            if ($reason !== null) {
                $row['status'] = 'duplicate';
                $row['duplicate_reason'] = $reason;
                $duplicates[] = $row;
                continue;
            }

            $seen[$base][] = [
                'row_index' => (int)($row['row_index'] ?? 0),
                'image' => $token,
            ];
            $kept[] = $row;
        }

        return [
            'valid_rows' => $kept,
            'duplicate_rows' => $duplicates,
            'warnings' => $warnings,
        ];
    }

    /**
     * @param array<int, array{row_index:int, image:string}> $seenRows
     * @param array<string, mixed> $row
     */
    private function sameBatchDuplicate(array $seenRows, string $token, array $row): ?string
    {
        foreach ($seenRows as $prior) {
            if ($prior['image'] === $token && $token !== 'unknown') {
                return 'Duplikat dengan baris #' . $prior['row_index'] . ' pada berkas ini.';
            }
        }

        return null;
    }

    /**
     * @param array<int, array{id:int, active:bool, image:string}> $candidates
     * @param array<string, mixed> $row
     */
    private function unverifiableImageWarning(array $candidates, string $token, array $row): ?string
    {
        foreach ($candidates as $candidate) {
            if ($candidate['image'] === 'unknown' || $token === 'unknown') {
                return 'Soal #' . (int)($row['row_index'] ?? 0)
                    . ' mirip soal #' . $candidate['id']
                    . ' tetapi gambar tidak dapat dibandingkan otomatis. Periksa manual.';
            }
        }

        return null;
    }

    /**
     * @param array<int, array{row_index:int, image:string}> $seenRows
     * @param array<string, mixed> $row
     */
    private function unverifiableBatchWarning(array $seenRows, string $token, array $row): ?string
    {
        foreach ($seenRows as $prior) {
            if ($prior['image'] === 'unknown' || $token === 'unknown') {
                return 'Baris #' . (int)($row['row_index'] ?? 0)
                    . ' mirip baris #' . $prior['row_index']
                    . ' pada berkas ini tetapi gambar tidak dapat dibandingkan otomatis. Periksa manual.';
            }
        }

        return null;
    }

    /**
     * Indeks fingerprint bank soal untuk semua kombinasi mapel/tipe/kelas
     * yang dipakai baris import. Kelas NULL dibandingkan secara null-safe.
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<string, array<int, array{id:int, active:bool, image:string}>>
     */
    private function existingIndex(array $rows): array
    {
        $groups = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $subjectId = (int)($row['subject_id'] ?? 0);
            $type = (string)($row['question_type'] ?? '');
            if ($subjectId <= 0 || $type === '') {
                continue;
            }
            $classId = QuestionImportFingerprint::classId($row);
            $key = $subjectId . '|' . $type . '|' . ($classId ?? 'null');
            $groups[$key] = [$subjectId, $type, $classId];
        }

        if ($groups === []) {
            return [];
        }

        $questions = [];
        $stmt = $this->db->prepare(
            'SELECT id, subject_id, class_id, question_type, question_text, image_path, is_active
             FROM questions
             WHERE subject_id = ? AND question_type = ? AND class_id <=> ?'
        );
        foreach ($groups as [$subjectId, $type, $classId]) {
            $stmt->execute([$subjectId, $type, $classId]);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $question) {
                $questions[(int)$question['id']] = $question;
            }
        }

        if ($questions === []) {
            return [];
        }

        $options = QuestionFingerprint::optionsByQuestion($this->db, array_keys($questions));
        $index = [];
        foreach ($questions as $id => $question) {
            $existingOptions = [];
            foreach ($options[$id] ?? [] as $option) {
                $existingOptions[] = [
                    'option_text' => (string)$option['text'],
                    'match_text' => $option['match'] === null ? null : (string)$option['match'],
                    'is_correct' => (int)$option['correct'],
                ];
            }

            $base = QuestionImportFingerprint::base([
                'subject_id' => (int)$question['subject_id'],
                'class_id' => $question['class_id'] === null ? null : (int)$question['class_id'],
                'question_type' => (string)$question['question_type'],
                'question_text' => (string)$question['question_text'],
                'options' => $existingOptions,
            ]);

            $index[$base][] = [
                'id' => $id,
                'active' => (int)$question['is_active'] === 1,
                'image' => QuestionImportFingerprint::existingImageToken(
                    $question['image_path'] === null ? null : (string)$question['image_path'],
                    $this->imageStorageDir
                ),
            ];
        }

        return $index;
    }
}
