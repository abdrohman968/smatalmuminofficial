-- PPDB/SPMB: pendaftar peserta didik baru.
-- Dokumen disimpan sebagai nama file (storage/uploads/ppdb) per kolom.
CREATE TABLE ppdb_registrants (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  registration_number VARCHAR(30) NOT NULL UNIQUE,
  full_name VARCHAR(120) NOT NULL,
  nisn VARCHAR(20) NULL UNIQUE,
  gender ENUM('M','F') NULL,
  birth_date DATE NOT NULL,
  birth_place VARCHAR(100) NULL,
  religion VARCHAR(30) NULL,
  previous_school VARCHAR(120) NULL,
  address TEXT NULL,
  parent_name VARCHAR(120) NOT NULL,
  parent_phone VARCHAR(30) NOT NULL,
  parent_email VARCHAR(150) NULL,
  major_id BIGINT UNSIGNED NULL,
  status ENUM('pending','verified','accepted','rejected') NOT NULL DEFAULT 'pending',
  admin_note VARCHAR(255) NULL,
  accepted_student_id BIGINT UNSIGNED NULL,
  doc_kk VARCHAR(100) NULL,
  doc_akta VARCHAR(100) NULL,
  doc_ijazah VARCHAR(100) NULL,
  doc_foto VARCHAR(100) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_ppdb_status (status),
  INDEX idx_ppdb_major (major_id),
  CONSTRAINT fk_ppdb_major FOREIGN KEY (major_id) REFERENCES majors(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO schema_migrations (version, executed_at)
VALUES ('2026_11_14_000003_create_ppdb.sql', UTC_TIMESTAMP())
ON DUPLICATE KEY UPDATE executed_at = executed_at;
