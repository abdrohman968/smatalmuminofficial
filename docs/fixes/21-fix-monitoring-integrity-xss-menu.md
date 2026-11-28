# Fix 21 — XSS Log Integritas & Menu Aktif Detail Monitoring

**Tanggal:** 27 November 2026
**Prioritas:** Sedang (keamanan + navigasi)
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (187 tests, 1151 assertions)`.

## Masalah (data lama)

`app/Views/admin/monitoring/show.php` menyusun baris tabel integritas dengan
`tr.innerHTML = \`<td>${e.occurred_at}</td> ... ${e.event_type} ...\``. Nilai
`event_type`, `occurred_at`, dan `details` berasal dari `cheat_events` (data
siswa/sistem). Jika mengandung markup, skrip akan dieksekusi di browser admin
saat modal integritas dibuka (stored XSS).

Selain itu, halaman detail monitoring menetapkan `$activeMenu = 'exams'`,
sehingga sidebar menyorot **Jadwal Ujian**, bukan **Monitoring** — berbeda
dengan halaman daftar monitoring (`index.php` sudah memakai `'monitoring'`).

## Perubahan

- `app/Views/admin/monitoring/show.php`
  - Helper `appendIntegrityCell()` membuat `<td>`/`<strong>` dengan
    `document.createElement()` dan mengisi `textContent`; tidak ada lagi
    interpolasi HTML untuk data event.
  - `event_type` tetap memakai `<strong class="event-type">`, detail tetap
    di `<td class="event-detail">`; fallback `'-'` bila detail kosong/invalid.
  - `$activeMenu = 'monitoring'`.
- `tests/Integration/MonitoringWebRoutesTest.php`: tes render detail ujian
  memastikan tautan `/admin/monitoring` ber-`class="nav-subitem active"`,
  `/admin/exams` tidak aktif, dan source view tidak lagi memakai
  `tr.innerHTML` interpolation (ada `appendIntegrityCell` + `textContent`).

## Dampak & Catatan Data

- Tidak ada perubahan skema/migrasi; log integritas lama tetap terbaca dan
  kini ditampilkan sebagai teks, bukan markup aktif.
- Halaman daftar (`/admin/monitoring`) dan detail (`/admin/exams/{id}/monitoring`)
  kini konsisten menyorot menu **Monitoring**; grup **Manajemen Soal** tetap
  terbuka karena `layouts/admin.php` menganggap `monitoring` bagian dari grup CBT.

## Verifikasi

`php vendor/bin/phpunit tests/Integration/MonitoringWebRoutesTest.php` → 3 tes
lulus. Manual: buka detail monitoring, klik ikon integritas pada peserta yang
memiliki catatan, pastikan teks tampil apa adanya dan tidak ada HTML dieksekusi.
