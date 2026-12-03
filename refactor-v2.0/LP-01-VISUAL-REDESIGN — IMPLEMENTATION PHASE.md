# TASK: LP-01-VISUAL-REDESIGN — IMPLEMENTATION PHASE

Rencana `LP-01-VISUAL-REDESIGN-PLAN.md` telah disetujui dengan keputusan tambahan berikut.

## A. KEPUTUSAN DESAIN FINAL

1. Hero menggunakan editorial split dengan panel identitas faktual sementara foto dokumentasi belum tersedia.
2. Jangan menggunakan slider ilustrasi lama sebagai visual utama.
3. Jangan membuat foto AI yang seolah-olah dokumentasi sekolah.
4. Gunakan hanya fakta sekolah yang sudah terverifikasi.
5. Section program, berita, agenda, dan galeri bersifat conditional berdasarkan data CMS.
6. Sembunyikan kategori UMUM jika tidak memiliki informasi program yang bermakna.
7. Header dan footer boleh di-styling melalui `.page-home`, tetapi markup shared tidak boleh diubah.
8. Section kontak homepage dirampingkan; informasi lengkap ditempatkan di footer.
9. CTA SPMB dirapikan menjadi satu CTA hero dan satu SPMB band.
10. Siapkan struktur hero agar foto autentik dapat ditambahkan kemudian tanpa rewrite.

## B. IMPLEMENTASI

Gunakan skill:

`.agents/skills/landing-page-refactor/SKILL.md`

Ikuti seluruh aturan `AGENTS.md` dan governance Refactor V2.

Gunakan rencana:

`refactor-v2.0/reports/LP-01-VISUAL-REDESIGN-PLAN.md`

Lakukan redesign visual sesuai pendekatan Modern Islamic Editorial.

Jangan hanya memperbaiki warna, radius, shadow, atau spacing desain lama.

Ubah komposisi visual, typography, hierarki section, pengaturan foto, dan cara menyampaikan informasi.

Benchmark:
- https://albinaa.sch.id/
- https://www.al-wafi.sch.id/

Ambil pola desain, jangan menyalin identitas visualnya.

## C. BATASAN FILE

Target source utama:

- `app/Views/site/home.php`
- `public/assets/css/site.css`

Perubahan file tambahan hanya diperbolehkan jika benar-benar dibutuhkan. Jelaskan alasannya sebelum memperluas scope.

DILARANG mengubah:
- `app/Views/layouts/public.php`
- `app/Views/site/_post-card.php`
- `public/assets/js/site.js`
- `app/Controllers/Site/HomeController.php`
- routes
- database
- konfigurasi
- authentication/session
- SPMB
- CBT
- dashboard.

Pertahankan seluruh integrasi CMS dan JavaScript yang sudah berfungsi.

Semua styling homepage wajib menggunakan `.page-home`.

## D. EMPTY STATE DAN CMS

Jangan mengarang konten.

Periksa:
- Data school profile.
- Moto dan informasi identitas.
- Major/program.
- News.
- Agenda.
- Gallery.
- FAQ.
- CTA SPMB.

Section tanpa konten valid disembunyikan dengan aman.

Jangan menampilkan UMUM sebagai program pendidikan jika tidak memiliki deskripsi dan informasi program yang bermakna.

## E. QUALITY REQUIREMENTS

Pastikan:
- Tidak ada horizontal overflow.
- Tidak ada gambar palsu atau misleading.
- Tidak ada empty card.
- Tidak ada broken image.
- Tidak ada CTA duplikat berlebihan.
- Tidak ada regresi CSS pada halaman publik lainnya.
- Hero responsive.
- Typography mudah dibaca.
- Aksesibilitas dipertahankan.
- Existing CMS integration tetap berfungsi.

Catatan: masalah header 360px merupakan task shared component tersendiri. Jangan memperbaiki markup header bersama dalam LP-01.

## F. OUTPUT

Perbarui laporan:

`refactor-v2.0/reports/LP-01-IMPLEMENTATION-REPORT.md`

Tambahkan:
- Perubahan visual dari desain lama.
- Perubahan layout setiap section.
- Data CMS yang digunakan.
- Section yang disembunyikan.
- File yang berubah.
- Risiko integrasi.
- Screenshot hasil implementasi.
- Hasil php lint dan pengujian lain.

## G. STOP CONDITION

Kerjakan redesign landing page saja.

Jangan melanjutkan ke menu lain, shared header, SPMB, atau CBT.

Jangan melakukan push, merge, atau deployment.

Setelah implementasi dan pemeriksaan lokal selesai, buat laporan kemudian STOP untuk review.