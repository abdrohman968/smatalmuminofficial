-- 2026-11-16 — Fase 3: verifikasi per-dokumen SPMB
--
-- Kolom JSON menyimpan status verifikasi tiap dokumen pendaftar:
-- {"kk": {"status": "valid|invalid|pending", "note": "..."}, ...}
-- Status keseluruhan (pending/verified) tetap dipakai; kolom ini hanya
-- menambah detail per dokumen.

ALTER TABLE `ppdb_registrants`
  ADD COLUMN `doc_verification` JSON DEFAULT NULL AFTER `doc_foto`;
