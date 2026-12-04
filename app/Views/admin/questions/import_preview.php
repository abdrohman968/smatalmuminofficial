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
$cancelQuery = [];
if ((int)($prefill_subject_id ?? 0) > 0) {
    $cancelQuery['subject_id'] = (int)$prefill_subject_id;
}
if ((int)($prefill_class_id ?? 0) > 0) {
    $cancelQuery['class_id'] = (int)$prefill_class_id;
}
$cancelUrl = '/admin/questions/import' . ($cancelQuery !== [] ? '?' . http_build_query($cancelQuery) : '');

$batchId = (string)($result['batch_id'] ?? '');
$source = (string)($result['source'] ?? 'excel');
$isWord = $source === 'word';

$validCount = (int)($result['valid_count'] ?? 0);
$duplicateCount = (int)($result['duplicate_count'] ?? 0);
$needsFixCount = (int)($result['needs_fix_count'] ?? ($result['invalid_count'] ?? 0));
$sourceCount = (int)($result['source_count'] ?? ($result['total_rows'] ?? 0));

$allRows = (array)($result['rows'] ?? $result['valid_rows'] ?? []);
$warnings = (array)($result['warnings'] ?? []);
$renderRich = static fn(string $html): string => \App\Services\HtmlSanitizer::sanitize($html);

$typeCounts = [];
foreach ($allRows as $row) {
    $type = (string)($row['question_type'] ?? 'single_choice');
    $typeCounts[$type] = ($typeCounts[$type] ?? 0) + 1;
}
$typeCodes = [
    'single_choice' => 'PG',
    'multiple_choice' => 'PGK',
    'true_false' => 'BS',
    'matching' => 'JD',
    'short_answer' => 'IS',
    'essay' => 'ES',
];
?>
<div class="page-head page-head--import-preview">
    <div class="page-title">
        <a href="/admin/questions" class="back-link">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            Bank Soal
        </a>
        <h1>Preview &amp; Validasi Import Soal</h1>
        <p>Periksa hasil pembacaan berkas secara berurutan sesuai dokumen sumber sebelum disimpan ke bank soal.</p>
    </div>
    <div class="page-actions">
        <a href="/admin/questions" class="btn btn-secondary">Kembali ke Bank Soal</a>
    </div>
</div>

<step-strip>
    <step-pill><b>1</b> Unggah</step-pill>
    <step-pill active><b>2</b> Pratinjau &amp; Koreksi</step-pill>
    <step-pill><b>3</b> Simpan</step-pill>
</step-strip>

<style>
    .import-note[hidden] { display:none; }
    .import-note--compact { align-items:center; gap:8px; margin-bottom:10px; padding:7px 10px; border-radius:9px; }
    .import-note--compact .import-note__icon { width:22px; height:22px; flex-basis:22px; background:transparent; }
    .import-note--compact .import-note__icon svg { width:17px; height:17px; }
    .import-note--compact .import-note__body { flex:1 1 auto; }
    .import-note--compact p { margin:0; font-size:12px; line-height:1.45; }
    .import-note--compact strong { font-weight:700; }
    .import-type-chips { display:inline-flex; gap:5px; flex-wrap:wrap; align-items:center; }
    .import-type-chip { display:inline-flex; align-items:center; gap:3px; font-size:11px; padding:2px 6px; border:1px solid var(--border); border-radius:7px; background:var(--surface,#fff); color:var(--ink-700); }
    .import-type-chip b { color:var(--ink-900); }
    @media (max-width:600px) {
        .import-note--compact { align-items:flex-start; }
    }
</style>

<div class="page-head page-head--import-preview">
    <div class="page-title">
        <a href="/admin/questions" class="back-link">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            Bank Soal
        </a>
        <h1>Preview &amp; Validasi Import Soal</h1>
        <p>Periksa hasil pembacaan berkas secara berurutan sesuai dokumen sumber sebelum disimpan ke bank soal.</    </div>
    <div class="page-actions">
        <a href="<?= htmlspecialchars($cancelUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-secondary">Batalkan &amp; Unggah Ulang</a>
    </div>
</div>

<step-strip>
    <span class="step-pill"><b>1</b> Unggah</span>
    <span class="step-pill active"><b>2</b> Pratinjau &amp; Koreksi</span>
    <span class="step-pill"><b>3</b> Simpan</span>
</step-strip>

<?php if ($warnings !== []): ?>
    <section class="import-note import-note--warning import-note--compact" id="importWarningsBanner" role="status" aria-labelledby="importWarningsTitle">
        <span class="import-note__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/></svg>
        </span>
        <div class="import-note__body">
            <p><strong id="importWarningsTitle">Perhatian:</strong></p>
            <ul style="margin:6px 0 0 18px; padding:0; font-size:12px; line-height:1.6;">
                <?php foreach ($warnings as $warning): ?>
                    <li><?= htmlspecialchars((string)$warning, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>
<?php endif; ?>

<section class="import-note import-note--warning import-note--compact" id="needsFixBanner" role="status" aria-labelledby="needsFixBannerTitle" <?= $needsFixCount > 0 ? '' : 'hidden' ?>>
    <span class="import-note__icon" aria-hidden="true">
        <svg viewBox="0 0 24 24"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/></svg>
    </span>
    <div class="import-note__body">
        <p><strong id="needsFixBannerTitle"><?= $needsFixCount ?> soal perlu perbaikan.</strong> Soal tetap ada di pratinjau. Gunakan tombol <strong>Perbaiki</strong> pada baris terkait.</p>
    </div>
</section>

<div class="import-section-head">
    <h2>Daftar Butir Soal Dokumen</h2>
    <p>Seluruh butir soal, urut sesuai dokumen sumber.</p>
</div>

<?php if ($typeCounts !== []): ?>
    <div class="import-type-chips" aria-label="Rincian tipe soal" style="margin-bottom:10px;">
        <?php foreach ($typeCounts as $type => $count): ?>
            <span class="import-type-chip" data-type="<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($typeCodes[$type] ?? 'Soal', ENT_QUOTES, 'UTF-8') ?> <b>(<?= $count ?>)</b></span>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="table-responsive">
    <table class="import-table" id="importPreviewTable">
        <thead>
            <tr>
                <th style="width:38px;text-align:center;"><input type="checkbox" id="selectAllImportRows" title="Pilih semua"></th>
                <th class="import-col-row" style="width:70px;">Baris</th>
                <th class="import-col-status" style="width:130px;">Status</th>
                <th class="import-col-type" style="width:120px;">Tipe</th>
                <th>Naskah Soal &amp; Pilihan Jawaban</th>
                <th class="import-col-actions" style="width:110px; text-align:center;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($allRows)): ?>
                <tr>
                    <td colspan="6">
                        <div class="empty-state import-empty-state">
                            <h3>Tidak Ada Butir Soal</h3>
                            <p>Dokumen tidak memuat baris soal yang dapat dibaca.</p>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php $displayIndex = 0; ?>
                <?php foreach ($allRows as $row): ?>
                    <?php
                    $displayIndex++;
                    $rowIndex = (int)($row['row_index'] ?? 0);
                    $rowStatus = (string)($row['status'] ?? 'valid');
                    $isNeedsFix = $rowStatus === 'needs_fix';
                    $isDuplicate = $rowStatus === 'duplicate';
                    $isValid = $rowStatus === 'valid';
                    $rowType = (string)($row['question_type'] ?? 'single_choice');
                    $rowErrors = (array)($row['errors'] ?? []);
                    ?>
                    <tr id="row-<?= $rowIndex ?>" class="import-item-row" data-display="<?= $displayIndex ?>" data-status="<?= htmlspecialchars($rowStatus, ENT_QUOTES, 'UTF-8') ?>" data-type="<?= htmlspecialchars($rowType, ENT_QUOTES, 'UTF-8') ?>">
                        <td style="text-align:center;"><input type="checkbox" class="import-row-checkbox" value="<?= $rowIndex ?>" aria-label="Pilih baris <?= $rowIndex ?>"></td>
                        <td>
                            <span class="row-index">#<?= $displayIndex ?></span>
                            <?php if ($isValid): ?>
                                <span class="checkmark" style="color:#22c55e; margin-left:4px; font-weight:bold;" title="Siap diimpor">✓</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($isValid): ?>
                                <span class="badge badge-success">Siap diimpor</span>
                            <?php elseif ($isDuplicate): ?>
                                <span class="badge badge-warning">Duplikat</span>
                                <div class="cell-sub text-warning" style="font-size:11px; margin-top:4px;">
                                    <?= htmlspecialchars((string)($row['duplicate_reason'] ?? 'Sudah ada di bank soal'), ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php else: ?>
                                <span class="badge badge-danger">Perlu perbaikan</span>
                                <?php if ($rowErrors !== []): ?>
                                    <ul class="import-error-list" style="margin-top:6px; font-size:11px; color:#b91c1c; padding-left:14px; list-style:disc;">
                                        <?php foreach ($rowErrors as $err): ?>
                                            <li><?= htmlspecialchars((string)$err, ENT_QUOTES, 'UTF-8') ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= \App\Support\QuestionTypes::badge($rowType) ?>">
                                <?= htmlspecialchars(\App\Support\QuestionTypes::shortLabel($rowType), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <?php if (!empty($row['topic'])): ?>
                                <div class="cell-sub" style="font-size:11px; margin-top:4px;">
                                    Topik: <?= htmlspecialchars((string)$row['topic'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($isWord): ?>
                                <div class="rich-preview"><?= $renderRich((string)($row['question_text'] ?? '')) ?></div>
                            <?php else: ?>
                                <div class="import-question-text" style="font-size:13px; line-height:1.45;">
                                    <?= nl2br(htmlspecialchars((string)($row['question_text'] ?? ''), ENT_QUOTES, 'UTF-8')) ?>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($row['options'])): ?>
                                <div class="import-options" style="margin-top:8px;">
                                    <?php foreach ($row['options'] as $opt): ?>
                                        <?php
                                        $isCorrectOpt = !empty($opt['is_correct']);
                                        $optKey = (string)($opt['option_key'] ?? '');
                                        $optText = $isWord
                                            ? $renderRich((string)($opt['option_text'] ?? ''))
                                            : htmlspecialchars((string)($opt['option_text'] ?? ''), ENT_QUOTES, 'UTF-8');
                                        $matchText = trim((string)($opt['match_text'] ?? ''));
                                        ?>
                                        <div class="import-option<?= $isCorrectOpt ? ' is-correct' : '' ?>" style="font-size:12.5px;">
                                            <span class="import-option__key"><?= htmlspecialchars($optKey, ENT_QUOTES, 'UTF-8') ?>.</span>
                                            <span class="import-option__text">
                                                <?= $optText ?>
                                                <?php if ($matchText !== ''): ?>
                                                    <span style="color:var(--brand-700); font-weight:600;"> &rarr; <?= $isWord ? $renderRich($matchText) : htmlspecialchars($matchText, ENT_QUOTES, 'UTF-8') ?></span>
                                                <?php endif; ?>
                                            </span>
                                            <?php if ($isCorrectOpt && $rowType !== 'matching'): ?>
                                                <span class="badge badge-success import-option__badge">Kunci</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <?php if ((string)($row['correct_answer'] ?? '') !== ''): ?>
                                <div class="import-answer-row" style="margin-top:6px;">
                                    <span class="badge badge-success" style="font-size:11px;">Kunci: <?= htmlspecialchars((string)$row['correct_answer'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($row['explanation'])): ?>
                                <div class="import-explanation" style="margin-top:6px;">
                                    <span class="badge badge-info" style="font-size:11px;">Pembahasan</span>
                                    <div class="import-explanation-text"><?= $renderRich((string)$row['explanation']) ?></div>
                                </div>
                            <?php endif; ?>
                        </td>

                        <td style="text-align:center;">
                            <?php if ($isDuplicate): ?>
                                <span class="cell-muted" style="font-size:11.5px;">Dilewati</span>
                            <?php else: ?>
                                <button type="button" class="btn btn-sm <?= $isNeedsFix ? 'btn-primary' : 'btn-secondary' ?>"
                                        onclick='openEditModal(<?= json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                    <?= $isNeedsFix ? 'Perbaiki' : 'Edit' ?>
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<form method="post" action="/admin/questions/import/commit" class="import-confirm" id="importCommitForm">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="batch_id" value="<?= htmlspecialchars($batchId, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="source" value="<?= htmlspecialchars($source, ENT_QUOTES, 'UTF-8') ?>">
    <div class="import-confirm__info">
        <strong id="commitValidCount"><?= $validCount ?> butir soal</strong> siap disimpan ke bank soal.
        <?php if ($duplicateCount > 0): ?>
            <span id="commitDupMsg"><?= $duplicateCount ?> duplikat akan dilewati.</span>
        <?php endif; ?>
        <?php if ($needsFixCount > 0): ?>
            <span id="commitFixMsg"><?= $needsFixCount ?> baris bermasalah tidak akan disimpan.</span>
        <?php endif; ?>
    </div>
    <div class="import-confirm__actions">
        <a href="<?= htmlspecialchars($cancelUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-secondary">Batal</a>
        <button type="submit" id="commitSubmitBtn" class="btn btn-primary" <?= $validCount === 0 ? 'disabled' : '' ?>>
            <span id="commitBtnLabel">Ya, Simpan <?= $validCount ?> Soal</span>
        </button>
    </div>
</form>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
    const IS_WORD = <?= $isWord ? 'true' : 'false' ?>;
    let currentFilter = 'all';

    function filterTableRows(status) {
        currentFilter = status;
        document.querySelectorAll('.filter-btn').forEach(b => {
            b.classList.toggle('is-active', b.dataset.filter === status);
        });
        document.querySelectorAll('.import-item-row').forEach(row => {
            if (status === 'all' || row.dataset.status === status) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    function htmlToPlainText(html) {
        const div = document.createElement('div');
        div.innerHTML = html;
        return div.textContent || div.innerText || '';
    }

    function openEditModal(row, displayIndex) {
        document.getElementById('editModalAlert').style.display = 'none';
        document.getElementById('editRowIndex').value = row.row_index || '';
        document.getElementById('editRowNumberBadge').textContent = '#' + (displayIndex || row.row_index || '');

        document.getElementById('editQuestionType').value = row.question_type || 'single_choice';
        document.getElementById('editQuestionText').value = row.question_text || '';
        document.getElementById('editCorrectAnswer').value = row.correct_answer || '';

        const optionsContainer = document.getElementById('editOptionsContainer');
        optionsContainer.innerHTML = '';
        if (row.options && row.options.length > 0) {
            row.options.forEach((opt, idx) => {
                const div = document.createElement('div');
                div.className = 'option-row';
                div.style.display = 'flex';
                div.style.gap = '8px';
                div.style.marginBottom = '6px';
                div.style.alignItems = 'center';
                const key = document.createElement('input');
                key.type = 'text';
                key.name = 'options_key[]';
                key.value = opt.option_key || '';
                key.style.width = '50px';
                key.required = true;
                const text = document.createElement('input');
                text.type = 'text';
                text.name = 'options_text[]';
                text.value = opt.option_text || '';
                text.style.flex = '1';
                text.required = true;
                const correct = document.createElement('input');
                correct.type = 'checkbox';
                correct.name = 'options_correct[]';
                correct.value = opt.option_key || '';
                correct.checked = !!opt.is_correct;
                div.appendChild(key);
                div.appendChild(text);
                div.appendChild(correct);
                optionsContainer.appendChild(div);
            });
        }

        const explanation = document.getElementById('editExplanation');
        if (explanation) explanation.value = row.explanation || '';

        const topicInput = document.getElementById('editTopic');
        if (topicInput) topicInput.value = row.topic || '';

        document.getElementById('editModalAlert').style.display = 'none';
        document.getElementById('btnSaveRow').disabled = false;
        document.getElementById('btnSaveRow').textContent = 'Simpan & Validasi Ulang';

        openModal('modalEditQuestionRow');
    }

    async function submitRowEdit(event) {
        event.preventDefault();
        const form = document.getElementById('formEditQuestionRow');
        const alertEl = document.getElementById('editModalAlert');
        const saveBtn = document.getElementById('btnSaveRow');

        alertEl.style.display = 'none';
        saveBtn.disabled = true;
        saveBtn.textContent = 'Menyimpan...';

        const formData = new FormData(form);
        formData.append('_format', 'json');

        try {
            const resp = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            });

            const data = await resp.json();
            if (!resp.ok || !data.success) {
                throw new Error(data.error || data.message || 'Gagal menyimpan perubahan baris.');
            }

            if (data.row && data.row.row_index) {
                updateRowInTable(data.row);
            }
            updateMetrics(data.result);
            closeModal('modalEditQuestionRow');
            if (window.showToast) {
                window.showToast({ variant: 'success', message: 'Baris soal diperbarui dan divalidasi ulang.', timeout: 4000 });
            }
        } catch (err) {
            saveBtn.disabled = false;
            saveBtn.textContent = 'Simpan & Validasi Ulang';
            alertEl.textContent = err.message || 'Terjadi kesalahan saat memproses permintaan.';
            alertEl.style.display = 'block';
        }
    }
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'questions';
require dirname(__DIR__, 2) . '/layouts/admin.php';