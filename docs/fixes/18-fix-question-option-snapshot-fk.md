# Fix 18 — Edit Soal yang Sudah Dipakai Ujian Gagal (FK Snapshot Opsi)

**Tanggal:** 27 November 2026
**Prioritas:** Tinggi (Bank Soal)
**Status:** Selesai. Migrasi `2026_11_27_000070_drop_session_option_source_fk.php`
sudah dijalankan di database lokal dan uji.

## Masalah (data lama)

`QuestionRepository::update()` menghapus seluruh `question_options` milik soal
lalu memasukkan ulang opsi (`QuestionRepository.php:308-311`). Jika soal itu
sudah dipakai sesi, `exam_session_options.option_id` masih memiliki FK
`fk_session_options_option` ke `question_options.id` **tanpa `ON DELETE`**, jadi
InnoDB menolak DELETE.

FK itu sebenarnya tidak diperlukan: `exam_session_options` sudah menyimpan
snapshot mandiri `option_text_snapshot`, `match_text_snapshot`, dan
`is_correct_snapshot`, sehingga jawaban/penilaian sesi lama tidak berubah saat
soal induk diedit.

## Perubahan

- `database/migrations/2026_11_27_000070_drop_session_option_source_fk.php`
  (baru): melepas constraint hanya jika ada; kolom `option_id` dan index
  `fk_session_options_option` tetap dipertahankan untuk referensi historis.
- `database/schema.sql`: definisi FK dihapus; sekaligus menyelaraskan skema
  `questions.class_id` + `idx_questions_subject_class` + `fk_questions_class`
  dengan migrasi `2026_11_25_000040` yang sudah berjalan (sebelumnya tertinggal).
- `tests/Unit/QuestionRepositoryTest.php`: tes regresi membuat soal, sesi ujian,
  dan snapshot opsi, lalu mengedit soal; memastikan snapshot lama tidak berubah.

## Dampak & Catatan Data

- **Wajib** `php bin/console migrate` sebelum rilis/produksi. Tanpa migrasi,
  edit soal yang sudah terpakai tetap gagal.
- Tidak ada UPDATE/DELETE data historis: baris `exam_session_options` lama
  tetap utuh, termasuk `option_id` yang kini mungkin tidak lagi menunjuk ke
  baris `question_options` yang baru (bersifat referensi saja).
- Jangan menambahkan lagi FK `option_id → question_options.id`; gunakan snapshot
  yang sudah ada bila butuh nilai historis.

## Verifikasi

`php vendor/bin/phpunit tests/Unit/QuestionRepositoryTest.php` → lulus.
`php bin/console migrate:status` → `UP-TO-DATE`.
