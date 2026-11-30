# Fix 82 - Soal kelas 12 digabungkan, tidak berlipat

## Masalah

Bank Soal PJOK memiliki 45 butir aktif di setiap folder kelas, termasuk XII A
dan XII B. Kedua folder kelas 12 berisi butir yang sama persil. Saat jadwal
dibuat dengan mencentang XII A dan XII B, `bankPool()` mengambil kedua folder
itu sehingga 90 butir masuk ke `exam_question_pool`. Admin mengira soal
bertambah, padahal isinya hanya duplikat.

Bukti produksi sebelum perbaikan: jadwal `PJOK-12` ID `9` berstatus arsip
memiliki `pool_count = 90` dan dua kelas, sementara jadwal `PJOK-12` ID `10`
yang hanya memakai satu kelas memiliki `pool_count = 45`.

## Perubahan

Di `ExamController.php`, `bankPool()` sekarang:

- mengambil `question_type`, `question_text`, `default_points`, dan opsi dari
  `question_options` untuk setiap calon soal;
- membuat sidik jari konten dari tipe, teks yang sudah didekode dan dirapikan
  spasinya, nilai poin, serta daftar opsi lengkap dengan `match_text` dan
  penanda kunci;
- melewati butir yang sidik jarinya sudah pernah muncul, sehingga hanya satu
  baris yang dipakai untuk satu butir yang identik;
- menyimpan butir pertama yang ditemukan, yaitu yang `class_id`-nya paling
  kecil dan `id`-nya paling kecil, sehingga XII A dipakai sebelum XII B.

Dua method privat baru ditambahkan: `optionsByQuestion()` untuk mengambil opsi
sekaligus dan `questionFingerprint()` untuk menghitung sidik jari dengan
`hash('sha256', ...)`. Keduanya hanya dipakai oleh `bankPool()`.

Tidak ada perubahan pada `ExamRepository`, route, tabel, migrasi, CSS, JS, atau
cache-buster. Nilai `app.css?v=20261130d` dan `app.js?v=20261129a` tetap sama.

Jadwal lama tidak diubah. Jadwal arsip ID `9` tetap memiliki 90 butir karena
sudah memiliki 16 sesi peserta. Mengubahnya akan merusak integritas riwayat.
Perbaikan ini hanya berlaku saat jadwal baru dibuat.

## Alasan keputusan

- Penggabungan berbasis konten, bukan berbasis `question_id`, karena butir di
  XII A dan XII B adalah baris berbeda dengan teks yang sama.
- Opsi ikut masuk sidik jari supaya dua soal dengan batang sama tetapi pilihan
  berbeda tidak salah digabung.
- Teks didekode dan spasinya dirapikan supaya perbedaan entitas HTML atau
  spasi berlebih tidak menghalangi penggabungan.
- Jadwal lama yang sudah dipakai siswa dibiarkan apa adanya demi integritas.

## Verifikasi lokal

| Pemeriksaan | Hasil |
| --- | --- |
| `php -l` pada `ExamController.php` dan `ExamWebRoutesTest.php` | PASS |
| Tes targeted 5 kasus | PASS, `OK (5 tests, 26 assertions)` |
| `php vendor/bin/phpunit` | PASS, `OK (327 tests, 1894 assertions)` |
| `php bin/console migrate:status` | `UP-TO-DATE`, 11 migrasi |
| `git diff --check` | PASS, hanya peringatan konversi LF ke CRLF |

Tes baru `ExamWebRoutesTest::testGrade12DuplicateQuestionsAreMergedNotAdded`
membuat dua kelas grade 12, memasang dua soal identik lengkap dengan opsi A dan
B, lalu membuat jadwal yang mencentang kedua kelas itu. Tes memastikan hanya
satu dari dua `question_id` yang masuk pool. Kelas dan soal uji dibersihkan di
`tearDown()`.

## Verifikasi produksi

- Deploy via FTP satu berkas:
  `app/Controllers/Admin/ExamController.php`, SHA-256
  `BDE2649023073525BEF469F2B2B5D54CBBDD038CE3DACF6B738A67D841F2DE16`.
- Hash SHA-256 lokal sama dengan produksi.
- `/health` sebelum dan sesudah deploy: `200`, `status ok`, waktu
  `2026-11-30T10:54:40+07:00` dan `2026-11-30T10:54:45+07:00`.
- Chrome headless produksi pada `2026-11-30T10:57:13 WIB` → `ALL_PASS=true`:
  - login admin berhasil;
  - halaman create menyediakan XII A (`class_id = 3`) dan XII B
    (`class_id = 4`);
  - jadwal uji PJOK dibuat dengan kedua kelas itu dan diarahkan ke
    `/admin/exams`;
  - flash melaporkan `45 soal tersinkron dari Bank Soal`, bukan 90;
  - token 8 karakter tampil di flash dan kartu;
  - verifikasi database: `pool_count = 45`,
    `distinct_question_count = 45`, `class_ids = [3,4]`, status `draft`, hash
    token aktif cocok;
  - jadwal uji smoke dihapus permanen;
  - dua berkas probe verifikasi dihapus dari FTP dan kini mengembalikan `404`;
  - tanpa error console aplikasi dan tanpa respons 4xx atau 5xx.
- Jadwal produksi yang sudah ada tidak tersentuh. Status akhir pemeriksaan:
  `PJOK-10` published 45 butir 26 sesi, `PJOK-11` published 45 butir 32 sesi,
  `PJOK-12` arsip 90 butir 16 sesi, `PJOK-12` published 45 butir 15 sesi.
- Peringatan `ViewTransition opt-in disabled` dari navigasi otomatis CDP
  sudah dikenal sejak Fix 74 dan tidak dihitung sebagai error aplikasi.

## Delivery Gate antislop (mode DURING)

| Pemeriksaan | Hasil |
| --- | --- |
| R-02, tidak ada em dash pada teks baru | PASS, teks baru memakai titik dan koma |
| R-03, tidak ada overflow atau perubahan area sentuh | PASS, perubahan hanya di pengambilan data saat create |
| R-17, tidak ada angka hiasan | PASS, angka 45 dan 90 berasal dari data produksi |
| R-18, tidak ada testimoni | PASS |
| R-23, tidak ada aset visual baru | PASS |
| R-24, tidak ada tautan navigasi baru | PASS |
| R-25, kontras tidak berubah | PASS, tidak ada perubahan tampilan |
| R-26, semua kontrol punya perilaku nyata | PASS, tombol create masih menyimpan jadwal |
| R-27, empty state tidak berubah | PASS |
| R-28, tidak ada FAQ generik | PASS |
| R-32, keyboard dan fokus tidak berubah | PASS |
| R-33, tidak ada patch skrip eksternal | PASS, perubahan langsung di sumber |
| R-34, tidak ada theme toggle baru | PASS |
| R-35, aplikasi dijalankan dan alur diklik | PASS, login → create kelas 12 → submit → kartu → hapus tercatat di smoke Chrome |
| R-36, tidak ada klaim performa atau keamanan buatan | PASS |
| R-37, arah visual memakai `docs/design.md` | PASS, tampilan tidak diubah |
| R-38, konten memakai data nyata | PASS, angka dan status berasal dari produksi |
| R-39, tidak ada markup kontrol baru | PASS |
| R-40, tidak ada media baru atau angka yang tidak diukur | PASS |
| R-01/R-12, warna dan bayangan tidak berubah | PASS |
| R-04, tidak ada ikon baru | PASS |
| R-05/R-14/R-20/R-29/R-31, komposisi dan identitas sesuai isi | PASS, halaman create tetap memakai tata letak lama |
| R-06/R-08/R-09/R-10/R-11/R-13/R-15/R-16/R-19/R-21/R-22/R-30, tidak ada teknik baru tanpa alasan | PASS |

**Delivery Gate: PASS.**
