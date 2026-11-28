<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use App\Core\HttpException;

/**
 * Pembatasan akses guru berdasarkan mapel yang diampu (tabel teacher_subjects).
 * Admin bebas akses (null); guru dibatasi pada daftar mapelnya (bisa kosong).
 */
final class TeacherScope
{
    /** null = admin / tanpa batas; array = daftar subject_id guru (bisa kosong). */
    public static function subjectIds(PDO $db, int $userId, string $role): ?array
    {
        if ($role !== 'teacher') {
            return null;
        }

        $stmt = $db->prepare(
            'SELECT ts.subject_id
             FROM teacher_subjects ts
             JOIN teachers t ON t.id = ts.teacher_id
             WHERE t.user_id = ?'
        );
        $stmt->execute([$userId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Fragment WHERE + params untuk memfilter ujian sesuai mapel guru. */
    public static function examWhere(PDO $db, int $userId, string $role, string $column = 'e.subject_id'): array
    {
        $ids = self::subjectIds($db, $userId, $role);
        if ($ids === null) {
            return ['', []];
        }
        if ($ids === []) {
            return ['1 = 0', []];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));

        return ["{$column} IN ({$in})", $ids];
    }

    /** Daftar id kelas tempat guru menjadi wali kelas (bisa kosong). */
    public static function homeroomClassIds(PDO $db, int $userId, string $role): array
    {
        if ($role !== 'teacher') {
            return [];
        }

        $stmt = $db->prepare(
            'SELECT c.id FROM classes c JOIN teachers t ON t.id = c.homeroom_teacher_id WHERE t.user_id = ?'
        );
        $stmt->execute([$userId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Wali kelas boleh melihat leger kelasnya lintas mapel. */
    public static function isHomeroomOf(PDO $db, int $classId, int $userId, string $role): bool
    {
        if ($role !== 'teacher') {
            return true;
        }

        return in_array($classId, self::homeroomClassIds($db, $userId, $role), true);
    }

    /** Guru hanya boleh menyentuh ujian dengan mapel yang diampu. */
    public static function assertExamAccess(PDO $db, int $examId, int $userId, string $role): void
    {
        if ($role !== 'teacher') {
            return;
        }

        $stmt = $db->prepare('SELECT subject_id FROM exams WHERE id = ?');
        $stmt->execute([$examId]);
        $subjectId = (int)($stmt->fetchColumn() ?: 0);

        if (in_array($subjectId, self::subjectIds($db, $userId, $role) ?? [], true)) {
            return;
        }

        throw new HttpException(403, 'Anda tidak mengampu mapel ujian ini.');
    }
}
