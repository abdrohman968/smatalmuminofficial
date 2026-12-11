<?php
ob_start();
/**
 * @var array $user
 * @var array $questions
 * @var array $pagination
 * @var array $subject
 * @var array $filters
 * @var string $csrf
 */
$subject = is_array($subject ?? null) ? $subject : [];
$subjectId = (int)($subject['id'] ?? ($filters['subject_id'] ?? 0));
$subjectName = (string)($subject['name'] ?? 'Bank Soal');

$baseParams = array_filter([
    'search' => $filters['search'] ?? '',
    'subject_id' => $filters['subject_id'] ?? '',
    'class_id' => $filters['class_id'] ?? '',
    'type' => $filters['type'] ?? '',
    'status' => $filters['status'] ?? '',
], static fn($value): bool => $value !== '' && $value !== null);

$rawClassId = (string)($filters['class_id'] ?? '');
$classLabel = 'Semua Kelas';
if ($rawClassId === '0') {
    $classLabel = 'Umum (Tanpa Kelas)';
} elseif (!empty($selectedClass['name'])) {
    $classLabel = (string)$selectedClass['name'];
}

$subjectMeta = \App\Support\SubjectLabel::unique(
    [$subject['code'] ?? '', $subject['major_name'] ?? ''],
    [$subjectName, $classLabel]
);

$classFolders = is_array($classFolders ?? null) ? $classFolders : [];
$classSwitchUrl = static function (string $value) use ($subjectId, $baseParams): string {
    $params = $baseParams;
    $params['subject_id'] = $subjectId;
    if ($value === '') {
        unset($params['class_id']);
    } else {
        $params['class_id'] = $value;
    }
    return '/admin/questions?' . http_build_query($params);
};

$exportUrl = '/admin/questions/export' . ($baseParams !== [] ? '?' . http_build_query($baseParams) : '');

$currentPage = max(1, (int)($pagination['page'] ?? 1));
$lastPage = max(1, (int)($pagination['last_page'] ?? 1));
$totalRows = (int)($pagination['total'] ?? 0);

$pageUrl = static function (int $page) use ($baseParams): string {
    return '/admin/questions?' . http_build_query(array_merge($baseParams, ['page' => $page]));
};

$isAdmin = (string)($user['role'] ?? '') === 'admin';
?>
<div class="page-head question-page-head">
    <div class="page-title">
        <a href="/admin/questions?subject_id=<?= $subjectId ?>" class="back-link">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            Kelompok Kelas
        </a>
        <h1><?= htmlspecialchars($subjectName . ' — ' . $classLabel, ENT_QUOTES, 'UTF-8') ?></h1>
        <p>
            <?= $subjectMeta !== [] ? htmlspecialchars(implode(' • ', $subjectMeta), ENT_QUOTES, 'UTF-8') . ' - ' : '' ?>
            <?= $totalRows ?> butir soal <?= $isAdmin ? 'di bank soal' : 'milik Anda' ?>
        </p>
    </div>
    <div class="page-actions">
        <a href="/admin/questions/import" class="btn btn-emerald">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/></svg>
            Import Soal
        </a>
        <a href="<?= htmlspecialchars($exportUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-soft-info">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/></svg>
            Ekspor
        </a>
        <a href="/admin/questions/create?subject_id=<?= $subjectId ?><?= ((int)$rawClassId > 0) ? '&amp;class_id=' . (int)$rawClassId : '' ?>" class="btn btn-primary">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Soal Baru
        </a>
    </div>
</div>

<?php if ($classFolders !== []): ?>
    <nav class="class-switch" aria-label="Pilih kelompok kelas">
        <a class="class-switch-item <?= $rawClassId === '' ? 'is-active' : '' ?>" href="<?= htmlspecialchars($classSwitchUrl(''), ENT_QUOTES, 'UTF-8') ?>">
            Semua Kelas
            <span><?= $totalRows ?></span>
        </a>
        <?php foreach ($classFolders as $folder): ?>
            <?php
            $folderClassId = (string)(int)($folder['class_id'] ?? 0);
            $isGeneralFolder = $folderClassId === '0';
            $folderLabel = $isGeneralFolder
                ? 'Umum'
                : (string)($folder['class_name'] ?? '-');
            ?>
            <a class="class-switch-item <?= $rawClassId === $folderClassId ? 'is-active' : '' ?>"
               href="<?= htmlspecialchars($classSwitchUrl($folderClassId), ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($folderLabel, ENT_QUOTES, 'UTF-8') ?>
                <span><?= (int)($folder['question_count'] ?? 0) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
<?php endif; ?>

<form method="get" action="/admin/questions" class="filter-card" data-auto-filter>
    <input type="hidden" name="subject_id" value="<?= $subjectId ?>">
    <input type="hidden" name="class_id" value="<?= htmlspecialchars($rawClassId, ENT_QUOTES, 'UTF-8') ?>">
    <div class="filter-grid">
        <div class="search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
            <input type="text" name="search" placeholder="Cari naskah soal..." aria-label="Cari naskah soal" value="<?= htmlspecialchars((string)($filters['search'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <select name="type" class="filter-select" aria-label="Tipe soal">
            <option value="">Semua Tipe</option>
            <?php foreach (\App\Support\QuestionTypes::LABELS as $value => $label): ?>
                <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>" <?= (string)($filters['type'] ?? '') === $value ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="filter-select" aria-label="Status soal">
            <option value="">Semua Status</option>
            <option value="1" <?= (string)($filters['status'] ?? '') === '1' ? 'selected' : '' ?>>Aktif</option>
            <option value="0" <?= (string)($filters['status'] ?? '') === '0' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
        <button type="submit" class="sr-only">Terapkan filter</button>
    </div>
</form>

<form method="post" action="/admin/questions/bulk" id="questionBulkForm" class="bulk-bar bulk-bar--floating" hidden>
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="subject_id" value="<?= $subjectId ?>">
    <input type="hidden" name="action" id="bulkAction" value="">
    <span class="bulk-count" aria-live="polite"><strong id="bulkCount">0</strong> soal dipilih</span>
    <div class="bulk-actions">
        <button type="button" class="btn btn-secondary btn-sm" data-bulk-action="activate">Aktifkan</button>
        <button type="button" class="btn btn-secondary btn-sm" data-bulk-action="deactivate">Nonaktifkan</button>
        <button type="button" class="btn btn-emerald btn-sm" id="bulkExport" data-bulk-export>Ekspor</button>
        <button type="button" class="btn btn-danger btn-sm" data-bulk-action="delete">Hapus</button>
    </div>
</form>

<div class="table-card question-table-card">
    <div class="table-responsive">
        <table data-stack>
            <thead>
                <tr>
                    <th style="width:44px;text-align:center;">
                        <input type="checkbox" id="checkAllQuestions" class="question-check" aria-label="Pilih semua soal di halaman ini">
                    </th>
                    <th style="width:50px;text-align:center;">No.</th>
                    <th>Pertanyaan</th>
                    <th style="width:100px;text-align:center;">Kunci</th>
                    <th style="width:150px;">Guru Mapel</th>
                    <th style="width:60px;text-align:center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($questions)): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty-state" style="padding:44px 16px;">
                                <span class="empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>
                                </span>
                                <?php if (($filters['search'] ?? '') !== '' || ($filters['type'] ?? '') !== '' || ($filters['status'] ?? '') !== ''): ?>
                                    <h3>Soal Tidak Ditemukan</h3>
                                    <p>Tidak ada soal di <?= htmlspecialchars($subjectName, ENT_QUOTES, 'UTF-8') ?> yang cocok dengan filter. Coba ubah kata kunci atau filter.</p>
                                <?php else: ?>
                                    <h3>Folder Masih Kosong</h3>
                                    <p>Belum ada soal untuk <?= htmlspecialchars($subjectName, ENT_QUOTES, 'UTF-8') ?>. Tambahkan butir soal baru atau import dari Excel.</p>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php $rowNumber = ($pagination['page'] - 1) * $pagination['per_page']; ?>
                    <?php foreach ($questions as $question): ?>
                        <?php
                        $rowNumber++;
                        $qType = (string)$question['question_type'];
                        $plainQuestion = \App\Services\HtmlSanitizer::toPlainText((string)$question['question_text']);
                        $correctKeys = array_values(array_filter(array_map(
                            'trim',
                            explode(',', (string)($question['correct_key'] ?? ''))
                        ), static fn($k) => $k !== ''));
                        $usageCount = (int)($question['usage_count'] ?? 0);
                        $isActive = (int)$question['is_active'] === 1;
                        $toggleLabel = $isActive ? 'Nonaktifkan' : 'Aktifkan';
                        ?>
                        <tr>
                            <td class="stack-select" data-label="Pilih" style="text-align:center;">
                                <input type="checkbox"
                                       class="question-check js-question-check"
                                       name="ids[]"
                                       value="<?= (int)$question['id'] ?>"
                                       form="questionBulkForm"
                                       aria-label="Pilih soal #<?= (int)$question['id'] ?>">
                            </td>
                            <td class="is-index" data-label="No." style="text-align:center; font-weight:600; color:var(--ink-700);">
                                <?= $rowNumber ?>
                            </td>
                            <td class="stack-lead" data-label="Pertanyaan">
                                <div style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;line-height:1.5;">
                                    <?= htmlspecialchars(mb_substr($plainQuestion, 0, 180) . (mb_strlen($plainQuestion) > 180 ? '…' : ''), ENT_QUOTES, 'UTF-8') ?>
                                    <?= htmlspecialchars(mb_substr($plainQuestion, 0, 180) . (mb_strlen($plainQuestion) > 180 ? '…' : ''), ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <div class="flex items-center gap-1" style="margin-top:6px;font-size:11.5px;color:var(--ink-400);">
                                    <span class="badge <?= \App\Support\QuestionTypes::badge($qType) ?>">
                                        <?= htmlspecialchars(\App\Support\QuestionTypes::label($qType), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <?php if (!$isActive): ?>
                                        <span class="badge badge-neutral">Nonaktif</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td data-label="Kunci" style="text-align:center;">
                                <?php if ($qType === 'single_choice' && $correctKeys !== []): ?>
                                    <span class="badge badge-success mono" style="font-size:13px;min-width:30px;justify-content:center;"><?= htmlspecialchars($correctKeys[0], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php elseif ($qType === 'true_false' && $correctKeys !== []): ?>
                                    <span class="badge badge-success" style="font-size:11.5px;"><?= strtoupper($correctKeys[0]) === 'SALAH' ? 'Salah' : 'Benar' ?></span>
                                <?php elseif ($qType === 'multiple_choice'): ?>
                                    <span class="badge badge-success" style="font-size:11.5px;"><?= count($correctKeys) ?> kunci</span>
                                <?php elseif ($qType === 'matching'): ?>
                                    <span class="badge badge-neutral" style="font-size:11.5px;"><?= (int)($question['options_count'] ?? 0) ?> pasang</span>
                                <?php elseif ($qType === 'short_answer'): ?>
                                    <span class="badge badge-neutral" style="font-size:11.5px;"><?= count($correctKeys) ?> alternatif</span>
                                <?php else: ?>
                                    <span class="muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Guru Mapel">
                                <div class="cell-title" style="font-size:12.5px;"><?= htmlspecialchars((string)($question['guru_mapel'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="cell-sub">Diperbarui <?= htmlspecialchars(date('d/m/Y', strtotime((string)$question['updated_at'])), ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td class="stack-actions" data-label="Aksi" style="text-align:center;">
                                <div class="menu-wrap">
                                    <button type="button" class="icon-link" aria-label="Menu aksi soal" data-action="toggleRowMenu">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="5" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="19" r="1.5"/></svg>
                                    </button>
                                    <div class="menu-pop">
                                        <button type="button" class="menu-item" data-preview-id="<?= (int)$question['id'] ?>">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                            Pratinjau Soal
                                        </button>
                                        <a href="/admin/questions/<?= (int)$question['id'] ?>/edit" class="menu-item">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                            Edit Soal
                                        </a>
                                        <form method="post" action="/admin/questions/<?= (int)$question['id'] ?>/duplicate">
                                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="menu-item">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></svg>
                                                Duplikat Soal
                                            </button>
                                        </form>
                                        <form method="post" action="/admin/questions/<?= (int)$question['id'] ?>/toggle">
                                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="menu-item">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18.4 6a9 9 0 1 0 0 12"/><path d="M9 12h12"/></svg>
                                                <?= $toggleLabel ?> Soal
                                            </button>
                                        </form>
                                        <form method="post" action="/admin/questions/<?= (int)$question['id'] ?>/delete" data-confirm="Hapus soal ini?<?= $usageCount > 0 ? ' Dipakai di ' . $usageCount . ' ujian; akan diarsipkan (nonaktif).' : '' ?>" data-confirm-title="Hapus Soal?" data-confirm-ok="Hapus Soal">
                                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="menu-item danger">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                                Hapus Soal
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

    <?php if ($lastPage > 1): ?>
        <div class="table-footer">
            <span class="muted">Total <?= $totalRows ?> butir soal</span>
            <div class="pagination-links">
                <?php for ($i = 1; $i <= $lastPage; $i++): ?>
                    <a class="page-link <?= $i === $currentPage ? 'active' : '' ?>" href="<?= htmlspecialchars($pageUrl($i), ENT_QUOTES, 'UTF-8') ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/_preview_modal.php'; ?>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
(function () {
    'use strict';

    /* ----------------------------- Aksi massal ------------------------------ */
    const bulkForm = document.getElementById('questionBulkForm');
    if (!bulkForm) return;

    const checks = Array.from(document.querySelectorAll('.js-question-check'));
    const checkAll = document.getElementById('checkAllQuestions');
    const bulkBar = document.getElementById('questionBulkForm');
    const bulkCount = document.getElementById('bulkCount');
    const bulkAction = document.getElementById('bulkAction');
    const bulkExport = document.getElementById('bulkExport');

    function selectedIds() {
        return checks.filter(function (input) { return input.checked; }).map(function (input) {
            return input.value;
        });
    }

    function refreshBulk() {
        const ids = selectedIds();
        if (bulkCount) bulkCount.textContent = String(ids.length);
        if (bulkBar) bulkBar.hidden = ids.length === 0;
        if (checkAll) {
            checkAll.checked = ids.length > 0 && ids.length === checks.length;
            checkAll.indeterminate = ids.length > 0 && ids.length < checks.length;
        }
        if (bulkExport) {
            bulkExport.dataset.href = '/admin/questions/export?ids=' + ids.join(',');
        }
    }

    checks.forEach(function (input) {
        input.addEventListener('change', refreshBulk);
    });

    if (checkAll) {
        checkAll.addEventListener('change', function () {
            checks.forEach(function (input) { input.checked = checkAll.checked; });
            refreshBulk();
        });
    }

    bulkForm.addEventListener('click', async function (event) {
        const button = event.target.closest('[data-bulk-action]');
        if (!button) return;

        const ids = selectedIds();
        if (ids.length === 0) return;
        const action = button.dataset.bulkAction;

        if (action === 'delete') {
            const message = 'Hapus ' + ids.length + ' soal terpilih? Soal yang sudah dipakai ujian akan diarsipkan (nonaktif), bukan dihapus permanen.';
            if (window.appConfirm) {
                const confirmed = await window.appConfirm({
                    title: 'Hapus Soal Terpilih?',
                    message: message,
                    okText: 'Hapus ' + ids.length + ' Soal',
                    cancelText: 'Batal',
                    danger: true
                });
                if (!confirmed) return;
            } else if (!window.confirm(message)) {
                return;
            }
        }

        bulkAction.value = action;
        bulkForm.submit();
    });

    if (bulkExport) {
        bulkExport.addEventListener('click', function () {
            if (selectedIds().length === 0) return;
            window.location.href = bulkExport.dataset.href;
        });
    }

    refreshBulk();
})();
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'questions';
require dirname(__DIR__, 2) . '/layouts/admin.php';