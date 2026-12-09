<?php

declare(strict_types=1);

/**
 * Modul Tasmi': pencatatan setoran hafalan Al-Qur'an dan jadwal/ujian tasmi'.
 *
 * Semua tabel baru dan aditif; tidak mengubah tabel yang sudah ada. Nilai
 * `juz` disimpan hasil turunan surah/ayat di aplikasi agar konsisten dengan
 * pemetaan juz standar, sementara `score` boleh kosong untuk setoran siswa
 * yang belum diverifikasi guru.
 *
 * @return callable(PDO): void
 */

return static function (PDO $db): void {
    $db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `tasmi_schedules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('tasmi','ujian') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'tasmi',
  `scheduled_at` datetime NOT NULL,
  `location` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `class_id` bigint unsigned DEFAULT NULL,
  `examiner_teacher_id` bigint unsigned DEFAULT NULL,
  `is_public` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('draft','published','done','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tasmi_schedule_date` (`status`, `scheduled_at`),
  KEY `idx_tasmi_schedule_public` (`is_public`, `status`, `scheduled_at`),
  KEY `fk_tasmi_schedule_class` (`class_id`),
  KEY `fk_tasmi_schedule_examiner` (`examiner_teacher_id`),
  KEY `fk_tasmi_schedule_creator` (`created_by`),
  CONSTRAINT `fk_tasmi_schedule_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tasmi_schedule_examiner` FOREIGN KEY (`examiner_teacher_id`) REFERENCES `teachers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tasmi_schedule_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    $db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `tasmi_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint unsigned NOT NULL,
  `schedule_id` bigint unsigned DEFAULT NULL,
  `teacher_id` bigint unsigned DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `source` enum('guru','siswa') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'guru',
  `type` enum('setoran','murojaah','ujian') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'setoran',
  `surah_number` tinyint unsigned NOT NULL,
  `surah_name` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ayah_start` smallint unsigned NOT NULL,
  `ayah_end` smallint unsigned NOT NULL,
  `juz` tinyint unsigned NOT NULL,
  `score` decimal(5,2) DEFAULT NULL,
  `predicate` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `verification_note` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pending','verified','rejected') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `submitted_at` date NOT NULL,
  `verified_by` bigint unsigned DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tasmi_student_date` (`student_id`, `submitted_at`),
  KEY `idx_tasmi_status_date` (`status`, `submitted_at`),
  KEY `idx_tasmi_teacher_date` (`teacher_id`, `submitted_at`),
  KEY `idx_tasmi_schedule` (`schedule_id`),
  KEY `fk_tasmi_student` (`student_id`),
  KEY `fk_tasmi_creator` (`created_by`),
  KEY `fk_tasmi_verifier` (`verified_by`),
  CONSTRAINT `fk_tasmi_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tasmi_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `tasmi_schedules` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tasmi_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tasmi_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tasmi_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    // Jaga kompatibilitas bila tabel dibuat manual tanpa kolom verifikasi.
    $columns = [
        'verification_note' => 'varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `notes`',
    ];
    $check = $db->prepare(
        'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    foreach ($columns as $column => $definition) {
        $check->execute(['tasmi_records', $column]);
        if ((int)$check->fetchColumn() === 0) {
            $db->exec("ALTER TABLE `tasmi_records` ADD COLUMN `{$column}` {$definition}");
        }
    }
};
