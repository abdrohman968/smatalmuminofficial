# Fix 06 — MediaService::copyImage Selalu Gagal

**Tanggal:** 16 November 2026
**Prioritas:** Tinggi (integritas data — file gambar soal)

## Masalah

`MediaService::copyImage()` memvalidasi ekstensi file terhadap kunci array
`ALLOWED_MIME`, padahal `ALLOWED_MIME` memetakan **MIME → ekstensi**:

```php
'image/jpeg' => 'jpg',
```

`in_array('jpg', ['image/jpeg', 'image/png', ...])` selalu `false` → fungsi
selalu return `null`, salinan file tidak pernah dibuat.

Konsekuensi: fitur duplikasi soal menyimpan `image_path` yang sama ke soal
salinan, sehingga dua soal **berbagi satu file fisik**. Saat salah satu soal
diedit/diganti gambarnya, `MediaService::deleteImage()` menghapus file yang
masih dipakai soal pasangannya → gambar soal lain hilang.

## Perubahan

- `app/Services/MediaService.php`
  - `in_array($ext, self::ALLOWED_MIME, true)` →
    `in_array($ext, array_values(self::ALLOWED_MIME), true)` (bandingkan dengan
    nilai/ekstensi, bukan kunci/MIME) + komentar penjelasan.
- `tests/Unit/MediaServiceTest.php`
  - `testCopyImageDuplicatesFileForJpg` — copyImage harus menghasilkan file
    baru dengan nama berbeda dan isi identik (regresi utama).
  - `testCopyImageReturnsNullForMissingFile` — null untuk file tidak ada / null / ''.

## Dampak

- Duplikasi soal kini benar-benar menggandakan file gambar → hapus/replace
  gambar pada satu soal tidak lagi menghilangkan gambar soal lainnya.

## Cara Verifikasi

`php vendor/phpunit/phpunit/phpunit --filter MediaService` → semua lulus,
termasuk 2 kasus baru.
