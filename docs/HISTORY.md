# Arsip Sejarah — Rekonstruksi Website & Audit Anti-Slop (2026)

Arsip keputusan dan audit yang sudah selesai. Dokumen ini disimpan untuk konteks historis;
jangan dijadikan acuan implementasi terkini. Acuan aktif ada di `docs/PRD.md`,
`docs/DESIGN-SYSTEM.md`, `docs/V2-CONTRACT.md`, dan `docs/fixes/ARSIP-FIX.md`.

Digabung pada 10 Desember 2026 dari `docs/REKONSTRUKSI-WEBSITE-SEKOLAH.md` dan seluruh isi
folder `anti-slop/` (progres + tiga audit + follow-up). Semua temuan anti-slop di bawah
sudah ditindaklanjuti dan diverifikasi pada November 2026.

## Isi

1. Rekonstruksi menjadi website sekolah resmi (rencana, 16 Nov 2026)
2. Progres perbaikan anti-slop (12–27 Nov 2026)
3. Audit 001 (12 Nov 2026)
4. Audit 002 (13 Nov 2026)
5. Audit 003 (27 Nov 2026)
6. Follow-up audit 003 (27 Nov 2026)

---

## Bagian 1 — Rekonstruksi menjadi website sekolah resmi

## Rekonstruksi Menjadi Website Sekolah Resmi

**Dokumen:** Audit dan rekomendasi perbaikan besar
**Cakupan:** Landing page, informasi sekolah, SPMB, CBT, portal sekolah, dan panel admin
**Status:** Fase 0 dan Fase 1 sudah diimplementasikan (layout publik, beranda, profil, informasi, SPMB, CBT, portal, kontak, dan CMS dasar)
**Tanggal:** November 2026

---

### 1. Ringkasan eksekutif

Aplikasi ini sudah memiliki mesin CBT yang lengkap: bank soal, token, snapshot soal, autosave, monitoring, penilaian, analisis butir, impor Excel, dan laporan. Masalahnya bukan di mesin ujian. Masalahnya ada di lapisan yang dilihat publik dan di alur layanan sekolah.

Saat ini aplikasi masih terasa sebagai **produk CBT**, bukan **website sekolah**. Landing page menjual fitur ujian, bukan identitas sekolah. Belum ada halaman profil, berita, agenda, galeri, kontak, dan belum ada cara bagi admin untuk mengubah konten tanpa menyentuh kode. SPMB juga masih berupa formulir PPDB sederhana, belum menjadi layanan penerimaan murid yang utuh.

Ada lima perbaikan besar yang saya rekomendasikan:

1. **Pisahkan website publik dari aplikasi CBT.** CBT tetap menjadi modul, bukan wajah utama sekolah.
2. **Bangun lapisan konten sekolah.** Landing page, profil, berita, pengumuman, agenda, galeri, dan kontak harus dikelola dari admin, bukan ditulis di file PHP.
3. **Naikkan SPMB dari formulir menjadi layanan end-to-end.** Mulai dari informasi, pendaftaran, verifikasi berkas, seleksi, pengumuman, sampai daftar ulang.
4. **Satukan portal dan login.** Satu pintu masuk untuk siswa, guru, admin, dan operator, dengan redirect sesuai peran.
5. **Rapikan fondasi teknis.** Layout publik bersama, design token, media library, SEO, keamanan formulir publik, performa, dan pengujian.

Target realistis:
- **Minggu 1-2:** keputusan sekolah, audit konten, arah desain, fondasi teknis.
- **Minggu 3-6:** website publik versi pertama (landing, profil, berita, agenda, kontak, CMS dasar).
- **Minggu 7-12:** SPMB end-to-end.
- **Minggu 13-16:** integrasi CBT dan portal, hardening, peluncuran.

Risiko terbesar bukan teknis, melainkan **kesiapan konten dan keputusan sekolah**. Tanpa foto asli, data resmi, jadwal SPMB, dan penanggung jawab konten, website akan tertahan di tahap placeholder.

---

### 2. Audit kondisi saat ini

#### 2.1 Yang sudah kuat dan harus dipertahankan

| Area | Kondisi | Keputusan |
|---|---|---|
| Mesin CBT | Token, snapshot soal, autosave, timer server, monitoring, penilaian, laporan | **Pertahankan**, jangan ditulis ulang |
| Keamanan dasar | CSRF, prepared statement, session hardening, rate limit login, validasi upload, proteksi path traversal | Pertahankan dan perluas |
| Data master | Siswa, guru, jurusan, kelas, mapel, impor Excel dua tahap | Pertahankan |
| PPDB | Formulir, unggah dokumen, verifikasi, seleksi, ekspor | **Jadikan fondasi SPMB**, bukan dibuang |
| Pengaturan sekolah | Nama sekolah, logo, favicon, warna, WhatsApp admin | Perluas menjadi profil sekolah terstruktur |
| Dokumentasi | PRD, design system, UI/UX, anti-slop | Gunakan sebagai acuan, perbarui sesuai arah baru |

#### 2.2 Gap utama

| Prioritas | Area | Temuan | Dampak |
|---|---|---|---|
| Kritis | Identitas publik | Landing page berjudul "Website Sekolah Resmi" tetapi isinya tentang CBT. Mock dashboard palsu dipakai sebagai visual hero. | Calon orang tua tidak mendapat informasi sekolah |
| Kritis | Konten | Tidak ada tabel atau admin untuk halaman, berita, pengumuman, agenda, galeri, guru, fasilitas | Setiap update konten harus lewat kode |
| Kritis | SPMB | Hanya formulir satu halaman, cek status dengan nomor + tanggal lahir, belum ada alur seleksi dan daftar ulang | Layanan belum siap menangani pendaftaran nyata |
| Kritis | Keamanan SPMB | Formulir publik belum punya rate limit, captcha, atau OTP. Akun siswa hasil penerimaan memakai password tanggal lahir. | Risiko spam, enumerasi data, dan akun tidak aman |
| Tinggi | Portal | Login siswa dan admin terpisah, belum ada lupa password, verifikasi, atau 2FA | Pengalaman membingungkan dan akun rentan |
| Tinggi | Arsitektur tampilan | CSS dan head ditulis ulang di setiap halaman publik. Tidak ada layout publik bersama. | Redesign mahal dan desain mudah melenceng |
| Tinggi | SEO | Tidak ada meta description, canonical, Open Graph, JSON-LD, sitemap, robots, atau redirect lama | Website sulit ditemukan dan dibagikan |
| Tinggi | Aksesibilitas | Teks kecil 10-13 px, tombol pil, fokus keyboard tidak jelas, tidak ada skip link | Sulit dipakai di ponsel dan oleh pengguna keyboard |
| Sedang | Navigasi | Hanya ada Tentang, Fitur, PPDB. Tidak ada profil, berita, agenda, kontak, CBT, portal | Struktur informasi sekolah tidak terbentuk |
| Sedang | Penamaan | PPDB dan SPMB bercampur. Nama aplikasi "smatalmuminofficial" dipakai sebagai brand publik. | Identitas tidak konsisten |
| Sedang | Performa | Font eksternal, CSS inline, gambar tanpa pipeline, belum ada cache | Lambat di jaringan sekolah |
| Sedang | Pengukuran | Tidak ada analytics, Search Console, atau funnel SPMB | Keputusan tidak berbasis data |

#### 2.3 Yang perlu dipertahankan, diubah, dan dihapus

| Keputusan | Item |
|---|---|
| **Pertahankan** | Mesin CBT, bank soal, monitoring, laporan, data master, audit log, pengaturan sekolah, modul PPDB sebagai basis SPMB |
| **Ubah** | Landing page, navigasi publik, penamaan PPDB menjadi SPMB, login menjadi portal, struktur menu admin, peran pengguna, pengaturan identitas sekolah |
| **Hapus dari publik** | Mock dashboard palsu, hero "Mulai Ujian" sebagai CTA utama, statistik status pendaftar di halaman publik, scroll-snap dua layar, kartu fitur generik |
| **Jangan dilakukan** | Menulis ulang mesin CBT, membuat page builder bebas, menampilkan statistik atau testimoni tanpa sumber, memakai foto stok sebagai foto sekolah |

#### 2.4 Keputusan yang harus diambil sekolah

Sebelum desain dan implementasi dimulai, sekolah perlu menjawab pertanyaan berikut:

1. Apa nama resmi yang dipakai di publik: "SMA Terpadu Al-Mu'min" atau nama lain?
2. Apa program atau jurusan yang benar-benar ditawarkan, dan apa pembeda utamanya?
3. Kapan periode SPMB, berapa kuota per program, dan apakah ada biaya pendaftaran?
4. Apa kriteria seleksi: tes, wawancara, rapor, prestasi, zonasi, atau kombinasi?
5. Apakah SPMB memakai daftar ulang dan pembayaran? Jika ya, bagaimana alurnya?
6. Siapa penanggung jawab konten dan siapa yang boleh menerbitkan?
7. Apakah sekolah punya gateway WhatsApp resmi dan alamat email domain sekolah?
8. Apakah portal orang tua masuk fase awal atau nanti?
9. Apakah identitas visual hijau dipertahankan, dan apakah ada logo serta foto resmi?
10. Apakah website cukup bahasa Indonesia, atau perlu versi Inggris?

---

### 3. Arah produk dan arsitektur informasi

#### 3.1 Positioning

> Website resmi sekolah untuk calon murid, orang tua, siswa, guru, dan masyarakat. CBT adalah salah satu layanan di dalamnya, bukan identitas utama website.

Tiga jalur pengguna harus jelas sejak beranda:

| Pengguna | Kebutuhan utama | Pintu masuk |
|---|---|---|
| Calon murid dan orang tua | Mengenal sekolah, biaya, program, alur SPMB, cek status | **SPMB** |
| Siswa | Jadwal ujian, masuk CBT, melihat hasil | **Portal Siswa** |
| Guru dan admin | Kelola soal, ujian, nilai, konten, SPMB | **Portal Guru/Admin** |
| Masyarakat dan alumni | Berita, prestasi, agenda, kontak | **Informasi** |

#### 3.2 Sitemap yang direkomendasikan

```text
/
/profil
  /profil/sejarah
  /profil/visi-misi
  /profil/sambutan-kepala-sekolah
  /profil/struktur-organisasi
  /profil/tenaga-pendidik
  /profil/fasilitas
  /profil/ekstrakurikuler
  /profil/prestasi
/informasi
  /berita
  /berita/{slug}
  /pengumuman
  /agenda
  /agenda/{slug}
  /galeri
  /galeri/{album}
  /faq
/kontak
/spmb
  /spmb/alur
  /spmb/syarat
  /spmb/program
  /spmb/biaya
  /spmb/jadwal
  /spmb/faq
  /spmb/daftar
  /spmb/status
  /spmb/pengumuman
  /spmb/daftar-ulang
/cbt
  /cbt/panduan
  /cbt/jadwal
  /cbt/hasil
/portal
  /portal/login
  /portal/lupa-password
  /portal/siswa
  /portal/guru
  /portal/admin
/admin
  /admin/dashboard
  /admin/konten
  /admin/spmb
  /admin/cbt
  /admin/pengaturan
```

Catatan:
- `/ppdb` dan seluruh turunannya diarahkan permanen (301) ke `/spmb`.
- `/login` dan `/admin/login` tetap hidup sebagai alias menuju `/portal/login`, atau dipertahankan sebagai pintu admin yang diperkuat.
- `/student/*` tetap hidup agar tautan lama tidak rusak, lalu diarahkan ke `/portal/siswa/*` pada fase berikutnya.

#### 3.3 Prinsip navigasi

- Navigasi utama maksimal enam item: **Beranda, Profil, Informasi, SPMB, CBT, Kontak**.
- Sisi kanan: pencarian, tautan **Portal**, dan satu CTA kontekstual.
- CTA utama beranda mengikuti status SPMB:
  - Saat buka: "Daftar SPMB 2026/2027".
  - Saat tutup: "Lihat Informasi SPMB".
- Jangan menaruh tautan yang belum punya halaman. Setiap item harus punya tujuan nyata.
- Menu seluler berupa drawer yang bisa ditutup dengan Escape dan tombol yang jelas.
- Breadcrumb wajib di semua halaman kecuali beranda.

#### 3.4 Penamaan dan URL

- **SPMB** menjadi istilah utama di UI, judul halaman, dan menu.
- **PPDB** dipertahankan sebagai alias URL dan istilah pencarian untuk kompatibilitas.
- Nama produk internal tidak dipakai sebagai brand publik. Brand publik adalah nama sekolah.
- URL memakai huruf kecil, tanda hubung, dan bahasa Indonesia. Contoh: `/profil/visi-misi`, bukan `/profil/visiMisi`.
- Slug berita tidak memuat tanggal. Tanggal ada di metadata, bukan di URL.
- Sediakan tabel `redirects` agar perubahan slug lama tidak menghasilkan 404.

---

### 4. Landing page baru

#### 4.1 Masalah landing page sekarang

1. **Identitas ganda.** Judul "Website Sekolah Resmi" tetapi eyebrow "Platform Ujian Berbasis Komputer" dan seluruh copy berbicara tentang CBT.
2. **Visual palsu.** Mock dashboard berupa garis abu-abu dipakai sebagai produk hero. Ini tidak menunjukkan sekolah dan tidak membantu calon orang tua.
3. **CTA salah prioritas.** "Mulai Ujian" menjadi aksi utama. Untuk website sekolah, aksi utama adalah SPMB atau mengenal sekolah.
4. **Tidak ada konten sekolah.** Tidak ada alamat, akreditasi, program, berita, agenda, foto, kontak, atau sambutan kepala sekolah.
5. **Navigasi terlalu tipis.** Hanya Tentang, Fitur, PPDB. Tidak ada struktur informasi.
6. **Dua layar scroll-snap.** Membatasi konten dan terasa seperti presentasi produk, bukan situs sekolah.
7. **Pengguna login dipaksa keluar.** Orang tua atau guru yang sudah login tidak bisa melihat website publik.
8. **Tidak ada SEO.** Tidak ada meta description, Open Graph, schema, atau sitemap.

#### 4.2 Tujuan landing page baru

Landing page harus menjawab lima pertanyaan dalam beberapa detik:

1. Sekolah apa ini?
2. Di mana lokasinya?
3. Apa program dan keunggulannya?
4. Bagaimana cara mendaftar?
5. Bagaimana cara menghubungi?

Ukuran keberhasilan:
- Pengunjung memahami identitas sekolah tanpa scroll.
- Klik CTA SPMB dan Portal terukur.
- Pendaftar SPMB yang dimulai dan diselesaikan terukur.
- Tidak ada klaim, angka, atau testimoni tanpa sumber.

#### 4.3 Struktur section

| Urutan | Section | Tujuan | Sumber konten | Aksi |
|---|---|---|---|---|
| 1 | Utility bar | Telepon, surel, dan WhatsApp sekolah; hanya tampil bila datanya tersedia | Profil sekolah | Hubungi |
| 2 | Header | Identitas dan navigasi | Profil sekolah | Menu, Cari, CTA |
| 3 | Hero | Menjelaskan sekolah dalam satu layar | Foto resmi, teks hero, akreditasi, lokasi | Daftar SPMB, Kenali Sekolah |
| 4 | Ticker pengumuman | Informasi terbaru | Pengumuman terbit | Baca pengumuman |
| 5 | Akses cepat | Empat tujuan utama | Tetap | SPMB, CBT, Berita, Kontak |
| 6 | Sekilas sekolah | Sambutan singkat dan fakta resmi | Sambutan kepala sekolah, NPSN, akreditasi | Profil lengkap |
| 7 | Program dan keunggulan | Menjelaskan pembeda nyata | Program resmi, foto kegiatan | Lihat program |
| 8 | Berita dan pengumuman | Bukti sekolah aktif | Berita terbaru | Semua berita |
| 9 | Agenda | Jadwal terdekat | Agenda terbit | Semua agenda |
| 10 | Banner SPMB | Status, jadwal, kuota, ajakan | Periode SPMB | Daftar, Cek Status |
| 11 | Fasilitas dan galeri | Menunjukkan lingkungan belajar | Album foto resmi | Lihat galeri |
| 12 | Prestasi | Bukti kualitas, jika ada data resmi | Prestasi terverifikasi | Lihat prestasi |
| 13 | FAQ | Menjawab keberatan calon orang tua | FAQ SPMB dan sekolah | Baca semua FAQ |
| 14 | Footer | Identitas, kontak, tautan penting, legal | Profil sekolah | Kontak, Peta, Sosial |

Section tidak harus semuanya ada. Jika data belum tersedia, section dihapus, bukan diisi konten palsu.

#### 4.4 Hero yang direkomendasikan

Komposisi:
- Latar foto kampus atau kegiatan siswa yang nyata, dengan overlay gelap yang cukup untuk kontras teks.
- Nama sekolah, akreditasi, dan lokasi di atas headline.
- Headline spesifik, misalnya "Sekolah yang menumbuhkan ilmu, adab, dan keberanian berkarya." Ganti dengan kalimat resmi sekolah.
- Satu CTA utama sesuai status SPMB, satu CTA sekunder "Kenali Sekolah".
- Kartu kecil status SPMB: "Dibuka sampai 30 Juni 2027" atau "Ditutup, buka 1 Mei 2027".
- Tautan teks "Sudah punya akun? Masuk Portal".

Yang dihindari:
- Mock dashboard, grafik palsu, atau screenshot aplikasi.
- Dua tombol besar dengan bobot sama.
- Teks kecil di atas foto yang ramai.

#### 4.5 Varian status

| Status | Badge | CTA utama | CTA sekunder |
|---|---|---|---|
| SPMB buka | "SPMB dibuka sampai {tanggal}" | Daftar SPMB | Cek Status |
| SPMB tutup | "SPMB dibuka {tanggal}" | Lihat Informasi SPMB | Portal Siswa |
| Maintenance | "Situs dalam pemeliharaan" | Hubungi Sekolah | Portal |
| Belum ada berita | Sembunyikan section berita | Profil Sekolah | Kontak |

#### 4.6 Aturan konten

- Gunakan foto asli sekolah. Jika belum ada, gunakan placeholder yang jelas dan jangan terbitkan.
- Jangan menampilkan jumlah siswa, kelulusan, atau prestasi tanpa data resmi.
- Jangan membuat testimoni atau nama alumni fiktif.
- Setiap berita dan agenda menampilkan tanggal, kategori, dan penulis atau unit yang menerbitkan.
- Nama siswa di foto publik harus mendapat izin orang tua.
- Teks harus spesifik. Hindari "seamless", "next generation", "platform canggih", dan sejenisnya.

#### 4.7 Mobile dan aksesibilitas

- Navigasi menjadi drawer dengan tombol 44 px.
- CTA SPMB melekat di bawah layar saat status buka, tetapi tidak menutupi konten.
- Tidak ada overflow horizontal.
- Teks body minimal 15-16 px di desktop dan 14-16 px di ponsel.
- Tombol minimal 44 px, fokus terlihat, dan bisa dioperasikan keyboard.
- Skip link menuju konten utama.
- Gambar punya alt yang menjelaskan konteks, bukan "gambar1.jpg".
- Hormati `prefers-reduced-motion`.

#### 4.8 SEO landing

- Title: `SMA Terpadu Al-Mu'min | Website Resmi Sekolah`
- Meta description: satu kalimat tentang sekolah, lokasi, program, dan SPMB.
- Canonical, Open Graph, Twitter Card.
- JSON-LD `School` dan `WebSite`.
- Sitemap dan robots.
- URL beranda hanya satu, tanpa variasi parameter.

#### 4.9 Kriteria penerimaan landing

- [ ] Identitas sekolah terlihat tanpa scroll.
- [ ] CTA SPMB berubah sesuai status periode.
- [ ] Semua tautan navigasi menuju halaman yang ada.
- [ ] Tidak ada mock, statistik, atau testimoni tanpa sumber.
- [ ] Berita dan agenda mengambil data dari database.
- [ ] Footer memuat alamat, telepon, email, jam layanan, dan tautan legal.
- [ ] LCP di bawah 2,5 detik pada simulasi 4G.
- [ ] Tidak ada overflow horizontal pada 360 px.
- [ ] Bisa dinavigasi penuh dengan keyboard.
- [ ] Metadata dan JSON-LD valid.

---

### 5. Modul informasi sekolah dan CMS

#### 5.1 Model konten

Gunakan model yang sederhana dan tahan lama:

| Entitas | Isi | Catatan |
|---|---|---|
| `pages` | Halaman statis berjenjang: profil, visi-misi, fasilitas, kebijakan privasi | Slug, judul, body, hero image, template, SEO |
| `posts` | Berita, pengumuman, agenda, prestasi, album galeri | Satu tabel dengan `type`; hindari banyak tabel serupa |
| `post_categories` | Kategori berita dan pengumuman | Slug dan nama |
| `media` | Semua gambar dan dokumen publik | Alt, caption, kredit, variasi ukuran |
| `staff` | Guru dan tenaga kependidikan | Terhubung opsional ke `users` atau `teachers` |
| `facilities` | Fasilitas sekolah | Foto, deskripsi, urutan |
| `extracurriculars` | Ekstrakurikuler | Jadwal, pembina, foto |
| `faqs` | FAQ umum, SPMB, CBT | Lingkup dan urutan |
| `contact_messages` | Pesan dari formulir kontak | Status, IP, user agent |

Untuk agenda, tambahkan `event_start`, `event_end`, dan `location` pada `posts`. Untuk prestasi, tambahkan `achievement_level`, `achievement_year`, dan `achievement_recipient`. Jika kolomnya terlalu banyak, baru pecah menjadi tabel khusus. Jangan membuat satu tabel per jenis konten sejak awal.

#### 5.2 Template halaman

- **Profil**: hero kecil, sidebar subnavigasi, breadcrumb, body, tautan terkait.
- **Berita**: indeks dengan kategori dan pencarian, detail dengan cover, tanggal, penulis, share, berita terkait.
- **Agenda**: daftar berdasarkan bulan, detail dengan lokasi dan waktu.
- **Galeri**: album, grid foto, lightbox yang bisa ditutup dengan Escape.
- **Kontak**: alamat, peta, telepon, WhatsApp, email, jam layanan, formulir dengan status sukses/gagal.
- **Pencarian**: hasil lintas halaman, berita, agenda, dan FAQ.
- **FAQ**: akordeon yang bisa dioperasikan keyboard.

#### 5.3 Admin CMS

Menu baru: **Konten Situs**.

| Submenu | Fungsi |
|---|---|
| Ringkasan | Draf, jadwal terbit, pesan kontak baru |
| Halaman | CRUD halaman statis dan urutan menu |
| Berita | CRUD berita, kategori, status, jadwal terbit |
| Pengumuman | CRUD pengumuman, prioritas, tanggal berakhir |
| Agenda | CRUD agenda, lokasi, waktu mulai dan selesai |
| Galeri | Album dan item foto |
| Media | Unggah, cari, ganti, alt, caption, kredit, hapus dengan cek pemakaian |
| FAQ | CRUD FAQ per lingkup |
| Kontak | Pesan masuk, tandai selesai, balas via email/WhatsApp |

Fitur editor:
- Judul, slug otomatis yang bisa diedit, ringkasan, body rich text.
- Cover image dengan alt wajib.
- Kategori, status draf/terbit, tanggal terbit, sorotan.
- SEO: meta title, meta description, OG image, canonical override.
- Pratinjau sebelum terbit.
- Simpan sebagai draf dan jadwalkan terbit.
- Riwayat perubahan sederhana pada fase berikutnya.

Alur penerbitan:
1. Editor membuat draf.
2. Admin atau pemilik konten meninjau.
3. Terbit, atau jadwalkan.
4. Audit log mencatat penerbit dan waktu.

#### 5.4 Kurasi beranda

Jangan membuat page builder bebas pada fase awal. Yang dibutuhkan:
- Pilih berita unggulan.
- Pilih agenda unggulan.
- Pilih album galeri unggulan.
- Ubah teks hero, sambutan, dan CTA.
- Aktifkan atau nonaktifkan section.
- Atur urutan section dari daftar tetap.

Pendekatan ini menjaga desain tetap rapi dan mencegah halaman berantakan.

#### 5.5 Tata kelola konten

- Satu penanggung jawab konten dan satu cadangan.
- Kalender konten bulanan: berita, agenda, pengumuman.
- Panduan foto: rasio 3:2 dan 4:5, resolusi minimal 1600 px, alt text, izin foto siswa.
- Panduan gaya bahasa: kalimat aktif, spesifik, tanpa jargon pemasaran.
- Kebijakan arsip: berita lama tetap ada, agenda lampau diberi label.
- Jangan menampilkan NISN, nomor telepon siswa, alamat rumah, atau dokumen pribadi di halaman publik.

#### 5.6 Migrasi konten

- Pindahkan teks PPDB yang sudah ada ke halaman SPMB.
- Isi profil sekolah dari data resmi, bukan asumsi.
- Buat halaman minimal: Sejarah, Visi-Misi, Sambutan, Struktur, Fasilitas, Ekstrakurikuler, Kontak, Kebijakan Privasi.
- Terbitkan 3 berita dan 3 agenda nyata sebelum peluncuran.
- Siapkan 10-20 foto resmi dengan alt dan kredit.

---

### 6. Modul SPMB

#### 6.1 Dari PPDB ke SPMB

SPMB bukan sekadar ganti nama. Perubahannya mencakup:
- Halaman informasi yang lengkap.
- Pendaftaran bertahap yang bisa disimpan.
- Akun atau token pelacakan status.
- Verifikasi dokumen per berkas.
- Seleksi dan pengumuman.
- Daftar ulang.
- Notifikasi dan laporan.

Tabel `ppdb_registrants` dapat dipertahankan agar data lama tidak hilang, lalu diperluas dengan kolom periode, pilihan program, skor, dan status daftar ulang. Nama modul di UI berubah menjadi SPMB. Jika ingin skema yang lebih bersih, buat view atau tabel baru `spmb_registrants` dan migrasikan data secara bertahap.

#### 6.2 Perjalanan pendaftar

```text
Mengenal sekolah
  -> Baca alur, syarat, program, biaya, jadwal
  -> Mulai pendaftaran
  -> Isi data siswa
  -> Isi data orang tua/wali
  -> Pilih program
  -> Unggah dokumen
  -> Tinjau dan setujui
  -> Terima nomor pendaftaran
  -> Pantau status
  -> Verifikasi berkas
  -> Tes/wawancara
  -> Pengumuman
  -> Daftar ulang
  -> Terdaftar sebagai siswa
```

#### 6.3 Halaman publik SPMB

| Halaman | Isi |
|---|---|
| `/spmb` | Status periode, ringkasan, CTA daftar, CTA cek status, timeline singkat |
| `/spmb/alur` | Langkah pendaftaran dengan estimasi waktu |
| `/spmb/syarat` | Dokumen dan persyaratan, ukuran file, format |
| `/spmb/program` | Program/jurusan, kuota, deskripsi |
| `/spmb/biaya` | Biaya pendaftaran dan biaya sekolah, jika ada |
| `/spmb/jadwal` | Tanggal buka, tutup, tes, pengumuman, daftar ulang |
| `/spmb/faq` | Pertanyaan nyata dari orang tua |
| `/spmb/daftar` | Formulir bertahap |
| `/spmb/status` | Pelacakan status |
| `/spmb/pengumuman` | Hasil seleksi dengan pencarian nomor pendaftaran |
| `/spmb/daftar-ulang` | Instruksi dan unggah bukti daftar ulang |

#### 6.4 Formulir pendaftaran

**Langkah 1: Identitas siswa**
- Nama lengkap, NISN, NIK (jika diperlukan), jenis kelamin, tempat dan tanggal lahir, agama, alamat, asal sekolah, nomor telepon siswa.
- Validasi format dan panjang.
- Simpan draf otomatis.

**Langkah 2: Orang tua atau wali**
- Nama, hubungan, pekerjaan, telepon, email, alamat.
- Minimal satu kontak yang bisa dihubungi.

**Langkah 3: Pilihan program**
- Pilihan 1 dan pilihan 2, jika sekolah mengizinkan.
- Tampilkan kuota dan status.
- Jangan menampilkan pilihan yang tidak tersedia.

**Langkah 4: Dokumen**
- Kartu Keluarga, akta kelahiran, ijazah/SKL, pas foto, rapor (jika diminta).
- Format JPG, PNG, WEBP, PDF.
- Batas ukuran 5 MB per berkas, dengan kompresi gambar.
- Pratinjau dan opsi ganti sebelum kirim.
- Wajib centang persetujuan pemrosesan data.

**Langkah 5: Tinjau dan kirim**
- Ringkasan semua data.
- Tombol kembali untuk mengedit.
- Setelah kirim: nomor pendaftaran, kartu PDF, instruksi cek status, tautan WhatsApp/email.

Fitur wajib:
- Simpan draf dan lanjutkan dengan token.
- Validasi inline, bukan hanya setelah submit.
- Pesan error yang menjelaskan cara memperbaiki.
- Indikator kemajuan.
- Dukungan unggah dari kamera ponsel.
- Idempoten: klik ganda tidak membuat dua pendaftaran.

#### 6.5 Pelacakan status

Jangan hanya memakai nomor pendaftaran + tanggal lahir. Kombinasi itu mudah ditebak dan membocorkan data pribadi.

Rekomendasi:
1. Nomor pendaftaran + tanggal lahir.
2. Ditambah kode akses sekali pakai yang dikirim ke WhatsApp atau email orang tua.
3. Rate limit per IP dan per nomor.
4. Data yang ditampilkan disamarkan: nama lengkap disingkat, NISN disamarkan.
5. Timeline status: terkirim, diverifikasi, tes, pengumuman, diterima/ditolak, daftar ulang.
6. Catatan verifikasi per dokumen.
7. Unduh kartu pendaftaran dan surat keputusan.

#### 6.6 Seleksi dan pengumuman

- Kriteria seleksi dapat dikonfigurasi: tes, wawancara, rapor, prestasi, zonasi, atau bobot khusus.
- Skor disimpan per komponen, bukan hanya skor akhir.
- Perangkingan per program dan kuota.
- Pengumuman hanya menampilkan nomor pendaftaran dan status, bukan daftar nama lengkap dengan data pribadi.
- Surat keputusan PDF per pendaftar.
- Notifikasi WhatsApp/email dengan template yang disetujui.
- Auditor dapat melihat siapa mengubah skor dan kapan.

#### 6.7 Admin SPMB

| Halaman | Fungsi |
|---|---|
| Dashboard | Funnel pendaftaran, berkas belum lengkap, antrean verifikasi, pendaftar hari ini, konversi |
| Periode | Tahun ajaran, tanggal buka/tutup, pengumuman, kuota per program, biaya |
| Pendaftar | Cari, filter status/program, ekspor, aksi massal |
| Verifikasi | Setiap dokumen disetujui/ditolak dengan catatan, penampil dokumen |
| Seleksi | Input skor, perangkingan, kuota, keputusan |
| Pengumuman | Pratinjau, terbitkan, kirim notifikasi, unduh surat |
| Daftar ulang | Status, bukti, verifikasi, daftar siswa baru |
| Laporan | Funnel, per program, per asal sekolah, ekspor Excel/PDF |
| Pengaturan | Teks persyaratan, dokumen wajib, kontak, template pesan |

#### 6.8 Penambahan data

```text
spmb_periods
  id, academic_year, title, opens_at, closes_at, announcement_at,
  quota_total, fee, status, settings_json, created_by, timestamps

spmb_documents
  id, registrant_id, document_type, media_id, status,
  verified_by, verified_at, note, timestamps

spmb_status_history
  id, registrant_id, from_status, to_status, note,
  actor_id, created_at

ppdb_registrants (dipertahankan, ditambah)
  period_id, choice_1_major_id, choice_2_major_id,
  selection_score, announcement_status, reregistration_status,
  consent_at, consent_ip, updated_at
```

Jika daftar ulang memerlukan pembayaran, tambahkan `spmb_payments` dengan bukti transfer, status verifikasi, dan audit. Jangan menambahkan pembayaran jika sekolah belum siap mengelola rekonsiliasi.

#### 6.9 Keamanan dan privasi SPMB

- Rate limit pada pendaftaran, cek status, dan kirim OTP.
- Honeypot dan captcha (Turnstile atau setara) pada formulir publik.
- CSRF pada semua POST.
- Validasi server untuk semua field, termasuk panjang, format telepon, email, NISN, dan tanggal.
- Upload: allowlist MIME, batas ukuran, nama acak, simpan di luar `public/`, pindai malware jika tersedia.
- Dokumen hanya diakses admin berwenang, melalui route terautorisasi, dengan audit.
- Jangan menampilkan dokumen atau data pribadi di URL publik.
- Enkripsi field sensitif jika memungkinkan.
- Persetujuan pemrosesan data (UU PDP), kebijakan privasi, dan kebijakan retensi.
- Hapus dokumen pendaftar yang tidak lanjut sesuai kebijakan retensi.
- Akun siswa hasil penerimaan tidak boleh memakai tanggal lahir sebagai password. Gunakan undangan aktivasi, pengaturan password sendiri, dan paksa ganti pada login pertama.

#### 6.10 Kriteria penerimaan SPMB

- [ ] Pendaftar bisa menyimpan draf dan melanjutkan.
- [ ] Submit ganda tidak membuat data ganda.
- [ ] Nomor pendaftaran unik dan aman dari race condition.
- [ ] Dokumen bisa diganti sebelum diverifikasi.
- [ ] Verifikasi per dokumen dengan catatan.
- [ ] Status tracking memakai OTP dan rate limit.
- [ ] Pengumuman tidak membocorkan data pribadi.
- [ ] Surat keputusan dan kartu pendaftaran bisa diunduh.
- [ ] Admin bisa mengekspor data sesuai filter.
- [ ] Semua aksi sensitif masuk audit log.

---

### 7. Modul CBT

#### 7.1 Prinsip

Mesin CBT tidak ditulis ulang. Yang berubah adalah cara sekolah memperkenalkannya dan cara pengguna masuk ke dalamnya.

#### 7.2 Halaman publik CBT

`/cbt` berfungsi sebagai halaman informasi, bukan halaman ujian:

- Apa itu CBT sekolah.
- Siapa yang mengikuti.
- Jadwal ujian publik (tanpa data pribadi).
- Perangkat dan browser yang didukung.
- Panduan PDF.
- FAQ: token, koneksi putus, waktu habis, hasil.
- CTA "Masuk Portal Siswa".
- Kontak bantuan.

Halaman ini membantu orang tua dan siswa baru memahami proses tanpa harus login.

#### 7.3 Integrasi portal

Dashboard siswa menampilkan:
- Ujian hari ini dan ujian berikutnya.
- Status pengerjaan dan sisa waktu.
- Pengumuman sekolah.
- Hasil ujian yang diizinkan.
- Profil dan bantuan.

Dashboard guru menampilkan:
- Ujian yang dikelola.
- Antrean koreksi esai.
- Monitoring yang sedang berjalan.

Dashboard admin menampilkan:
- Status ujian aktif.
- Antrean verifikasi SPMB.
- Draf konten.
- Kesehatan sistem.

#### 7.4 Peluang lanjutan

- **Tryout publik** untuk calon siswa, tanpa login, dengan bank soal terbatas dan rate limit. Ini bisa menjadi nilai tambah SPMB.
- **Kalender ujian** yang terhubung ke agenda sekolah.
- **Verifikasi hasil** dengan kode unik pada PDF, untuk mencegah pemalsuan.
- **Portal orang tua** untuk melihat hasil dan kehadiran pada fase berikutnya.

#### 7.5 Pagar pengaman

- Kunci jawaban tetap di server.
- Snapshot soal dan opsi tidak berubah.
- Timer tetap dari server.
- Autosave dan resume tetap berjalan.
- Uji beban sebelum ujian serentak.
- Jangan menambah fitur CBT baru saat migrasi website berlangsung.

---

### 8. Portal sekolah dan login

#### 8.1 Satu pintu masuk

Rekomendasi: satu halaman `/portal/login` untuk semua peran, lalu redirect berdasarkan role.

| Role | Tujuan setelah login |
|---|---|
| Siswa | `/portal/siswa` |
| Guru | `/portal/guru` |
| Admin, operator, editor | `/admin/dashboard` |

Alasan:
- Orang tua dan siswa tidak perlu menebak harus login di mana.
- Identitas sekolah konsisten.
- Satu tempat untuk lupa password, bantuan, dan maintenance.

Jika sekolah tetap ingin URL admin terpisah, pertahankan `/admin/login` sebagai pintu khusus dengan 2FA, tetapi gunakan desain dan komponen yang sama.

#### 8.2 Peran dan izin

Peran yang direkomendasikan:

| Role | Kewenangan |
|---|---|
| `super_admin` | Semua, termasuk pengguna, peran, dan pengaturan sensitif |
| `admin` | Operasional sekolah, konten, SPMB, CBT, laporan |
| `spmb_operator` | Pendaftar, verifikasi, seleksi, pengumuman SPMB |
| `content_editor` | Halaman, berita, agenda, galeri, media |
| `teacher` | Soal, ujian, nilai, monitoring sesuai penugasan |
| `student` | Ujian dan hasil sendiri |
| `parent` (nanti) | Hasil, kehadiran, pembayaran anak |

Otorisasi tetap di server. Menu hanya menyembunyikan, bukan melindungi. Buat peta kemampuan (`can('spmb.verify')`) agar pengecekan tidak tersebar sebagai string role di banyak route.

#### 8.3 Perbaikan autentikasi

- Lupa password dengan OTP email atau WhatsApp.
- Aktivasi akun dengan tautan sekali pakai.
- Paksa ganti password pada login pertama.
- 2FA untuk admin dan operator SPMB.
- Riwayat login dan perangkat terakhir.
- Rate limit per IP dan per akun.
- Pesan gagal generik.
- Sesi kedaluwarsa dengan jelas.
- Hapus password default tanggal lahir.
- Audit untuk reset password dan perubahan peran.

#### 8.4 Halaman login

- Identitas sekolah, logo, dan nama portal.
- Field username/NISN/NIP dan password.
- Tampilkan/sembunyikan password.
- Tautan lupa password dan bantuan WhatsApp.
- Status maintenance.
- Fokus yang jelas dan label aksesibel.
- Tidak ada dropdown role sebagai sumber otorisasi.

#### 8.5 Kriteria penerimaan portal

- [ ] Semua peran bisa login dari satu halaman.
- [ ] Redirect sesuai role.
- [ ] Lupa password berfungsi dan rate-limited.
- [ ] Admin wajib 2FA.
- [ ] Akun baru tidak memakai password tanggal lahir.
- [ ] Tidak ada akses lintas peran.
- [ ] Menu dan halaman konsisten dengan kemampuan pengguna.

---

### 9. Arsitektur teknis

#### 9.1 Lapisan aplikasi

```text
Website publik
  Beranda, profil, berita, agenda, galeri, SPMB info, CBT info, kontak
        |
        v
Portal dan autentikasi
  Login, lupa password, dashboard per peran
        |
        v
Modul terautentikasi
  CBT, SPMB, CMS konten, data master, laporan
        |
        v
Repository dan service
  PDO, transaksi, validasi, audit, notifikasi
        |
        v
MySQL/MariaDB, storage, WhatsApp/email
```

#### 9.2 Refactor tampilan

Saat ini setiap halaman publik menulis ulang `<!doctype>`, CSS, nav, dan footer. Ini harus dihentikan.

Rekomendasi:
- Tambahkan `App\Core\View` dengan dukungan layout, section, dan partial.
- Buat `app/Views/layouts/public.php`, `layouts/portal.php`, dan pertahankan `layouts/admin.php`.
- Buat partial: `partials/public/head.php`, `header.php`, `footer.php`, `breadcrumbs.php`, `post-card.php`, `share.php`.
- Pindahkan CSS inline ke `public/assets/css/site.css` dengan design token.
- Pindahkan JS publik ke `public/assets/js/site.js`.
- Gunakan cache busting berbasis `filemtime`.
- Jangan mencampur Tailwind CDN dan CSS manual. Pilih satu: CSS token sederhana, atau build Tailwind yang dikompilasi. Untuk tim kecil, CSS token lebih mudah dirawat.

#### 9.3 Routing dan controller

Gunakan route group yang sudah didukung router:

```php
$router->group(['prefix' => '/spmb'], function ($r) {
    $r->get('/', [SpmbController::class, 'index']);
    $r->get('/daftar', [SpmbController::class, 'showRegister']);
    $r->post('/daftar', [SpmbController::class, 'register']);
    $r->get('/status', [SpmbController::class, 'showStatus']);
    $r->post('/status', [SpmbController::class, 'checkStatus']);
});
```

Controller yang direkomendasikan:
- `Public\HomeController`
- `Public\PageController`
- `Public\PostController`
- `Public\GalleryController`
- `Public\ContactController`
- `Public\SpmbController`
- `Public\CbtController`
- `Public\SearchController`
- `Portal\AuthController`
- `Portal\DashboardController`
- `Admin\Content\PageController`, `PostController`, `MediaController`, `FaqController`
- `Admin\Spmb\PeriodController`, `RegistrantController`, `VerificationController`, `SelectionController`, `AnnouncementController`

Repository dan service:
- `PageRepository`, `PostRepository`, `MediaRepository`, `SchoolProfileRepository`, `SpmbRepository`
- `SeoService`, `SitemapService`, `MediaPipeline`, `SlugService`, `NotificationService`, `SpmbService`, `CaptchaService`, `View`

#### 9.4 Skema data tambahan

```text
school_profile
  id, name, short_name, npsn, accreditation, motto,
  address, village, district, city, province, postal_code,
  phone, whatsapp, email, website, maps_url, latitude, longitude,
  founded_year, principal_name, principal_media_id,
  vision, mission, social_json, logo_media_id, favicon_media_id,
  og_media_id, updated_at

pages
  id, parent_id, slug, title, subtitle, body, hero_media_id,
  template, status, published_at, sort_order,
  meta_title, meta_description, og_media_id,
  created_by, updated_by, timestamps

posts
  id, type, category_id, slug, title, excerpt, body, cover_media_id,
  status, published_at, event_start, event_end, location,
  is_featured, author_id, meta_title, meta_description, og_media_id,
  created_by, updated_by, timestamps

post_categories
  id, slug, name, description, sort_order

media
  id, path, filename, mime, width, height, bytes, alt, caption, credit,
  folder, created_by, created_at

staff
  id, user_id, name, position, photo_media_id, bio, email,
  sort_order, is_public

facilities
  id, name, description, photo_media_id, sort_order

extracurriculars
  id, name, description, photo_media_id, schedule, coach, sort_order

faqs
  id, scope, question, answer, sort_order, is_active

contact_messages
  id, name, email, phone, subject, message, status,
  ip_address, user_agent, created_at

redirects
  id, from_path, to_path, status_code, created_at
```

Semua migrasi baru bersifat aditif. Jangan mengubah baseline yang sudah dirilis.

#### 9.5 Media pipeline

- Validasi MIME dan ekstensi.
- Batas ukuran 5 MB untuk gambar publik, 10 MB untuk PDF tertentu.
- Resize maksimal 2000 px sisi terpanjang.
- Buat varian 480, 768, 1200, dan 1600 px.
- Konversi ke WebP atau AVIF jika tersedia.
- Hapus EXIF yang tidak perlu.
- Simpan alt, caption, dan kredit.
- Cek pemakaian sebelum menghapus.
- Gambar publik di `public/uploads/media`, dokumen privat di `storage/uploads`.
- Pastikan direktori upload tidak mengeksekusi PHP.

#### 9.6 SEO

- `SeoService` menghasilkan title, description, canonical, Open Graph, Twitter Card, dan JSON-LD.
- JSON-LD: `School`, `WebSite`, `BreadcrumbList`, `NewsArticle`, `Event`, `FAQPage`.
- `sitemap.xml` dinamis, `robots.txt`, dan RSS berita.
- Redirect 301 dari `/ppdb` dan URL lama.
- Search Console dan Bing Webmaster.
- Analitik yang menghormati privasi, dengan banner persetujuan jika memakai cookie non-esensial.

#### 9.7 Performa

Target awal:
- LCP < 2,5 detik pada 4G.
- CLS < 0,1.
- INP < 200 ms.
- Halaman publik < 500 KB tanpa gambar hero.

Cara:
- OPcache.
- Cache halaman publik 5-15 menit, purge saat konten terbit.
- Kompresi Brotli/Gzip.
- HTTP cache untuk aset statis.
- Preload hero, lazy load gambar bawah.
- Font self-host dengan `font-display: swap`.
- Slider ringan tanpa library eksternal: satu gambar per slide, autoplay dapat dijeda, dan tetap terbaca saat JavaScript nonaktif.
- CDN opsional untuk aset.

#### 9.8 Notifikasi

- Gateway WhatsApp resmi dan email domain sekolah.
- Antrean sederhana di database, diproses cron.
- Template pesan untuk: pendaftaran diterima, berkas kurang, jadwal tes, pengumuman, daftar ulang.
- Retry dan log pengiriman.
- Hormati opt-out dan jangan kirim data sensitif lengkap lewat WhatsApp.

#### 9.9 Pengujian

- Unit test untuk validasi SPMB, slug, SEO, dan media.
- Integration test untuk route publik, CMS, dan izin.
- Playwright untuk alur SPMB, login, dan CMS.
- Axe untuk aksesibilitas.
- Lighthouse untuk performa.
- Uji beban CBT sebelum ujian serentak.
- Uji race condition nomor pendaftaran.
- Uji upload file berbahaya dan path traversal.
- Uji redirect lama.

#### 9.10 Deployment

- Staging terpisah dari produksi.
- Backup database dan storage terjadwal, plus uji restore.
- Migrasi dijalankan dengan prosedur rollback.
- Cron untuk antrean notifikasi, sitemap, dan pembersihan.
- Monitoring uptime, error log, dan kapasitas storage.
- Security header: CSP, HSTS, X-Content-Type-Options, Referrer-Policy, Permissions-Policy.
- Hapus `X-XSS-Protection` karena sudah usang.
- Dokumentasikan prosedur darurat dan kontak penanggung jawab.

---

### 10. Arah desain

#### 10.1 Tiga arah yang mungkin

| Arah | Karakter | Kekuatan | Risiko |
|---|---|---|---|
| **Kampus Hijau Editorial** (rekomendasi) | Hijau hutan, kertas hangat, foto nyata, tipografi sans modern untuk judul | Terasa seperti institusi pendidikan, hangat, tidak generik | Perlu foto dan konten berkualitas |
| **Modern Islamic** | Geometri halus, hijau tua dan emas, ornamen terkendali | Identitas keislaman kuat | Mudah menjadi dekoratif dan ramai |
| **Civic Clarity** | Kontras tinggi, grid tegas, utilitarian | Aksesibel dan cepat | Kurang emosional untuk calon orang tua |

Rekomendasi: **Kampus Hijau Editorial**, dengan sentuhan Modern Islamic pada detail kecil (garis, pola, atau aksen emas), bukan pada seluruh halaman.

#### 10.2 Dials

- **ENERGY 2**: ramah dan percaya diri, tidak berteriak.
- **RHYTHM 3**: section bervariasi, tidak semuanya kartu dan grid.
- **MOTION 1**: transisi halus, tanpa parallax atau animasi berlebihan.

#### 10.3 Palet

| Token | Nilai | Penggunaan |
|---|---|---|
| `--forest-950` | `#043A2A` | Latar tergelap, footer, panel gelap |
| `--forest-900` | `#07543C` | Warna utama, header, tombol utama |
| `--forest-800` | `#0A6749` | Hover, elemen brand |
| `--forest-700` | `#0E7A57` | Aksen hijau untuk label dan tautan |
| `--forest-100` | `#D9EDE4` | Latar lembut |
| `--paper` | `#F7F5EF` | Latar halaman (cream) |
| `--ink` | `#263746` | Teks utama (navy) |
| `--muted` | `#5B6B79` | Teks sekunder |
| `--accent` | `#D8B45E` | Aksen emas, highlight, border aktif |
| `--accent-soft` | `#F5E9C9` | Latar aksen lembut |
| `--accent-ink` | `#82600F` | Teks aksen di atas latar terang |
| `--danger` | `#B42318` | Error |
| `--success` | `#15803D` | Sukses |

Palet mengikuti berkas `visual/warna website sekolah.png`: hijau tua `#07543C` sebagai identitas utama, emas `#D8B45E` untuk penekanan, cream `#F7F5EF` sebagai latar halaman, dan navy `#263746` untuk teks serta elemen pendukung.

Aturan: maksimal dua sampai tiga warna inti plus satu aksen. Jangan memakai gradasi mint di seluruh halaman seperti sekarang.

#### 10.4 Tipografi

- Judul: sans modern yang tegas dan terbaca, yaitu Sora.
- Body dan UI: sans yang netral, yaitu Plus Jakarta Sans.
- Alasan: judul sans memberi kesan kontemporer tanpa kehilangan wibawa, sedangkan body sans menjaga keterbacaan form dan tabel.
- Self-host font, sediakan fallback sistem.
- Jangan memakai monospace besar atau label uppercase dengan tracking lebar sebagai dekorasi.

#### 10.5 Fotografi dan ilustrasi

- Gunakan foto asli kampus, siswa, guru, dan kegiatan.
- Tidak memakai foto stok yang berpura-pura sebagai sekolah.
- Tidak memakai ilustrasi 3D blob atau karakter generik.
- Rasio konsisten, alt text, dan kredit.
- Izin orang tua untuk foto siswa.
- Jika belum ada foto, gunakan placeholder yang jelas dan jangan terbitkan.

#### 10.6 Komponen

- Utility bar tipis.
- Header dengan logo, nama sekolah, navigasi, pencarian, portal.
- Section header dengan label kecil, judul, dan tautan.
- Kartu berita dengan gambar, kategori, tanggal, judul.
- Baris agenda dengan tanggal besar dan lokasi.
- Blok kutipan untuk sambutan kepala sekolah.
- Strip fakta resmi, hanya jika sumbernya jelas.
- Banner SPMB dengan status dan timeline.
- Footer lengkap dengan peta dan kontak.

#### 10.7 Aturan anti-slop khusus proyek ini

- Tidak ada mock dashboard atau skeleton sebagai visual produk.
- Tidak ada statistik tanpa sumber.
- Tidak ada testimoni atau nama fiktif.
- Tidak ada tautan navigasi tanpa halaman.
- Tidak ada tombol pil untuk semua elemen. Gunakan radius 8, 12, 18 secara hierarkis.
- Tidak ada ikon generik di setiap kartu. Ikon hanya jika membantu.
- Tidak ada animasi masuk untuk semua elemen.
- Tidak ada klaim keamanan atau prestasi tanpa bukti.
- Tidak ada halaman yang hanya berisi "Coming soon" tanpa penjelasan.

#### 10.8 Aksesibilitas

- Skip link.
- Fokus terlihat di semua elemen.
- Kontras minimal 4,5:1 untuk teks normal.
- Target sentuh 44 px.
- Label form eksplisit.
- Ringkasan error di atas form.
- Navigasi keyboard untuk menu, akordeon, dan lightbox.
- Teks alternatif untuk gambar.
- Hormati `prefers-reduced-motion`.
- Uji dengan pembaca layar pada halaman utama dan SPMB.

---

### 11. Roadmap dan prioritas

#### 11.1 Fase

| Fase | Durasi | Fokus | Keluaran | Syarat selesai |
|---|---:|---|---|---|
| 0. Fondasi | 1-2 minggu | Keputusan sekolah, audit konten, IA, arah desain, staging, layout publik, redirect | Fondasi teknis dan konten | Layout publik, route skeleton, design token, daftar konten |
| 1. Website publik | 3-4 minggu | Landing, profil, berita, pengumuman, agenda, galeri, kontak, CMS dasar | Website sekolah versi pertama | Semua halaman nyata, CMS berfungsi, SEO dasar |
| 2. SPMB | 4-6 minggu | Halaman SPMB, wizard, tracking, verifikasi, seleksi, pengumuman, daftar ulang | SPMB end-to-end | Pendaftaran uji coba selesai, verifikasi dan pengumuman berfungsi |
| 3. CBT dan portal | 2-3 minggu | Login terpadu, dashboard per peran, halaman CBT publik, hasil | Portal dan integrasi CBT | Semua peran login, hasil dan jadwal tampil |
| 4. Hardening | 2-3 minggu | Aksesibilitas, performa, SEO, keamanan, uji beban, backup, pelatihan | Siap produksi | Checklist peluncuran lulus |
| 5. Lanjutan | Berkelanjutan | Portal orang tua, pembayaran, perpustakaan, e-rapor, PWA, tryout publik | Layanan tambahan | Sesuai prioritas sekolah |

Total perkiraan: 12-18 minggu dengan satu pengembang penuh waktu, satu desainer/frontend paruh waktu, dan satu penanggung jawab konten. Fase 1 dan 2 bisa dipercepat jika konten dan keputusan SPMB sudah siap.

#### 11.2 Prioritas

**P0, wajib sebelum peluncuran:**
- Landing page sekolah.
- Profil, kontak, kebijakan privasi.
- CMS halaman, berita, pengumuman, agenda.
- SPMB informasi, pendaftaran, cek status, verifikasi.
- Login portal dan role.
- SEO dasar, redirect, keamanan formulir.

**P1, setelah peluncuran awal:**
- Galeri, prestasi, FAQ.
- Pengumuman seleksi dan daftar ulang.
- Notifikasi WhatsApp/email.
- 2FA admin.
- Analytics dan Search Console.

**P2, lanjutan:**
- Portal orang tua.
- Pembayaran.
- Tryout publik.
- Perpustakaan, e-rapor, absensi.
- Multi-bahasa.

#### 11.3 Sepuluh langkah pertama

1. Bekukan perubahan besar pada mesin CBT dan siapkan staging.
2. Kumpulkan keputusan sekolah pada bagian 2.4.
3. Audit dan kumpulkan konten serta foto asli.
4. Tambahkan `school_profile`, `pages`, `posts`, `media`, dan `redirects` lewat migrasi baru.
5. Bangun layout publik dan design token.
6. Ganti landing page dengan beranda sekolah.
7. Bangun CMS konten dan media library.
8. Ubah PPDB menjadi SPMB, termasuk redirect dan penamaan.
9. Tambahkan wizard, tracking, dan verifikasi SPMB.
10. Satukan login dan portal, lalu hardening.

#### 11.4 Tim minimum

| Peran | Tanggung jawab |
|---|---|
| Pengembang backend/fullstack | Arsitektur, migrasi, SPMB, CBT, keamanan |
| Desainer/frontend | Design system, landing, halaman publik, aksesibilitas |
| Penanggung jawab konten | Teks, foto, berita, agenda, persetujuan |
| Operator SPMB | Alur pendaftaran, verifikasi, seleksi |
| QA | Uji alur, perangkat, aksesibilitas, keamanan |

#### 11.5 Risiko

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Konten dan foto terlambat | Peluncuran tertunda | Tetapkan tenggat konten, mulai dari halaman inti |
| Scope melebar | Pekerjaan tidak selesai | Kunci P0, tunda P2 |
| Kebocoran data pendaftar | Risiko hukum dan reputasi | Akses berbasis peran, audit, enkripsi, retensi |
| Perubahan kebijakan SPMB | Alur harus berubah | Buat periode dan kriteria dapat dikonfigurasi |
| Beban CBT saat ujian | Ujian gagal | Uji beban, backup, prosedur darurat |
| Kehilangan SEO lama | Trafik turun | Redirect 301, sitemap, Search Console |
| WhatsApp gateway mahal | Notifikasi terbatas | Email sebagai fallback, antrean, template efisien |

#### 11.6 KPI

Tetapkan baseline sebelum peluncuran, lalu ukur:
- Jumlah kunjungan dan sumber trafik.
- Rasio mulai pendaftaran terhadap kunjungan SPMB.
- Rasio pendaftaran selesai terhadap yang dimulai.
- Waktu rata-rata verifikasi berkas.
- Jumlah konten yang terbit per bulan.
- LCP dan CLS halaman utama.
- Uptime website dan CBT.
- Jumlah tiket bantuan SPMB/CBT.

Jangan menampilkan angka target sebagai capaian. Tampilkan hanya data aktual yang terukur.

---

### 12. Checklist peluncuran

#### Konten
- [ ] Semua halaman inti berisi konten nyata, bukan placeholder.
- [ ] Alamat, telepon, email, dan jam layanan sudah diverifikasi.
- [ ] Nama sekolah, NPSN, akreditasi, dan logo resmi benar.
- [ ] Foto memiliki izin dan alt text.
- [ ] Tidak ada statistik atau testimoni tanpa sumber.
- [ ] Kebijakan privasi dan persetujuan data tersedia.

#### Fungsional
- [ ] Semua menu menuju halaman yang ada.
- [ ] Formulir kontak mengirim dan menampilkan status.
- [ ] Pendaftaran SPMB bisa disimpan, dilanjutkan, dan dikirim.
- [ ] Cek status memakai OTP dan rate limit.
- [ ] Verifikasi dokumen dan pengumuman berfungsi.
- [ ] Login semua peran dan redirect benar.
- [ ] Lupa password berfungsi.
- [ ] Redirect `/ppdb` berjalan.

#### Keamanan
- [ ] Rate limit dan captcha pada formulir publik.
- [ ] CSRF pada semua POST.
- [ ] 2FA admin.
- [ ] Dokumen privat tidak dapat diakses langsung.
- [ ] Audit log aktif untuk aksi sensitif.
- [ ] Backup dan uji restore.
- [ ] Security header dan HTTPS.

#### SEO dan performa
- [ ] Title dan meta description unik per halaman.
- [ ] Canonical, Open Graph, dan JSON-LD valid.
- [ ] Sitemap dan robots benar.
- [ ] Redirect 301 dari URL lama.
- [ ] Search Console terpasang.
- [ ] Lighthouse dan uji 4G lulus target.
- [ ] Gambar responsif dan terkompresi.

#### Aksesibilitas
- [ ] Navigasi keyboard.
- [ ] Fokus terlihat.
- [ ] Kontras lulus.
- [ ] Label form dan pesan error jelas.
- [ ] Uji pembaca layar pada beranda dan SPMB.
- [ ] Tidak ada overflow horizontal.

#### Operasional
- [ ] Monitoring uptime dan error.
- [ ] Cron notifikasi dan sitemap.
- [ ] Prosedur rollback.
- [ ] Pelatihan admin dan operator.
- [ ] Kontak darurat dan jadwal dukungan.

---

### 13. Status implementasi Fase 0 dan Fase 1

Yang sudah tersedia di repositori:

- Layout publik bersama, design system `public/assets/css/site.css`, dan interaksi `public/assets/js/site.js`.
- Beranda, profil, informasi, berita, pengumuman, agenda, prestasi, galeri, tanya jawab, kontak, SPMB, CBT, portal, pencarian, kebijakan privasi, sitemap, dan robots.
- CMS di `/admin/konten` untuk halaman, konten, kategori, media, pesan kontak, profil sekolah, dan tanya jawab.
- Migrasi aditif `2026_11_15_000020_school_website_content.sql` dan seeder `content:seed`.
- Redirect 301 dari `/ppdb` ke `/spmb` melalui tabel `redirects`.
- Penyeragaman tampilan alur pendaftaran: `app/Views/ppdb/_shell.php` dan `public/assets/css/ppdb.css` dipakai oleh formulir pendaftaran, cek status, dan konfirmasi, sehingga `/spmb/daftar` dan `/spmb/status` tidak lagi membuka halaman bergaya lama.
- Validasi formulir SPMB tampil di halaman yang sama: pesan kesalahan per kolom, ringkasan kesalahan, dan isian sebelumnya dipertahankan, sehingga pengguna tidak kehilangan data saat ada berkas wajib yang belum lengkap.
- Tampilan `ppdb/info.php` lama yang tidak memiliki rute dihapus agar tidak tersisa halaman mati.
- Halaman masuk siswa (`/login`) dan administrator (`/admin/login`) memakai `app/Views/auth/_shell.php` dan `public/assets/css/auth.css`: identitas sekolah, panel informasi per peran, tautan ke situs, serta tombol tampilkan password. Kegagalan masuk (kredensial salah, kolom kosong, rate limit, maintenance) kembali ke formulir dengan pesan inline dan username/NISN yang dipertahankan, bukan halaman error mentah.
- Halaman error HTTP 401, 403, 404, 419, 423, 429, dan 500 memakai `app/Views/errors/http.php` dan `public/assets/css/error.css`, lengkap dengan identitas sekolah, navigasi, pencarian, dan tautan cepat. Label lama `smatalmuminofficial` pada halaman error dihapus.
- Formulir kontak memakai validasi inline yang sama dengan SPMB: ringkasan kesalahan, status per kolom, dan isian sebelumnya dipertahankan. Gaya validasi dipindahkan ke `site.css` agar dipakai bersama.
- Sorotan beranda memakai slider gambar tanpa library: foto galeri berstatus terbit (`type='gallery'`, `cover_path`) menjadi slide utama, dan ilustrasi bermerek dipakai selama galeri belum berisi foto. Navigasi memakai tombol sebelumnya/berikutnya, titik slide, dan tombol panah saat fokus; autoplay berhenti saat kursor atau fokus berada di slider, saat tab tidak aktif, dan saat pengguna memilih kurangi gerak. Tanpa JavaScript, slide pertama tetap tampil dan kontrol disembunyikan.

Perbaikan antarmuka terakhir:

- Satu pintu masuk portal saja di header; tautan ganda pada utility bar dihapus.
- Tautan login guru dan admin pada halaman portal serta CBT diarahkan ke `/admin/login`.
- Tombol outline pada panel status SPMB diberi kontras yang benar.
- Kartu akses cepat dipisah menjadi kartu berjarak, dan grid program memakai `auto-fit` agar tidak menyisakan kolom kosong.
- Gaya inline pada halaman publik dipindahkan ke `site.css`; kontak beranda memakai kartu kontak resmi yang menampilkan data dari profil sekolah.
- Navigasi aktif memakai `aria-current="page"` dan tombol sekunder SPMB saat periode tutup mengarah ke pengumuman, bukan mengulang aksi portal.
- Status SPMB pada utility bar dihapus agar tidak berulang dengan hero dan banner SPMB. Utility bar kini hanya memuat kontak sekolah dan tidak ditampilkan bila ketiga datanya kosong.
- Ringkasan SPMB di bawah hero dipadatkan: periode dan satu aksi cek status, tanpa tombol daftar dan kolom layanan yang mengulang tombol hero.
- Jarak antarbagian dirapatkan: padding section dari 54-92px menjadi 38-64px, padding hero dan banner SPMB dikurangi, kartu akses cepat dan kepala section dibuat lebih pendek. Tampilan tetap lapang, tetapi tidak menyisakan ruang kosong berlebihan di antara bagian.
- Bar kontak paling atas (telepon, email, WhatsApp) di atas menu navigasi dihapus penuh. Kontak tetap tersedia di halaman Kontak dan footer.
- Halaman masuk portal dibuat pas satu layar. Jarak vertikal, tinggi kartu, dan ukuran judul menyesuaikan tinggi layar, dan pada layar sangat pendek teks pengantar yang tidak wajib disembunyikan agar formulir tetap terlihat tanpa menggulir.
- Ukuran dasar tipografi situs diperkecil ke 93,75% agar seluruh tampilan lebih ringkas di semua perangkat tanpa mengorbankan keterbacaan.
- Pada versi mobile, halaman masuk hanya menampilkan identitas sekolah, judul, formulir, dan tautan portal lain. Teks pengantar, petunjuk tambahan, catatan kaki, dan tautan sekunder disembunyikan agar tata letak seimbang dan padat.
- Kartu akses cepat beranda kini memakai gambar latar berbeda untuk setiap menu (SPMB, CBT, Berita, Kontak) dengan lapisan hijau gelap agar teks tetap terbaca. Ilustrasi bermerek dipakai karena belum ada foto kegiatan resmi; foto galeri dapat menggantikannya setelah diterbitkan.
- Tipografi judul diganti dari Source Serif 4 ke Sora agar tidak terasa klasik. Body dan antarmuka tetap memakai Plus Jakarta Sans, sehingga halaman terasa lebih kontemporer tanpa mengorbankan keterbacaan.
- Kata terakhir pada judul hero dijaga utuh (tanpa pemotongan di tanda hubung), sehingga "SMA Terpadu Al-Mu'min" tetap terbaca rapi di layar sempit.

Yang sengaja belum dikerjakan pada fase ini:

- Wizard SPMB end-to-end dan penyatuan akun portal.
- Penjadwalan publikasi dan riwayat versi konten.
- Konten resmi sekolah. Halaman profil dan pengumuman awal dibuat sebagai draf agar pengelola mengisi data yang terverifikasi.

---

### 14. Penutup

Rekonstruksi ini bukan proyek mengganti semuanya. Mesin CBT, data master, dan laporan adalah aset yang harus dijaga. Yang perlu dibangun adalah **lapisan sekolah** di atasnya: identitas, konten, layanan SPMB, portal, dan tata kelola.

Jika harus memilih tiga hal yang paling menentukan keberhasilan, pilih ini:

1. **Konten nyata dan penanggung jawab konten.**
2. **Landing page yang menjawab kebutuhan orang tua, bukan menjual CBT.**
3. **SPMB yang bisa diselesaikan pendaftar tanpa datang ke sekolah.**

Sisanya adalah pekerjaan teknik yang bisa direncanakan dan diuji.

---

## Bagian 2 — Progres perbaikan anti-slop

## Progres Perbaikan Antislop â€” Menu Jadwal Ujian & Monitoring

Terakhir diperbarui: 2026-11-13
Sumber temuan: `anti-slop/audit-001-2026-11-12.md`, `anti-slop/audit-002-2026-11-13.md`
Status: Audit 001 **selesai**, Tahap 3 (modal edit) **selesai**, Audit 002 **selesai diperbaiki**.

### Tahap 4 â€” Perbaikan menu Monitoring (13 Nov 2026, selesai)

| # | Aturan | Status | Perubahan |
|---|--------|--------|-----------|
| 1 | R-36 | âœ… (perilaku diubah sesuai permintaan) | Reset sesi kini **ala ANBK/TKA**: `MonitoringService::resetSession` mengaktifkan kembali sesi (status kembali `in_progress`, `ends_at` = sekarang + durasi ujian, dibatasi `closes_at`), jawaban terakhir dipertahankan, siswa melanjutkan pengerjaan. Sesi `submitted` ditolak (409). `resetAll` selaras: sesi terhenti (expired/cancelled) diaktifkan ulang; sesi selesai & ujian lewat jendela waktu tidak disentuh. Copy modal + flash + label ("Ya, Reset Semua", bukan "Unlock") diselaraskan dengan perilaku nyata. |
| 2 | R-03 | âœ… | `.icon-link` 28px + `::after` inset -8px (area sentuh 44px); `.row-actions` gap 2â†’16px agar hit area tidak tumpang tindih. |
| 3 | R-25 | âœ… | `.badge-warning`/`.tag-amber` teks `#b06005` â†’ `#9a5204` (4.24:1 â†’ ~5.3:1). |
| 4 | R-02 | âœ… | Placeholder em dash `â€”` diganti `-` di 10 tempat (index + show). |
| 5 | R-26 | âœ… | "N Peringatan" jadi `<button class="badge badge-warning badge-as-action">` (bukan `<a href="javascript:void(0)">`). |
| 6 | R-27 | âœ… | Helper `setModalBusy`: tombol submit modal aksi dinonaktifkan + teks "Memproses..." saat fetch, dikembalikan saat gagal (proteksi klik ganda). |
| 7 | R-05 | âœ… | `MonitoringController::index` kini paginate 20 siswa/halaman (COUNT + LIMIT/OFFSET) + footer pagination di view. |
| 8 | C-1 | âœ… | Inline style dipindah ke kelas CSS: `.monitoring-search`, `.monitoring-stats`, `.monitoring-filter-grid` (responsif), `.modal-context`, `.integrity-*` (termasuk builder baris di JS kini pakai kelas), dot status memakai `.status-dot status-online`, inline padding empty-state dihapus. Lebar kolom th dibiarkan sebagai parameter tata letak tabel. |

Test disesuaikan: `testResetsSessionSafelyAllowingFreshAttempt` diganti `testResetsSessionReactivatesAndKeepsAnswers` (sesi tidak dihapus, jawaban terakhir dipertahankan, waktu dihitung ulang) + test baru `testResetSessionRejectsSubmittedSession`.

Verifikasi: `php -l` 5 file lolos; `php vendor/bin/phpunit` **111 tests, 543 assertions, OK**.

Catatan desain: setelah reset, siswa melanjutkan dengan durasi penuh yang dihitung ulang (dibatasi jendela waktu ujian) karena aplikasi tidak menyimpan sisa durasi per sesi. Jika ingin sisa waktu asli dipertahankan, diperlukan skema pencatatan durasi terpakai â€” tindak lanjut opsional.

### Tahap 5 â€” Sisa waktu asli dipertahankan saat reset (13 Nov 2026, selesai)

Tindak lanjut opsional dari Tahap 4, sesuai konfirmasi pengguna (semantik ANBK murni):

- `MonitoringService::resetSession` dan `MonitoringController::resetAll`: `ends_at` asli **tidak diubah** bila masih di masa depan (sisa waktu asli terus berjalan); bila sudah lewat, sesi dibuka ulang dengan durasi ujian penuh (dibatasi `closes_at`) karena sisa 0 menit membuat sesi tak terpakai.
- Copy modal reset (per-peserta dan reset-all) menjelaskan kedua kasus tersebut.
- Test: `testResetsSessionReactivatesAndKeepsAnswers` diperkuat (sisa waktu â‰ˆ 60 menit asli dipertahankan, `> 3500s`) + test baru `testResetSessionGrantsFreshDurationWhenOriginalTimeExpired`.

Verifikasi: `php -l` 5 file lolos; `php vendor/bin/phpunit` **112 tests, 547 assertions, OK**.

### Tahap 6 â€” Peringkasan teks konfirmasi/informasi aksi (13 Nov 2026, selesai)

Permintaan: teks penjelasan pada setiap dialog/konfirmasi/flash dibuat singkat, tidak bertele-tele.

- Dialog Reset Semua Sesi: dari 3 kalimat menjadi 1 kalimat ringkas yang tetap memuat 3 fakta penting (jawaban tersimpan, sisa waktu asli / durasi penuh, sesi selesai tidak diubah).
- Modal reset per-peserta: peringatan dipangkas jadi 2 frasa ("Jawaban terakhir dipertahankan. Siswa melanjutkan dengan sisa waktu asli; bila sudah habis, durasi dihitung ulang.").
- Modal batalkan sesi: "Sesi dihentikan dan ditandai Dibatalkan."
- Flash & pesan API (Monitoring + ExamController) membuang "berhasil", kata ganda, dan penjelasan panjang: contoh "Jadwal 'X' dibuat sebagai draft. Token: ... Lanjutkan alokasi bank soal.", "Sesi dibatalkan.", "Token lama dicabut, token baru diterbitkan."
- Konfirmasi hapus jadwal: "Hapus jadwal ini? Ujian dengan riwayat peserta akan diarsipkan."
- Strip peringatan edit (halaman + modal): "N peserta aktif. Konfigurasi terkunci hingga semua sesi selesai."
- Disclaimer integritas ("Sinyal browser merupakan indikator aktivitas, bukan bukti mutlak kecurangan.") dipertahankan karena dituntut design.md Â§15.

Verifikasi: `php -l` 7 file lolos; `php vendor/bin/phpunit` **112 tests, 547 assertions, OK**.

### Tahap 7 â€” Peringkasan teks di seluruh aplikasi (13 Nov 2026, selesai)

Perluasan Tahap 6 ke semua menu (permintaan: "termasuk seluruh aplikasi ini, tidak hanya di menu monitoring").

**Controller**
- `QuestionController`: 9 flash dipangkas ("Butir soal ditambahkan.", "Perubahan soal disimpan.", "Status soal diperbarui.", "Soal dipakai di ujian; status diubah ke nonaktif.", "Soal dihapus permanen.", "N soal diaktifkan/dinonaktifkan.", "Hapus selesai: ...", "Salinan soal dibuat.") + pesan AI "Tulis naskah soal terlebih dahulu."
- `SettingsController`: "Pengaturan disimpan.", "Profil diperbarui."
- `QuestionImportService`: "Diimpor N butir soal."
- `MonitoringController`: "Kehadiran diperbarui."
- `ReportController`: "Nilai esai disimpan.", "Nilai dihitung ulang."
- `AdminController`: "Simpan token ini; tidak ditampilkan lagi."
- Pesan API CRUD 6 controller (Kelas, Jurusan, Siswa, Mapel, Guru, Pengguna): kata "berhasil" dihapus ("Kelas ditambahkan.", "Data siswa diperbarui.", dst.).
- 6 controller CRUD: 22 pesan `?success=...` redirect dipangkas (mis. "Status mata pelajaran berhasil diubah" â†’ "Status mapel diubah").

**View**
- Konfirmasi hapus mapel (folder): "Hapus mapel KODE? Mapel yang masih dipakai soal atau ujian tidak akan terhapus."
- Konfirmasi hapus soal: "Hapus soal ini? Dipakai di N ujian; akan diarsipkan (nonaktif)."
- Konfirmasi rotasi token: "Semua token aktif dicabut; peserta memakai token baru. Lanjutkan?"
- Konfirmasi commit impor (3 menu): "Simpan N data/siswa/guru valid?"
- Logout (admin + siswa): "Keluar dari akun ini?"
- Toast form soal: "SOURCE diterapkan."
- Heading token baru: "Token Baru Diterbitkan"; hasil ujian siswa: "Jawaban Terkirim".
- Grading manual: "Nilai disimpan. Skor sesi diperbarui otomatis." dan "Skor dihitung ulang. Skor saat ini: ..."

Konfirmasi pendek lain (hapus kelas/jurusan/siswa/mapel, ubah status) sudah ringkas dan dibiarkan. Disclaimer integritas tetap dipertahankan (design.md Â§15).

Verifikasi: `php -l` 28 file lolos; `php vendor/bin/phpunit` **112 tests, 547 assertions, OK**. Sisa kemunculan "berhasil" di `app/` tinggal 1 (komentar dokblock GreetingService).

### Tahap 8 â€” Sinkronisasi status `cancelled` ke sisi siswa (13 Nov 2026, selesai)

Tindak lanjut verifikasi integrasi menu Monitoring: sesi yang dibatalkan pengawas sebelumnya jatuh ke cabang else di sisi siswa (badge "Siap Dimulai" / tombol "Mulai Ujian" + 409 "Anda telah menyelesaikan ujian ini." yang menyesatkan).

- `app/Views/student/exams.php`: cabang baru untuk `cancelled` â€” badge merah "Sesi Dibatalkan" + aksi terkunci dengan tooltip "Hubungi pengawas untuk melanjutkan".
- `app/Views/student/dashboard.php`: cabang baru â€” badge "Sesi Dibatalkan" + catatan "Hubungi pengawas untuk melanjutkan."
- `app/Services/ExamService::startOrResume`: pesan 409 dibedakan per status â€” `cancelled` â†’ "Sesi Anda dibatalkan pengawas. Minta pengawas mereset sesi."; lainnya â†’ "Anda telah menyelesaikan ujian ini."

Verifikasi: `php -l` 3 file lolos; `php vendor/bin/phpunit` **112 tests, 547 assertions, OK**.

### Tahap 12 - Perbaikan menu Laporan (13 Nov 2026, selesai)

Audit 5 view laporan + ReportController, 6 temuan, semua diperbaiki:

| # | Tingkat | Perbaikan |
|---|---------|-----------|
| 1 | HIGH | `manual_grading.php`: butir esai tanpa jawaban terkirim (`answer_id = 0`) tidak lagi menampilkan form nilai yang selalu gagal ("Jawaban tidak ditemukan."); diganti keterangan "Tidak ada jawaban terkirim untuk butir ini, tidak dapat dinilai." |
| 2 | SEDANG | Picker laporan: kolom "PESERTA SELESAI" kini menghitung `submitted` + `expired` (selaras dengan tabel Hasil Ujian dan rekap). |
| 3 | SEDANG | CSV + PDF hasil ujian: kolom "Waktu Selesai" diformat `d M Y H:i`, bukan datetime mentah. |
| 4 | RENDAH | Em dash ke "-": skor kosong di rekap, placeholder distribusi opsi non-PG di analisis butir, kop PDF hasil ujian (" - Pencarian: ..."). En dash rentang "0,30 - 0,69" dipertahankan (tanda rentang, bukan pemisah). |
| 5 | RENDAH | Tombol "Kembali" di rekap nilai mengarah ke daftar Hasil Ujian (menu Laporan), bukan Jadwal Ujian. |
| 6 | CATATAN | Daftar ujian di picker laporan disaring ke `published` + `archived` (draft tak mungkin punya nilai). |

Yang sudah baik dan dibiarkan: filter auto-submit, guard role semua endpoint, sanitizer HTML pada koreksi esai, PDF rekap per kelas.

Verifikasi: `php -l` 5 file lolos; `php vendor/bin/phpunit` **117 tests, 558 assertions, OK**.

### Tahap 11 - Penguatan keamanan ujian: fullscreen, 1 perangkat, peringatan tab, kamera pengawas (13 Nov 2026, selesai)

Permintaan pengguna (implementasi langsung): paksa fullscreen, 1 siswa 1 perangkat, pindah tab/aplikasi dicatat dengan modal peringatan, kamera pengawasan gaya ANBK/TKA.

**1. Paksa fullscreen (modal peringatan):**
- Siswa yang membuka halaman ujian disambut modal terkunci `data-locked` (Escape/klik latar tidak menutupnya) dengan tombol "Masuk Fullscreen" - browser mensyaratkan gerakan klik, jadi fullscreen tidak bisa dipaksa diam-diam.
- Keluar fullscreen: event `fullscreen_exit` tercatat (sudah dihitung pengawas) + modal muncul lagi.
- Fallback "Lanjutkan Tanpa Fullscreen" hanya tampil bila browser tidak mendukung Fullscreen API.

**2. 1 siswa 1 perangkat (device binding):**
- `exam_sessions.device_hash` = SHA-256 user agent, diisi saat sesi dibuat.
- Saat resume (`startOrResume`): hash beda -> HTTP 409 "Sesi terikat perangkat lain. Minta pengawas mereset sesi untuk berpindah perangkat." Cek berjalan sebelum validasi token/soal.
- Semua jalur reset (resetSession, resetAll, resetSelected) melepas `device_hash` agar siswa boleh pindah perangkat.
- Catatan jujur: hash UA bukan identitas perangkat unik; dua browser berbeda di PC yang sama dianggap perangkat berbeda. Ini menyaring kasus umum (berbagi akun ke teman lewat HP/PC lain) tanpa fingerprint invasif.

**3. Peringatan modal saat pindah tab/aplikasi:**
- Tab kembali terlihat: modal terkunci `modalTabWarning` menampilkan jumlah peringatan vs batas `max_tab_warnings` (dari atribut `data-max-warnings`). Logikanya tetap: log + `warning_count` server-side (tidak ada perilaku baru yang menghukum).

**4. Kamera pengawasan (opsional per ujian):**
- Toggle "Kamera Pengawasan" di form ujian (`exams.proctor_camera`).
- Saat aktif: browser meminta izin kamera sekali; snapshot tiap 60 detik (canvas 320px, JPEG kualitas 0.5), dikirim `POST /api/sessions/{id}/proctor-shot` (CSRF, rate limit 1/20 detik, maks 2 MB, validasi `getimagesize` server-side).
- Izin ditolak = tidak ada snapshot dan tidak ada hukuman (kamera alat bantu pengawas, bukan syarat ujian).
- Snapshot tersimpan di `storage/proctor/{sessionId}/` di luar `public/` + tabel `proctor_shots`; direview pengawas lewat tombol kamera di baris peserta Monitoring (modal grid) - file dilayani stream `MonitoringController::cameraShot` dengan guard role admin/teacher + guard path traversal.
- Snapshot tidak dikirim saat offline (bukan antrean).

**Infrastruktur:**
- Migration `2026_11_13_000002_exam_proctor_security.sql` (ALTER exams + exam_sessions, CREATE proctor_shots) diterapkan ke DB dev + test; schema.sql dan migration awal diselaraskan.
- `sessionState` kini mengirim `max_tab_warnings` + `proctor_camera` ke view via atribut data.
- app.js: konsep `data-locked` pada backdrop modal (tidak bisa ditutup Escape/klik latar).

Verifikasi: `php -l` 13 file lolos (satu duplikat import di StudentExamController tertangkap lint dan diperbaiki); test baru: device binding (terikat + tolak perangkat lain 409, perangkat sama dilanjutkan) dan assertion melepas `device_hash` saat reset; `php vendor/bin/phpunit` **117 tests, 558 assertions, OK**.

Batasan yang perlu diketahui: tidak ada pengenalan wajah; kamera mengandalkan kejujuran framing (gaya ANBK); Escape tetap bisa keluar fullscreen di level browser (langsung memunculkan modal lagi).

### Tahap 10 â€” Penguatan anti-cheat + fitur "tahan koneksi putus" (13 Nov 2026, selesai)

**Anti-cheat yang sudah ada (inventaris):** token ujian sekali pakai dengan `FOR UPDATE` lock; waktu & status sesi otoritatif server (lazy expiry, tolak simpan/finish saat waktu habis); sinyal browser (tab disembunyikan, keluar fullscreen, kehilangan fokus) dengan rate limit 30 event/menit; `warning_count` + `flagged_for_review` saat ambang `max_tab_warnings` (tanpa auto-DQ, review manusia); kronologi `cheat_events` di modal Monitoring; IP + user agent sesi; validasi opsi jawaban milik sesi; audit log semua aksi pengawas.

**Penguatan anti-cheat:**
- Sinyal copy/paste/klik kanan kini terpasang di klien (`copy_attempt`, `paste_attempt`, `context_menu` didukung server sejak awal tetapi tidak pernah dipasang). Log saja, tidak memblokir.
- Endpoint `/api/sessions/{id}/state` kini sekaligus jadi heartbeat (`recordHeartbeat`) sehingga status "Online" pengawasan akurat.

**Fitur "tahan koneksi putus" (offline-resilient exam):**
- **Buffer localStorage** per sesi (`cbt_exam_{id}`): jawaban tertahan selamat dari reload/tab tertutup; saat halaman dibuka lagi, jawaban dipulihkan ke UI dan dikirim ulang otomatis.
- **Banner koneksi terputus** (amber): "Timer tetap berjalan; jawaban tersimpan di perangkat dan terkirim otomatis saat koneksi kembali."
- **Deteksi dua arah**: event `offline`/`online` browser + kegagalan fetch simpan; sinkronisasi 30 detik berhasil = koneksi pulih (banner hilang, flush dimulai).
- **Event integritas baru** `connection_lost` / `connection_restored` (durasi detik di details): masuk kronologi pengawas, **tidak dihitung peringatan** (putus koneksi bukan kecurangan). ENUM `cheat_events.event_type` diperluas: schema.sql, migration awal, migration baru `2026_11_13_000001_extend_cheat_events_connection.sql` (ALTER diterapkan ke DB dev + test).
- **Akhiri ujian saat offline**: konfirmasi finish otomatis mengulang saat koneksi kembali; auto-submit (waktu habis) retry tiap 5 detik sampai server dijangkau (tidak langsung lompat ke hasil).
- **Sebelum finish**, semua jawaban tertahan di-flush dulu; localStorage dibersihkan setelah finish sukses.
- **beforeunload warning** bila masih ada jawaban yang belum terkirim.
- Perbaikan kecil: em dash di placeholder menjodohkan diganti "-".

Ragu-ragu tetap butuh koneksi (endpoint toggle, tidak bisa diantre aman).

Verifikasi: `php -l` 4 file lolos; test baru `CheatEventServiceTest` (3 test: event koneksi tercatat tanpa menambah peringatan, sinyal fokus tetap dihitung, event tak dikenal ditolak); `php vendor/bin/phpunit` **115 tests, 552 assertions, OK**.

Kesimpulan verifikasi integrasi Monitoring: seluruh titik lintas-menu (routes, resume tanpa token, sisa waktu, hitungan kartu jadwal, data jawaban/integritas) konsisten; satu-satunya desinkron adalah status `cancelled` di sisi siswa, kini tertutup.

### Tahap 9 â€” Penyempurnaan UI halaman Monitoring Ujian (13 Nov 2026, selesai)

Permintaan pengguna (implementasi langsung):

- **Judul** "Monitoring Siswa" menjadi "Monitoring Ujian".
- **Filter dropdown** di kanan kotak pencarian: "Semua Mapel" dan "Semua Kelas" (`subject_id`, `class_id`), auto-submit via `data-auto-filter`; ikut dipertahankan di tautan pagination. SQL index + count mendapat dua filter tambahan.
- **Kolom NO urut diganti ceklis**: pilih per baris + pilih semua; bilah aksi massal muncul saat ada pilihan ("N dipilih" + tombol "Reset Terpilih") â†’ endpoint baru `POST /admin/monitoring/reset-selected` (`MonitoringController::resetSelected`), semantik reset ANBK yang sama dengan resetAll (sisa waktu asli / durasi penuh, hanya sesi expired/cancelled pada ujian published dengan `closes_at` belum lewat). Baris tanpa sesi atau sudah submit tidak bisa dicentang.
- **Sub teks siswa**: NISN + nama kelas berdampingan ("NISN â€¢ Kelas"); kolom KELAS dihapus.
- **Urutan & label kolom**: STATUS dulu, lalu PROGRES (answered/total soal + bar mini, data `answered_count` + subquery jumlah soal ujian); "UJIAN / TERAKHIR" menjadi "SISA WAKTU" (judul ujian + chip sisa waktu `MM:SS` saat sesi aktif; "Waktu habis" bila timer 0; "-" untuk sesi non-aktif; `remaining_seconds` dihitung via `TIMESTAMPDIFF` di SQL); "AKT. TERAKHIR" menjadi "PELANGGARAN" (jumlah `warning_count`, badge Aman bila 0). Kolom "SISWA" dinamai "NAMA SISWA" (ralat lanjutan).
- **AKSI jadi menu titik tiga** (`.menu-wrap`/`.menu-pop`, tutup saat klik di luar): Pantau Ujian (dipertahankan agar tidak ada fungsi hilang), Reset Login, Tambah Waktu, Kunci/Buka â€” label dinamis: "Kunci Sesi" (terminate, saat in_progress), "Buka Sesi" (reset, saat expired/cancelled); item dinonaktifkan bila tidak relevan. Modal Tambah Waktu / Kunci / Reset Login direplikasi di halaman ini (sebelumnya hanya di halaman live per ujian), lengkap proteksi klik ganda.

CSS baru: `.monitoring-filter-bar`, `.filter-select`, `.bulk-bar`, `.menu-wrap/.menu-pop/.menu-item` (responsif â‰¤720px).

Verifikasi: `php -l` 3 file lolos; `php vendor/bin/phpunit` **112 tests, 547 assertions, OK**.

---

### Tahap 3 â€” Modal edit jadwal ujian (13 Nov 2026, selesai)

Permintaan: tombol **Edit** di halaman Jadwal Ujian kini membuka modal dengan UI yang sama seperti modal "Buat Jadwal Ujian Baru".

| Perubahan | Detail |
|-----------|--------|
| `ExamRepository::paginate` | Tambah subquery `class_ids` (GROUP_CONCAT) + konversi ke array int agar checkbox kelas peserta tercentang. |
| `_form_fields.php` | Dukung `$fieldPrefix` (default `exam`) sehingga ID input unik per modal; tidak ada ID ganda saat beberapa modal dirender di satu halaman. |
| `_edit_modal.php` (baru) | Modal edit per kartu ujian: header green, `exam-modal-body`, footer Batal + "Simpan Perubahan", strip peringatan + field disabled saat ada peserta aktif (paritas dengan halaman edit). |
| `index.php` | Tombol Edit jadi `<button>` yang membuka `modalEditExam{id}` (masih ada `aria-label` per judul ujian); modal edit dirender sekali setelah grid kartu. |

Bug yang ikut terbenahi:

- **Bocor `$exam` ke modal create**: setelah loop, variabel `$exam` masih berisi ujian terakhir, sehingga partial form menganggap modal "Buat Jadwal Baru" sebagai mode edit dan bisa terisi nilai ujian terakhir. Kini `$exam` di-reset ke `null` sebelum modal create dirender.

Halaman `/admin/exams/{id}/edit` (akses langsung via URL) tetap berfungsi sebagai fallback.

Verifikasi: `php -l` 4 file lolos; `php vendor/bin/phpunit` **110 tests, 538 assertions, OK** (termasuk assertion baru `modalEditExam`).

---

### Tahap 1 â€” Temuan HIGH (selesai)

| # | Aturan | Status | Perubahan |
|---|--------|--------|-----------|
| 1 | R-02 | âœ… | `index.php`: em dash `&mdash;` diganti titik dua. |
| 2 | R-03 | âœ… | `app.css`: area sentuh 44px. Ikon aksi kartu 21â†’28px + `::after` inset -8px; tombol Edit/Hapus 26â†’36px + `::after` vertikal/horizontal; link pagination 32â†’44px. Alat ikon diubah dari grid 2 kolom jadi 1 baris fleksibel dengan gap 16px agar area sentuh tidak saling tumpang tindih. |
| 3 | R-25 | âœ… | `app.css`: teks header kartu dari putih transparan (84%/72%) jadi warna solid `#e3f2ea` / `#edf6f1` (â‰¥ 4.9:1 pada kasus terburuk); gradient kartu nonaktif digelapkan `#5a6472â†’#3d4653` agar teks putih lolos AA; ikon aksi beri latar `rgb(0 0 0 / 22%)` agar kontras ikon â‰¥ 3:1. |
| 4 | R-03 | âœ… | `app.css`: override mobile (â‰¤760px) dengan spesifisitas sama (`.exam-modal-body .grid-2/.grid-3/.grid-4` â†’ 1 kolom; checkbox grid â†’ 2 kolom / 1 kolom). Modal form jadwal kini stack di ponsel. |
| 5 | R-32 | âœ… | `app.css`: tambah gaya `.sr-only:focus-visible` global â€” tombol "Terapkan filter" muncul sebagai tombol brand saat menerima fokus keyboard. |

### Tahap 2 â€” Temuan LOW + catatan (selesai)

| # | Aturan | Status | Perubahan |
|---|--------|--------|-----------|
| 6 | R-05 | âœ… | `_form_fields.php`: hapus duplikasi section "Jadwal & Durasi" sekaligus 2 div tak tertutup (form-panel/form-section luar) yang sebelumnya menelan section berikutnya. Struktur div kini seimbang. |
| 7 | R-11 | âœ… | `app.css`: radius diselaraskan ke token â€” kartu `var(--radius-lg)`, pagination `var(--radius-md)`, token chip / tombol / ikon aksi / form-panel modal `var(--radius-sm)`. |
| 8 | C-1 | âœ… | `app.css`: deklarasi ganda `.exam-modal-body` dikonsolidasi (nilai efektif tetap: padding/margin 8px, section-head 5px, h2 13px). |
| N1 | (catatan) | âœ… | Hapus `$currentToken` tak terpakai di `_form_fields.php` (beserta baris `@var`-nya). |
| N2 | (catatan) | âœ… | Hapus `$isRecapped` + `$finishedCount` tak terpakai di `index.php`. |

### Perbaikan tambahan di luar daftar (ditemukan saat verifikasi)

Ketika menjalankan `ExamWebRoutesTest`, ada 3 assertion **stale yang sudah gagal sebelum perubahan antislop** (string tidak pernah ada di view):

- Ekspektasi `Penetapan Kelas Peserta Ujian` (2x) â†’ diselaraskan ke heading aktual `Kelas Peserta`.
- Ekspektasi `Jadwal & Manajemen Ujian` polos â†’ kini memakai `html_entity_decode($output)` karena di HTML teks tampil sebagai entitas `&amp;`.

### Verifikasi

- `php -l` pada 4 file view exam: **lolos semua**.
- `php vendor/bin/phpunit` (suite penuh): **110 tests, 537 assertions, OK**.

### Yang belum dikerjakan / tindak lanjut opsional

- [ ] Cek visual manual di browser (desktop + lebar 360px, 768px) untuk memastikan tampilan kartu & modal sesuai selera â€” verifikasi otomatis tidak menggantikan mata.
- [ ] Kelas `.is-recap-done` / `.is-recap-pending` di `app.css` tidak terpakai di view Jadwal Ujian; kemungkinan dipakai modul lain. Jika benar tidak terpakai di mana pun, bisa dibersihkan terpisah.

### Tahap 13 - Polish menu Laporan (7 item) + konversi ekspor ke .xlsx

Eksekusi 7 item polish hasil audit Tahap 12, ditambah permintaan user agar ekspor Excel terpisah per kolom dan header berwarna.

#### Konversi ekspor ke .xlsx (permintaan user)

| # | Perubahan |
|---|-----------|
| 1 | Ekspor Excel (Hasil Ujian + Rincian Jawaban) diganti dari CSV koma ke **.xlsx asli** via `phpoffice/phpspreadsheet` (sudah ada di vendor). Alasan: locale Excel Indonesia tidak memecah CSV koma menjadi kolom, dan CSV tidak bisa berwarna. |
| 2 | Helper `ReportController::sendXlsx()`: header berwarna hijau brand `#2D5C44` teks putih tebal rata tengah (tinggi baris 28), baris KUNCI tebal + latar abu muda, border tipis, lebar kolom otomatis (cap 45), freeze pane. |
| 3 | NIS dipaksa tipe teks (`DataType::TYPE_STRING`) agar nol depan tidak hilang; kolom nilai/skor tetap angka murni (pemisah titik) agar bisa dijumlahkan/diurutkan. |
| 4 | Matriks jawaban (gaya Quizizz): baris 1 = teks soal sebagai judul kolom, baris 2 = KUNCI, per siswa = huruf opsi + tanda benar/salah; freeze `E3` (4 kolom kiri + 2 baris atas). Hasil Ujian freeze `A2`. |

#### 7 item polish

| # | Item | Status | Perubahan |
|---|------|--------|-----------|
| 1 | Route mati `/admin/reports/exam/{examId}.pdf` + `AdminController::reportPdf` | Selesai | Route dan method dihapus; constructor `AdminController` dilonggarkan dari `ReportService` (DI refleksi otomatis menyesuaikan). Bonus: method mati `ReportController::indexResults` (picker Hasil Ujian tanpa route, tergantikan halaman langsung `/admin/reports/results`) ikut dihapus. |
| 2 | Pagination Hasil Ujian | Selesai | `results()` kini 25 baris/halaman via `resultPage()` (COUNT + last_page); ekspor Excel/PDF tetap tanpa batas (`$limit = null`). View `results.php` dapat blok pagination (menyimpan filter search/class/major) + nomor halaman. |
| 3 | Pagination picker laporan | Selesai | `renderExamPicker()` 20 ujian/halaman dengan COUNT; view `index.php` dapat blok pagination + nomor urut lanjut antar halaman. |
| 4 | Warna badge nilai | Selesai | Ambang: merah < 60, kuning < 75, hijau sisanya; tanpa nilai tetap netral `-`. |
| 5 | Label filter rekap | Selesai | "Semua Kelas Peserta" menjadi "Semua Kelas" (konsisten dengan menu lain). |
| 6 | Gambar soal di Excel Rincian Jawaban | Dibiarkan | Keputusan terdokumentasi: gambar tidak diekspor (hanya teks soal); kompleksitas gambar di .xlsx tidak sepadan. |
| 7 | Test otomatis ekspor | Selesai | 4 test baru di `ReportWebRoutesTest`: `testExportsResultsExcel` (sheet Hasil Ujian, header, fill `2D5C44`, freeze `A2`, NIS tipe teks), `testExportsAnswersMatrixExcel` (sheet Rincian Jawaban, KUNCI baris 2, jawaban esai baris 3, freeze `E3`), `testPickerExcludesDrafts`, `testResultsPagination` (seed 31 sesi, halaman 2 + empty state). Byte xlsx ditangkap via `ob_start()` (terbukti menangkap `php://output`), ditulis ke file temp, dibaca ulang via `IOFactory::load`. |

#### Verifikasi

- `php -l` pada controller + 3 view + test: **lolos semua**.
- `php vendor/bin/phpunit` (suite penuh): **121 tests, 575 assertions, OK**.

### Tahap 14 - Audit & polish menu Pengaturan

Audit SettingsController (pengaturan sistem + akun), Settings core, view settings.php + account.php, dan jejak pemakaiannya (layouts, login, landing).

#### Temuan & perbaikan

| # | Temuan | Status | Perubahan |
|---|--------|--------|-----------|
| 1 | Favicon fitur mati: `favicon_path` bisa diupload tapi tidak ada `<link rel="icon">` di halaman mana pun | Selesai | `<link rel="icon">` ditambahkan ke 5 halaman ber-head sendiri (layouts admin + siswa, admin-login, student-login, landing); fallback `public/assets/favicon.svg` baru bila kosong |
| 2 | Warna tema tidak diterapkan di halaman login & landing (hardcode hijau/slate) | Selesai | `Settings::palette()` disuntikkan ke student-login, admin-login, dan landing (logo, tombol, fokus input, hover, badge, latar body); tema kini konsisten dari halaman pertama |
| 3 | Em dash `—` di teks UI | Selesai | 43 kemunculan di 20 file diganti `-` (judul `<title>`, placeholder tabel, teks petunjuk import); komentar kode ikut rapi |
| 4 | File lama tidak dihapus saat ganti logo/foto/favicon | Selesai | Helper `deleteStoredImage()`: file lama dihapus saat upload pengganti berhasil (branding + avatar), dengan guard nama aman |
| 5 | Tahun ajaran tidak bisa dikosongkan | Selesai | Selalu disimpan; kosong berarti pakai default otomatis |
| 6 | Username tanpa validasi format | Selesai | Wajib `a-z0-9._-` 3-80 karakter (Pengaturan Akun) |
| 7 | Test tidak ada | Selesai | `SettingsWebRoutesTest` 7 test: simpan settings (+redirect), tahun ajaran kosong tersimpan, tolak warna hex salah, tolak WA salah, tolak/izinkan username, `Settings::palette()` menghasilkan hex valid & varian terang |
| - | View mati `auth/login.php` (GET /login merender student-login) | Selesai | Dihapus |
| - | Layout settings kurang padat (spasi dobel, kolom timpang) | Selesai | CSS: `.split-2` kartu margin dinonaktifkan (tak ada dobel spasi); kolom kiri 2 kartu + kolom kanan 2 kartu (Status Sistem pindah ke kanan); bar aksi Batal/Simpan jadi full-width di bawah |

#### Verifikasi

- `php -l` pada 8 file: **lolos semua**.
- Smoke test render 3 halaman publik: tema `#3B6EA5` & favicon tampil di semua; favicon custom ikut; nilai DB dipulihkan.
- `php vendor/bin/phpunit` (suite penuh): **128 tests, 603 assertions, OK**.

#### Tambahan Tahap 14 (revisi lanjutan)

- Tombol "Batal" dihapus di Pengaturan Sistem dan Pengaturan Akun; bar aksi kini hanya "Simpan Perubahan" (rata kanan).
- Blok "Pratinjau Komponen" (Tombol Utama/Sekunder palsu + badge) dihapus - hanya tampilan statis, redundan karena pemilihan warna sudah diterapkan langsung ke halaman via JS; CSS `.theme-preview` ikut dibersihkan.
- Layout dipadatkan ulang: kolom Pengaturan jadi 50/50 (kiri: Identitas & Branding; kanan: Kontak, Tema, Status Sistem), ritme field 13px, halaman Akun 50/50 + padat; cache CSS v=20261129.
- Insiden saat update versi CSS: perintah Set-Content multi-file menimpa kedua layout dengan konten gabungan; sepenuhnya dipulihkan (dipotong di batas asli, tanpa BOM, php -l lolos, suite tetap 128 tests, 603 assertions OK).

### Tahap 15 - Batch Fitur CBT (2026-11-14)

Minta pengguna: "semuanya terapkan kecuali nomor 1, 2 dan 9". Diterapkan 9 fitur; ditunda: (1) ranking,
(2) statistik penuh (max/min/median/distribusi), (9) audit log viewer.

#### Migrasi Skema

- File: `database/migrations/2026_11_14_000001_cbt_exam_features.sql`, diterapkan manual (idempoten, script
  sekali pakai) ke DB dev `cbt_ujiantadz_v2` dan DB test `cbt_ujiantadz_v2_test`, dicatat di `schema_migrations`:
  - `exams.max_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 1`
  - `exams.is_practice TINYINT(1) NOT NULL DEFAULT 0`
  - `questions.topic VARCHAR(120) NULL`
  - Tabel baru `teacher_subjects` (FK teachers/subjects ON DELETE CASCADE, UNIQUE(teacher_id, subject_id))
  - `ALTER TABLE exam_sessions DROP INDEX uq_exam_student` - unik (exam_id, student_id) memblok sesi
    remedial ke-2; diganti INDEX biasa. `database/schema.sql` ikut diperbarui.
- Catatan: `MigrationRunner` tidak punya pemanggil di aplikasi; migrasi tetap diterapkan manual (pola sebelumnya).

#### Fitur Diterapkan

| - | Fitur | Selesai | Ringkasan implementasi |
| - | ----- | ------- | ---------------------- |
| - | Batas percobaan (remedial) | Selesai | Form ujian: "Maks. Percobaan" (1-10). `ExamService::startOrResume`: sesi selesai (submitted/expired) = 1 percobaan; cancelled tidak dihitung (pengawas membatalkan, siswa boleh mulai lagi); habis -> 409 "Kesempatan ujian telah habis (N percobaan). Minta guru untuk remedial." Sisi siswa: chip "N/M percobaan" + tombol kerjakan lagi/mulai ulang saat sisa percobaan. |
| - | Mode latihan | Selesai | Checkbox "Mode Latihan" di form ujian. Nilai tercatat di sesi tetapi dikecualikan dari laporan (resultFilters + picker menambah `e.is_practice = 0`). Siswa: badge LATIHAN di daftar ujian & riwayat; hasil latihan tetap tampil meski `show_result = 0`. |
| - | Pemetaan mapel guru | Selesai | Tabel `teacher_subjects`; checkbox "Mapel yang Diampu" di modal Tambah/Edit Guru (sinkronisasi delete+insert, hanya id mapel aktif). Helper `App\Services\TeacherScope`: `subjectIds` (null=admin), `examWhere` (fragment SQL), `assertExamAccess` (403 "Anda tidak mengampu mapel ujian ini."). Dikawal di: daftar ujian (guru hanya lihat mapel diampunya), create/update ujian (403 bila mapel bukan ampuan), Monitoring (show/poll/resetSelected/resetAll), laporan (picker Hasil/Analisis, hasil + ekspor, rekap, analisis butir, PDF, Excel rincian jawaban, koreksi esai per sesi, submitManualGrade). Guru tanpa mapel: daftar kosong. |
| - | Koreksi esai massal | Selesai | Route `GET /admin/exams/{id}/essay-grading` + view `admin/reports/essay_grading.php`: semua jawaban esai satu ujian (filter kelas + status dinilai), simpan via endpoint `POST /api/answers/{id}/grade` yang sudah ada, nav keyboard J/K lompat antar jawaban belum dinilai. Tombol "Koreksi Esai Massal" di Rekap Nilai. |
| - | Leger Nilai | Selesai | Route `GET /admin/reports/leger` + `GET /admin/reports/leger/excel`. Picker kelas; matriks siswa x ujian (MAX skor sesi selesai), kolom Jumlah & Rata-rata (tanpa ranking, item 1 ditunda). Ekspor XLSX via `sendXlsx`. Menu Laporan baru "Leger Nilai" di kedua layout. |
| - | Backup database | Selesai | Route `POST /admin/settings/backup` (admin + CSRF, form di kartu Status Sistem Pengaturan): dump .sql murni PHP (SHOW TABLES -> DROP/CREATE TABLE + INSERT batch 200 baris, escape aman), streaming `php://output`. Backup terjadwal tidak dibuat (cron di luar lingkup). |
| - | Ujian mendatang (dashboard siswa) | Selesai | Section "Ujian Mendatang" di dashboard siswa: daftar ujian yang belum dibuka dengan hitungan mundur (hari/jam/menit) dari data `examList` yang ada. |
| - | PDF per siswa | Selesai | Route `GET /admin/exams/{id}/students-pdf`: multi-halaman (page-break), satu halaman hasil per siswa (status, jawaban terisi, benar, nilai akhir, kop + tanda tangan). Tombol "PDF Per Siswa" di Rekap Nilai. |
| - | Topik soal | Selesai | Kolom `questions.topic`; input Topik + datalist di form soal; filter dropdown + badge topik di daftar soal; import Excel: kolom `topik` (alias topic/bab/materi), contoh & petunjuk template diperbarui. |

#### Verifikasi

- `php -l` pada semua file yang disentuh (24 file): **lolos semua**.
- Test baru `tests/Integration/CbtFeaturesWebRoutesTest.php` (9 test, 29 assertion): blok batas percobaan
  (pesan 409), restart setelah sesi cancelled, latihan tersembunyi dari hasil & picker, latihan tampil di
  riwayat siswa, scope guru (daftar terfilter, rekap mapel lain 403), guru tanpa mapel kosong, leger render
  + XLSX, backup dump .sql, topik tersimpan saat create soal.
- `php vendor/bin/phpunit` (suite penuh): **137 tests, 632 assertions, OK**.
### Tahap 16 - Kesiapan Online + Wali Kelas (2026-11-14)

Rencana: aplikasi dionlinekan pekan depan untuk uji coba ujian nyata. Fokus: artefak deployment,
lengkapnya rantai nilai admin -> guru -> wali kelas.

#### Deployment

| - | Item | Selesai | Ringkasan |
| - | ---- | ------- | --------- |
| - | .htaccess | Selesai | `public/.htaccess` (front controller + blokir .env/composer/phpunit; placeholder redirect HTTPS siap aktif). Root `.htaccess` lapis kedua bila docroot = root proyek: RedirectMatch 404 untuk config/database/storage/vendor/tests/anti-slop. |
| - | .env.example | Selesai | Template variabel lengkap (APP_KEY, SESSION_SECURE, DB, AI) dengan petunjuk produksi. |
| - | DEPLOY.md | Selesai | Panduan 1 halaman: syarat server, upload, .env (cara membuat APP_KEY), import schema, HTTPS, checklist hari-H, rutinitas sepekan uji coba. |

#### Fitur Wali Kelas

- Migration `database/migrations/2026_11_14_000002_add_homeroom_teacher.sql`:
  `classes.homeroom_teacher_id` (FK teachers ON DELETE SET NULL) - diterapkan ke DB dev + test,
  dicatat di `schema_migrations` (format kolom version/executed_at). `schema.sql` diperbarui.
- Form Tambah/Edit Kelas: dropdown "Wali Kelas" (guru aktif); daftar kelas menampilkan kolom wali;
  validasi id guru (422 "Wali kelas tidak valid.").
- `TeacherScope::homeroomClassIds()` + `isHomeroomOf()`: wali kelas melihat **Leger Nilai kelasnya
  lintas mapel** (bypass filter mapel) untuk keperluan nilai akhir; guru mapel tetap terbatas mapelnya.
- Catatan: `schema_migrations` ternyata memakai kolom `version`/`executed_at` (bukan migration/applied_at);
  migrasi Tahap 15 dicatat dengan format yang benar.

#### Verifikasi

- `php -l` 7 file: **lolos semua**.
- Test baru: wali kelas ditunjuk via UI admin lalu melihat leger kelasnya termasuk ujian mapel lain
  (`testHomeroomTeacherSeesLegerAcrossSubjects`).
- `php vendor/bin/phpunit`: **138 tests, 637 assertions, OK**.
#### Insiden Tahap 16 - .htaccess Timpa (Pulih)

- Gejala: semua sub-path `http://localhost/ujiantadz.v2/...` 404 mulai ~08:45.
- Akar masalah: file `.htaccess` root SEBELUMNYA sudah ada (front controller + rewrite
  `assets/` -> `public/assets/`); glob tidak menampilkan dotfile sehingga dianggap tidak
  ada lalu ditimpa versi security-only - rewrite hilang, routing subdirektori mati.
- Pulih: `.htaccess` root dibuat ulang gabungan: blokir direktori internal (mod_rewrite F,
  bukan mod_alias - RedirectMatch ternyata tidak tembak di konteks per-direktori),
  rewrite aset, dan front controller.
- Verifikasi HTTP (localhost subdirektori + vhost `ujiantadz.v2.test`): login 200,
  admin 401 (gerbang auth), CSS/JS/favicon/PNG branding 200, vendor/.env/config/app 403/404.
- Pelajaran: sebelum menulis file di root proyek, cek keberadaan dotfile dengan
  `Get-ChildItem -Force`; catat di DEPLOY.md agar `.htaccess` ikut ter-upload ke hosting.
### Tahap 17 - Modul PPDB / SPMB (2026-11-14)

Lingkup disetujui user: semua (halaman publik, form online, verifikasi admin, pengumuman,
integrasi ke siswa, export Excel), 1 jalur umum, tanpa biaya pendaftaran.

#### Skema

- Tabel `ppdb_registrants` (migration `2026_11_14_000003_create_ppdb.sql`, diterapkan ke
  DB dev + test, tercatat di `schema_migrations`, `schema.sql` diperbarui): nomor pendaftaran
  unik (PPDB{tahun}-0001), data calon siswa + orang tua, pilihan jurusan (FK majors),
  status enum pending/verified/accepted/rejected, catatan admin, `accepted_student_id`,
  4 kolom dokumen (doc_kk/doc_akta/doc_ijazah/doc_foto - nama file di storage/uploads/ppdb).
- Pengaturan periode via `school_settings` (tanpa tabel baru): `ppdb_active`, `ppdb_title`,
  `ppdb_info`, `ppdb_start`, `ppdb_end`, `ppdb_quota_m{id}` per jurusan.

#### Publik (tanpa login)

- `/ppdb` info: status buka/tutup, periode, kartu jurusan dengan kuota vs terisi, statistik,
  ketentuan dari pengaturan. Tautan ditambahkan di nav landing.
- `/ppdb/register` form: data siswa, ortu/wali, pilihan jurusan, unggah 4 berkas
  (JPG/PNG/WEBP/PDF, max 2 MB, `PpdbDocService`). Validasi: nama/tgl lahir/ortu/HP wajib,
  NISN unik (409 "NISN sudah terdaftar."), tanggal lahir tidak boleh masa depan.
  Nomor pendaftaran otomatis; halaman sukses meminta menyimpan nomor.
- `/ppdb/check`: cek hasil dengan nomor pendaftaran + tanggal lahir (tanpa login),
  tampil badge status + jurusan + catatan sekolah.
- Periode tutup: register diblokir 423 "Pendaftaran sedang ditutup."

#### Admin

- `/admin/ppdb`: ringkasan status, form periode + kuota per jurusan, daftar pendaftar
  (filter status/jurusan/pencarian, pagination), export Excel XLSX.
- `/admin/ppdb/{id}` detail: data lengkap + tampil berkas (rute `/admin/ppdb/docs/{filename}`,
  admin saja), verifikasi (terverifikasi/ditolak/menunggu + catatan), tombol Terima.
- Terima: cek kuota (409 "Kuota jurusan X penuh (N)."), cek username unik, buat
  akun siswa (username = NISN atau nomor pendaftaran, sandi awal = tanggal lahir ddmmyyyy,
  ditampilkan sekali via flash) + baris `students` (student_number = nomor pendaftaran),
  status jadi accepted. Kelas diatur lanjut via Data Master - Siswa.
- Menu sidebar baru "PPDB / SPMB" (role admin).

#### Verifikasi

- `php -l` 14 file: **lolos semua**.
- Test baru `tests/Integration/PpdbWebRoutesTest.php` - 8 test: daftar + unggah PNG,
  ditutup 423, NISN ganda 409, cek status (cocok & salah), verifikasi + terima membuat
  akun siswa (sandi ddmmyyyy terverifikasi password_verify), kuota jurusan 409,
  admin index + update pengaturan, export XLSX (magic PK).
- `php vendor/bin/phpunit`: **146 tests, 681 assertions, OK**.
- Smoke HTTP: /ppdb, /ppdb/register, /ppdb/check 200 pada vhost + subdirektori;
  /admin/ppdb 401 (gerbang auth). Catatan pola: file download harus guard
  `Response::$exitOnSend` seperti ReportController - `exit` langsung mematikan PHPUnit.
### Tahap 18 - Restrukturisasi Sub-menu PPDB (9 Halaman) (2026-11-14)

Struktur sesuai spesifikasi user: sidebar PPDB/SPMB jadi dropdown 9 sub-halaman.

| Sub-menu | Rute | Isi |
| -------- | ---- | --- |
| Dashboard | /admin/ppdb/dashboard | Statistik 5 kartu, grafik batang pendaftar 14 hari (CSS, tanpa JS), progres kuota per jurusan, rekap status per jurusan |
| Data Pendaftar | /admin/ppdb | Daftar + identitas (L/P, tgl lahir, NISN), pencarian, filter, detail |
| Verifikasi Berkas | /admin/ppdb/verifikasi | Daftar menunggu + chip dokumen (link berkas), daftar dokumen kosong (wajib ditandai), tombol verifikasi cepat, tolak via detail |
| Seleksi - Kelulusan | /admin/ppdb/seleksi | Progres kuota, tombol Terima (buat akun), batalkan ditolak, tolak via detail |
| Periode | /admin/ppdb/periode | Status, tahun penerimaan (menghasilkan PPDB{tahun}-xxxx), tanggal buka/tutup, ringkasan |
| Kuota Jurusan | /admin/ppdb/kuota | Kuota penerimaan per jurusan (0 = tanpa batas) |
| Halaman Publik | /admin/ppdb/halaman | Judul + ketentuan/alur, tautan bagikan, status saat ini |
| Laporan | /admin/ppdb/laporan | Rekap + tingkat verifikasi/penerimaan + tren 30 hari; export XLSX + PDF (Dompdf, A4 landscape) |
| Pengaturan | /admin/ppdb/pengaturan | Persyaratan dokumen wajib (diwajibkan di formulir publik), nomor WhatsApp admin |

Detail teknis:

- POST pengaturan dipecah: updatePeriode / updateKuota / updateHalaman / updatePengaturan
  (menggantikan updateSettings lama yang serba-ada).
- redirect_to pada aksi status/accept/delete dibatasi prefix /admin/ppdb (backTarget()).
- Formulir publik kini menolak unggahan kurang bila ada dokumen wajib (422) dan menandai
  label *wajib dinamis.
- Repo baru: countsPerDay(14), countsPerMajor(), countIncompleteDocs().
- activeMenu per halaman: ppdb_dashboard, ppdb_pendaftar, dst.

#### Verifikasi

- `php -l` 16 file: **lolos semua**.
- Suite penuh: **149 tests, 700 assertions, OK**. Test PPDB kini 11 (semua halaman render,
  update 4 form, wajib dokumen, export XLSX + PDF magic header).
- Smoke HTTP: 9 rute admin 401 (gerbang auth, routing valid), /ppdb 200.
### Tahap 19 - Perbaikan Tata Letak PPDB (2026-11-14)

Permintaan user: tata letak kurang seimbang/proporsional, perbaiki dengan referensi
pola umum dari website/aplikasi populer.

Temuan audit lalu diperbaiki:

1. **CSS PPDB baru di `app.css`** (seksi "PPDB / SPMB", responsif) menggantikan grid
   inline tanpa breakpoint:
   - `.ppdb-split` (1.4fr/1fr) & `.ppdb-split-wide` - runtuh 1 kolom di bawah 1000px.
   - `.ppdb-chart` - grafik batang CSS murni (dashboard + laporan).
   - `.ppdb-quota*` - progres kuota (track/fill/grid, merah saat penuh).
   - `.ppdb-doc-chip` - chip dokumen verifikasi jadi kotak ikon 30px + tooltip,
     bukan lagi teks label terpotong 6 huruf.
   - `.ppdb-period` - strip status periode; `.ppdb-upload`, `.ppdb-step-head` untuk publik.
2. **Dashboard & Laporan** memakai sistem `.stats-grid`/`.stat-card`/`tone-*` yang sudah
   ada (auto-fit, responsif) - semula grid `repeat(5,1fr)` tanpa media query.
3. **Data Pendaftar** 9 -> 8 kolom: L/P + tgl lahir digabung (gender+NISN pindah ke
   bawah nama), menyisakan lahir/jurusan/ortu/status/aksi.
4. **Matematika bar kuota salah diperbaiki**: `accepted*10` (momen!) diganti - bar hanya
   tampil saat kuota > 0 (dashboard, seleksi); tanpa kuota tampil label "tanpa batas".
5. **Formulir publik register** (self-contained, bukan app.css): seksi bernomor 1-4
   (Data Calon Siswa / Orang Tua / Jurusan / Unggah Berkas), kartu unggahan bergaya
   dropzone dengan ikon per dokumen dan status wajib/opsional.
6. Halaman info publik: kartu statistik jadi grid auto-fit.
7. Cache-bust CSS: `?v=20261114` (admin layout).

#### Verifikasi

- `php -l` 13 file: **lolos semua**.
- Suite penuh: **149 tests, 700 assertions, OK** (tidak ada regresi).
- Smoke HTTP: 9 rute admin 401 (auth gate), /ppdb 200, /ppdb/register 200,
  /ppdb/check 200, app.css?v=20261114 200 dan berisi seksi .ppdb-*.

### Tahap 20 - Penyelarasan Komponen Kanonik PPDB (2026-11-14)

Umpan balik user: (1) teks terlalu dekat tepi kotak atau terlalu menjorok, (2) tabel
tanpa bingkai kotak, (3) menu belum seimbang.

**Akar masalah:** `.card` di app.css ber-`padding: 0` sehingga konten menempel ke tepi;
tabel hanya bergaya bila memakai `.table-card > .table-responsive > table.data-table`;
form PPDB memakai `.form-group` + `<label>` polos, bukan `.field`/`.field-label`.

**Perbaikan:** seluruh 10 view admin PPDB disamakan dengan pola menu Ujian/Pengaturan.

1. **CSS**: `.ppdb-panel` (padding 18px 20px, setara `.settings-card`); `.ppdb-split`
   jadi `minmax(0,1.4fr) minmax(0,1fr)`, gap 16px; `.ppdb-split-wide` 2 kolom setara.
2. **Dashboard**: `.stats-grid` + struktur `.stat-card > .stat-icon/.stat-body/.stat-label/
   .stat-value/.stat-desc`; tabel per jurusan dibungkus `.table-card > .table-responsive >
   table.data-table` dengan header panel.
3. **Pendaftar / Verifikasi / Seleksi**: `.filter-card` + `.filter-grid` +
   `.search-box`/`.filter-select` + `data-auto-filter` (submit `sr-only`), tabel
   `.table-card`, pagination `.table-footer` + `.pagination-links` via `?page=`.
4. **Periode / Halaman / Pengaturan**: `.split-2` + `.settings-card`, form memakai
   `.field` + `.field-label` + `.field-help`, tabel ringkasan ber-border.
5. **Kuota**: `.settings-card` + baris progres kuota; **Laporan**: stat kanonik +
   `.table-card` rekap jurusan + `.ppdb-panel` tren 30 hari.
6. **Detail pendaftar (show.php)**: `.ppdb-split` + `.ppdb-panel`, tabel key-value
   ber-border; `$activeMenu` dikoreksi ke `ppdb_pendaftar` (sebelumnya `ppdb`).
7. Cache-bust CSS admin: `?v=20261115`.

#### Verifikasi

- `php -l` 10 view PPDB + layout admin: **lolos semua**.
- Suite penuh: **149 tests, 700 assertions, OK** (11 test PPDB termasuk).
- Dump HTML 9 halaman (test sementara, sudah dihapus): tiap halaman memakai
  `ppdb-panel`/`table-card`/`data-table`/`filter-card`/`settings-card` sesuai peran.
- Catatan: PowerShell 5.1 `Set-Content -Encoding UTF8` menambah BOM pada 4 file;
  BOM sudah dibuang dan file diverifikasi bersih.

### 2026-11-14 — Rename database & konsolidasi baseline

**Konteks:** aplikasi akan berkembang menjadi website sekolah resmi, bukan hanya
PPDB/SPMB dan CBT/ujian.

**Perubahan:**

1. Database development `cbt_ujiantadz_v2` -> `smatalmuminofficial`; database
   pengujian `cbt_ujiantadz_v2_test` -> `smatalmuminofficial_test`. Seluruh data
   disalin utuh (24 tabel, tanpa selisih baris). Database lama tetap disimpan
   sebagai cadangan.
2. Backup sebelum perubahan: `storage/backups/cbt_ujiantadz_v2_20261114.sql` dan
   `storage/backups/cbt_ujiantadz_v2_test_20261114.sql`.
3. 13 file migrasi lama diarsipkan ke `database/migrations/archive/` dan
   digabung menjadi satu baseline: `database/migrations/2026_11_14_000010_baseline_platform.sql`.
   `database/schema.sql` ikut diperbarui dari skema live.
4. `schema_migrations` di kedua database kini hanya berisi baseline, sehingga
   `migrate:status` bersih. Baseline idempoten (`CREATE TABLE IF NOT EXISTS` +
   `FOREIGN_KEY_CHECKS=0`).
5. Referensi DB diperbarui di `.env`, `.env.example`, `config/database.php`,
   `phpunit.xml`, dan 31 file test.

**Verifikasi:** baseline diuji pada database scratch lalu dibandingkan dengan
skema live (24/24 tabel identik). `php bin/console migrate:status` = UP-TO-DATE.
Suite penuh: **149 tests, 700 assertions, OK**. Halaman publik dan `/health`
mengembalikan 200 dan terhubung ke database baru.

### 2026-11-14 — Rapikan kartu statistik & tata letak Dashboard PPDB/SPMB

**Masalah:** kartu statistik memakai `.stats-grid` legacy (blok, tinggi 149px,
Menumpuk penuh di mobile), nama jurusan tampil `0` di tabel rekap, dan grafik
14 hari menyisakan ruang kosong besar.

**Perubahan:**

1. Dashboard PPDB memakai `.stat-grid`: 5 kartu status dalam **satu baris**
   (flex `nowrap`, kartu `flex: 1 1 0`), ikon dan angka ringkas.
2. Laporan PPDB disamakan: 4 kartu ringkasan dengan perilaku satu baris yang
   sama, tabel rekap dibuat selebar konten (tidak lagi terpotong di kolom
   sempit), dan tren 30 hari dipindah ke panel selebar halaman di bawah tabel.
3. Dashboard umum kini 5 kartu (kartu "Total Jurusan" dihapus) dalam satu baris;
   `$stats['majors']` yang tak lagi terpakai juga dibuang dari `AdminController`.
   Aturan flex dipindah dari varian ke basis `.stat-grid`, jadi semua halaman
   dengan kartu statistik konsisten satu baris.
4. Di layar sempit (<=720px) padding/ikon kartu diperkecil dan baris kartu
   menggeser horizontal (`overflow-x: auto`) alih-alih turun ke baris baru,
   tanpa membuat halaman ikut melebar.
5. `PpdbRepository::countsPerMajor()` tidak lagi mengubah `name`/`code` menjadi
   integer. Sebelumnya `array_map('intval', $r)` membuat nama jurusan menjadi `0`;
   kini hanya kolom hitungan yang di-cast.
6. Grafik: batang dibungkus `.ppdb-chart-track`, garis dasar ditambahkan, dan
   empty state "Belum ada pendaftar dalam 14/30 hari terakhir" saat total 0.
7. Panel kuota memakai `.ppdb-panel--column` + footer, sejajar tinggi dengan
   panel grafik dan tombol "Atur Kuota" menempel di bawah. Ringkasan
   "X diterima dari Y kursi" ditambahkan.
8. Header tabel memakai `.ppdb-panel-head` (bukan `.table-footer`).
9. Test regresi baru: `tests/Unit/PpdbRepositoryTest.php` memastikan nama jurusan
   tetap string dan hitungan tetap integer.
10. Cache-bust CSS admin: `?v=20261123`.

**Verifikasi:** `php -l` lolos; suite penuh **150 tests, 706 assertions, OK**.
Pengukuran browser (1440/1280/390px) pada Dashboard umum, Dashboard PPDB, dan
Laporan PPDB: `rowCount: 1` di semua lebar, `pageOverflowX: 0`, dan baris kartu
bergeser horizontal di 390px. Screenshot diperiksa dengan data contoh
(sementara, sudah dihapus).

### 2026-11-14 — Grafik & aktivitas terbaru di Dashboard umum

**Perubahan:**

1. Di bawah kartu statistik ditambah dua panel sejajar:
   **Aktivitas Ujian** (kiri, 1.85fr) dan **Aktivitas Terbaru** (kanan, 1fr).
   Di <=1100px keduanya menumpuk satu kolom.
2. Grafik memakai tab 24 Jam / 7 Hari / 30 Hari (`data-chart`, tanpa library):
   tab diganti oleh JS kecil di `app.js`, tiga seri sudah dirender server-side
   sehingga tetap terbaca tanpa JS. Batang maksimal 64px, sumbu tanggal
   sejajar dengan batang, ada tooltip `judul`, ringkasan total, dan empty state
   di dalam area grafik saat belum ada sesi.
3. Aktivitas terbaru menampilkan 6 entri terakhir dari `activity_logs`:
   inisial + warna per peran, nama pengguna, aksi berlabel Indonesia, entitas
   (+ id), dan waktu relatif ("baru saja", "5 mnt lalu"). Fallback untuk aksi
   yang belum punya label: nama aksi dirapikan otomatis.
4. Bug diperbaiki: `AdminController::dailySeries()` dipanggil dengan
   `'-7 DAY'`/`'-30 DAY'` lalu dipakai sebagai `UTC_TIMESTAMP() - INTERVAL`,
   sehingga rentangnya justru ke depan dan seri 7/30 hari selalu 0. Sekarang
   memakai interval positif.
5. `app.js` header masih menulis "Ujiantadz v2" — diganti `smatalmuminofficial`.
6. Kartu "Informasi Sistem" dihapus; Dashboard selesai di panel grafik dan
   aktivitas terbaru.
7. Cache-bust aset admin: CSS & JS `?v=20261129`.

### 2026-11-14 — Hapus panel "Progres Kuota Penerimaan" di Seleksi

Panel ringkas kuota di halaman Seleksi & Kelulusan dihapus agar halaman langsung
masuk ke filter dan tabel. Data `perMajor`/`quota` tidak lagi dikirim ke view,
dan aturan CSS `.ppdb-quota-grid` yang jadi tak terpakai ikut dibuang
(`.ppdb-quota-track`/`-fill` tetap dipakai Dashboard PPDB dan halaman Kuota).
Cache-bust CSS admin `?v=20261129`.

**Lanjutan:** filter dropdown "Semua Jurusan" juga dihapus dari halaman yang
sama. Halaman langsung menampilkan tabel; parameter `major_id` tidak lagi
dibaca controller, tautan paginasi cukup `?page=N`, dan data `majors` /
`majorFilter` tidak dikirim lagi ke view. `PpdbRepository::paginate()` tetap
mendukung filter jurusan karena dipakai halaman Verifikasi.

**Verifikasi:** `php -l` lolos; suite penuh **150 tests, 706 assertions, OK**;
5 halaman admin (dashboard, PPDB dashboard/seleksi/kuota/laporan) balas 200;
screenshot Seleksi 1440px & 390px bersih tanpa error konsol.

**Verifikasi:** `php -l` lolos; suite penuh **150 tests, 706 assertions, OK**.
Diuji di browser 1440px dan 390px dengan data sesi contoh (5 sesi dibuat lalu
dihapus): tab 7 Hari menampilkan 7 batang, tab 30 Hari 30 batang, total dan
"sedang berlangsung" benar, `pageOverflowX: 0`, tanpa error konsol. Setelah
data contoh dihapus, empty state tampil normal.
### 2026-11-15 - Audit & perbaikan responsif ponsel (42 halaman)

**Tujuan:** tidak ada bagian terpotong, terhalangi, atau tata letak berantakan
di ponsel; kartu statistik tetap satu baris.

**Perubahan:**

1. Audit otomatis Playwright pada 390px dan 360px untuk 42 halaman
   (publik, admin, portal siswa): `docOverflow`, elemen keluar viewport,
   teks terpotong (`overflow:hidden`), target sentuh, dan jumlah tabel
   yang berubah menjadi kartu. Screenshot penuh tiap halaman disimpan.
2. Kartu statistik: `.stat-grid` dan `.stats-grid` dipadatkan vertikal
   (ikon 26-28px, label 9-10px, nilai 12-18px) sehingga 3-5 kartu tetap
   **satu baris** di 360px tanpa geser horizontal. Untuk grid 5 kartu,
   deskripsi kecil disembunyikan dan nilai teks ("Terbuka") memakai
   `container query` agar tidak pecah kata. Nilai status rilis tidak lagi
   memakai inline `font-size` (dipindah ke `.stat-value--text`).
3. Tabel daftar di <=720px otomatis menjadi kartu label-nilai
   (`data-stack`, diterapkan `app.js`): sel indeks/kosong/"-" disembunyikan,
   sel pertama bermakna menjadi judul kartu, checkbox menempel kanan atas,
   aksi rata kanan, dan menu titik tiga terbuka ke atas. Label memakai
   posisi absolut selebar 34% sehingga nilai panjang (nama + NISN, jurusan,
   daftar berkas kurang) membungkus rapi, bukan terhimpit.
4. Tabel matriks lebar (Leger Nilai) tetap digeser mendatar dengan bayangan
   tepi + petunjuk "Geser tabel ke samping...". Analisis Butir Soal tidak
   lagi dikunci sebagai matriks karena kolomnya cocok menjadi kartu.
5. Label panjang dipersingkat ("Sedang Mengerjakan" -> "Sedang Ujian") agar
   tidak pecah kata di kartu statistik 4 kolom; deskripsi kecil tetap
   membungkus dengan `overflow-wrap:anywhere`.
6. Placeholder pencarian PPDB dipersingkat agar tidak terpotong di 360px.
7. Panel dekoratif hero siswa tidak lagi dianggap overflow (teks tetap
   membungkus; hanya lingkaran latar yang keluar kotak).
8. Cache-bust aset admin & siswa: `?v=20261135`.

**Verifikasi:**

- Audit 390px: 42/42 halaman status 200, `pageOverflowX=0`,
  `overflowingCount=0`, `clippedCount=0`, tanpa error JS.
- Audit 360px: hasil sama (0 overflow, 0 teks terpotong).
- Drawer sidebar: terbuka 0-264px dengan scrim, tertutup kembali ke -264px.
- Modal "Tambah Jurusan" di 390px muat penuh (358px) tanpa overflow.
- Data contoh audit (6 pendaftar PPDB, 3 soal + opsi, 1 ujian, 1 token)
  sudah dihapus; basis data kembali ke data awal.
- `php -l` pada view yang diubah lolos; suite penuh
  **150 tests, 706 assertions, OK**.

### 2026-11-15 - Hapus fitur jurusan dari PPDB/SPMB

**Tujuan:** modul PPDB/SPMB tidak lagi memakai jurusan; data jurusan tetap
dikelola di menu Data Master (jurusan, kelas, mata pelajaran).

**Perubahan:**

1. Sidebar admin: submenu **Kuota Jurusan** dihapus; rute
   `GET/POST /admin/ppdb/kuota` dan halaman `kuota.php` dihapus.
2. `PpdbAdminController`: dependensi `MajorRepository`, `quotaSummary()`,
   `showKuota()`, `updateKuota()`, data `perMajor`/`quota`, dan
   pembatasan kuota pada `accept()` dihapus. Export Excel/PDF tidak lagi
   memuat kolom Jurusan.
3. `PpdbRepository`: filter/join `major_id` dihapus dari `paginate()`,
   `find()`, `create()`, dan `allForExport()`; metode
   `countsPerMajor()` dan `acceptedCount()` dihapus. Kolom DB
   `ppdb_registrants.major_id` dibiarkan (nullable) agar tidak destruktif.
4. `PpdbController`: dependensi `MajorRepository`, ringkasan jurusan, dan
   validasi/penyimpanan `major_id` pada pendaftaran dihapus.
5. View admin: dashboard kini satu panel grafik penuh; laporan memakai
   rekap status (jumlah + persentase); filter/kolom jurusan di pendaftar,
   verifikasi, seleksi, dan detail dihapus. View publik: kartu jurusan di
   halaman info, langkah "Pilihan Jurusan" di formulir (langkah berkas
   menjadi 3), dan baris Jurusan di cek status dihapus.
6. CSS kuota PPDB yang tidak terpakai dihapus; cache-bust aset menjadi
   `?v=20261136`.

**Verifikasi:**

- `php -l` pada 18 file yang diubah lolos.
- Suite penuh **150 tests, 703 assertions, OK**.
- Audit Playwright PPDB 390px & 360px: 12/12 halaman status 200,
  `docOverflow=0`, 0 elemen keluar viewport, 0 teks terpotong, tanpa error
  JS. Data pendaftar sementara untuk audit detail sudah dihapus
  (`ppdb_registrants=0`).

---

## Bagian 3 — Audit 001 (12 Nov 2026)

## Audit Antislop 001 — Menu Jadwal Ujian

Tanggal: 2026-11-12
Lingkup: `app/Views/admin/exams/index.php`, `create.php`, `edit.php`, `_form_fields.php`, CSS terkait di `public/assets/css/app.css`, JS di `public/assets/js/app.js`.
Mode: AFTER (audit saja, tidak ada file yang diubah).

### Cara kerja laporan

Setiap temuan menyebut aturan yang dilanggar (R-XX) dan alasannya satu baris.
Prioritas mengikuti tier aturan: Hard Gate = HIGH, Purpose-Gate = MEDIUM, Quality Locks = LOW.
Pilih nomor yang ingin diperbaiki; nomor yang tidak disebut tidak akan disentuh.

### Temuan

1. **[HIGH] R-02 — Em dash di teks UI.**
   `app/Views/admin/exams/index.php:38` memakai `&mdash;`: "Jadwal & Manajemen Ujian &mdash; atur durasi, token, dan publikasi CBT."
   Alasan: karakter em dash dilarang di teks UI; ganti dengan koma/titik dua/tanda kurung.

2. **[HIGH] R-03 — Target sentuh di bawah 44px.**
   `.exam-card-tool` 21x21px, `.exam-card-btn` min-height 26px, `.page-link` tinggi 32px.
   Alasan: ukuran minimum tap target 44px tidak terpenuhi di kartu jadwal dan pagination.

3. **[HIGH] R-25 — Kontras teks di header kartu di bawah WCAG AA.**
   `.exam-card-subject` (putih 84%) dan `.exam-card-classes` (putih 72%) di atas gradient brand-700→brand-900: kasus terburuk ~4.2:1 dan ~3.9:1 untuk teks 10.5-11.5px; di kartu nonaktif (gradient abu-abu `#8e98a6→#626c7a`) justru lebih rendah lagi (~3.7:1).
   Alasan: teks kecil wajib 4.5:1; teks putih transparan di atas gradient harus diuji di seluruh area yang dilalui teks.

4. **[HIGH] R-03 — Form modal tetap 3 kolom di layar ponsel.**
   `.exam-modal-body .grid-3 { grid-template-columns: repeat(3, ...) }` (spesifisitas 2 kelas) mengalahkan rule collapse `.grid-2,.grid-3,.grid-4 { grid-template-columns: 1fr }` pada media query max-width:760px (spesifisitas 1 kelas). Akibatnya "Waktu Buka / Waktu Tutup / Durasi" tetap berdempet 3 kolom di lebar 360px, input datetime terekam sempit / teks bisa terpotong.
   Alasan: layout mobile harus benar, bukan sekadar mengecilkan desktop.

5. **[HIGH] R-32 — Target fokus keyboard yang tidak terlihat.**
   Tombol submit `sr-only` "Terapkan filter" di form filter `index.php:68` tetap bisa menerima Tab, tetapi `.sr-only` (clip: rect(0,0,0,0)) tidak punya gaya `:focus-visible`, jadi pengguna keyboard melompat ke kontrol yang tak terlihat.
   Alasan: setiap elemen fokus harus punya indikator fokus yang jelas.

6. **[LOW] R-05 — Section "Jadwal & Durasi" tampil dua kali.**
   `app/Views/admin/exams/_form_fields.php:48-75`: ada `.form-section` luar berjudul "Jadwal & Durasi" yang di dalam `.form-panel`-nya berisi `.form-section` duplikat berjudul sama. Judul ini muncul 2x bertumpuk di halaman create, edit, dan modal create.
   Alasan: struktur form tidak konsisten; duplikasi ini juga bug visual yang paling tampak meski tier-nya LOW.

7. **[LOW] R-11 — Radius menyimpang dari token desain.**
   Kartu jadwal memakai radius 9px dan tombol 5px, padahal `docs/design.md` menetapkan radius-card 18px dan radius-control 12px. Konsisten antar elemen exam-card, tapi tidak konsisten dengan design system yang sudah ditulis.
   Alasan: radius harus konsisten dengan design system yang terdefinisi.

8. **[LOW] C-1 — CSS ganda di blok exam-modal.**
   `app.css:1380-1393`: `.exam-modal-body .section-head`, `.section-head h2`, dan `.form-section` dideklarasikan dua kali dengan nilai tumpang tindih.
   Alasan: keputusan visual tanpa alasan; sisa duplikasi yang menambah keraguan atas niat desain.

### Catatan kecil (di luar aturan, opsional)

- `$currentToken` dihitung di `_form_fields.php:16` tapi tidak pernah dipakai di markup form (field token tidak dirender). Konfirmasi: apakah memang token dikelola di halaman lain? Jika ya, hapus variabelnya.
- `$isRecapped` dihitung di `index.php:99` tapi tidak pernah dipakai di kartu (class `.is-recap-done` di CSS juga tidak terpakai di view ini).

### Yang sudah lolos (tanpa perlu diubah)

- R-01: gradient hijau pada head kartu punya alasan terdokumentasi (identitas brand, DESIGN.md bagian arah visual); gradient abu-abu menandai status nonaktif.
- R-04: ikon SVG inline relevan dengan konten (bank soal, monitoring, rekap, edit, hapus), satu keluarga konsisten, sesuai DESIGN.md bagian ikonografi.
- R-06: Inter dipilih dengan alasan tertulis di DESIGN.md bagian tipografi.
- R-14: kartu seragam sebagai daftar data (scannability), hierarki via warna status; bukan kartu fitur dekoratif.
- R-17/R-18/R-36: semua angka berasal dari backend, tidak ada statistik/testimoni palsu.
- R-24: item navigasi "Jadwal Ujian" menunjuk halaman yang benar-benar ada.
- R-27: empty state (dengan varian "tidak ditemukan" saat filter aktif), loading (spinner saat submit), error (toast) tersedia.
- R-26/R-32 (modal): Escape menutup modal, fokus dipindah ke elemen pertama, confirm-dialog punya focus trap.
- R-15/R-16: CTA spesifik ("Buat Jadwal Baru", "Simpan & Lanjut ke Bank Soal"), tidak ada buzzword.
- R-30: desain tidak meniru produk populer; mengikuti design system internal.

---

## Bagian 4 — Audit 002 (13 Nov 2026)

## Audit Antislop 002 — Menu Monitoring

Tanggal: 2026-11-13
Lingkup: `app/Views/admin/monitoring/index.php`, `show.php`, CSS terkait di `public/assets/css/app.css`, `MonitoringController`, `MonitoringService`, `ExamService`.
Mode: AFTER (audit saja, tidak ada file yang diubah).

### Temuan

1. **[HIGH] R-36 — Klaim perilaku pada aksi destruktif tidak sesuai kenyataan.**
   Modal "Reset Semua Sesi" (`index.php:115`) menyatakan: "Siswa yang sedang aktif bisa login ulang tanpa kehilangan data." Faktanya, `MonitoringController::resetAll` hanya menandai semua sesi `in_progress` menjadi `expired`, dan `ExamService::startOrResume` (baris 37-38) menolak sesi non-`in_progress` dengan pesan 409 "Anda telah menyelesaikan ujian ini." Siswa justru TIDAK BISA login ulang.
   Alasan: deskripsi aksi destruktif harus sesuai perilaku sebenarnya; ini dapat menyesatkan pengawas di tengah ujian.
   Catatan: label juga campur aduk: tombol "Reset Semua Sesi", judul dialog "Unlock Semua Sesi?", flash "di-unlock", perilaku nyata "expired". (Bandingkan dengan Reset Sesi per-peserta, yang benar-benar menghapus sesi agar siswa bisa mulai ulang.)

2. **[HIGH] R-03 — Target sentuh `.icon-link` 28x28px, di bawah 44px.**
   Dipakai untuk aksi "Pantau ujian" (index), "Tambah waktu", "Batalkan sesi", "Reset sesi" (show).
   Alasan: ukuran minimum tap target 44px tidak terpenuhi.

3. **[HIGH] R-25 — Badge warning gagal kontras AA.**
   `.badge-warning`: teks `#b06005` di atas `#fef4e2` = 4.24:1 untuk teks 10.5px (butuh 4.5:1). Dipakai untuk status "Sedang Mengerjakan", "TERPUTUS", "Idle", dan "N Peringatan" (tautan aksi di tabel live monitoring).
   Alasan: semua teks kecil wajib 4.5:1.

4. **[HIGH] R-02 — Em dash `—` sebagai placeholder sel kosong.**
   10 tempat: `index.php` (baris 70, 72, 88, 89, 97) dan `show.php` (baris 146, 168, 175, 186, 203).
   Alasan: karakter em dash dilarang di teks UI; ganti tanda hubung pendek `-` atau teks pendek ("Belum ada") — placeholder adalah pilihan gaya, jadi penggantiannya aman tanpa mengubah makna.

5. **[LOW] R-26 — Semantik elemen interaktif.**
   "N Peringatan" dirender sebagai `<a href="javascript:void(0)">` dengan `onclick` (`show.php:180`). Seharusnya `<button type="button">`; `href` bukan tujuan nyata.
   Alasan: elemen yang membuka dialog adalah tombol, bukan tautan.

6. **[LOW] R-27 — Tombol submit modal tidak punya state pending.**
   `submitAddTime`, `submitTerminate`, `submitReset` (show.php) tidak menonaktifkan tombol saat fetch berjalan; klik ganda dapat mengirim aksi dua kali (terminasi/reset ganda). Bandingkan: form AJAX di halaman exams sudah menonaktifkan tombol + spinner.
   Alasan: aksi destruktif butuh proteksi submit ganda dan indikator sedang proses.

7. **[LOW] R-05/design.md §8.4 — Tabel monitoring siswa (index) tanpa pagination.**
   `MonitoringController::index` mengambil SEMUA siswa aktif tanpa `LIMIT`; dengan sekolah besar, tabel bisa ribuan baris dalam satu render.
   Alasan: tabel dataset besar wajib pagination menurut design system sendiri.

8. **[LOW] C-1 — Inline style menyebar.**
   Contoh: grid filter `show.php:70` (grid-template-columns inline), margin stats (`show.php:26`), dot status inline (`show.php:142`), gaya sel tabel integritas di JS (`show.php:376-385`).
   Alasan: keputusan visual harus hidup di CSS agar konsisten dan bisa diaudit.

### Yang sudah lolos (tanpa perlu diubah)

- R-17: semua angka metrik berasal dari backend (poll API 10s), tidak ada statistik palsu.
- R-27: empty state (kedua halaman), loading ("Memuat rincian aktivitas..."), error (toast) tersedia.
- R-24: item menu "Monitoring" menunjuk halaman yang ada; ikon pantau di tabel menuju halaman live yang nyata.
- R-26 (fungsional): toggle Auto Refresh bekerja (timer + reload), filter auto-submit bekerja, semua modal aksi benar-benar mengirim ke API.
- R-32: Escape menutup semua modal (app.js global), fokus dipindah saat modal dibuka, `.icon-link:focus-visible` tersedia.
- R-04: ikon relevan (mata = pantau, jam = tambah waktu, larangan = batalkan, rotasi = reset).
- R-06: uppercase header tabel adalah pola data-table yang konsisten di seluruh aplikasi (scannability); chip timer memakai angka tabular, bukan monospace dekoratif.
- R-09: badge selalu berlabel teks + warna, sesuai design.md §4.1.
- R-36 (positif): modal integritas menyatakan "Sinyal browser merupakan indikator aktivitas, bukan bukti mutlak kecurangan" — sesuai design.md §15.
- Tidak ada testimoni, klaim keamanan, atau angka tanpa sumber.

---

## Bagian 5 — Audit 003 (27 Nov 2026)

## Audit Antislop 003: Grup Mapel dan Password Admin

Tanggal: 2026-11-27
Lingkup: fitur grup mapel Dinas/Umum vs Pesantren dan reveal password admin di `app/`, `database/migrations/`, `tests/`, serta CSS terkait.
Mode: AFTER (audit saja; tidak ada perbaikan yang diterapkan sebelum nomor temuan disetujui).

### Temuan

1. **[HIGH] R-03/R-39 - Tombol reveal password hanya sekitar 30px area sentuh.**
   `app/Views/admin/students/index.php:141` dan `app/Views/admin/teachers/index.php:110` memakai `min-width:24px;height:24px` pada `.icon-link`; `.icon-link::after` di `app.css:995-999` hanya menambah 3px di tiap sisi, jadi area sentuh efektif sekitar 30px, di bawah minimum 44px.
   Alasan: kontrol interaktif wajib memiliki target sentuh minimal 44px dan jarak antar target yang aman.

2. **[HIGH] R-03/R-39 - Checkbox penugasan mapel terlalu kecil dan terlalu rapat.**
   `app/Views/admin/subjects/_subject_checkboxes.php:24-31` memakai `font-size:13px` dan `padding:3px 0` di dalam kotak `max-height:140px;overflow-y:auto`. Tiap label checkbox hanya sekitar 19px tinggi dan bersebelahan tanpa jarak 44px.
   Alasan: daftar penugasan mapel dipakai dengan sentuhan di tablet, jadi tiap baris perlu area sentuh 44px dengan jarak yang tidak tumpang tindih.

3. **[LOW] R-05 - Filter Bank Soal memakai grid tiga kolom untuk empat kontrol.**
   `app/Views/admin/questions/folders.php:45-68` sekarang memuat pencarian, grup, mapel, dan kelas, tetapi `.folder-filter-grid` di `app.css:342-344` masih tiga kolom, sehingga kontrol keempat turun ke baris baru yang tidak seimbang pada layar desktop.
   Alasan: struktur filter harus mengikuti jumlah kontrol yang benar-benar ada, bukan grid template lama.

### Yang sudah lolos

- R-25: badge grup baru lolos AA. `#047857` di atas `#e3f7ee` = 4.91:1; `#9a5204` di atas `#fef4e2` = 5.37:1. Keduanya di atas 4.5:1 untuk teks kecil.
- R-09: badge "Dinas/Umum" dan "Pesantren" membawa label teks nyata, bukan badge dekoratif.
- R-26: filter grup, dropdown bergrup, dan checkbox bergrup semuanya terhubung ke repository/controller; tidak ada kontrol baru yang dead.
- R-32: kontrol baru memakai `select`, `option`, `optgroup`, `label`, dan `input checkbox` native. Tidak ada `outline: none` yang ditambahkan.
- R-17/R-36: tidak ada statistik, testimoni, atau klaim keamanan/kinerja baru.
- R-02: teks baru tidak memakai em dash. Tanda `—` pada kolom password adalah placeholder yang diminta pengguna secara eksplisit, jadi tidak dimasukkan sebagai temuan.
- Verifikasi otomatis: `php bin/console migrate:status` = UP-TO-DATE; `php vendor/bin/phpunit --no-coverage` = OK (180 tests, 1127 assertions).

### Status Delivery Gate

- Hard Gate: FAIL sementara karena temuan 1 dan 2.
- Purpose-Gate: PASS, tidak ada gradien, glow, ikon generik, atau animasi baru.
- Liveliness: tidak dinilai ulang karena tidak ada halaman atau section baru, hanya kontrol pada halaman admin yang sudah ada.
- Craftsmanship & Quality Locks: FAIL sementara karena temuan 3.

Perbaikan hanya dilakukan setelah pengguna menyetujui nomor temuan tertentu.

Status: temuan 1, 2, dan 3 disetujui dan diperbaiki. Lihat `anti-slop/followup-003-2026-11-27.md`.

---

## Bagian 6 — Follow-up audit 003 (27 Nov 2026)

## Tindak Lanjut Antislop 003: Grup Mapel dan Password Admin

Tanggal: 2026-11-27
Sumber: `anti-slop/audit-003-2026-11-27.md`
Persetujuan: pengguna memilih **temuan 1, 2, dan 3** (semua).
Mode: AFTER - perbaikan hanya pada nomor yang disetujui.

### Perbaikan yang diterapkan

| # | Aturan | Status | Perubahan |
|---|--------|--------|-----------|
| 1 | R-03/R-39 | Selesai | Inline `min-width:24px;height:24px` dihapus dari tombol reveal password. Kelas `.credential-toggle` di `public/assets/css/app.css` kini menetapkan `min-width:44px`, `min-height:44px`, `padding:0 10px`, dan `::after { inset: 0 }` sehingga area sentuh tetap 44px baik saat ikon mata maupun saat teks password tampil. Dipakai di `app/Views/admin/students/index.php` dan `app/Views/admin/teachers/index.php`. Role `teacher` tetap tidak melihat tombol ini. |
| 2 | R-03/R-39 | Selesai | Label checkbox di `app/Views/admin/subjects/_subject_checkboxes.php` kini `min-height:44px`, `padding:6px 8px`, `cursor:pointer`. Wadah penugasan mapel di `app/Views/admin/teachers/index.php` dinaikkan dari `max-height:140px` ke `220px` agar sekitar 5 baris terlihat tanpa menggulir berlebihan. |
| 3 | R-05 | Selesai | `.folder-filter-grid` di `public/assets/css/app.css` berubah dari 3 kolom menjadi `minmax(240px, 2fr) repeat(3, minmax(150px, 1fr))`, mengikuti 4 kontrol yang benar-benar ada di `app/Views/admin/questions/folders.php` (pencarian, grup, mapel, kelas). Aturan 900px (2 kolom, pencarian penuh) dan 600px (1 kolom) tidak diubah. |

Tidak ada perubahan pada logika controller, repository, service, skema database, atau alur ujian siswa.

### Verifikasi

- `php -l` pada 3 view yang diubah: lolos semua.
- `php vendor/bin/phpunit --no-coverage`: **OK (180 tests, 1127 assertions)**.
- `php bin/console migrate:status` (dari pemeriksaan sebelumnya): `UP-TO-DATE`.
- Pratinjau import di `app/Views/admin/import/master.php`: header dan baris untuk tabel valid maupun invalid sama-sama memuat kolom `GRUP` pada entity `subjects`.

### Status Delivery Gate setelah perbaikan

- Hard Gate: **PASS** - temuan HIGH 1 dan 2 tertutup.
- Purpose-Gate: **PASS** - tidak ada gradien, glow, ikon generik, atau animasi baru.
- Liveliness: tidak dinilai ulang; hanya kontrol pada halaman admin yang sudah ada.
- Craftsmanship & Quality Locks: **PASS** - temuan LOW 3 tertutup.

### Catatan yang sengaja dibiarkan

- Placeholder `—` pada kolom password tetap dipakai sesuai permintaan pengguna (bukan em dash dekoratif R-02).
- Badge grup memakai `#047857` di atas `#e3f7ee` (4.91:1) dan `#9a5204` di atas `#fef4e2` (5.37:1), keduanya lolos AA untuk teks kecil.
- Pemeriksaan visual manual di browser (desktop dan lebar 360px/768px) masih disarankan; verifikasi otomatis tidak menggantikan mata.
