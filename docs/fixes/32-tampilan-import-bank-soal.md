# Fix 32 — Tampilan Import Bank Soal: tombol, teks ringkas, template Word dan Excel

**Tanggal:** 28 November 2026
**Ruang lingkup:** Halaman Import Bank Soal, halaman pratinjau, route template,
service import Word, CSS admin, dan tes regresi.
**Status:** Selesai. Perubahan view, CSS, controller, route, service, dan tes;
tidak ada migrasi database.
**Cache-buster:** CSS dan JS `20261127j` pada layout admin dan siswa.

## Design Read

Halaman ini dibaca sebagai: admin import untuk guru, memakai bahasa visual
hijau admin yang sudah ada di `public/assets/css/app.css`, dial
**ENERGY 1 / RHYTHM 1 / MOTION 1**. Arah desain berasal dari design system yang
sudah dipakai aplikasi dan catatan referensi visual di `public/assets/css/app.css`
(header file dan folder `/visual`), bukan desain baru tanpa arah.

## Temuan

- Teks pembuka dan keterapan kolom terlalu panjang untuk langkah "unggah file".
- Area unggah hanya berupa teks dan input file sistem, tanpa tombol yang jelas.
- Tombol lanjut memakai ikon panah dekoratif dan label panjang.
- Hanya tersedia template Excel. Template Word tidak ada, padahal halaman
  menerima `.docx`.
- Tombol batal di pratinjau dan kartu mapel sudah membawa `subject_id`, tetapi
  dua tautan template belum muncul di satu tempat yang mudah ditemukan.

## Perbaikan

### Tampilan dan teks

- `app/Views/admin/questions/folders.php` tidak diubah di fix ini.
  `app/Views/admin/questions/import.php` dipangkas:
  - judul halaman tetap "Import Bank Soal", deskripsi menjadi satu kalimat;
  - langkah disingkat jadi Unggah, Pratinjau, Simpan;
  - kartu utama bernama "Unggah file soal", keterangan format satu kalimat;
  - label mapel dan kelas disingkat, bantuan field menjadi satu kalimat;
  - area unggah mendapat tombol "Pilih dari perangkat" di dalam `<label>` yang
    tetap mengaktifkan `<input type="file">`;
  - tombol lanjut menjadi "Lihat Pratinjau", ikon panah dekoratif dihapus;
  - kartu samping memuat aturan singkat dan dua tautan template, Excel dan
    Word, masing-masing menuju route nyata.
- `app/Views/admin/questions/import_preview.php`: deskripsi singkat, langkah
  mengikuti halaman unggah, dan teks konfirmasi dipangkas tanpa mengubah alur
  simpan.
- `public/assets/css/app.css`: `.import-pick` tidak menangkap klik sendiri
  supaya klik jatuh ke label, `.import-formats` dibatasi lebarannya,
  `.import-template-actions` menyusun dua tombol template, dan pada layar
  sampai 720 px semua tombol import tinggi minimal 44 px.

### Template Word

- `app/Services/WordQuestionImportService.php` mendapat `generateTemplate()`.
  File `.docx` dibuat langsung dengan `ZipArchive` tanpa dependensi baru.
  Isinya memakai kode/nama mapel aktif dari database, petunjuk singkat, serta
  contoh soal pilihan ganda, esai, dan benar/salah yang lolos preview apa adanya.
- `app/Controllers/Admin/QuestionController.php` mendapat
  `downloadWordTemplate()` dengan tipe dan nama berkas `template_bank_soal.docx`.
- `routes/web.php` menambah `GET /admin/questions/import/template/word`.
  Route `GET /admin/questions/import/template` untuk Excel tetap dipertahankan.

Template Excel tidak diubah strukturnya. Lembar `Template Bank Soal`,
`Petunjuk`, dan `Daftar Mapel` tetap seperti sebelum ini.

## Alasan keputusan (R-31)

- Tombol "Pilih dari perangkat" memakai `btn-secondary`: area unggah sudah
  menjadi titik fokus, tombol ini hanya memberi affordance klik.
- "Lihat Pratinjau" memakai `btn-primary`: kata kerja spesifik untuk langkah
  berikutnya, bukan CTA umum.
- Dua tombol template ditumpuk: sidebar hanya 320 px dan kedua tautan sama
  pentingnya, jadi tidak ada hierarki palsu antarformat.
- Ikon unggah dan ikon dokumen dipakai karena keduanya menggambarkan aksi dan
  format yang sebenarnya.
- Tidak ada animasi atau bayangan baru: alat admin memakai MOTION 1 dan teks
  harus tetap mudah dibaca saat dipindai cepat.
- Tinggi minimal 44 px di layar kecil dipakai supaya jari manusia bisa
  menekan tombol tanpa satu jari menutup tombol lain.

## Verifikasi

- `php -l` lolos untuk `WordQuestionImportService.php`, `QuestionController.php`,
  `routes/web.php`, `import.php`, `import_preview.php`, dan kedua file tes.
- `php vendor/bin/phpunit --filter 'QuestionWebRoutesTest|WordQuestionImportServiceTest'`
  → **OK (12 tests, 53 assertions)**.
- `php vendor/bin/phpunit` → **OK (205 tests, 1219 assertions)**.
- Tes baru memastikan halaman unggah menampilkan kedua tautan template, dan
  template Word yang dihasilkan bisa dibuka sebagai zip, dipreview menjadi
  3 soal valid, dengan tipe `single_choice`, `essay`, dan `true_false`.

### Click-through Chrome

Aplikasi dijalankan dengan `php -S 127.0.0.1:8099 -t public public/router.php`,
lalu dibuka di Chrome headless 1440x900. Login admin berhasil, halaman
`/admin/questions/import` termuat, dan tindakan berikut dicatat:

| Tindakan | Hasil |
| --- | --- |
| Klik tombol "Pilih dari perangkat" | Event klik sampai ke input file |
| Kirim formulir tanpa file | `checkValidity()` false, submit tertahan |
| Buka tautan template Excel lewat `fetch()` | 200, `template_bank_soal.xlsx`, contentType xlsx, magic `PK` |
| Buka tautan template Word lewat `fetch()` | 200, `template_bank_soal.docx`, contentType docx, magic `PK` |
| Ukur lebar desktop | `scrollWidth` 1418 = `innerWidth` 1418 |
| Ukur layar 390x844 | `scrollWidth` 390 = `innerWidth` 390, ketiga tombol tinggi 44 px |

CSS terlayani sebagai `/assets/css/app.css?v=20261127j`. Console mencatat tiga
404 untuk `/media/branding/b_df263fb159ed4aca629a56c30a6cea2e.png` dan satu
peringatan ViewTransition dari aset lama. Keduanya berasal dari layout global
yang sudah ada, bukan dari halaman import, dan tidak ditambahkan di fix ini.

## Delivery Gate antislop (mode DURING)

### Block 1, Hard Gate

- R-02 PASS: seluruh teks baru bebas tanda pisah em; tes memastikan label lama
  "Validasi &amp; Buka Preview" tidak kembali.
- R-03 PASS: Chrome 390x844 tidak punya overflow horizontal dan tombol 44 px.
- R-17, R-18, R-23, R-24, R-28, R-36, R-38 PASS: tidak ada statistik,
  testimoni, aset baru, tautan kosong, FAQ, atau klaim buatan. Nama mapel pada
  template diambil dari data aktif yang sebenarnya.
- R-25 PASS: teks memakai token `--ink-600`/`--ink-500` di atas permukaan putih
  atau `#fbfcfc`, dan tombol primer putih di atas `--brand-900`.
- R-26 PASS: tombol pilih mengaktifkan input file, formulir kosong tertahan,
  dua tautan template menghasilkan berkas nyata, tautan kembali menuju
  `/admin/questions`.
- R-27 PASS: pratinjau punya keadaan kosong "Tidak Ada Baris Valid", keadaan
  error "Baris Error", dan daftar peringatan. Unggah memakai POST penuh, bukan
  permintaan async tersembunyi.
- R-32 PASS: semua kontrol berupa `label`, `select`, `input`, `button`, atau
  `a href` bawaan; `.import-drop:focus-within` memberi cincin fokus dan tidak
  ada `outline: none` baru.
- R-33 PASS: seluruh perubahan ditulis langsung di sumber, tanpa skrip patch.
- R-34 PASS: halaman tidak menambah atau mengubah theme toggle.
- R-35 PASS: click-through Chrome tercatat di tabel di atas, termasuk formulir
  kosong, kedua template, desktop, dan 390 px.
- R-39 PASS: ikon dekoratif diberi `aria-hidden`, input file punya label tajuk
  dan `aria-describedby`, `label` berkursor pointer, tombol memiliki keadaan
  hover/active bawaan, dan Motion 1 dipatuhi.
- R-40 PASS: tidak ada gambar, video, iframe, atau skrip pihak ketiga baru.

### Block 2, Purpose-Gate

- R-01, R-07, R-10, R-12, R-13 PASS: tidak ada gradien, pola latar,
  glassmorphism, glow, atau bayangan baru.
- R-04, R-08 PASS: ikon unggah dan dokumen sesuai isi; panah dekoratif dihapus.
- R-06 PASS: tipografi memakai font yang sudah ditetapkan design system.
- R-09, R-14, R-19, R-22 PASS: tidak ada badge baru, kartu seragam baru,
  animasi, atau ilustrasi generik.

### Block 3, Liveliness

- Dials PASS: ENERGY 1 / RHYTHM 1 / MOTION 1 dinyatakan dan dipatuhi.
- Fokus PASS: area unggah adalah satu titik fokus di kartu utama.
- Ruang PASS: jarak antarfield dan kartu memisahkan langkah, bukan sisa ruang.
- Aksen PASS: hijau brand hanya dipakai pada ikon unggah dan tombol utama.
- Motif PASS: kartu `settings-card` dan sudut konsisten dipertahankan.
- Design Read PASS: dinyatakan di awal catatan ini.

### Block 4, Craftsmanship dan Quality Locks

- C-1 sampai C-5 PASS: tiap keputusan beralasan di atas, semua kontrol bekerja,
  tidak ada seksi template, keadaan kosong dan error tersedia, dan tidak ada
  klaim buatan.
- R-05, R-11, R-15, R-16, R-20, R-21, R-29, R-30, R-31 PASS: tiga langkah
  menggambarkan alur nyata, radius mengikuti sistem, CTA spesifik, tidak ada
  buzzword, palet tidak bertambah, dan tidak ada tiruan produk lain.
