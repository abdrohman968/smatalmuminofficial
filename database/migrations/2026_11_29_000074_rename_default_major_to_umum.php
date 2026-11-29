<?php

declare(strict_types=1);

/**
 * Jurusan bawaan dipakai sebagai kategori umum, bukan peminatan MIPA.
 * Rename baris lama supaya kelas, mapel, dan pendaftar PPDB yang sudah
 * merujuk ke jurusan itu tetap terhubung. Bila kedua kode ada, referensi
 * MIPA dipindah ke UMUM sebelum baris MIPA dihapus.
 */

return static function (PDO $db): void {
    $umumStmt = $db->prepare("SELECT id FROM majors WHERE code = 'UMUM' LIMIT 1");
    $umumStmt->execute();
    $umumId = (int)$umumStmt->fetchColumn();

    $mipaStmt = $db->prepare("SELECT id FROM majors WHERE code = 'MIPA' LIMIT 1");
    $mipaStmt->execute();
    $mipaId = (int)$mipaStmt->fetchColumn();

    if ($mipaId > 0 && $umumId === 0) {
        $db->exec("UPDATE majors SET code = 'UMUM', name = 'Umum', is_active = 1 WHERE code = 'MIPA'");
        return;
    }

    if ($mipaId > 0 && $umumId > 0) {
        foreach (['classes', 'subjects', 'ppdb_registrants'] as $table) {
            $db->prepare("UPDATE {$table} SET major_id = ? WHERE major_id = ?")
                ->execute([$umumId, $mipaId]);
        }
        $db->prepare('DELETE FROM majors WHERE id = ?')->execute([$mipaId]);
    }

    if ($umumId > 0) {
        $db->prepare("UPDATE majors SET name = 'Umum', is_active = 1 WHERE code = 'UMUM'")
            ->execute();
        return;
    }

    $db->exec("INSERT INTO majors (code, name, is_active) VALUES ('UMUM', 'Umum', 1)");
};
