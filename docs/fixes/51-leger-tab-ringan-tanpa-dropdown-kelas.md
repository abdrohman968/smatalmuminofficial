# Fix 51: Leger Nilai tanpa dropdown kelas dan tab garis bawah

**Ruang lingkup:** tampilan halaman Leger Nilai dan stylesheet bersama.
**Status:** Dibatalkan oleh Fix 52. Perubahan ini tidak dipakai lagi. Catatan
dipertahankan hanya sebagai riwayat audit.

## Permintaan

Dropdown `Pilih Kelas` di bawah tab dihapus. Pemilihan kelas memakai tab juga.
Tab dibuat lebih ringan dengan garis bawah berwarna, tanpa kotak dan tanpa warna oranye.

## Perubahan

| # | Sebelum | Sesudah |
|---|---|---|
| 1 | Kartu filter berisi dropdown `Pilih Kelas` | Dropdown dihapus. Daftar kelas aktif tampil sebagai tab kedua di bawah tab jenis laporan |
| 2 | Tab jenis laporan berbentuk kotak dengan latar hijau saat aktif | Tab memakai garis bawah hijau, latar transparan, tanpa border kotak |
| 3 | Pilihan kelas tidak terlihat sebagai tab | Tab kelas memakai gaya garis bawah yang sama, lebih kecil, dan menandai kelas aktif |
| 4 | Form filter selalu tampil | Form filter hanya tampil pada tab Per Siswa dan Semua Mapel, berisi dropdown siswa dan `class_id` tersembunyi |
| 5 | Cache-buster CSS `20261129r` | Cache-buster CSS `20261129s` di layout admin dan siswa |

Beralih kelas melalui tab mengirim `mode` dan `class_id`, lalu menghapus
`student_id` karena siswa tersebut bisa jadi tidak ada di kelas baru. Beralih
jenis laporan tetap mempertahankan `class_id` dan membawa `student_id` hanya
bila tab tersebut memerlukan siswa.

Pada layar sempit, tab tetap membungkus ke baris berikutnya dan dropdown siswa
melebar penuh. Empty state untuk kelas belum dipilih kini mengarahkan pengguna
ke daftar tab kelas di atas.

## Batasan

- Tidak ada perubahan controller, query, atau ekspor.
- Route lama tidak dihapus.
- Dropdown siswa masih dipakai karena tidak ada tab per siswa satu per satu.
- Tidak ada konversi waktu baru.

## Delivery Gate

| Pemeriksaan | Hasil |
|---|---|
| Teks baru bebas em dash dan klaim berlebihan | PASS |
| Dropdown kelas benar-benar tidak dirender | PASS |
| Tidak ada route lama yang dihapus | PASS |
| Tidak ada dump, `.env`, log, upload, atau proctor yang masuk repo | PASS |
| `php -l` view, layout, dan tes | PASS |
| Tes terarah Leger Nilai | PASS, `OK (9 tests, 45 assertions)` |
| Seluruh suite PHPUnit | PASS, `OK (276 tests, 1476 assertions)` |
| Tidak ada perubahan zona waktu atau konversi runtime baru | PASS |

## Verifikasi

- `php -l app/Views/admin/reports/leger.php`: lolos.
- `php -l app/Views/layouts/admin.php` dan `student.php`: lolos.
- `php -l tests/Integration/CbtFeaturesWebRoutesTest.php`: lolos.
- Tes terarah: `php vendor/bin/phpunit tests/Integration/CbtFeaturesWebRoutesTest.php --filter Leger`
  → `OK (9 tests, 45 assertions)`.
- Seluruh suite: `php vendor/bin/phpunit` → `OK (276 tests, 1476 assertions)`, exit code 0.
