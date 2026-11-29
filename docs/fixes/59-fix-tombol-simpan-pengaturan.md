# Fix 59: Tombol Simpan Pengaturan tidak merespons saat mengunggah logo dan favicon

**Ruang lingkup:** tampilan `app/Views/admin/settings.php` dan tes integrasi pengaturan.
**Status:** Selesai. `php vendor/bin/phpunit` → `OK (279 tests, 1524 assertions)`.

## Permintaan

User ingin mengganti logo sekolah dan favicon lewat halaman Pengaturan Sistem,
tetapi tombol `Simpan Perubahan` tidak bisa diklik dan perubahan tidak tersimpan.

## Penyebab

Halaman Pengaturan memiliki form utama untuk seluruh pengaturan. Di dalamnya ada
form kedua untuk unduh cadangan database:

```html
<form method="post" action="/admin/settings" enctype="multipart/form-data">
    ...
    <form method="post" action="/admin/settings/backup">
        <input type="hidden" name="_csrf" ...>
        <button type="submit">Download .SQL</button>
    </form>
    ...
    <button type="submit">Simpan Perubahan</button>
</form>
```

HTML tidak memperbolehkan form bersarang. Parser browser mengabaikan tag
`<form>` dalam, tetapi tetap memproses `</form>` dalam sebagai penutup form
utama. Akibatnya form utama ditutup lebih awal, tepat setelah tombol
`Download .SQL`. Tombol `Simpan Perubahan` berada di luar form mana pun,
sehingga kliknya tidak mengirim apa pun. Ini juga menjelaskan mengapa unggahan
logo dan favicon tidak pernah sampai ke `SettingsController::update()`.

## Perubahan

| # | Bagian | Sebelum | Sesudah |
|---|---|---|---|
| 1 | Tombol cadangan | Berada di dalam `<form>` bersarang | `<button type="submit" form="settings-backup-form">` |
| 2 | Form cadangan | Bersarang di form pengaturan | Dipindah ke setelah `</form>` utama dengan `id="settings-backup-form"` dan `style="display:none;"` |
| 3 | CSRF cadangan | Input tersembunyi di form bersarang | Input tersembunyi di form cadangan yang sudah dipindah |
| 4 | Form utama | Ditutup lebih awal oleh `</form>` cadangan | Ditutup setelah tombol `Simpan Perubahan`, sehingga tombol benar-benar menjadi submit |
| 5 | Tes | Belum ada jaminan struktur form | Tes unggah logo dan favicon, tes DOM pemilik tombol Simpan, tes larangan form bersarang |

## Aturan

- Satu halaman boleh memiliki beberapa form, tetapi tidak boleh ada form di
  dalam form. Untuk tombol yang tampil di dalam form lain, pakai atribut
  `form="id-form-tujuan"` dan taruh form tujuan di luar form tersebut.
- Form cadangan disembunyikan, bukan dihapus. Route lama
  `/admin/settings/backup` tetap dipertahankan dan tetap memakai POST plus CSRF.
- Tidak ada perubahan pada `SettingsController`, penyimpanan berkas, atau
  skema database. Unggahan sudah benar, yang rusak hanyalah struktur form.
- Tidak ada cache-buster baru karena tidak ada perubahan CSS atau JavaScript.

## Delivery Gate

| Pemeriksaan | Hasil |
|---|---|
| Tombol Simpan berada di dalam form pengaturan | PASS, diverifikasi lewat DOM |
| Tidak ada form bersarang di halaman pengaturan | PASS |
| Tombol Download .SQL tetap mengirim ke `/admin/settings/backup` | PASS, lewat `form="settings-backup-form"` |
| Unggah logo dan favicon tersimpan di `/media/branding/` | PASS |
| Dua berkas unggahan mendapat nama berbeda | PASS |
| File lama diganti aman lewat `deleteStoredImage()` | PASS, tidak diubah |
| Route lama tidak dihapus | PASS |
| Tidak ada dump, `.env`, log, upload, atau proctor yang masuk repo | PASS |
| `php -l` view dan tes | PASS |
| Tes terarah Pengaturan | PASS, `OK (9 tests, 45 assertions)` |
| Seluruh suite PHPUnit | PASS, `OK (279 tests, 1524 assertions)` |
| `php bin/console migrate:status` | PASS, `UP-TO-DATE`, 10 migrasi terapan |
| Tidak ada perubahan zona waktu atau konversi runtime baru | PASS |

## Verifikasi

- `php -l app/Views/admin/settings.php`: lolos.
- `php -l tests/Integration/SettingsWebRoutesTest.php`: lolos.
- Tes terarah: `php vendor/bin/phpunit tests/Integration/SettingsWebRoutesTest.php`
  → `OK (9 tests, 45 assertions)`.
- Seluruh suite: `php vendor/bin/phpunit` → `OK (279 tests, 1524 assertions)`, exit code 0.
- `php bin/console migrate:status` → `UP-TO-DATE`.
