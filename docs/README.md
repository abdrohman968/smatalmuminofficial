# Dokumentasi Produk dan Desain smatalmuminofficial

Dokumen ini adalah baseline produk, visual, dan pengalaman pengguna untuk platform sekolah.

## Arah pengembangan

Aplikasi ini tidak berhenti pada PPDB/SPMB dan CBT/ujian. Ke depan, `smatalmuminofficial`
disiapkan menjadi **website sekolah resmi** yang menaungi beberapa modul, antara lain:

- Profil sekolah, sambutan kepala sekolah, visi-misi, dan struktur organisasi
- Berita, pengumuman, agenda/kalender pendidikan, dan galeri kegiatan
- Halaman statis (fasilitas, ekstrakurikuler, prestasi, kontak) yang dikelola admin
- PPDB/SPMB (sudah tersedia)
- CBT/ujian dan bank soal (sudah tersedia)
- Layanan akademik lain: absensi, rapor, pembayaran, dan perpustakaan (rencana)

Modul baru ditambahkan lewat migrasi baru di atas baseline `2026_11_14_000010_baseline_platform.sql`,
bukan dengan mengubah baseline yang sudah dirilis.

| File | Kegunaan |
|---|---|
| [PRD.md](PRD.md) | Tujuan produk, ruang lingkup, peran, requirement, aturan bisnis, acceptance criteria, roadmap |
| [design.md](design.md) | Design system, token warna, tipografi, layout, komponen, navigasi |
| [anti-slop.md](anti-slop.md) | Pagar mutu UI, konten, implementasi teknis, keamanan, dan review |
| [ui-ux-modern.md](ui-ux-modern.md) | Spesifikasi alur UI, halaman, interaksi, monitoring, ujian siswa, dan accessibility |
| [ACCOUNTS.md](ACCOUNTS.md) | Daftar akun demo dan akun terdaftar; bagian daftar akun disinkronkan otomatis |
| [REKONSTRUKSI-WEBSITE-SEKOLAH.md](REKONSTRUKSI-WEBSITE-SEKOLAH.md) | Audit dan rekomendasi besar untuk landing page, informasi sekolah, SPMB, CBT, portal, dan roadmap |

## Cara menggunakan

1. Validasi keputusan yang masih terbuka pada bagian akhir PRD bersama pihak sekolah.
2. Gunakan PRD sebagai acuan scope dan penerimaan fitur.
3. Gunakan `design.md` untuk token dan komponen visual.
4. Gunakan `ui-ux-modern.md` saat membangun halaman dan alur interaksi.
5. Gunakan `anti-slop.md` sebagai checklist saat coding dan code review.

Dokumen ini merupakan spesifikasi awal. Perubahan ruang lingkup, skema database, atau perilaku ujian harus dicatat melalui perubahan PRD dan migration yang sesuai.

## Perintah konten website

Setelah `php bin/console migrate`, jalankan:

```bash
php bin/console content:seed
```

Perintah ini menambahkan halaman profil berstatus draf, tanya jawab umum, satu pengumuman sambutan berstatus draf, dan kebijakan privasi. Tidak ada statistik, prestasi, atau testimoni yang dibuat otomatis. Konten resmi tetap harus diisi dan diperiksa melalui `/admin/konten`.
