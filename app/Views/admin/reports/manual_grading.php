<?php
ob_start();
/**
 * @var array $user
 * @var array $session
 * @var array $essays
 * @var string $csrf
 */
$items = $essays ?? [];
$studentName = (string)($session['full_name'] ?? 'Siswa');
$renderRich = static function (string $html): string {
    $safe = \App\Services\HtmlSanitizer::sanitize($html);
    if ($safe !== '' && strip_tags($safe) === $safe) {
        return nl2br(htmlspecialchars($safe, ENT_QUOTES, 'UTF-8'), false);
    }
    return $safe;
};
?>
<div class="page-head">
    <div class="page-title">
        <h1>Koreksi Jawaban Esai</h1>
        <p><?= htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') ?> &bull; NIS <?= htmlspecialchars((string)($session['student_number'] ?? '-'), ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars((string)($session['exam_title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-secondary" onclick="recalculateSession(<?= (int)$session['id'] ?>, this)">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="M21 12a9 9 0 1 1-2.6-6.4"/><path d="M21 3v6h-6"/></svg>
            Hitung Ulang Skor
        </button>
        <button type="button" class="btn btn-secondary" data-open-essay-grading data-exam-id="<?= (int)$session['exam_id'] ?>">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
            Koreksi Esai Massal
        </button>
        <a href="/admin/reports/results" class="btn btn-secondary">Kembali</a>
    </div>
</div>

<div id="alertNotification" class="alert alert-success" style="display:none;"></div>

<?php if (empty($items)): ?>
    <div class="card" style="padding:0;">
        <div class="empty-state" style="border:1.5px dashed var(--border-strong);border-radius:var(--radius-lg);margin:16px;background:#fbfcfc;">
            <span class="empty-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M9 15h6"/></svg>
            </span>
            <h3>Tidak Ada Soal Esai</h3>
            <p>Tidak ada jawaban esai yang perlu dikoreksi untuk sesi ujian ini.</p>
            <a href="/admin/reports/results" class="btn btn-primary">Kembali</a>
        </div>
    </div>
<?php else: ?>
    <div style="display:grid;gap:18px;">
        <?php foreach ($items as $index => $answer): ?>
            <?php
            $answerId = (int)($answer['answer_id'] ?? 0);
            $maxPoints = (float)($answer['max_points'] ?? 0);
            $displayOrder = (int)($answer['display_order'] ?? ($index + 1));
            $questionText = (string)($answer['question_text_snapshot'] ?? '');
            $explanation = (string)($answer['explanation_snapshot'] ?? '');
            $answerText = (string)($answer['answer_text'] ?? '');
            $awardedPoints = $answer['awarded_points'] ?? null;
            $feedback = (string)($answer['feedback'] ?? '');
            $gradedAt = (string)($answer['graded_at'] ?? '');
            ?>
            <section class="settings-card" id="card-answer-<?= $answerId ?>" style="margin:0;">
                <div class="flex items-center justify-between gap-2 flex-wrap" style="margin:-6px 0 18px;padding-bottom:14px;border-bottom:1px solid var(--border);">
                    <div class="flex items-center gap-1">
                        <span class="option-key" style="background:var(--brand-900);color:#fff;"><?= $index + 1 ?></span>
                        <span class="cell-sub upper" style="margin:0;">Soal Esai &bull; Urutan #<?= $displayOrder ?></span>
                    </div>
                    <span class="badge badge-warning">Bobot maks <?= $maxPoints ?> poin</span>
                </div>

                <div style="display:grid;gap:16px;">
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
                        <div class="q-preview" style="border-style:solid;border-color:#fdecc0;background:#fffdf6;min-height:84px;white-space:pre-wrap;">
                            <?= $answerText !== '' ? nl2br(htmlspecialchars($answerText, ENT_QUOTES, 'UTF-8')) : '<span class="muted" style="font-style:italic;">Siswa tidak menjawab pertanyaan ini.</span>' ?>
                        </div>
                    </div>

                    <?php if ($answerId > 0): ?>
                        <form onsubmit="saveGrade(event, <?= $answerId ?>)" class="grid-3" style="align-items:end;border-top:1px solid var(--border);padding-top:16px;">
                            <div class="field mb-0">
                                <label class="field-label" for="points-<?= $answerId ?>">Nilai / Poin (0 - <?= $maxPoints ?>)</label>
                                <input type="number" id="points-<?= $answerId ?>" name="points" step="0.01" min="0" max="<?= $maxPoints ?>" value="<?= $awardedPoints !== null ? (float)$awardedPoints : '' ?>" required class="form-control" placeholder="0 - <?= $maxPoints ?>">
                            </div>
                            <div class="field mb-0 span-2">
                                <label class="field-label" for="feedback-<?= $answerId ?>">Catatan / Feedback Guru (Opsional)</label>
                                <div class="flex gap-1">
                                    <input type="text" id="feedback-<?= $answerId ?>" name="feedback" value="<?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?>" class="form-control" placeholder="Catatan evaluasi jawaban siswa...">
                                    <button type="submit" id="btn-save-<?= $answerId ?>" class="btn btn-primary" style="flex:0 0 auto;">Simpan Nilai</button>
                                </div>
                            </div>
                        </form>
                    <?php else: ?>
                        <div style="border-top:1px solid var(--border);padding-top:14px;">
                            <span class="cell-muted" style="font-size:13px;">Tidak ada jawaban terkirim untuk butir ini, tidak dapat dinilai.</span>
                        </div>
                    <?php endif; ?>

                    <?php if ($gradedAt !== ''): ?>
                        <div class="cell-sub" style="text-align:right;">Terakhir dinilai <?= htmlspecialchars($gradedAt, ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
const csrfToken = <?= json_encode($csrf) ?>;

function showNotice(ok, message) {
    if (window.showToast) {
        window.showToast({ variant: ok ? 'success' : 'danger', message: message, timeout: ok ? 4000 : 0 });
        return;
    }
    const notification = document.getElementById('alertNotification');
    if (!notification) return;
    notification.className = 'alert ' + (ok ? 'alert-success' : 'alert-danger');
    notification.textContent = message;
    notification.style.display = 'flex';
}

async function saveGrade(event, answerId) {
    event.preventDefault();
    const btn = document.getElementById('btn-save-' + answerId);
    const pointsInput = document.getElementById('points-' + answerId);
    const feedbackInput = document.getElementById('feedback-' + answerId);

    btn.disabled = true;
    btn.textContent = 'Menyimpan...';

    try {
        const response = await fetch('/api/answers/' + answerId + '/grade', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                points: parseFloat(pointsInput.value),
                feedback: feedbackInput.value
            })
        });

        const data = await response.json();
        if (response.ok && data.ok) {
            showNotice(true, 'Nilai disimpan. Skor sesi diperbarui otomatis.');
        } else {
            showNotice(false, 'Gagal menyimpan nilai: ' + (data.message || data.error || 'Terjadi kesalahan'));
        }
    } catch (err) {
        showNotice(false, 'Koneksi gagal. Pastikan jaringan stabil.');
    } finally {
        btn.disabled = false;
        btn.textContent = 'Simpan Nilai';
    }
}

async function recalculateSession(sessionId, btn) {
    const original = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.setAttribute('aria-busy', 'true');
        btn.innerHTML = '<span class="btn-spinner" aria-hidden="true"></span> Menghitung...';
    }
    try {
        const response = await fetch('/api/sessions/' + sessionId + '/recalculate', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken
            }
        });
        const data = await response.json();
        if (response.ok && data.ok) {
            const result = data.result || {};
            showNotice(true, 'Skor dihitung ulang. Skor saat ini: ' + (result.score ?? '-') + ' / ' + (result.max_score ?? '-'));
        } else {
            showNotice(false, 'Gagal menghitung ulang skor: ' + (data.message || data.error || 'Kesalahan sistem'));
        }
    } catch (err) {
        showNotice(false, 'Terjadi kesalahan koneksi.');
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.removeAttribute('aria-busy');
            btn.innerHTML = original;
        }
    }
}
</script>

<div id="essayGradingModal" class="modal-backdrop">
    <div class="modal is-lg">
        <div class="modal-header">
            <h3>Koreksi Esai Massal</h3>
            <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
        </div>
        <div class="modal-body" id="essayGradingModalBody">
            <div class="integrity-loading">Memuat jawaban esai...</div>
        </div>
    </div>
</div>

<script nonce="<?= \App\Core\Csp::nonce() ?>" src="/assets/js/essay-grading.js?v=20261202c"></script>
<script nonce="<?= \App\Core\Csp::nonce() ?>">
document.addEventListener('click', function (event) {
    var trigger = event.target.closest('[data-open-essay-grading]');
    if (!trigger) return;
    openEssayGradingModal(trigger.getAttribute('data-exam-id'));
});

async function openEssayGradingModal(examId) {
    var body = document.getElementById('essayGradingModalBody');
    if (!body) return;
    body.innerHTML = '<div class="integrity-loading">Memuat jawaban esai...</div>';
    openModal('essayGradingModal');
    try {
        var response = await fetch('/admin/exams/' + encodeURIComponent(examId) + '/essay-grading?partial=1', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        if (!response.ok) throw new Error('HTTP ' + response.status);
        body.innerHTML = await response.text();
        var root = body.querySelector('[data-essay-grading]');
        if (root && window.EssayGrading) {
            window.EssayGrading.init(root);
        }
    } catch (err) {
        body.innerHTML = '<div class="alert alert-danger">Gagal memuat jawaban esai. Coba lagi.</div>';
    }
}
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'reports';
require dirname(__DIR__, 2) . '/layouts/admin.php';
