# Fix 98 — Penyempurnaan Modal & Kartu Jadwal Ujian (Putaran 2)

Tanggal: 1 Desember 2026
Status: **Deploy produksi selesai** (1 Desember 2026, 18:34 WIB).
Ruang lingkup: `ExamController::index`, view `exams/index.php`,
`_edit_modal.php`, `app.css`, cache-buster, dan perbaruan tes.
Tanpa migrasi database, tanpa perubahan data.

## Masalah (umpan balik pengguna)

1. **Modal "Buat Jadwal Baru"** masih kaku/klasik dan terasa lebar
   (840px); perlu dipadatkan, diseimbangkan, dioptimalkan.
2. **Header kartu jadwal** polos: teks kecil di area lebar, ikon kunci
   tidak rata atas-bawah, tombol status (Arsipkan/Publikasikan) terlalu
   mepet ke atas.
3. **Baris "Soal" di kartu** hanya menampilkan total butir, tanpa rincian
   per jenis (mis. Pilgan 30, Benar/Salah 10).

## Perubahan

### 1. Modal lebih padat & modern
- Kelas modal create/edit `is-xl` (840px) → **`is-lg` (760px)** — proporsi
  lebih fokus, tidak melebar.
- Panel isi dirapikan: `form-panel` dalam modal jadi **flat** (tanpa
  border, latar lembut `#f5f7f6`, radius 10px) — tampilan lebih bersih,
  tidak "berbingkai klasik".
- Judul seksi (`section-head h2`) 13px → 12px, warna redup, tracking
  tipis.
- Label checkbox Pengaturan 11.5px → 11px agar muat satu baris penuh di
  lebar 760px (Acak Urutan Pilihan & Kamera Pengawasan tidak terlipat).
- Chip Kelas Peserta `minmax(64px)` → `56px` agar tetap rapat.

### 2. Header kartu
- `align-items: center` — ikon kunci kini **rata tengah** atas-bawah
  dengan blok judul.
- Judul 14px → **16px**, mapel 11.5 → 12.5px, kelas 10.5 → 11.5px;
  padding header `8px 14px` → `10px 16px`; garis pemisah bawah halus.
- `.exam-card-status-form` margin `0 14px 8px` → **`10px 14px 10px`** —
  tombol Publikasikan/Arsipkan punya jarak atas-bawah seimbang.

### 3. Rincian jumlah soal per tipe pada kartu
- `ExamController::index`: satu query agregat
  `exam_question_pool ⋈ questions GROUP BY exam_id, question_type`
  (hanya untuk id halaman aktif), diurutkan `QuestionTypes::SORT_ORDER`.
- Kartu baris "Soal" kini: **`5 butir`** + baris rincian
  **`Pilgan 3 · Benar/Salah 1 · Esai 1`** (label `shortLabel`).
- Gaya `.exam-card-typebreakdown` (10.5px, abu).

### Cache-buster
- `app.css?v=20261201c` (admin + student) + `AdminTransitionAnimationTest`
  diperbarui (penanda versi lama ditambahkan).

## Verifikasi

- `php -l` semua berkas: lolos.
- `php vendor/bin/phpunit` → `OK (416 tests, 2319 assertions)`.
  - Tes baru `testExamCardShowsQuestionTypeBreakdown` (PG×2 + Esai×1 →
    "Pilgan 2", "Esai 1"; pencarian judul unik agar selalu di halaman 1);
  - `testRendersExamIndexRoute` mengunci `modal is-lg` & ketiadaan
    `modal is-xl`.
- Browser lokal:
  - modal terukur **760px**, panel `border: 0`, latar `rgb(245,247,246)`;
  - screenshot modal & kartu: header rata, teks besar, tombol status
    berjarak, kartu menampilkan `5 butir` + `Pilgan 3 · Benar/Salah 1 ·
    Esai 1`.

## Risiko yang Tersisa

- Lebar 760px membuat Kelas Peserta berpotensi dua baris bila jumlah
  kelas banyak (tetap terbaca; chip rapat `minmax(56px)`).
- Rincian tipe mengikuti isi pool saat halaman dimuat; perubahan alokasi
  dari halaman lain tercermin pada muat ulang berikutnya.

## Deploy produksi & Commit Git

- Commit: `a33158a`.
- Deploy: 1 Desember 2026, 18:34 WIB, **6/6 SHA-256 MATCH**:
  - `ExamController.php` → `E748570405C7C00BCE811401A050237BE7F04D97F1298EA405F5848CED91E78F`
  - `_edit_modal.php` → `4599DB726680F5DC32B36E1E509F1CA7D822F4C22FF8FB6CEB9B3BEA2A7048E4`
  - `exams/index.php` → `4ED318E34CFEBD00A1DF9D82C5E9F0352D5BF2F7F98F52CCAC59F79FE7FB7DA1`
  - `layouts/admin.php` → `04677211391989AFFA2123C1B663355D7EF2A0AA0527E12AA895AA027A1C2C1A`
  - `layouts/student.php` → `4795B03B294FBDCC232695A646554E76187646DB0F7DE6405B98AC04D32537AF`
  - `public/assets/css/app.css` → `337A82A728E032A3534FC0FE3D8066F6469B630AC31968E70338AF875096A93F`
- Backup berkas lama ke `storage/backups/manual/*20261201-*.bak`.
- `GET /health` → `200 {"status":"ok"}`.
- Berkas kredensial FTP di mesin lokal dihapus setelah deploy.
