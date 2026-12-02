# Refactor V2 Design Direction — Public Website

Dokumen ini adalah **arah desain khusus website publik**, terutama landing page SMA Terpadu Al-Mu'min. Ini bukan pengganti design system seluruh aplikasi.

## Hubungan dengan design system yang sudah ada

- Baseline token, tipografi, komponen, aksesibilitas, dan identitas aplikasi tetap berada di `../../docs/design.md` (root repository: `smatalmuminofficial/docs/design.md`).
- Ringkasan desain proyek berada di `../../DESIGN.md`.
- Dokumen ini memperbarui **arah layout landing page** yang sebelumnya masih menggambarkan hero/mockup aplikasi. Semua token dan aturan komponen bersama tetap diwarisi dari dokumen root.
- LP-01 tidak boleh mengubah token global atau desain halaman admin/CBT.

## Karakter yang dituju

**Modern Islamic Editorial** — modern, clean, tenang, autentik, berkarakter institusi pendidikan pesantren, dan tidak tampak seperti template sekolah generik atau hasil generator AI.

Website harus menceritakan sekolah yang nyata: pendidikan formal, pembinaan keislaman, kehidupan santri, kegiatan, dan informasi keluarga. CBT adalah salah satu layanan sekolah, bukan identitas utama homepage.

## Arah visual

1. **Editorial, bukan dashboard:** headline kuat, hierarki informasi jelas, foto kontekstual, dan komposisi section bervariasi.
2. **Foto autentik:** gunakan dokumentasi sekolah yang tersedia dan disetujui. Jangan mengganti foto sekolah dengan foto AI/stock yang seolah-olah menggambarkan sekolah.
3. **Palet terukur:** gunakan hijau brand dari token root, dipadukan putih/off-white/netral hangat seperlunya. Aksen tidak boleh mengambil alih konten.
4. **Whitespace dan tipografi:** beri ruang baca yang cukup; headline tegas; body mudah dibaca; lebar paragraf terkendali.
5. **Ritme halaman:** jangan mengulang grid kartu tiga kolom untuk semua section. Variasikan komposisi editorial, split content, daftar berita, foto lebar, dan CTA sesuai data yang tersedia.
6. **Prioritas tindakan:** satu CTA utama yang mengikuti status SPMB dari data aplikasi; maksimal satu CTA sekunder yang memang dibutuhkan. Portal tetap ditemukan tetapi tidak mengalahkan identitas sekolah.
7. **Mobile-first secara nyata:** desain ulang hierarki, crop gambar, navigasi, CTA, dan jarak section pada layar kecil; bukan hanya mengecilkan desktop.

## Hero

- Tampilkan identitas sekolah pada viewport pertama.
- Satu pesan utama, deskripsi ringkas, foto/visual autentik yang relevan, dan maksimal dua CTA.
- Prioritaskan foto sekolah/kehidupan belajar yang benar-benar ada di aset yang disetujui.
- Jika foto autentik belum tersedia, gunakan fallback bermerek yang telah ada atau layout tipografis yang tetap kuat. Jangan membuat foto kampus, wajah, seragam, atau kegiatan fiktif.
- Jangan menghapus slider sebelum memeriksa perilaku, data, aksesibilitas, dan fallback-nya. Autoplay bukan keharusan.

## Variasi section

Gunakan hanya data yang benar-benar disuplai controller/CMS. Urutan section dapat dipilih dari:
- pengenalan/cerita sekolah;
- fakta resmi (misalnya NPSN/akreditasi/tahun berdiri/kepala sekolah jika datanya tersedia);
- program/kompetensi yang aktif;
- kehidupan dan kegiatan santri dari galeri terbit;
- pengumuman, berita, dan agenda terbaru;
- FAQ yang aktif;
- CTA dan informasi kontak.

Tidak semua section wajib muncul. Section tanpa data valid harus dihilangkan atau menggunakan empty state yang sudah disetujui; jangan mengisinya dengan konten contoh.

## Hindari tampilan generik

- Gradient besar, glow, glassmorphism, blur dekoratif, blob, floating shapes, atau shadow tebal.
- Bento/card grid yang sama pada setiap section; semua item informasi diberi kartu dan ikon tanpa kebutuhan.
- Badge, chip, angka statistik, label pseudo-teknis, atau microcopy berkode yang hanya menjadi ornamen.
- Ilustrasi vektor generik, mock dashboard produk, foto stok/AI yang diklaim sebagai dokumentasi sekolah.
- Animasi scroll/parallax/carousel otomatis/hover gimmick yang mengganggu.
- Font eksternal, framework, library, dependency, atau layanan pihak ketiga baru hanya demi tren.

## Aturan implementasi

- Gunakan token dari `../../docs/design.md`; jika butuh treatment khusus homepage, buat alias CSS hanya di bawah `.page-home`.
- Jangan mengubah `:root`, selector global, `body`, atau komponen bersama untuk mengejar desain homepage.
- CSS homepage baru harus diawali/diturunkan dari `.page-home`.
- Jangan mengubah markup `app/Views/layouts/public.php` pada LP-01.
- JavaScript hanya disentuh bila ada kebutuhan fungsional yang terbukti; selector baru harus khusus homepage.
- Hormati `prefers-reduced-motion`, keyboard focus, kontras, alt text, dan target sentuh minimal 44 px.
- Tidak menambah font eksternal atau dependency baru.

## Kriteria visual

Hasil harus terasa seperti website sekolah/pesantren yang dirancang secara sengaja: foto dan konten sekolah menjadi pusat, komposisi tidak monoton, identitas hijau tetap dikenali, teks mudah dipindai, serta tidak memakai ornamen tren secara berlebihan.
