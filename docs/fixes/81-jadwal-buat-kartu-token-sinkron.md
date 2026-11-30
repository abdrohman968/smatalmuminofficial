# Fix 81 - Jadwal langsung buat kartu dan token

## Masalah

Saat jadwal ujian dibuat, aplikasi mengarahkan admin ke halaman
`Alokasi Bank Soal`. Token memang sudah diterbitkan, tetapi hanya tampil
sekali di pesan singkat dan kartu jadwal masih memuat tautan `Token aktif
tersedia`. Soal Bank Soal belum ikut tersinkron saat jadwal dibuat, sehingga
admin harus membuka halaman alokasi dan memilih soal lagi.

Tombol create juga masih berbunyi `Simpan & Lanjut ke Bank Soal`, padahal
tujuan berikutnya bukan lagi halaman tersebut. Di sisi lain, token buatan
sendiri masih boleh 4 karakter, sementara kebutuhan terbaru adalah 6 sampai
8 karakter dan huruf kecil harus tetap diterima saat siswa mengetik token.

## Perubahan

Di `ExamController.php`:

- `store()` mengambil soal aktif Bank Soal untuk mapel yang dipilih, kelas
  yang dicentang, dan folder `Umum` dengan `class_id = 0`.
- Hasil pengambilan itu dikirim sebagai pool soal saat `exams->create()`,
  jadi jadwal yang baru dibuat langsung memiliki `exam_question_pool`.
- Token tetap diterbitkan di transaksi create yang sama. Pesan singkat
  sekarang memuat token 6 sampai 8 karakter dan jumlah soal yang
  tersinkron.
- Redirect sukses diubah dari `/admin/exams/{id}/questions` menjadi
  `/admin/exams`.
- `index()` menambahkan `active_token` pada setiap baris kartu dengan
  mendekripsi token aktif dari `exam_tokens`.
- Route lama `GET /admin/exams/{id}/questions` dan
  `GET|POST /admin/exams/{id}/tokens` tidak dihapus. Menu `Lihat/Edit Soal`
  dan kelola token masih tetap available.

Di `exams/index.php`:

- Baris Token pada kartu menampilkan kode token aktif bila tersedia.
- Bila tidak ada token yang bisa didekripsi, kartu masih memakai tautan
  lama ke halaman Token Ujian.

Di `exams/create.php` dan bagian modal create pada `exams/index.php`:

- Label tombol diubah menjadi `Simpan Jadwal & Token`.
- Label lama `Lanjut ke Bank Soal` dihapus dari kedua jalur create.

Di `TokenService.php`:

- `normalize()` menerima hanya 6 sampai 8 karakterhuruf atau angka.
- `consumeLocked()` memakai aturan panjang yang sama, sehingga token 4
  karakter ditolak baik saat diterbitkan maupun saat dipakai siswa.
- Huruf kecil tetap dinormalisasi menjadi huruf besar, jadi token dari kartu
  dan ketikan siswa tetap cocok lewat hash SHA-256 yang sama.

Tidak ada perubahan migrasi, CSS, JS, route, atau cache-buster. Nilai
`app.css?v=20261130d` dan `app.js?v=20261129a` tetap dipakai.

## Alasan keputusan

- Admin butuh kartu dan token saat jadwal dibuat, bukan halaman alokasi.
- Token harus terlihat di kartu supaya bisa langsung dibagikan sebelum ujian
  dimulai.
- Folder `Umum` ikut tersinkron karena soal tanpa kelas memang berlaku umum
  untuk semua kelas ujian.
- Panjang 6 sampai 8 karakter memberi cukup ruang kode tanpa mengubah alur
  siswa. Huruf kecil diterima agar siswa tidak gagal hanya karena beda huruf.
- Route lama dipertahankan supaya edit soal dan rotasi token tidak rusak.

## Verifikasi lokal

| Pemeriksaan | Hasil |
| --- | --- |
| `php -l` pada enam berkas yang diubah | PASS |
| Tes targeted 4 kasus | PASS, `OK (4 tests, 21 assertions)` |
| `php vendor/bin/phpunit` | PASS, `OK (326 tests, 1889 assertions)` |
| `php bin/console migrate:status` | `UP-TO-DATE`, 11 migrasi |
| `git diff --check` | PASS, hanya peringatan konversi LF ke CRLF |

Tes baru dan pembaruan:

- `ExamWebRoutesTest::testCreateSyncsBankSoalAndShowsTokenOnCard` memastikan
  redirect ke `/admin/exams`, pool soal terisi, token 6 sampai 8 karakter
  muncul di flash, hash cocok, dan token tampil di kartu.
- `ExamWebRoutesTest::testIndexShowsActiveTokenOnCardAndQuestionPageDoesNot`
  menggantikan ekspektasi lama bahwa kartu tidak boleh menampilkan token.
- `ExamWebRoutesTest::testRendersExamCreateRoute` memastikan label tombol
  `Simpan Jadwal & Token` dan tidak ada label `Lanjut ke Bank Soal`.
- `TokenServiceTest::testAcceptsSixToEightCharacterTokenRegardlessOfCase`
  memastikan huruf kecil diterima, token 4 karakter ditolak saat terbit,
  dan token 4 karakter ditolak saat dipakai siswa.

## Verifikasi produksi

- Deploy via FTP empat berkas:
  - `app/Controllers/Admin/ExamController.php`
    `35401890892E4DA0C21FAA40D3FB825DA07398201A46524F561AEDBA47EBA725`
  - `app/Services/TokenService.php`
    `0B5BFDF27DDD237B0963C1A9BBE5A6C59F5737FDD3D715EACCBF0FCC5A3A8733`
  - `app/Views/admin/exams/index.php`
    `9C6248EF0149FA7A607CABEAAABE56F0620B9C8DA440B46A3F6B96874EFB1840`
  - `app/Views/admin/exams/create.php`
    `33913BA13F207489241E2BADB616043FBDDF34D09D4F5E76552119DE3FD262BA`
- Hash SHA-256 lokal sama dengan produksi untuk keempat berkas.
- `/health` sebelum dan sesudah deploy: `200`,
  `{"status":"ok"}`, waktu `2026-11-30T10:17:50+07:00` dan
  `2026-11-30T10:20:19+07:00`.
- Chrome headless produksi pada `2026-11-30T10:23:19 WIB` → `ALL_PASS=true`:
  - login admin berhasil;
  - halaman create memuat tombol `Simpan Jadwal & Token` dan tidak memuat
    `Lanjut ke Bank Soal`;
  - submit jadwal uji dengan mapel PJOK dan Kelas 1 diarahkan ke
    `/admin/exams`, bukan ke halaman questions atau tokens;
  - judul jadwal tampil di kartu;
  - token 8 karakter tampil di flash dan di kode kartu;
  - pesan `45 soal tersinkron dari Bank Soal` tampil;
  - verifikasi database produksi menunjukkan `pool_count = 45`,
    `class_ids = [1]`, status `draft`, dan hash token aktif cocok dengan
    token yang ditampilkan;
  - jadwal uji dihapus permanen setelah smoke;
  - berkas probe verifikasi dihapus dari FTP dan kini mengembalikan `404`;
  - tanpa error console aplikasi dan tanpa respons 4xx atau 5xx.
- Peringatan `ViewTransition opt-in disabled` dari navigasi otomatis CDP
  sudah dikenal sejak Fix 74 dan tidak dihitung sebagai error aplikasi.

## Delivery Gate antislop (mode DURING)

| Pemeriksaan | Hasil |
| --- | --- |
| R-02, tidak ada em dash pada teks baru | PASS, teks baru memakai titik dan koma |
| R-03, tidak ada overflow atau perubahan area sentuh | PASS, hanya mengganti isi teks dan elemen `code` pada kartu yang sudah ada |
| R-17, tidak ada angka hiasan | PASS, angka 45 berasal dari hitungan soal nyata di produksi |
| R-18, tidak ada testimoni | PASS |
| R-23, tidak ada aset visual baru | PASS |
| R-24, tidak ada tautan navigasi baru | PASS, tautan token lama tetap pada tempatnya |
| R-25, kontras tidak berubah | PASS, memakai kelas `exam-card-token` yang sudah ada |
| R-26, semua kontrol punya perilaku nyata | PASS, tombol create menyimpan jadwal dan form hapus masih bekerja |
| R-27, empty state tidak berubah | PASS, kondisi tanpa token masih memakai tautan lama |
| R-28, tidak ada FAQ generik | PASS |
| R-32, keyboard dan fokus tidak berubah | PASS, tidak ada kontrol kustom baru |
| R-33, tidak ada patch skrip eksternal | PASS, perubahan langsung di sumber |
| R-34, tidak ada theme toggle baru | PASS |
| R-35, aplikasi dijalankan dan alur diklik | PASS, login → create → submit → kartu → hapus tercatat di smoke Chrome |
| R-36, tidak ada klaim performa atau keamanan buatan | PASS |
| R-37, arah visual memakai `docs/design.md` | PASS, gaya kartu dan chip token sudah sesuai sistem desain |
| R-38, konten memakai data nyata | PASS, judul, token, kelas, dan jumlah soal berasal dari smoke produksi |
| R-39, tidak ada markup kontrol baru | PASS, `code` bukan elemen interaktif |
| R-40, tidak ada media baru atau angka yang tidak diukur | PASS |
| R-01/R-12, warna dan bayangan tidak berubah | PASS |
| R-04, tidak ada ikon baru | PASS |
| R-05/R-14/R-20/R-29/R-31, komposisi dan identitas sesuai isi | PASS, kartu jadwal tetap memakai tata letak lama |
| R-06/R-08/R-09/R-10/R-11/R-13/R-15/R-16/R-19/R-21/R-22/R-30, tidak ada teknik baru tanpa alasan | PASS |

**Delivery Gate: PASS.**
