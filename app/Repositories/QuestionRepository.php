<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;
use App\Core\Database;
use App\Support\QuestionTypes;

final class QuestionRepository
{
    public function __construct(private PDO $db) {}

    public function paginate(
        int $page = 1,
        int $perPage = 15,
        ?string $search = null,
        ?int $subjectId = null,
        ?string $questionType = null,
        ?string $difficulty = null,
        ?int $isActive = null,
        ?int $createdBy = null,
        ?string $topic = null,
        int|array|null $classId = null
    ): array {
        $offset = max(0, ($page - 1) * $perPage);
        [$where, $params] = $this->buildWhere($search, $subjectId, $questionType, $difficulty, $isActive, $createdBy, null, $topic, $classId);

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        $typeOrder = $this->typeOrderSql();

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM questions q {$whereClause}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $sql = "SELECT q.id, q.subject_id, q.class_id, q.created_by, q.question_type, q.question_text,
                        q.image_path, q.explanation, q.topic, q.default_points, q.difficulty, q.is_active,
                        q.created_at, q.updated_at,
                        s.name AS subject_name, s.code AS subject_code,
                        COALESCE(qc.name, c.name) AS class_name, m.name AS major_name,
                        u_creator.full_name AS creator_name,
                        (SELECT GROUP_CONCAT(u2.full_name SEPARATOR ', ')
                           FROM teacher_subjects ts2
                           JOIN teachers t2 ON t2.id = ts2.teacher_id
                           JOIN users u2 ON u2.id = t2.user_id
                           WHERE ts2.subject_id = s.id AND u2.is_active = 1) AS guru_mapel,
                        (SELECT COUNT(*) FROM question_options qo WHERE qo.question_id = q.id) AS options_count,
                        (SELECT GROUP_CONCAT(qo.option_key ORDER BY qo.option_key SEPARATOR ', ')
                           FROM question_options qo WHERE qo.question_id = q.id AND qo.is_correct = 1) AS correct_key,
                        (SELECT COUNT(*) FROM exam_question_pool eqp WHERE eqp.question_id = q.id) AS usage_count
                FROM questions q
                JOIN subjects s ON s.id = q.subject_id
                LEFT JOIN classes qc ON qc.id = q.class_id
                LEFT JOIN classes c ON c.id = s.class_id
                LEFT JOIN majors m ON m.id = s.major_id
                JOIN users u_creator ON u_creator.id = q.created_by
                {$whereClause}
                ORDER BY {$typeOrder} ASC, q.id ASC
                LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'data' => $data,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => (int)ceil($total / max(1, $perPage)),
        ];
    }

    /**
     * Ambil seluruh baris yang cocok untuk ekspor (tanpa pagination).
     *
     * @param array<int, int>|null $ids Batasi ke ID tertentu (hasil pilihan massal).
     * @return array<int, array<string, mixed>>
     */
    public function exportRows(
        ?string $search = null,
        ?int $subjectId = null,
        ?string $questionType = null,
        ?int $isActive = null,
        ?int $createdBy = null,
        ?array $ids = null
    ): array {
        [$where, $params] = $this->buildWhere($search, $subjectId, $questionType, null, $isActive, $createdBy, $ids);
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        $typeOrder = $this->typeOrderSql();

        $sql = "SELECT q.id, q.question_type, q.question_text, q.explanation, q.topic,
                       s.code AS subject_code, s.name AS subject_name
                FROM questions q
                JOIN subjects s ON s.id = q.subject_id
                {$whereClause}
                ORDER BY {$typeOrder} ASC, q.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($rows === []) {
            return [];
        }

        $questionIds = array_map(static fn(array $row): int => (int)$row['id'], $rows);
        $placeholders = implode(',', array_fill(0, count($questionIds), '?'));
        $optStmt = $this->db->prepare(
            "SELECT question_id, option_key, option_text, match_text, is_correct
             FROM question_options
             WHERE question_id IN ({$placeholders})
             ORDER BY id ASC"
        );
        $optStmt->execute($questionIds);

        $options = [];
        foreach ($optStmt->fetchAll(PDO::FETCH_ASSOC) as $option) {
            $options[(int)$option['question_id']][] = $option;
        }
        foreach ($rows as &$row) {
            $row['options'] = $options[(int)$row['id']] ?? [];
        }
        unset($row);

        return $rows;
    }

    private function typeOrderSql(): string
    {
        $cases = [];
        foreach (QuestionTypes::SORT_ORDER as $type => $rank) {
            $cases[] = 'WHEN q.question_type = ' . $this->db->quote((string)$type) . ' THEN ' . (int)$rank;
        }

        return 'CASE ' . implode(' ', $cases) . ' ELSE 99 END';
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, mixed>}
     */
    private function buildWhere(
        ?string $search,
        ?int $subjectId,
        ?string $questionType,
        ?string $difficulty,
        ?int $isActive,
        ?int $createdBy,
        ?array $ids = null,
        ?string $topic = null,
        int|array|null $classId = null
    ): array {
        $where = [];
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $where[] = '(q.question_text LIKE ? OR q.explanation LIKE ?)';
            $searchTerm = '%' . trim($search) . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        if ($subjectId !== null && $subjectId > 0) {
            $where[] = 'q.subject_id = ?';
            $params[] = $subjectId;
        }

        if (is_array($classId)) {
            // Filter banyak kelas (folder gabungan kelas sejajar).
            $classIds = array_values(array_unique(array_filter(
                array_map('intval', $classId),
                static fn(int $value): bool => $value > 0
            )));
            if ($classIds !== []) {
                $placeholders = implode(',', array_fill(0, count($classIds), '?'));
                $where[] = "q.class_id IN ({$placeholders})";
                $params = [...$params, ...$classIds];
            }
        } elseif ($classId !== null) {
            if ($classId === 0) {
                $where[] = 'q.class_id IS NULL';
            } elseif ($classId > 0) {
                $where[] = 'q.class_id = ?';
                $params[] = $classId;
            }
        }

        if ($questionType !== null && in_array($questionType, QuestionTypes::ALL, true)) {
            $where[] = 'q.question_type = ?';
            $params[] = $questionType;
        }

        if ($difficulty !== null && in_array($difficulty, ['easy', 'medium', 'hard'], true)) {
            $where[] = 'q.difficulty = ?';
            $params[] = $difficulty;
        }

        if ($topic !== null && trim($topic) !== '') {
            $where[] = 'q.topic = ?';
            $params[] = trim($topic);
        }

        if ($isActive !== null) {
            $where[] = 'q.is_active = ?';
            $params[] = $isActive;
        }

        if ($createdBy !== null && $createdBy > 0) {
            $where[] = 'q.created_by = ?';
            $params[] = $createdBy;
        }

        if ($ids !== null) {
            $cleanIds = array_values(array_filter(array_map('intval', $ids), static fn(int $value): bool => $value > 0));
            if ($cleanIds === []) {
                $where[] = '1 = 0';
            } else {
                $where[] = 'q.id IN (' . implode(',', array_fill(0, count($cleanIds), '?')) . ')';
                foreach ($cleanIds as $cleanId) {
                    $params[] = $cleanId;
                }
            }
        }

        return [$where, $params];
    }


    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT q.*, s.name AS subject_name, s.code AS subject_code, u.full_name AS creator_name,
                    (SELECT COUNT(*) FROM exam_question_pool eqp WHERE eqp.question_id = q.id) AS usage_count
             FROM questions q
             JOIN subjects s ON s.id = q.subject_id
             JOIN users u ON u.id = q.created_by
             WHERE q.id = ?
             LIMIT 1"
        );
        $stmt->execute([$id]);
        $question = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$question) {
            return null;
        }

        // Attach seluruh opsi (semua tipe soal yang memakai opsi)
        $optStmt = $this->db->prepare(
            "SELECT id, option_key, option_text, match_text, is_correct
             FROM question_options
             WHERE question_id = ?
             ORDER BY id ASC"
        );
        $optStmt->execute([$id]);
        $question['options'] = $optStmt->fetchAll(PDO::FETCH_ASSOC);

        return $question;
    }

    public function create(array $data, array $options = []): int
    {
        return Database::transaction(function (PDO $db) use ($data, $options): int {
            $stmt = $db->prepare(
                "INSERT INTO questions (subject_id, class_id, created_by, question_type, question_text, image_path, explanation, topic, default_points, difficulty, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $data['subject_id'],
                !empty($data['class_id']) ? (int)$data['class_id'] : null,
                $data['created_by'],
                $data['question_type'],
                $data['question_text'],
                $data['image_path'] ?? null,
                $data['explanation'] ?? null,
                $data['topic'] ?? null,
                $data['default_points'] ?? 1.0,
                $data['difficulty'] ?? null,
                $data['is_active'] ?? 1,
            ]);

            $questionId = (int)$db->lastInsertId();

            if (!empty($options)) {
                $optStmt = $db->prepare(
                    "INSERT INTO question_options (question_id, option_key, option_text, match_text, is_correct)
                     VALUES (?, ?, ?, ?, ?)"
                );
                foreach ($options as $opt) {
                    $matchText = trim((string)($opt['match_text'] ?? ''));
                    $optStmt->execute([
                        $questionId,
                        strtoupper(trim((string)$opt['option_key'])),
                        (string)$opt['option_text'],
                        $matchText !== '' ? $matchText : null,
                        !empty($opt['is_correct']) ? 1 : 0,
                    ]);
                }
            }

            return $questionId;
        });
    }

    public function update(int $id, array $data, ?array $options = null): bool
    {
        return Database::transaction(function (PDO $db) use ($id, $data, $options): bool {
            $fields = [];
            $params = [];

            $allowed = ['subject_id', 'class_id', 'question_type', 'question_text', 'image_path', 'explanation', 'topic', 'default_points', 'difficulty', 'is_active'];
            foreach ($allowed as $field) {
                if (array_key_exists($field, $data)) {
                    $fields[] = "{$field} = ?";
                    $params[] = $data[$field];
                }
            }

            if (!empty($fields)) {
                $params[] = $id;
                $sql = "UPDATE questions SET " . implode(', ', $fields) . ", updated_at = CURRENT_TIMESTAMP WHERE id = ?";
                $stmt = $db->prepare($sql);
                $stmt->execute($params);
            }

            if ($options !== null) {
                // Delete existing options and insert updated ones
                $delStmt = $db->prepare("DELETE FROM question_options WHERE question_id = ?");
                $delStmt->execute([$id]);

                $optStmt = $db->prepare(
                    "INSERT INTO question_options (question_id, option_key, option_text, match_text, is_correct)
                     VALUES (?, ?, ?, ?, ?)"
                );
                foreach ($options as $opt) {
                    $matchText = trim((string)($opt['match_text'] ?? ''));
                    $optStmt->execute([
                        $id,
                        strtoupper(trim((string)$opt['option_key'])),
                        (string)$opt['option_text'],
                        $matchText !== '' ? $matchText : null,
                        !empty($opt['is_correct']) ? 1 : 0,
                    ]);
                }
            }

            return true;
        });
    }

    public function deleteOrDeactivate(int $id): string
    {
        // If question is used in exam_question_pool or exam_session_questions, deactivate instead of delete
        $poolStmt = $this->db->prepare("SELECT COUNT(*) FROM exam_question_pool WHERE question_id = ?");
        $poolStmt->execute([$id]);
        $poolCount = (int)$poolStmt->fetchColumn();

        $sessionStmt = $this->db->prepare("SELECT COUNT(*) FROM exam_session_questions WHERE question_id = ?");
        $sessionStmt->execute([$id]);
        $sessionCount = (int)$sessionStmt->fetchColumn();

        if ($poolCount > 0 || $sessionCount > 0) {
            $stmt = $this->db->prepare("UPDATE questions SET is_active = 0, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$id]);
            return 'deactivated';
        }

        // Safe to hard delete because not referenced by active exams/sessions
        $delOpt = $this->db->prepare("DELETE FROM question_options WHERE question_id = ?");
        $delOpt->execute([$id]);

        $delQ = $this->db->prepare("DELETE FROM questions WHERE id = ?");
        $delQ->execute([$id]);

        return 'deleted';
    }

    public function toggleStatus(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE questions SET is_active = IF(is_active = 1, 0, 1), updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Cari soal yang masih terpasang di pool ujian berstatus published.
     *
     * @param array<int, int> $ids
     * @return array<int, array{id:int,question_text:string,exams:array<int, array{id:int,title:string}>}>
     */
    public function findPublishedExamConflicts(array $ids, ?int $createdBy = null): array
    {
        $cleanIds = array_values(array_filter(array_map('intval', $ids), static fn(int $value): bool => $value > 0));
        if ($cleanIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $params = $cleanIds;
        $ownerSql = '';
        if ($createdBy !== null && $createdBy > 0) {
            $ownerSql = ' AND q.created_by = ?';
            $params[] = $createdBy;
        }

        $stmt = $this->db->prepare(
            "SELECT q.id AS question_id, q.question_text, e.id AS exam_id, e.title AS exam_title
             FROM questions q
             JOIN exam_question_pool p ON p.question_id = q.id
             JOIN exams e ON e.id = p.exam_id
             WHERE q.id IN ({$placeholders}) AND e.status = 'published'{$ownerSql}
             ORDER BY e.id ASC, q.id ASC"
        );
        $stmt->execute($params);

        $conflicts = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $qid = (int)$row['question_id'];
            if (!isset($conflicts[$qid])) {
                $conflicts[$qid] = [
                    'id' => $qid,
                    'question_text' => mb_substr((string)$row['question_text'], 0, 80),
                    'exams' => [],
                ];
            }
            $conflicts[$qid]['exams'][(int)$row['exam_id']] = [
                'id' => (int)$row['exam_id'],
                'title' => (string)$row['exam_title'],
            ];
        }

        foreach ($conflicts as &$conflict) {
            $conflict['exams'] = array_values($conflict['exams']);
        }
        unset($conflict);

        return array_values($conflicts);
    }

    /**
     * Aktifkan/nonaktifkan banyak soal sekaligus.
     *
     * @param array<int, int> $ids
     */
    public function setActiveMany(array $ids, int $active, ?int $createdBy = null): int
    {
        $cleanIds = array_values(array_filter(array_map('intval', $ids), static fn(int $value): bool => $value > 0));
        if ($cleanIds === []) {
            return 0;
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $params = [$active === 1 ? 1 : 0];
        foreach ($cleanIds as $cleanId) {
            $params[] = $cleanId;
        }

        $sql = "UPDATE questions SET is_active = ?, updated_at = CURRENT_TIMESTAMP WHERE id IN ({$placeholders})";
        if ($createdBy !== null && $createdBy > 0) {
            $sql .= ' AND created_by = ?';
            $params[] = $createdBy;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount();
    }

    /**
     * Hapus banyak soal; soal yang sudah dipakai ujian otomatis diarsipkan.
     *
     * @param array<int, int> $ids
     * @return array{deleted: int, deactivated: int, skipped: int}
     */
    public function deleteMany(array $ids, ?int $createdBy = null): array
    {
        $result = ['deleted' => 0, 'deactivated' => 0, 'skipped' => 0];

        foreach (array_unique(array_map('intval', $ids)) as $id) {
            if ($id <= 0) {
                continue;
            }

            $question = $this->find($id);
            if ($question === null) {
                $result['skipped']++;
                continue;
            }
            if ($createdBy !== null && $createdBy > 0 && (int)$question['created_by'] !== $createdBy) {
                $result['skipped']++;
                continue;
            }

            $action = $this->deleteOrDeactivate($id);
            if ($action === 'deleted') {
                $result['deleted']++;
            } else {
                $result['deactivated']++;
            }
        }

        return $result;
    }

    /**
     * Ringkasan satu baris per mata pelajaran aktif untuk halaman folder
     * Bank Soal. Bila $createdBy diisi, hitungan hanya mencakup soal milik
     * pengguna tersebut (dipakai untuk tampilan guru).
     *
     * @return array<int, array<string, mixed>>
     */
    public function subjectSummaries(
        ?int $createdBy = null,
        ?string $search = null,
        ?int $subjectId = null,
        int|array|null $classId = null,
        ?string $group = null
    ): array {
        $join = 'LEFT JOIN questions q ON q.subject_id = s.id';
        $params = [];

        if ($createdBy !== null && $createdBy > 0) {
            $join .= ' AND q.created_by = ?';
            $params[] = $createdBy;
        }

        $where = ['s.is_active = 1'];

        $search = $search !== null ? trim($search) : null;
        if ($search !== null && $search !== '') {
            $where[] = '(s.name LIKE ? OR s.code LIKE ?)';
            $term = '%' . $search . '%';
            $params[] = $term;
            $params[] = $term;
        }

        if ($subjectId !== null && $subjectId > 0) {
            $where[] = 's.id = ?';
            $params[] = $subjectId;
        }

        if (is_array($classId)) {
            // Filter kelompok kelas sejajar (banyak id).
            $classIds = array_values(array_unique(array_filter(
                array_map('intval', $classId),
                static fn(int $value): bool => $value > 0
            )));
            if ($classIds !== []) {
                $placeholders = implode(',', array_fill(0, count($classIds), '?'));
                $where[] = "s.class_id IN ({$placeholders})";
                $params = [...$params, ...$classIds];
            }
        } elseif ($classId !== null && $classId > 0) {
            $where[] = 's.class_id = ?';
            $params[] = $classId;
        }

        if ($group !== null && $group !== '') {
            $where[] = 's.curriculum_group = ?';
            $params[] = \App\Core\SubjectGroup::normalize($group);
        }

        $typeColumns = '';
        foreach (QuestionTypes::ALL as $type) {
            $typeColumns .= ",\n                       COALESCE(SUM(q.question_type = '{$type}'), 0) AS {$type}_count";
        }

        $sql = "SELECT s.id, s.code, s.name, s.curriculum_group, s.class_id, s.is_active,
                       m.name AS major_name, c.name AS class_name,
                       GROUP_CONCAT(DISTINCT u.full_name ORDER BY u.full_name SEPARATOR ', ') AS creator_names,
                       (SELECT GROUP_CONCAT(u2.full_name ORDER BY u2.full_name SEPARATOR ' | ')
                          FROM teacher_subjects ts2
                          JOIN teachers t2 ON t2.id = ts2.teacher_id
                          JOIN users u2 ON u2.id = t2.user_id
                         WHERE ts2.subject_id = s.id AND u2.is_active = 1) AS teacher_names,
                       COUNT(q.id) AS question_count,
                       COALESCE(SUM(q.is_active = 1), 0) AS active_count,
                       MIN(q.created_at) AS first_question_at,
                       MAX(q.updated_at) AS last_updated
                       {$typeColumns}
                FROM subjects s
                LEFT JOIN majors m ON m.id = s.major_id
                LEFT JOIN classes c ON c.id = s.class_id
                {$join}
                LEFT JOIN users u ON u.id = q.created_by
                WHERE " . implode(' AND ', $where) . "
                GROUP BY s.id, s.code, s.name, s.curriculum_group, s.class_id, s.is_active, m.name, c.name
                ORDER BY s.curriculum_group ASC, s.name ASC, s.code ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ringkasan kelompok soal per kelas di dalam satu folder mata pelajaran.
     *
     * @return array<int, array<string, mixed>>
     */
    public function classSummaries(int $subjectId, ?int $createdBy = null): array
    {
        $where = ['q.subject_id = ?'];
        $params = [$subjectId];
        if ($createdBy !== null) {
            $where[] = 'q.created_by = ?';
            $params[] = $createdBy;
        }

        $sql = "SELECT COALESCE(q.class_id, 0) AS class_id,
                       COALESCE(c.name, 'Umum (Tanpa Kelas)') AS class_name,
                       COUNT(q.id) AS question_count,
                       COALESCE(SUM(q.is_active = 1), 0) AS active_count,
                       MAX(q.updated_at) AS last_updated
                FROM questions q
                LEFT JOIN classes c ON c.id = q.class_id
                WHERE " . implode(' AND ', $where) . "
                GROUP BY COALESCE(q.class_id, 0), COALESCE(c.name, 'Umum (Tanpa Kelas)')
                -- MIN() keeps the sort key an aggregate so only_full_group_by accepts it
                ORDER BY (MIN(COALESCE(q.class_id, 0)) = 0) ASC, class_name ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
