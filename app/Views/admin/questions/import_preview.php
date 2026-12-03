<?php
ob_start();
/**
 * @var array $user
 * @var array $result
 * @var int|null $prefill_subject_id
 * @var int|null $prefill_class_id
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
        <a href="<?= htmlspecialchars($cancelUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-secondary">Batalkan &amp; Unggah Ulang</a>
    </div>
</div>

<div class="step-strip">
    <span class="step-pill"><b>1</b> Unggah</span>
    <span class="step-pill active"><b>2</b> Pratinjau &amp; Koreksi</span>
    <span class="step-pill"><b>3</b> Simpan</span>
</div>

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

<section class="import-note import-note--warning import-note--compact" id="needsFixBanner" role="status" aria-labelledby="needsFixBannerTitle" <?= $needsFixCount > 0 ? '' : 'hidden' ?>>
    <span class="import-note__icon" aria-hidden="true">
        <svg viewBox="0 0 24 24"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/></svg>
    </span>
    <div class="import-note__body">
        <p><strong id="needsFixBannerTitle"><?= $needsFixCount ?> soal perlu perbaikan.</strong> Soal tetap ada di pratinjau. Gunakan tombol <strong>Perbaiki</strong> pada baris terkait.</p>
    </div>
</section>

<?php if (!empty($result['fallback'])): ?>
    <section class="import-note import-note--info" aria-labelledby="importFallbackTitle">
        <span class="import-note__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
        </span>
        <div class="import-note__body">
            <div class="import-note__head">
                <h2 id="importFallbackTitle">Teks mentah berhasil dibaca</h2>
            </div>
            <p>Pola nomor soal standar Word tidak ditemukan, tetapi isi naskah dokumen berhasil dibaca. Setiap bagian disajikan sebagai soal esai dan dapat disesuaikan.</p>
        </div>
    </section>
<?php endif; ?>

<?php if ($warnings !== []): ?>
    <section class="import-note import-note--warning" aria-labelledby="importWarningTitle">
        <span class="import-note__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/></svg>
        </span>
        <div class="import-note__body">
            <div class="import-note__head">
                <h2 id="importWarningTitle">Perlu Diperiksa</h2>
                <span class="import-note__count"><?= count($warnings) ?> Catatan</span>
            </div>
            <p>Soal tetap dapat disimpan, tetapi bagian berikut sebaiknya dicek ulang. Periksa pratinjau sebelum menyimpan.</p>
            <ul class="import-note__list">
                <?php foreach ($warnings as $warning): ?>
                    <li><?= htmlspecialchars((string)$warning, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>
<?php endif; ?>

<div class="table-card">
    <div class="import-section-head" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div>
            <h2>Daftar Butir Soal Dokumen</h2>
            <p>Seluruh butir soal, urut dari nomor pertama.</p>
        </div>
        <div class="import-filter-tabs" style="display:inline-flex; gap:6px; flex-wrap:wrap;">
            <button type="button" class="btn btn-sm btn-secondary is-active filter-btn" data-filter="all" onclick="filterTableRows('all')">
                Semua (<span id="tabCountAll"><?= $sourceCount ?></span>)
            </button>
            <button type="button" class="btn btn-sm btn-secondary filter-btn" data-filter="valid" onclick="filterTableRows('valid')">
                Siap Diimpor (<span id="tabCountValid"><?= $validCount ?></span>)
            </button>
            <button type="button" class="btn btn-sm btn-secondary filter-btn" data-filter="needs_fix" onclick="filterTableRows('needs_fix')">
                Perlu Perbaikan (<span id="tabCountNeedsFix"><?= $needsFixCount ?></span>)
            </button>
            <button type="button" class="btn btn-sm btn-secondary filter-btn" data-filter="duplicate" onclick="filterTableRows('duplicate')">
                Duplikat (<span id="tabCountDuplicate"><?= $duplicateCount ?></span>)
            </button>
            <?php if ($typeCounts !== []): ?>
                <span class="import-type-chips" aria-label="Rincian tipe soal">
                    <?php foreach ($typeCounts as $type => $count): ?>
                        <span class="import-type-chip" data-type="<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($typeCodes[$type] ?? 'Soal', ENT_QUOTES, 'UTF-8') ?> <b>(<?= $count ?>)</b></span>
                    <?php endforeach; ?>
                </span>
            <?php endif; ?>
            <div style="margin-left:auto;display:flex;gap:8px;flex-wrap:wrap;">
                <button type="button" class="btn btn-sm btn-danger" id="btnDeleteSelectedImport" onclick="deleteImportRows(false)" disabled>Hapus Terpilih</button>
                <button type="button" class="btn btn-sm btn-secondary" id="btnDeleteAllImport" onclick="deleteImportRows(true)">Hapus Semua</button>
            </div>
        </div>
    </div>
    <div class="table-responsive">
        <table class="import-table" id="importPreviewTable">
            <thead>
                <tr>
                    <th style="width:38px;text-align:center;"><input type="checkbox" id="selectAllImportRows" title="Pilih semua"></th>
                    <th class="import-col-row" style="width:70px;">Baris</th>
                    <th class="import-col-status" style="width:130px;">Status</th>
                    <th class="import-col-type" style="width:120px;">Tipe</th>
                    <th class="import-col-teacher" style="width:140px;">Guru Mapel</th>
                    <th>Naskah Soal &amp; Pilihan Jawaban</th>
                    <th class="import-col-actions" style="width:110px; text-align:center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($allRows)): ?>
                    <tr>
                        <td colspan="7">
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
                                <?php if (!empty($row['guru_mapel'])): ?>
                                    <div class="cell-sub" style="font-weight:600; color:var(--ink-900);">
                                        <?= htmlspecialchars((string)$row['guru_mapel'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php else: ?>
                                    <span class="cell-muted" style="font-size:11.5px;">-</span>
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
                                    <div class="cell-sub" style="margin-top:6px; font-size:11.5px; color:var(--ink-600);">
                                        <strong>Pembahasan:</strong> <?= htmlspecialchars((string)$row['explanation'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center; vertical-align:top;">
                                <?php if (!$isDuplicate): ?>
                                    <button type="button" class="btn btn-sm <?= $isNeedsFix ? 'btn-primary' : 'btn-secondary' ?>"
                                            onclick='openEditModal(<?= json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>, <?= $displayIndex ?>)'>
                                        <?= $isNeedsFix ? 'Perbaiki' : 'Edit' ?>
                                    </button>
                                <?php else: ?>
                                    <?php $dupQid = (int)($row['duplicate_question_id'] ?? 0); ?>
                                    <?php if ($dupQid > 0): ?>
                                        <button type="button" class="btn btn-sm btn-secondary" onclick="toggleOverwriteDuplicate(<?= $rowIndex ?>, this)" data-overwrite="0">
                                            Timpa Soal Lama
                                        </button>
                                    <?php else: ?>
                                        <span class="cell-muted" style="font-size:11.5px;">Dilewati</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<section class="import-confirm" aria-labelledby="importConfirmTitle" style="margin-top:20px;">
    <div>
        <h2 id="importConfirmTitle">Konfirmasi Eksekusi Import</h2>
        <p>
            Menyimpan <strong id="commitValidCount"><?= $validCount ?> butir soal</strong> yang lolos validasi ke bank soal.
            <?php if ($duplicateCount > 0): ?>
                <span id="commitDupMsg"><?= $duplicateCount ?> soal duplikat dilewati.</span>
            <?php endif; ?>
            <?php if ($needsFixCount > 0): ?>
                <span id="commitFixMsg" style="color:#b91c1c; font-weight:600;">(<?= $needsFixCount ?> soal berstatus Perlu perbaikan tidak akan disimpan jika belum diperbaiki).</span>
            <?php endif; ?>
        </p>
    </div>
    <form method="post" action="/admin/questions/import/commit" class="import-confirm__actions">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="batch_id" value="<?= htmlspecialchars($batchId, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="source" value="<?= htmlspecialchars($source, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="overwrite_rows" id="overwriteRowsInput" value="">
        <a href="<?= htmlspecialchars($cancelUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-secondary">Batal</a>
        <button type="submit" id="commitSubmitBtn" class="btn btn-emerald" <?= $validCount === 0 ? 'disabled' : '' ?>>
            <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="m4 12 5 5L20 6"/></svg>
            <span id="commitBtnLabel">Ya, Simpan <?= $validCount ?> Soal</span>
        </button>
    </form>
</section>

<!-- Modal Edit Baris Soal -->
<div id="modalEditQuestionRow" class="modal-backdrop">
    <div class="modal" style="max-width: 680px; width: 95%;">
        <div class="modal-header">
            <h3>Edit &amp; Perbaiki Soal <span id="editRowNumberBadge" class="badge badge-info">#</span></h3>
            <button type="button" class="modal-close" onclick="closeModal('modalEditQuestionRow')" aria-label="Tutup">&times;</button>
        </div>
        <form id="formEditQuestionRow" method="post" action="/admin/questions/import/row" onsubmit="submitRowEdit(event)">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" id="editBatchId" name="batch_id" value="<?= htmlspecialchars($batchId, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" id="editRowIndex" name="row_index" value="">
            <input type="hidden" name="subject_id" value="<?= (int)($prefill_subject_id ?? 0) ?>">
            <input type="hidden" name="class_id" value="<?= (int)($prefill_class_id ?? 0) ?>">

            <div class="modal-body" style="display:flex; flex-direction:column; gap:14px; max-height:70vh; overflow-y:auto; padding:18px 22px;">
                <div id="editModalAlert" class="alert alert-danger" style="display:none; margin-bottom:0;"></div>

                <div class="form-group" style="margin-bottom:0;">
                    <label for="editQuestionType" style="font-weight:600; font-size:13px; margin-bottom:4px; display:block;">Tipe Soal</label>
                    <select id="editQuestionType" name="question_type" class="form-control" onchange="onQuestionTypeChange()">
                        <option value="single_choice">Pilihan Ganda (Single Choice)</option>
                        <option value="multiple_choice">Pilihan Ganda Kompleks (Multiple Choice)</option>
                        <option value="true_false">Benar / Salah (True/False)</option>
                        <option value="matching">Menjodohkan (Matching)</option>
                        <option value="short_answer">Isian Singkat (Short Answer)</option>
                        <option value="essay">Esai / Uraian</option>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label for="editQuestionText" style="font-weight:600; font-size:13px; margin-bottom:4px; display:block;">Naskah Soal *</label>
                    <textarea id="editQuestionText" name="question_text" rows="4" required class="form-control" style="width:100%; font-family:inherit; font-size:13.5px;"></textarea>
                </div>

                <div class="form-group" id="groupOptionsText" style="margin-bottom:0;">
                    <label for="editOptionsText" style="font-weight:600; font-size:13px; margin-bottom:4px; display:block;">
                        <span id="labelOptionsText">Pilihan Jawaban</span>
                    </label>
                    <textarea id="editOptionsText" name="options_text" rows="4" class="form-control" style="width:100%; font-family:inherit; font-size:13.5px;"></textarea>
                    <span class="field-help" id="helpOptionsText" style="font-size:11.5px; color:var(--ink-500); margin-top:3px; display:block;">
                        Tuliskan opsi per baris. Contoh: A. Opsi A (baris baru) B. Opsi B.
                    </span>
                </div>

                <div class="form-group" id="groupCorrectAnswer" style="margin-bottom:0;">
                    <label for="editCorrectAnswer" style="font-weight:600; font-size:13px; margin-bottom:4px; display:block;">
                        <span id="labelCorrectAnswer">Kunci Jawaban *</span>
                    </label>
                    <input type="text" id="editCorrectAnswer" name="correct_answer" class="form-control" style="width:100%;">
                    <span class="field-help" id="helpCorrectAnswer" style="font-size:11.5px; color:var(--ink-500); margin-top:3px; display:block;">
                        Huruf kunci jawaban (mis. A). Untuk PG kompleks: A, C. Untuk Benar/Salah: BENAR atau SALAH.
                    </span>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div class="form-group" style="margin-bottom:0;">
                        <label for="editTopic" style="font-weight:600; font-size:13px; margin-bottom:4px; display:block;">Topik / Bab</label>
                        <input type="text" id="editTopic" name="topic" maxlength="120" class="form-control" style="width:100%;">
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label for="editExplanation" style="font-weight:600; font-size:13px; margin-bottom:4px; display:block;">Pembahasan (Opsional)</label>
                        <input type="text" id="editExplanation" name="explanation" class="form-control" style="width:100%;">
                    </div>
                </div>
            </div>

            <div class="modal-footer" style="padding:14px 22px; display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalEditQuestionRow')">Batal</button>
                <button type="submit" id="btnSaveRow" class="btn btn-primary">Simpan &amp; Validasi Ulang</button>
            </div>
        </form>
    </div>
</div>

<script>
    const IS_WORD = <?= $isWord ? 'true' : 'false' ?>;
    let currentFilter = 'all';

    function filterTableRows(status) {
        currentFilter = status;
        document.querySelectorAll('.filter-btn').forEach(b => {
            if (b.dataset.filter === status) {
                b.classList.add('is-active', 'btn-primary');
                b.classList.remove('btn-secondary');
            } else {
                b.classList.remove('is-active', 'btn-primary');
                b.classList.add('btn-secondary');
            }
        });

        const rows = document.querySelectorAll('.import-item-row');
        rows.forEach(r => {
            if (status === 'all' || r.dataset.status === status) {
                r.style.display = '';
            } else {
                r.style.display = 'none';
            }
        });
    }

    function onQuestionTypeChange() {
        const type = document.getElementById('editQuestionType').value;
        const groupOptions = document.getElementById('groupOptionsText');
        const groupCorrect = document.getElementById('groupCorrectAnswer');
        const labelOptions = document.getElementById('labelOptionsText');
        const helpOptions = document.getElementById('helpOptionsText');
        const labelCorrect = document.getElementById('labelCorrectAnswer');
        const helpCorrect = document.getElementById('helpCorrectAnswer');

        if (type === 'essay') {
            groupOptions.style.display = 'none';
            groupCorrect.style.display = 'none';
        } else if (type === 'true_false') {
            groupOptions.style.display = 'none';
            groupCorrect.style.display = '';
            labelCorrect.textContent = 'Kunci Jawaban (BENAR / SALAH) *';
            helpCorrect.textContent = 'Ketik BENAR atau SALAH.';
        } else if (type === 'matching') {
            groupOptions.style.display = '';
            groupCorrect.style.display = 'none';
            labelOptions.textContent = 'Pasangan Menjodohkan (per baris: kiri => kanan) *';
            helpOptions.textContent = 'Tuliskan satu pasangan per baris. Contoh: Nabi Adam => Manusia pertama.';
        } else if (type === 'short_answer') {
            groupOptions.style.display = 'none';
            groupCorrect.style.display = '';
            labelCorrect.textContent = 'Kunci Jawaban Singkat *';
            helpCorrect.textContent = 'Jawaban benar. Gunakan pemisah tanda pipa (|) atau baris baru untuk beberapa variasi jawaban yang diterima.';
        } else if (type === 'multiple_choice') {
            groupOptions.style.display = '';
            groupCorrect.style.display = '';
            labelOptions.textContent = 'Pilihan Jawaban (A-H per baris) *';
            helpOptions.textContent = 'Tuliskan opsi per baris. Contoh: A. Teks A (baris baru) B. Teks B.';
            labelCorrect.textContent = 'Kunci Jawaban (Satu atau Lebih) *';
            helpCorrect.textContent = 'Tuliskan huruf kunci jawaban dipisah koma (misal: A, C).';
        } else {
            // single_choice
            groupOptions.style.display = '';
            groupCorrect.style.display = '';
            labelOptions.textContent = 'Pilihan Jawaban (A-H per baris) *';
            helpOptions.textContent = 'Tuliskan opsi per baris. Contoh: A. Teks A (baris baru) B. Teks B.';
            labelCorrect.textContent = 'Kunci Jawaban (Tepat 1 Huruf) *';
            helpCorrect.textContent = 'Tuliskan satu huruf kunci (misal: A).';
        }
    }

    function htmlToPlainText(html) {
        if (!html) return '';
        const tmp = document.createElement('div');
        tmp.innerHTML = html;
        return tmp.textContent || tmp.innerText || '';
    }

    function openEditModal(row, displayIndex) {
        document.getElementById('editModalAlert').style.display = 'none';
        document.getElementById('editRowIndex').value = row.row_index || '';
        document.getElementById('editRowNumberBadge').textContent = '#' + (displayIndex || row.row_index || '');
        document.getElementById('editQuestionType').value = row.question_type || 'single_choice';

        const rawText = row.question_text || '';
        document.getElementById('editQuestionText').value = <?= $isWord ? 'htmlToPlainText(rawText)' : 'rawText' ?>;

        const type = row.question_type || 'single_choice';
        const options = Array.isArray(row.options) ? row.options : [];
        let optLines = [];

        if (type === 'matching') {
            options.forEach(opt => {
                const left = <?= $isWord ? 'htmlToPlainText(opt.option_text || "")' : '(opt.option_text || "")' ?>;
                const right = <?= $isWord ? 'htmlToPlainText(opt.match_text || "")' : '(opt.match_text || "")' ?>;
                optLines.push(left + ' => ' + right);
            });
        } else if (type === 'single_choice' || type === 'multiple_choice') {
            options.forEach(opt => {
                const k = (opt.option_key || '').toUpperCase();
                const text = <?= $isWord ? 'htmlToPlainText(opt.option_text || "")' : '(opt.option_text || "")' ?>;
                optLines.push((k ? k + '. ' : '') + text);
            });
        }
        document.getElementById('editOptionsText').value = optLines.join('\n');
        document.getElementById('editCorrectAnswer').value = row.correct_answer || '';
        document.getElementById('editTopic').value = row.topic || '';
        document.getElementById('editExplanation').value = row.explanation || '';

        onQuestionTypeChange();
        openModal('modalEditQuestionRow');
    }

    const TYPE_LABELS = {
        single_choice: ['PG', 'badge-info'],
        multiple_choice: ['PGK', 'badge-info'],
        true_false: ['BS', 'badge-neutral'],
        matching: ['JD', 'tag-purple'],
        short_answer: ['IS', 'badge-warning'],
        essay: ['ES', 'tag-purple']
    };

    function buildStatusCell(td, row) {
        td.innerHTML = '';
        const status = row.status || 'valid';
        if (status === 'valid') {
            td.innerHTML = '<span class="badge badge-success">Siap diimpor</span>';
        } else if (status === 'duplicate') {
            const reason = row.duplicate_reason || 'Sudah ada di bank soal';
            td.innerHTML = '<span class="badge badge-warning">Duplikat</span>'
                + '<div class="cell-sub text-warning" style="font-size:11px; margin-top:4px;"></div>';
            td.querySelector('.cell-sub').textContent = reason;
        } else {
            const errors = Array.isArray(row.errors) ? row.errors : [];
            let html = '<span class="badge badge-danger">Perlu perbaikan</span>';
            if (errors.length) {
                html += '<ul class="import-error-list" style="margin-top:6px; font-size:11px; color:#b91c1c; padding-left:14px; list-style:disc;">';
                errors.forEach(function (err) {
                    const li = document.createElement('li');
                    li.textContent = String(err);
                    html += li.outerHTML;
                });
                html += '</ul>';
            }
            td.innerHTML = html;
        }
    }

    function buildTypeCell(td, row) {
        td.innerHTML = '';
        const type = row.question_type || 'single_choice';
        const typeMeta = TYPE_LABELS[type] || [type, 'badge-neutral'];
        const span = document.createElement('span');
        span.className = 'badge ' + typeMeta[1];
        span.textContent = typeMeta[0];
        td.appendChild(span);
        if (row.topic) {
            const sub = document.createElement('div');
            sub.className = 'cell-sub';
            sub.style.cssText = 'font-size:11px; margin-top:4px;';
            sub.textContent = 'Topik: ' + row.topic;
            td.appendChild(sub);
        }
    }

    function buildContentCell(td, row) {
        td.innerHTML = '';
        const textWrap = document.createElement('div');
        if (IS_WORD) {
            textWrap.className = 'rich-preview';
            textWrap.innerHTML = row.question_text || '';
        } else {
            textWrap.className = 'import-question-text';
            textWrap.style.cssText = 'font-size:13px; line-height:1.45;';
            textWrap.textContent = row.question_text || '';
        }
        td.appendChild(textWrap);

        const options = Array.isArray(row.options) ? row.options : [];
        if (options.length) {
            const wrap = document.createElement('div');
            wrap.className = 'import-options';
            wrap.style.marginTop = '8px';
            options.forEach(function (opt) {
                const line = document.createElement('div');
                line.className = 'import-option' + (opt.is_correct ? ' is-correct' : '');
                line.style.fontSize = '12.5px';
                const key = document.createElement('span');
                key.className = 'import-option__key';
                key.textContent = (opt.option_key || '') + '.';
                const text = document.createElement('span');
                text.className = 'import-option__text';
                if (IS_WORD) {
                    text.innerHTML = opt.option_text || '';
                } else {
                    text.textContent = opt.option_text || '';
                }
                if (opt.match_text) {
                    const arrow = document.createElement('span');
                    arrow.style.cssText = 'color:var(--brand-700); font-weight:600;';
                    arrow.textContent = ' → ';
                    const right = document.createElement('span');
                    if (IS_WORD) { right.innerHTML = opt.match_text; } else { right.textContent = opt.match_text; }
                    text.appendChild(arrow);
                    text.appendChild(right);
                }
                line.appendChild(key);
                line.appendChild(text);
                if (opt.is_correct && row.question_type !== 'matching') {
                    const b = document.createElement('span');
                    b.className = 'badge badge-success import-option__badge';
                    b.textContent = 'Kunci';
                    line.appendChild(b);
                }
                wrap.appendChild(line);
            });
            td.appendChild(wrap);
        }

        if (row.correct_answer) {
            const ans = document.createElement('div');
            ans.className = 'import-answer-row';
            ans.style.marginTop = '6px';
            ans.innerHTML = '<span class="badge badge-success" style="font-size:11px;">Kunci: </span>';
            ans.querySelector('span').textContent += row.correct_answer;
            td.appendChild(ans);
        }

        if (row.explanation) {
            const ex = document.createElement('div');
            ex.className = 'cell-sub';
            ex.style.cssText = 'margin-top:6px; font-size:11.5px; color:var(--ink-600);';
            const strong = document.createElement('strong');
            strong.textContent = 'Pembahasan: ';
            ex.appendChild(strong);
            ex.appendChild(document.createTextNode(row.explanation));
            td.appendChild(ex);
        }
    }

    function buildActionCell(td, row, displayIndex) {
        td.innerHTML = '';
        if (row.status === 'duplicate') {
            const span = document.createElement('span');
            span.className = 'cell-muted';
            span.style.cssText = 'font-size:11.5px;';
            span.textContent = 'Dilewati';
            td.appendChild(span);
            return;
        }
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn btn-sm ' + (row.status === 'needs_fix' ? 'btn-primary' : 'btn-secondary');
        btn.textContent = row.status === 'needs_fix' ? 'Perbaiki' : 'Edit';
        btn.setAttribute('onclick', 'openEditModal(' + JSON.stringify(row) + ', ' + displayIndex + ')');
        td.appendChild(btn);
    }

    function updateRowInTable(row) {
        const tr = document.getElementById('row-' + row.row_index);
        if (!tr || !row.row_index) return;
        const displayIndex = tr.getAttribute('data-display') || row.row_index;
        tr.dataset.status = row.status || 'valid';
        const cells = tr.querySelectorAll('td');
        if (cells.length < 5) return;
        tr.dataset.type = row.question_type || 'single_choice';
        buildStatusCell(cells[1], row);
        buildTypeCell(cells[2], row);
        buildContentCell(cells[3], row);
        buildActionCell(cells[4], row, displayIndex);
        filterTableRows(currentFilter);
    }

    function updateTypeCounts() {
        const counts = {};
        document.querySelectorAll('.import-item-row').forEach(function (row) {
            const type = row.getAttribute('data-type') || 'single_choice';
            counts[type] = (counts[type] || 0) + 1;
        });
        const container = document.querySelector('.import-type-chips');
        if (!container) return;
        container.innerHTML = '';
        Object.keys(counts).forEach(function (type) {
            const chip = document.createElement('span');
            chip.className = 'import-type-chip';
            chip.setAttribute('data-type', type);
            const code = TYPE_LABELS[type] ? TYPE_LABELS[type][0] : 'Soal';
            chip.appendChild(document.createTextNode(code + ' '));
            const count = document.createElement('b');
            count.textContent = '(' + counts[type] + ')';
            chip.appendChild(count);
            container.appendChild(chip);
        });
    }

    function updateMetrics(result) {
        if (!result) return;
        const set = function (id, value) {
            const el = document.getElementById(id);
            if (el) el.textContent = String(value);
        };
        set('tabCountAll', result.source_count);
        set('tabCountValid', result.valid_count);
        set('tabCountDuplicate', result.duplicate_count);
        set('tabCountNeedsFix', result.needs_fix_count);
        set('commitValidCount', result.valid_count);
        const valid = parseInt(result.valid_count, 10) || 0;
        const commitBtn = document.getElementById('commitSubmitBtn');
        if (commitBtn) commitBtn.disabled = valid === 0;
        const commitLabel = document.getElementById('commitBtnLabel');
        if (commitLabel) commitLabel.textContent = 'Ya, Simpan ' + valid + ' Soal';
        const fixMsg = document.getElementById('commitFixMsg');
        if (fixMsg) fixMsg.style.display = (parseInt(result.needs_fix_count, 10) || 0) > 0 ? '' : 'none';
        const dupMsg = document.getElementById('commitDupMsg');
        if (dupMsg) dupMsg.style.display = (parseInt(result.duplicate_count, 10) || 0) > 0 ? '' : 'none';
        const banner = document.getElementById('needsFixBanner');
        if (banner) banner.hidden = (parseInt(result.needs_fix_count, 10) || 0) === 0;
        const bannerTitle = document.getElementById('needsFixBannerTitle');
        if (bannerTitle) bannerTitle.textContent = (parseInt(result.needs_fix_count, 10) || 0) + ' soal perlu perbaikan.';
        updateTypeCounts();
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
    // === Hapus soal terpilih & hapus semua ===
    function syncDeleteSelectedBtn() {
        const checks = Array.from(document.querySelectorAll('.import-row-checkbox'));
        const checked = checks.filter(c => c.checked);
        const btn = document.getElementById('btnDeleteSelectedImport');
        if (btn) btn.disabled = checked.length === 0;
        const all = document.getElementById('selectAllImportRows');
        if (all && checks.length > 0) {
            all.checked = checked.length === checks.length;
        }
    }

    document.getElementById('selectAllImportRows')?.addEventListener('change', (e) => {
        const on = Boolean(e.target.checked);
        document.querySelectorAll('.import-row-checkbox').forEach(c => {
            const tr = c.closest('tr');
            if (!tr || tr.style.display !== 'none') {
                c.checked = on;
            }
        });
        syncDeleteSelectedBtn();
    });

    document.addEventListener('change', (e) => {
        if (e.target && e.target.classList && e.target.classList.contains('import-row-checkbox')) {
            syncDeleteSelectedBtn();
        }
    });

    async function deleteImportRows(deleteAll) {
        const indices = deleteAll
            ? []
            : Array.from(document.querySelectorAll('.import-row-checkbox:checked')).map(c => parseInt(c.value, 10)).filter(n => n > 0);
        if (!deleteAll && indices.length === 0) return;

        const msg = deleteAll
            ? 'Hapus semua soal dari daftar pratinjau import ini?'
            : `Hapus ${indices.length} soal terpilih dari daftar pratinjau import?`;
        if (!window.confirm(msg)) return;

        const body = new URLSearchParams();
        body.set('_csrf', <?= json_encode($csrf) ?>);
        body.set('batch_id', <?= json_encode($batchId) ?>);
        body.set('mode', deleteAll ? 'all' : 'selected');
        if (!deleteAll) {
            body.set('row_indices', indices.join(','));
        }

        try {
            const res = await fetch('/admin/questions/import/delete-rows', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
                body: body.toString(),
            });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || 'Gagal menghapus soal.');

            if (deleteAll) {
                document.querySelectorAll('.import-item-row').forEach(tr => tr.remove());
            } else {
                indices.forEach(idx => document.getElementById('row-' + idx)?.remove());
            }
            updateMetrics(data);
            syncDeleteSelectedBtn();
            if (window.showToast) {
                window.showToast({ variant: 'success', message: deleteAll ? 'Semua soal dihapus dari pratinjau.' : `${indices.length} soal terpilih dihapus.`, timeout: 4000 });
            }
        } catch (err) {
            alert(err.message || 'Terjadi kesalahan saat menghapus soal.');
        }
    }
    // === Timpa soal duplikat ===
    const overwriteSet = new Set();
    function toggleOverwriteDuplicate(rowIndex, btn) {
        if (overwriteSet.has(rowIndex)) {
            overwriteSet.delete(rowIndex);
            btn.dataset.overwrite = '0';
            btn.classList.remove('btn-primary');
            btn.classList.add('btn-secondary');
            btn.textContent = 'Timpa Soal Lama';
        } else {
            overwriteSet.add(rowIndex);
            btn.dataset.overwrite = '1';
            btn.classList.remove('btn-secondary');
            btn.classList.add('btn-primary');
            btn.textContent = 'Akan Menimpa ✓';
        }
        const input = document.getElementById('overwriteRowsInput');
        if (input) input.value = Array.from(overwriteSet).join(',');
        const commitBtn = document.getElementById('commitSubmitBtn');
        if (commitBtn) {
            const validCount = parseInt(document.getElementById('tabCountValid')?.textContent || '0', 10) || 0;
            commitBtn.disabled = (validCount + overwriteSet.size) === 0;
        }
    }
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'questions';
require dirname(__DIR__, 2) . '/layouts/admin.php';
