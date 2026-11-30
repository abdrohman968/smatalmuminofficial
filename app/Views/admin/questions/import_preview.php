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
$totalCount = $sourceCount;

$allRows = (array)($result['rows'] ?? $result['valid_rows'] ?? []);
$warnings = (array)($result['warnings'] ?? []);
$renderRich = static fn(string $html): string => \App\Services\HtmlSanitizer::sanitize($html);
$validPercent = $totalCount > 0 ? (int)round($validCount / $totalCount * 100) : 0;
$validWidth = max(0, min(100, $validPercent));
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

<section class="import-review" aria-labelledby="importReviewTitle">
    <div class="import-review__head">
        <div class="import-review__intro">
            <p class="import-review__kicker">Hasil validasi berkas (<?= $isWord ? 'Dokumen Word .docx' : 'Spreadsheet Excel/CSV' ?>)</p>
            <h2 id="importReviewTitle">Ringkasan Validasi &amp; Kesiapan Import</h2>
            <p>
                <strong><?= $validCount ?></strong> dari <strong><?= $sourceCount ?></strong> butir soal siap disimpan.
                <?php if ($duplicateCount > 0): ?>
                    <?= $duplicateCount ?> baris duplikat akan otomatis dilewati saat simpan.
                <?php endif; ?>
                <?php if ($needsFixCount > 0): ?>
                    <?= $needsFixCount ?> baris perlu perbaikan sebelum dapat diimpor.
                <?php endif; ?>
            </p>
        </div>
        <div class="import-review__score">
            <strong id="statValidPercent"><?= $validPercent ?>%</strong>
            <span>lolos validasi</span>
        </div>
    </div>
    <div class="import-review__meter" aria-hidden="true">
        <span id="statMeterBar" style="width: <?= $validWidth ?>%;"></span>
    </div>
    <div class="import-review__metrics">
        <article class="import-metric">
            <span class="import-metric__label">Total Baris Terbaca</span>
            <strong class="import-metric__value" id="statSourceCount"><?= $sourceCount ?></strong>
            <span class="import-metric__hint">Nomor &amp; urutan dokumen utuh terjaga</span>
        </article>
        <article class="import-metric import-metric--valid">
            <span class="import-metric__label">Siap Diimpor</span>
            <strong class="import-metric__value" id="statValidCount"><?= $validCount ?></strong>
            <span class="import-metric__hint">Lolos validasi struktur &amp; kunci</span>
        </article>
        <article class="import-metric<?= $duplicateCount > 0 ? ' import-metric--duplicate' : '' ?>">
            <span class="import-metric__label">Duplikat</span>
            <strong class="import-metric__value" id="statDuplicateCount"><?= $duplicateCount ?></strong>
            <span class="import-metric__hint">Sudah ada di bank soal / berulang</span>
        </article>
        <article class="import-metric<?= $needsFixCount > 0 ? ' import-metric--issue' : '' ?>">
            <span class="import-metric__label">Baris Bermasalah</span>
            <strong class="import-metric__value" id="statNeedsFixCount"><?= $needsFixCount ?></strong>
            <span class="import-metric__hint">Perlu perbaikan, dapat diedit langsung</span>
        </article>
    </div>
</section>

<?php if ($needsFixCount > 0): ?>
    <section class="import-note import-note--warning" id="needsFixBanner" aria-labelledby="needsFixBannerTitle">
        <span class="import-note__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/></svg>
        </span>
        <div class="import-note__body">
            <div class="import-note__head">
                <h2 id="needsFixBannerTitle">Terdapat <?= $needsFixCount ?> Soal Perlu Perbaikan</h2>
            </div>
            <p>Soal yang formatnya belum lengkap tidak dibuang. Anda dapat langsung mengklik tombol <strong>Perbaiki Soal</strong> pada baris terkait untuk melengkapi naskah, opsi, atau kunci jawaban tanpa harus mengunggah ulang dokumen.</p>
        </div>
    </section>
<?php endif; ?>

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
            <p>Menampilkan seluruh butir soal berurutan dari nomor pertama hingga akhir.</p>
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
        </div>
    </div>
    <div class="table-responsive">
        <table class="import-table" id="importPreviewTable">
            <thead>
                <tr>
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
                        <td colspan="5">
                            <div class="empty-state import-empty-state">
                                <h3>Tidak Ada Butir Soal</h3>
                                <p>Dokumen tidak memuat baris soal yang dapat dibaca.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($allRows as $row): ?>
                        <?php
                        $rowIndex = (int)($row['row_index'] ?? 0);
                        $rowStatus = (string)($row['status'] ?? 'valid');
                        $isNeedsFix = $rowStatus === 'needs_fix';
                        $isDuplicate = $rowStatus === 'duplicate';
                        $isValid = $rowStatus === 'valid';
                        $rowType = (string)($row['question_type'] ?? 'single_choice');
                        $rowErrors = (array)($row['errors'] ?? []);
                        ?>
                        <tr id="row-<?= $rowIndex ?>" class="import-item-row" data-status="<?= htmlspecialchars($rowStatus, ENT_QUOTES, 'UTF-8') ?>">
                            <td>
                                <span class="row-index">#<?= $rowIndex ?></span>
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
                                    <div class="cell-sub" style="margin-top:6px; font-size:11.5px; color:var(--ink-600);">
                                        <strong>Pembahasan:</strong> <?= htmlspecialchars((string)$row['explanation'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center; vertical-align:top;">
                                <?php if (!$isDuplicate): ?>
                                    <button type="button" class="btn btn-sm <?= $isNeedsFix ? 'btn-primary' : 'btn-secondary' ?>"
                                            onclick='openEditModal(<?= json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                        <?= $isNeedsFix ? 'Perbaiki' : 'Edit' ?>
                                    </button>
                                <?php else: ?>
                                    <span class="cell-muted" style="font-size:11.5px;">Dilewati</span>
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
    function filterTableRows(status) {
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

    function openEditModal(row) {
        document.getElementById('editModalAlert').style.display = 'none';
        document.getElementById('editRowIndex').value = row.row_index || '';
        document.getElementById('editRowNumberBadge').textContent = '#' + (row.row_index || '');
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

            // Sukses perbarui baris: reload halaman agar seluruh naskah dan filter ter-render sempurna
            window.location.reload();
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
