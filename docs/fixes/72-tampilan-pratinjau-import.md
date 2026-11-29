# Fix 72 - Tampilan pratinjau import soal lebih jelas

## Masalah

Halaman pratinjau import memakai kartu statistik umum dan banyak atribut
`style` langsung di view. Akibatnya:

- tiga angka penting tampak seperti tiga kartu terpisah, bukan satu keputusan
  "simpan atau periksa lagi";
- aturan `.stats-grid .stat-card { display: block; }` di `app.css` mengalahkan
  tata letak flex kartu, sehingga isi kartu tidak sejajar;
- panel peringatan dan fallback memakai stripe warna inline, tidak punya
  struktur judul, jumlah catatan, dan daftar yang mudah dipindai;
- baris opsi, kunci jawaban, header tabel, dan kartu konfirmasi bergantung pada
  inline style, jadi sulit dikonsistensikan di layar ponsel.

## Perubahan

- `import_preview.php` menyusun ulang halaman memakai komponen scoped:
  - `.import-review` berisi judul "Ringkasan sebelum disimpan", persentase
    validasi dari data nyata, meter lebar valid, dan tiga metrik
    `Total Baris Terbaca`, `Baris Valid`, `Baris Bermasalah`;
  - `.import-note--warning` dan `.import-note--info` memakai ikon relevan,
    judul, jumlah catatan, dan daftar isi; teks `Perlu Diperiksa`,
    `N Catatan`, serta `Mapel PJOK dikenali otomatis dari nama berkas. Periksa
    pratinjau sebelum menyimpan.` tetap dipertahankan;
  - `.import-section-head` untuk header tabel error dan valid;
  - `.import-option` dengan `is-correct` untuk opsi berkunci;
  - `.import-confirm` untuk form `Ya, Simpan ... Soal`.
- Semua inline style statis dihapus. Satu inline style dinamis tersisa hanya
  untuk lebar meter, karena nilainya berasal dari jumlah baris valid.
- `app.css` mendapat blok komponen scoped, termasuk lebar kolom tabel
  `.import-col-*`, area sentuh minimal 44 px di ponsel, dan
  `prefers-reduced-motion` untuk meter.
- Cache-buster CSS naik menjadi `app.css?v=20261130a` di layout admin dan
  siswa. `app.js?v=20261129a` tidak berubah.
- Route, alur unggah, commit, dan menu **Lihat/Edit Soal** tidak diubah.

## Alasan keputusan visual

- Warna hijau existing dipakai hanya pada metrik valid dan kunci, karena
  menandakan data yang siap disimpan sesuai identitas sekolah.
- Panel kuning dipakai untuk catatan yang tidak memblokir penyimpanan, agar
  berbeda dari panel merah `Baris Error`.
- Tiga metrik tetap satu baris di desktop dan satu kolom di ponsel, karena
  keputusan yang dibaca guru sama di semua layar.
- Meter memakai `valid / total` nyata, bukan angka hiasan.
- Semua aturan diberi prefiks `import-` agar tidak mengubah halaman lain.
- Area sentuh 44 px dipakai pada ponsel karena tombol pratinjau dipakai
  dengan satu tangan.
- Transisi meter dimatikan pada `prefers-reduced-motion`.

## Verifikasi lokal

| Pemeriksaan | Hasil |
| --- | --- |
| `php -l` view dan tes yang diubah | PASS |
| `php vendor/bin/phpunit --filter 'QuestionWebRoutesTest\|AdminTransitionAnimationTest'` | PASS, `OK (25 tests, 119 assertions)` |
| `php vendor/bin/phpunit` | PASS, `OK (311 tests, 1763 assertions)` |
| `php bin/console migrate:status` | `UP-TO-DATE`, 11 migrasi |
| Desktop 1440x1000, CSS grid 3 kolom sekitar 336 px | PASS, `scrollWidth 1403 < innerWidth 1418` |
| Ponsel 390x844 | PASS, `scrollWidth 390`, satu kolom 332 px, tanpa overflow opsi |
| Area sentuh ponsel | PASS, `Batal` dan `Ya, Simpan` keduanya 44 px |
| Fokus keyboard | PASS, `outline solid 3px rgba(16, 185, 129, 0.4)` |
| Kontras teks | PASS, pasangan terendah `b42318` di atas `fff6f6` = 6,19:1 |
| Klik Bank Soal, Batalkan & Unggah Ulang, Batal | PASS, status 200 dan tujuan sesuai |
| Klik `Ya, Simpan 8 Soal` | PASS, form valid, `submit` aktif, aksi `/admin/questions/import/commit` |
| Klik nyata `Batalkan & Unggah Ulang` | PASS, kembali ke `/admin/questions/import` |
| Console Chrome dengan aset branding lokal tersedia | PASS, 0 error |
| Panel peringatan Word | PASS, `Perlu Diperiksa 1 Catatan` dan teks mapel PJOK tampil |

Aset branding yang hilang di database lokal hanya berupa fixture lingkungan.
Berkas placeholder dibuat sementara untuk memeriksa console, lalu dihapus dan
tidak masuk repo serta tidak dikirim ke produksi.

## Verifikasi produksi

- Deploy via FTP hanya 4 berkas aplikasi:
  `import_preview.php`, `app.css`, `layouts/admin.php`, `layouts/student.php`.
- Hash SHA-256 lokal = produksi:
  - `import_preview.php` → `98FB5342181715EF5EF01C425261C25BCDA8E4571C0CE89F54FF7716A8B07C21`
  - `app.css` → `7C36C4A866889A7E07B8DFB6CE5E0AB7F1F9C95F92B706C754E90E11193A7559`
  - `layouts/admin.php` → `AFBEAE22960F7D90D61E9416535907332F887ADAA6A6A9A1B3D78E34B607738E`
  - `layouts/student.php` → `E04B3F8A1BB5E64F563D5113C96CD7B174605C78ABAB09FF2DEE50C91E869565`
- Smoke test produksi (skrip sementara, sudah dihapus) pada
  `2026-11-30T06:01:52+07:00` → `all_pass: true`:
  - login, halaman import, POST pratinjau Word `SOAL PJOK KELAS 10.docx`;
  - pratinjau memuat `.import-review`, tiga metrik, panel peringatan, teks
    mapel PJOK, dan `.import-confirm`;
  - layout memuat `app.css?v=20261130a`;
  - CSS produksi memuat aturan `.import-review__metrics` dan
    `.import-note--warning`;
  - `verify71.php` kembali `404`.
- `/health` → `200`,
  `{"status":"ok","timestamp":"2026-11-30T06:01:53+07:00"}`, PHP `8.3`.
- Tidak ada `.env`, dump SQL, arsip berisi data, log, upload, proctor, atau
  skrip diagnostik yang dikirim ke produksi.

## Delivery Gate antislop (mode DURING)

| Pemeriksaan | Hasil |
| --- | --- |
| R-02, tidak ada em dash pada teks baru | PASS |
| R-03, tidak ada overflow di 390 px, tombol 44 px | PASS, `scrollWidth 390`, tinggi tombol 44 px |
| R-17, angka berasal dari `valid`/`total` nyata | PASS |
| R-18, tidak ada testimoni | PASS, tidak ada komponen testimoni |
| R-23, tidak ada aset visual baru tanpa izin | PASS, ikon SVG fungsional sudah ada di halaman |
| R-24, tautan menuju halaman nyata | PASS, 3 tautan status 200 |
| R-25, kontras minimal AA | PASS, rasio terendah 6,19:1 |
| R-26, semua kontrol punya perilaku nyata | PASS, tautan 200 dan submit aktif |
| R-27, empty state tersedia untuk `Baris Valid` | PASS, `.import-empty-state` dipertahankan |
| R-28, tidak ada FAQ generik | PASS, tidak ada FAQ baru |
| R-32, keyboard dan fokus terlihat | PASS, outline solid 3 px saat fokus |
| R-33, tidak ada patch source/CSS oleh skrip eksternal | PASS, perubahan ditulis langsung di source |
| R-34, tidak ada theme toggle | PASS, tidak ada tema baru |
| R-35, aplikasi dijalankan dan seluruh kontrol diklik | PASS, daftar klik ada di tabel verifikasi lokal |
| R-36, tidak ada klaim performa/keamanan buatan | PASS |
| R-37, arah visual memakai `docs/design.md` | PASS, hijau sekolah existing tanpa identitas baru |
| R-38, konten memakai data pratinjau nyata | PASS |
| R-39, semantik, nama aksesibel, hover/focus, reduced motion | PASS, `section`/`h2` jelas, SVG dekoratif `aria-hidden`, motion dimatikan |
| R-40, tidak ada media baru atau angka性能 yang tidak diukur | PASS |
| R-01/R-12, warna dan bayangan punya alasan hierarki | PASS, alasan ditulis di bagian keputusan visual |
| R-04, ikon relevan | PASS, info untuk fallback, segitiga untuk peringatan |
| R-05/R-14/R-20/R-29/R-31, komposisi sesuai isi dan warna dibatasi | PASS, satu ringkasan, satu peringatan, dua tabel, satu konfirmasi |
| R-11/R-15/R-16, radius dan CTA spesifik sesuai sistem existing | PASS, CTA `Ya, Simpan ... Soal` |
| R-19, motion hanya transisi meter 0,2 detik | PASS, serta dimatikan untuk reduced motion |
| R-21/R-30, tidak ada dark mode atau tiruan produk lain | PASS |
| R-33, cache-buster naik di layout admin dan siswa | PASS, `20261130a` |
| Smoke produksi dan hash berkas | PASS, `all_pass: true`, 4 hash cocok |

**Delivery Gate: PASS.**
