-- Keamanan ujian: pengikatan perangkat (1 siswa 1 perangkat), kamera pengawasan (ANBK/TKA style),
-- dan tabel snapshot kamera untuk review pengawas di Monitoring.
ALTER TABLE exams
    ADD COLUMN proctor_camera TINYINT(1) NOT NULL DEFAULT 0 AFTER max_tab_warnings;

ALTER TABLE exam_sessions
    ADD COLUMN device_hash VARCHAR(64) NULL DEFAULT NULL AFTER ip_address;

CREATE TABLE IF NOT EXISTS proctor_shots (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  session_id BIGINT UNSIGNED NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  taken_at DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_proctor_shots_session FOREIGN KEY (session_id) REFERENCES exam_sessions(id) ON DELETE CASCADE,
  INDEX idx_proctor_shots_session (session_id, taken_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
