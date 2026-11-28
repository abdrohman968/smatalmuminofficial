# Fix 01 — Route Media Soal Gagal 500

**Tanggal:** 16 November 2026
**Prioritas:** Kritikal (fungsional — memengaruhi hari ujian)

## Masalah

Route `GET /media/question/{filename}` (`routes/web.php:320`) gagal dengan
TypeError sehingga **gambar soal tidak tampil di halaman ujian siswa**
(`app/Views/student/exam.php:89`) dan preview soal di admin
(`app/Controllers/Admin/QuestionController.php:537`).

Penyebab: `Router::invokeHandler()` (`app/Core/Router.php:140`) selalu
memanggil `$controller->$method($request, ...$params)` — argumen pertama adalah
objek `Request`. Controller mendeklarasikan `show(string $filename)`, sehingga
`basename($filename)` pada baris berikutnya menerima objek `Request` dan
melempar `TypeError` (objek tidak punya `__toString`).

## Perubahan

- `app/Controllers/QuestionMediaController.php`
  - `show(string $filename)` → `show(Request $request, string $filename)`
  - Tambah `use App\Core\Request;` + komentar penjelasan kontrak Router.
- `tests/Unit/QuestionMediaControllerSignatureTest.php` (baru)
  - Regresi: refleksi memastikan parameter pertama bertipe `App\Core\Request`.

## Dampak

- Gambar soal kembali tampil untuk siswa yang sedang dalam sesi ujian aktif
  (otorisasi per-sesi tidak berubah).
- Tidak ada perubahan perilaku keamanan; hanya perbaikan signature.

## Cara Verifikasi

1. `php vendor/phpunit/phpunit/phpunit --filter QuestionMediaControllerSignature` → lulus.
2. Buat soal berlampiran gambar, masukkan ke ujian, mulai sesi siswa → gambar
   soal harus ter-render di `/media/question/{nama-file}`.
