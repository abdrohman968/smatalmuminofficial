# Kontrak Refactor v2.0

Dokumen ini mengunci batas refactor v2.0 agar perubahan struktur/kode tidak
mengubah perilaku penting, data, atau kontrak operasional. Berlaku bersama
[`docs/fixes/ATURAN-TETAP.md`](fixes/ATURAN-TETAP.md).

## Status

- Disusun: 1 Desember 2026
- Baseline hijau: `OK (416 tests, 2319 assertions)`
- HEAD baseline: `7f48de0`
- Sifat: **doc-only guardrail** — bukan izin mengubah perilaku.

## Yang tidak boleh berubah

### 1. Data dan skema

- Tidak ada migrasi destruktif, `ALTER TABLE`, unique index, atau penulisan ulang
  data historis tanpa rencana eksplisit, backup, dan verifikasi.
- Jangan mengubah soal existing, jawaban, nilai, snapshot sesi, riwayat siswa,
  data proctor, atau jejak audit.
- Paket import/P2.2 tetap **tanpa migrasi database** sesuai
  [`ATURAN-TETAP.md`](fixes/ATURAN-TETAP.md).

### 2. Perilaku CBT dan integritas

- Token, published-exam guard, single-session guard, dedupe import, pool multi-
  rombel, resync bank soal saat ganti mapel, grading, monitoring, dan laporan
  harus mempertahankan perilaku saat ini.
- Guard sesi ganda tetap pada pasangan `exam_id + student_id` dengan perlindungan
  race, tanpa unique index baru.
- Ujian published/berriwayat tidak boleh force-delete; perubahan struktural hanya
  saat Draft.

### 3. Kontrak eksternal

- Route publik, auth/role/CSRF, format import Excel/CSV/Word, dan endpoint yang
  dipakai alur operasional tidak boleh berubah diam-diam.
- Fallback `GET /admin/exams/create` dan `GET /admin/exams/{id}/edit` masih
  hidup (route + view + test). Penghapusan hanya boleh dilakukan sebagai
  perubahan kontrak eksplisit: route, controller, view, test, dan dokumentasi
  diperbarui bersamaan.

### 4. Keamanan, privasi, waktu

- Semua waktu aplikasi tetap **Asia/Jakarta (WIB)**.
- Turnstile tetap fail-closed di produksi.
- UU PDP: consent, kebijakan privasi, dan retensi data tetap dipenuhi.
- Tidak ada kredensial, token plaintext, bundle `.sql/.zip`, atau data sensitif
  masuk ke Git.

### 5. Deploy dan verifikasi

- Production-first: backup sebelum menimpa, verifikasi SHA-256 lokal = produksi,
  catat commit/hash/health di `DEPLOY.md`.
- `php bin/console migrate:status` = `UP-TO-DATE`.
- Aset berubah wajib cache-buster; verifikasi `/health` 200 dan halaman terdampak.

## Cara kerja refactor v2.0

1. **Characterization test dulu** untuk area yang akan disentuh.
2. **Satu seam per commit**: ekstrak/rapikan boundary tanpa ubah perilaku.
3. **Gate wajib per commit**: `php -l` file berubah, full `phpunit`, `git diff --check`.
4. **Smoke manual** untuk halaman/alur terdampak sebelum deploy.
5. **CSS/design-system pass terpisah** dari refactor perilaku; verifikasi visual
   desktop + mobile.
6. **Dokumentasi** diperbarui jika kontrak, cache-buster, atau status deploy berubah.

## Area prioritas (aman sebagai seam)

- `ExamController` / alur jadwal-monitoring-token: besar, perlu characterization.
- Pipeline import Word/Excel: perilaku sudah sensitif; test dulu sebelum ekstrak.
- Duplikasi CSS struktural: butuh smoke visual, bukan cleanup mekanis.
- Dokumen stale: doc-only, risiko rendah.

## Bukti keputusan

Setiap penyimpangan dari kontrak ini harus dicatat sebagai catatan fix baru atau
ADR singkat dengan alasan, risiko, rollback, dan verifikasi.
