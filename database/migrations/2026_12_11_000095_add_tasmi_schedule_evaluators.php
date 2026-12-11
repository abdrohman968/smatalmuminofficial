<?php

declare(strict_types=1);

/**
 * Guru penilai berkuota pada satu jadwal ujian tasmi'.
 *
 * Sebelumnya satu jadwal hanya punya satu `examiner_teacher_id`. Sekarang
 * sebuah jadwal dapat memuat beberapa guru penilai (per gelombang), masing-
 * masing dengan kuota peserta. Siswa memilih salah satu guru penilai saat
 * mendaftar dan kuota dijaga atomik pada repository.
 *
 * Aditif dan idempoten: tabel baru, kolom `evaluator_id` pada pendaftaran,
 * serta backfill dari examiner lama agar data yang sudah ada tetap terbaca.
 *
 * @return callable(PDO): void
 */

return static function (PDO $db): void {
    $db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `tasmi_schedule_evaluators` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `schedule_id` bigint unsigned NOT NULL,
  `teacher_id` bigint unsigned NOT NULL,
  `quota` smallint unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_tasmi_evaluator` (`schedule_id`,`teacher_id`),
  KEY `idx_tasmi_evaluator_schedule` (`schedule_id`),
  KEY `fk_tasmi_evaluator_teacher` (`teacher_id`),
  CONSTRAINT `fk_tasmi_evaluator_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `tasmi_schedules` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tasmi_evaluator_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    $columnCheck = $db->prepare(
        'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $columnCheck->execute(['tasmi_registrations', 'evaluator_id']);
    if ((int)$columnCheck->fetchColumn() === 0) {
        $db->exec(
            'ALTER TABLE `tasmi_registrations`
             ADD COLUMN `evaluator_id` bigint unsigned DEFAULT NULL AFTER `slot_id`'
        );
    }

    $indexCheck = $db->prepare(
        'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
    );
    $indexCheck->execute(['tasmi_registrations', 'idx_tasmi_reg_evaluator']);
    if ((int)$indexCheck->fetchColumn() === 0) {
        $db->exec('ALTER TABLE `tasmi_registrations` ADD KEY `idx_tasmi_reg_evaluator` (`evaluator_id`)');
    }

    $fkCheck = $db->prepare(
        'SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?'
    );
    $fkCheck->execute(['tasmi_registrations', 'fk_tasmi_reg_evaluator']);
    if ((int)$fkCheck->fetchColumn() === 0) {
        $db->exec(
            'ALTER TABLE `tasmi_registrations`
             ADD CONSTRAINT `fk_tasmi_reg_evaluator`
             FOREIGN KEY (`evaluator_id`) REFERENCES `tasmi_schedule_evaluators` (`id`) ON DELETE SET NULL'
        );
    }

    // Backfill: examiner tunggal lama menjadi guru penilai pertama (kuota bebas).
    $db->exec(<<<'SQL'
INSERT INTO `tasmi_schedule_evaluators` (`schedule_id`, `teacher_id`, `quota`)
SELECT sc.`id`, sc.`examiner_teacher_id`, 0
FROM `tasmi_schedules` sc
LEFT JOIN `tasmi_schedule_evaluators` e
       ON e.`schedule_id` = sc.`id` AND e.`teacher_id` = sc.`examiner_teacher_id`
WHERE sc.`examiner_teacher_id` IS NOT NULL
  AND e.`id` IS NULL
SQL);

    // Pendaftaran lama tanpa evaluator diarahkan ke evaluator pertama jadwalnya.
    $db->exec(<<<'SQL'
UPDATE `tasmi_registrations` r
SET r.`evaluator_id` = (
    SELECT e.`id`
    FROM `tasmi_schedule_evaluators` e
    WHERE e.`schedule_id` = r.`schedule_id`
    ORDER BY e.`id` ASC
    LIMIT 1
)
WHERE r.`evaluator_id` IS NULL
SQL);
};
