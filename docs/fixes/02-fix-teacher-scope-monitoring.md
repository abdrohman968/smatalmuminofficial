# Fix 02 — Bypass TeacherScope di MonitoringController

**Tanggal:** 16 November 2026
**Prioritas:** Kritikal (privilege-escape antar-guru)

## Masalah

1. **Bug variabel undefined** — `MonitoringController::resetSelected()`
   (`:181`) memanggil `Auth::requireRole('admin','teacher')` tanpa menangkap
   hasil, lalu `:192` memakai `$user['id']` dan `$user['role']`. Di PHP 8 ini
   *warning* + `$user = null` → `TeacherScope::examWhere($db, 0, null)`
   menghasilkan scope **tanpa filter** → guru bisa reset sesi ujian mapel
   yang tidak dia ampu.
2. **Endpoint tanpa scope guru sama sekali**:
   - `integrity` (`:297`) — detail integritas sesi siapa pun.
   - `camera` (`:352`) — daftar snapshot kamera siswa siapa pun.
   - `cameraShot` (`:365`) — **streaming foto kamera siswa** dari ujian guru lain.
   - `addTime`, `terminate`, `reset` — tambah waktu / batalkan / reset sesi
     siapa pun (ditemukan saat perbaikan, senada dengan temuan audit).
   - `attendance` — ubah kehadiran pada ujian siapa pun.

## Perubahan

- `app/Controllers/Admin/MonitoringController.php`
  - `resetSelected`: `$user = Auth::requireRole(...)`.
  - Helper baru `assertSessionAccess(int $sessionId, int $userId, string $role)`:
    mencari `exam_id` dari `exam_sessions`, lalu delegasi ke
    `TeacherScope::assertExamAccess()`; 404 bila sesi tidak ada.
  - Semua endpoint per-sesi (`integrity`, `camera`, `cameraShot`, `addTime`,
    `terminate`, `reset`) kini memanggil helper tersebut.
  - `attendance` memanggil `TeacherScope::assertExamAccess` langsung (menerima `examId`).

## Dampak

- Guru kini hanya dapat memantau / menindak sesi milik ujian dengan mapel yang
  dia ampu (`teacher_subjects`); admin tetap bebas (`TeacherScope` me-return
  null untuk non-teacher).
- Foto kamera siswa tidak lagi dapat diintip guru lain.
- Warning PHP "Undefined variable $user" hilang dari `resetSelected`.

## Cara Verifikasi

1. Login guru (bukan pengampu mapel ujian X) → `GET /admin/monitoring/{examId}`
   sudah 403 sebelumnya (sudah ada guard), kini juga:
   - `GET /api/monitoring/sessions/{id}/integrity` → 403.
   - `GET /api/monitoring/sessions/{id}/camera` & `cameraShot/{shotId}` → 403.
   - `POST /api/monitoring/sessions/{id}/addTime|terminate|reset` → 403.
2. Guru pengampu mapel ujian tersebut → semua aksi tetap berfungsi.
3. Admin → semua aksi tetap berfungsi.
