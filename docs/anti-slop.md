# Anti-Slop Guidelines — Ujiantadz v2

Dokumen ini menjadi pagar mutu agar implementasi tidak berubah menjadi kumpulan layar generik, komponen dekoratif, atau kode yang tampak selesai tetapi tidak bekerja. Gunakan sebagai checklist untuk developer, reviewer, dan AI coding assistant.

## 1. Prinsip inti

**Bangun produk sekolah yang benar-benar dapat dipakai, bukan sekadar mockup yang terlihat meyakinkan.** Setiap elemen visual harus punya fungsi, setiap angka harus punya sumber data, dan setiap aksi harus menghasilkan perubahan yang terverifikasi.

## 2. Larangan pada UI

### 2.1 Jangan membuat dashboard palsu

- Jangan hard-code angka “Total Siswa”, “Total Soal”, atau “Jadwal Aktif” pada dashboard produksi.
- Jangan menampilkan grafik dengan data acak atau angka contoh tanpa label “Data Demo”.
- Jangan membuat widget yang terlihat hidup tetapi tidak terhubung ke filter, periode, atau endpoint.
- Jangan menampilkan “100% aman”, “anti-cheat aktif penuh”, atau klaim absolut sejenis.

### 2.2 Hindari dekorasi generik

- Jangan menaruh gradient besar di setiap card.
- Jangan memakai glassmorphism/blur sebagai default.
- Jangan membungkus setiap teks dalam pill atau badge.
- Jangan menggunakan terlalu banyak warna aksen dalam satu layar.
- Jangan menambah ikon pada setiap label jika tidak menambah makna.
- Jangan membuat setiap card memiliki shadow tebal dan radius ekstrem.
- Jangan menggunakan emoji sebagai ikon navigasi inti.

### 2.3 Hindari layout template tanpa konteks

- Jangan mengganti tabel data akademik dengan card grid tanpa alasan.
- Jangan membuat sidebar berisi menu yang sama untuk semua role.
- Jangan menampilkan 8–12 kartu statistik hanya agar halaman terasa penuh.
- Jangan membuat modal untuk alur yang lebih tepat sebagai halaman penuh, misalnya wizard import besar.
- Jangan menyembunyikan informasi penting hanya untuk mempertahankan desain minimalis.

### 2.4 Hindari copywriting kosong

Jangan gunakan teks seperti:

- “Welcome to your amazing dashboard.”
- “Manage everything seamlessly.”
- “Supercharge your productivity.”
- “Something went wrong” tanpa langkah berikutnya.
- Placeholder “Lorem ipsum” pada implementasi final.

Gunakan bahasa operasional sekolah yang spesifik: “Belum ada jadwal ujian untuk kelas ini”, “File berisi 12 baris yang perlu diperbaiki”, atau “Token berhasil diterbitkan”.

## 3. Semua komponen harus memiliki state lengkap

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

## 4. Aturan interaksi

- Setiap tombol harus mempunyai aksi nyata atau tidak boleh ditampilkan.
- Tautan tidak boleh mengarah ke `#` atau halaman kosong sebagai placeholder produksi.
- Aksi berbahaya membutuhkan konfirmasi yang menyebut objek dan dampaknya.
- Tombol submit harus punya loading state dan perlindungan dari double click.
- Form harus mempertahankan input yang valid ketika ada kesalahan validasi.
- Filter dan pagination harus tercermin pada query server, bukan hanya menyembunyikan baris frontend.
- Tooltip tidak boleh menjadi satu-satunya tempat menyimpan informasi penting.
- Hindari toast yang hilang terlalu cepat; berikan cukup waktu membaca dan gunakan ringkasan persisten untuk error penting.

## 5. Aturan data dan konten

- Semua data yang terlihat harus berasal dari database atau diberi label sebagai data demo.
- Gunakan format tanggal Indonesia secara konsisten pada UI; timestamp internal disimpan dalam UTC.
- Gunakan istilah baku: siswa, guru, kelas, mata pelajaran, jadwal ujian, sesi, token, jawaban, nilai.
- Jangan menyebut peserta sebagai “user” di UI jika konteksnya jelas siswa.
- Jangan mengarang nama, NISN, nilai, jumlah peserta, status, atau log aktivitas.
- Hindari data pribadi yang tidak diperlukan pada tabel dan log.
- Tampilkan total hasil sesuai filter aktif agar angka tidak menyesatkan.

## 6. Aturan teknis anti-slop

### 6.1 PHP dan arsitektur

- Jangan menaruh SQL, validasi bisnis, dan HTML dalam satu controller.
- Controller mengorkestrasi request; service menampung use case; repository/data access mengelola query bila kompleksitas sudah membutuhkannya.
- Jangan membuat abstraksi/factory generik untuk satu pemakaian yang sederhana.
- Gunakan dependency injection pada service kritis agar mudah diuji.
- Jangan menelan exception dengan `catch (Throwable) {}` kosong.
- Jangan memakai global mutable state untuk menyimpan user/session atau koneksi DB.
- Jangan menaruh kredensial database di source code atau repository.

### 6.2 Database

- Gunakan foreign key, unique constraint, dan index sesuai pola akses.
- Jangan mengambil semua siswa/soal sekaligus untuk tabel dengan data besar.
- Hindari query N+1 pada halaman monitoring dan laporan.
- Gunakan transaksi untuk operasi multi-tabel yang harus atomik.
- Jangan menghapus permanen soal yang sudah menjadi snapshot sesi tanpa mempertimbangkan relasi dan histori.
- Simpan timestamp konsisten dalam UTC dan konversi ke zona waktu sekolah pada tampilan.

### 6.3 API dan keamanan

- Semua endpoint mutasi harus memverifikasi autentikasi, role, ownership, CSRF (untuk session browser), dan validasi payload.
- Jangan mempercayai `student_id`, `score`, `ends_at`, `is_correct`, atau status dari browser.
- Jangan pernah mengirim kunci jawaban ke frontend siswa selama sesi aktif.
- Jangan mencatat password, token asli, session cookie, atau isi sensitif ke log.
- Batasi ukuran payload, upload, dan frekuensi request.
- Gunakan respons HTTP yang tepat; jangan mengembalikan HTTP 200 untuk semua kegagalan.

### 6.4 JavaScript

- Jangan menggantungkan timer pada `setInterval` sebagai satu-satunya sumber kebenaran.
- Jangan memberi status “tersimpan” sebelum server mengonfirmasi.
- Jangan membuat event listener berulang setiap render tanpa cleanup.
- Jangan mengandalkan event browser sebagai satu-satunya bukti peserta meninggalkan ujian.
- Jangan menaruh secret atau kunci jawaban di bundle/frontend.
- Tangani request yang terlambat, gagal, berurutan terbalik, dan retry.

## 7. Standar khusus pelaksanaan ujian

1. **Server authoritative:** `ends_at` server menjadi sumber waktu final.
2. **Snapshot immutable:** urutan soal/opsi dan teks soal per sesi tidak berubah setelah ujian dimulai.
3. **Autosave terkonfirmasi:** UI membedakan belum disimpan, menyimpan, tersimpan, dan gagal.
4. **Retry aman:** endpoint jawaban dan submit harus idempotent.
5. **Kunci rahasia:** browser hanya menerima data yang diperlukan untuk mengerjakan.
6. **Monitoring manusia:** event `visibilitychange`, fullscreen, dan blur adalah indikator untuk review, bukan keputusan otomatis.
7. **Aksesibilitas:** jangan membuat fullscreen sebagai satu-satunya cara menggunakan sistem; sediakan alur pemulihan ketika browser menolak fullscreen.
8. **Klarifikasi:** kebijakan sekolah harus menyediakan cara meninjau kejadian yang dipicu oleh notifikasi sistem, perpindahan aplikasi yang tidak disengaja, atau keterbatasan perangkat.

## 8. Aturan kualitas import dan laporan

### Import Excel

- Tampilkan nama file, jumlah baris, jumlah valid, jumlah gagal, dan alasan per baris.
- Sediakan template yang konsisten serta contoh data.
- Jangan langsung menyimpan semua baris sebelum validasi selesai.
- Terapkan strategi konflik eksplisit: skip, update, atau stop.
- Untuk operasi besar, gunakan batch/transaction yang terencana dan log import.

### PDF

- PDF harus mencantumkan identitas sekolah, nama ujian, periode/tanggal, filter, waktu cetak, dan nomor halaman bila sesuai.
- Jangan mengarang total atau mengubah pembulatan nilai di lapisan tampilan.
- Untuk data yang tidak tersedia, tampilkan “Belum tersedia”, bukan nilai default yang menyesatkan.

## 9. Definition of quality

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

## 10. Instruksi singkat untuk AI coding assistant

Saat mengerjakan Ujiantadz v2:

- Baca `PRD.md`, `design.md`, dan `ui-ux-modern.md` sebelum mengubah alur produk atau antarmuka.
- Ikuti struktur MVC yang sudah ada; jangan mengganti stack tanpa alasan dan persetujuan.
- Periksa file yang ada sebelum membuat file baru agar tidak menduplikasi fitur.
- Implementasikan alur ujung-ke-ujung, termasuk validasi, error state, dan test.
- Pertahankan kompatibilitas dengan PHP 8.2+ dan MySQL/MariaDB.
- Jangan menambahkan data palsu, tombol dummy, chart dummy, atau klaim keamanan absolut.
- Laporkan secara eksplisit bagian yang belum diimplementasikan dan asumsi yang dibuat.
