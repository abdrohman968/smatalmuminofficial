<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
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

        $classMeta = $this->loadClassMetadata($rows);
        $existing = $this->existingIndex($rows, $classMeta);
        $seen = [];
        $kept = [];
        $duplicates = [];
        $warnings = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $scope = $this->rowScope($row, $classMeta);
            $base = QuestionImportFingerprint::base($row, $scope);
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
                $row['duplicate_question_id'] = isset($match['id']) ? (int)$match['id'] : 0;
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
     * Serialisasi commit import per mata pelajaran memakai GET_LOCK MySQL tanpa
     * migrasi atau unique index. Lock selalu dilepas di blok finally.
     *
     * @param array<int, array<string, mixed>> $rows
     * @return mixed
     */
    public static function withImportLocks(PDO $db, array $rows, callable $callback, int $timeoutSeconds = 10): mixed
    {
        $subjectIds = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $sid = (int)($row['subject_id'] ?? 0);
            if ($sid > 0) {
                $subjectIds[$sid] = true;
            }
        }
        $ids = array_keys($subjectIds);
        sort($ids, SORT_NUMERIC);

        $lockNames = [];
        foreach ($ids as $sid) {
            $lockNames[] = 'smat_q_import_s' . $sid;
        }
        if ($lockNames === []) {
            $lockNames[] = 'smat_q_import_global';
        }

        $acquired = [];
        $getLockStmt = $db->prepare('SELECT GET_LOCK(?, ?)');
        $releaseLockStmt = $db->prepare('SELECT RELEASE_LOCK(?)');

        try {
            foreach ($lockNames as $lockName) {
                $getLockStmt->execute([$lockName, $timeoutSeconds]);
                $locked = $getLockStmt->fetchColumn();
                if ($locked === false || $locked === null || (int)$locked !== 1) {
                    throw new HttpException(
                        409,
                        'Proses import untuk mata pelajaran ini sedang berlangsung. Tunggu beberapa detik lalu coba simpan kembali.'
                    );
                }
                $acquired[] = $lockName;
            }

            return $callback();
        } finally {
            foreach (array_reverse($acquired) as $lockName) {
                try {
                    $releaseLockStmt->execute([$lockName]);
                } catch (\Throwable) {
                    // Jangan menutupi exception utama bila release gagal.
                }
            }
        }
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array{grade_level:int, academic_year:string}>
     */
    private function loadClassMetadata(array $rows): array
    {
        $classIds = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $cid = QuestionImportFingerprint::classId($row);
            if ($cid !== null) {
                $classIds[$cid] = true;
            }
        }
        if ($classIds === []) {
            return [];
        }

        $ids = array_keys($classIds);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(
            "SELECT id, grade_level, academic_year FROM classes WHERE id IN ({$placeholders})"
        );
        $stmt->execute($ids);

        $meta = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $meta[(int)$row['id']] = [
                'grade_level' => (int)$row['grade_level'],
                'academic_year' => trim((string)$row['academic_year']),
            ];
        }

        return $meta;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<int, array{grade_level:int, academic_year:string}> $classMeta
     */
    private function rowScope(array $row, array $classMeta): string
    {
        $classId = QuestionImportFingerprint::classId($row);
        if ($classId === null) {
            return 'umum';
        }
        if (isset($classMeta[$classId])) {
            return QuestionImportFingerprint::scopeKey(
                $classMeta[$classId]['grade_level'],
                $classMeta[$classId]['academic_year'],
                $classId
            );
        }

        return QuestionImportFingerprint::scopeKey(null, null, $classId);
    }

    /**
     * Indeks fingerprint bank soal untuk semua kombinasi mapel/tipe/lingkup
     * akademik (grade_level + academic_year atau Umum).
     *
     * @param array<int, array<string, mixed>> $rows
     * @param array<int, array{grade_level:int, academic_year:string}> $classMeta
     * @return array<string, array<int, array{id:int, active:bool, image:string}>>
     */
    private function existingIndex(array $rows, array $classMeta): array
    {
        $umumGroups = [];
        $gradeGroups = [];
        $fallbackClassGroups = [];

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
            if ($classId === null) {
                $key = $subjectId . '|' . $type . '|umum';
                $umumGroups[$key] = [$subjectId, $type];
            } elseif (isset($classMeta[$classId]) && $classMeta[$classId]['grade_level'] > 0 && $classMeta[$classId]['academic_year'] !== '') {
                $grade = $classMeta[$classId]['grade_level'];
                $year = $classMeta[$classId]['academic_year'];
                $key = $subjectId . '|' . $type . '|grade:' . $grade . ':' . $year;
                $gradeGroups[$key] = [$subjectId, $type, $grade, $year];
            } else {
                $key = $subjectId . '|' . $type . '|class:' . $classId;
                $fallbackClassGroups[$key] = [$subjectId, $type, $classId];
            }
        }

        if ($umumGroups === [] && $gradeGroups === [] && $fallbackClassGroups === []) {
            return [];
        }

        $questions = [];
        if ($umumGroups !== []) {
            $stmt = $this->db->prepare(
                'SELECT q.id, q.subject_id, q.class_id, q.question_type, q.question_text, q.image_path, q.is_active,
                        NULL AS grade_level, NULL AS academic_year
                 FROM questions q
                 WHERE q.subject_id = ? AND q.question_type = ? AND q.class_id IS NULL AND q.is_active = 1'
            );
            foreach ($umumGroups as [$subjectId, $type]) {
                $stmt->execute([$subjectId, $type]);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $question) {
                    $questions[(int)$question['id']] = $question;
                }
            }
        }

        if ($gradeGroups !== []) {
            $stmt = $this->db->prepare(
                'SELECT q.id, q.subject_id, q.class_id, q.question_type, q.question_text, q.image_path, q.is_active,
                        c.grade_level, c.academic_year
                 FROM questions q
                 JOIN classes c ON c.id = q.class_id
                 WHERE q.subject_id = ? AND q.question_type = ? AND c.grade_level = ? AND c.academic_year = ? AND q.is_active = 1'
            );
            foreach ($gradeGroups as [$subjectId, $type, $grade, $year]) {
                $stmt->execute([$subjectId, $type, $grade, $year]);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $question) {
                    $questions[(int)$question['id']] = $question;
                }
            }
        }

        if ($fallbackClassGroups !== []) {
            $stmt = $this->db->prepare(
                'SELECT q.id, q.subject_id, q.class_id, q.question_type, q.question_text, q.image_path, q.is_active,
                        NULL AS grade_level, NULL AS academic_year
                 FROM questions q
                 WHERE q.subject_id = ? AND q.question_type = ? AND q.class_id = ? AND q.is_active = 1'
            );
            foreach ($fallbackClassGroups as [$subjectId, $type, $classId]) {
                $stmt->execute([$subjectId, $type, $classId]);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $question) {
                    $questions[(int)$question['id']] = $question;
                }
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

            $qClassId = $question['class_id'] === null ? null : (int)$question['class_id'];
            $qGrade = $question['grade_level'] === null ? null : (int)$question['grade_level'];
            $qYear = $question['academic_year'] === null ? null : (string)$question['academic_year'];
            $scope = QuestionImportFingerprint::scopeKey($qGrade, $qYear, $qClassId);

            $base = QuestionImportFingerprint::base([
                'subject_id' => (int)$question['subject_id'],
                'class_id' => $qClassId,
                'question_type' => (string)$question['question_type'],
                'question_text' => (string)$question['question_text'],
                'options' => $existingOptions,
            ], $scope);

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
