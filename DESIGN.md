# DESIGN.md — SMA Terpadu Al-Mu'min

Dokumen ringkas arah desain. **Sumber kanonik detail** adalah
[`docs/design.md`](docs/design.md).

## Arah

- **Produk**: Website sekolah + portal admin/guru/siswa/CBT SMA Terpadu Al-Mu'min.
- **Karakter**: Modern, profesional, edukatif; minimalis dengan identitas jelas.
- **Palet identitas**: hijau sekolah, emas, krem, hijau gelap (nilai token final di
  `docs/design.md` / CSS variables).
- **Dial**: ENERGY 3 / RHYTHM 3 / MOTION 2.
- **Bahasa utama**: Indonesia.

## Prinsip

- Design system adalah sumber kebenaran, bukan mockup dekoratif.
- Tidak ada klaim palsu, statistik dummy, atau angka tanpa sumber.
- Semua aksi UI punya perilaku nyata, status, dan feedback.
- Aksesibilitas wajib: kontras WCAG AA, focus-visible, target sentuh 44px, responsif.
- Hormati `prefers-reduced-motion: reduce` untuk gerak non-esensial.
- Jangan pakai `localStorage`/`sessionStorage` untuk data sensitif.

## Rujukan

- [`docs/design.md`](docs/design.md) — token visual, komponen, layout (kanonik).
- [`docs/ui-ux-modern.md`](docs/ui-ux-modern.md) — alur dan perilaku UX.
- [`docs/anti-slop.md`](docs/anti-slop.md) — batas kualitas implementasi.
- [`docs/prd.md`](docs/prd.md) — kebutuhan fitur dan acceptance criteria.
- [`docs/V2-CONTRACT.md`](docs/V2-CONTRACT.md) — guardrail refactor v2.0.
