# Fix 23 — Inisialisasi `$scopedSubjectIds` di Create Ujian

**Tanggal:** 27 November 2026
**Urutan:** Lanjutan audit Manajemen Soal No. 6 (lihat
[22-audit-manajemen-soal-lanjutan.md](22-audit-manajemen-soal-lanjutan.md))
**Prioritas:** Sedang (robustness otorisasi)
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (189 tests, 1159 assertions)`.

## Masalah (data lama)

`ExamController::store()` membaca `$scopedSubjectIds` di baris 115:

```php
if ($scopedSubjectIds === null) {
    $scopedSubjectIds = TeacherScope::subjectIds(...);
}
```

padahal variabel itu belum didefinisikan di method tersebut. Di method lain
(`index`, `showCreate`, `showQuestions`) inisialisasi sudah dilakukan lebih awal.
Dampaknya: `Warning: Undefined variable $scopedSubjectIds` pada PHP 8 setiap
create ujian. PHPUnit menandainya sebagai *test warning*.

Secara fungsional scope guru **tetap diterapkan** (karena `if` bernilai true,
lalu variabel diisi dari `TeacherScope`), jadi ini **bukan bypass otorisasi**.
Namun logika bergantung pada perilaku PHP yang rapuh dan tidak ada tes create
untuk teacher.

## Perubahan

- `app/Controllers/Admin/ExamController.php::store()`
  - `$scopedSubjectIds = TeacherScope::subjectIds(...)` dipindahkan ke sebelum
    validasi input.
  - Blok `if ($scopedSubjectIds === null) { ... }` dihapus.
  - Pemeriksaan `!in_array($subjectId, $scopedSubjectIds, true)` tidak berubah.
- `tests/Integration/ExamWebRoutesTest.php`
  - Helper `createScopeSubject()`, `actAsTeacherWithSubject()`, `examStoreBody()`.
  - Tes guru boleh create di mapel yang diampu → redirect ke
    `/admin/exams/{id}/questions`, `created_by` dan `subject_id` sesuai scope.
  - Tes guru ditolak 403 untuk mapel di luar `teacher_subjects`.
  - `tearDown` membersihkan exam, teacher, dan subject uji.

## Verifikasi Regresi

Dengan kode lama, kedua tes tetap lolos tetapi PHPUnit melaporkan
`OK, but there were issues! ... Warnings: 1`. Setelah perbaikan: tidak ada
warning dan kedua tes hijau.

## Dampak & Catatan Data

- Tidak ada perubahan skema, tidak ada migrasi.
- Ujian yang sudah dibuat sebelumnya tidak diubah.
- Admin tetap bebas memilih mapel (`TeacherScope::subjectIds()` mengembalikan
  `null` untuk role selain teacher).

## File yang Diubah

- `app/Controllers/Admin/ExamController.php`
- `tests/Integration/ExamWebRoutesTest.php`
- `docs/fixes/23-fix-exam-create-scope-init.md` (baru)
- `docs/fixes/22-audit-manajemen-soal-lanjutan.md` (status No. 6)
- `docs/fixes/00-INDEX.md` (baris 23)
