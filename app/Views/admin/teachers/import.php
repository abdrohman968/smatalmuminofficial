<?php
ob_start();
/**
 * @var array|null $preview
 * @var string $csrf
 */
?>
<?php if (!$preview): ?>
    <div class="page-head">
        <div class="page-title">
            <h1>Import Data Guru</h1>
            <p>Tambah banyak akun guru sekaligus dari file Excel (.xlsx). Setiap baris membuat akun login dan profil guru.</p>
        </div>
        <div class="page-actions">
            <a href="/admin/teachers" class="btn btn-secondary">
                <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                Kembali ke Data Guru
            </a>
        </div>
    </div>

    <div class="card" style="max-width:680px;padding:26px 28px;">
        <form method="post" action="/admin/teachers/import/preview" enctype="multipart/form-data">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

            <label class="import-drop" for="teacherExcelFilePage">
                <span class="import-drop-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h4M8 17h2"/></svg>
                    <span class="import-drop-badge">XLSX</span>
                </span>
                <span class="import-drop-title">Pilih file Excel untuk diimport</span>
                <span class="import-drop-row">
                    <span class="btn btn-secondary btn-sm">Pilih File</span>
                    <span class="import-drop-name" id="teacherExcelNamePage">Tidak ada file yang dipilih</span>
                </span>
                <input type="file" id="teacherExcelFilePage" name="excel" accept=".xlsx,.xls" required onchange="document.getElementById('teacherExcelNamePage').textContent = this.files.length ? this.files[0].name : 'Tidak ada file yang dipilih';">
            </label>

            <div class="import-format">
                <strong>FORMAT EXCEL (.XLSX):</strong>
                <code>NIP | Nama Lengkap | Email | Username | Password | Status</code>
                <span>Kolom wajib: NIP dan Nama Lengkap. Username opsional (default NIP). Password opsional; jika kosong sistem membuat password acak dan menampilkannya sekali setelah import. Password yang diisi minimal 6 karakter.</span>
                <span>Password yang disimpan dapat dilihat kembali oleh admin di kolom <strong>Password</strong> Data Guru.</span>
                <a href="/admin/teachers/import/template">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>
                    Download Template Excel
                </a>
            </div>

            <button type="submit" class="btn btn-emerald btn-block" style="min-height:48px;font-size:14.5px;">Mulai Import</button>
        </form>
    </div>
<?php else: ?>
    <div class="page-head">
        <div class="page-title">
            <h1>Preview Import Data Guru</h1>
            <p>Periksa hasil validasi file sebelum menyimpan data ke database.</p>
        </div>
        <div class="page-actions">
            <a href="/admin/teachers/import" class="btn btn-secondary">Upload Ulang</a>
            <a href="/admin/teachers" class="btn btn-secondary">Kembali ke Data Guru</a>
        </div>
    </div>

    <div class="filter-card" style="display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap;">
        <div>
            <div style="font-size:15px;font-weight:700;color:var(--ink-800);">Hasil Pemeriksaan File</div>
            <p class="muted" style="margin:4px 0 0;font-size:13px;">
                Total <strong><?= (int)$preview['total_rows'] ?></strong> baris terdeteksi &bull;
                <span style="color:var(--success);font-weight:600;"><?= (int)$preview['valid_count'] ?> baris valid</span> &bull;
                <span style="color:var(--danger);font-weight:600;"><?= (int)$preview['invalid_count'] ?> baris bermasalah</span>
            </p>
        </div>
        <?php if ((int)$preview['valid_count'] > 0): ?>
            <form method="post" action="/admin/teachers/import/commit" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;" data-confirm="Simpan <?= (int)$preview['valid_count'] ?> guru valid?" data-confirm-title="Simpan Data Guru?" data-confirm-ok="Ya, Simpan" data-confirm-danger="false">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="batch_id" value="<?= htmlspecialchars($preview['batch_id'], ENT_QUOTES, 'UTF-8') ?>">
                <select name="duplicate_strategy" class="filter-select" style="min-height:44px;">
                    <option value="skip">Lewati data lama</option>
                    <option value="update">Perbarui data lama</option>
                </select>
                <button type="submit" class="btn btn-primary">
                    Simpan <?= (int)$preview['valid_count'] ?> Guru
                </button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (!empty($preview['invalid_rows'])): ?>
        <div class="table-card" style="margin-bottom:20px;border-color:#fca5a5;">
            <div style="padding:14px 20px;background:#fef2f2;border-bottom:1px solid #fca5a5;color:#991b1b;font-weight:700;font-size:13px;">
                Baris Bermasalah (<?= count($preview['invalid_rows']) ?> baris tidak dapat diimpor)
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width:70px;">BARIS</th>
                            <th>NIP</th>
                            <th>NAMA</th>
                            <th>EMAIL</th>
                            <th style="color:var(--danger);">PENYEBAB</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($preview['invalid_rows'] as $inv): ?>
                            <tr>
                                <td><strong>#<?= (int)$inv['row_number'] ?></strong></td>
                                <td><?= htmlspecialchars((string)($inv['nip'] ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string)($inv['nama'] ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string)($inv['email'] ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td style="color:var(--danger);"><?= htmlspecialchars((string)$inv['errors'], ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($preview['valid_preview'])): ?>
        <div class="table-card">
            <div style="padding:14px 20px;border-bottom:1px solid var(--border);font-weight:700;font-size:13px;color:var(--ink-700);">
                Pratinjau Baris Siap Diimpor (<?= count($preview['valid_preview']) ?> baris pertama)
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width:70px;">BARIS</th>
                            <th>NIP</th>
                            <th>NAMA LENGKAP</th>
                            <th>EMAIL</th>
                            <th>USERNAME</th>
                            <th>STATUS</th>
                            <th>CATATAN</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($preview['valid_preview'] as $v): ?>
                            <tr>
                                <td>#<?= (int)$v['row_number'] ?></td>
                                <td><strong><?= htmlspecialchars((string)$v['nip'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                <td><?= htmlspecialchars((string)$v['nama'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string)($v['email'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><code class="mono" style="font-size:12px;"><?= htmlspecialchars((string)$v['username'], ENT_QUOTES, 'UTF-8') ?></code></td>
                                <td>
                                    <?php if ((int)$v['is_active'] === 1): ?>
                                        <span class="badge badge-success">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge badge-neutral">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($v['is_existing']): ?>
                                        <span class="badge badge-warning">Sudah Terdaftar</span>
                                    <?php else: ?>
                                        <span class="badge badge-success">Guru Baru</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php
$content = ob_get_clean();
$activeMenu = 'teachers';
require dirname(__DIR__, 2) . '/layouts/admin.php';
