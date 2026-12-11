<?php
ob_start();
/**
 * Daftar tanya jawab.
 *
 * @var array $pagination
 * @var string $scopeFilter
 * @var int|null $activeFilter
 * @var array $counts
 * @var string $csrf
 */

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$rows = $pagination['data'] ?? [];
$queryBase = [
    'scope' => $scopeFilter,
    'active' => $activeFilter === null ? '' : (string)$activeFilter,
];
$scopeLabels = [
    'general' => 'Umum',
    'spmb' => 'SPMB',
    'cbt' => 'CBT',
];
$scopeBadge = [
    'general' => 'badge-neutral',
    'spmb' => 'badge-info',
    'cbt' => 'badge-success',
];
?>

<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            </span>
            Tanya Jawab
        </h1>
        <p>Pertanyaan umum yang tampil pada halaman FAQ, SPMB, dan CBT. Total <?= (int)($counts['total'] ?? 0) ?> pertanyaan, <?= (int)($counts['active'] ?? 0) ?> aktif.</p>
    </div>
    <div class="page-actions">
        <a href="/faq" class="btn btn-outline" target="_blank" rel="noopener">Lihat halaman FAQ</a>
        <button type="button" class="btn btn-primary" data-modal-open="modalCreateFaq">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Pertanyaan
        </button>
    </div>
</div>

<form method="get" action="/admin/konten/faq" class="filter-card">
    <div class="filter-grid" style="grid-template-columns:220px 200px auto;">
        <select name="scope" class="form-control" aria-label="Filter jenis">
            <option value="">Semua jenis</option>
            <?php foreach ($scopeLabels as $key => $label): ?>
                <option value="<?= $e($key) ?>" <?= $scopeFilter === $key ? 'selected' : '' ?>>
                    <?= $e($label) ?> (<?= (int)($counts['scopes'][$key] ?? 0) ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <select name="active" class="form-control" aria-label="Filter status">
            <option value="">Semua status</option>
            <option value="1" <?= $activeFilter === 1 ? 'selected' : '' ?>>Aktif</option>
            <option value="0" <?= $activeFilter === 0 ? 'selected' : '' ?>>Nonaktif</option>
        </select>
        <button type="submit" class="btn btn-outline">Terapkan</button>
    </div>
</form>

<div class="table-card">
    <div class="table-responsive">
        <table class="data-table table-compact" data-stack>
            <thead>
                <tr>
                    <th style="width:60px;">NO</th>
                    <th>PERTANYAAN</th>
                    <th style="width:110px;">JENIS</th>
                    <th style="width:90px;">URUTAN</th>
                    <th style="width:100px;">STATUS</th>
                    <th style="width:130px; text-align:right;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;color:var(--ink-500);padding:34px;">
                            Belum ada pertanyaan. Tambahkan pertanyaan yang benar-benar sering diajukan agar halaman bantuan berguna.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $index => $row): ?>
                        <?php
                        $scope = (string)($row['scope'] ?? 'general');
                        $isActive = (int)($row['is_active'] ?? 0) === 1;
                        ?>
                        <tr>
                            <td class="is-index" data-label="NO"><?= ((int)$pagination['page'] - 1) * (int)$pagination['per_page'] + $index + 1 ?></td>
                            <td class="stack-lead" data-label="Pertanyaan">
                                <strong style="color:var(--ink-900);"><?= $e((string)$row['question']) ?></strong>
                                <div style="margin-top:3px;font-size:12px;color:var(--ink-500);line-height:1.5;max-width:560px;">
                                    <?= $e(mb_strimwidth((string)$row['answer'], 0, 180, '...')) ?>
                                </div>
                            </td>
                            <td data-label="Jenis">
                                <span class="badge <?= $scopeBadge[$scope] ?? 'badge-neutral' ?>">
                                    <?= $e($scopeLabels[$scope] ?? $scope) ?>
                                </span>
                            </td>
                            <td data-label="Urutan"><?= (int)$row['sort_order'] ?></td>
                            <td data-label="Status">
                                <span class="badge <?= $isActive ? 'badge-success' : 'badge-warning' ?>">
                                    <?= $isActive ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td class="stack-actions" data-label="Aksi">
                                <div class="row-actions">
                                    <button type="button" class="icon-link" data-tip="Edit pertanyaan" aria-label="Edit pertanyaan"
                                            data-item="<?= $e(json_encode([
                                                'id' => (int)$row['id'],
                                                'scope' => $scope,
                                                'question' => (string)$row['question'],
                                                'answer' => (string)$row['answer'],
                                                'sort_order' => (int)$row['sort_order'],
                                                'is_active' => $isActive ? 1 : 0,
                                            ], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"
                                            data-action="editFaq">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                    </button>
                                    <form method="post" action="/admin/konten/faq/<?= (int)$row['id'] ?>/toggle">
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                        <button type="submit" class="icon-link neutral" data-tip="<?= $isActive ? 'Nonaktifkan pertanyaan' : 'Aktifkan pertanyaan' ?>" aria-label="<?= $isActive ? 'Nonaktifkan pertanyaan' : 'Aktifkan pertanyaan' ?>">
                                            <?php if ($isActive): ?>
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 10 8 10 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M6.61 6.61A13.5 13.5 0 0 0 2 12s3 8 10 8a9.74 9.74 0 0 0 5.39-1.61"/><path d="m2 2 20 20"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/></svg>
                                            <?php else: ?>
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8.5 12 2.5 2.5 4.5-5"/></svg>
                                            <?php endif; ?>
                                        </button>
                                    </form>
                                    <form method="post" action="/admin/konten/faq/<?= (int)$row['id'] ?>/delete"
                                          data-confirm="Hapus pertanyaan ini?"
                                          data-confirm-title="Hapus pertanyaan?"
                                          data-confirm-ok="Ya, hapus">
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                        <button type="submit" class="icon-link danger" data-tip="Hapus pertanyaan" aria-label="Hapus pertanyaan">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ((int)($pagination['total_pages'] ?? 0) > 1): ?>
        <div class="table-footer">
            <span>Halaman <?= (int)$pagination['page'] ?> dari <?= (int)$pagination['total_pages'] ?> &middot; <?= (int)$pagination['total'] ?> pertanyaan</span>
            <div class="pagination-links">
                <?php if ((int)$pagination['page'] > 1): ?>
                    <a class="page-link" href="?<?= $e(http_build_query(array_merge($queryBase, ['page' => (int)$pagination['page'] - 1]))) ?>">&laquo;</a>
                <?php endif; ?>
                <?php for ($p = 1; $p <= (int)$pagination['total_pages']; $p++): ?>
                    <a class="page-link <?= $p === (int)$pagination['page'] ? 'active' : '' ?>" href="?<?= $e(http_build_query(array_merge($queryBase, ['page' => $p]))) ?>"><?= $p ?></a>
                <?php endfor; ?>
                <?php if ((int)$pagination['page'] < (int)$pagination['total_pages']): ?>
                    <a class="page-link" href="?<?= $e(http_build_query(array_merge($queryBase, ['page' => (int)$pagination['page'] + 1]))) ?>">&raquo;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<div id="modalCreateFaq" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Pertanyaan</h3>
            <button type="button" class="modal-close" data-modal-close="modalCreateFaq" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="/admin/konten/faq">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label class="field-label" for="faqScope">Jenis</label>
                    <select id="faqScope" name="scope" class="form-control">
                        <option value="general">Umum</option>
                        <option value="spmb">SPMB</option>
                        <option value="cbt">CBT</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="field-label" for="faqQuestion">Pertanyaan</label>
                    <input type="text" id="faqQuestion" name="question" class="form-control" maxlength="255" required>
                </div>
                <div class="form-group">
                    <label class="field-label" for="faqAnswer">Jawaban</label>
                    <textarea id="faqAnswer" name="answer" class="form-control" rows="5" required></textarea>
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="field-label" for="faqOrder">Urutan</label>
                        <input type="number" id="faqOrder" name="sort_order" class="form-control" value="0">
                    </div>
                    <div class="form-group" style="display:flex;align-items:flex-end;">
                        <label class="check-tile" style="width:100%;">
                            <input type="checkbox" name="is_active" value="1" checked>
                            <span>Aktif</span>
                        </label>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-block" style="min-height:48px;margin-top:18px;">Simpan pertanyaan</button>
            </div>
        </form>
    </div>
</div>

<div id="modalEditFaq" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Pertanyaan</h3>
            <button type="button" class="modal-close" data-modal-close="modalEditFaq" aria-label="Tutup">&times;</button>
        </div>
        <form id="formEditFaq" method="post" action="">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label class="field-label" for="editFaqScope">Jenis</label>
                    <select id="editFaqScope" name="scope" class="form-control">
                        <option value="general">Umum</option>
                        <option value="spmb">SPMB</option>
                        <option value="cbt">CBT</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="field-label" for="editFaqQuestion">Pertanyaan</label>
                    <input type="text" id="editFaqQuestion" name="question" class="form-control" maxlength="255" required>
                </div>
                <div class="form-group">
                    <label class="field-label" for="editFaqAnswer">Jawaban</label>
                    <textarea id="editFaqAnswer" name="answer" class="form-control" rows="5" required></textarea>
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="field-label" for="editFaqOrder">Urutan</label>
                        <input type="number" id="editFaqOrder" name="sort_order" class="form-control" value="0">
                    </div>
                    <div class="form-group" style="display:flex;align-items:flex-end;">
                        <label class="check-tile" style="width:100%;">
                            <input type="checkbox" id="editFaqActive" name="is_active" value="1">
                            <span>Aktif</span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-modal-close="modalEditFaq">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
    function editFaq(button) {
        const item = JSON.parse(button.dataset.item);
        document.getElementById('formEditFaq').action = (window.__APP_BASE || '') + '/admin/konten/faq/' + item.id;
        document.getElementById('editFaqScope').value = item.scope;
        document.getElementById('editFaqQuestion').value = item.question;
        document.getElementById('editFaqAnswer').value = item.answer;
        document.getElementById('editFaqOrder').value = item.sort_order;
        document.getElementById('editFaqActive').checked = item.is_active === 1;
        openModal('modalEditFaq');
    }
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'content_faqs';
require dirname(__DIR__, 3) . '/layouts/admin.php';
