# Fix 05 — Route Legacy Membayangi Route Token Asli

**Tanggal:** 16 November 2026
**Prioritas:** Tinggi (fungsional — form halaman token salah sasaran)

## Masalah

`routes/web.php` mendaftarkan dua route POST dengan path yang sama:

```
:197  post /admin/exams/{examId}/tokens  → AdminController::issueToken  (role:admin, JSON)
:301  post /admin/exams/{id}/tokens      → ExamController::issueToken   (role:admin,teacher, redirect)
```

Kedua path dikompilasi ke regex identik (`{examId}` dan `{id}` sama-sama
`[^/]+`), dan Router mencocokkan **route pertama yang terdaftar**. Akibatnya:

- Semua POST ke `/admin/exams/{id}/tokens` (termasuk form "Terbitkan Token"
  di `app/Views/admin/exams/tokens.php:127`) jatuh ke endpoint legacy JSON.
- Guru yang membuka halaman token → 403 (route legacy hanya `role:admin`).
- Admin yang submit form → menerima JSON 201, **bukan redirect** — halaman
  tidak menampilkan token baru, UX rusak.
- Route asli `ExamController::issueToken` di baris 301 tidak pernah dijalankan.

Grep seluruh `public/assets/js` dan view menunjukkan tidak ada pemanggil AJAX
yang mengandalkan endpoint JSON legacy ini — hanya form halaman token.

## Perubahan

- `routes/web.php` — hapus route legacy `AdminController::issueToken` (`:197`).
- `app/Controllers/AdminController.php` — hapus method `issueToken` (dead code
  setelah route-nya dihapus).
- Route `ExamController::issueToken` (`role:admin,teacher` + `TeacherScope`
  dari Fix 04) kini menjadi satu-satunya handler — konsisten dengan halaman
  token yang memang dirancang untuk admin maupun guru pengampu.

## Dampak

- Form "Terbitkan Token" berfungsi kembali: submit → redirect balik ke halaman
  token dengan token baru ditampilkan.
- Guru pengampu kembali dapat menerbitkan token (role `admin,teacher`).
- Tidak ada pemanggil lain yang terpengaruh (endpoint JSON legacy tidak dipakai).

## Cara Verifikasi

1. Login guru pengampu → buka `/admin/exams/{id}/tokens` → terbitkan token →
   halaman menampilkan token baru dengan flash "Token baru diterbitkan".
2. Login admin → alur sama, berfungsi.
3. `grep -i "issueToken" tests/` → tidak ada tes yang menyentuh endpoint lama.
