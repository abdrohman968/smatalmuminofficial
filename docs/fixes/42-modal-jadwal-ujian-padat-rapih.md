# Fix 42: Modal Jadwal Ujian dipadatkan dan dirapikan

**Tanggal:** 29 November 2026
**Ruang lingkup:** Modal Buat/Edit Jadwal Ujian di halaman index
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (220 tests, 1305 assertions)`.
**Migrasi:** tidak ada. **Cache-buster:** `app.css?v=20261127q`.

Dokumen ini menindaklanjuti permintaan perapian modal dan temuan audit Jadwal
Ujian nomor 1 tentang kebocoran variabel antar modal. Perubahan dibatasi pada
tampilan modal dan reset konteks render. Halaman create/edit standalone tidak
berubah secara visual karena aturan CSS hanya berlaku di `.exam-modal-body`.

## Ringkasan

| No | Temuan | Prioritas | File utama | Tes regresi |
|---|---|---|---|---|
| 42.1 | Modal create mewarisi `$locked` dan `$fieldPrefix` dari modal edit terakhir | Tinggi | `index.php`, `_form_fields.php` | `ExamWebRoutesTest` |
| 42.2 | Modal menyisakan area kosong dan kolom bawah timpang | Sedang | `_form_fields.php`, `app.css` | Probe Chrome, `ExamWebRoutesTest` |

---

## 42.1 Modal create tidak mewarisi kondisi modal edit

**Temuan lama.** `_edit_modal.php` di-`require` di dalam loop dan menetapkan
`$locked` serta `$fieldPrefix = 'exam' . $examId`. Karena `require` berbagi scope
dengan `index.php`, kedua variabel tetap hidup setelah loop. `index.php` hanya
mereset `$exam = null`, lalu merender modal create dengan `$locked` dan prefix
milik ujian terakhir.

**Dampak nyata.** Bila ujian terakhir memiliki peserta aktif, semua field modal
create menjadi `disabled` dan submit hanya mengirim `_csrf`. Bila tidak locked,
ID field modal create menjadi duplikat dengan modal edit terakhir, sehingga
`<label for>` mengarah ke input yang salah.

**Perbaikan.**
- `index.php` mereset `$exam = null`, `$locked = false`, dan
  `$fieldPrefix = 'exam'` sebelum modal create dirender.
- Tes regresi menyisipkan sesi `in_progress` pada ujian, merender index, lalu
  memastikan form create memiliki `id="exam_title"`, tidak memiliki atribut
  `disabled`, dan tetap memuat struktur grid baru.

**Tes.** `ExamWebRoutesTest::testCreateModalIgnoresLockedStateFromLastExam`.

## 42.2 Tata letak modal dipadatkan

**Temuan lama.** Empat blok form disusun berurutan penuh lebar. Blok pengaturan
dan batas integritas digabung, sementara blok kelas ditempatkan di bawahnya.
Pada layar lebar, kolom kelas jauh lebih pendek sehingga ada area kosong.

**Perbaikan.**
- `_form_fields.php` membungkus blok dalam `.exam-form-grid`.
- Identitas ujian dan jadwal tetap memakai lebar penuh.
- Baris bawah dibagi menjadi tiga kolom seimbang: Pengaturan Ujian, Batas
  Integritas, dan Kelas Peserta.
- Checkbox pengaturan memakai dua kolom di desktop, satu kolom di layar sempit.
- Daftar kelas memakai satu kolom di desktop dan dua kolom di layar sempit,
  dengan tinggi scroll yang dibatasi.
- Di layar maksimal 640 px, tombol tutup, input, dan label checkbox memiliki
  area sentuh minimal 44 px tanpa mengubah kepadatan desktop.

**Tes.** `ExamWebRoutesTest::testRendersExamIndexRoute` dan
`testCreateModalIgnoresLockedStateFromLastExam` memastikan struktur grid dan
label Batas Integritas hadir di modal create.

## Verifikasi tampilan

Probe Chrome sementara dipakai lalu dihapus. Pengukuran pada viewport
1418x802 dan 500x746:

| Pengukuran | Desktop | Sempit |
|---|---|---|
| Lebar modal | 823 px | 472 px |
| Tinggi modal | 535 px | 718 px, isi modal di-scroll |
| Kolom grid bawah | 261 px x 3 | 425 px x 1 |
| Label meluber | 0 | 0 |
| Overflow horizontal halaman | 0 | 0 |
| Atribut `disabled` di form create | 0 | 0 |
| ID unik `exam_title` di modal create | 1 | 1 |
| Modal terbuka lewat tombol | ya | ya |
| Modal tertutup lewat Escape | ya | ya |

## Verifikasi umum

- `php -l` lolos untuk `index.php`, `_form_fields.php`, dan
  `ExamWebRoutesTest.php`.
- `php vendor/bin/phpunit` → `OK (220 tests, 1305 assertions)`.
- `php bin/console migrate:status` → `STATUS: UP-TO-DATE`, 7 migrasi terapan.
- File probe sementara dan tangkapan layar sudah dihapus. Server uji
  `php -S 127.0.0.1:8099 -t public public/router.php` sudah dimatikan.

## Catatan rilis

Perubahan ini masuk paket rilis CBT/Ujian. Tetap ikuti
[DEPLOY.md](../../DEPLOY.md), terutama migrasi wajib
`2026_11_27_000070_drop_session_option_source_fk.php`. Deployment aktual masih
menunggu akses hosting dari user.
