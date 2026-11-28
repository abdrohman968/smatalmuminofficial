# Fix 07 — Pelindung Gambar Soal yang Dipakai Sesi Ujian Berjalan

**Tanggal:** 16 November 2026
**Prioritas:** Sedang-Tinggi (integritas ujian berjalan)

## Masalah

Snapshot soal saat sesi dimulai hanya menyalin **path** gambar
(`image_path_snapshot`, `ExamService.php:103`), bukan isi filenya. Sementara
`QuestionController::update()` menghapus file fisik gambar lama saat:

- guru mencentang "hapus gambar" (`remove_image=1`), atau
- guru mengunggah gambar baru (gambar lama dihapus, `:238`).

Jika soal tersebut sedang dipakai sesi ujian `in_progress`, siswa kehilangan
gambar soalnya di tengah ujian — pelanggaran jaminan snapshot ("perubahan bank
soal tidak mengubah ujian yang sedang berlangsung").

Note: penggantian data soal lainnya memang tidak diblokir selama ujian (hanya
hapus soal yang diblokir), tapi hapus **file fisik** adalah kerusakan permanen
yang tidak bisa ditambal setelahnya.

## Perubahan

- `app/Controllers/Admin/QuestionController.php`
  - Helper baru `imageUsedByActiveSession(string $imagePath): bool` — cek
    `exam_session_questions.image_path_snapshot` yang tergabung ke sesi
    `in_progress` dengan `ends_at > UTC_TIMESTAMP()`.
  - `update()`: file lama hanya dihapus (baik pada `remove_image` maupun
    unggah gambar baru) **bila tidak sedang direferensikan** sesi aktif.
    Bila dipakai, file tetap ada; hanya pointer `image_path` soal yang berubah.
- Tidak ada perubahan pada alur unggah gambar baru (tetap simpan nama acak).

## Dampak

- Sesi ujian berjalan dijamin tetap dapat memuat gambar soal meskipun admin
  mengedit soal yang sama di tengah ujian.
- Harga yang adil: file lama tidak terhapus saat bertabrakan dengan sesi aktif
  (jadi ada file "yatim" yang bisa dibersihkan berkala di Fase 2 — scheduler).

## Cara Verifikasi

1. Mulai ujian berisi soal bergambar (sesi in_progress).
2. Edit soal tersebut, ganti gambar, simpan.
3. Sebagai siswa pada sesi yang sama, refresh soal → gambar lama tetap tampil.
4. Setelah semua sesi selesai, edit ulang → file lama kini boleh terhapus.
