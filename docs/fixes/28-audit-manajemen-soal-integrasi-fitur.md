# Fix 28 — Audit Ulang Manajemen Soal: Integrasi, Fitur, dan Keamanan

**Tanggal:** 27 November 2026
**Ruang lingkup:** Bank Soal (tambah/edit/duplikat/import/ekspor), media soal,
pembahasan, Saran AI, dan alokasi soal ke ujian.
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (200 tests, 1196 assertions)`.
**Migrasi:** tidak ada. **Cache-buster:** tidak berubah (`app.css?v=20261127b`),
karena tidak ada perubahan CSS/JS eksternal; perubahan JS ada pada inline script
`_form.php` yang langsung disajikan bersama halaman.

Dokumen ini melanjutkan
[22-audit-manajemen-soal-lanjutan.md](22-audit-manajemen-soal-lanjutan.md) dan
[27-audit-cbt-ujian-lanjutan.md](27-audit-cbt-ujian-lanjutan.md). Audit kali ini
difokuskan pada pertanyaan: apakah integrasi, fitur, dan keamanan Manajemen Soal
sudah layak dipakai sebelum rilis. Hanya temuan yang terbukti di kode yang
diperbaiki; perilaku yang sudah benar tidak diubah.

## Ringkasan

| No | Temuan | Prioritas | File utama | Tes regresi |
|---|---|---|---|---|
| 28.1 | Pembahasan tidak bisa disunting dari form (field hidden tanpa editor) | Tinggi | `_form.php` | render create/edit (eksisting) |
| 28.2 | Endpoint Saran AI tidak punya tombol pemanggil | Sedang | `_form.php` | — |
| 28.3 | Topik hilang saat duplikat soal | Sedang | `QuestionController.php` | `QuestionWebRoutesTest` |
| 28.4 | Ekspor bank soal tidak memuat kolom `topik` | Sedang | `QuestionRepository.php`, `QuestionExportService.php` | `QuestionImportServiceTest` |
| 28.5 | `subject_id`/`class_id` invalid berujung 500 | Sedang | `QuestionController.php` | `QuestionWebRoutesTest` |
| 28.6 | Preview import Excel tidak punya TTL | Rendah | `QuestionImportService.php` | — |
| 28.7 | Draf gagal simpan kehilangan kelas dan topik | Rendah | `QuestionController.php` | — |

## Hal yang sudah baik dan tidak diubah

- **Otorisasi guru sudah benar:** `showEdit`, `update`, `toggleStatus`, `delete`,
  `preview`, dan `duplicate` menolak soal milik guru lain (403). Aksi massal
  memakai `created_by` filter di `QuestionRepository::setActiveMany()` dan
  `deleteMany()`, sehingga guru tidak bisa mengubah/menghapus soal guru lain.
- **CSRF:** semua POST Manajemen Soal memanggil `Csrf::verify()`.
- **Sanitizer:** naskah, opsi, pasangan menjodohkan, dan pembahasan melewati
  `HtmlSanitizer` allowlist sebelum disimpan dan sebelum dirender di modal.
- **Media soal:** unggah memakai MIME asli (`finfo`) + ukuran maksimal 2 MB;
  nama file acak; akses siswa hanya untuk gambar pada sesi aktifnya.
- **Import dua tahap:** preview disimpan per session dengan `batch_id` acak;
  baris invalid tidak masuk database; import Word membatasi 300 soal dan 10 MB.
- **Integrasi ujian:** alokasi soal divalidasi terhadap `subject_id` ujian dan
  `is_active = 1` di `ExamController::updateQuestions()` (Fix 27.2), dan
  `ExamService::startOrResume()` membuat snapshot soal/opsi sebelum siswa
  mengerjakan.

---

## 28.1 — Pembahasan kini bisa disunting di form

**Temuan lama.** Controller sudah membaca dan menyimpan `explanation`, modal
pratinjau juga menampilkannya, tetapi form hanya punya
`<input type="hidden" name="explanation">` pada mode edit dan tidak punya field
sama sekali pada mode tambah. Akibatnya guru tidak bisa mengisi atau mengubah
pembahasan/rubrik lewat UI.

**Perbaikan.** Field hidden diganti editor kaya (`rich-editor.js`) dengan
`name="explanation"` yang tersedia di form tambah dan edit. Nilai lama dibaca
melalui `HtmlSanitizer::toHtml()` sehingga HTML lama tetap aman ditampilkan.

## 28.2 — Tombol Saran AI disambungkan ke endpoint yang sudah ada

**Temuan lama.** Route `POST /admin/questions/ai-suggest`,
`QuestionController::aiSuggest()`, dan `AiQuestionService` sudah ada, tetapi
tidak ada satu pun view yang memanggilnya. Fitur hanya aktif bila
`AI_API_KEY` diisi.

**Perbaikan.** Tombol "Saran Pembahasan (AI)" ditampilkan hanya ketika
`$ai_enabled` true. Tombol mengirim `FormData` form (termasuk `_csrf` dan header
`X-CSRF-TOKEN`) ke endpoint, lalu memasukkan `suggestion.explanation` ke editor
pembahasan. Validasi form dijalankan sebelum request; guru tetap harus
menyimpan sendiri hasil saran tersebut.

## 28.3 — Duplikat soal mempertahankan kelas dan topik

**Temuan lama.** `QuestionController::duplicate()` menyalin `subject_id`,
teks, opsi, gambar, pembahasan, poin, dan kesulitan, tetapi tidak menyalin
`class_id` dan `topic`. Salinan selalu masuk ke folder "Umum" tanpa topik.

**Perbaikan.** `class_id` dan `topic` ikut disalin. Tes:
`QuestionWebRoutesTest::testDuplicateKeepsClassAndTopic`.

## 28.4 — Ekspor bank soal menyertakan topik

**Temuan lama.** Template impor memiliki kolom `topik`, tetapi
`QuestionExportService` hanya menulis sampai `pembahasan`. Komentar kelas
menjanjikan "kolom yang sama seperti template import", sehingga ekspor→impor
diam-diam menghilangkan topik.

**Perbaikan.** `QuestionRepository::exportRows()` ikut mengambil `q.topic`;
`QuestionExportService` menambahkan header dan nilai `topik` di akhir kolom.
Tes: `QuestionImportServiceTest::testExportedQuestionCanBeReimportedWithExtraOptions`
kini memastikan header `topik` ada dan nilai `Aljabar` bertahan setelah
diimpor ulang.

## 28.5 — Mapel/kelas invalid ditolak 422, bukan 500

**Temuan lama.** `buildPayload()` hanya memeriksa `subject_id > 0`. ID yang
tidak ada (misalnya request dimanipulasi) diteruskan ke INSERT/UPDATE dan
melanggar foreign key, berujung error 500 di produksi.

**Perbaikan.** Sebelum validasi tipe/naskah, `buildPayload()` memeriksa
`SubjectRepository::find()` dan `ClassRepository::find()`. Mapel/kelas yang
tidak ada menghasilkan `HttpException(422)` yang sudah ditangani `store()`/
`update()` menjadi pesan di form. Tes:
`QuestionWebRoutesTest::testStoreRejectsUnknownSubjectAndClassWithFormError`.

## 28.6 — Preview import Excel ikut punya TTL

**Temuan lama.** Import Word menghapus batch setelah 6 jam, tetapi
`QuestionImportService::commit()` hanya menyimpan `created_at` tanpa
memakainya. Batch lama bisa tetap dipakai sebagai izin tulis.

**Perbaikan.** `BATCH_TTL = 6 * 3600` ditambahkan; commit menolak batch
kadaluarsa dengan 410 dan menghapusnya dari session, mengikuti perilaku import
Word.

## 28.7 — Draf form menyimpan kelas dan topik

**Temuan lama.** `draftQuestion()` menyimpan mapel, tipe, naskah, pembahasan,
dan opsi, tetapi tidak menyimpan `class_id` dan `topic`. Saat validasi gagal,
pilihan kelas dan topik yang baru diketik hilang.

**Perbaikan.** Keduanya ikut dimasukkan ke draf session.

## Catatan operasional (bukan bug)

- Bank soal bersifat bersama per mapel. Guru hanya dapat mengubah/menghapus
  soal yang ia buat, tetapi soal tersebut boleh dipakai ujian guru lain yang
  searah mapel. Menghapus soal yang sudah terpasang di ujian akan mengarsipkan
  (`is_active = 0`), bukan menghapus fisik; pada ujian yang belum dimulai, soal
  itu tidak lagi ikut tersalin. Pastikan tidak ada penghapusan soal menjelang
  ujian.
- Guru masih dapat memilih semua mapel saat membuat soal. Ini tidak membuka
  akses ke ujian mapel lain karena `TeacherScope` tetap membatasi ujian dan
  kepemilikan soal tetap dibatasi oleh `created_by`. Membatasi dropdown mapel
  hanya ke mapel yang diampu adalah kebijakan baru, bukan perbaikan bug.

## Verifikasi

- `php -l` lolos untuk seluruh file PHP yang diubah.
- `php vendor/bin/phpunit` → `OK (200 tests, 1196 assertions)`.
- Tidak ada migrasi baru; `migrate:status` tidak berubah dari paket sebelumnya.
- Cache-buster CSS tidak dinaikkan karena tidak ada perubahan CSS/JS eksternal.
