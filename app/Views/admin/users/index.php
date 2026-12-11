<?php
ob_start();
/**
 * @var array $pagination
 * @var string $search
 * @var string|null $roleFilter
 * @var int|null $statusFilter
 * @var int $currentUserId
 * @var string $csrf
 */
$roleLabels = ['admin' => 'ADMIN', 'teacher' => 'GURU', 'student' => 'SISWA'];
$roleClasses = ['admin' => 'badge-danger', 'teacher' => 'badge-info', 'student' => 'badge-success'];
$queryBase = '&search=' . urlencode($search) . '&role=' . urlencode((string)($roleFilter ?? '')) . '&status=' . urlencode($statusFilter === null ? '' : (string)$statusFilter);
?>
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </span>
            Manajemen Pengguna
        </h1>
        <p>Kelola akun login dan status aktif administrator. Akun guru/pengawas dan siswa dibuat dari menu masing-masing.</p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-primary" data-modal-open="modalCreateUser">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Pengguna
        </button>
    </div>
</div>

<form method="get" action="/admin/users" class="filter-card" data-auto-filter>
    <div class="filter-grid" style="grid-template-columns:minmax(240px,2fr) minmax(150px,1fr) minmax(150px,1fr);">
        <div class="search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
            <input type="text" name="search" placeholder="Nama atau username..." aria-label="Cari pengguna" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <select name="role" class="filter-select" aria-label="Role pengguna">
            <option value="">Semua Role</option>
            <?php foreach ($roleLabels as $value => $label): ?>
                <option value="<?= $value ?>" <?= $roleFilter === $value ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="filter-select" aria-label="Status pengguna">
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
                    <th style="width: 60px;">NO</th>
                    <th style="width: 260px;">NAMA PENGGUNA</th>
                    <th style="width: 180px;">USERNAME</th>
                    <th style="width: 110px;">ROLE</th>
                    <th style="width: 110px;">STATUS</th>
                    <th style="width: 170px;">TERAKHIR MASUK</th>
                    <th style="width:60px; text-align: center;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pagination['data'])): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <span class="empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0"/><path d="M19 8v6M22 11h-6"/></svg>
                                </span>
                                <h3>Belum Ada Pengguna</h3>
                                <p>Tambahkan akun login baru untuk administrator, guru, atau siswa.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pagination['data'] as $idx => $u): ?>
                        <?php
                        $isSelf = (int)$u['id'] === (int)$currentUserId;
                        $item = [
                            'id' => (int)$u['id'],
                            'username' => $u['username'],
                            'full_name' => $u['full_name'],
                            'role' => $u['role'],
                            'is_active' => (int)$u['is_active'],
                            'is_self' => $isSelf,
                        ];
                        ?>
                        <tr>
                            <td class="is-index" data-label="NO"><span class="row-index"><?= (($pagination['page'] - 1) * $pagination['per_page']) + $idx + 1 ?></span></td>
                            <td class="stack-lead" data-label="Nama Pengguna">
                                <div class="cell-title"><?= htmlspecialchars((string)$u['full_name'], ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td data-label="Username">
                                <code class="mono" style="font-size:12px;"><?= htmlspecialchars((string)$u['username'], ENT_QUOTES, 'UTF-8') ?></code>
                                <?php if ($isSelf): ?><div class="cell-sub">Akun Anda</div><?php endif; ?>
                            </td>
                            <td data-label="Role"><span class="badge <?= $roleClasses[$u['role']] ?? 'badge-neutral' ?>"><?= $roleLabels[$u['role']] ?? strtoupper((string)$u['role']) ?></span></td>
                            <td data-label="Status">
                                <?php if ((int)$u['is_active'] === 1): ?>
                                    <span class="badge badge-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge badge-neutral">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="cell-muted" data-label="Terakhir Masuk"><?= $u['last_login_at'] ? htmlspecialchars(date('d M Y H:i', strtotime((string)$u['last_login_at'])), ENT_QUOTES, 'UTF-8') : '-' ?></td>
                            <td class="stack-actions" data-label="Aksi" style="text-align:center;">
                                <div class="menu-wrap">
                                    <button type="button" class="icon-link" aria-label="Menu aksi pengguna" data-action="toggleRowMenu">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="5" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="19" r="1.5"/></svg>
                                    </button>
                                    <div class="menu-pop">
                                        <button type="button" class="menu-item" data-item="<?= htmlspecialchars(json_encode($item, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>" data-action="editUser">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                            Edit Pengguna
                                        </button>
                                        <button type="button" class="menu-item" data-item="<?= htmlspecialchars(json_encode($item, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>" data-action="resetUserPassword">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="7.5" cy="15.5" r="4.5"/><path d="m10.7 12.3 8.3-8.3"/><path d="m16 7 2 2"/><path d="m18.5 4.5 2 2"/></svg>
                                            Reset Password
                                        </button>
                                        <?php if (!$isSelf): ?>
                                            <form method="post" action="/admin/users/<?= (int)$u['id'] ?>/toggle" data-confirm="Ubah status pengguna ini?" data-confirm-title="Ubah Status Pengguna?" data-confirm-ok="Ya, Ubah" data-confirm-danger="false">
                                                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                                <button type="submit" class="menu-item">
                                                    <?php if ((int)$u['is_active'] === 1): ?>
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m17 8 5 5"/><path d="m22 8-5 5"/></svg>
                                                        Nonaktifkan Akun
                                                    <?php else: ?>
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m16 11 2 2 4-4"/></svg>
                                                        Aktifkan Akun
                                                    <?php endif; ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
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
                Menampilkan <strong><?= (($pagination['page'] - 1) * $pagination['per_page']) + 1 ?></strong>–<strong><?= min($pagination['total'], $pagination['page'] * $pagination['per_page']) ?></strong>
                dari <strong><?= $pagination['total'] ?></strong> pengguna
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

<!-- Modal Tambah Pengguna -->
<div id="modalCreateUser" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Pengguna</h3>
            <button type="button" class="modal-close" data-modal-close="modalCreateUser">&times;</button>
        </div>
        <form method="post" action="/admin/users">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <div class="modal-body">
                <div class="info-note" style="margin-bottom:14px;">
                    <div>Akun di menu ini berperan <strong>Admin</strong>. Untuk akun guru/pengawas buat lewat
                    <a href="/admin/teachers">Data Guru</a>, untuk akun siswa lewat
                    <a href="/admin/students">Data Siswa</a>.</div>
                </div>
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="full_name" required maxlength="160" class="form-control" placeholder="Nama lengkap pengguna">
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required minlength="3" maxlength="80" class="form-control" placeholder="username">
                </div>
                <input type="hidden" name="role" value="admin">
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required minlength="6" class="form-control" placeholder="Minimal 6 karakter">
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="is_active" class="form-control">
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close="modalCreateUser">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Pengguna</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Pengguna -->
<div id="modalEditUser" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Pengguna</h3>
            <button type="button" class="modal-close" data-modal-close="modalEditUser">&times;</button>
        </div>
        <form id="formEditUser" method="post" action="">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" id="editUserName" name="full_name" required maxlength="160" class="form-control">
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" id="editUserUsername" name="username" required minlength="3" maxlength="80" class="form-control">
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <input type="hidden" id="editUserRole" name="role" value="admin">
                    <input type="text" id="editUserRoleLabel" class="form-control" value="Admin" readonly>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select id="editUserActive" name="is_active" class="form-control">
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close="modalEditUser">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Reset Password -->
<div id="modalResetPassword" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Reset Password</h3>
            <button type="button" class="modal-close" data-modal-close="modalResetPassword">&times;</button>
        </div>
        <form id="formResetPassword" method="post" action="">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <div class="modal-body">
                <p style="color:var(--ink-500);font-size:0.9rem;margin:0 0 1rem;">Atur password baru untuk <strong id="resetUserName">-</strong>.</p>
                <div class="form-group">
                    <label>Password Baru</label>
                    <input type="password" name="password" required minlength="6" class="form-control" placeholder="Minimal 6 karakter">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close="modalResetPassword">Batal</button>
                <button type="submit" class="btn btn-primary">Reset Password</button>
            </div>
        </form>
    </div>
</div>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
    const ROLE_LABELS = { admin: 'Admin', teacher: 'Guru / Pengawas', student: 'Siswa' };

    function editUser(btn) {
        const item = JSON.parse(btn.dataset.item);
        document.getElementById('formEditUser').action = (window.__APP_BASE || '') + '/admin/users/' + item.id;
        document.getElementById('editUserName').value = item.full_name || '';
        document.getElementById('editUserUsername').value = item.username || '';
        document.getElementById('editUserRole').value = item.role;
        document.getElementById('editUserRoleLabel').value = ROLE_LABELS[item.role] || item.role;
        document.getElementById('editUserActive').value = String(item.is_active);
        openModal('modalEditUser');
    }

    function resetUserPassword(btn) {
        const item = JSON.parse(btn.dataset.item);
        document.getElementById('formResetPassword').action = (window.__APP_BASE || '') + '/admin/users/' + item.id + '/reset-password';
        document.getElementById('resetUserName').textContent = item.full_name + ' (@' + item.username + ')';
        openModal('modalResetPassword');
    }
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'users';
require dirname(__DIR__, 2) . '/layouts/admin.php';
