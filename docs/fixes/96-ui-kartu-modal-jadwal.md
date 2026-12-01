# Fix 96 — Penyempurnaan UI Kartu & Modal Jadwal Ujian

Tanggal: 1 Desember 2026
Status: **Deploy produksi selesai** (1 Desember 2026, 15:36 WIB).
Ruang lingkup: `_form_fields.php`, `_token_modal.php`, `exams/index.php`,
`ExamController`, support baru `SubjectLabel`, tiga view label mapel,
`app.css`, cache-buster, dan perbaruan tes.
Tanpa migrasi database, tanpa perubahan data.

## Masalah (umpan balik pengguna)

1. **Baris Token pada kartu** masih membuka modal/kelola token — diinginkan
   **klik untuk langsung salin**; jalur modal hanya lewat ikon kunci header.
2. **Modal token** banyak area kosong dan kurang informasi.
3. **Modal "Buat Jadwal Baru":**
   - nama mapel tertulis dua kali (`BIOLOGI - Biologi`: kode kapital + nama
     biasa);
   - `Waktu Tutup` dihitung manual, harusnya otomatis dari **Buka + Durasi**;
   - Pengaturan/Batas/Kelas perlu dipadatkan dan dirapikan (label panjang,
     kelas menumpuk vertikal, kolom tidak seimbang — kiri mepet, kanan
     kosong).

## Perubahan

### Token
- Baris **Token** di kartu: `<code data-copy-token>` + `copyExamToken()`
  — klik menyalin langsung (feedback "Tersalin!" 1,5 detik; fallback
  `execCommand` bila Clipboard API tidak ada). Tidak pindah halaman.
- Ikon kunci header tetap membuka **modal token** (satu-satunya jalur modal).
- Modal token dipadatkan (`max-width: 430px`): token + tombol **Salin** sebaris,
  baris status **"Token aktif • berlaku tanpa batas • dipakai 0 kali"**
  (masa berlaku & pemakaian dari `activeTokenInfo()`), tombol **Token Baru**
  + keterangan sebaris, footer ringkas.
- `ExamController::activeToken()` → `activeTokenInfo()` mengembalikan plain,
  `expires_at`, `usage_limit`, `usage_count` untuk kartu & modal.

### Modal Buat/Edit Jadwal
- **Label mapel**: support `SubjectLabel::of()` — kode ditampilkan hanya
  bila memberi informasi tambahan (normalisasi alfanumerik); `BIOLOGI -
  Biologi` → `Biologi`, `MAT-W - Matematika` tetap. Berlaku di form jadwal,
  filter Mata Pelajaran di daftar jadwal, filter Hasil Ujian, dan checkbox
  mapel (`_subject_checkboxes.php`).
- **Waktu Tutup otomatis**: skrip inline pada `_form_fields.php` — saat form
  create dihitung saat dimuat, dan setiap Buka/Durasi berubah
  (`closes = opens + duration`). Saat **edit**, nilai tersimpan tidak berubah
  sampai Buka/Durasi disentuh (perpanjangan jendela pada ujian terbit tetap
  aman — field terkunci tidak memicu hitung ulang).
- **Layout** (`app.css`, scope `.exam-modal-body`):
  - Pengaturan Ujian: **satu baris mendatar** penuh (5 checkbox, `repeat(5)`),
    label tidak lagi terpotong;
  - Batas Integritas: dua field **berdampingan** (grid-2), lebar 2 kolom;
  - Kelas Peserta: checkbox **rapat wrap satu baris** (auto-fit), tanpa kotak
    scroll tinggi;
  - override mobile (≤ breakpoint) disesuaikan.
- Field Pengaturan/Batas/Kelas **berfungsi penuh** (bukan teks statis):
  terhubung `randomize_questions`, `randomize_options`, `show_result`,
  `proctor_camera`, `is_practice`, `max_tab_warnings`, `max_attempts`,
  `class_ids[]` — diverifikasi lewat handler store/update.
- Cache-buster `app.css?v=20261201b` (admin + student).

## Verifikasi

- `php -l` semua berkas: lolos.
- `php vendor/bin/phpunit` → `OK (414 tests, 2309 assertions)`; tes baru:
  `testSubjectOptionsDropRedundantCodePrefix`, penanda auto-hitung pada
  `testRendersExamIndexRoute`, `data-copy-token`/`copyExamToken` pada
  `testIndexShowsActiveTokenOnCardAndQuestionPageDoesNot`; tes cache-buster
  diperbarui ke `20261201b`.
- Browser lokal:
  - filter & dropdown mapel menampilkan `Biologi`, `Sejarah`, `MAT-W -
    Matematika` (tanpa dobel);
  - modal create: Waktu Tutup `15:00 → 16:00` (Buka + 60 menit);
  - Pengaturan satu baris, Batas berdampingan, Kelas rapat (screenshot);
  - klik token `4B5F6FD4` → "Tersalin!";
  - modal token compact + baris status info.

## Risiko yang Tersisa

- Auto-hitung Waktu Tutup mengubah default jendela create dari +7 hari
  menjadi Buka + Durasi — perilaku baru sesuai permintaan; guru yang
  menginginkan jendela lebar tetap dapat menyesuaikan Buka/Durasi dulu
  lalu mengedit Waktu Tutup secara manual setelahnya (edit manual tidak
  ditimpa sampai Buka/Durasi disentuh lagi).
- Klik-salin bergantung Clipboard API; fallback `execCommand` tersedia.

## Deploy produksi & Commit Git

- Commit: `a2766a0`.
- Deploy: 1 Desember 2026, 15:36 WIB, **11/11 SHA-256 MATCH** (2 berkas baru
  tanpa versi lama: `SubjectLabel.php`, sisanya backup ke
  `storage/backups/manual/*20261201-*.bak`).
- Berkas unggah: `SubjectLabel.php`, `ExamController.php`, `_form_fields.php`,
  `_token_modal.php`, `exams/index.php`, `reports/results.php`,
  `_subject_checkboxes.php`, `_subject_options.php`, `layouts/admin.php`,
  `layouts/student.php`, `public/assets/css/app.css`.
- `GET /health` → `200 {"status":"ok"}`.
- Berkas kredensial FTP di mesin lokal dihapus setelah deploy.
