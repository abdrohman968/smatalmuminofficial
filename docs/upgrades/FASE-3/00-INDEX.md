# Upgrade Fase 3 — Polishing Alur SPMB & Pemeliharaan

Tanggal: 16 November 2026
Status: Selesai — seluruh suite pengujian lulus (167 tests, 771 assertions), smoke test scheduler OK.

Fase 3 memoles alur SPMB/PPDB dan pemeliharaan sistem. **Catatan penting:
pilihan jurusan/program sengaja TIDAK dimasukkan** ke alur pendaftaran atas
keputusan sekolah — kolom `major_id` tetap ada di database tapi tidak dipakai.

## Daftar Deliverable

| # | File catatan | Ringkasan |
|---|---|---|
| 1 | [01-wizard-spmb.md](01-wizard-spmb.md) | Formulir pendaftaran jadi wizard multi-langkah (progressive enhancement, tanpa JS tetap satu halaman) |
| 2 | [02-verifikasi-per-dokumen.md](02-verifikasi-per-dokumen.md) | Admin menandai tiap dokumen valid/invalid + catatan; status keseluruhan naik otomatis |
| 3 | [03-json-ld-lokasi.md](03-json-ld-lokasi.md) | JSON-LD `School` lengkap: alamat terstruktur, koordinat geo, link peta |
| 4 | [04-retensi-audit-log.md](04-retensi-audit-log.md) | `activity_logs` ikut dibersihkan scheduler sesuai `AUDIT_RETENTION_DAYS` |
| 5 | [05-perbaikan-palet-warna.md](05-perbaikan-palet-warna.md) | Badge & chip diseragamkan ke palet sistem (tidak ada hijau/merah ganda) |
| 6 | [06-pengelompokan-sidebar.md](06-pengelompokan-sidebar.md) | Semua halaman CBT digabung dalam satu folder "CBT / Ujian" |
| 7 | [07-menu-admin-umum.md](07-menu-admin-umum.md) | Dashboard menyeluruh (situs+SPMB+CBT), Guru & Pengawas ke CBT, folder "Sistem" |
| 8 | [08-subsidebar.md](08-subsidebar.md) | Sub-folder di dalam folder sidebar; Data Master masuk folder CBT |
| 9 | [09-restrukturisasi-cbt-subsidebar.md](09-restrukturisasi-cbt-subsidebar.md) | Sub-bagian CBT tanpa dropdown: Master Data / Manajemen Soal / Hasil & Laporan; Pengguna, Guru & Pengawas, Jurusan dihapus/gabung |
| 10 | [10-dashboard-stat-card.md](10-dashboard-stat-card.md) | Kartu statistik dashboard dipangkas 8 → 5 yang penting |

## Konfigurasi Baru (.env)

| Kunci | Default | Fungsi |
|---|---|---|
| `AUDIT_RETENTION_DAYS` | `365` | Usia maksimum jejak audit sebelum dihapus scheduler |

## Migrasi Database

`2026_11_16_000030_ppdb_doc_verification.sql` — menambah kolom JSON
`doc_verification` di `ppdb_registrants` (menyimpan status verifikasi per
dokumen). Jalankan `php bin/console migrate` saat deploy; aplikasi lama tetap
jalan karena kolom boleh NULL.

## Catatan Pemeliharaan

- Wizard hanya di sisi browser; validasi server tidak berubah sehingga
  bot/akses tanpa JavaScript tetap aman.
- Aturan auto-verifikasi: dokumen wajib harus **ditandai valid secara
  eksplisit** (bukan sekadar terunggah) sebelum pendaftar naik ke status
  Terverifikasi; dokumen invalid tidak pernah menurunkan status secara
  otomatis.
- Purge audit log memakai `LIMIT 500` per jalan — jalankan cron beberapa
  kali untuk membersihkan backlog besar.
