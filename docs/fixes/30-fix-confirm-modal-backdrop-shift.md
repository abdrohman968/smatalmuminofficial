# Fix 30 — Modal konfirmasi: overlay tidak bergeser dan font tidak berubah

**Tanggal:** 27 November 2026
**Ruang lingkup:** Dialog konfirmasi (`data-confirm`, termasuk tombol hapus di
kartu Bank Soal) dan modal lain yang mengunci scroll.
**Status:** Selesai. Perubahan JS + CSS; tidak ada migrasi dan tes baru.
**Cache-buster:** CSS dan JS `20261127i` pada layout admin dan siswa.

## Gejala

Saat tombol hapus pada kartu Bank Soal ditekan, area gelap transparan di
belakang dialog tampak bergeser ke kanan dan teks di belakangnya seolah-olah
berubah font. Perbaikan sebelumnya mengurangi pergeseran tetapi tidak
menghilangkannya.

## Penyebab

Dua hal yang saling menumpuk:

1. aturan dasar `.modal-backdrop` masih membawa `backdrop-filter: blur(3px)`.
   Menghapus deklarasi itu dari `.modal-backdrop.is-confirm` tidak menimpa
   aturan dasar, jadi filter tetap aktif pada dialog konfirmasi. Filter inilah
   yang mengaburkan teks di balik overlay dan menciptakan layer komposit yang
   membuat area transparan terlihat bergerak;
2. `appConfirm()` mengunci scroll lewat `body.style.overflow = 'hidden'` dan
   kompensasi `padding-right`. Walau kompensasi sudah benar, scrollbar tetap
   menghilang sehingga tepi kanan area gelap berubah saat dialog muncul.

## Perbaikan

- `public/assets/js/app.js`
  - `appConfirm()` tidak lagi menyentuh `body.style.overflow` atau
    `body.style.paddingRight`. Scrollbar, lebar `.app`, dan lebar `.app-main`
    tetap identik sebelum dan sesudah dialog muncul.
  - Background tetap tidak bisa di-scroll tanpa mengubah layout: `wheel` dan
    `touchmove` dicegah pada backdrop, dan tombol panah/PageUp/PageDown/Home/End
    dicegah di `onKeydown()`.
  - Fokus, Tab, Escape, klik backdrop, dan resolusi promise tidak berubah.
  - Helper `lockScroll()` / `unlockScroll()` tetap dipakai `openModal()` dan
    `closeModal()` untuk modal formulir biasa.
- `public/assets/css/app.css`
  - `backdrop-filter` dihapus dari `.modal-backdrop` dan dinyatakan `none`
    secara eksplisit pada `.modal-backdrop.is-confirm`.
  - Animasi `backdropIn` pada overlay dan `confirmIn` pada kartu dihapus,
    bersama keyframe-nya. Tidak ada lagi gerakan pada area transparan.
  - `position: fixed; inset: 0` dipertahankan; ukuran viewport eksplisit dan
    `overflow-y: auto` yang pernah ditambahkan tidak dipakai lagi.

## Verifikasi

Reproduksi nyata memakai Chrome headless dengan jendela 1440x900 dan scrollbar
klasik 15px, memuat CSS dan JS asli. Pengukuran
`getBoundingClientRect()`:

| Kondisi | `body` | `.app` | `.app-main` | `backdrop-filter` |
| --- | --- | --- | --- | --- |
| Sebelum dialog | 1403px | 1403px | 1127px | tidak ada |
| Dialog konfirmasi | 1403px | 1403px | 1127px | `none` |
| Sesudah dialog ditutup | 1403px | 1403px | 1127px | tidak ada |

Scrollbar tetap 15px pada ketiga kondisi. Tombol "Ya, Hapus" menutup dialog
dan promise resolusi `true`. Modal formulir biasa tetap mengunci scroll dengan
kompensasi yang benar (`.app` 1403px, `.app-main` 1127px), lalu pulih setelah
ditutup.

- `node --check public/assets/js/app.js` lolos.
- `php vendor/bin/phpunit` tetap `OK (200 tests, 1196 assertions)`.
- Tidak ada migrasi baru.
