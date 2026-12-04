# Dokumentasi Akun

Dokumen ini mencatat akun demo bawaan dan daftar akun yang terdaftar di aplikasi.

> **Penting:** jangan menyimpan password produksi di file ini. Password disimpan
> sebagai hash di database; hanya pemilik akun yang seharusnya mengetahuinya.
> Ganti seluruh password akun demo sebelum aplikasi dipakai di lingkungan nyata.

## Akun demo bawaan (hanya local/testing)

| Peran | Login | Password | Keterangan |
|---|---|---|---|
| Administrator | `admin` | Password demo lokal (tidak dicatat) | Akses penuh panel admin |
| Guru | `guru` | Password demo lokal (tidak dicatat) | Panel guru dan pengawasan ujian |
| Siswa | `siswa` atau NISN `0081234567` | Password demo lokal (tidak dicatat) | Portal ujian siswa |

Akun demo hanya dibuat oleh `php bin/console seed` saat `APP_ENV` bukan
`production`, atau bila `SEED_DEMO_ACCOUNTS=true`. Di produksi seeder tidak
membuat akun demo dan **tidak mereset password akun yang sudah ada**. Buat admin
pertama dengan `SEED_ADMIN_PASSWORD` atau `php bin/console user:create`.

## Daftar akun tersinkron

Bagian di antara marker diperbarui otomatis dari tabel `users`.

Jalankan `php bin/console accounts:sync` setelah menambah atau mengubah akun
lewat panel admin. Perintah `seed` dan `user:create` juga menjalankan
sinkronisasi ini secara otomatis.

<!-- AUTO-ACCOUNTS:START -->

Diperbarui otomatis: `2026-11-29 07:20 Asia/Jakarta`

| No | Username | Nama Lengkap | Peran | NISN / NIP | Status |
|---:|---|---|---|---|---|
| 1 | `admin` | Administrator Sekolah | Administrator | - | Aktif |
| 2 | `guru` | Ustadz Ahmad Farhan, S.Pd. | Guru | NIP-202601001 | Aktif |
| 3 | `siswa` | Muhammad Zaidan Pratama | Siswa | 0081234567 | Aktif |

<!-- AUTO-ACCOUNTS:END -->

## Catatan manual

Tambahkan catatan akun di bagian ini. Isi di luar marker tidak akan diubah oleh
sinkronisasi otomatis.

- Akun produksi dikelola melalui panel admin; password tidak dicatat di file ini.
- Menu **Pengguna** hanya membuat dan mengelola akun Administrator; role akun di
  menu tersebut tidak dapat diubah. Akun guru/pengawas dibuat lewat menu
  **Guru & Pengawas** dan akun siswa lewat menu **Siswa**, agar baris profil
  (`teachers`/`students`) selalu ikut terbentuk dan tidak ada akun tanpa profil.
