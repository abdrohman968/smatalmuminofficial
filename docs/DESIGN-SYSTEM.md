# Design System & UI/UX — SMA Terpadu Al-Mu'min

Dokumen tunggal untuk identitas visual, token desain, komponen, alur UX, dan batas kualitas antarmuka.
Digabung pada 10 Desember 2026 dari `DESIGN.md`, `docs/design.md`, `docs/ui-ux-modern.md`, dan `docs/anti-slop.md`.
Gunakan dokumen ini sebagai acuan tunggal saat membangun atau mengubah UI.

## Isi

1. Ringkasan arah desain
2. Design system kanonik (token, tipografi, komponen, layout)
3. Spesifikasi UX operasional (alur layar dan perilaku)
4. Anti-slop guidelines (batas kualitas UI, konten, kode)

> Baseline token di bagian 2 adalah sumber kebenaran. Bagian 3 menjelaskan cara memakainya
> per layar; bagian 4 menjelaskan apa yang tidak boleh dilakukan.

---

## Bagian 1 — Ringkasan arah desain (arsip DESIGN.md)

## DESIGN.md — SMA Terpadu Al-Mu'min

Dokumen ringkas arah desain. **Sumber kanonik detail** adalah
[`docs/design.md`](docs/design.md).

### Arah

- **Produk**: Website sekolah + portal admin/guru/siswa/CBT SMA Terpadu Al-Mu'min.
- **Karakter**: Modern, profesional, edukatif; minimalis dengan identitas jelas.
- **Palet identitas**: hijau sekolah, emas, krem, hijau gelap (nilai token final di
  `docs/design.md` / CSS variables).
- **Dial**: ENERGY 3 / RHYTHM 3 / MOTION 2.
- **Bahasa utama**: Indonesia.

### Prinsip

- Design system adalah sumber kebenaran, bukan mockup dekoratif.
- Tidak ada klaim palsu, statistik dummy, atau angka tanpa sumber.
- Semua aksi UI punya perilaku nyata, status, dan feedback.
- Aksesibilitas wajib: kontras WCAG AA, focus-visible, target sentuh 44px, responsif.
- Hormati `prefers-reduced-motion: reduce` untuk gerak non-esensial.
- Jangan pakai `localStorage`/`sessionStorage` untuk data sensitif.

### Rujukan

- [`docs/design.md`](docs/design.md) — token visual, komponen, layout (kanonik).
- [`docs/ui-ux-modern.md`](docs/ui-ux-modern.md) — alur dan perilaku UX.
- [`docs/anti-slop.md`](docs/anti-slop.md) — batas kualitas implementasi.
- [`docs/prd.md`](docs/prd.md) — kebutuhan fitur dan acceptance criteria.
- [`docs/V2-CONTRACT.md`](docs/V2-CONTRACT.md) — guardrail refactor v2.0.

---

## Bagian 2 — Design system kanonik (arsip docs/design.md)

## Design System — SMA Terpadu Al-Mu'min

> Dokumen ini adalah acuan visual kanonik untuk website sekolah dan portal CBT SMA Terpadu Al-Mu'min. Brand/nama sekolah/aplikasi di UI harus berasal dari pengaturan sistem, bukan hardcode contoh.

### 1. Arah visual

**Karakter:** modern, tenang, profesional, ramah untuk lingkungan sekolah, dan mengutamakan keterbacaan.

**Acuan visual yang dipertahankan dari referensi:**

- Landing page dengan latar mint lembut, headline besar, navigasi ringkas, dan dua CTA.
- Admin app dengan sidebar kiri, topbar tipis, area konten terang, kartu statistik, dan tabel data.
- Aksen hijau tua untuk navigasi/aksi utama dan hijau emerald untuk aksi positif.
- Modal dengan header hijau, isi putih, form berjarak lega, dan satu CTA utama.
- Konten memakai white space dan hierarki judul yang jelas.

**Yang tidak diadopsi:** teks brand contoh, data demo yang seolah-olah nyata, blur berlebihan, bayangan berat, serta penggunaan warna aksen tanpa makna.

### 2. Prinsip desain

1. **Clarity first:** label, status, dan tindakan harus mudah dipahami tanpa menebak.
2. **Task-oriented:** halaman berorientasi pada tugas pengguna, bukan dekorasi.
3. **Consistent:** pola tabel, form, dialog, badge status, dan navigasi berulang menggunakan aturan yang sama.
4. **Responsive by default:** layout menyesuaikan perangkat, bukan sekadar mengecilkan desktop.
5. **Accessible:** warna bukan satu-satunya pembawa makna; fokus keyboard dan kontras dijaga.
6. **Trustworthy:** data demo diberi label, angka berasal dari backend, dan indikator keamanan disampaikan dengan istilah yang proporsional.

### 3. Identitas produk

- Nama produk di repo: **SMA Terpadu Al-Mu'min** (website sekolah + CBT).
- Nama sekolah default untuk lingkungan implementasi: **SMA Terpadu Al-Mu'min**.
- Logo, favicon, nama sekolah, dan nama aplikasi dapat diganti melalui Pengaturan Sistem.
- Jangan menuliskan nama sekolah sebagai teks permanen di komponen jika nilainya seharusnya berasal dari `school_settings`.

### 4. Token warna

Gunakan CSS variables agar tema dapat dikonfigurasi. Nilai di bawah merupakan baseline; penyesuaian kontras harus diuji pada implementasi final.

| Token | Hex | Penggunaan |
|---|---|---|
| `--brand-900` | `#174B38` | Sidebar aktif, header modal, tombol utama |
| `--brand-800` | `#205C43` | Hover dan elemen brand |
| `--brand-700` | `#23734F` | Link/aksi utama |
| `--brand-500` | `#10B981` | Aksen emerald, sukses |
| `--brand-100` | `#DDF7EA` | Background highlight ringan |
| `--brand-50` | `#F0FBF5` | Area hero/section lembut |
| `--ink-900` | `#17212B` | Heading dan teks utama |
| `--ink-700` | `#344054` | Teks utama sekunder |
| `--ink-500` | `#667085` | Helper text, metadata |
| `--surface` | `#FFFFFF` | Card, modal, form |
| `--canvas` | `#F7F9FA` | Background aplikasi |
| `--border` | `#E5E9EC` | Border, divider, input |
| `--info` | `#2563EB` | Informasi |
| `--warning` | `#D97706` | Perhatian/indikator |
| `--danger` | `#DC2626` | Error, destructive action |
| `--success` | `#15803D` | Status berhasil |

#### 4.1 Aturan warna

- Tombol primary menggunakan brand-900 dengan teks putih.
- Aksi positif yang sekunder dapat menggunakan emerald.
- Tombol destructive memakai danger, bukan merah sebagai dekorasi.
- Badge status harus memakai label teks dan warna; jangan hanya mengandalkan titik warna.
- Background hijau sangat muda digunakan untuk area penekanan, bukan untuk seluruh layar.
- Pastikan teks kecil tetap memiliki kontras yang memadai.

### 5. Tipografi

**Font utama:** Inter atau font sans-serif sistem yang setara. Jika font eksternal digunakan, sediakan fallback dan jangan membuat aplikasi gagal saat font tidak termuat.

| Elemen | Desktop | Mobile | Weight |
|---|---:|---:|---|
| H1 landing | 48–64 px | 36–42 px | 700–800 |
| H1 halaman | 28–32 px | 24–28 px | 700 |
| H2 section | 20–24 px | 18–22 px | 650–700 |
| Body | 15–16 px | 14–16 px | 400 |
| Label | 13–14 px | 13–14 px | 500–600 |
| Helper/meta | 12–13 px | 12–13 px | 400–500 |
| Button | 14–15 px | 14–16 px | 600 |

Hindari font display yang terlalu bulat untuk seluruh UI. Gunakan display yang kuat hanya pada headline landing jika dibutuhkan.

### 6. Spacing, radius, dan elevation

| Token | Nilai | Penggunaan |
|---|---:|---|
| `space-1` | 4 px | Jarak mikro |
| `space-2` | 8 px | Jarak ikon/label |
| `space-3` | 12 px | Jarak kontrol rapat |
| `space-4` | 16 px | Padding standar |
| `space-5` | 20 px | Antar elemen form |
| `space-6` | 24 px | Padding card |
| `space-8` | 32 px | Jarak antar section |
| `space-10` | 40 px | Jarak section besar |
| `radius-sm` | 8 px | Input kecil, badge |
| `radius-md` | 12 px | Tombol, field |
| `radius-lg` | 18 px | Card, panel |
| `radius-xl` | 24 px | Hero card/modal besar |

Gunakan border tipis untuk pemisahan. Shadow sangat halus, hanya untuk card yang perlu naik dari canvas, dropdown, modal, atau popover. Hindari shadow pada setiap elemen.

### 7. Grid dan layout

#### 7.1 Admin shell

- Sidebar desktop: lebar 248–280 px; dapat diciutkan menjadi icon rail.
- Topbar: tinggi 64–72 px; menampung tanggal/konteks, breadcrumb atau judul ringkas, dan menu akun.
- Main content: max width 1600 px; padding desktop 32–40 px, tablet 24 px, mobile 16 px.
- Dashboard: grid 3 kolom untuk desktop lebar, 2 kolom untuk tablet, 1 kolom untuk mobile.
- Tabel: horizontal scroll terkontrol pada layar sempit; identitas dan aksi penting tetap mudah dicapai.

#### 7.2 Student shell

- Minimalkan navigasi global saat ujian berjalan.
- Header ujian selalu menampilkan nama ujian/mapel, identitas peserta yang relevan, status penyimpanan, dan timer.
- Area soal menjadi fokus utama.
- Navigasi nomor soal berada di panel samping pada desktop dan drawer/accordion pada mobile.
- Tombol submit dipisahkan dari tombol navigasi soal dan selalu memerlukan konfirmasi.

#### 7.3 Landing page

- Header logo/nama aplikasi di kiri; tautan Tentang/Fitur/FAQ dan CTA Login Siswa/Panel Admin di kanan.
- Hero dua kolom: headline dan deskripsi di kiri; mockup aplikasi/ilustrasi produk di kanan.
- Background mint lembut dengan gradient tipis; konten tetap kontras.
- Section manfaat, alur singkat, FAQ, dan footer.

### 8. Komponen UI

#### 8.1 Buttons

Varian: `primary`, `secondary`, `outline`, `ghost`, `danger`, `link`.

- Primary hanya satu per panel/dialog bila memungkinkan.
- Selalu tampilkan state hover, focus-visible, active, disabled, dan loading.
- Tombol icon-only harus memiliki accessible name dan tooltip yang jelas.
- Label menjelaskan tindakan: “Simpan Data”, “Terbitkan Ujian”, “Cabut Token”, bukan “OK” untuk semua konteks.

#### 8.2 Form controls

- Label berada di atas input, bukan placeholder sebagai label.
- Tampilkan tanda wajib pada label jika dibutuhkan.
- Helper text menjelaskan format atau dampak.
- Error ditempatkan dekat field dan diringkas di bagian atas untuk form panjang.
- Input tinggi baseline 44–48 px.
- Password mempunyai show/hide control yang dapat diakses keyboard.

#### 8.3 Cards dan metric cards

- Metric card menampilkan nama metrik, nilai, dan konteks waktu/filter bila relevan.
- Ikon hanya mendukung pemahaman, bukan menggantikan label.
- Maksimal 4–6 metrik utama di dashboard agar tidak menjadi dinding angka.
- Jangan membuat metrik yang belum didukung data backend.

#### 8.4 Tables

- Kolom utama: identitas, konteks, status, waktu/metadata relevan, aksi.
- Header tabel ringkas dan konsisten.
- Tampilkan hasil pencarian, filter aktif, total data, dan pagination.
- Aksi edit/hapus mempunyai label accessible; hapus memerlukan konfirmasi.
- Pada mobile, gunakan card row atau scroll container dengan kolom prioritas.

#### 8.5 Dialog dan modal

- Ukuran small 360–440 px; medium 520–640 px; large 720–900 px.
- Header jelas, tombol close, body dengan scroll internal untuk form panjang, footer action konsisten.
- Tutup melalui tombol close dan Escape jika tidak sedang memproses.
- Konfirmasi destructive menjelaskan objek dan konsekuensi.
- Hindari dialog bertingkat.

#### 8.6 Status badges

Status standar: Draft, Terjadwal, Berlangsung, Selesai, Diarsipkan, Aktif, Nonaktif, Perlu Review, Gagal.

Gunakan label yang konsisten dan jangan menciptakan sinonim status yang membingungkan.

### 9. Navigasi dan information architecture

```text
SMA Terpadu Al-Mu'min
├── Dashboard
├── Data Master
│   ├── Data Siswa
│   ├── Data Guru
│   ├── Jurusan/Program
│   ├── Data Kelas
│   └── Mata Pelajaran
├── Manajemen Ujian
│   ├── Bank Soal
│   ├── Jadwal Ujian
│   ├── Monitoring
│   └── Absensi
├── Laporan
│   ├── Hasil Ujian
│   └── Analisis Soal
└── Pengaturan
    ├── Identitas Sekolah
    ├── Tampilan/Branding
    ├── Pengguna dan Hak Akses
    └── Sistem dan Maintenance
```

Navigasi guru dan siswa harus difilter sesuai izin. Siswa tidak boleh melihat menu admin melalui perubahan DOM atau URL.

### 10. Iconography

- Pilih satu keluarga ikon (Lucide atau setara) dan gunakan secara konsisten.
- Gunakan ukuran 16 px untuk ikon inline, 18–20 px untuk navigasi, dan 24 px untuk ilustrasi metrik.
- Jangan mencampur emoji dengan ikon UI inti.
- Ikon aksi berbahaya harus disertai nama/tooltip dan konfirmasi.

### 11. Gambar dan media

- Rasio dan ukuran gambar disesuaikan dengan konteks.
- Gambar soal diberi preview dan teks alternatif bila relevan.
- Kompres gambar dan batasi ukuran upload.
- Nama file acak; jangan menggunakan nama siswa atau informasi sensitif pada nama file.
- File privat dilayani melalui controller yang memvalidasi sesi/izin, bukan URL publik langsung.

### 12. Motion

- Durasi transisi umum: 120–200 ms.
- Gunakan motion untuk perubahan state, drawer, dropdown, dan dialog.
- Tidak ada animasi loop yang mengganggu selama ujian.
- Hormati `prefers-reduced-motion`.
- Loading state harus menjelaskan pekerjaan yang sedang berlangsung; jangan memblokir halaman tanpa alasan.

### 13. Responsive breakpoints

| Breakpoint | Lebar | Perilaku |
|---|---:|---|
| Mobile | < 640 px | Sidebar menjadi drawer; satu kolom; action stack; form full width |
| Tablet | 640–1023 px | Sidebar collapsed/drawer; grid 2 kolom; tabel dengan kolom prioritas |
| Desktop | 1024–1279 px | Sidebar tetap/collapsible; grid 2–3 kolom |
| Wide | >= 1280 px | Sidebar penuh; konten dibatasi max width; grid 3 kolom |

Uji juga lebar 360 px, 390 px, 768 px, 1024 px, 1366 px, dan 1920 px.

### 14. Theme tokens — CSS baseline

```css
:root {
  --brand-900: #174b38;
  --brand-800: #205c43;
  --brand-700: #23734f;
  --brand-500: #10b981;
  --brand-100: #ddf7ea;
  --brand-50: #f0fbf5;
  --ink-900: #17212b;
  --ink-700: #344054;
  --ink-500: #667085;
  --surface: #ffffff;
  --canvas: #f7f9fa;
  --border: #e5e9ec;
  --danger: #dc2626;
  --warning: #d97706;
  --success: #15803d;
  --radius-control: 12px;
  --radius-card: 18px;
  --shadow-card: 0 1px 2px rgb(16 24 40 / 5%);
}

html { color-scheme: light; }
body {
  color: var(--ink-900);
  background: var(--canvas);
  font-family: Inter, ui-sans-serif, system-ui, sans-serif;
}
:focus-visible {
  outline: 3px solid rgb(16 185 129 / 35%);
  outline-offset: 2px;
}
```

### 15. Design QA checklist

- [ ] Nama produk, logo, nama sekolah, dan favicon diambil dari pengaturan.
- [ ] Layout konsisten di semua halaman admin.
- [ ] Tabel mempunyai pencarian/filter/pagination bila dataset besar.
- [ ] Setiap form memiliki label, validasi, helper text, dan state submit.
- [ ] Setiap halaman memiliki empty, loading, error, dan success state.
- [ ] Kontras dan focus-visible dapat digunakan dengan keyboard.
- [ ] Layout berfungsi pada mobile tanpa horizontal overflow yang tidak perlu.
- [ ] Tidak ada angka, chart, tombol, atau tautan yang hanya dekoratif.
- [ ] Halaman ujian memprioritaskan keterbacaan, autosave state, dan timer.
- [ ] Istilah monitoring tidak menyatakan dugaan sebagai bukti kecurangan.

---

## Bagian 3 — Spesifikasi UX operasional (arsip docs/ui-ux-modern.md)

## UI/UX Modern Specification — Nama Aplikasi

Dokumen ini berisi arahan implementasi UX yang lebih operasional daripada design tokens. Gunakan bersama `design.md` untuk membangun setiap halaman.

### 1. Tujuan pengalaman pengguna

- Admin dapat menemukan data dan tindakan utama tanpa harus mengingat lokasi menu.
- Guru dapat membuat ujian dari bank soal tanpa mengulang pengisian data yang sudah tersedia.
- Siswa dapat memahami ujian yang tersedia, mengerjakan soal, dan mengetahui apakah jawaban sudah tersimpan.
- Pengawas dapat memantau status peserta tanpa harus membuka setiap sesi satu per satu.
- Semua pengguna memperoleh feedback yang jelas setelah sebuah tindakan.

### 2. Struktur aplikasi

#### 2.1 Public landing

1. Navbar: logo, nama aplikasi, Tentang, Fitur, FAQ, Login Siswa, Panel Admin.
2. Hero: headline manfaat sistem, ringkasan, CTA utama "Masuk ke Portal Siswa", CTA sekunder "Lihat Fitur".
3. Feature strip: bank soal, manajemen ujian, monitoring, laporan.
4. Alur penggunaan: persiapan guru/admin -> siswa mengerjakan -> hasil direkap.
5. FAQ: token, jadwal, perangkat, gangguan koneksi, hasil ujian.
6. Footer: identitas sekolah, kontak resmi, versi aplikasi.

Jangan tampilkan data operasional yang memerlukan login pada landing page.

#### 2.2 Login

- Tampilkan identitas aplikasi dan sekolah.
- Sediakan field username/NISN sesuai kebijakan akun sekolah dan password.
- Role dapat dikenali dari akun di server; hindari dropdown role yang menjadi sumber otorisasi.
- Berikan pesan gagal generik untuk mencegah enumerasi akun.
- Tampilkan status maintenance jika login dinonaktifkan.
- Sediakan indikator show/hide password dan label aksesibel.

#### 2.3 Admin/Guru application shell

```text
+-----------------------------------------------------------------+
| Logo + Nama Aplikasi        Konteks/Tanggal     Akun + Pengaturan |
+----------------+------------------------------------------------+
| Profil/Role    | Breadcrumb                                      |
|                | Judul halaman + deskripsi       [Primary Action] |
| Dashboard      |                                                |
| Data Master    | Filter / Search / Toolbar                       |
| Manajemen Ujian|                                                |
| Laporan        | Tabel / Form / Content Panel                     |
| Pengaturan     |                                                |
|                | Pagination / Summary                             |
+----------------+------------------------------------------------+
```

- Sidebar desktop tetap terlihat; pada mobile menjadi drawer.
- Menu aktif memiliki indikator visual yang jelas.
- Menu expandable menyimpan status buka/tutup selama navigasi bila memungkinkan.
- Topbar tidak mengambil ruang vertikal berlebihan.
- Judul halaman dan deskripsi berada di atas konten.
- Primary action berada di kanan judul pada desktop; pada mobile bisa full width atau masuk toolbar.

### 3. Dashboard

#### Admin

Metrik yang disarankan:

- Total siswa aktif.
- Total guru aktif.
- Total kelas aktif.
- Total soal aktif.
- Ujian berlangsung/terjadwal.
- Perlu ditinjau (misalnya sesi yang ditandai review), hanya jika query dan definisinya jelas.

Komposisi:

1. Greeting singkat dengan identitas akun.
2. Filter tahun ajaran/periode bila metrik bergantung waktu.
3. 4–6 metric cards.
4. Panel jadwal ujian terdekat.
5. Panel aktivitas terbaru atau informasi sistem.

Hindari grafik besar bila dashboard belum memiliki kebutuhan analisis yang kuat.

#### Guru

- Ujian yang dibuat/ditugaskan.
- Jadwal terdekat.
- Ringkasan hasil kelas/mapel.
- Bank soal milik/akses guru.

#### Siswa

- Sapaan nama siswa dan identitas kelas.
- Daftar ujian tersedia, terjadwal, berlangsung, dan selesai.
- Status tiap ujian: belum mulai, dapat dimulai, sedang berlangsung, selesai, atau ditutup.
- Informasi token dan instruksi ditampilkan sesuai kebijakan sekolah.

### 4. Data master

Halaman data siswa/guru/kelas/mapel/jurusan menggunakan pola yang sama.

#### Layout

- Page title dan deskripsi singkat.
- Toolbar: search, filter kelas/tahun ajaran/status, tombol Import, tombol Tambah.
- Summary: total data sesuai filter.
- Table: kolom paling penting berada di kiri; aksi di kanan.
- Pagination: pilihan 10/25/50/100 per halaman dan informasi rentang.

#### Contoh tabel siswa

| Kolom | Detail |
|---|---|
| NIS/NISN | Gunakan identifier sekolah sesuai aturan |
| Nama siswa | Teks utama |
| Kelas | Nama kelas aktif |
| Username | Hanya jika diperlukan untuk admin |
| Status | Aktif/Nonaktif |
| Aksi | Detail/Edit/Nonaktifkan |

Jangan menampilkan password, password default, atau token login pada tabel.
Pengecualian: kolom **Password** di portal admin (Data Siswa/Data Guru) sengaja
disediakan agar admin bisa memberitahukan password kepada akun yang lupa. Nilainya
disamarkan sampai tombol **Tampilkan** ditekan dan tidak tersedia di portal siswa/guru.

#### Tambah/edit data

- Modal kecil untuk form 2–4 field.
- Halaman penuh atau modal besar untuk form panjang.
- Tampilkan field wajib secara konsisten.
- Untuk relasi kelas/mapel, sediakan pencarian pada dropdown bila jumlah opsi besar.
- Saat menyimpan, tombol berubah menjadi loading dan tidak bisa ditekan berulang.

### 5. Import data

Import berjalan dua tahap: **pratinjau/validasi** lalu **konfirmasi simpan**.
Jangan mengubah database sebelum pengguna meninjau ringkasan.

#### Tahap 1 — Unggah & pratinjau

- Gunakan template resmi sesuai jenis data (siswa, guru, kelas, mapel, jurusan, soal).
- Tampilkan format yang didukung, batas ukuran/baris, dan dropzone + input file biasa.
- Sistem memvalidasi header/kolom wajib; baris bermasalah ditandai, bukan disimpan diam-diam.
- Pratinjau menampilkan total baris, valid, warning/error, dan alasan per baris.

#### Tahap 2 — Konfirmasi simpan

- Simpan hanya baris valid sesuai strategi yang ditampilkan (lewati duplikat/error).
- Tampilkan hasil: berhasil, dilewati, gagal; sediakan detail error yang bisa diaudit.
- Untuk import soal Word/Excel, dukung status **Perlu perbaikan** (
eeds_fix) dan
  edit manual sebelum commit, sesuai aturan P2.2.

Untuk bank soal, preview harus menunjukkan mapel, tipe soal, ringkasan pertanyaan, opsi, kunci, dan bobot tanpa membocorkan kunci ke siswa.

### 6. Bank soal

#### Daftar soal

- Filter mapel, tipe soal, pembuat, tingkat kesulitan, dan status.
- Search pada teks pertanyaan.
- Tampilkan mapel, cuplikan soal, tipe, bobot, tingkat kesulitan, status, dan aksi.
- Kunci jawaban tidak harus ditampilkan pada tabel umum; tampilkan hanya kepada role yang berwenang.
- Gunakan pagination server-side.

#### Editor soal

- Field mapel dan tipe soal di bagian atas.
- Editor teks soal dengan dukungan gambar.
- Bagian opsi diberi label A/B/C/D dan kontrol radio untuk satu jawaban benar.
- Bobot dan tingkat kesulitan berada pada panel pengaturan.
- Pembahasan opsional berada di bagian terpisah.
- Preview siswa menunjukkan tampilan soal tanpa kunci jawaban.
- Simpan sebagai draft atau aktifkan sesuai izin.

#### Penghapusan

Jika soal telah digunakan, utamakan nonaktifkan/arsipkan. Berikan informasi bahwa snapshot historis tetap disimpan untuk menjaga hasil ujian.

### 7. Manajemen ujian

#### Daftar jadwal

- Tab/filters: Draft, Akan Datang, Berlangsung, Selesai, Diarsipkan.
- Kolom: nama ujian, mapel, kelas, waktu, durasi, jumlah soal, status, aksi.
- Tampilkan zona waktu sekolah.
- Aksi yang tersedia tergantung status dan izin.

#### Wizard pembuatan ujian

1. **Informasi:** judul, mapel, instruksi, pembuat.
2. **Peserta:** pilih kelas/kelompok siswa.
3. **Soal:** pilih dari bank soal, tentukan jumlah dan bobot.
4. **Pengaturan:** durasi, jendela waktu, randomisasi, hasil/pembahasan.
5. **Review:** ringkasan konfigurasi dan pemeriksaan validasi.
6. **Publikasi:** publish dan terbitkan token secara terpisah agar tindakan tidak tercampur.

Tampilkan progress stepper. Pengguna dapat kembali mengubah langkah sebelumnya tanpa kehilangan data.

#### Token

- Token asli hanya terlihat saat dibuat atau diterbitkan ulang.
- Tampilkan status aktif/dicabut/kedaluwarsa, masa berlaku, batas pemakaian, dan jumlah penggunaan.
- Sediakan tombol salin dengan feedback "Token disalin".
- Jangan tampilkan hash token di UI.

### 8. Portal ujian siswa

#### 8.1 Sebelum memulai

Tampilkan:

- Nama ujian dan mata pelajaran.
- Kelas dan identitas peserta.
- Jadwal, durasi, dan jumlah soal.
- Instruksi penting termasuk kebijakan penyimpanan jawaban.
- Pemeriksaan kesiapan dasar: koneksi, browser yang didukung, dan ruang layar.
- Tombol mulai hanya aktif jika jadwal/token/eligibility terpenuhi.

Jangan meminta izin kamera/mikrofon karena bukan bagian dari kebutuhan inti sistem.

#### 8.2 Layout desktop saat ujian

```text
+----------------------------------------------------------------+
| Portal CBT | Ujian: Informatika               Sisa waktu 01:24:35|
| Peserta: Nama Siswa · XII ...                 Status: Tersimpan  |
+---------------------------------------+------------------------+
|                                       | Navigasi Soal           |
|  Soal 08                              | [01][02][03][04][05]    |
|  Teks pertanyaan ...                  | [06][07][08][09][10]    |
|                                       |                         |
|  ○ A. Opsi jawaban pertama            | Legenda:                |
|  ○ B. Opsi jawaban kedua              | Belum dijawab           |
|  ○ C. Opsi jawaban ketiga             | Sudah dijawab           |
|  ○ D. Opsi jawaban keempat            | Ditandai                |
|                                       |                         |
| [Sebelumnya] [Tandai] [Selanjutnya]   | [Selesaikan Ujian]      |
+---------------------------------------+------------------------+
```

#### 8.3 Layout mobile

- Header ringkas berisi nama ujian dan timer.
- Status autosave selalu terlihat, tetapi tidak menutupi soal.
- Navigasi soal menjadi drawer atau panel expandable.
- Tombol Sebelumnya/Selanjutnya mudah disentuh dan tidak saling berdekatan dengan tombol Selesaikan.
- Area jawaban menggunakan ukuran tap target minimal sekitar 44 px.
- Jangan memaksa siswa melakukan scroll horizontal.

#### 8.4 Timer

- `ends_at` dihitung server dan menjadi sumber kebenaran.
- Frontend melakukan sinkronisasi berkala dengan endpoint state.
- Timer UI hanya menampilkan perhitungan dari sisa waktu server terakhir yang diterima.
- Setelah tab kembali aktif, lakukan sinkronisasi ulang.
- Ketika waktu habis, disable perubahan jawaban dan panggil finalisasi server.
- Tampilkan peringatan waktu secara proporsional; jangan menggunakan animasi berkedip yang mengganggu.

#### 8.5 Autosave

Status yang wajib dibedakan:

- `Belum ada perubahan`.
- `Menyimpan...`.
- `Tersimpan` dengan waktu konfirmasi.
- `Gagal menyimpan` dengan tindakan coba lagi.
- `Koneksi terputus` dengan penjelasan bahwa perubahan lokal belum terkonfirmasi.

Gunakan request id/idempotency strategy atau urutan versi jawaban untuk mencegah request terlambat menimpa jawaban yang lebih baru. Jangan menampilkan centang "Tersimpan" hanya karena fungsi fetch berhasil dipanggil; periksa respons server.

#### 8.6 Submit ujian

- Buka dialog ringkasan: jumlah dijawab, belum dijawab, dan ditandai.
- Jelaskan bahwa setelah dikirim, jawaban tidak dapat diubah.
- Tombol utama "Kirim Jawaban" dan tombol sekunder "Periksa Kembali".
- Setelah server mengonfirmasi, tampilkan bukti status selesai/nomor bukti bila disediakan.
- Refresh setelah submit tidak boleh membuat sesi baru.

### 9. Monitoring pengawas

#### Daftar peserta

Kolom yang disarankan:

- Nama/NIS siswa.
- Kelas.
- Status sesi.
- Waktu mulai.
- Sisa waktu atau waktu submit.
- Jumlah jawaban tersimpan.
- Jumlah indikator browser.
- Status review.

Filter: kelas, status sesi, indikator event, dan status review.

#### Detail peserta

- Ringkasan status sesi.
- Kronologi event berurutan berdasarkan waktu server.
- Catatan pengawas.
- Riwayat check-in/absensi.
- Tindakan yang diizinkan berdasarkan role.

Gunakan copy yang netral: "3 indikator perpindahan fokus tercatat", bukan "Siswa curang". Beri catatan bahwa event dapat terjadi karena notifikasi, perpindahan aplikasi yang sah, atau perilaku browser/perangkat.

### 10. Laporan dan analisis

#### Hasil ujian

- Filter ujian, mapel, kelas, rentang tanggal, status penilaian.
- Tabel nilai dengan nama siswa, kelas, nilai, benar, salah, kosong, dan status.
- Detail siswa menampilkan hasil per soal hanya setelah kebijakan publikasi mengizinkan.
- Nilai esai yang belum diperiksa tampil sebagai "Belum dinilai", bukan 0.

#### Analisis soal

- Jumlah peserta yang menjawab.
- Persentase benar/salah/kosong per soal.
- Filter berdasarkan kelas atau kelompok.
- Tampilkan kunci hanya kepada guru/admin berizin.
- Hindari chart apabila data tidak cukup atau hasilnya tidak menambah informasi dibanding tabel.

#### PDF

- Header sekolah dan logo.
- Nama ujian, mapel, kelas, tanggal pelaksanaan.
- Waktu pembuatan laporan dan filter.
- Tabel hasil dengan format angka konsisten.
- Footer halaman dan penanda dokumen bila diperlukan.

### 11. Pengaturan sistem

Kelompokkan pengaturan berdasarkan tujuan:

1. **Identitas:** nama sekolah, nama aplikasi, logo, favicon.
2. **Tampilan:** warna brand dan tema.
3. **Ujian:** nilai default durasi dan kebijakan terkait bila diperlukan.
4. **Maintenance:** aktif/nonaktif, pesan maintenance, pengecualian admin.
5. **Keamanan:** kebijakan session, rate limit, retensi log (hanya untuk role khusus).

Perubahan identitas dan tema memerlukan preview sebelum disimpan. Mode maintenance harus memiliki konfirmasi dan tidak boleh mengunci admin tanpa mekanisme pemulihan.

### 12. Accessibility dan usability

- Semua fungsi utama dapat dijalankan menggunakan keyboard.
- Focus ring terlihat dan tidak dihapus.
- Modal mengelola focus trap, Escape, dan pengembalian fokus ke pemicu.
- Form mempunyai label eksplisit, error yang terhubung ke field, dan pesan yang dapat dibaca screen reader.
- Jangan menyampaikan status hanya dengan warna.
- Kontras teks dan kontrol diuji; targetkan WCAG 2.2 AA untuk komponen utama.
- Sediakan ukuran teks yang nyaman dan jangan merapatkan baris soal.
- Hindari auto-refresh halaman ujian yang dapat menghilangkan konteks siswa.

### 13. UX untuk error dan gangguan

| Kondisi | Pesan/aksi UI |
|---|---|
| Token tidak valid | "Token tidak valid atau tidak berlaku. Periksa kembali kepada pengawas." |
| Ujian belum dibuka | Tampilkan waktu mulai sesuai zona waktu sekolah |
| Ujian sudah ditutup | Jelaskan bahwa jadwal berakhir dan arahkan ke admin/guru |
| Sesi sedang aktif di perangkat lain | Tampilkan kebijakan resume/akses dan minta bantuan pengawas; jangan membuat sesi baru |
| Jawaban gagal tersimpan | Tampilkan nomor soal, waktu percobaan, dan tombol coba lagi |
| Koneksi terputus | Tampilkan status offline dan jangan mengklaim jawaban tersimpan |
| Waktu habis | Jelaskan bahwa server menutup sesi dan tampilkan status proses finalisasi |
| PDF gagal dibuat | Sediakan alasan umum, request ID/log untuk admin, dan tombol coba ulang |
| Import gagal sebagian | Tampilkan ringkasan dan file baris error |

### 14. Microcopy standar

| Konteks | Copy |
|---|---|
| Simpan | "Simpan Data" |
| Import | "Import dari Excel" |
| Tambah | "Tambah Siswa" / "Tambah Soal" |
| Terbitkan | "Terbitkan Ujian" |
| Token | "Terbitkan Token" |
| Hapus | "Hapus Data" dengan konfirmasi spesifik |
| Loading | "Menyimpan..." / "Memproses import..." |
| Empty siswa | "Belum ada data siswa pada filter ini." |
| Empty jadwal | "Belum ada jadwal ujian yang tersedia." |
| Save success | "Jawaban berhasil disimpan." |
| Submit success | "Ujian berhasil dikirim." |

Jangan memakai istilah teknis database kepada siswa. Pesan teknis rinci dapat disimpan di log admin dengan request ID.

### 15. Analytics dan feedback produk

Event analitik yang boleh dipertimbangkan setelah kebijakan privasi ditetapkan:

- Login berhasil/gagal dalam agregat.
- Import dimulai/selesai dan jumlah baris berhasil/gagal.
- Ujian dipublikasikan.
- Sesi dimulai/selesai/timeout.
- Autosave berhasil/gagal dalam agregat.
- PDF berhasil/gagal.

Jangan mengumpulkan isi jawaban, password, token, teks sensitif, atau aktivitas pribadi yang tidak diperlukan ke analytics.

### 16. UX acceptance checklist

- [ ] Admin dapat menyelesaikan satu alur CRUD tanpa bantuan developer.
- [ ] Guru dapat membuat ujian dari bank soal dan mempublikasikannya.
- [ ] Siswa dapat memulai ujian, menjawab, refresh, dan melanjutkan sesi yang sama.
- [ ] Status autosave mudah dibedakan dan sesuai respons server.
- [ ] Timer tetap benar setelah refresh dan perubahan jam perangkat.
- [ ] Dialog submit menunjukkan jawaban yang belum terisi.
- [ ] Monitoring menampilkan event secara netral dan dapat ditinjau.
- [ ] Mobile layout dapat digunakan tanpa zoom atau scroll horizontal utama.
- [ ] Semua state penting (loading/empty/error/success/disabled) telah didesain.
- [ ] Navigasi keyboard dan focus-visible berfungsi.
- [ ] Tidak ada elemen dekoratif yang disangka sebagai kontrol aktif.

---

## Bagian 4 — Anti-slop guidelines (arsip docs/anti-slop.md)

## Anti-Slop Guidelines — Ujiantadz v2

Dokumen ini menjadi pagar mutu agar implementasi tidak berubah menjadi kumpulan layar generik, komponen dekoratif, atau kode yang tampak selesai tetapi tidak bekerja. Gunakan sebagai checklist untuk developer, reviewer, dan AI coding assistant.

### 1. Prinsip inti

**Bangun produk sekolah yang benar-benar dapat dipakai, bukan sekadar mockup yang terlihat meyakinkan.** Setiap elemen visual harus punya fungsi, setiap angka harus punya sumber data, dan setiap aksi harus menghasilkan perubahan yang terverifikasi.

### 2. Larangan pada UI

#### 2.1 Jangan membuat dashboard palsu

- Jangan hard-code angka “Total Siswa”, “Total Soal”, atau “Jadwal Aktif” pada dashboard produksi.
- Jangan menampilkan grafik dengan data acak atau angka contoh tanpa label “Data Demo”.
- Jangan membuat widget yang terlihat hidup tetapi tidak terhubung ke filter, periode, atau endpoint.
- Jangan menampilkan “100% aman”, “anti-cheat aktif penuh”, atau klaim absolut sejenis.

#### 2.2 Hindari dekorasi generik

- Jangan menaruh gradient besar di setiap card.
- Jangan memakai glassmorphism/blur sebagai default.
- Jangan membungkus setiap teks dalam pill atau badge.
- Jangan menggunakan terlalu banyak warna aksen dalam satu layar.
- Jangan menambah ikon pada setiap label jika tidak menambah makna.
- Jangan membuat setiap card memiliki shadow tebal dan radius ekstrem.
- Jangan menggunakan emoji sebagai ikon navigasi inti.

#### 2.3 Hindari layout template tanpa konteks

- Jangan mengganti tabel data akademik dengan card grid tanpa alasan.
- Jangan membuat sidebar berisi menu yang sama untuk semua role.
- Jangan menampilkan 8–12 kartu statistik hanya agar halaman terasa penuh.
- Jangan membuat modal untuk alur yang lebih tepat sebagai halaman penuh, misalnya wizard import besar.
- Jangan menyembunyikan informasi penting hanya untuk mempertahankan desain minimalis.

#### 2.4 Hindari copywriting kosong

Jangan gunakan teks seperti:

- “Welcome to your amazing dashboard.”
- “Manage everything seamlessly.”
- “Supercharge your productivity.”
- “Something went wrong” tanpa langkah berikutnya.
- Placeholder “Lorem ipsum” pada implementasi final.

Gunakan bahasa operasional sekolah yang spesifik: “Belum ada jadwal ujian untuk kelas ini”, “File berisi 12 baris yang perlu diperbaiki”, atau “Token berhasil diterbitkan”.

### 3. Semua komponen harus memiliki state lengkap

Setiap halaman atau komponen data harus memikirkan:

| State | Perilaku yang diwajibkan |
|---|---|
| Loading | Tampilkan skeleton/spinner yang proporsional dan cegah submit ganda |
| Success | Konfirmasi tindakan dan perbarui data yang relevan |
| Empty | Jelaskan mengapa kosong dan berikan CTA yang tepat bila berizin |
| Error | Jelaskan apa yang gagal dan cara pemulihan yang aman |
| Disabled | Jelaskan alasan kontrol tidak tersedia |
| Partial | Tampilkan hasil parsial dan baris yang gagal, bukan hanya “import gagal” |
| Offline/reconnecting | Tampilkan status koneksi dan status jawaban yang belum terkonfirmasi |

Jangan menyamakan “request sudah dikirim” dengan “data sudah tersimpan”. Untuk jawaban ujian, status tersimpan hanya diberikan setelah server mengonfirmasi.

### 4. Aturan interaksi

- Setiap tombol harus mempunyai aksi nyata atau tidak boleh ditampilkan.
- Tautan tidak boleh mengarah ke `#` atau halaman kosong sebagai placeholder produksi.
- Aksi berbahaya membutuhkan konfirmasi yang menyebut objek dan dampaknya.
- Tombol submit harus punya loading state dan perlindungan dari double click.
- Form harus mempertahankan input yang valid ketika ada kesalahan validasi.
- Filter dan pagination harus tercermin pada query server, bukan hanya menyembunyikan baris frontend.
- Tooltip tidak boleh menjadi satu-satunya tempat menyimpan informasi penting.
- Hindari toast yang hilang terlalu cepat; berikan cukup waktu membaca dan gunakan ringkasan persisten untuk error penting.

### 5. Aturan data dan konten

- Semua data yang terlihat harus berasal dari database atau diberi label sebagai data demo.
- Gunakan format tanggal Indonesia secara konsisten pada UI; timestamp internal disimpan dalam UTC.
- Gunakan istilah baku: siswa, guru, kelas, mata pelajaran, jadwal ujian, sesi, token, jawaban, nilai.
- Jangan menyebut peserta sebagai “user” di UI jika konteksnya jelas siswa.
- Jangan mengarang nama, NISN, nilai, jumlah peserta, status, atau log aktivitas.
- Hindari data pribadi yang tidak diperlukan pada tabel dan log.
- Tampilkan total hasil sesuai filter aktif agar angka tidak menyesatkan.

### 6. Aturan teknis anti-slop

#### 6.1 PHP dan arsitektur

- Jangan menaruh SQL, validasi bisnis, dan HTML dalam satu controller.
- Controller mengorkestrasi request; service menampung use case; repository/data access mengelola query bila kompleksitas sudah membutuhkannya.
- Jangan membuat abstraksi/factory generik untuk satu pemakaian yang sederhana.
- Gunakan dependency injection pada service kritis agar mudah diuji.
- Jangan menelan exception dengan `catch (Throwable) {}` kosong.
- Jangan memakai global mutable state untuk menyimpan user/session atau koneksi DB.
- Jangan menaruh kredensial database di source code atau repository.

#### 6.2 Database

- Gunakan foreign key, unique constraint, dan index sesuai pola akses.
- Jangan mengambil semua siswa/soal sekaligus untuk tabel dengan data besar.
- Hindari query N+1 pada halaman monitoring dan laporan.
- Gunakan transaksi untuk operasi multi-tabel yang harus atomik.
- Jangan menghapus permanen soal yang sudah menjadi snapshot sesi tanpa mempertimbangkan relasi dan histori.
- Simpan timestamp konsisten dalam UTC dan konversi ke zona waktu sekolah pada tampilan.

#### 6.3 API dan keamanan

- Semua endpoint mutasi harus memverifikasi autentikasi, role, ownership, CSRF (untuk session browser), dan validasi payload.
- Jangan mempercayai `student_id`, `score`, `ends_at`, `is_correct`, atau status dari browser.
- Jangan pernah mengirim kunci jawaban ke frontend siswa selama sesi aktif.
- Jangan mencatat password, token asli, session cookie, atau isi sensitif ke log.
- Batasi ukuran payload, upload, dan frekuensi request.
- Gunakan respons HTTP yang tepat; jangan mengembalikan HTTP 200 untuk semua kegagalan.

#### 6.4 JavaScript

- Jangan menggantungkan timer pada `setInterval` sebagai satu-satunya sumber kebenaran.
- Jangan memberi status “tersimpan” sebelum server mengonfirmasi.
- Jangan membuat event listener berulang setiap render tanpa cleanup.
- Jangan mengandalkan event browser sebagai satu-satunya bukti peserta meninggalkan ujian.
- Jangan menaruh secret atau kunci jawaban di bundle/frontend.
- Tangani request yang terlambat, gagal, berurutan terbalik, dan retry.

### 7. Standar khusus pelaksanaan ujian

1. **Server authoritative:** `ends_at` server menjadi sumber waktu final.
2. **Snapshot immutable:** urutan soal/opsi dan teks soal per sesi tidak berubah setelah ujian dimulai.
3. **Autosave terkonfirmasi:** UI membedakan belum disimpan, menyimpan, tersimpan, dan gagal.
4. **Retry aman:** endpoint jawaban dan submit harus idempotent.
5. **Kunci rahasia:** browser hanya menerima data yang diperlukan untuk mengerjakan.
6. **Monitoring manusia:** event `visibilitychange`, fullscreen, dan blur adalah indikator untuk review, bukan keputusan otomatis.
7. **Aksesibilitas:** jangan membuat fullscreen sebagai satu-satunya cara menggunakan sistem; sediakan alur pemulihan ketika browser menolak fullscreen.
8. **Klarifikasi:** kebijakan sekolah harus menyediakan cara meninjau kejadian yang dipicu oleh notifikasi sistem, perpindahan aplikasi yang tidak disengaja, atau keterbatasan perangkat.

### 8. Aturan kualitas import dan laporan

#### Import Excel

- Tampilkan nama file, jumlah baris, jumlah valid, jumlah gagal, dan alasan per baris.
- Sediakan template yang konsisten serta contoh data.
- Jangan langsung menyimpan semua baris sebelum validasi selesai.
- Terapkan strategi konflik eksplisit: skip, update, atau stop.
- Untuk operasi besar, gunakan batch/transaction yang terencana dan log import.

#### PDF

- PDF harus mencantumkan identitas sekolah, nama ujian, periode/tanggal, filter, waktu cetak, dan nomor halaman bila sesuai.
- Jangan mengarang total atau mengubah pembulatan nilai di lapisan tampilan.
- Untuk data yang tidak tersedia, tampilkan “Belum tersedia”, bukan nilai default yang menyesatkan.

### 9. Definition of quality

Pull request tidak boleh dianggap selesai hanya karena halaman tampil.

- [ ] Alur utama dapat diselesaikan tanpa manipulasi database manual.
- [ ] Semua aksi yang terlihat berfungsi.
- [ ] Semua input divalidasi di server.
- [ ] Endpoint privat diuji untuk role yang salah dan ownership yang salah.
- [ ] Ada loading, empty, error, success state.
- [ ] Tampilan diuji di ukuran desktop, tablet, dan mobile.
- [ ] Tidak ada data contoh yang menyamar sebagai data nyata.
- [ ] Tidak ada secret/kunci jawaban pada browser atau repository.
- [ ] Query yang sering dipakai sudah diperiksa dengan dataset representatif.
- [ ] Ada test untuk alur yang berisiko, terutama start session, autosave, timeout, dan submit.
- [ ] Dokumentasi dan migration diperbarui.

### 10. Instruksi singkat untuk AI coding assistant

Saat mengerjakan Ujiantadz v2:

- Baca `PRD.md`, `design.md`, dan `ui-ux-modern.md` sebelum mengubah alur produk atau antarmuka.
- Ikuti struktur MVC yang sudah ada; jangan mengganti stack tanpa alasan dan persetujuan.
- Periksa file yang ada sebelum membuat file baru agar tidak menduplikasi fitur.
- Implementasikan alur ujung-ke-ujung, termasuk validasi, error state, dan test.
- Pertahankan kompatibilitas dengan PHP 8.2+ dan MySQL/MariaDB.
- Jangan menambahkan data palsu, tombol dummy, chart dummy, atau klaim keamanan absolut.
- Laporkan secara eksplisit bagian yang belum diimplementasikan dan asumsi yang dibuat.
