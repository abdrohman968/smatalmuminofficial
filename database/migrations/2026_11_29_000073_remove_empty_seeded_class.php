<?php

declare(strict_types=1);

/**
 * Kelas seeder lama XII-MIPA-1 sering kosong tetapi tetap muncul di dropdown.
 * Hapus hanya bila tidak ada wali kelas, siswa, ujian, soal, atau mapel yang memakainya.
 */

return static function (PDO $db): void {
    $stmt = $db->prepare(
        "SELECT id, homeroom_teacher_id FROM classes
         WHERE name = 'XII-MIPA-1' AND academic_year = '2026/2027' LIMIT 1"
    );
    $stmt->execute();
    $class = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($class === false) {
        return;
    }

    $classId = (int)$class['id'];
    if ((int)($class['homeroom_teacher_id'] ?? 0) > 0) {
        return;
    }

    $references = [
        'students' => 'class_id',
        'exam_classes' => 'class_id',
        'questions' => 'class_id',
        'subjects' => 'class_id',
    ];

    foreach ($references as $table => $column) {
        $check = $db->prepare("SELECT COUNT(*) FROM {$table} WHERE {$column} = ?");
        $check->execute([$classId]);
        if ((int)$check->fetchColumn() > 0) {
            return;
        }
    }

    $delete = $db->prepare('DELETE FROM classes WHERE id = ?');
    $delete->execute([$classId]);
};
