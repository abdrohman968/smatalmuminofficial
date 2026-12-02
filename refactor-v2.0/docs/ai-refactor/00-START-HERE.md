# Refactor V2 — Start Here

## Konteks proyek

- Repository root adalah folder `smatalmuminofficial/` yang berisi `app/`, `public/`, `routes/`, `database/`, `tests/`, dan `composer.json`.
- `refactor-v2.0/` hanya folder dokumentasi dan governance di dalam repository tersebut.
- Aplikasi masih dipakai secara lokal dan sudah deploy. Semua perubahan dilakukan lokal pada branch kerja.
- Baseline terakhir yang dicatat pada `README.md` root: `php vendor/bin/phpunit` → 416 tests, 2319 assertions. Agent tetap harus menjalankan ulang untuk merekam baseline aktual; jangan menganggap angka dokumentasi sebagai hasil test terkini.

## Task aktif dan batas scope

**LP-01 — Refactor landing page `/` website publik saja.**

Jangan mengerjakan menu lain, halaman detail, SPMB, CBT, portal, dashboard, CMS, autentikasi, database, route, atau layout bersama. Task berikutnya belum diotorisasi.

## Urutan baca minimum

1. `AGENTS.md` di root repository (entry point agent).
2. `refactor-v2.0/AGENTS.md`.
3. Dokumen ini.
4. `docs/design.md` di root repository untuk token dan aturan komponen bersama.
5. `refactor-v2.0/docs/design.md` untuk arah visual homepage.
6. `refactor-v2.0/docs/ai-refactor/tasks/LP-01-LANDING-PAGE.md`.
7. `.agents/skills/landing-page-refactor/SKILL.md` untuk implementasi; gunakan `safe-audit` bila tugas audit-only.

Sumber tambahan hanya bila relevan:
- `docs/REKONSTRUKSI-WEBSITE-SEKOLAH.md` bagian 4: konteks historis landing page. Verifikasi semua klaimnya terhadap source code terbaru; jangan anggap audit lama sebagai kondisi saat ini.
- `docs/anti-slop.md`: prinsip anti-data palsu, komponen yang berfungsi, aksesibilitas, dan kualitas implementasi.
- `docs/V2-CONTRACT.md` dan `docs/fixes/ATURAN-TETAP.md`: baca hanya bila perubahan menyentuh kontrak sensitif; area tersebut berada di luar LP-01.

## Peta sumber kode LP-01

Semua path kode di bawah dihitung dari root repository `smatalmuminofficial/`, bukan dari folder `refactor-v2.0/`:
- Route `/`: `routes/web.php` → `HomeController::index()`.
- Controller: `app/Controllers/Site/HomeController.php`.
- View: `app/Views/site/home.php`.
- Shared layout (read-only untuk LP-01): `app/Views/layouts/public.php`.
- Shared public CSS: `public/assets/css/site.css`.
- Shared public JS: `public/assets/js/site.js`.

## Cara hemat token

- Jangan membaca seluruh repository atau seluruh dokumentasi tanpa alasan.
- Baca task, skill, dan file sumber yang disebut di project map terlebih dahulu.
- Buka file tambahan hanya jika ada dependensi yang terbukti.
- Audit maksimal 10 temuan; implementasi maksimal 5 langkah; laporan ringkas dengan bukti.
- Jangan membuat benchmark baru: LP-01 dibatasi dua referensi di `06-REFERENCES.md`.

## Urutan kerja wajib

Preflight → audit berbukti → rencana kecil → implementasi LP-01 → test → review diff → laporan. Jika perlu perubahan di luar scope, STOP dan laporkan sebagai task terpisah.
