<?php
ob_start();
/**
 * Halaman import data master (Jurusan, Kelas, Mata Pelajaran).
 *
 * @var string $entity  majors|classes|subjects
 * @var array|null $preview
 * @var string $csrf
 */
$config = match ($entity) {
    'majors' => [
        'label' => 'Jurusan',
        'menu' => 'majors',
        'back' => '/admin/majors',
        'preview_url' => '/admin/majors/import/preview',
        'commit_url' => '/admin/majors/import/commit',
        'template_url' => '/admin/majors/import/template',
        'format' => 'Kode (opsional) | Nama Jurusan | Status',
        'note' => 'Kolom wajib: Nama Jurusan. Kode kosong dibuat otomatis dari nama.',
        'file_id' => 'majorExcelFile',
    ],
    'classes' => [
        'label' => 'Kelas',
        'menu' => 'classes',
        'back' => '/admin/classes',
        'preview_url' => '/admin/classes/import/preview',
        'commit_url' => '/admin/classes/import/commit',
        'template_url' => '/admin/classes/import/template',
        'format' => 'Nama Kelas | Jurusan | Tahun Ajaran | Status',
        'note' => 'Kolom wajib: Nama Kelas dan Jurusan. Tahun ajaran kosong memakai tahun ajaran aktif.',
        'file_id' => 'classExcelFile',
    ],
    default => [
        'label' => 'Mata Pelajaran',
        'menu' => 'subjects',
        'back' => '/admin/subjects',
        'preview_url' => '/admin/subjects/import/preview',
        'commit_url' => '/admin/subjects/import/commit',
        'template_url' => '/admin/subjects/import/template',
        'format' => 'Kode (opsional) | Nama Mata Pelajaran | Jurusan | Kelas | Status',
        'note' => 'Kolom wajib: Nama Mata Pelajaran. Jurusan dan Kelas opsional.',
        'file_id' => 'subjectExcelFile',
    ],
};
?>
<?php if (!$preview): ?>
    <div class="page-head">
        <div class="page-title">
            <h1>Import <?= htmlspecialchars($config['label'], ENT_QUOTES, 'UTF-8') ?></h1>
            <p>Tambah banyak data <?= htmlspecialchars(strtolower($config['label']), ENT_QUOTES, 'UTF-8') ?> sekaligus dari file Excel (.xlsx).</p>
        </div>
        <div class="page-actions">
            <a href="<?= htmlspecialchars($config['back'], ENT_QUOTES, 'UTF-8') ?>" class="btn btn-secondary">
                <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                Kembali ke Data <?= htmlspecialchars($config['label'], ENT_QUOTES, 'UTF-8') ?>
            </a>
        </div>
    </div>

    <div class="card" style="max-width:680px;padding:26px 28px;">
        <form method="post" action="<?= htmlspecialchars($config['preview_url'], ENT_QUOTES, 'UTF-8') ?>" enctype="multipart/form-data">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

            <label class="import-drop" for="<?= htmlspecialchars($config['file_id'], ENT_QUOTES, 'UTF-8') ?>">
                <span class="import-drop-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h4M8 17h2"/></svg>
                    <span class="import-drop-badge">XLSX</span>
                </span>
                <span class="import-drop-title">Pilih file Excel untuk diimport</span>
                <span class="import-drop-row">
                    <span class="btn btn-secondary btn-sm">Pilih File</span>
                    <span class="import-drop-name" id="<?= htmlspecialchars($config['file_id'], ENT_QUOTES, 'UTF-8') ?>Name">Tidak ada file yang dipilih</span>
                </span>
                <input type="file" id="<?= htmlspecialchars($config['file_id'], ENT_QUOTES, 'UTF-8') ?>" name="excel" accept=".xlsx,.xls" required onchange="document.getElementById('<?= htmlspecialchars($config['file_id'], ENT_QUOTES, 'UTF-8') ?>Name').textContent = this.files.length ? this.files[0].name : 'Tidak ada file yang dipilih';">
            </label>

            <div class="import-format">
                <strong>FORMAT EXCEL (.XLSX):</strong>
                <code><?= htmlspecialchars($config['format'], ENT_QUOTES, 'UTF-8') ?></code>
                <span><?= htmlspecialchars($config['note'], ENT_QUOTES, 'UTF-8') ?></span>
                <a href="<?= htmlspecialchars($config['template_url'], ENT_QUOTES, 'UTF-8') ?>">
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
            <h1>Preview Import <?= htmlspecialchars($config['label'], ENT_QUOTES, 'UTF-8') ?></h1>
            <p>Periksa hasil validasi file sebelum menyimpan data ke database.</p>
        </div>
        <div class="page-actions">
            <a href="<?= htmlspecialchars($config['back'] . '/import', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-secondary">Upload Ulang</a>
            <a href="<?= htmlspecialchars($config['back'], ENT_QUOTES, 'UTF-8') ?>" class="btn btn-secondary">Kembali ke Data <?= htmlspecialchars($config['label'], ENT_QUOTES, 'UTF-8') ?></a>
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
            <form method="post" action="<?= htmlspecialchars($config['commit_url'], ENT_QUOTES, 'UTF-8') ?>" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;" data-confirm="Simpan <?= (int)$preview['valid_count'] ?> data <?= htmlspecialchars(strtolower($config['label']), ENT_QUOTES, 'UTF-8') ?> valid?" data-confirm-title="Simpan Data?" data-confirm-ok="Ya, Simpan" data-confirm-danger="false">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="batch_id" value="<?= htmlspecialchars($preview['batch_id'], ENT_QUOTES, 'UTF-8') ?>">
                <select name="duplicate_strategy" class="filter-select" style="min-height:44px;">
                    <option value="skip">Lewati data lama</option>
                    <option value="update">Perbarui data lama</option>
                </select>
                <button type="submit" class="btn btn-primary">
                    Simpan <?= (int)$preview['valid_count'] ?> Data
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
                            <?php if ($entity !== 'classes'): ?>
                                <th>KODE</th>
                            <?php endif; ?>
                            <th><?= $entity === 'classes' ? 'NAMA KELAS' : 'NAMA' ?></th>
                            <?php if ($entity === 'subjects'): ?>
                                <th>GRUP</th>
                            <?php endif; ?>
                            <?php if ($entity !== 'majors'): ?>
                                <th>JURUSAN</th>
                            <?php endif; ?>
                            <?php if ($entity === 'classes'): ?>
                                <th>TAHUN AJARAN</th>
                            <?php elseif ($entity === 'subjects'): ?>
                                <th>KELAS</th>
                            <?php endif; ?>
                            <th style="color:var(--danger);">PENYEBAB</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($preview['invalid_rows'] as $inv): ?>
                            <tr>
                                <td><strong>#<?= (int)$inv['row_number'] ?></strong></td>
                                <?php if ($entity !== 'classes'): ?>
                                    <td><?= htmlspecialchars((string)($inv['code'] ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                <?php endif; ?>
                                <td><?= htmlspecialchars((string)($inv['name'] ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                <?php if ($entity === 'subjects'): ?>
                                    <td><?= htmlspecialchars((string)(($inv['group_label'] ?? '') ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                <?php endif; ?>
                                <?php if ($entity !== 'majors'): ?>
                                    <td><?= htmlspecialchars((string)(($inv['major_name'] ?? '') ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                <?php endif; ?>
                                <?php if ($entity === 'classes'): ?>
                                    <td><?= htmlspecialchars((string)($inv['academic_year'] ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                <?php elseif ($entity === 'subjects'): ?>
                                    <td><?= htmlspecialchars((string)(($inv['class_name'] ?? '') ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                <?php endif; ?>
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
                            <?php if ($entity !== 'classes'): ?>
                                <th>KODE</th>
                            <?php endif; ?>
                            <th><?= $entity === 'classes' ? 'NAMA KELAS' : 'NAMA' ?></th>
                            <?php if ($entity === 'subjects'): ?>
                                <th>GRUP</th>
                            <?php endif; ?>
                            <?php if ($entity !== 'majors'): ?>
                                <th>JURUSAN</th>
                            <?php endif; ?>
                            <?php if ($entity === 'classes'): ?>
                                <th>TAHUN AJARAN</th>
                                <th>TINGKAT</th>
                            <?php elseif ($entity === 'subjects'): ?>
                                <th>KELAS</th>
                            <?php endif; ?>
                            <th>STATUS</th>
                            <th>CATATAN</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($preview['valid_preview'] as $v): ?>
                            <tr>
                                <td>#<?= (int)$v['row_number'] ?></td>
                                <?php if ($entity !== 'classes'): ?>
                                    <td><code class="mono" style="font-size:12px;"><?= htmlspecialchars((string)$v['code'], ENT_QUOTES, 'UTF-8') ?></code></td>
                                <?php endif; ?>
                                <td><strong><?= htmlspecialchars((string)$v['name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                <?php if ($entity === 'subjects'): ?>
                                    <td><?= htmlspecialchars((string)($v['group_label'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <?php endif; ?>
                                <?php if ($entity !== 'majors'): ?>
                                    <td><?= htmlspecialchars((string)(($v['major_name'] ?? '') ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                <?php endif; ?>
                                <?php if ($entity === 'classes'): ?>
                                    <td><?= htmlspecialchars((string)$v['academic_year'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= (int)$v['grade_level'] ?></td>
                                <?php elseif ($entity === 'subjects'): ?>
                                    <td><?= htmlspecialchars((string)(($v['class_name'] ?? '') ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                <?php endif; ?>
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
                                        <span class="badge badge-success">Baru</span>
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
$activeMenu = $config['menu'];
require dirname(__DIR__, 2) . '/layouts/admin.php';
