# NEW TASK: LP-01-VISUAL-REDESIGN

## MODERN ISLAMIC EDITORIAL — HOMEPAGE REDESIGN

Anda melanjutkan pengembangan website SMA Terpadu Al-Mu'min.

Implementasi LP-01 sebelumnya telah selesai secara terbatas dan sudah melewati pengujian browser, dengan beberapa catatan QA yang masih terbuka.

Sekarang arah pekerjaan berubah.

Kita tidak ingin sekadar memperbaiki CSS, spacing, radius, warna, atau responsive dari desain lama.

Kita ingin melakukan REDESAIN VISUAL LANDING PAGE secara menyeluruh, dengan tetap mempertahankan fungsi dan integrasi aplikasi.

## 1. WAJIB BACA

Baca dokumen berikut:

1. AGENTS.md
2. refactor-v2.0/AGENTS.md
3. docs/design.md
4. refactor-v2.0/docs/design.md
5. refactor-v2.0/docs/ai-refactor/00-START-HERE.md
6. refactor-v2.0/docs/ai-refactor/tasks/LP-01-LANDING-PAGE.md
7. refactor-v2.0/reports/LP-01-PREFLIGHT-AUDIT.md
8. refactor-v2.0/reports/LP-01-IMPLEMENTATION-REPORT.md
9. refactor-v2.0/reports/LP-01-QA-REPORT.md
10. .agents/skills/landing-page-refactor/SKILL.md

## 2. REFERENSI BENCHMARK

Gunakan maksimal dua referensi:

A. AL BINAA ISLAMIC BOARDING SCHOOL
[https://albinaa.sch.id/](https://albinaa.sch.id/)

Pelajari:

- Identitas institusi.
- Hero berbasis fotografi.
- Storytelling pendidikan.
- Komposisi konten dan program.
- Penyajian informasi sekolah.

B. AL WAFI INTERNATIONAL ISLAMIC BOARDING SCHOOL
[https://www.al-wafi.sch.id/](https://www.al-wafi.sch.id/)

Pelajari:

- Struktur informasi boarding school.
- Campus life dan fasilitas.
- Storytelling pendidikan dan santri.
- Profil pengajar dan alumni.
- Penyajian program pendidikan.

ATURAN:
Ambil prinsip desain dan pola penyampaian informasi. Jangan menyalin layout, foto, logo, teks, atau identitas kedua website.

## 3. DESIGN DIRECTION

Target desain:

MODERN ISLAMIC EDITORIAL

Karakter:

- Modern.
- Clean.
- Premium institutional.
- Editorial.
- Authentic.
- Memiliki karakter pesantren modern.
- Tidak generik seperti template AI.
- Tidak terlalu klasik atau formal seperti website institusi lama.

Hindari:

- Hero ilustrasi geometris sebagai visual utama.
- Gradient berlebihan.
- Glassmorphism.
- Floating shapes.
- Terlalu banyak rounded cards.
- Semua section memakai grid tiga kolom.
- Ikon dekoratif berlebihan.
- Statistik tanpa data.
- Foto AI yang berpura-pura menjadi dokumentasi sekolah.

Warna hijau identitas SMA Terpadu Al-Mu'min tetap dipertahankan, tetapi gunakan secara terukur.

Gunakan typography editorial, whitespace, komposisi asimetris, dan fotografi autentik.

## 4. ARAH REDESAIN SECTION

Evaluasi dan rencanakan ulang komposisi berikut:

1. HEADER
   Navigasi sederhana, bersih, dan tidak terlalu padat.

2. HERO

- Fotografi kampus atau masjid sebagai visual utama.
- Headline kuat.
- Deskripsi singkat identitas sekolah.
- CTA yang jelas.
- Jangan menggunakan ilustrasi abstrak lama sebagai fokus utama.

3. SCHOOL IDENTITY

- Filosofi pendidikan.
- Identitas pesantren.
- Keunggulan sekolah.

4. EDUCATION PROGRAM

- Program pendidikan.
- Kurikulum.
- Pembinaan karakter santri.
- Gunakan layout editorial, bukan kumpulan kartu seragam.

5. CAMPUS LIFE

- Aktivitas santri.
- Pembelajaran.
- Kegiatan keislaman.
- Fasilitas dan lingkungan sekolah.

6. NEWS & ACTIVITIES

- Featured news.
- Artikel pendukung.
- Agenda sekolah.

7. GALLERY

- Foto dokumentasi autentik.
- Komposisi visual yang lebih editorial.

8. ADMISSION CTA
   Informasi SPMB dan tombol pendaftaran.

9. FOOTER
   Informasi institusi, kontak, navigasi, dan identitas sekolah.

Jangan membuat section baru apabila datanya tidak tersedia atau tidak memiliki sumber yang valid.

## 5. ASSET AUDIT

Periksa seluruh aset gambar yang sudah tersedia di proyek.

Prioritaskan:

- Gedung sekolah.
- Masjid.
- Ruang kelas.
- Kegiatan santri.
- Pembelajaran.
- Kegiatan tahfidz atau keislaman.
- Kegiatan olahraga dan organisasi.
- Dokumentasi fasilitas.

Jangan mengambil foto sekolah benchmark lalu menjadikannya foto SMA Terpadu Al-Mu'min.

Jika dokumentasi asli belum tersedia:

- Catat kebutuhan foto.
- Tunjukkan bagian yang belum memiliki aset.
- Gunakan placeholder yang jujur dan tidak menyesatkan.
- Jangan membuat gambar AI seolah-olah merupakan aktivitas nyata sekolah.

## 6. PERTAHANKAN SISTEM LAMA

Seluruh integrasi CMS dan sumber data harus tetap dipertahankan.

Periksa pemanfaatan:

- SchoolProfile
- Settings
- PageRepository
- PostRepository
- FaqRepository
- MajorRepository

Pertahankan:

- Dynamic content.
- Empty state.
- Existing routes.
- CTA dan link yang sudah berfungsi.
- SEO dan metadata.
- Seluruh fungsi homepage yang sudah tersedia.

Jangan membuat data atau konten palsu.

## 7. BATASAN TEKNIS

Untuk tahap pertama ini:

MODE: DESIGN PLANNING ONLY.

DILARANG:

- Mengubah source code.
- Mengubah database.
- Mengubah konfigurasi.
- Mengubah session/authentication.
- Mengubah layout bersama.
- Mengubah \_post-card.php.
- Mengubah SPMB dan CBT.
- Melakukan deployment.

Evaluasi juga CSS LP-01 sebelumnya. Identifikasi styling lama yang perlu dipertahankan, dimodifikasi, atau diganti.

Jangan melakukan perubahan sebelum mendapatkan persetujuan rencana desain.

## 8. OUTPUT WAJIB

Buat dokumen:

refactor-v2.0/reports/LP-01-VISUAL-REDESIGN-PLAN.md

Isi:

A. Visual Benchmark Analysis
B. Current Design Problems
C. Proposed Homepage Architecture
D. Section-by-Section Redesign
E. Proposed Typography & Color Direction
F. Photo Asset Inventory
G. Existing CMS Data Mapping
H. Proposed Component Structure
I. Files That Will Be Modified
J. Integration & Regression Risks
K. Responsive Design Strategy
L. Acceptance Criteria

Sertakan wireframe konseptual dalam bentuk diagram atau sketsa tekstual agar urutan dan komposisi landing page dapat dipahami sebelum coding.

## 9. STOP CONDITION

Jangan mengimplementasikan desain.

Jangan memperbaiki CSS.

Jangan mengubah HTML/PHP.

Selesaikan dokumen perencanaan, berikan ringkasan dan risiko, kemudian STOP.

Tunggu approval sebelum masuk ke IMPLEMENTATION PHASE.