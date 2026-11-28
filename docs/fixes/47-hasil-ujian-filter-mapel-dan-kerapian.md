# Fix 47: Hasil Ujian, filter mapel, kolom NO, dan kerapian tabel

**Ruang lingkup:** lanjutan langsung Fix 46 pada submenu Hasil & Laporan / Hasil Ujian.
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (268 tests, 1441 assertions)`.

## Perubahan yang diminta

| # | Permintaan | Penanganan | Lokasi | Bukti |
|---|---|---|---|---|
| 1 | Waktu dan lokasi memakai alamat asli Asia/Jakarta | Label zona waktu di tabel, Excel, PDF, dan tanggal cetak ditulis `Asia/Jakarta`, bukan singkatan `WIB` | `results.php`, `ReportController.php`, `ReportService.php` | `testResultsPageUsesSubjectFilterAndClearEmptyState`, tinjauan kode |
| 2 | Teks "Belum ada hasil ujian." tidak seimbang | Empty state memakai pola standar: ikon, judul, dan satu paragraf, tanpa padding inline yang membuatnya melayang | `results.php` | `testResultsPageUsesSubjectFilterAndClearEmptyState` |
| 3 | Tambah kolom NO | Kolom NO ditambahkan di urutan pertama, `colspan` empty state disesuaikan ke 7, penomoran berlanjut antarhalaman memakai `per_page` | `results.php`, `ReportController.php` | `testResultsPagination` dengan assertion nomor 26 di halaman 2 |
| 4 | Dropdown "Semua Jurusan" menjadi "Semua Mapel" | Filter diganti dari `major_id` ke `subject_id`, opsi diambil dari tabel `subjects` aktif, label dan `aria-label` ikut berubah | `results.php`, `ReportController.php` | `testResultsPageUsesSubjectFilterAndClearEmptyState` |

## Rincian

- Filter mapel memakai parameter `subject_id`. Tautan Excel, PDF, dan pagination
  otomatis mengikuti `$filters` yang sama, sehingga hasil ekspor cocok dengan
  tampilan.
- Kolom "KELAS / JURUSAN" tetap dipertahankan karena masih menampilkan jurusan
  siswa. Yang berubah hanya filter, bukan data yang ditampilkan di baris.
- Opsi mapel menampilkan kode dan nama, misalnya `MTK - Matematika`, supaya
  mapel dengan nama mirip tetap mudah dibedakan.
- Penomoran tabel sekarang memakai offset halaman. Halaman 2 mulai dari 26
  bila halaman pertama berisi 25 baris.
- Tidak ada perubahan CSS. Empty state dan tabel memakai kelas yang sudah ada,
  termasuk `.empty-state`, `.empty-icon`, `.row-index`, dan `.table-responsive`.

## Batasan

- Tidak ada migrasi database. Kolom `major_id` pada kelas tidak dihapus dan
  route lama tidak berubah.
- Ekspor Excel tetap memiliki kolom Jurusan karena informasi itu masih dipakai
  pada tabel utama.

## Verifikasi

- `php -l` lolos untuk controller, service, view, dan tes yang diubah.
- Tes terarah: `OK (14 tests, 47 assertions)`.
- Seluruh suite: `php vendor/bin/phpunit` → `OK (268 tests, 1441 assertions)`,
  exit code 0.
- `migrate:status` tetap `UP-TO-DATE`.
