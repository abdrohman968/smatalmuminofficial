# Refactor V2 — SMA Terpadu Al-Mu'min

Folder `refactor-v2.0/` adalah subfolder kerja di dalam repository `smatalmuminofficial/`, bukan root aplikasi baru.

## Struktur

- `AGENTS.md` — governance khusus pekerjaan Refactor V2.
- `docs/design.md` — arah desain khusus website publik/landing page; mewarisi token dari `../docs/design.md` di root aplikasi.
- `docs/ai-refactor/` — panduan kerja, peta proyek, prioritas, referensi, dan task.
- `LANDING-PAGE-IMPLEMENTATION-PROMPT.txt` — prompt siap pakai untuk LP-01.
- `LP-01-LANDING-PAGE.md` dan `06-REFERENCES.md` — pointer kompatibilitas ke dokumen kanonis di `docs/ai-refactor/`.

Agent discovery files berada di root aplikasi dengan sengaja:
- `/AGENTS.md` adalah entry point ringkas yang dibaca agent dari repository root.
- `/.agents/skills/` adalah lokasi skill bersama yang ditemukan Kilo, Antigravity, dan tool yang mendukung format Agent Skills.

## Task aktif

**LP-01 — Refactor landing page `/` saja.** Menu lain, SPMB, CBT, portal, CMS, database, route, dan shared layout tetap di luar scope.

## Cara menggunakan

1. Terapkan patch ini ke root repository `smatalmuminofficial/` dengan mempertahankan file lama yang tidak disebutkan.
2. Buka workspace AI agent pada root repository `smatalmuminofficial/`, bukan hanya folder `refactor-v2.0/`, agar agent melihat source code, `AGENTS.md`, dan `.agents/skills/` sekaligus.
3. Gunakan prompt di `LANDING-PAGE-IMPLEMENTATION-PROMPT.txt`.
4. Tetapkan satu implementer. Agent lain hanya review read-only.
5. Uji lokal sebelum keputusan deploy dibuat secara terpisah.

## Dokumen lama di folder ini

File datar `LP-01-LANDING-PAGE.md` dan `06-REFERENCES.md` dipertahankan sebagai pointer agar tautan lama tidak membingungkan. Dokumen kanonis berada di `docs/ai-refactor/`.
