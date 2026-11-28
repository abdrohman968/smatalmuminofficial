# Design System — Ujiantadz v2

> Dokumen ini menerjemahkan referensi visual yang dilampirkan menjadi sistem desain yang konsisten. Screenshot referensi menampilkan identitas contoh “Smart Belva”; identitas tersebut tidak dipakai sebagai nama produk. Brand aplikasi dan sekolah harus berasal dari pengaturan sistem.

## 1. Arah visual

**Karakter:** modern, tenang, profesional, ramah untuk lingkungan sekolah, dan mengutamakan keterbacaan.

**Acuan visual yang dipertahankan dari referensi:**

- Landing page dengan latar mint lembut, headline besar, navigasi ringkas, dan dua CTA.
- Admin app dengan sidebar kiri, topbar tipis, area konten terang, kartu statistik, dan tabel data.
- Aksen hijau tua untuk navigasi/aksi utama dan hijau emerald untuk aksi positif.
- Modal dengan header hijau, isi putih, form berjarak lega, dan satu CTA utama.
- Konten memakai white space dan hierarki judul yang jelas.

**Yang tidak diadopsi:** teks brand contoh, data demo yang seolah-olah nyata, blur berlebihan, bayangan berat, serta penggunaan warna aksen tanpa makna.

## 2. Prinsip desain

1. **Clarity first:** label, status, dan tindakan harus mudah dipahami tanpa menebak.
2. **Task-oriented:** halaman berorientasi pada tugas pengguna, bukan dekorasi.
3. **Consistent:** pola tabel, form, dialog, badge status, dan navigasi berulang menggunakan aturan yang sama.
4. **Responsive by default:** layout menyesuaikan perangkat, bukan sekadar mengecilkan desktop.
5. **Accessible:** warna bukan satu-satunya pembawa makna; fokus keyboard dan kontras dijaga.
6. **Trustworthy:** data demo diberi label, angka berasal dari backend, dan indikator keamanan disampaikan dengan istilah yang proporsional.

## 3. Identitas produk

- Nama default: **Ujiantadz v2**.
- Nama sekolah default untuk lingkungan implementasi: **SMA Terpadu Al-Mu'min**.
- Logo, favicon, nama sekolah, dan nama aplikasi dapat diganti melalui Pengaturan Sistem.
- Jangan menuliskan nama sekolah sebagai teks permanen di komponen jika nilainya seharusnya berasal dari `school_settings`.

## 4. Token warna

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

### 4.1 Aturan warna

- Tombol primary menggunakan brand-900 dengan teks putih.
- Aksi positif yang sekunder dapat menggunakan emerald.
- Tombol destructive memakai danger, bukan merah sebagai dekorasi.
- Badge status harus memakai label teks dan warna; jangan hanya mengandalkan titik warna.
- Background hijau sangat muda digunakan untuk area penekanan, bukan untuk seluruh layar.
- Pastikan teks kecil tetap memiliki kontras yang memadai.

## 5. Tipografi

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

## 6. Spacing, radius, dan elevation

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

## 7. Grid dan layout

### 7.1 Admin shell

- Sidebar desktop: lebar 248–280 px; dapat diciutkan menjadi icon rail.
- Topbar: tinggi 64–72 px; menampung tanggal/konteks, breadcrumb atau judul ringkas, dan menu akun.
- Main content: max width 1600 px; padding desktop 32–40 px, tablet 24 px, mobile 16 px.
- Dashboard: grid 3 kolom untuk desktop lebar, 2 kolom untuk tablet, 1 kolom untuk mobile.
- Tabel: horizontal scroll terkontrol pada layar sempit; identitas dan aksi penting tetap mudah dicapai.

### 7.2 Student shell

- Minimalkan navigasi global saat ujian berjalan.
- Header ujian selalu menampilkan nama ujian/mapel, identitas peserta yang relevan, status penyimpanan, dan timer.
- Area soal menjadi fokus utama.
- Navigasi nomor soal berada di panel samping pada desktop dan drawer/accordion pada mobile.
- Tombol submit dipisahkan dari tombol navigasi soal dan selalu memerlukan konfirmasi.

### 7.3 Landing page

- Header logo/nama aplikasi di kiri; tautan Tentang/Fitur/FAQ dan CTA Login Siswa/Panel Admin di kanan.
- Hero dua kolom: headline dan deskripsi di kiri; mockup aplikasi/ilustrasi produk di kanan.
- Background mint lembut dengan gradient tipis; konten tetap kontras.
- Section manfaat, alur singkat, FAQ, dan footer.

## 8. Komponen UI

### 8.1 Buttons

Varian: `primary`, `secondary`, `outline`, `ghost`, `danger`, `link`.

- Primary hanya satu per panel/dialog bila memungkinkan.
- Selalu tampilkan state hover, focus-visible, active, disabled, dan loading.
- Tombol icon-only harus memiliki accessible name dan tooltip yang jelas.
- Label menjelaskan tindakan: “Simpan Data”, “Terbitkan Ujian”, “Cabut Token”, bukan “OK” untuk semua konteks.

### 8.2 Form controls

- Label berada di atas input, bukan placeholder sebagai label.
- Tampilkan tanda wajib pada label jika dibutuhkan.
- Helper text menjelaskan format atau dampak.
- Error ditempatkan dekat field dan diringkas di bagian atas untuk form panjang.
- Input tinggi baseline 44–48 px.
- Password mempunyai show/hide control yang dapat diakses keyboard.

### 8.3 Cards dan metric cards

- Metric card menampilkan nama metrik, nilai, dan konteks waktu/filter bila relevan.
- Ikon hanya mendukung pemahaman, bukan menggantikan label.
- Maksimal 4–6 metrik utama di dashboard agar tidak menjadi dinding angka.
- Jangan membuat metrik yang belum didukung data backend.

### 8.4 Tables

- Kolom utama: identitas, konteks, status, waktu/metadata relevan, aksi.
- Header tabel ringkas dan konsisten.
- Tampilkan hasil pencarian, filter aktif, total data, dan pagination.
- Aksi edit/hapus mempunyai label accessible; hapus memerlukan konfirmasi.
- Pada mobile, gunakan card row atau scroll container dengan kolom prioritas.

### 8.5 Dialog dan modal

- Ukuran small 360–440 px; medium 520–640 px; large 720–900 px.
- Header jelas, tombol close, body dengan scroll internal untuk form panjang, footer action konsisten.
- Tutup melalui tombol close dan Escape jika tidak sedang memproses.
- Konfirmasi destructive menjelaskan objek dan konsekuensi.
- Hindari dialog bertingkat.

### 8.6 Status badges

Status standar: Draft, Terjadwal, Berlangsung, Selesai, Diarsipkan, Aktif, Nonaktif, Perlu Review, Gagal.

Gunakan label yang konsisten dan jangan menciptakan sinonim status yang membingungkan.

## 9. Navigasi dan information architecture

```text
Ujiantadz v2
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

## 10. Iconography

- Pilih satu keluarga ikon (Lucide atau setara) dan gunakan secara konsisten.
- Gunakan ukuran 16 px untuk ikon inline, 18–20 px untuk navigasi, dan 24 px untuk ilustrasi metrik.
- Jangan mencampur emoji dengan ikon UI inti.
- Ikon aksi berbahaya harus disertai nama/tooltip dan konfirmasi.

## 11. Gambar dan media

- Rasio dan ukuran gambar disesuaikan dengan konteks.
- Gambar soal diberi preview dan teks alternatif bila relevan.
- Kompres gambar dan batasi ukuran upload.
- Nama file acak; jangan menggunakan nama siswa atau informasi sensitif pada nama file.
- File privat dilayani melalui controller yang memvalidasi sesi/izin, bukan URL publik langsung.

## 12. Motion

- Durasi transisi umum: 120–200 ms.
- Gunakan motion untuk perubahan state, drawer, dropdown, dan dialog.
- Tidak ada animasi loop yang mengganggu selama ujian.
- Hormati `prefers-reduced-motion`.
- Loading state harus menjelaskan pekerjaan yang sedang berlangsung; jangan memblokir halaman tanpa alasan.

## 13. Responsive breakpoints

| Breakpoint | Lebar | Perilaku |
|---|---:|---|
| Mobile | < 640 px | Sidebar menjadi drawer; satu kolom; action stack; form full width |
| Tablet | 640–1023 px | Sidebar collapsed/drawer; grid 2 kolom; tabel dengan kolom prioritas |
| Desktop | 1024–1279 px | Sidebar tetap/collapsible; grid 2–3 kolom |
| Wide | >= 1280 px | Sidebar penuh; konten dibatasi max width; grid 3 kolom |

Uji juga lebar 360 px, 390 px, 768 px, 1024 px, 1366 px, dan 1920 px.

## 14. Theme tokens — CSS baseline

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

## 15. Design QA checklist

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
