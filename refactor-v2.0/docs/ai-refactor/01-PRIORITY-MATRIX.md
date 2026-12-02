# Priority Matrix

| Prioritas | Definisi | Respons |
|---|---|---|
| P0 — Critical | Insiden terkonfirmasi: outage, kebocoran data/kredensial, data hilang/rusak, atau celah keamanan aktif | Hentikan pekerjaan visual, laporkan bukti dan dampak; tunggu task khusus |
| P1 — High | Alur utama rusak, route penting gagal, penghalang aksesibilitas berat, atau regresi luas yang bisa direproduksi | Eskalasi; jangan memperluas LP-01 tanpa izin |
| P2 — Normal | Sasaran task saat ini: hierarki konten, visual, responsiveness, kejelasan informasi, dan usability | Kerjakan dalam scope dan dengan diff kecil |
| P3 — Low | Polish kecil, inkonsistensi minor, atau penyempurnaan tanpa dampak alur | Catat; kerjakan hanya bila tidak memperlebar scope |
| P4 — Backlog | Ide fitur baru, perubahan arsitektur, atau ide tanpa bukti kebutuhan saat ini | Catat untuk fase berikutnya; jangan implementasikan |

## Aturan prioritas

- LP-01 adalah P2 secara default.
- Preferensi visual bukan otomatis bug P1/P0.
- P0/P1 wajib memiliki bukti: route, file, selector, log yang aman, screenshot, atau langkah reproduksi.
- Temuan yang membutuhkan perubahan shared layout, route, database, SPMB, CBT, portal, atau autentikasi harus dipisahkan menjadi task baru.
- Jangan mengubah skala prioritas hanya agar agent dapat mengambil keputusan di luar kewenangannya.
