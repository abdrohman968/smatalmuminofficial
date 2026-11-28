# P1-04 — Nomor Pendaftaran SPMB Atomik (Transaksional)

**Tanggal:** 16 November 2026

## Temuan

`PpdbController::register` memanggil `nextRegistrationNumber()` (pilih nomor
terbesar) lalu INSERT terpisah. Dua pendaftaran bersamaan dapat membaca nomor
terbesar yang sama → nomor duplikat. Satu-satunya penjaga adalah UNIQUE KEY
`registration_number` — yang membuat INSERT kedua gagal 500 (bukan retry).

## Perbaikan

- Method baru `PpdbRepository::createInTransaction(array $data, int $year): string`:
  1. `beginTransaction`;
  2. `SELECT registration_number ... ORDER BY DESC LIMIT 1 FOR UPDATE`
     pada rentang `PPDB{tahun}-%` (baris terakhir + celah index terkunci);
  3. hitung nomor berikut, INSERT dalam transaksi yang sama;
  4. `commit` → nomor terbit atomik.
- Tabrakan tersisa (deadlock/tunggu habis) menangkap `PDOException 23000`,
  rollback, dan **retry maksimal 3 kali** (jeda 50 ms × attempt) dengan nomor
  terbaru setelah proses pertama commit.
- Method lama `nextRegistrationNumber()` dan `create()` yang terpisah
  dihapus dari alur publik (kode mati — dihapus dari repository).

## Verifikasi

- `PpdbWebRoutesTest::testPublicRegisterCreatesPendingRegistrant` tetap lulus,
  nomor masih berpola `PPDB2026-XXXX`.
- Uji manual dua tab berbarengan: nomor tetap berurut tanpa duplikat.
