# Fix 38: Audit Lihat dan Edit Soal

**Tanggal:** 28 November 2026
**Ruang lingkup:** daftar Bank Soal, modal pratinjau, form edit, draf validasi, pembatasan guru, dan target sentuh ponsel.
**Status:** Selesai. Tidak ada migrasi database dan tidak ada route lama yang dihapus.
**Cache-buster:** CSS dan JS `20261127n` pada layout admin dan siswa.

## Design Read

ENERGY 1 / RHYTHM 1 / MOTION 1. Fitur ini memakai design system Bank Soal yang sudah ada. Perubahan hanya memperbaiki alur membaca dan menyimpan soal, serta menaikkan area sentuh ke 44 px di layar ponsel.

## Permintaan

Audit ulang tombol Lihat/Pratinjau dan Edit pada Bank Soal, termasuk tampilan daftar, modal, formulir, dan validasi.

## Temuan dan perbaikan

### 1. Rumus pada daftar soal terbaca sebagai teks gabungan

`HtmlSanitizer::toPlainText()` membuang tag rumus sehingga `1/2` tampil sebagai `12` di tabel. Fungsi kini mengganti elemen bertanda `data-plain` dengan teks aslinya sebelum membersihkan tag. `tests/Unit/HtmlSanitizerTest.php` ditambah assertion untuk kasus ini.

### 2. Normalisasi jawaban merusak kunci rumus

`GradingService::normalizeText()` memakai `strip_tags()` sehingga kunci isian singkat `1/2` berubah menjadi `12`. Metode kini mendelegasi ke `HtmlSanitizer::toPlainText()`, sehingga penilaian memakai padanan teks yang sama dengan tampilan.

### 3. Aksi form edit tidak sejalan dengan route penyimpanan

Form edit dipastikan mempost ke `POST /admin/questions/{id}`, bukan `/admin/questions/{id}/edit`. Route lama `GET /admin/questions/{id}/edit` tetap dipakai untuk membuka form. Alias POST `/edit` tidak ditambahkan karena aksi canonical sudah benar.

### 4. Modal pratinjau tidak menampilkan pembahasan

`previewPayload()` sudah mengirim `explanation` dan CSS `.qp-explanation` sudah ada, tetapi `_preview_modal.php` tidak merendernya. Modal kini menambah seksi `Pembahasan` hanya saat pembahasan tidak kosong. Nilai kosong dinormalisasi menjadi `null` di controller agar string HTML tidak dikirim.

### 5. Draf validasi edit menimpa identitas soal

`showEdit()` memakai `$draft ?? $question`, sehingga draf yang tidak membawa `id` dapat menampilkan `Soal #0` dan action `/admin/questions/0`. Draf kini di-merge ke data soal asli, jadi identitas, pembuat, dan metadata tidak berubah.

### 6. Draf bisa tertukar antar form dan antar soal

Draf validasi sebelumnya disimpan global. `rememberFormDraft()` dan `pullFormDraft()` kini memakai scope `create` atau `edit:{id}`. Draf soal pertama tidak muncul di soal kedua, dan draf create tidak muncul di form edit.

### 7. Mapel atau kelas nonaktif hilang dari form edit

`allActive()` membuat pilihan mapel/kelas kosong bila soal masih memakai data yang sudah dinonaktifkan. `showEdit()` kini memakai `subjectOptionsForQuestion()` dan `classOptionsForPrefill()`, sehingga opsi yang sedang dipakai soal tetap tampil dan terpilih. `buildPayload()` memang sudah memvalidasi lewat `find()`, jadi data nonaktif memang sah untuk soal lama.

### 8. Area sentuh di Bank Soal di bawah 44 px pada 390 px

Probe Chrome 158 pada 390x844 mengukur tombol Pratinjau dan Simpan/Batal 40 px serta tombol menu baris 30 px. CSS ditambahkan secara scoped untuk `.question-table-card` dan `.question-edit-head`, sehingga kontrol Bank Soal berubah menjadi 44 px tanpa mengubah tombol halaman lain. Cache-buster naik ke `20261127n`.

### 9. Pembatasan pratinjau guru belum punya regresi

`preview()` sudah menolak guru yang membuka soal guru lain dengan 403, tetapi belum ada tesnya. Tes integrasi ditambah untuk status 403, serta untuk 200 dengan pembahasan dan 404 saat soal tidak ada.

## Alasan keputusan (R-31)

- Perbaikan rumus ditempatkan di `HtmlSanitizer` supaya daftar, form, pratinjau, dan penilaian memakai satu aturan.
- Scope draf memakai ID soal agar dua form edit tidak saling menimpa tanpa menambah kolom database.
- Opsi nonaktif hanya ditambahkan bila sedang dipakai soal, bukan mengubah dropdown semua halaman.
- Area sentuh 44 px dibatasi pada tabel Bank Soal dan form soal agar halaman lain tidak bergeser.

## Verifikasi

- `php -l` lolos untuk `QuestionController.php`, `HtmlSanitizer.php`, `GradingService.php`, `_preview_modal.php`, `index.php`, `edit.php`, kedua layout, `routes/web.php`, dan kedua file tes yang diubah.
- `php vendor/bin/phpunit --filter 'QuestionWebRoutesTest|HtmlSanitizerTest|GradingNewTypesTest'` → **OK (24 tests, 108 assertions)**.
- `php vendor/bin/phpunit` → **OK (217 tests, 1293 assertions)**.
- `php bin/console migrate:status` → `STATUS: UP-TO-DATE`, `Migrasi terapan: 7`.
- `QuestionWebRoutesTest` baru mencakup: pratinjau 200 dengan `data-plain` dan pembahasan, pratinjau 404, pratinjau 403 untuk guru lain, POST edit ke route canonical, draf edit mempertahankan identitas, draf tidak bocor ke soal lain, dan opsi mapel/kelas nonaktif tetap terpilih.

### Click-through Chrome

Aplikasi dijalankan dengan `php -S 127.0.0.1:8099 -t public public/router.php`, lalu dibuka di Chrome headless 158 dengan jendela 1440x900 dan 390x844. Satu soal sementara berisi pecahan dan pembahasan dibuat untuk probe, lalu dihapus setelahnya. Server uji dimatikan.

| Tindakan | Hasil |
| --- | --- |
| Login admin dan buka daftar soal mapel | Berhasil, `scrollWidth - innerWidth = 0` |
| Klik Pratinjau Soal dari daftar | Modal menampilkan `Hitung 1/2 dari 10.`, kunci `B`, dan `Karena 1/2 x 10 = 5.` |
| Cek rumus di pembahasan | `[data-plain="1/2"]` tetap ada |
| Buka Edit Butir Soal | Judul `Edit Butir Soal`, identitas `Soal #72`, action `/admin/questions/72`, mapel terpilih |
| Klik Pratinjau Soal dari halaman edit | Pembahasan tampil sama |
| Ukur 390x844 pada form edit | Overflow 0, Pratinjau/Simpan/Batal 44 px |
| Ukur 390x844 pada daftar soal | Overflow 0, menu baris 44 px |
| Cek cache-buster | `/assets/css/app.css?v=20261127n` dan `/assets/js/app.js?v=20261127n` |
| Cek respons jaringan | Hanya 404 aset branding lama `b_df263fb159ed4aca629a56c30a6cea2e.png`, bukan dari fitur soal |

## Delivery Gate antislop (mode DURING)

### Block 1, Hard Gate

- R-02 PASS: teks baru di kode, tes, dan catatan ini bebas tanda pisah em.
- R-03 PASS: probe 390x844 memberi overflow 0 dan semua kontrol Bank Soal berukuran 44 px.
- R-17 PASS: angka dalam catatan berasal dari PHPUnit dan pengukuran Chrome, bukan data rekaan.
- R-18 PASS: tidak ada testimoni atau identitas rekaan.
- R-23 PASS: tidak ada aset, logo, avatar, atau navigasi baru.
- R-24 PASS: tautan yang dipakai sudah ada, termasuk action form edit dan back-link.
- R-25 PASS: tidak ada warna atau teks baru yang mengubah kontras.
- R-26 PASS: tombol Pratinjau, Edit, Simpan, Batal, dan menu baris semuanya memakai handler atau action nyata.
- R-27 PASS: daftar kosong, keadaan memuat, dan keadaan gagal pratinjau sudah ada di `index.php` dan `_preview_modal.php`.
- R-28 PASS: tidak ada FAQ baru.
- R-32 PASS: kontrol tetap memakai `button`, `a`, dan `select` bawaan dengan fokus yang sudah ada di sistem.
- R-33 PASS: perubahan ditulis langsung di sumber, tanpa skrip patch.
- R-34 PASS: tidak ada theme toggle baru.
- R-35 PASS: aplikasi dijalankan dan click-through Chrome dicatat pada tabel di atas.
- R-36 PASS: tidak ada klaim keamanan atau kinerja buatan.
- R-37 PASS: arah diambil dari design system Bank Soal dan dial dinyatakan di awal catatan.
- R-38 PASS: tidak ada konten rekaan yang dibuat sebagai nyata.
- R-39 PASS: target sentuh 44 px, label dan aria sudah ada, dan tidak ada motion baru.
- R-40 PASS: tidak ada media baru, skrip pihak ketiga, atau angka kinerja yang tidak diukur.

### Block 2, Purpose-Gate

- R-01 PASS: tidak ada gradien atau glow baru.
- R-04 PASS: tidak ada ikon generik baru, ikon yang dipakai sudah menjelaskan aksi.
- R-06 PASS: tipografi memakai kelas design system yang ada.
- R-07 PASS: tidak ada pola latar baru.
- R-08 PASS: tidak ada panah dekoratif baru.
- R-09 PASS: badge yang tampil adalah status soal dan tipe soal yang sudah ada.
- R-10 PASS: tidak ada glassmorphism baru.
- R-12 PASS: tidak ada bayangan besar baru.
- R-13 PASS: tidak ada glow baru.
- R-14 PASS: tidak ada kartu seragam baru.
- R-19 PASS: tidak ada animasi baru.
- R-22 PASS: tidak ada ilustrasi generik baru.

### Block 3, Liveliness

- Dials PASS: ENERGY 1 / RHYTHM 1 / MOTION 1 dinyatakan dan dipatuhi.
- Fokus PASS: fokus tetap pada naskah soal, kunci, dan pembahasan.
- Ruang PASS: seksi Pembahasan hanya muncul saat ada isinya, bukan pengisi template.
- Aksen PASS: palet tidak bertambah.
- Motif PASS: kartu, badge, dan radius tetap mengikuti sistem Bank Soal.
- Design Read PASS: dinyatakan di awal catatan ini.

### Block 4, Craftsmanship dan Quality Locks

- C-1 PASS: setiap perubahan punya alasan yang ditulis di bagian keputusan.
- C-2 PASS: semua kontrol yang diuji memiliki aksi nyata dan umpan balik.
- C-3 PASS: tidak ada seksi baru selain pembahasan yang memang dijanjikan form.
- C-4 PASS: keadaan 200, 403, 404, draf gagal, dan layar 390 px diuji.
- C-5 PASS: tidak ada testimoni, statistik, atau klaim buatan.
- R-05 PASS: struktur daftar dan form tidak mengikuti template generik baru.
- R-11 PASS: radius tombol dan kartu tidak diubah.
- R-15 PASS: CTA memakai label spesifik, bukan `Learn More` atau sejenisnya.
- R-16 PASS: tidak ada buzzword baru.
- R-20 PASS: identitas visual Bank Soal tetap dikenali.
- R-21 PASS: tidak ada perubahan tema.
- R-29 PASS: palet tidak bertambah.
- R-30 PASS: tidak ada tiruan produk lain.
- R-31 PASS: alasan setiap keputusan ditulis di atas.
