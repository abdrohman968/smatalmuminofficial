-- Fitur CBT lanjutan: batas percobaan ujian (remedial terkontrol), mode latihan,
-- topik bank soal, dan pemetaan mapel yang diampu guru (untuk pembatasan akses).

ALTER TABLE exams
    ADD COLUMN max_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 1 AFTER duration_minutes,
    ADD COLUMN is_practice TINYINT(1) NOT NULL DEFAULT 0 AFTER show_explanation;

ALTER TABLE questions
    ADD COLUMN topic VARCHAR(120) NULL DEFAULT NULL AFTER difficulty;

CREATE TABLE IF NOT EXISTS teacher_subjects (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  teacher_id BIGINT UNSIGNED NOT NULL,
  subject_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_teacher_subjects_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
  CONSTRAINT fk_teacher_subjects_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
  UNIQUE KEY uq_teacher_subject (teacher_id, subject_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Multi-percobaan ujian: satu baris sesi per percobaan (drop unik exam_id+student_id).
ALTER TABLE exam_sessions DROP INDEX uq_exam_student;
