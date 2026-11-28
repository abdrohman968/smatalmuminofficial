-- Tambah kolom class_id (opsional) pada tabel questions agar soal dapat dikelompokkan per kelas di dalam folder mapel.
ALTER TABLE questions
    ADD COLUMN class_id BIGINT UNSIGNED NULL AFTER subject_id,
    ADD INDEX idx_questions_subject_class (subject_id, class_id),
    ADD CONSTRAINT fk_questions_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL;
