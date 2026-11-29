# Fix 66 — Sembunyikan penjelasan panjang pada halaman import

## Permintaan

Hapus dari halaman import teks:

> Unggah file soal  
> Excel per kolom atau Word bernomor/bernanda tipe. Enam jenis soal ditebak
> otomatis dari penanda, opsi, kunci, dan kata kunci soal. Mapel dikenali dari
> nama berkas, properti dokumen, atau kop naskah. Batas berkas 64 MB.

## Perubahan

- `app/Views/admin/questions/import.php`: judul `Unggah file soal` dan
  paragraf `import-lead` dihapus. Form unggah, pilihan mapel/kelas, area drop,
  dan dua tautan template tetap tersedia.
- `tests/Integration/QuestionWebRoutesTest.php`: assertion lama diganti dengan
  pemeriksaan form import, plus pemeriksaan bahwa teks yang dihapus tidak muncul.

Deteksi otomatis di backend tidak diubah; hanya penjelasan di halaman yang
disembunyikan. Tidak ada perubahan CSS/JS, route, atau batas unggah.

## Verifikasi lokal

| Pemeriksaan | Hasil |
| --- | --- |
| `php -l` view dan tes yang diubah | PASS |
| `php vendor/bin/phpunit --filter 'QuestionWebRoutesTest'` | PASS, `OK (20 tests, 78 assertions)` |
| `php vendor/bin/phpunit` | PASS, `OK (302 tests, 1645 assertions)` |

## Verifikasi produksi

- Deploy via FTP hanya `app/Views/admin/questions/import.php`.
- Hash SHA-256 lokal = produksi.
- File produksi tidak lagi memuat `Unggah file soal`, `Enam jenis soal
  ditebak otomatis`, maupun `Batas berkas`.
- `/health` → `200`,
  `{"status":"ok","timestamp":"2026-11-30T01:52:02+07:00"}`.
- Tidak ada berkas sensitif atau skrip diagnostik yang dikirim.
