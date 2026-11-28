-- Wali kelas: guru yang bertanggung jawab atas satu kelas.
-- Boleh melihat leger nilai kelasnya lintas mapel (untuk nilai akhir).
ALTER TABLE classes
  ADD COLUMN homeroom_teacher_id BIGINT UNSIGNED NULL AFTER major_id,
  ADD INDEX idx_classes_homeroom (homeroom_teacher_id),
  ADD CONSTRAINT fk_classes_homeroom
    FOREIGN KEY (homeroom_teacher_id) REFERENCES teachers(id) ON DELETE SET NULL;

INSERT INTO schema_migrations (version, executed_at)
VALUES ('2026_11_14_000002_add_homeroom_teacher.sql', UTC_TIMESTAMP())
ON DUPLICATE KEY UPDATE executed_at = executed_at;
