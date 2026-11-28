# Upgrade 02 — Verifikasi Dokumen Per-Berkas

**Tanggal:** 16 November 2026

## Latar

Verifikasi berkas sebelumnya hanya semua-tidak-semua: admin menolak/terima
tanpa bisa mencatat dokumen mana yang bermasalah. Pendaftar cek status hanya
melihat status keseluruhan tanpa tahu dokumen apa yang harus diperbaiki.

## Migrasi Database

`database/migrations/2026_11_16_000030_ppdb_doc_verification.sql`:

```sql
ALTER TABLE `ppdb_registrants`
  ADD COLUMN `doc_verification` JSON DEFAULT NULL AFTER `doc_foto`;
```

Struktur JSON: `{"kk": {"status": "valid|invalid|pending", "note": "..."}, ...}`.
Status keseluruhan (`pending/verified/rejected`) tetap dipakai; kolom ini
menambah detail per dokumen.

## Perubahan

### `app/Repositories/PpdbRepository.php`
- `updateDocVerification(int $id, array $doc)` — merge parsial (dokumen yang
  tidak dikirim tidak diubah), nilai status divalidasi whitelist.
- `decodeDocVerification(?string $raw)` (statis) — decode aman ke array.
- `paginate()` kini ikut memilih `r.doc_verification`.

### `app/Controllers/Admin/PpdbAdminController.php`
Aksi baru `verifyDocs()` — **POST `/admin/ppdb/{id}/docs`** (route + CSRF +
role admin):
- Input `doc_status[field]` (`valid|invalid|pending`) + `doc_note[field]`.
- **Aturan auto-status**: bila semua dokumen wajib ada dan **ditandai valid
  secara eksplisit** (bukan sekadar terunggah tanpa ditinjau) dan tidak ada
  dokumen invalid, pendaftar `pending` otomatis naik ke `verified` (audit
  `ppdb_status_verified` dengan `auto:true`). Auto-status tidak pernah
  menurunkan status — penolakan tetap lewat form Status.
- Audit `ppdb_docs_verification` berisi field yang disentuh + hasilnya.

### Tampilan
- `admin/ppdb/show.php`: daftar dokumen dengan badge status per berkas +
  form "Tandai Dokumen (per-berkas)" (select valid/invalid/pending + catatan).
- `admin/ppdb/verifikasi.php`: chip dokumen berwarna (hijau = valid, merah =
  tidak valid) langsung di daftar antrean verifikasi.
- `ppdb/check.php`: hasil cek status publik kini menampilkan status tiap
  dokumen ("Diverifikasi" / "Perlu diperbaiki" / "Diperiksa") — pendaftar tahu
  persis dokumen mana yang harus diperbaiki.

## Dampak

- Verifikasi lebih teliti dan terdokumentasi (catatan per dokumen tersimpan).
- Pendaftar mendapat umpan balik konkret, bukan sekadar "ditolak".
- Audit trail lengkap untuk kepatuhan.

## Cara Verifikasi

1. Buka detail pendaftar di `/admin/ppdb/{id}` → tandai dokumen valid →
   pendaftar tanpa dokumen wajib langsung jadi Terverifikasi.
2. Set pengaturan dokumen wajib (mis. KK) di Pengaturan SPMB → pendaftar yang
   KK-nya belum ditandai valid tetap `pending` walau sudah terunggah; setelah
   ditandai valid, status naik otomatis.
3. `/ppdb/check` dengan nomor + tanggal lahir → status per dokumen tampil.

Test: `tests/Integration/PpdbWebRoutesTest.php::testAdminPerDocVerificationPersistsAndAutoPromotes`
dan `::testPerDocAutoPromoteWaitsForRequiredDocs`.
