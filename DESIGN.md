# DESIGN.md - SMA Terpadu Al-Mu'min

## Arah desain

- Produk: Website SMA Terpadu Al-Mu'min.
- Karakter: Modern, profesional, dan edukatif.
- Nada visual: Minimalis, tetapi tetap punya identitas dan tidak terasa kosong.
- Navigasi: Mudah dipahami, konsisten di seluruh halaman dan fitur.
- Responsif: Desktop dan mobile dirancang sebagai layout yang utuh, bukan salinan ukuran berbeda.
- Gerak: Animasi halus dan fungsional, tidak berlebihan.

## Palet

- Hijau sekolah: warna utama identitas.
- Emas: aksen dan penanda fokus.
- Krem: latar/netral hangat.
- Hijau gelap: teks kuat, anchor, dan area kontras.

Catatan: nilai hex final ditetapkan saat implementasi UI. Semua pasangan teks/latar harus memenuhi kontras WCAG AA (minimal 4.5:1 untuk teks normal).

## Dial

Dial: ENERGY 3 / RHYTHM 3 / MOTION 2

- ENERGY 3 (Bold): tampilan percaya diri, dengan satu focal point yang jelas di setiap layar.
- RHYTHM 3 (Varied): komposisi antar bagian bervariasi; hindari pola kartu identik yang berulang tanpa alasan konten.
- MOTION 2 (Balanced): transisi dan scroll-reveal secukupnya untuk mengarahkan perhatian, bukan dekorasi.

## Catatan implementasi

- Setiap keputusan visual utama diberi alasan satu baris.
- Hindari pola UI generik tanpa tujuan; teknik visual dipakai karena melayani hierarki, identitas, atau keterbacaan.
- State mobile diperiksa sebagai layout tersendiri, termasuk target sentuh minimal 44px.
- Kontrol interaktif harus bisa dipakai keyboard dan punya indikator fokus yang terlihat.
- Hormati `prefers-reduced-motion: reduce` untuk gerak non-esensial.
- Tampilan data menyiapkan state kosong, loading, dan error.