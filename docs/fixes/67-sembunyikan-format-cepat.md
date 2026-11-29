# Fix 67 — Sembunyikan panduan "Format cepat" pada halaman import

## Permintaan

Hapus dari halaman import bagian:

> Format cepat  
> Excel: satu baris untuk satu soal. Isi sesuai nama kolom, kode mapel aktif ada di template.  
> Word: tulis "1. soal", lalu opsi "A. ...", "B. ...".  
> PG: kunci "B". PG kompleks: kunci "A, C".  
> Benar/Salah: tulis opsi "A. Benar", "B. Salah"; kunci "BENAR" atau "SALAH". Contoh "Subuh empat rakaat" kuncinya "SALAH".  
> Esai: tulis soal tanpa opsi dan tanpa kunci.

Alasannya: panduan isian sudah tersedia di dalam template Excel dan Word.

## Perubahan

- `app/Views/admin/questions/import.php`: seluruh `<section class="settings-card">`
  yang memuat judul `Format cepat` dan daftar `import-checklist` dihapus dari
  sidebar. Sidebar kini hanya memuat kartu `Template` dengan dua tautan unduhan.
- `tests/Integration/QuestionWebRoutesTest.php`: assertion lama yang memastikan
  `Format cepat`, `PG kompleks: kunci "A, C"`, dan contoh `Subuh empat rakaat`
  muncul, diganti dengan assertion bahwa ketiganya tidak muncul. Kartu `Template`
  tetap diverifikasi.

Panduan di dalam template tidak diubah. Tes
`tests/Unit/WordQuestionImportServiceTest.php` masih memastikan template Word
memuat `Format cepat`, sehingga panduan tetap tersedia bagi guru yang
mengunduh template.

Tidak ada perubahan backend, route, CSS/JS, batas unggah, atau mekanisme deteksi.

## Verifikasi lokal

| Pemeriksaan | Hasil |
| --- | --- |
| `php -l` view dan tes yang diubah | PASS |
| `php vendor/bin/phpunit --filter 'QuestionWebRoutesTest'` | PASS, `OK (20 tests, 79 assertions)` |
| `php vendor/bin/phpunit` | PASS, `OK (302 tests, 1646 assertions)` |

## Verifikasi produksi

- Deploy via FTP hanya `app/Views/admin/questions/import.php`.
- Hash SHA-256 lokal = produksi.
- File produksi tidak lagi memuat `Format cepat`, `PG kompleks: kunci`,
  `Subuh empat rakaat`, atau kelas `import-checklist`.
- File produksi masih memuat form `#questionImportForm`, dua tautan template,
  dan keterangan kartu `Template`.
- `/health` → `200`,
  `{"status":"ok","timestamp":"2026-11-30T01:58:18+07:00"}`.
- Tidak ada `.env`, dump `.sql`, arsip, log, upload, proctor, atau skrip
  diagnostik yang dikirim.
