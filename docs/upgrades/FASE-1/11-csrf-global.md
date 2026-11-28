# P1-11 — CSRF Global untuk Semua POST di Router

**Tanggal:** 16 November 2026

## Temuan

Verifikasi CSRF dilakukan manual di setiap aksi controller. Audit menemukan
semua controller POST yang ada **sudah** memverifikasi, tetapi keandalan
tergantung disiplin developer saat menambah rute baru — satu lupa = celah
CSRF.

## Perbaikan (app/Core/Router.php)

- `Router::dispatch()` kini memverifikasi CSRF **global** untuk setiap
  request POST yang cocok dengan rute:
  ```php
  if ($requestMethod === 'POST') {
      Csrf::verify($request->csrfToken());
  }
  ```
- `csrfToken()` mengambil header `X-CSRF-TOKEN` atau field `_csrf` — sama
  seperti verifikasi di controller, jadi semua alur yang sudah berjalan
  (form web `_csrf`, API ujian/monitoring/laporan via header
  `X-CSRF-TOKEN`) tetap lolos.
- Verifikasi ganda (router + controller) aman: `Csrf::verify` bersifat
  idempoten dan tidak mengonsumsi/mengganti token.
- Kesalahan token tetap → `HttpException(419)` dengan halaman "Sesi kedaluwarsa".

## Dampak

- Rute POST baru **tidak lagi bisa** dibuat tanpa perlindungan CSRF secara
  tidak sengaja; lapisan controller menjadi pemeriksaan ulang yang
  menyediakan pesan error yang lebih spesifik bila ada.

## Verifikasi

- Seluruh suite (165 tests) lulus — semua test POST sudah membawa `_csrf`.
- Manual: POST formulir tanpa token (mis. dari curl) → 419, bukan aksi
  terproses.
