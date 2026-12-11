<?php
ob_start();
/**
 * @var array $pagination
 * @var array $classes
 * @var array $majors
 * @var string $search
 * @var int|null $majorFilter
 * @var int|null $classFilter
 * @var array<string, string>|null $createdCredentials
 * @var bool $canRevealPassword
 * @var string $csrf
 */
$pageBase = ($pagination['page'] - 1) * $pagination['per_page'];
$queryBase = '&search=' . urlencode($search)
    . '&major_id=' . urlencode((string)($majorFilter ?? ''))
    . '&class_id=' . urlencode((string)($classFilter ?? ''));
$hasFilter = $search !== '' || $majorFilter !== null || $classFilter !== null;
?>
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
            </span>
            Data Siswa
        </h1>
        <p>Kelola informasi siswa dan relasi dengan kelas.</p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-emerald" data-modal-open="modalImportStudent">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>
            Import
        </button>
        <button type="button" class="btn btn-primary" data-modal-open="modalCreateStudent">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Siswa
        </button>
    </div>
</div>

<?php if (!empty($createdCredentials)): ?>
        <div class="info-note" style="margin-bottom:18px;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
        <div>
            Password awal <?= htmlspecialchars((string)['name'], ENT_QUOTES, 'UTF-8') ?>:
            <code class="mono"><?= htmlspecialchars((string)['username'], ENT_QUOTES, 'UTF-8') ?></code> /
            <code class="mono"><?= htmlspecialchars((string)['password'], ENT_QUOTES, 'UTF-8') ?></code>.
            Catat sekarang; tidak ditampilkan lagi.
        </div>
    </div>
<?php endif; ?>

<form method="get" action="/admin/students" class="filter-card" data-auto-filter>
    <div class="filter-grid" style="grid-template-columns:repeat(3, minmax(180px, 1fr));">
        <div class="search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
            <input type="text" name="search" placeholder="Nama atau NISN..." aria-label="Cari siswa" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <select name="major_id" class="filter-select" aria-label="Filter jurusan">
            <option value="">Semua Jurusan</option>
            <?php foreach ($majors as $m): ?>
                <option value="<?= (int)$m['id'] ?>" <?= $majorFilter === (int)$m['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="class_id" class="filter-select" aria-label="Filter kelas">
            <option value="">Semua Kelas</option>
            <?php foreach ($classes as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $classFilter === (int)$c['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="sr-only">Terapkan filter</button>
    </div>
</form>

<div class="table-card">
    <div class="table-responsive">
        <table class="data-table" data-stack>
            <thead>
                <tr>
                    <th style="width: 50px;">NO</th>
                    <th style="width: 140px;">NISN</th>
                    <th>NAMA LENGKAP</th>
                    <th style="width: 60px; text-align: center;">JK</th>
                    <th style="width: 130px;">KELAS</th>
                    <th style="width: 140px;">USERNAME</th>
                    <th style="width: 110px; text-align: center;">PASSWORD</th>
                    <th style="width: 60px; text-align: center;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pagination['data'])): ?>
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <span class="empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0"/><path d="M19 8v6M22 11h-6"/></svg>
                                </span>
                                <h3><?= $hasFilter ? 'Siswa Tidak Ditemukan' : 'Belum Ada Data Siswa' ?></h3>
                                <p><?= $hasFilter ? 'Coba ubah kata kunci atau filter jurusan dan kelas.' : 'Tambahkan siswa secara manual atau import data peserta sekaligus dari file Excel.' ?></p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pagination['data'] as $idx => $s): ?>
                        <?php
                        $rowJson = htmlspecialchars(json_encode([
                            'id' => (int)$s['id'],
                            'student_number' => $s['student_number'],
                            'nisn' => $s['nisn'],
                            'full_name' => $s['full_name'],
                            'class_id' => $s['class_id'] !== null ? (int)$s['class_id'] : null,
                            'gender' => $s['gender'],
                            'username' => $s['username'],
                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                        $jkLabel = strtoupper((string)($s['gender'] ?? '')) === 'F' ? 'P' : 'L';
                        ?>
                        <tr>
                            <td class="is-index" data-label="NO"><span class="row-index"><?= $pageBase + $idx + 1 ?></span></td>
                            <td data-label="NISN"><span class="cell-title" style="font-weight:600;font-size:13px;"><?= htmlspecialchars((string)$s['nisn'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="stack-lead" data-label="Nama Lengkap">
                                <span class="cell-title" style="font-weight:600;"><?= htmlspecialchars((string)$s['full_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if ((int)$s['is_active'] !== 1): ?>
                                    <span class="badge badge-neutral" style="font-size:11px;padding:1px 6px;margin-left:6px;">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="JK" style="text-align:center;">
                                <span class="badge <?= $jkLabel === 'L' ? 'badge-info' : 'badge-warning' ?>" style="font-size:11px;padding:2px 7px;">
                                    <?= $jkLabel ?>
                                </span>
                            </td>
                            <td class="cell-muted" data-label="Kelas" style="font-weight:500;"><?= htmlspecialchars((string)($s['class_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td data-label="Username"><code class="mono" style="font-size:12px;color:var(--brand-700);"><?= htmlspecialchars((string)$s['username'], ENT_QUOTES, 'UTF-8') ?></code></td>
                            <td data-label="Password" style="text-align:center;">
                                <?php if (empty($canRevealPassword)): ?>
                                    <span class="cell-muted">-</span>
                                <?php elseif (!empty($s['password_plain'])): ?>
                                    <div class="credential-cell">
                                        <button type="button" class="icon-link credential-reveal"
                                                data-reveal-url="/admin/students/<?= (int)$s['id'] ?>/reveal-password"
                                                data-target="credential-<?= (int)$s['id'] ?>"
                                                aria-label="Tampilkan password awal" title="Tampilkan password awal">
                                            <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                            <svg class="eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.7 5.1A11.5 11.5 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-4.1 4.4"/><path d="M14.1 14.1a3 3 0 0 1-4.2-4.2"/><path d="M9.5 5.4A16 16 0 0 0 2 12s3.6 7 10 7a11.4 11.4 0 0 0 5.2-1.2"/><path d="m2 2 20 20"/></svg>
                                        </button>
                                        <span class="mono credential-value" id="credential-<?= (int)$s['id'] ?>" hidden></span>
                                    </div>
                                <?php else: ?>
                                    <span class="cell-muted" title="Password awal tidak tersimpan. Gunakan Reset Password.">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="stack-actions" data-label="Aksi" style="text-align:center;">
                                <div class="menu-wrap">
                                    <button type="button" class="icon-link" aria-label="Menu aksi siswa" data-action="toggleRowMenu">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="5" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="19" r="1.5"/></svg>
                                    </button>
                                    <div class="menu-pop">
                                        <button type="button" class="menu-item" data-item="<?= $rowJson ?>" data-action="editStudent">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                            Edit Data Siswa
                                        </button>
                                        <button type="button" class="menu-item" data-item="<?= $rowJson ?>" data-action="resetStudentPassword">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="7.5" cy="15.5" r="4.5"/><path d="m10.7 12.3 8.3-8.3"/><path d="m16 7 2 2"/><path d="m18.5 4.5 2 2"/></svg>
                                            Reset Password
                                        </button>
                                        <form method="post" action="/admin/students/<?= (int)$s['id'] ?>/toggle" data-confirm="Ubah status keaktifan akun siswa ini?" data-confirm-title="Ubah Status Akun Siswa?" data-confirm-ok="Ya, Ubah" data-confirm-danger="false">
                                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="page" value="<?= (int)($_GET['page'] ?? 1) ?>">
                                            <button type="submit" class="menu-item">
                                                <?php if ((int)$s['is_active'] === 1): ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m17 8 5 5"/><path d="m22 8-5 5"/></svg>
                                                    Nonaktifkan Akun
                                                <?php else: ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m16 11 2 2 4-4"/></svg>
                                                    Aktifkan Akun
                                                <?php endif; ?>
                                            </button>
                                        </form>
                                        <form method="post" action="/admin/students/<?= (int)$s['id'] ?>/delete" data-confirm="Hapus data siswa ini? Jika masih punya riwayat ujian/kehadiran/PPDB, penghapusan akan ditolak. Gunakan Nonaktifkan untuk menjaga riwayat." data-confirm-title="Hapus Data Siswa?" data-confirm-ok="Hapus Siswa">
                                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="page" value="<?= (int)($_GET['page'] ?? 1) ?>">
                                            <button type="submit" class="menu-item danger">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                                Hapus Siswa
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pagination['total'] > 0): ?>
        <div class="table-footer">
            <span class="muted">
                Menampilkan <strong><?= $pageBase + 1 ?></strong>–<strong><?= min($pagination['total'], $pagination['page'] * $pagination['per_page']) ?></strong>
                dari <strong><?= $pagination['total'] ?></strong> siswa
            </span>
            <div class="pagination-links">
                <?php if ($pagination['page'] > 1): ?>
                    <a href="?page=<?= $pagination['page'] - 1 ?><?= $queryBase ?>" class="page-link">&laquo;</a>
                <?php endif; ?>
                <?php for ($p = 1; $p <= $pagination['total_pages']; $p++): ?>
                    <a href="?page=<?= $p ?><?= $queryBase ?>" class="page-link <?= $p === $pagination['page'] ? 'active' : '' ?>"><?= $p ?></a>
                <?php endfor; ?>
                <?php if ($pagination['page'] < $pagination['total_pages']): ?>
                    <a href="?page=<?= $pagination['page'] + 1 ?><?= $queryBase ?>" class="page-link">&raquo;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Tambah Siswa -->
<div id="modalCreateStudent" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Siswa</h3>
            <button type="button" class="modal-close" data-modal-close="modalCreateStudent" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="/admin/students">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="page" value="<?= (int)($_GET['page'] ?? 1) ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label style="display:block;margin-bottom:8px;font-size:14px;font-weight:600;color:var(--ink-800);">NISN</label>
                    <input type="text" name="nisn" required maxlength="40" class="form-control" placeholder="Contoh: 12345678">
                </div>
                <div class="form-group">
                    <label style="display:block;margin-bottom:8px;font-size:14px;font-weight:600;color:var(--ink-800);">Password Awal (opsional)</label>
                    <input type="text" name="password" minlength="6" maxlength="72" class="form-control" placeholder="Kosongkan untuk dibuat otomatis">
                </div>
                <div class="form-group">
                    <label style="display:block;margin-bottom:8px;font-size:14px;font-weight:600;color:var(--ink-800);">Nama Lengkap</label>
                    <input type="text" name="full_name" required maxlength="160" class="form-control" placeholder="Masukkan nama siswa">
                </div>
                <div class="form-group">
                    <label style="display:block;margin-bottom:8px;font-size:14px;font-weight:600;color:var(--ink-800);">Kelas</label>
                    <select name="class_id" required class="form-control">
                        <option value="">-- Pilih Kelas --</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?><?= !empty($c['major_name']) ? ' (' . htmlspecialchars($c['major_name'], ENT_QUOTES, 'UTF-8') . ')' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-block" style="min-height:48px;font-size:14.5px;">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Import Siswa -->
<div id="modalImportStudent" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header" style="background:var(--brand-500);">
            <h3>Import Siswa</h3>
            <button type="button" class="modal-close" data-modal-close="modalImportStudent" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="/admin/students/import/preview" enctype="multipart/form-data">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="page" value="<?= (int)($_GET['page'] ?? 1) ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label style="display:block;margin-bottom:8px;font-size:14px;font-weight:600;color:var(--ink-800);">Kelas Tujuan <span class="muted" style="font-weight:500;">(opsional)</span></label>
                    <select name="class_id" class="form-control">
                        <option value="">-- Gunakan kolom Kelas pada file --</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?><?= !empty($c['major_name']) ? ' (' . htmlspecialchars($c['major_name'], ENT_QUOTES, 'UTF-8') . ')' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <label class="import-drop" for="studentCsvFile">
                    <span class="import-drop-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h4M8 17h2"/></svg>
                        <span class="import-drop-badge">XLSX</span>
                    </span>
                    <span class="import-drop-title">Pilih file Excel untuk diimport</span>
                    <span class="import-drop-row">
                        <span class="btn btn-secondary btn-sm">Pilih File</span>
                        <span class="import-drop-name" id="studentCsvName">Tidak ada file yang dipilih</span>
                    </span>
                    <input type="file" id="studentCsvFile" name="excel" accept=".xlsx,.xls" required onchange="document.getElementById('studentCsvName').textContent = this.files.length ? this.files[0].name : 'Tidak ada file yang dipilih';">
                </label>

                <div class="import-format">
                    <strong>FORMAT EXCEL (.XLSX):</strong>
                    <code>NIS | NISN | Nama Lengkap | Kelas | Jenis Kelamin | Username | Password</code>
                    <span>Kolom wajib: NIS dan Nama Lengkap. Kelas diambil dari pilihan di atas.</span>
                    <span><strong>Password opsional.</strong> Jika dikosongkan, sistem membuat password acak dan menampilkannya sekali setelah import.</span>
                    <span>Password yang disimpan dapat dilihat kembali oleh admin di kolom <strong>Password</strong> Data Siswa.</span>
                    <a href="/admin/students/import/template">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>
                        Download Template Excel
                    </a>
                </div>

                <button type="submit" class="btn btn-emerald btn-block" style="min-height:48px;font-size:14.5px;">
                    Mulai Import
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Siswa -->
<div id="modalEditStudent" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Data Siswa</h3>
            <button type="button" class="modal-close" data-modal-close="modalEditStudent" aria-label="Tutup">&times;</button>
        </div>
        <form id="formEditStudent" method="post" action="">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="page" value="<?= (int)($_GET['page'] ?? 1) ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label>NIS</label>
                    <input type="text" id="editStudentNumber" name="student_number" required maxlength="40" class="form-control">
                </div>
                <div class="form-group">
                    <label>NISN</label>
                    <input type="text" id="editNisn" name="nisn" maxlength="40" class="form-control">
                </div>
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" id="editStudentName" name="full_name" required maxlength="160" class="form-control">
                </div>
                <div class="form-group">
                    <label>Kelas</label>
                    <select id="editStudentClassId" name="class_id" required class="form-control">
                        <option value="">-- Pilih Kelas --</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Jenis Kelamin</label>
                    <select id="editStudentGender" name="gender" class="form-control">
                        <option value="M">Laki-laki (L)</option>
                        <option value="F">Perempuan (P)</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Username</label>
                    <input type="text" id="editStudentUsername" name="username" required maxlength="80" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close="modalEditStudent">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Reset Password Siswa -->
<div id="modalResetStudentPass" class="modal-backdrop">
    <div class="modal is-sm">
        <div class="modal-header">
            <h3>Reset Password Siswa</h3>
            <button type="button" class="modal-close" data-modal-close="modalResetStudentPass" aria-label="Tutup">&times;</button>
        </div>
        <form id="formResetStudentPass" method="post" action="">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="page" value="<?= (int)($_GET['page'] ?? 1) ?>">
            <div class="modal-body">
                <p id="resetStudentLabel" style="font-size:13.5px;color:var(--ink-600);margin-bottom:16px;"></p>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Password Baru</label>
                    <input type="password" name="password" required minlength="6" class="form-control" placeholder="Minimal 6 karakter">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close="modalResetStudentPass">Batal</button>
                <button type="submit" class="btn btn-primary">Reset Password</button>
            </div>
        </form>
    </div>
</div>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
    function editStudent(btn) {
        const s = JSON.parse(btn.dataset.item);
        document.getElementById('formEditStudent').action = (window.__APP_BASE || '') + '/admin/students/' + s.id;
        document.getElementById('editStudentNumber').value = s.student_number || '';
        document.getElementById('editNisn').value = s.nisn || '';
        document.getElementById('editStudentName').value = s.full_name || '';
        document.getElementById('editStudentClassId').value = s.class_id || '';
        document.getElementById('editStudentGender').value = s.gender || 'M';
        document.getElementById('editStudentUsername').value = s.username || '';
        openModal('modalEditStudent');
    }

    function resetStudentPassword(btn) {
        const s = JSON.parse(btn.dataset.item);
        document.getElementById('formResetStudentPass').action = (window.__APP_BASE || '') + '/admin/students/' + s.id + '/reset-password';
        document.getElementById('resetStudentLabel').textContent = 'Atur ulang password login siswa: ' + s.full_name + ' (NISN: ' + (s.nisn || s.student_number) + ').';
        openModal('modalResetStudentPass');
    }
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'students';
require dirname(__DIR__, 2) . '/layouts/admin.php';
