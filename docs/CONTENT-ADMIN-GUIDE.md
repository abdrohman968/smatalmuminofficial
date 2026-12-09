# Panduan Pengisian Konten — Website Sekolah

Dokumen ini adalah **panduan operasional** bagi admin/operator sekolah untuk mengisi
konten website publik (`https://smatalmuminofficial.my.id`) melalui **panel admin**
yang ada di aplikasi ini (`/admin`, menu **Konten Situs**).

Seluruh halaman publik — berita, pengumuman, agenda, prestasi, galeri, halaman
informasi, FAQ, kebijakan privasi — diturunkan dari modul CMS ini. Tidak ada konten
yang perlu di-*hardcode* per halaman: semua field dimasukkan lewat form admin dan
simpan ke tabel `posts`, `pages`, `faqs`, `school_profile`, `media`, dan `contact_messages`.

## 1. Menu Konten Situs (`/admin/konten`)

| Menu | URL | Fungsinya |
|---|---|---|
| Dasbor Konten | `/admin/konten` | Ringkasan: jumlah halaman (published/draft), posting (published/draft), pesan kontak (new/total), media, kategori, FAQ (active/total), posting terbaru, pesan terbaru. |
| Halaman Situs | `/admin/konten/halaman` | CRUD halaman statis (path, judul, subjudul, isi, hero, status, tampil di nav, urut, meta). |
| Postingan | `/admin/konten/posts` | CRUD konten berita/pengumuman/agenda/prestasi/galeri (satu tabel, field khusus per tipe). |
| Kategori | `/admin/konten/kategori` | CRUD kategori postingan. |
| Media | `/admin/konten/media` | Upload/ganti/hapus berkas (cover, hero, avatar, branding). |
| Pesan | `/admin/konten/pesan` | Inbox pesan kontak: lihat, ubah status (new/read/archived), hapus. |
| Profil Sekolah | `/admin/konten/profil` | Update profil publik: data sekolah, visi, misi, sosial. |
| FAQ | `/admin/konten/faq` | CRUD FAQ dengan scope (`general`, `spmb`, `cbt`). |

Akses menu ini memakai middleware `auth` + `role:admin`, sehingga hanya admin yang
dapat mengisi konten.

## 2. Alur pengisian (urutan disarankan)

1. **Profil Sekolah** — `/admin/konten/profil`
   Field utama: nama, nama pendek, NPSN, akreditasi, moto, alamat, desa, kecamatan,
   kota, provinsi, kode pos, telepon, WhatsApp, email, website, URL peta, latitude/longitude,
   tahun berdiri, nama kepala sekolah + foto, visi, misi, data sosial.
   Lengkapkan sebelum konten publik lain, karena profil dipakai pada halaman beranda,
   footer, dan data JSON-LD.

2. **Halaman Situs** — `/admin/konten/halaman`
   Untuk halaman statis berjenjang (mis. `/profil/{slug}`, `/informasi/{slug}`,
   `/kebijakan-privasi`).
   Catatan perilaku:
   - `status = draft` → **tidak tampil** di publik.
   - `status = published` → tampil; `published_at` otomatis terisi bila kosong.
   - `status = archived` → tersimpan tetapi tidak tampil.
   - `show_in_nav = 1` → tampil di menu navigasi publik.
   - Path maksimal 3 tingkat dan berada di luar area yang dikelola sistem
     (contoh boleh: `/informasi/layanan-sekolah`, tetapi tidak boleh `/admin/...`, `/faq`,
     `/berita`, dst.).
   - `/kebijakan-privasi`: footer sementara **tidak menampilkan tautan** bila halaman
     belum berstatus `published` (perbaikan A1); begitu halaman dipublish, tautannya
     muncul otomatis.

3. **Postingan** — `/admin/konten/posts` (buat per tipe: `?type=news`,
   `?type=announcement`, `?type=agenda`, `?type=achievement`, `?type=gallery`)
   Field umum: `type`, `category_id` (opsional), `slug` (wajib minimal 3, unik per
   `type+slug`, dipakai untuk URL publik), `title` (min 3 / max 200), `excerpt`
   (max 400; otomatis dari isi bila kosong), `body` (isi konten, tersanitasi),
   `cover_path` + `cover_alt` (alt wajib diisi bila cover dipakai), `status`,
   `published_at`, `is_featured`, `meta_title`, `meta_description`.
   Field khusus tipe:
   - **Agenda**: `event_start` (wajib), `event_end` (tidak boleh sebelum `event_start`),
     `location` (max 255).
   - **Prestasi/Galeri/Berita/Pengumuman**: field sesuai kebutuhan tampil daftar/beranda.

4. **Media** — `/admin/konten/media`
   Upload cover/hero (folder `konten`/`halaman`), avatar, branding. Setelah upload,
   gunakan pemilih gambar dari form posting/halaman; isi `alt` (wajib untuk pembaca
   layar bila cover/hero dipakai).

5. **FAQ** — `/admin/konten/faq`
   Scope: `general`, `spmb`, `cbt`; field: `question`, `answer`, `sort_order`, `is_active`.

6. **Pesan** — `/admin/konten/pesan`
   Inbox pesan kontak publik (`/kontak`); ubah status `new → read → archived`.

## 3. Mapping konten → halaman publik

| Jenis konten (posting / halaman) | URL publik |
|---|---|
| Postingan `news` | `/berita`, `/berita/{slug}` |
| Postingan `announcement` | `/pengumuman`, `/pengumuman/{slug}` |
| Postingan `agenda` | `/agenda`, `/agenda/{slug}` |
| Postingan `achievement` | `/prestasi`, `/prestasi/{slug}` |
| Postingan `gallery` | `/galeri`, `/galeri/{slug}` |
| Halaman `profil` | `/profil`, `/profil/{slug}` |
| Halaman `informasi` | `/informasi`, `/informasi/{slug}` |
| FAQ (scope) | `/faq` (general / spmb / cbt) |
| Halaman statis lain | sesuai `path` yang dibuat (mis. `/kebijakan-privasi`) |
| Profil sekolah | halaman beranda, footer, JSON-LD |

## 4. Catatan perilaku

- Status `draft` berarti konten **belum live**; jangan langsung pakai `published`
  bila data sedang dalam tahap penyempurnaan.
- `published_at` otomatis terisi `now` saat status `published` (jika form kosong).
- Slug posting wajib unik per kombinasi `type+slug`; slug halaman harus unik dan bebas
  dari area yang dikelola sistem.
- Validasi server: judul minimal 3 karakter, slug minimal 3, ringkasan maksimal 400,
  deskripsi meta maksimal 320, agenda wajib `event_start`.
- Form menyimpan audit trail (create/update/status/delete) melalui `AuditService`.

## 5. Checklist setelah pengisian

- [ ] Profil sekolah sudah diisi dan dipublikasikan (jika ada tombol khusus; profil
      tersimpan langsung).
- [ ] Setiap posting baru berstatus `published` dan `published_at` sesuai jadwal.
- [ ] Gambar cover/hero memiliki teks alt.
- [ ] FAQ aktif untuk scope yang relevan.
- [ ] Inbox pesan diproses.
- [ ] Halaman publik yang baru dibuat benar-benar berstatus `published` (footer
      `/kebijakan-privasi` baru muncul setelah ini).

## 6. Verifikasi setelah konten diisi

- Smoke lokal: `/`, `/berita`, `/pengumuman`, `/agenda`, `/prestasi`, `/galeri`,
  `/informasi`, `/faq`, `/kebijakan-privasi` (hanya jika published), `/sitemap.xml`.
- Smoke produksi: status `200` untuk halaman yang diharapkan, `404` untuk halaman yang
  belum dipublish, dan daftar sitemap konsisten.
