# Upgrade 02 — Kartu Pendaftaran SPMB (PDF) untuk Pendaftar

**Tanggal:** 16 November 2026

## Latar

Audit: pendaftar tidak bisa mengunduh bukti/kartu pendaftaran — nomor hanya
tampil sekali dan diminta screenshot. Ekspor PDF yang ada hanya untuk admin.

## Perubahan

### Service baru: `app/Services/PpdbCardService.php`
- `render(array $registrant): string` — PDF A4 via Dompdf (pola sama dengan
  `ReportService`): kop sekolah (nama + warna tema), identitas pendaftar
  (nama, NISN, jenis kelamin, ttl, asal sekolah, orang tua, tanggal daftar),
  kotak nomor pendaftaran besar, pill status seleksi, petunjuk penggunaan,
  dan footer tanggal cetak.

### Controller
- `PpdbController::cardPdf(Request, string $registrationNumber)` — route
  `GET /spmb/kartu/{registrationNumber}?tgl={birth_date}`.
- **Verifikasi keamanan**: nomor pendaftaran berurut (PPDB2026-0001…) tidak
  boleh bisa dipakai mengunduh kartu orang lain — kartu hanya terbit bila
  `birth_date` pada query **persis** sama dengan tanggal lahir pendaftar
  (`403` bila salah). Regex whitelist nomor, 404 bila kosong/format salah.
- Output: `Content-Type: application/pdf`, `attachment`, `no-store`.

### View
- `ppdb/success.php` — tombol "Unduh Kartu Pendaftaran (PDF)" (data
  `birth_date` kini ikut disimpan di flash session `ppdb_success`).
- `ppdb/check.php` — tombol unduh kartu pada hasil pencarian yang cocok.

## Dampak

- Pendaftar punya bukti pendaftaran resmi yang bisa dicetak/disimpan.
- Tetap ada verifikasi tanggal lahir sehingga tidak jadi celah enumerasi.

## Cara Verifikasi

1. Daftar SPMB → halaman sukses → unduh kartu → PDF terbuka, data cocok.
2. `/spmb/check` dengan nomor + tanggal lahir → unduh kartu → PDF sesuai.
3. `/spmb/kartu/PPDB2026-0001?tgl=2009-01-01` dengan tanggal lahir salah → 403.
4. Nomor tidak ada / format aneh → 404.
