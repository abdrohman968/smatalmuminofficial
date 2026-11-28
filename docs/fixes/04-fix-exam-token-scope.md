# Fix 04 — Bypass TeacherScope pada Endpoint Token Ujian

**Tanggal:** 16 November 2026
**Prioritas:** Tinggi (kebocoran token ujian antar-guru)

## Masalah

Empat endpoint token di `app/Controllers/Admin/ExamController.php` tidak
memanggil `TeacherScope::assertExamAccess`:

- `showTokens` (`:341`) — guru bisa melihat daftar token ujian guru lain;
  `TokenService::listByExam` mengekspos `token_plain` hasil dekripsi
  (`TokenService.php:156`), artinya **token ujian terbaca**.
- `issueToken` (`:363`) — guru bisa menerbitkan token untuk ujian guru lain
  atas nama dirinya (`created_by`).
- `rotateToken` (`:394`) — guru bisa mencabut token aktif ujian guru lain dan
  menggantinya dengan token miliknya (sabotase jadwal ujian).
- `revokeToken` (`:422`) — guru bisa mencabut token ujian guru lain.

Ujian ujian yang tidak diampu masih bisa diakses sementara halaman monitoring
sudah difilter — inkonsistensi guard pada satu kelompok fitur.

## Perubahan

- `app/Controllers/Admin/ExamController.php`
  - Keempat method kini memanggil
    `TeacherScope::assertExamAccess($this->db, (int)$id, (int)$user['id'], (string)$user['role']);`
    setelah validasi keberadaan ujian.
  - Import `App\Services\TeacherScope` sudah ada — tidak ada perubahan use.

## Dampak

- Guru hanya dapat mengelola token ujian dengan mapel yang diampu.
- Admin tidak terpengaruh (scope null).
- Alur UI tidak berubah: halaman token tetap berfungsi untuk pengampu.

## Cara Verifikasi

1. Guru non-pengampu: `GET /admin/exams/{id}/tokens` → 403.
2. `POST /admin/exams/{id}/tokens` (terbit), `/tokens/rotate`, `/tokens/{tokenId}/revoke` → 403.
3. Guru pengampu & admin → semua aksi token berjalan normal.
