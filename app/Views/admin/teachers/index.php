<?php
ob_start();
/**
 * @var array $pagination
 * @var string $search
 * @var int|null $statusFilter
 * @var bool $canRevealPassword
 * @var string $csrf
 */
$pageBase = ($pagination['page'] - 1) * $pagination['per_page'];
$queryBase = '&search=' . urlencode($search) . '&status=' . urlencode((string)($statusFilter ?? ''));
?>
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/></svg>
            </span>
            Data Guru
        </h1>
        <p>Kelola data pendidik, hak akses pembuatan soal, dan akun pengawas ujian.</p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-emerald" data-modal-open="modalImportTeacher">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>
            Import
        </button>
        <button type="button" class="btn btn-primary" data-modal-open="modalCreateTeacher">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Guru
        </button>
    </div>
</div>

<form method="get" action="/admin/teachers" class="filter-card" data-auto-filter>
    <div class="filter-grid" style="grid-template-columns:minmax(240px,2fr) minmax(180px,1fr) minmax(160px,1fr);">
        <div class="search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
            <input type="text" name="search" placeholder="Cari nama, NIP, atau username..." aria-label="Cari guru" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <select name="subject_id" class="filter-select" aria-label="Filter mata pelajaran yang diampu">
            <option value="">Semua Mapel</option>
            <?php foreach ($subjects ?? [] as $subj): ?>
                <option value="<?= (int)$subj['id'] ?>" <?= (($subjectFilter ?? null) === (int)$subj['id']) ? 'selected' : '' ?>><?= htmlspecialchars((string)$subj['name'], ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="filter-select" aria-label="Status guru">
            <option value="">Semua Status</option>
            <option value="1" <?= $statusFilter === 1 ? 'selected' : '' ?>>Aktif</option>
            <option value="0" <?= $statusFilter === 0 ? 'selected' : '' ?>>Nonaktif</option>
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
                    <th>NAMA GURU &amp; MAPEL</th>
                    <th style="width: 150px;">USERNAME</th>
                    <th style="width: 110px; text-align: center;">PASSWORD</th>
                    <th style="width: 120px; text-align: center;">BANK SOAL</th>
                    <th style="width: 90px; text-align: center;">STATUS</th>
                    <th style="width: 60px; text-align: center;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pagination['data'])): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <span class="empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5"/><path d="M22 10v6"/></svg>
                                </span>
                                <h3>Belum Ada Data Guru</h3>
                                <p>Tambahkan akun guru secara manual atau import data pendidik sekaligus dari file Excel.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pagination['data'] as $idx => $t): ?>
                        <?php
                        $rowJson = htmlspecialchars(json_encode([
                            'id' => (int)$t['id'],
                            'full_name' => (string)$t['full_name'],
                            'employee_number' => (string)($t['employee_number'] ?? ''),
                            'username' => (string)$t['username'],
                            'subject_ids' => (string)($t['subject_ids'] ?? ''),
                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                        ?>
                        <tr>
                            <td class="is-index" data-label="NO"><span class="row-index"><?= $pageBase + $idx + 1 ?></span></td>
                            <td class="stack-lead" data-label="Nama Guru &amp; Mapel">
                                <span class="cell-title" style="font-weight:600;font-size:13.5px;"><?= htmlspecialchars((string)$t['full_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                <div class="cell-sub" style="margin-top:2px;font-size:11.5px;color:var(--brand-700);font-weight:500;white-space:normal;line-height:1.4;">
                                    <?php if (!empty($t['subject_names'])): ?>
                                        <span style="display:inline-flex;align-items:center;gap:4px;">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:12px;height:12px;flex-shrink:0;"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/><path d="M6 6h10M6 10h10"/></svg>
                                            <?= htmlspecialchars((string)$t['subject_names'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:var(--ink-400);font-style:italic;">Belum ada mapel diampu</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td data-label="Username">
                                <code class="mono" style="font-size:12px;color:var(--brand-700);font-weight:600;"><?= htmlspecialchars((string)$t['username'], ENT_QUOTES, 'UTF-8') ?></code>
                            </td>
                            <td data-label="Password" style="text-align:center;">
                                <?php if (empty($canRevealPassword)): ?>
                                    <span class="cell-muted">-</span>
                                <?php elseif (!empty($t['password_plain'])): ?>
                                    <div class="credential-cell">
                                        <button type="button" class="icon-link credential-reveal"
                                                data-reveal-url="/admin/teachers/<?= (int)$t['id'] ?>/reveal-password"
                                                data-target="credential-teacher-<?= (int)$t['id'] ?>"
                                                aria-label="Tampilkan password awal" title="Tampilkan password awal">
                                            <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                            <svg class="eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.7 5.1A11.5 11.5 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-4.1 4.4"/><path d="M14.1 14.1a3 3 0 0 1-4.2-4.2"/><path d="M9.5 5.4A16 16 0 0 0 2 12s3.6 7 10 7a11.4 11.4 0 0 0 5.2-1.2"/><path d="m2 2 20 20"/></svg>
                                        </button>
                                        <span class="mono credential-value" id="credential-teacher-<?= (int)$t['id'] ?>" hidden></span>
                                    </div>
                                <?php else: ?>
                                    <span class="cell-muted" title="Password awal tidak tersimpan. Gunakan Reset Password.">-</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Bank Soal" style="text-align:center;">
                                <span class="badge <?= (int)$t['questions_count'] > 0 ? 'badge-info' : 'badge-neutral' ?>" style="font-size:11px;padding:3px 8px;font-weight:600;">
                                    <?= (int)$t['questions_count'] ?> butir
                                </span>
                            </td>
                            <td data-label="Status" style="text-align:center;">
                                <?php if ((int)$t['is_active'] === 1): ?>
                                    <span class="badge badge-success" style="font-size:11px;padding:3px 8px;font-weight:600;">Aktif</span>
                                <?php else: ?>
                                    <span class="badge badge-neutral" style="font-size:11px;padding:3px 8px;">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="stack-actions" data-label="Aksi" style="text-align:center;">
                                <div class="menu-wrap">
                                    <button type="button" class="icon-link" aria-label="Menu aksi guru" data-action="toggleRowMenu">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="5" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="19" r="1.5"/></svg>
                                    </button>
                                    <div class="menu-pop">
                                        <button type="button" class="menu-item" data-item="<?= $rowJson ?>" data-action="editTeacher">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                            Edit Data Guru
                                        </button>
                                        <button type="button" class="menu-item" data-item="<?= $rowJson ?>" data-action="resetTeacherPassword">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="7.5" cy="15.5" r="4.5"/><path d="m10.7 12.3 8.3-8.3"/><path d="m16 7 2 2"/><path d="m18.5 4.5 2 2"/></svg>
                                            Reset Password
                                        </button>
                                        <form method="post" action="/admin/teachers/<?= (int)$t['id'] ?>/toggle" data-confirm="Ubah status keaktifan akun guru ini?" data-confirm-title="Ubah Status Akun Guru?" data-confirm-ok="Ya, Ubah" data-confirm-danger="false">
                                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="page" value="<?= (int)($_GET['page'] ?? 1) ?>">
                                            <button type="submit" class="menu-item">
                                                <?php if ((int)$t['is_active'] === 1): ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m17 8 5 5"/><path d="m22 8-5 5"/></svg>
                                                    Nonaktifkan Akun
                                                <?php else: ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m16 11 2 2 4-4"/></svg>
                                                    Aktifkan Akun
                                                <?php endif; ?>
                                            </button>
                                        </form>
                                        <form method="post" action="/admin/teachers/<?= (int)$t['id'] ?>/delete" data-confirm="Hapus data guru ini? Jika masih terkait bank soal/ujian/token/wali kelas/penugasan mapel, penghapusan akan ditolak. Gunakan Nonaktifkan untuk menjaga riwayat." data-confirm-title="Hapus Data Guru?" data-confirm-ok="Hapus Guru">
                                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="page" value="<?= (int)($_GET['page'] ?? 1) ?>">
                                            <button type="submit" class="menu-item danger">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                                Hapus Guru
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
                dari <strong><?= $pagination['total'] ?></strong> guru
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

<!-- Modal Tambah Guru -->
<div id="modalCreateTeacher" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Guru</h3>
            <button type="button" class="modal-close" data-modal-close="modalCreateTeacher" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="/admin/teachers">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="page" value="<?= (int)($_GET['page'] ?? 1) ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label>Nama Lengkap &amp; Gelar</label>
                    <input type="text" name="full_name" required maxlength="160" class="form-control" placeholder="Ustadz Ahmad Farhan, S.Pd.">
                </div>
                <div class="form-group">
                    <label>NIP / No. Induk Pegawai</label>
                    <input type="text" name="employee_number" required maxlength="40" class="form-control" placeholder="PEG-202601001">
                </div>
                <div class="form-group">
                    <label>Username Login</label>
                    <input type="text" name="username" required maxlength="80" class="form-control" placeholder="ahmad.farhan">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Password Awal</label>
                    <input type="password" name="password" required minlength="6" class="form-control" placeholder="Minimal 6 karakter">
                </div>
                <div class="form-group" style="margin-top:12px;">
                    <label>Mapel yang Diampu</label>
                    <div style="max-height:220px;overflow-y:auto;border:1px solid var(--line);border-radius:8px;padding:10px 12px;">
                        <?php
                        $subjectCheckboxIds = [];
                        $subjectCheckboxClass = '';
                        require dirname(__DIR__, 1) . '/subjects/_subject_checkboxes.php';
                        ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close="modalCreateTeacher">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Guru</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Guru -->
<div id="modalEditTeacher" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Data Guru</h3>
            <button type="button" class="modal-close" data-modal-close="modalEditTeacher" aria-label="Tutup">&times;</button>
        </div>
        <form id="formEditTeacher" method="post" action="">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="page" value="<?= (int)($_GET['page'] ?? 1) ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label>Nama Lengkap &amp; Gelar</label>
                    <input type="text" id="editTeacherName" name="full_name" required maxlength="160" class="form-control">
                </div>
                <div class="form-group">
                    <label>NIP / No. Pegawai</label>
                    <input type="text" id="editTeacherNip" name="employee_number" required maxlength="40" class="form-control">
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" id="editTeacherUsername" name="username" required maxlength="80" class="form-control">
                </div>
                <div class="form-group" style="margin-top:12px;">
                    <label>Mapel yang Diampu</label>
                    <div style="max-height:220px;overflow-y:auto;border:1px solid var(--line);border-radius:8px;padding:10px 12px;">
                        <?php
                        $subjectCheckboxIds = [];
                        $subjectCheckboxClass = 'editTeacherSubject';
                        require dirname(__DIR__, 1) . '/subjects/_subject_checkboxes.php';
                        ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close="modalEditTeacher">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Reset Password -->
<div id="modalResetTeacherPass" class="modal-backdrop">
    <div class="modal is-sm">
        <div class="modal-header">
            <h3>Reset Password Guru</h3>
            <button type="button" class="modal-close" data-modal-close="modalResetTeacherPass" aria-label="Tutup">&times;</button>
        </div>
        <form id="formResetTeacherPass" method="post" action="">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="page" value="<?= (int)($_GET['page'] ?? 1) ?>">
            <div class="modal-body">
                <p id="resetTeacherLabel" style="font-size:13.5px;color:var(--ink-600);margin-bottom:16px;"></p>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Password Baru</label>
                    <input type="password" name="password" required minlength="6" class="form-control" placeholder="Minimal 6 karakter">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close="modalResetTeacherPass">Batal</button>
                <button type="submit" class="btn btn-primary">Reset Password</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Import Guru -->
<div id="modalImportTeacher" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header" style="background:var(--brand-500);">
            <h3>Import Data Guru</h3>
            <button type="button" class="modal-close" data-modal-close="modalImportTeacher" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="/admin/teachers/import/preview" enctype="multipart/form-data">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="page" value="<?= (int)($_GET['page'] ?? 1) ?>">
            <div class="modal-body">
                <label class="import-drop" for="teacherExcelFile">
                    <span class="import-drop-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h4M8 17h2"/></svg>
                        <span class="import-drop-badge">XLSX</span>
                    </span>
                    <span class="import-drop-title">Pilih file Excel untuk diimport</span>
                    <span class="import-drop-row">
                        <span class="btn btn-secondary btn-sm">Pilih File</span>
                        <span class="import-drop-name" id="teacherExcelName">Tidak ada file yang dipilih</span>
                    </span>
                    <input type="file" id="teacherExcelFile" name="excel" accept=".xlsx,.xls" required onchange="document.getElementById('teacherExcelName').textContent = this.files.length ? this.files[0].name : 'Tidak ada file yang dipilih';">
                </label>

                <div class="import-format">
                    <strong>FORMAT EXCEL (.XLSX):</strong>
                    <code>NIP | Nama Lengkap | Username | Password | Status</code>
                    <span>Kolom wajib: NIP dan Nama Lengkap. Username kosong otomatis memakai NIP; password kosong dibuat acak.</span>
                    <span>Password yang disimpan dapat dilihat kembali oleh admin di kolom <strong>Password</strong> Data Guru.</span>
                    <a href="/admin/teachers/import/template">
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

<script nonce="<?= \App\Core\Csp::nonce() ?>">
    function editTeacher(btn) {
        var t = JSON.parse(btn.dataset.item);
        document.getElementById('formEditTeacher').action = (window.__APP_BASE || '') + '/admin/teachers/' + t.id;
        document.getElementById('editTeacherName').value = t.full_name;
        document.getElementById('editTeacherNip').value = t.employee_number;
        document.getElementById('editTeacherUsername').value = t.username;
        var assigned = String(t.subject_ids || '').split(',').filter(Boolean);
        document.querySelectorAll('.editTeacherSubject').forEach(function (cb) {
            cb.checked = assigned.indexOf(cb.value) !== -1;
        });
        openModal('modalEditTeacher');
    }

    function resetTeacherPassword(btn) {
        var t = JSON.parse(btn.dataset.item);
        document.getElementById('formResetTeacherPass').action = (window.__APP_BASE || '') + '/admin/teachers/' + t.id + '/reset-password';
        document.getElementById('resetTeacherLabel').textContent = 'Atur ulang password untuk akun ' + t.full_name + ' (' + t.username + ').';
        openModal('modalResetTeacherPass');
    }
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'teachers';
require dirname(__DIR__, 2) . '/layouts/admin.php';
