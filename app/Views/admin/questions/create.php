<?php
ob_start();
/**
 * @var array $user
 * @var array $subjects
 * @var string $csrf
 * @var array $question
 * @var string|null $form_error
 */
$draftSubjectId = (int)($question['subject_id'] ?? 0);
$backUrl = $draftSubjectId > 0
    ? '/admin/questions?subject_id=' . $draftSubjectId
    : '/admin/questions';
?>
<div class="page-head">
    <div class="page-title">
        <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>" class="back-link">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            Kembali ke daftar soal
        </a>
        <h1>Tambah Butir Soal Baru</h1>
        <p>Tiga langkah singkat: tentukan identitas, tulis naskah, lalu isi kunci jawaban.</p>
    </div>
</div>

<?php
$mode = 'create';
$question = is_array($question ?? null) ? $question : [];
require __DIR__ . '/_form.php';
?>

<?php
$content = ob_get_clean();
$activeMenu = 'questions';
require dirname(__DIR__, 2) . '/layouts/admin.php';
