# Workflow and Required Output

## Workflow

1. **Preflight (read-only):** catat branch, `git status --short`, `git diff --stat`, dan diff aktif. Jangan reset/stash/checkout atau menimpa pekerjaan pengguna.
2. **Baseline:** periksa homepage saat ini. Jalankan tes baseline bila database test tersedia dan terverifikasi; jangan arahkan tes ke database produksi.
3. **Audit:** maksimal 10 temuan berdampak. Setiap temuan punya bukti file/selector/route/screenshot/reproduction steps.
4. **Plan:** maksimal 5 langkah implementasi; cantumkan daftar file yang akan disentuh dan alasan. Target ≤5 file source untuk LP-01.
5. **Implement:** kerjakan satu task saja. Prioritaskan view homepage dan CSS `.page-home`. Controller/JS hanya jika kebutuhan terbukti.
6. **Verify:** jalankan lint PHP untuk file berubah, full PHPUnit jika lingkungan test siap, `git diff --check`, pengecekan link/asset, dan smoke visual desktop/mobile jika browser tersedia.
7. **Review:** pastikan `git diff --name-only` tidak menunjukkan file di luar scope. Konfirmasi halaman lain tidak berubah.
8. **Report:** gunakan format di bawah. Jangan deploy/push/merge.

## Wajib berhenti jika

- Perlu mengubah `app/Views/layouts/public.php`.
- Perlu mengubah route, schema/migration, auth/session/role/CSRF, CMS contract, service/repository, SPMB, CBT, portal, atau data produksi.
- Data/foto/klaim yang dibutuhkan belum tersedia atau belum disetujui.
- Ada perubahan pengguna yang akan tertimpa.

Berhenti dengan laporan dampak dan usulan task terpisah; jangan mencari workaround di luar scope.

## Format output agent

### 1. Ringkasan
- Task dan status.
- Apa yang berubah dan tidak berubah.

### 2. Baseline dan temuan
| ID | Prioritas | Bukti | Dampak | Keputusan |

### 3. Rencana dan keputusan desain
- Maksimal 5 langkah.
- Referensi yang dipakai (maksimal dua) dan pola yang diadaptasi.

### 4. File berubah
| File | Perubahan | Alasan | Risiko |

### 5. Verifikasi
| Pemeriksaan | Status PASS/FAIL/NOT RUN | Bukti/command | Catatan |

### 6. Visual
- Screenshot sebelum/sesudah desktop dan mobile bila browser tersedia.
- Jika tidak tersedia, tulis NOT RUN; jangan membuat klaim tampilan sudah terverifikasi.

### 7. Acceptance criteria
Checklist dari task LP-01 dengan PASS/FAIL/NOT RUN dan bukti.

### 8. Risiko dan rollback
- Risiko tersisa.
- Cara mengembalikan file yang berubah (berdasarkan diff/commit), tanpa reset massal.

### 9. Scope confirmation
Konfirmasi eksplisit apakah route, layout bersama, halaman non-home, SPMB, CBT, portal, CMS, database, auth, dan deployment tersentuh atau tidak.
