<?php
ob_start();
/**
 * @var array $user
 * @var array $question
 * @var array $subjects
 * @var string $csrf
 * @var string|null $form_error
 */
$questionSubjectId = (int)($question['subject_id'] ?? 0);
$backUrl = $questionSubjectId > 0
    ? '/admin/questions?subject_id=' . $questionSubjectId . '&class_id=' . (int)($question['class_id'] ?? 0)
    : '/admin/questions';
?>
<div class="page-head question-edit-head">
    <div class="page-title">
        <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>" class="back-link">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            Kembali ke daftar soal
        </a>
        <h1>Edit Butir Soal</h1>
        <p>
            Soal #<?= (int)$question['id'] ?>
            <?php if (!empty($question['subject_name'])): ?>
                · <?= htmlspecialchars((string)$question['subject_name'], ENT_QUOTES, 'UTF-8') ?>
            <?php endif; ?>
        </p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-secondary" data-preview-id="<?= (int)$question['id'] ?>">Pratinjau Soal</button>
    </div>
</div>

<?php
$mode = 'edit';
require __DIR__ . '/_form.php';
?>

<?php require __DIR__ . '/_preview_modal.php'; ?>

<?php
$content = ob_get_clean();
$activeMenu = 'questions';
require dirname(__DIR__, 2) . '/layouts/admin.php';
