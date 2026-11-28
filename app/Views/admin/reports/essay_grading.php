<?php
ob_start();
/**
 * @var array $user
 * @var array $exam
 * @var array $essays
 * @var array $classes
 * @var array $filters
 * @var string $csrf
 */
$items = $essays ?? [];
$ungraded = 0;
foreach ($items as $row) {
    if ($row['awarded_points'] === null) {
        $ungraded++;
    }
}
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
        <h1>Koreksi Esai Massal</h1>
        <p><?= htmlspecialchars((string)$exam['title'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= count($items) ?> jawaban esai &bull; <?= $ungraded ?> belum dinilai</p>
    </div>
    <div class="page-actions">
        <a href="/admin/exams/<?= (int)$exam['id'] ?>/recap" class="btn btn-secondary">Kembali ke Rekap</a>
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
            <section class="settings-card essay-card <?= $awardedPoints !== null ? 'is-graded' : 'is-ungraded' ?>" id="card-answer-<?= $answerId ?>" data-answer-id="<?= $answerId ?>" style="margin:0;<?= $awardedPoints === null ? 'border-left:3px solid var(--brand-500);' : '' ?>">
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

                    <form onsubmit="saveGrade(event, <?= $answerId ?>)" class="grid-3" style="align-items:end;border-top:1px solid var(--border);padding-top:12px;">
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

<script>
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
            showNotice(true, 'Nilai esai disimpan.');
            const card = document.getElementById('card-answer-' + answerId);
            if (card) {
                card.style.borderLeft = 'none';
                const badge = card.querySelector('.badge-warning');
                if (badge) {
                    badge.className = 'badge badge-success';
                    badge.textContent = parseFloat(pointsInput.value) + ' poin';
                }
            }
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

function essayCards() {
    return Array.from(document.querySelectorAll('.essay-card'));
}

function jumpEssay(direction) {
    const cards = essayCards();
    if (cards.length === 0) return;
    const current = cards.findIndex(function (c) { return c.classList.contains('is-focused'); });
    const ungraded = cards.filter(function (c) { return c.querySelector('.badge-warning'); });
    if (ungraded.length === 0) return;
    let target;
    if (direction >= 0) {
        const pool = current === -1 ? ungraded : ungraded.filter(function (c) {
            return cards.indexOf(c) > current;
        });
        target = (pool.length > 0 ? pool : ungraded)[0];
    } else {
        const pool = current === -1 ? ungraded : ungraded.filter(function (c) {
            return cards.indexOf(c) < current;
        });
        target = (pool.length > 0 ? pool[pool.length - 1] : ungraded[ungraded.length - 1]);
    }
    cards.forEach(function (c) { c.classList.remove('is-focused'); });
    target.classList.add('is-focused');
    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

document.addEventListener('keydown', function (e) {
    const tag = (e.target.tagName || '').toLowerCase();
    if (tag === 'input' || tag === 'textarea' || tag === 'select') return;
    if (e.key === 'j') { e.preventDefault(); jumpEssay(1); }
    if (e.key === 'k') { e.preventDefault(); jumpEssay(-1); }
});
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'reports';
require dirname(__DIR__, 2) . '/layouts/admin.php';
