<?php

declare(strict_types=1);

/**
 * Ujian Tasmi': hari pelaksanaan berkuota dan pendaftaran siswa.
 *
 * Admin/guru menetapkan satu atau beberapa hari pelaksanaan (slot) pada sebuah
 * jadwal ujian, masing-masing dengan kuota. Siswa memilih satu juz dan satu
 * hari selama kuota hari itu masih tersedia. Hasil ujian (nilai angka, nilai
 * sikap, dan catatan) disimpan pada pendaftaran setelah dinilai guru/murrobi.
 *
 * @return callable(PDO): void
 */

return static function (PDO $db): void {
    $db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `tasmi_exam_slots` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `schedule_id` bigint unsigned NOT NULL,
  `scheduled_at` datetime NOT NULL,
  `quota` smallint unsigned NOT NULL DEFAULT '0',
  `location` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tasmi_slot_schedule` (`schedule_id`,`scheduled_at`),
  CONSTRAINT `fk_tasmi_slot_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `tasmi_schedules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    $db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `tasmi_registrations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `schedule_id` bigint unsigned NOT NULL,
  `slot_id` bigint unsigned NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `juz` tinyint unsigned NOT NULL,
  `status` enum('registered','graded','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'registered',
  `score` decimal(5,2) DEFAULT NULL,
  `attitude_score` decimal(5,2) DEFAULT NULL,
  `predicate` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `graded_by` bigint unsigned DEFAULT NULL,
  `graded_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_tasmi_registration` (`schedule_id`,`student_id`),
  KEY `idx_tasmi_reg_student` (`student_id`,`created_at`),
  KEY `idx_tasmi_reg_slot` (`slot_id`),
  CONSTRAINT `fk_tasmi_reg_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `tasmi_schedules` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tasmi_reg_slot` FOREIGN KEY (`slot_id`) REFERENCES `tasmi_exam_slots` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tasmi_reg_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tasmi_reg_grader` FOREIGN KEY (`graded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
};