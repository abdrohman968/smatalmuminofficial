# Fix 03 — Bypass TeacherScope di ReportController::recalculate

**Tanggal:** 16 November 2026
**Prioritas:** Tinggi (privilege-escape antar-guru)

## Masalah

`ReportController::recalculate()` (`app/Controllers/Admin/ReportController.php:603`)
hanya memeriksa role, tanpa `TeacherScope::assertExamAccess`. Guru dapat
menghitung ulang nilai (`recalculateSessionScore`) sesi milik ujian mapel yang
tidak dia ampu — menimpa skor objektif esai yang sedang dinilai guru lain.

Kontras: endpoint koreksi esai pada controller yang sama **sudah** memanggil
`assertExamAccess` (`:588`), jadi ini konsistensi yang tertinggal.

## Perubahan

- `app/Controllers/Admin/ReportController.php`
  - `recalculate`: kini mencari `exam_id` dari `exam_sessions`, 404 bila sesi
    tidak ada, lalu `TeacherScope::assertExamAccess()` sebelum menghitung ulang.
  - Import `App\Services\TeacherScope` sudah ada di file — tidak ada perubahan use.

## Dampak

- Guru hanya dapat menghitung ulang nilai sesi ujian dengan mapel yang diampu.
- Admin tidak terpengaruh.

## Cara Verifikasi

1. Guru non-pengampu: `POST /api/sessions/{id}/recalculate` → 403 "Anda tidak
   mengampu mapel ujian ini."
2. Guru pengampu & admin → nilai terhitung ulang seperti biasa.
