# Fix 78 - Deteksi urutan dalam satu soal saat import Word

## Masalah

Contoh soal PJOK yang dikirim pengguna berisi daftar tindakan atau pasangan bernomor, lalu pertanyaan, opsi A sampai E, dan kunci. Parser lama hanya mengenali daftar pernyataan bernomor bila pembukanya memakai kata `Pernyataan`. Akibatnya butir `1)`, `2)`, `3)`, dan `4)` dipecah menjadi soal esai tersendiri, lengkap dengan peringatan tidak ada kunci jawaban. Pertanyaan dan opsi akhirnya menempel pada butir terakhir, sehingga satu soal pilihan ganda menjadi beberapa baris.

## Perubahan

- `WordQuestionImportService` kini memiliki `detectStatementLists()` yang membaca struktur, bukan kata pembuka.
- Sebuah blok ditandai sebagai daftar di dalam soal bila:
  - ada kalimat pembuka yang bukan nomor soal, bukan opsi, bukan penanda tipe, dan bukan kunci;
  - setelahnya ada minimal dua butir bernomor urut `1)`, `2)`, `3)` dengan tanda kurung, titik, atau tanda hubung;
  - setelah butir terakhir ada opsi atau kunci jawaban dalam jarak 12 blok sebelum nomor soal berikutnya.
- Butir yang terdeteksi diserap ke batang soal yang sama bersama pertanyaan, opsi, dan kunci. Nomor butir tidak lagi memicu `matchQuestionStart()`.
- `looksLikeStatementIntro()` diperluas untuk pembuka netral seperti `berikut uraiannya`, `perhatikan pasangan berikut ini`, dan `beberapa tindakan berikut`, selain kata lama seperti `pernyataan`, `data`, dan `tabel`.
- Logika lama `statementMode` tetap dipertahankan sebagai jaring pengaman untuk dokumen yang sudah terdeteksi oleh Fix 75.
- Tidak ada perubahan pada UI, route, skema database, cache-buster CSS, atau cache-buster JS.

## Alasan keputusan

- Deteksi memakai urutan struktural yang disarankan pengguna: nomor, isi daftar, pertanyaan, opsi, kunci.
- Kata pembuka tidak dijadikan syarat karena pengguna bisa menulis `perhatikan pasangan`, `beberapa tindakan`, atau kalimat netral lain.
- Opsi atau kunci setelah daftar dipakai sebagai pembeda dari daftar yang memang merupakan deretan soal bernomor.
- Batas 25 butir dan jarak 12 blok mencegah parser menelan dokumen terlalu jauh.
- Modifier tidak menyentuh format Word lama yang sudah diuji pada Fix 69 sampai Fix 75.

## Verifikasi lokal

| Pemeriksaan | Hasil |
| --- | --- |
| `php -l` pada service dan tes | PASS |
| `php vendor/bin/phpunit --filter 'testOrderedStatementsFollowOptionsAndKeyWithoutKeywordIntro|testNumberedListWithoutKnownIntroIsStillOneQuestion|testNumberedStatementsStayInsideOneQuestion'` | PASS, `OK (3 tests, 39 assertions)` |
| `php vendor/bin/phpunit tests/Unit/WordQuestionImportServiceTest.php` | PASS, `OK (22 tests, 192 assertions)` |
| `php vendor/bin/phpunit` | PASS, `OK (321 tests, 1839 assertions)` |
| `php bin/console migrate:status` | `UP-TO-DATE`, 11 migrasi |
| Reproduksi lokal dengan dua contoh pengguna | `total=2`, `valid=2`, `invalid=0`, kunci A dan C terbaca, tanpa peringatan kunci kosong |

## Verifikasi produksi

- Deploy via FTP satu berkas: `app/Services/WordQuestionImportService.php`.
- Hash SHA-256 lokal = produksi: `F0E606E4F2269CBADB3677D04C45E2435B296942B8128C1274AA353BE0EB988F`.
- Chrome headless produksi pada `2026-11-30T08:46:06 WIB` -> `ALL_PASS=true`, 15 pemeriksaan:
  - login admin berhasil dan formulir `/admin/questions/import` memuat CSRF serta input berkas;
  - berkas `SOAL PJOK URUTAN.docx` diunggah dan halaman pratinjau menampilkan ringkasan `2 dari 2 baris lolos pemeriksaan`;
  - tabel Baris Valid berisi dua baris, keduanya bertipe `Pilgan`;
  - soal pertama memuat keempat tindakan, pertanyaan urutan teknik, dan opsi `dribbling`, `chest pass`, `shooting`, `pivot`;
  - soal kedua memuat keempat pasangan, pertanyaan organisasi, dan opsi angka;
  - kunci A dan C tampil di pratinjau;
  - tidak ada peringatan `Tidak ada kunci jawaban` dan tidak ada Baris Error;
  - smoke berhenti di halaman pratinjau, tidak menekan tombol simpan, sehingga tidak ada soal produksi yang ditambahkan atau diubah;
  - tanpa error console yang relevan dan tanpa respons 4xx/5xx;
  - `/health` `200`, `status ok`, PHP `8.3`.
- Peringatan `ViewTransition opt-in disabled` dari navigasi otomatis CDP sudah dikenal sejak Fix 74 dan tidak dihitung sebagai error aplikasi.

## Delivery Gate antislop (mode DURING)

| Pemeriksaan | Hasil |
| --- | --- |
| R-02, tidak ada em dash pada teks baru | PASS |
| R-03, tidak ada perubahan tata letak atau area sentuh | PASS, perubahan hanya di parser |
| R-17, tidak ada angka hiasan | PASS, angka berasal dari hitungan baris dan butir nyata |
| R-18, tidak ada testimoni | PASS |
| R-23, tidak ada aset visual baru | PASS |
| R-24, tidak ada tautan baru | PASS |
| R-25, kontras tidak berubah | PASS |
| R-26, semua kontrol punya perilaku nyata | PASS, tombol pratinjau dan simpan lama tetap berfungsi |
| R-27, empty state tidak berubah | PASS |
| R-28, tidak ada FAQ generik | PASS |
| R-32, keyboard dan fokus tidak berubah | PASS |
| R-33, tidak ada patch skrip eksternal | PASS, perubahan langsung di service |
| R-34, tidak ada theme toggle | PASS |
| R-35, aplikasi dijalankan dan alur diuji | PASS, 15 pemeriksaan Chrome headless pada produksi sampai pratinjau |
| R-36, tidak ada klaim performa atau keamanan buatan | PASS |
| R-37, arah visual memakai `docs/design.md` | PASS, tidak ada keputusan visual baru |
| R-38, konten memakai data nyata | PASS, contoh diambil dari soal pengguna dan pratinjau produksi |
| R-39, tidak ada markup kontrol baru | PASS |
| R-40, tidak ada media baru atau angka yang tidak diukur | PASS |
| R-01/R-12, warna tidak berubah | PASS |
| R-04, tidak ada ikon baru | PASS |
| R-05/R-14/R-20/R-29/R-31, komposisi dan identitas sesuai isi | PASS |
| R-06/R-08/R-09/R-10/R-11/R-13/R-19/R-21/R-22/R-30, tidak ada teknik baru tanpa alasan | PASS, satu fungsi deteksi ditambahkan karena pola struktural baru |
| R-15/R-16, bahasa spesifik | PASS, pesan dan label lama dipertahankan |
| Smoke produksi dan hash berkas | PASS, `ALL_PASS=true`, hash cocok |

**Delivery Gate: PASS.**
