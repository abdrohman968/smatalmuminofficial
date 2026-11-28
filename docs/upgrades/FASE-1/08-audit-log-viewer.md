# P1-08 — Penampil Log Aktivitas (Audit Log Viewer)

**Tanggal:** 16 November 2026

## Temuan

Tabel `activity_logs` sudah diisi `AuditService` (soal dibuat/duplikat,
monitoring reset, dsb.), tetapi **tidak ada UI untuk membacanya** — admin
harus membuka database langsung.

## Perbaikan

### Controller baru `app/Controllers/Admin/AuditLogController.php`

- `index(Request)` — guard `Auth::requireRole('admin')`, hanya-baca.
- Filter: `action` (LIKE, mis. `settings_update`), `user_id` (dropdown semua
  pengguna), rentang tanggal `from`/`to` (tanggal disimpan UTC).
- Paginasi 50 entri/halaman (halaman menyesuaikan total), ORDER BY id DESC.
- Join `users` untuk menampilkan username/role; baris `details` (JSON) sudah
  ter-redaksi oleh `Logger::redact` saat ditulis.

### View baru `app/Views/admin/audit.php`

- Tabel: waktu (UTC), pengguna + role, aksi (code), objek (entity_type #id),
  IP, detail (collapsible `<details>` + JSON pretty, di-escape).
- Form filter (GET) + tombol reset; navigasi halaman sebelumnya/berikutnya.
- Menu sidebar baru "Log Aktivitas" (`/admin/audit`, ikon dokumen) di bawah
  Pengaturan.

### Route

`GET /admin/audit` → `AuditLogController::index`, middleware
`['auth', 'role:admin']` (routes/web.php).

## Keputusan Desain

- **Tidak ada tombol hapus/sunting log** — integritas audit harus terjaga;
  rotasi berkas log aplikasi menangani pertumbuhan storage (P1-09), sedangkan
  retensi tabel log bisa ditangani lewat cron DB nanti (Fase 3) bila perlu.

## Verifikasi

1. `/admin/audit` sebagai admin → daftar log terbaru tampil.
2. Filter `action=account_password_change` + tanggal → entri P1-07 tampil.
3. Akses sebagai guru/siswa → 403.
