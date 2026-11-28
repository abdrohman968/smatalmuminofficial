# Fix 34: Hapus isian pembahasan dari template Word dan Excel

**Tanggal:** 28 November 2026
**Ruang lingkup:** Generator template Excel dan Word, tes unit, dan catatan rilis.
**Status:** Selesai. Tidak ada perubahan tampilan halaman, route, parser, atau database.
**Cache-buster:** tetap `20261127k` karena tidak ada CSS atau JavaScript yang diubah.

## Design Read

Tidak ada perubahan visual. Isi template diselaraskan dengan isian yang dipakai: kode mapel, tipe soal, teks soal, opsi A sampai H, kunci jawaban, dan topik.

## Temuan

- Template Excel masih memuat kolom `pembahasan` di `M1`, tujuh contoh nilainya, dan petunjuk nomor 9.
- Template Word masih memuat dua baris contoh `Pembahasan: ...`.
- Isian tersebut sudah tidak dipakai pada alur template yang diinginkan, sehingga contoh dapat menyesatkan saat guru mengisi berkas.

## Perbaikan

- `app/Services/QuestionImportService.php`:
  - kolom `pembahasan` dihapus dari header;
  - `topik` dipindahkan dari `N1` ke `M1`;
  - semua nilai pembahasan pada tujuh baris contoh dihapus;
  - lebar kolom disesuaikan menjadi `A` sampai `M`;
  - lembar `Petunjuk` dinomori ulang menjadi 1 sampai 10 tanpa pembahasan.
- `app/Services/WordQuestionImportService.php`: dua paragraf contoh `Pembahasan:` dihapus dari `.docx`.
- Parser impor tetap menerima `pembahasan` pada berkas lama agar import lama tidak rusak. Template baru saja yang tidak menawarkannya.
- Tes diperbarui untuk mengunci kondisi ini.

## Alasan keputusan (R-31)

- Template adalah petunjuk pengisian. Kolom yang tidak dipakai lebih baik dihapus daripada dibiarkan kosong.
- `topik` dipindahkan, bukan dibiarkan berlubang, supaya urutan kolom tetap rapih dan tidak ada kolom kosong di tengah.
- Parser tidak diubah karena perubahan ini hanya menyangkut contoh, bukan cara membaca berkas yang sudah ada.

## Verifikasi

- `php -l` lolos untuk `QuestionImportService.php`, `WordQuestionImportService.php`, dan kedua file tes yang diubah.
- `php vendor/bin/phpunit --filter 'QuestionImportServiceTest|WordQuestionImportServiceTest'` → **OK (9 tests, 67 assertions)**.
- `php vendor/bin/phpunit` → **OK (205 tests, 1226 assertions)**.
- Tes memastikan header Excel tidak memuat `pembahasan`, lembar `Petunjuk` tidak menyebut `pembahasan`, dokumen Word tidak memuat `Pembahasan`, dan ketiga contoh soal Word tetap valid dengan `explanation` kosong.

## Delivery Gate antislop (mode DURING)

### Block 1, Hard Gate

- R-02, R-03, R-17, R-18, R-23, R-24, R-25, R-26, R-27, R-28, R-32, R-33, R-34, R-35, R-36, R-37, R-38, R-39, R-40: PASS. Tidak ada teks baru dengan tanda pisah em, perubahan tampilan, angka buatan, testimoni, aset baru, tautan kosong, warna baru, perubahan alur, FAQ, theme toggle, klaim buatan, atau skrip pihak ketiga. Penghapusan ini mengurangi teks, bukan menambah. Click-through antarmuka tidak relevan karena hanya isi berkas yang berubah.

### Block 2, Purpose-Gate

- R-01, R-04, R-06, R-07, R-08, R-09, R-10, R-12, R-13, R-14, R-19, R-22: PASS. Tidak ada gradien, ikon, tipografi, pola, glassmorphism, bayangan, glow, badge, kartu, animasi, atau ilustrasi baru.

### Block 3, Liveliness

- Dials PASS: ENERGY 1 / RHYTHM 1 / MOTION 1 tidak berubah.
- Fokus, ruang, aksen, motif, dan Design Read PASS. Template tetap menjadi contoh pengisian yang ringkas tanpa baris yang tidak dipakai.

### Block 4, Craftsmanship dan Quality Locks

- C-1 sampai C-5 PASS: alasan ditulis, berkas tetap bisa dipakai, tidak ada seksi pengisi, keadaan valid dan invalid tetap teruji, dan tidak ada angka rekaan.
- R-05, R-11, R-15, R-16, R-20, R-21, R-29, R-30, R-31 PASS: urutan kolom mengikuti alur pengisian, radius tidak relevan, tidak ada CTA atau buzzword baru, palet tidak berubah, tidak ada tiruan produk, dan setiap keputusan beralasan.
