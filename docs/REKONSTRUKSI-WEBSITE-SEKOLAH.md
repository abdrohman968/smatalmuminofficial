# Rekonstruksi Menjadi Website Sekolah Resmi

**Dokumen:** Audit dan rekomendasi perbaikan besar
**Cakupan:** Landing page, informasi sekolah, SPMB, CBT, portal sekolah, dan panel admin
**Status:** Fase 0 dan Fase 1 sudah diimplementasikan (layout publik, beranda, profil, informasi, SPMB, CBT, portal, kontak, dan CMS dasar)
**Tanggal:** November 2026

---

## 1. Ringkasan eksekutif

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

## 2. Audit kondisi saat ini

### 2.1 Yang sudah kuat dan harus dipertahankan

| Area | Kondisi | Keputusan |
|---|---|---|
| Mesin CBT | Token, snapshot soal, autosave, timer server, monitoring, penilaian, laporan | **Pertahankan**, jangan ditulis ulang |
| Keamanan dasar | CSRF, prepared statement, session hardening, rate limit login, validasi upload, proteksi path traversal | Pertahankan dan perluas |
| Data master | Siswa, guru, jurusan, kelas, mapel, impor Excel dua tahap | Pertahankan |
| PPDB | Formulir, unggah dokumen, verifikasi, seleksi, ekspor | **Jadikan fondasi SPMB**, bukan dibuang |
| Pengaturan sekolah | Nama sekolah, logo, favicon, warna, WhatsApp admin | Perluas menjadi profil sekolah terstruktur |
| Dokumentasi | PRD, design system, UI/UX, anti-slop | Gunakan sebagai acuan, perbarui sesuai arah baru |

### 2.2 Gap utama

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

### 2.3 Yang perlu dipertahankan, diubah, dan dihapus

| Keputusan | Item |
|---|---|
| **Pertahankan** | Mesin CBT, bank soal, monitoring, laporan, data master, audit log, pengaturan sekolah, modul PPDB sebagai basis SPMB |
| **Ubah** | Landing page, navigasi publik, penamaan PPDB menjadi SPMB, login menjadi portal, struktur menu admin, peran pengguna, pengaturan identitas sekolah |
| **Hapus dari publik** | Mock dashboard palsu, hero "Mulai Ujian" sebagai CTA utama, statistik status pendaftar di halaman publik, scroll-snap dua layar, kartu fitur generik |
| **Jangan dilakukan** | Menulis ulang mesin CBT, membuat page builder bebas, menampilkan statistik atau testimoni tanpa sumber, memakai foto stok sebagai foto sekolah |

### 2.4 Keputusan yang harus diambil sekolah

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

## 3. Arah produk dan arsitektur informasi

### 3.1 Positioning

> Website resmi sekolah untuk calon murid, orang tua, siswa, guru, dan masyarakat. CBT adalah salah satu layanan di dalamnya, bukan identitas utama website.

Tiga jalur pengguna harus jelas sejak beranda:

| Pengguna | Kebutuhan utama | Pintu masuk |
|---|---|---|
| Calon murid dan orang tua | Mengenal sekolah, biaya, program, alur SPMB, cek status | **SPMB** |
| Siswa | Jadwal ujian, masuk CBT, melihat hasil | **Portal Siswa** |
| Guru dan admin | Kelola soal, ujian, nilai, konten, SPMB | **Portal Guru/Admin** |
| Masyarakat dan alumni | Berita, prestasi, agenda, kontak | **Informasi** |

### 3.2 Sitemap yang direkomendasikan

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

### 3.3 Prinsip navigasi

- Navigasi utama maksimal enam item: **Beranda, Profil, Informasi, SPMB, CBT, Kontak**.
- Sisi kanan: pencarian, tautan **Portal**, dan satu CTA kontekstual.
- CTA utama beranda mengikuti status SPMB:
  - Saat buka: "Daftar SPMB 2026/2027".
  - Saat tutup: "Lihat Informasi SPMB".
- Jangan menaruh tautan yang belum punya halaman. Setiap item harus punya tujuan nyata.
- Menu seluler berupa drawer yang bisa ditutup dengan Escape dan tombol yang jelas.
- Breadcrumb wajib di semua halaman kecuali beranda.

### 3.4 Penamaan dan URL

- **SPMB** menjadi istilah utama di UI, judul halaman, dan menu.
- **PPDB** dipertahankan sebagai alias URL dan istilah pencarian untuk kompatibilitas.
- Nama produk internal tidak dipakai sebagai brand publik. Brand publik adalah nama sekolah.
- URL memakai huruf kecil, tanda hubung, dan bahasa Indonesia. Contoh: `/profil/visi-misi`, bukan `/profil/visiMisi`.
- Slug berita tidak memuat tanggal. Tanggal ada di metadata, bukan di URL.
- Sediakan tabel `redirects` agar perubahan slug lama tidak menghasilkan 404.

---

## 4. Landing page baru

### 4.1 Masalah landing page sekarang

1. **Identitas ganda.** Judul "Website Sekolah Resmi" tetapi eyebrow "Platform Ujian Berbasis Komputer" dan seluruh copy berbicara tentang CBT.
2. **Visual palsu.** Mock dashboard berupa garis abu-abu dipakai sebagai produk hero. Ini tidak menunjukkan sekolah dan tidak membantu calon orang tua.
3. **CTA salah prioritas.** "Mulai Ujian" menjadi aksi utama. Untuk website sekolah, aksi utama adalah SPMB atau mengenal sekolah.
4. **Tidak ada konten sekolah.** Tidak ada alamat, akreditasi, program, berita, agenda, foto, kontak, atau sambutan kepala sekolah.
5. **Navigasi terlalu tipis.** Hanya Tentang, Fitur, PPDB. Tidak ada struktur informasi.
6. **Dua layar scroll-snap.** Membatasi konten dan terasa seperti presentasi produk, bukan situs sekolah.
7. **Pengguna login dipaksa keluar.** Orang tua atau guru yang sudah login tidak bisa melihat website publik.
8. **Tidak ada SEO.** Tidak ada meta description, Open Graph, schema, atau sitemap.

### 4.2 Tujuan landing page baru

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

### 4.3 Struktur section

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

### 4.4 Hero yang direkomendasikan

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

### 4.5 Varian status

| Status | Badge | CTA utama | CTA sekunder |
|---|---|---|---|
| SPMB buka | "SPMB dibuka sampai {tanggal}" | Daftar SPMB | Cek Status |
| SPMB tutup | "SPMB dibuka {tanggal}" | Lihat Informasi SPMB | Portal Siswa |
| Maintenance | "Situs dalam pemeliharaan" | Hubungi Sekolah | Portal |
| Belum ada berita | Sembunyikan section berita | Profil Sekolah | Kontak |

### 4.6 Aturan konten

- Gunakan foto asli sekolah. Jika belum ada, gunakan placeholder yang jelas dan jangan terbitkan.
- Jangan menampilkan jumlah siswa, kelulusan, atau prestasi tanpa data resmi.
- Jangan membuat testimoni atau nama alumni fiktif.
- Setiap berita dan agenda menampilkan tanggal, kategori, dan penulis atau unit yang menerbitkan.
- Nama siswa di foto publik harus mendapat izin orang tua.
- Teks harus spesifik. Hindari "seamless", "next generation", "platform canggih", dan sejenisnya.

### 4.7 Mobile dan aksesibilitas

- Navigasi menjadi drawer dengan tombol 44 px.
- CTA SPMB melekat di bawah layar saat status buka, tetapi tidak menutupi konten.
- Tidak ada overflow horizontal.
- Teks body minimal 15-16 px di desktop dan 14-16 px di ponsel.
- Tombol minimal 44 px, fokus terlihat, dan bisa dioperasikan keyboard.
- Skip link menuju konten utama.
- Gambar punya alt yang menjelaskan konteks, bukan "gambar1.jpg".
- Hormati `prefers-reduced-motion`.

### 4.8 SEO landing

- Title: `SMA Terpadu Al-Mu'min | Website Resmi Sekolah`
- Meta description: satu kalimat tentang sekolah, lokasi, program, dan SPMB.
- Canonical, Open Graph, Twitter Card.
- JSON-LD `School` dan `WebSite`.
- Sitemap dan robots.
- URL beranda hanya satu, tanpa variasi parameter.

### 4.9 Kriteria penerimaan landing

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

## 5. Modul informasi sekolah dan CMS

### 5.1 Model konten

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

### 5.2 Template halaman

- **Profil**: hero kecil, sidebar subnavigasi, breadcrumb, body, tautan terkait.
- **Berita**: indeks dengan kategori dan pencarian, detail dengan cover, tanggal, penulis, share, berita terkait.
- **Agenda**: daftar berdasarkan bulan, detail dengan lokasi dan waktu.
- **Galeri**: album, grid foto, lightbox yang bisa ditutup dengan Escape.
- **Kontak**: alamat, peta, telepon, WhatsApp, email, jam layanan, formulir dengan status sukses/gagal.
- **Pencarian**: hasil lintas halaman, berita, agenda, dan FAQ.
- **FAQ**: akordeon yang bisa dioperasikan keyboard.

### 5.3 Admin CMS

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

### 5.4 Kurasi beranda

Jangan membuat page builder bebas pada fase awal. Yang dibutuhkan:
- Pilih berita unggulan.
- Pilih agenda unggulan.
- Pilih album galeri unggulan.
- Ubah teks hero, sambutan, dan CTA.
- Aktifkan atau nonaktifkan section.
- Atur urutan section dari daftar tetap.

Pendekatan ini menjaga desain tetap rapi dan mencegah halaman berantakan.

### 5.5 Tata kelola konten

- Satu penanggung jawab konten dan satu cadangan.
- Kalender konten bulanan: berita, agenda, pengumuman.
- Panduan foto: rasio 3:2 dan 4:5, resolusi minimal 1600 px, alt text, izin foto siswa.
- Panduan gaya bahasa: kalimat aktif, spesifik, tanpa jargon pemasaran.
- Kebijakan arsip: berita lama tetap ada, agenda lampau diberi label.
- Jangan menampilkan NISN, nomor telepon siswa, alamat rumah, atau dokumen pribadi di halaman publik.

### 5.6 Migrasi konten

- Pindahkan teks PPDB yang sudah ada ke halaman SPMB.
- Isi profil sekolah dari data resmi, bukan asumsi.
- Buat halaman minimal: Sejarah, Visi-Misi, Sambutan, Struktur, Fasilitas, Ekstrakurikuler, Kontak, Kebijakan Privasi.
- Terbitkan 3 berita dan 3 agenda nyata sebelum peluncuran.
- Siapkan 10-20 foto resmi dengan alt dan kredit.

---

## 6. Modul SPMB

### 6.1 Dari PPDB ke SPMB

SPMB bukan sekadar ganti nama. Perubahannya mencakup:
- Halaman informasi yang lengkap.
- Pendaftaran bertahap yang bisa disimpan.
- Akun atau token pelacakan status.
- Verifikasi dokumen per berkas.
- Seleksi dan pengumuman.
- Daftar ulang.
- Notifikasi dan laporan.

Tabel `ppdb_registrants` dapat dipertahankan agar data lama tidak hilang, lalu diperluas dengan kolom periode, pilihan program, skor, dan status daftar ulang. Nama modul di UI berubah menjadi SPMB. Jika ingin skema yang lebih bersih, buat view atau tabel baru `spmb_registrants` dan migrasikan data secara bertahap.

### 6.2 Perjalanan pendaftar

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

### 6.3 Halaman publik SPMB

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

### 6.4 Formulir pendaftaran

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

### 6.5 Pelacakan status

Jangan hanya memakai nomor pendaftaran + tanggal lahir. Kombinasi itu mudah ditebak dan membocorkan data pribadi.

Rekomendasi:
1. Nomor pendaftaran + tanggal lahir.
2. Ditambah kode akses sekali pakai yang dikirim ke WhatsApp atau email orang tua.
3. Rate limit per IP dan per nomor.
4. Data yang ditampilkan disamarkan: nama lengkap disingkat, NISN disamarkan.
5. Timeline status: terkirim, diverifikasi, tes, pengumuman, diterima/ditolak, daftar ulang.
6. Catatan verifikasi per dokumen.
7. Unduh kartu pendaftaran dan surat keputusan.

### 6.6 Seleksi dan pengumuman

- Kriteria seleksi dapat dikonfigurasi: tes, wawancara, rapor, prestasi, zonasi, atau bobot khusus.
- Skor disimpan per komponen, bukan hanya skor akhir.
- Perangkingan per program dan kuota.
- Pengumuman hanya menampilkan nomor pendaftaran dan status, bukan daftar nama lengkap dengan data pribadi.
- Surat keputusan PDF per pendaftar.
- Notifikasi WhatsApp/email dengan template yang disetujui.
- Auditor dapat melihat siapa mengubah skor dan kapan.

### 6.7 Admin SPMB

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

### 6.8 Penambahan data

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

### 6.9 Keamanan dan privasi SPMB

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

### 6.10 Kriteria penerimaan SPMB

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

## 7. Modul CBT

### 7.1 Prinsip

Mesin CBT tidak ditulis ulang. Yang berubah adalah cara sekolah memperkenalkannya dan cara pengguna masuk ke dalamnya.

### 7.2 Halaman publik CBT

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

### 7.3 Integrasi portal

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

### 7.4 Peluang lanjutan

- **Tryout publik** untuk calon siswa, tanpa login, dengan bank soal terbatas dan rate limit. Ini bisa menjadi nilai tambah SPMB.
- **Kalender ujian** yang terhubung ke agenda sekolah.
- **Verifikasi hasil** dengan kode unik pada PDF, untuk mencegah pemalsuan.
- **Portal orang tua** untuk melihat hasil dan kehadiran pada fase berikutnya.

### 7.5 Pagar pengaman

- Kunci jawaban tetap di server.
- Snapshot soal dan opsi tidak berubah.
- Timer tetap dari server.
- Autosave dan resume tetap berjalan.
- Uji beban sebelum ujian serentak.
- Jangan menambah fitur CBT baru saat migrasi website berlangsung.

---

## 8. Portal sekolah dan login

### 8.1 Satu pintu masuk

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

### 8.2 Peran dan izin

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

### 8.3 Perbaikan autentikasi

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

### 8.4 Halaman login

- Identitas sekolah, logo, dan nama portal.
- Field username/NISN/NIP dan password.
- Tampilkan/sembunyikan password.
- Tautan lupa password dan bantuan WhatsApp.
- Status maintenance.
- Fokus yang jelas dan label aksesibel.
- Tidak ada dropdown role sebagai sumber otorisasi.

### 8.5 Kriteria penerimaan portal

- [ ] Semua peran bisa login dari satu halaman.
- [ ] Redirect sesuai role.
- [ ] Lupa password berfungsi dan rate-limited.
- [ ] Admin wajib 2FA.
- [ ] Akun baru tidak memakai password tanggal lahir.
- [ ] Tidak ada akses lintas peran.
- [ ] Menu dan halaman konsisten dengan kemampuan pengguna.

---

## 9. Arsitektur teknis

### 9.1 Lapisan aplikasi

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

### 9.2 Refactor tampilan

Saat ini setiap halaman publik menulis ulang `<!doctype>`, CSS, nav, dan footer. Ini harus dihentikan.

Rekomendasi:
- Tambahkan `App\Core\View` dengan dukungan layout, section, dan partial.
- Buat `app/Views/layouts/public.php`, `layouts/portal.php`, dan pertahankan `layouts/admin.php`.
- Buat partial: `partials/public/head.php`, `header.php`, `footer.php`, `breadcrumbs.php`, `post-card.php`, `share.php`.
- Pindahkan CSS inline ke `public/assets/css/site.css` dengan design token.
- Pindahkan JS publik ke `public/assets/js/site.js`.
- Gunakan cache busting berbasis `filemtime`.
- Jangan mencampur Tailwind CDN dan CSS manual. Pilih satu: CSS token sederhana, atau build Tailwind yang dikompilasi. Untuk tim kecil, CSS token lebih mudah dirawat.

### 9.3 Routing dan controller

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

### 9.4 Skema data tambahan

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

### 9.5 Media pipeline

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

### 9.6 SEO

- `SeoService` menghasilkan title, description, canonical, Open Graph, Twitter Card, dan JSON-LD.
- JSON-LD: `School`, `WebSite`, `BreadcrumbList`, `NewsArticle`, `Event`, `FAQPage`.
- `sitemap.xml` dinamis, `robots.txt`, dan RSS berita.
- Redirect 301 dari `/ppdb` dan URL lama.
- Search Console dan Bing Webmaster.
- Analitik yang menghormati privasi, dengan banner persetujuan jika memakai cookie non-esensial.

### 9.7 Performa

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

### 9.8 Notifikasi

- Gateway WhatsApp resmi dan email domain sekolah.
- Antrean sederhana di database, diproses cron.
- Template pesan untuk: pendaftaran diterima, berkas kurang, jadwal tes, pengumuman, daftar ulang.
- Retry dan log pengiriman.
- Hormati opt-out dan jangan kirim data sensitif lengkap lewat WhatsApp.

### 9.9 Pengujian

- Unit test untuk validasi SPMB, slug, SEO, dan media.
- Integration test untuk route publik, CMS, dan izin.
- Playwright untuk alur SPMB, login, dan CMS.
- Axe untuk aksesibilitas.
- Lighthouse untuk performa.
- Uji beban CBT sebelum ujian serentak.
- Uji race condition nomor pendaftaran.
- Uji upload file berbahaya dan path traversal.
- Uji redirect lama.

### 9.10 Deployment

- Staging terpisah dari produksi.
- Backup database dan storage terjadwal, plus uji restore.
- Migrasi dijalankan dengan prosedur rollback.
- Cron untuk antrean notifikasi, sitemap, dan pembersihan.
- Monitoring uptime, error log, dan kapasitas storage.
- Security header: CSP, HSTS, X-Content-Type-Options, Referrer-Policy, Permissions-Policy.
- Hapus `X-XSS-Protection` karena sudah usang.
- Dokumentasikan prosedur darurat dan kontak penanggung jawab.

---

## 10. Arah desain

### 10.1 Tiga arah yang mungkin

| Arah | Karakter | Kekuatan | Risiko |
|---|---|---|---|
| **Kampus Hijau Editorial** (rekomendasi) | Hijau hutan, kertas hangat, foto nyata, tipografi sans modern untuk judul | Terasa seperti institusi pendidikan, hangat, tidak generik | Perlu foto dan konten berkualitas |
| **Modern Islamic** | Geometri halus, hijau tua dan emas, ornamen terkendali | Identitas keislaman kuat | Mudah menjadi dekoratif dan ramai |
| **Civic Clarity** | Kontras tinggi, grid tegas, utilitarian | Aksesibel dan cepat | Kurang emosional untuk calon orang tua |

Rekomendasi: **Kampus Hijau Editorial**, dengan sentuhan Modern Islamic pada detail kecil (garis, pola, atau aksen emas), bukan pada seluruh halaman.

### 10.2 Dials

- **ENERGY 2**: ramah dan percaya diri, tidak berteriak.
- **RHYTHM 3**: section bervariasi, tidak semuanya kartu dan grid.
- **MOTION 1**: transisi halus, tanpa parallax atau animasi berlebihan.

### 10.3 Palet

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

### 10.4 Tipografi

- Judul: sans modern yang tegas dan terbaca, yaitu Sora.
- Body dan UI: sans yang netral, yaitu Plus Jakarta Sans.
- Alasan: judul sans memberi kesan kontemporer tanpa kehilangan wibawa, sedangkan body sans menjaga keterbacaan form dan tabel.
- Self-host font, sediakan fallback sistem.
- Jangan memakai monospace besar atau label uppercase dengan tracking lebar sebagai dekorasi.

### 10.5 Fotografi dan ilustrasi

- Gunakan foto asli kampus, siswa, guru, dan kegiatan.
- Tidak memakai foto stok yang berpura-pura sebagai sekolah.
- Tidak memakai ilustrasi 3D blob atau karakter generik.
- Rasio konsisten, alt text, dan kredit.
- Izin orang tua untuk foto siswa.
- Jika belum ada foto, gunakan placeholder yang jelas dan jangan terbitkan.

### 10.6 Komponen

- Utility bar tipis.
- Header dengan logo, nama sekolah, navigasi, pencarian, portal.
- Section header dengan label kecil, judul, dan tautan.
- Kartu berita dengan gambar, kategori, tanggal, judul.
- Baris agenda dengan tanggal besar dan lokasi.
- Blok kutipan untuk sambutan kepala sekolah.
- Strip fakta resmi, hanya jika sumbernya jelas.
- Banner SPMB dengan status dan timeline.
- Footer lengkap dengan peta dan kontak.

### 10.7 Aturan anti-slop khusus proyek ini

- Tidak ada mock dashboard atau skeleton sebagai visual produk.
- Tidak ada statistik tanpa sumber.
- Tidak ada testimoni atau nama fiktif.
- Tidak ada tautan navigasi tanpa halaman.
- Tidak ada tombol pil untuk semua elemen. Gunakan radius 8, 12, 18 secara hierarkis.
- Tidak ada ikon generik di setiap kartu. Ikon hanya jika membantu.
- Tidak ada animasi masuk untuk semua elemen.
- Tidak ada klaim keamanan atau prestasi tanpa bukti.
- Tidak ada halaman yang hanya berisi "Coming soon" tanpa penjelasan.

### 10.8 Aksesibilitas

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

## 11. Roadmap dan prioritas

### 11.1 Fase

| Fase | Durasi | Fokus | Keluaran | Syarat selesai |
|---|---:|---|---|---|
| 0. Fondasi | 1-2 minggu | Keputusan sekolah, audit konten, IA, arah desain, staging, layout publik, redirect | Fondasi teknis dan konten | Layout publik, route skeleton, design token, daftar konten |
| 1. Website publik | 3-4 minggu | Landing, profil, berita, pengumuman, agenda, galeri, kontak, CMS dasar | Website sekolah versi pertama | Semua halaman nyata, CMS berfungsi, SEO dasar |
| 2. SPMB | 4-6 minggu | Halaman SPMB, wizard, tracking, verifikasi, seleksi, pengumuman, daftar ulang | SPMB end-to-end | Pendaftaran uji coba selesai, verifikasi dan pengumuman berfungsi |
| 3. CBT dan portal | 2-3 minggu | Login terpadu, dashboard per peran, halaman CBT publik, hasil | Portal dan integrasi CBT | Semua peran login, hasil dan jadwal tampil |
| 4. Hardening | 2-3 minggu | Aksesibilitas, performa, SEO, keamanan, uji beban, backup, pelatihan | Siap produksi | Checklist peluncuran lulus |
| 5. Lanjutan | Berkelanjutan | Portal orang tua, pembayaran, perpustakaan, e-rapor, PWA, tryout publik | Layanan tambahan | Sesuai prioritas sekolah |

Total perkiraan: 12-18 minggu dengan satu pengembang penuh waktu, satu desainer/frontend paruh waktu, dan satu penanggung jawab konten. Fase 1 dan 2 bisa dipercepat jika konten dan keputusan SPMB sudah siap.

### 11.2 Prioritas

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

### 11.3 Sepuluh langkah pertama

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

### 11.4 Tim minimum

| Peran | Tanggung jawab |
|---|---|
| Pengembang backend/fullstack | Arsitektur, migrasi, SPMB, CBT, keamanan |
| Desainer/frontend | Design system, landing, halaman publik, aksesibilitas |
| Penanggung jawab konten | Teks, foto, berita, agenda, persetujuan |
| Operator SPMB | Alur pendaftaran, verifikasi, seleksi |
| QA | Uji alur, perangkat, aksesibilitas, keamanan |

### 11.5 Risiko

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Konten dan foto terlambat | Peluncuran tertunda | Tetapkan tenggat konten, mulai dari halaman inti |
| Scope melebar | Pekerjaan tidak selesai | Kunci P0, tunda P2 |
| Kebocoran data pendaftar | Risiko hukum dan reputasi | Akses berbasis peran, audit, enkripsi, retensi |
| Perubahan kebijakan SPMB | Alur harus berubah | Buat periode dan kriteria dapat dikonfigurasi |
| Beban CBT saat ujian | Ujian gagal | Uji beban, backup, prosedur darurat |
| Kehilangan SEO lama | Trafik turun | Redirect 301, sitemap, Search Console |
| WhatsApp gateway mahal | Notifikasi terbatas | Email sebagai fallback, antrean, template efisien |

### 11.6 KPI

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

## 12. Checklist peluncuran

### Konten
- [ ] Semua halaman inti berisi konten nyata, bukan placeholder.
- [ ] Alamat, telepon, email, dan jam layanan sudah diverifikasi.
- [ ] Nama sekolah, NPSN, akreditasi, dan logo resmi benar.
- [ ] Foto memiliki izin dan alt text.
- [ ] Tidak ada statistik atau testimoni tanpa sumber.
- [ ] Kebijakan privasi dan persetujuan data tersedia.

### Fungsional
- [ ] Semua menu menuju halaman yang ada.
- [ ] Formulir kontak mengirim dan menampilkan status.
- [ ] Pendaftaran SPMB bisa disimpan, dilanjutkan, dan dikirim.
- [ ] Cek status memakai OTP dan rate limit.
- [ ] Verifikasi dokumen dan pengumuman berfungsi.
- [ ] Login semua peran dan redirect benar.
- [ ] Lupa password berfungsi.
- [ ] Redirect `/ppdb` berjalan.

### Keamanan
- [ ] Rate limit dan captcha pada formulir publik.
- [ ] CSRF pada semua POST.
- [ ] 2FA admin.
- [ ] Dokumen privat tidak dapat diakses langsung.
- [ ] Audit log aktif untuk aksi sensitif.
- [ ] Backup dan uji restore.
- [ ] Security header dan HTTPS.

### SEO dan performa
- [ ] Title dan meta description unik per halaman.
- [ ] Canonical, Open Graph, dan JSON-LD valid.
- [ ] Sitemap dan robots benar.
- [ ] Redirect 301 dari URL lama.
- [ ] Search Console terpasang.
- [ ] Lighthouse dan uji 4G lulus target.
- [ ] Gambar responsif dan terkompresi.

### Aksesibilitas
- [ ] Navigasi keyboard.
- [ ] Fokus terlihat.
- [ ] Kontras lulus.
- [ ] Label form dan pesan error jelas.
- [ ] Uji pembaca layar pada beranda dan SPMB.
- [ ] Tidak ada overflow horizontal.

### Operasional
- [ ] Monitoring uptime dan error.
- [ ] Cron notifikasi dan sitemap.
- [ ] Prosedur rollback.
- [ ] Pelatihan admin dan operator.
- [ ] Kontak darurat dan jadwal dukungan.

---

## 13. Status implementasi Fase 0 dan Fase 1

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

## 14. Penutup

Rekonstruksi ini bukan proyek mengganti semuanya. Mesin CBT, data master, dan laporan adalah aset yang harus dijaga. Yang perlu dibangun adalah **lapisan sekolah** di atasnya: identitas, konten, layanan SPMB, portal, dan tata kelola.

Jika harus memilih tiga hal yang paling menentukan keberhasilan, pilih ini:

1. **Konten nyata dan penanggung jawab konten.**
2. **Landing page yang menjawab kebutuhan orang tua, bukan menjual CBT.**
3. **SPMB yang bisa diselesaikan pendaftar tanpa datang ke sekolah.**

Sisanya adalah pekerjaan teknik yang bisa direncanakan dan diuji.
