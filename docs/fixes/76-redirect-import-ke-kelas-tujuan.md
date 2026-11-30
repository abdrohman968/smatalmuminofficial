# Fix 76 - Redirect setelah import ke kelas tujuan

## Masalah

Setelah import soal berhasil, aplikasi selalu mengarahkan pengguna ke dashboard Bank Soal `/admin/questions`. Pengguna ingin langsung melihat hasil import di daftar soal kelas tujuan, atau di halaman sub folder mapel bila tidak memilih kelas.

## Perubahan

- `WordQuestionImportService::commit()` dan `QuestionImportService::commit()` kini mengembalikan `subject_id` dan `class_id` dari baris valid pertama.
- `QuestionController::importCommit()` memakai data tersebut untuk menentukan tujuan:
  - ada `class_id`: `/admin/questions?subject_id=X&class_id=Y`
  - tidak ada `class_id`, ada `subject_id`: `/admin/questions?subject_id=X`
  - tidak ada keduanya: `/admin/questions`
- Pesan sukses tetap muncul lewat `flash_success`.
- Tidak ada perubahan tampilan, CSS, layout, route, atau cache-buster aset. `app.css?v=20261130c` dan `app.js?v=20261129a` tetap dipakai.

## Alasan keputusan

- Tujuan diambil dari baris yang benar-benar tersimpan, bukan dari input formulir yang bisa berubah sebelum commit.
- Satu batch normalnya berisi satu mapel dan satu kelas, jadi baris valid pertama mewakili tujuan batch.
- Halaman `?subject_id=X&class_id=Y` sudah ada dan menampilkan daftar soal kelas tersebut. Halaman `?subject_id=X` juga sudah ada dan menampilkan sub folder per kelas.
- Fallback ke dashboard dipertahankan untuk batch lama yang tidak menyimpan `subject_id`.

## Verifikasi lokal

| Pemeriksaan | Hasil |
| --- | --- |
| `php -l` controller, dua service, dan tes route | PASS |
| `php vendor/bin/phpunit --filter QuestionWebRoutesTest` | PASS, `OK (26 tests, 127 assertions)` |
| `php vendor/bin/phpunit` | PASS, `OK (317 tests, 1803 assertions)` |
| `php bin/console migrate:status` | `UP-TO-DATE`, 11 migrasi |
| Commit Word dengan kelas | PASS, redirect `?subject_id=X&class_id=Y` |
| Commit Excel tanpa kelas | PASS, redirect `?subject_id=X` |

## Verifikasi produksi

- Deploy via FTP hanya 3 berkas aplikasi:
  `app/Controllers/Admin/QuestionController.php`,
  `app/Services/WordQuestionImportService.php`, dan
  `app/Services/QuestionImportService.php`.
- Hash SHA-256 lokal = produksi:
  - `QuestionController.php` → `045AF47FC129A4E465F169A54BEC9CC74A049691280DB966B955DA95FF893F97`
  - `WordQuestionImportService.php` → `32DFF516000BAD85330C4BEDCE3C9B7B691552EA7B55D106251C7C0828C15D18`
  - `QuestionImportService.php` → `8A490AB7E36BE6BAA7FBF1B7F6E150FD296A2875AC5A148E1ACF93A3F7F1AC84`
- Smoke produksi pada `2026-11-30T08:01:12+07:00` → `ALL_PASS=true`:
  - login admin, buka formulir import, unggah `.docx` uji, pratinjau masih membaca 1 baris valid;
  - halaman `?subject_id=13` terbuka dan memuat `Sub Folder Soal per Kelas`;
  - tautan kelas dari halaman tersebut ditemukan;
  - halaman `?subject_id=13&class_id=1` terbuka normal;
  - `Lihat/Edit Soal` tetap ada di dashboard Bank Soal;
  - `/health` `200` dengan PHP `8.3`;
  - `verify71.php` tetap `404`.
- Smoke produksi sengaja berhenti di pratinjau. Tidak ada soal uji yang disimpan ke database produksi. Redirect commit dibuktikan dengan tes integrasi lokal yang memakai database uji.

## Delivery Gate antislop (mode DURING)

| Pemeriksaan | Hasil |
| --- | --- |
| R-02, tidak ada em dash pada teks baru | PASS |
| R-03, tanpa overflow 390 px | PASS, tidak ada perubahan markup atau CSS |
| R-17, tidak ada angka hiasan | PASS |
| R-18, tidak ada testimoni | PASS |
| R-23, tidak ada aset visual baru | PASS |
| R-24, tautan menuju halaman nyata | PASS, kedua tujuan sudah diuji terbuka |
| R-25, kontras minimal AA | PASS, tidak ada teks atau warna baru |
| R-26, semua kontrol punya perilaku nyata | PASS, alur import existing tetap berfungsi |
| R-27, empty state tersedia | PASS, halaman tujuan existing tidak diubah |
| R-28, tidak ada FAQ generik | PASS |
| R-32, keyboard dan fokus terlihat | PASS, tidak ada kontrol baru |
| R-33, tidak ada patch oleh skrip eksternal | PASS, perubahan langsung di source |
| R-34, tidak ada theme toggle | PASS |
| R-35, aplikasi dijalankan dan alur diuji | PASS, login, pratinjau import, sub folder, dan daftar kelas dikunjungi di produksi; commit diuji di database uji |
| R-36, tidak ada klaim performa/keamanan buatan | PASS |
| R-37, arah visual memakai `docs/design.md` | PASS, tidak ada keputusan visual baru |
| R-38, konten memakai data nyata | PASS, tujuan berasal dari baris import nyata |
| R-39, semantik, nama aksesibel, hover/focus | PASS, tidak ada markup baru |
| R-40, tidak ada media baru atau angka yang tidak diukur | PASS |
| R-01/R-12, warna dan bayangan punya alasan hierarki | PASS, tidak ada gaya baru |
| R-04, ikon relevan | PASS, tidak ada ikon baru |
| R-05/R-14/R-20/R-29/R-31, komposisi sesuai isi | PASS, tampilan tidak berubah |
| R-06/R-08/R-09/R-10/R-11/R-13/R-19/R-21/R-22/R-30, tidak ada teknik baru tanpa alasan | PASS |
| R-15/R-16, CTA dan bahasa spesifik | PASS, pesan sukses tidak diubah |
| Smoke produksi dan hash berkas | PASS, `ALL_PASS=true`, 3 hash cocok |

**Delivery Gate: PASS.**
