<?php
ob_start();
/**
 * @var array $user
 * @var array $exam
 * @var array $essays
 * @var array $classes
 * @var array $filters
 * @var string $csrf
 * @var bool $partial
 */
$items = $essays ?? [];
$partial = !empty($partial);
$ungraded = 0;
foreach ($items as $row) {
    if ($row['awarded_points'] === null) {
        $ungraded++;
    }
}
$questions = [];
foreach ($items as $row) {
    $qid = (int)($row['question_id'] ?? 0);
    if ($qid <= 0 || isset($questions[$qid])) {
        continue;
    }
    $plain = trim((string)preg_replace('/\s+/', ' ', strip_tags((string)($row['question_text_snapshot'] ?? ''))));
    if (function_exists('mb_strimwidth')) {
        $plain = mb_strimwidth($plain, 0, 70, '…');
    } elseif (strlen($plain) > 70) {
        $plain = substr($plain, 0, 70) . '…';
    }
    $questions[$qid] = [
        'id' => $qid,
        'label' => 'Soal #' . (int)($row['display_order'] ?? 0) . ' — ' . $plain,
        'max' => (float)($row['max_points'] ?? 0),
    ];
}
$renderRich = static function (string $html): string {
    $safe = \App\Services\HtmlSanitizer::sanitize($html);
    if ($safe !== '' && strip_tags($safe) === $safe) {
        return nl2br(htmlspecialchars($safe, ENT_QUOTES, 'UTF-8'), false);
    }
    return $safe;
};
?>
<?php if (!$partial): ?>
<div class="page-head">
    <div class="page-title">
        <h1>Koreksi Esai Massal</h1>
        <p><?= htmlspecialchars((string)$exam['title'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= count($items) ?> jawaban esai &bull; <span id="ungradedCount"><?= $ungraded ?></span> belum dinilai</p>
    </div>
    <div class="page-actions">
        <?php $classQuery = (int)$filters['class_id'] > 0 ? '?class_id=' . (int)$filters['class_id'] : ''; ?>
        <a href="/admin/exams/<?= (int)$exam['id'] ?>/answers-excel<?= $classQuery ?>" class="icon-link" data-tip="Excel rincian jawaban" aria-label="Excel rincian jawaban">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>
        </a>
        <a href="/admin/exams/<?= (int)$exam['id'] ?>/pdf<?= $classQuery ?>" class="icon-link" data-tip="Laporan PDF" aria-label="Laporan PDF" target="_blank" rel="noopener">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
        </a>
        <a href="/admin/exams/<?= (int)$exam['id'] ?>/students-pdf<?= $classQuery ?>" class="icon-link" data-tip="PDF per siswa" aria-label="PDF per siswa">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/></svg>
        </a>
        <a href="/admin/reports/results" class="btn btn-secondary">Kembali</a>
    </div>
</div>

<form method="get" action="/admin/exams/<?= (int)$exam['id'] ?>/essay-grading" class="filter-card" data-auto-filter>
    <div class="filter-grid" style="grid-template-columns:minmax(160px,1fr) minmax(160px,1fr);">
        <select name="class_id" class="filter-select" aria-label="Filter kelas">
            <option value="">Semua Kelas</option>
            <?php foreach ($classes as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= (int)$filters['class_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$c['name'], ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="filter-select" aria-label="Filter status nilai">
            <option value="">Semua Status</option>
            <option value="ungraded" <?= $filters['status'] === 'ungraded' ? 'selected' : '' ?>>Belum Dinilai</option>
            <option value="graded" <?= $filters['status'] === 'graded' ? 'selected' : '' ?>>Sudah Dinilai</option>
        </select>
        <button type="submit" class="sr-only">Terapkan filter</button>
    </div>
</form>
<?php endif; ?>

<div data-essay-grading data-csrf="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <?php if (!empty($items) && !empty($questions)): ?>
        <div class="settings-card" style="margin-bottom:14px;padding:14px 16px;">
            <div class="flex items-center justify-between gap-2 flex-wrap">
                <div>
                    <div class="cell-title">Nilai cepat per soal</div>
                    <div class="cell-sub">Isi semua jawaban yang masih kosong untuk soal terpilih, lalu simpan sekaligus.</div>
                </div>
                <div class="flex items-center gap-1 flex-wrap">
                    <select id="bulkQuestion" class="filter-select" aria-label="Pilih soal esai" style="max-width:340px;">
                        <?php foreach ($questions as $q): ?>
                            <option value="<?= (int)$q['id'] ?>" data-max="<?= (float)$q['max'] ?>"><?= htmlspecialchars($q['label'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select id="bulkLevel" class="filter-select" aria-label="Pilih level nilai" style="max-width:170px;">
                        <option value="0">0 poin</option>
                        <option value="25">Level 1 · 25%</option>
                        <option value="50">Level 2 · 50%</option>
                        <option value="75">Level 3 · 75%</option>
                        <option value="100">Level 4 · 100%</option>
                    </select>
                    <span class="cell-sub" id="bulkPreview" style="margin:0;"></span>
                    <button type="button" class="btn btn-secondary" data-fill-bulk>Isi yang kosong</button>
                    <button type="button" class="btn btn-primary" id="saveAllBtn" data-save-all>Simpan semua terisi</button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div id="alertNotification" class="alert alert-success" style="display:none;"></div>

    <?php if (empty($items)): ?>
        <div class="card" style="padding:0;">
            <div class="empty-state" style="border:1.5px dashed var(--border-strong);border-radius:var(--radius-lg);margin:16px;background:#fbfcfc;">
                <span class="empty-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M9 15h6"/></svg>
                </span>
                <h3>Tidak Ada Jawaban Esai</h3>
                <p>Belum ada jawaban esai yang sesuai filter ini.</p>
            </div>
        </div>
    <?php else: ?>
        <p class="cell-muted" style="margin:0 0 12px;font-size:12.5px;">Tekan <code class="mono">J</code> / <code class="mono">K</code> untuk lompat ke jawaban berikutnya / sebelumnya yang belum dinilai.</p>
        <div style="display:grid;gap:14px;">
            <?php $currentStudent = null; ?>
            <?php foreach ($items as $index => $answer): ?>
                <?php
                $answerId = (int)($answer['answer_id'] ?? 0);
                $maxPoints = (float)($answer['max_points'] ?? 0);
                $questionText = (string)($answer['question_text_snapshot'] ?? '');
                $explanation = (string)($answer['explanation_snapshot'] ?? '');
                $answerText = (string)($answer['answer_text'] ?? '');
                $awardedPoints = $answer['awarded_points'] ?? null;
                $feedback = (string)($answer['feedback'] ?? '');
                $gradedAt = (string)($answer['graded_at'] ?? '');
                $student = (string)($answer['student_name'] ?? '');
                $studentHeader = $student !== $currentStudent;
                $currentStudent = $student;
                ?>
                <?php if ($studentHeader): ?>
                    <div style="display:flex;align-items:center;gap:10px;margin-top:6px;">
                        <span class="cell-title"><?= htmlspecialchars($student, ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="cell-sub upper">NIS <?= htmlspecialchars((string)($answer['student_number'] ?? '-'), ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars((string)($answer['class_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endif; ?>
                <section class="settings-card essay-card <?= $awardedPoints !== null ? 'is-graded' : 'is-ungraded' ?>" id="card-answer-<?= $answerId ?>" data-answer-id="<?= $answerId ?>" data-question-id="<?= (int)($answer['question_id'] ?? 0) ?>" data-max-points="<?= (float)$maxPoints ?>" data-saved-points="<?= $awardedPoints !== null ? (float)$awardedPoints : '' ?>" style="margin:0;<?= $awardedPoints === null ? 'border-left:3px solid var(--brand-500);' : '' ?>">
                    <div class="flex items-center justify-between gap-2 flex-wrap" style="margin:-6px 0 14px;padding-bottom:12px;border-bottom:1px solid var(--border);">
                        <div class="flex items-center gap-1">
                            <span class="cell-sub upper" style="margin:0;">Soal #<?= (int)$answer['display_order'] ?></span>
                            <?php if ($awardedPoints !== null): ?>
                                <span class="badge badge-success"><?= (float)$awardedPoints ?>/<?= $maxPoints ?> poin</span>
                            <?php else: ?>
                                <span class="badge badge-warning">Belum dinilai</span>
                            <?php endif; ?>
                        </div>
                        <?php if ($gradedAt !== ''): ?>
                            <span class="cell-sub">Dinilai <?= htmlspecialchars($gradedAt, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div style="display:grid;gap:12px;">
                        <div>
                            <div class="field-label">Pertanyaan</div>
                            <div class="q-preview"><?= $renderRich($questionText) ?></div>
                        </div>

                        <?php if ($explanation !== ''): ?>
                            <div>
                                <div class="field-label" style="color:var(--brand-700);">Kunci Jawaban / Rubrik</div>
                                <div class="q-preview" style="border-style:solid;border-color:#c7f0dc;background:#f4fdf8;color:#065f46;">
                                    <?= $renderRich($explanation) ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div>
                            <div class="field-label">Jawaban Siswa</div>
                            <div class="q-preview" style="border-style:solid;border-color:#fdecc0;background:#fffdf6;min-height:64px;white-space:pre-wrap;">
                                <?= $answerText !== '' ? nl2br(htmlspecialchars($answerText, ENT_QUOTES, 'UTF-8')) : '<span class="muted" style="font-style:italic;">Siswa tidak menjawab.</span>' ?>
                            </div>
                        </div>

                        <div class="flex items-center gap-1 flex-wrap" style="border-top:1px solid var(--border);padding-top:12px;">
                            <span class="cell-sub" style="margin:0;">Nilai cepat:</span>
                            <?php foreach ([0 => '0', 25 => '1 · 25%', 50 => '2 · 50%', 75 => '3 · 75%', 100 => '4 · 100%'] as $pct => $label): ?>
                                <button type="button" class="btn btn-secondary btn-sm" data-quick="<?= $pct ?>" data-answer-id="<?= $answerId ?>"><?= $label ?></button>
                            <?php endforeach; ?>
                            <span class="cell-sub" id="quickPreview-<?= $answerId ?>" style="margin:0;"></span>
                        </div>

                        <form data-save-grade data-answer-id="<?= $answerId ?>" class="grid-3" style="align-items:end;">
                            <div class="field mb-0">
                                <label class="field-label" for="points-<?= $answerId ?>">Nilai / Poin (0 - <?= $maxPoints ?>)</label>
                                <input type="number" id="points-<?= $answerId ?>" name="points" step="0.01" min="0" max="<?= $maxPoints ?>" value="<?= $awardedPoints !== null ? (float)$awardedPoints : '' ?>" required class="form-control" placeholder="0 - <?= $maxPoints ?>">
                            </div>
                            <div class="field mb-0 span-2">
                                <label class="field-label" for="feedback-<?= $answerId ?>">Catatan / Feedback (Opsional)</label>
                                <div class="flex gap-1">
                                    <input type="text" id="feedback-<?= $answerId ?>" name="feedback" value="<?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?>" class="form-control" placeholder="Catatan evaluasi...">
                                    <button type="submit" id="btn-save-<?= $answerId ?>" class="btn btn-primary" style="flex:0 0 auto;">Simpan Nilai</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php if (!$partial): ?>
<script nonce="<?= \App\Core\Csp::nonce() ?>" src="/assets/js/essay-grading.js?v=20261202c"></script>
<?php endif; ?>

<?php
$content = ob_get_clean();
if ($partial) {
    echo $content;
    return;
}
$activeMenu = 'reports';
require dirname(__DIR__, 2) . '/layouts/admin.php';