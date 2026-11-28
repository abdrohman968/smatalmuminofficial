-- Klasifikasi mata pelajaran: kurikulum Dinas/Umum atau Pesantren.
-- Satu baris mapel hanya masuk satu grup; mapel ganda dibuat dengan kode berbeda.
ALTER TABLE subjects
    ADD COLUMN curriculum_group ENUM('dinas', 'pesantren') NOT NULL DEFAULT 'dinas' AFTER name,
    ADD INDEX idx_subjects_curriculum_group (curriculum_group);
