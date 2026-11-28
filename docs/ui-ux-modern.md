# UI/UX Modern Specification — Ujiantadz v2

Dokumen ini berisi arahan implementasi UX yang lebih operasional daripada design tokens. Gunakan bersama `design.md` untuk membangun setiap halaman.

## 1. Tujuan pengalaman pengguna

- Admin dapat menemukan data dan tindakan utama tanpa harus mengingat lokasi menu.
- Guru dapat membuat ujian dari bank soal tanpa mengulang pengisian data yang sudah tersedia.
- Siswa dapat memahami ujian yang tersedia, mengerjakan soal, dan mengetahui apakah jawaban sudah tersimpan.
- Pengawas dapat memantau status peserta tanpa harus membuka setiap sesi satu per satu.
- Semua pengguna memperoleh feedback yang jelas setelah sebuah tindakan.

## 2. Struktur aplikasi

### 2.1 Public landing

1. Navbar: logo, nama aplikasi, Tentang, Fitur, FAQ, Login Siswa, Panel Admin.
2. Hero: headline manfaat sistem, ringkasan, CTA utama “Masuk ke Portal Siswa”, CTA sekunder “Lihat Fitur”.
3. Feature strip: bank soal, manajemen ujian, monitoring, laporan.
4. Alur penggunaan: persiapan guru/admin → siswa mengerjakan → hasil direkap.
5. FAQ: token, jadwal, perangkat, gangguan koneksi, hasil ujian.
6. Footer: identitas sekolah, kontak resmi, versi aplikasi.

Jangan tampilkan data operasional yang memerlukan login pada landing page.

### 2.2 Login

- Tampilkan identitas aplikasi dan sekolah.
- Sediakan field username/NISN sesuai kebijakan akun sekolah dan password.
- Role dapat dikenali dari akun di server; hindari dropdown role yang menjadi sumber otorisasi.
- Berikan pesan gagal generik untuk mencegah enumerasi akun.
- Tampilkan status maintenance jika login dinonaktifkan.
- Sediakan indikator show/hide password dan label aksesibel.

### 2.3 Admin/Guru application shell

```text
┌─────────────────────────────────────────────────────────────────┐
│ Logo + Ujiantadz v2        Konteks/Tanggal     Akun + Pengaturan │
├────────────────┬────────────────────────────────────────────────┤
│ Profil/Role    │ Breadcrumb                                      │
│                │ Judul halaman + deskripsi       [Primary Action] │
│ Dashboard      │                                                │
│ Data Master    │ Filter / Search / Toolbar                       │
│ Manajemen Ujian│                                                │
│ Laporan        │ Tabel / Form / Content Panel                     │
│ Pengaturan     │                                                │
│                │ Pagination / Summary                             │
└────────────────┴────────────────────────────────────────────────┘
```

- Sidebar desktop tetap terlihat; pada mobile menjadi drawer.
- Menu aktif memiliki indikator visual yang jelas.
- Menu expandable menyimpan status buka/tutup selama navigasi bila memungkinkan.
- Topbar tidak mengambil ruang vertikal berlebihan.
- Judul halaman dan deskripsi berada di atas konten.
- Primary action berada di kanan judul pada desktop; pada mobile bisa full width atau masuk toolbar.

## 3. Dashboard

### Admin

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

### Guru

- Ujian yang dibuat/ditugaskan.
- Jadwal terdekat.
- Ringkasan hasil kelas/mapel.
- Bank soal milik/akses guru.

### Siswa

- Sapaan nama siswa dan identitas kelas.
- Daftar ujian tersedia, terjadwal, berlangsung, dan selesai.
- Status tiap ujian: belum mulai, dapat dimulai, sedang berlangsung, selesai, atau ditutup.
- Informasi token dan instruksi ditampilkan sesuai kebijakan sekolah.

## 4. Data master

Halaman data siswa/guru/kelas/mapel/jurusan menggunakan pola yang sama.

### Layout

- Page title dan deskripsi singkat.
- Toolbar: search, filter kelas/tahun ajaran/status, tombol Import, tombol Tambah.
- Summary: total data sesuai filter.
- Table: kolom paling penting berada di kiri; aksi di kanan.
- Pagination: pilihan 10/25/50/100 per halaman dan informasi rentang.

### Contoh tabel siswa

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

### Tambah/edit data

- Modal kecil untuk form 2–4 field.
- Halaman penuh atau modal besar untuk form panjang.
- Tampilkan field wajib secara konsisten.
- Untuk relasi kelas/mapel, sediakan pencarian pada dropdown bila jumlah opsi besar.
- Saat menyimpan, tombol berubah menjadi loading dan tidak bisa ditekan berulang.

## 5. Import Excel

Import harus berupa wizard bertahap, bukan satu tombol yang langsung mengubah database.

### Step 1 — Download template dan pilih file

- Deskripsi format yang didukung (`.xlsx`, `.csv` jika disediakan).
- Tombol unduh template resmi.
- Batas ukuran dan jumlah baris.
- Dropzone dengan fallback input file biasa.

### Step 2 — Mapping kolom

- Tampilkan nama header Excel yang ditemukan.
- Petakan ke field sistem.
- Tandai field wajib yang belum cocok.
- Berikan contoh satu baris.

### Step 3 — Preview validasi

- Total baris, valid, warning, error.
- Tabel preview dengan nomor baris dan alasan validasi.
- Pilihan strategi konflik yang jelas jika relevan: lewati duplikat, perbarui data, atau batalkan import.
- Jangan commit sebelum pengguna meninjau ringkasan.

### Step 4 — Hasil import

- Jumlah berhasil, dilewati, dan gagal.
- Tautan unduh file error jika diperlukan.
- Simpan import batch ID agar proses dapat diaudit.

Untuk bank soal, preview harus menunjukkan mapel, tipe soal, ringkasan pertanyaan, opsi, kunci, dan bobot tanpa membocorkan kunci ke siswa.

## 6. Bank soal

### Daftar soal

- Filter mapel, tipe soal, pembuat, tingkat kesulitan, dan status.
- Search pada teks pertanyaan.
- Tampilkan mapel, cuplikan soal, tipe, bobot, tingkat kesulitan, status, dan aksi.
- Kunci jawaban tidak harus ditampilkan pada tabel umum; tampilkan hanya kepada role yang berwenang.
- Gunakan pagination server-side.

### Editor soal

- Field mapel dan tipe soal di bagian atas.
- Editor teks soal dengan dukungan gambar.
- Bagian opsi diberi label A/B/C/D dan kontrol radio untuk satu jawaban benar.
- Bobot dan tingkat kesulitan berada pada panel pengaturan.
- Pembahasan opsional berada di bagian terpisah.
- Preview siswa menunjukkan tampilan soal tanpa kunci jawaban.
- Simpan sebagai draft atau aktifkan sesuai izin.

### Penghapusan

Jika soal telah digunakan, utamakan nonaktifkan/arsipkan. Berikan informasi bahwa snapshot historis tetap disimpan untuk menjaga hasil ujian.

## 7. Manajemen ujian

### Daftar jadwal

- Tab/filters: Draft, Akan Datang, Berlangsung, Selesai, Diarsipkan.
- Kolom: nama ujian, mapel, kelas, waktu, durasi, jumlah soal, status, aksi.
- Tampilkan zona waktu sekolah.
- Aksi yang tersedia tergantung status dan izin.

### Wizard pembuatan ujian

1. **Informasi:** judul, mapel, instruksi, pembuat.
2. **Peserta:** pilih kelas/kelompok siswa.
3. **Soal:** pilih dari bank soal, tentukan jumlah dan bobot.
4. **Pengaturan:** durasi, jendela waktu, randomisasi, hasil/pembahasan.
5. **Review:** ringkasan konfigurasi dan pemeriksaan validasi.
6. **Publikasi:** publish dan terbitkan token secara terpisah agar tindakan tidak tercampur.

Tampilkan progress stepper. Pengguna dapat kembali mengubah langkah sebelumnya tanpa kehilangan data.

### Token

- Token asli hanya terlihat saat dibuat atau diterbitkan ulang.
- Tampilkan status aktif/dicabut/kedaluwarsa, masa berlaku, batas pemakaian, dan jumlah penggunaan.
- Sediakan tombol salin dengan feedback “Token disalin”.
- Jangan tampilkan hash token di UI.

## 8. Portal ujian siswa

### 8.1 Sebelum memulai

Tampilkan:

- Nama ujian dan mata pelajaran.
- Kelas dan identitas peserta.
- Jadwal, durasi, dan jumlah soal.
- Instruksi penting termasuk kebijakan penyimpanan jawaban.
- Pemeriksaan kesiapan dasar: koneksi, browser yang didukung, dan ruang layar.
- Tombol mulai hanya aktif jika jadwal/token/eligibility terpenuhi.

Jangan meminta izin kamera/mikrofon karena bukan bagian dari kebutuhan inti sistem.

### 8.2 Layout desktop saat ujian

```text
┌────────────────────────────────────────────────────────────────┐
│ Ujiantadz v2 | Ujian: Informatika             Sisa waktu 01:24:35│
│ Peserta: Nama Siswa · XII ...                 Status: Tersimpan  │
├───────────────────────────────────────┬────────────────────────┤
│                                       │ Navigasi Soal           │
│  Soal 08                              │ [01][02][03][04][05]    │
│  Teks pertanyaan ...                  │ [06][07][08][09][10]    │
│                                       │                         │
│  ○ A. Opsi jawaban pertama            │ Legenda:                │
│  ○ B. Opsi jawaban kedua              │ Belum dijawab           │
│  ○ C. Opsi jawaban ketiga             │ Sudah dijawab           │
│  ○ D. Opsi jawaban keempat            │ Ditandai                │
│                                       │                         │
│ [Sebelumnya] [Tandai] [Selanjutnya]   │ [Selesaikan Ujian]      │
└───────────────────────────────────────┴────────────────────────┘
```

### 8.3 Layout mobile

- Header ringkas berisi nama ujian dan timer.
- Status autosave selalu terlihat, tetapi tidak menutupi soal.
- Navigasi soal menjadi drawer atau panel expandable.
- Tombol Sebelumnya/Selanjutnya mudah disentuh dan tidak saling berdekatan dengan tombol Selesaikan.
- Area jawaban menggunakan ukuran tap target minimal sekitar 44 px.
- Jangan memaksa siswa melakukan scroll horizontal.

### 8.4 Timer

- `ends_at` dihitung server dan menjadi sumber kebenaran.
- Frontend melakukan sinkronisasi berkala dengan endpoint state.
- Timer UI hanya menampilkan perhitungan dari sisa waktu server terakhir yang diterima.
- Setelah tab kembali aktif, lakukan sinkronisasi ulang.
- Ketika waktu habis, disable perubahan jawaban dan panggil finalisasi server.
- Tampilkan peringatan waktu secara proporsional; jangan menggunakan animasi berkedip yang mengganggu.

### 8.5 Autosave

Status yang wajib dibedakan:

- `Belum ada perubahan`.
- `Menyimpan...`.
- `Tersimpan` dengan waktu konfirmasi.
- `Gagal menyimpan` dengan tindakan coba lagi.
- `Koneksi terputus` dengan penjelasan bahwa perubahan lokal belum terkonfirmasi.

Gunakan request id/idempotency strategy atau urutan versi jawaban untuk mencegah request terlambat menimpa jawaban yang lebih baru. Jangan menampilkan centang “Tersimpan” hanya karena fungsi fetch berhasil dipanggil; periksa respons server.

### 8.6 Submit ujian

- Buka dialog ringkasan: jumlah dijawab, belum dijawab, dan ditandai.
- Jelaskan bahwa setelah dikirim, jawaban tidak dapat diubah.
- Tombol utama “Kirim Jawaban” dan tombol sekunder “Periksa Kembali”.
- Setelah server mengonfirmasi, tampilkan bukti status selesai/nomor bukti bila disediakan.
- Refresh setelah submit tidak boleh membuat sesi baru.

## 9. Monitoring pengawas

### Daftar peserta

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

### Detail peserta

- Ringkasan status sesi.
- Kronologi event berurutan berdasarkan waktu server.
- Catatan pengawas.
- Riwayat check-in/absensi.
- Tindakan yang diizinkan berdasarkan role.

Gunakan copy yang netral: “3 indikator perpindahan fokus tercatat”, bukan “Siswa curang”. Beri catatan bahwa event dapat terjadi karena notifikasi, perpindahan aplikasi yang sah, atau perilaku browser/perangkat.

## 10. Laporan dan analisis

### Hasil ujian

- Filter ujian, mapel, kelas, rentang tanggal, status penilaian.
- Tabel nilai dengan nama siswa, kelas, nilai, benar, salah, kosong, dan status.
- Detail siswa menampilkan hasil per soal hanya setelah kebijakan publikasi mengizinkan.
- Nilai esai yang belum diperiksa tampil sebagai “Belum dinilai”, bukan 0.

### Analisis soal

- Jumlah peserta yang menjawab.
- Persentase benar/salah/kosong per soal.
- Filter berdasarkan kelas atau kelompok.
- Tampilkan kunci hanya kepada guru/admin berizin.
- Hindari chart apabila data tidak cukup atau hasilnya tidak menambah informasi dibanding tabel.

### PDF

- Header sekolah dan logo.
- Nama ujian, mapel, kelas, tanggal pelaksanaan.
- Waktu pembuatan laporan dan filter.
- Tabel hasil dengan format angka konsisten.
- Footer halaman dan penanda dokumen bila diperlukan.

## 11. Pengaturan sistem

Kelompokkan pengaturan berdasarkan tujuan:

1. **Identitas:** nama sekolah, nama aplikasi, logo, favicon.
2. **Tampilan:** warna brand dan tema.
3. **Ujian:** nilai default durasi dan kebijakan terkait bila diperlukan.
4. **Maintenance:** aktif/nonaktif, pesan maintenance, pengecualian admin.
5. **Keamanan:** kebijakan session, rate limit, retensi log (hanya untuk role khusus).

Perubahan identitas dan tema memerlukan preview sebelum disimpan. Mode maintenance harus memiliki konfirmasi dan tidak boleh mengunci admin tanpa mekanisme pemulihan.

## 12. Accessibility dan usability

- Semua fungsi utama dapat dijalankan menggunakan keyboard.
- Focus ring terlihat dan tidak dihapus.
- Modal mengelola focus trap, Escape, dan pengembalian fokus ke pemicu.
- Form mempunyai label eksplisit, error yang terhubung ke field, dan pesan yang dapat dibaca screen reader.
- Jangan menyampaikan status hanya dengan warna.
- Kontras teks dan kontrol diuji; targetkan WCAG 2.2 AA untuk komponen utama.
- Sediakan ukuran teks yang nyaman dan jangan merapatkan baris soal.
- Hindari auto-refresh halaman ujian yang dapat menghilangkan konteks siswa.

## 13. UX untuk error dan gangguan

| Kondisi | Pesan/aksi UI |
|---|---|
| Token tidak valid | “Token tidak valid atau tidak berlaku. Periksa kembali kepada pengawas.” |
| Ujian belum dibuka | Tampilkan waktu mulai sesuai zona waktu sekolah |
| Ujian sudah ditutup | Jelaskan bahwa jadwal berakhir dan arahkan ke admin/guru |
| Sesi sedang aktif di perangkat lain | Tampilkan kebijakan resume/akses dan minta bantuan pengawas; jangan membuat sesi baru |
| Jawaban gagal tersimpan | Tampilkan nomor soal, waktu percobaan, dan tombol coba lagi |
| Koneksi terputus | Tampilkan status offline dan jangan mengklaim jawaban tersimpan |
| Waktu habis | Jelaskan bahwa server menutup sesi dan tampilkan status proses finalisasi |
| PDF gagal dibuat | Sediakan alasan umum, request ID/log untuk admin, dan tombol coba ulang |
| Import gagal sebagian | Tampilkan ringkasan dan file baris error |

## 14. Microcopy standar

| Konteks | Copy |
|---|---|
| Simpan | “Simpan Data” |
| Import | “Import dari Excel” |
| Tambah | “Tambah Siswa” / “Tambah Soal” |
| Terbitkan | “Terbitkan Ujian” |
| Token | “Terbitkan Token” |
| Hapus | “Hapus Data” dengan konfirmasi spesifik |
| Loading | “Menyimpan...” / “Memproses import...” |
| Empty siswa | “Belum ada data siswa pada filter ini.” |
| Empty jadwal | “Belum ada jadwal ujian yang tersedia.” |
| Save success | “Jawaban berhasil disimpan.” |
| Submit success | “Ujian berhasil dikirim.” |

Jangan memakai istilah teknis database kepada siswa. Pesan teknis rinci dapat disimpan di log admin dengan request ID.

## 15. Analytics dan feedback produk

Event analitik yang boleh dipertimbangkan setelah kebijakan privasi ditetapkan:

- Login berhasil/gagal dalam agregat.
- Import dimulai/selesai dan jumlah baris berhasil/gagal.
- Ujian dipublikasikan.
- Sesi dimulai/selesai/timeout.
- Autosave berhasil/gagal dalam agregat.
- PDF berhasil/gagal.

Jangan mengumpulkan isi jawaban, password, token, teks sensitif, atau aktivitas pribadi yang tidak diperlukan ke analytics.

## 16. UX acceptance checklist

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
