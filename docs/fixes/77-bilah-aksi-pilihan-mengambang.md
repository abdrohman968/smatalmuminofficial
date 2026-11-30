# Fix 77 - Bilah aksi pilihan mengambang

## Masalah

Saat satu atau beberapa checkbox dicentang di daftar soal, bilah aksi massal muncul sebagai blok baru di atas tabel. Blok itu menggeser tabel ke bawah dan terasa seperti "baris baru". Pengguna ingin bilah itu mengambang, tidak menggeser tabel, dan berada di bagian bawah layar bagian tengah.

## Perubahan

- Form aksi massal daftar soal dan monitoring kini memakai kelas `bulk-bar--floating` di samping `bulk-bar`.
- `.bulk-bar.bulk-bar--floating` memakai `position: fixed`, `bottom: 20px`, `left: 50%`, dan `transform: translateX(-50%)` sehingga bilah mengambang di tengah bawah layar tanpa menggeser tabel.
- `z-index: 70` membuat bilah tetap berada di atas konten, tetapi di bawah modal dan dialog konfirmasi (`80` dan `150`).
- `width: max-content` dan `max-width: calc(100vw - 32px)` mencegah overflow pada layar sempit.
- Pada layar maksimal 640 px, bilah memakai `left: 16px`, `right: 16px`, dan `bottom: 12px` sehingga memanjang mengikuti lebar layar dengan jarak tepi yang rapi. Tombol aksi minimal 44 px agar memenuhi area sentuh.
- Cache-buster CSS naik dari `app.css?v=20261130c` menjadi `app.css?v=20261130d` di layout admin dan siswa. `app.js?v=20261129a` tidak berubah karena perilaku centang sudah memakai `hidden` dan tidak disentuh.

## Alasan keputusan

- Tujuan utamanya adalah menghilangkan pergeseran tabel. Posisi `fixed` menjaga bilah tetap terlihat tanpa ikut arus dokumen.
- Bilah ditempatkan di tengah bawah layar sesuai permintaan, bukan di tengah area konten yang berada di samping sidebar.
- Bayangan besar dipakai sekadar penanda elevasi karena bilah kini melayang di atas konten. Tidak ada warna, ikon, atau kontrol baru.
- Kelas modifier dipakai supaya aturan lama `.bulk-bar` tidak diubah dan halaman lain yang memakai kelas itu tetap aman.

## Verifikasi lokal

| Pemeriksaan | Hasil |
| --- | --- |
| `php -l` dua view, dua layout, dan dua file tes | PASS |
| `php vendor/bin/phpunit --filter 'AdminTransitionAnimationTest|QuestionWebRoutesTest'` | PASS, `OK (31 tests, 151 assertions)` |
| `php vendor/bin/phpunit` | PASS, `OK (319 tests, 1811 assertions)` |
| `php bin/console migrate:status` | `UP-TO-DATE`, 11 migrasi |
| Tes CSS bilah mengambang | PASS, aturan desktop dan 640 px cocok |
| Tes route daftar soal | PASS, kelas `bulk-bar--floating` hadir di markup |

## Verifikasi produksi

- Deploy via FTP hanya 5 berkas:
  `public/assets/css/app.css`, `app/Views/layouts/admin.php`,
  `app/Views/layouts/student.php`, `app/Views/admin/questions/index.php`, dan
  `app/Views/admin/monitoring/index.php`.
- Hash SHA-256 lokal = produksi:
  - `app.css` → `A181953B197E8F9E63E84BC866B7BDE39E33112BCC755BE9BA468AB0D722431D`
  - `layouts/admin.php` → `E6A2F1C2B04EB93195A696D6F85B756092F85E5E847E09C4BAAE6C1FA3006DEB`
  - `layouts/student.php` → `4D49AFF22D3ED19A671D18A98DF389130992518021E54214A93E62372F3D4735`
  - `questions/index.php` → `A1CF4D9D98AA80E8E9E579140432A5E8DE572377B6351FF3B8A2CFABDEFB0A98`
  - `monitoring/index.php` → `9A751EB330D9620A42E49E371D0594D0AAFECA90FC17C0859CCC3730CC32F08A`
- Chrome headless produksi pada `2026-11-30T08:15:48+07:00` → `ALL_PASS=true`, 25 pemeriksaan:
  - login admin, halaman daftar soal `?subject_id=13&class_id=1` terbuka, aset CSS `v=20261130d` terlayani;
  - bilah semula `display: none`, setelah satu checkbox dicentang menjadi `flex` dengan `position: fixed`;
  - jarak bawah 20 px, selisih tengah 0 px terhadap area konten, `z-index` 70;
  - posisi tabel 317 px sebelum dan sesudah dicentang, jadi tidak ada pergeseran;
  - penanda berubah menjadi `1 soal dipilih`, pilih semua menghasilkan `15 dari 15 soal`;
  - tombol Hapus membuka dialog konfirmasi, tombol Batal menutup dialog tanpa mengubah halaman atau data;
  - setelah pilihan dibatalkan bilah kembali tersembunyi;
  - pada layar 390 x 844, tidak ada overflow, bilah mengambang dengan tepi kiri dan kanan 16 px, jarak bawah 12 px, tombol terkecil 44 px;
  - halaman monitoring memakai kelas mengambang yang sama;
  - tanpa error console yang relevan dan tanpa respons 4xx/5xx;
  - `/health` `200`, `status ok`, PHP `8.3`.
- Peringatan `ViewTransition opt-in disabled` dari navigasi otomatis CDP sudah dikenal sejak Fix 74 dan tidak dihitung sebagai error aplikasi.
- Tidak ada soal, sesi, atau data produksi yang diubah. Aksi Hapus hanya dibuka sampai dialog konfirmasi lalu dibatalkan.

## Delivery Gate antislop (mode DURING)

| Pemeriksaan | Hasil |
| --- | --- |
| R-02, tidak ada em dash pada teks baru | PASS |
| R-03, tanpa overflow 390 px dan tombol minimal 44 px | PASS, `scrollWidth - innerWidth = 0`, tombol 44 px |
| R-17, tidak ada angka hiasan | PASS, angka berasal dari ukuran nyata dan jumlah soal |
| R-18, tidak ada testimoni | PASS |
| R-23, tidak ada aset visual baru | PASS |
| R-24, tautan menuju halaman nyata | PASS, tidak ada tautan baru |
| R-25, kontras minimal AA | PASS, warna dan teks bilah tidak diubah |
| R-26, semua kontrol punya perilaku nyata | PASS, Aktifkan, Nonaktifkan, Ekspor, dan Hapus tetap memakai aksi lama; Hapus membuka dialog yang bisa dibatalkan |
| R-27, empty state tersedia | PASS, bilah tersembunyi bila tidak ada pilihan |
| R-28, tidak ada FAQ generik | PASS |
| R-32, keyboard dan fokus terlihat | PASS, checkbox dan tombol native; dialog bisa ditutup dengan Escape |
| R-33, tidak ada patch oleh skrip eksternal | PASS, perubahan langsung di view dan CSS |
| R-34, tidak ada theme toggle | PASS |
| R-35, aplikasi dijalankan dan alur diuji | PASS, 25 pemeriksaan Chrome headless pada produksi, termasuk centang, pilih semua, batal hapus, dan lebar 390 px |
| R-36, tidak ada klaim performa/keamanan buatan | PASS |
| R-37, arah visual memakai `docs/design.md` | PASS, tidak ada keputusan visual baru selain posisi bilah yang diminta |
| R-38, konten memakai data nyata | PASS, jumlah soal dan ukuran berasal dari halaman produksi |
| R-39, semantik, nama aksesibel, hover/focus | PASS, tidak ada markup kontrol baru |
| R-40, tidak ada media baru atau angka yang tidak diukur | PASS |
| R-01/R-12, warna dan bayangan punya alasan hierarki | PASS, bayangan menandakan elevasi bilah yang melayang |
| R-04, ikon relevan | PASS, tidak ada ikon baru |
| R-05/R-14/R-20/R-29/R-31, komposisi dan identitas sesuai isi | PASS, tampilan lain tidak berubah |
| R-06/R-08/R-09/R-10/R-11/R-13/R-19/R-21/R-22/R-30, tidak ada teknik baru tanpa alasan | PASS, hanya posisi fixed dan bayangan yang diperlukan |
| R-15/R-16, CTA dan bahasa spesifik | PASS, label tombol tidak diubah |
| Smoke produksi dan hash berkas | PASS, `ALL_PASS=true`, 5 hash cocok |

**Delivery Gate: PASS.**
