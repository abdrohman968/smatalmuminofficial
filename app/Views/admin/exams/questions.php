<?php
ob_start();
/**
 * @var array $user
 * @var array $exam
 * @var array $availableQuestions
 * @var array $poolIds
 * @var string $csrf
 */
$currentPoolIds = array_map('intval', $poolIds ?? []);
$locked = (int)$exam['active_sessions_count'] > 0;
$limit = (int)($exam['question_limit'] ?? 0);
?>
<div class="page-head">
    <div class="page-title">
        <h1>Alokasi Bank Soal: <?= htmlspecialchars((string)$exam['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p>Pilih butir soal yang akan diujikan dari bank soal <?= htmlspecialchars(\App\Support\SubjectLabel::of($exam['subject_code'] ?? '', $exam['subject_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>.</p>
    </div>
    <div class="page-actions">
        <?php if ((int)($exam['usable_tokens_count'] ?? 0) > 0): ?>
            <a class="exam-token-chip" href="/admin/exams/<?= (int)$exam['id'] ?>/tokens">Token aktif tersedia</a>
        <?php else: ?>
            <a class="exam-token-chip" href="/admin/exams/<?= (int)$exam['id'] ?>/tokens">Token belum tersedia</a>
        <?php endif; ?>
        <a href="/admin/exams" class="btn btn-secondary">Selesai</a>
    </div>
</div>

<?php if ($locked): ?>
    <div class="hint-strip mb-2">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
        <span>Kumpulan butir soal tidak dapat diubah karena sedang ada <?= (int)$exam['active_sessions_count'] ?> sesi ujian berlangsung.</span>
    </div>
<?php endif; ?>

<div class="stats-grid" style="margin-bottom:20px;">
    <div class="stat-card">
        <span class="stat-icon tone-blue">
            <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Soal Tersedia</span>
            <span class="stat-value"><?= count($availableQuestions) ?></span>
            <span class="stat-desc">Butir aktif mapel <?= htmlspecialchars((string)$exam['subject_code'], ENT_QUOTES, 'UTF-8') ?></span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-green">
            <svg viewBox="0 0 24 24"><path d="m4 12 5 5L20 6"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Terpasang di Ujian</span>
            <span class="stat-value"><?= count($currentPoolIds) ?></span>
            <span class="stat-desc">Butir yang akan dikerjakan siswa</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-amber">
            <svg viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Batas Soal</span>
            <span class="stat-value"><?= $limit > 0 ? $limit : count($currentPoolIds) ?></span>
            <span class="stat-desc"><?= $limit > 0 ? 'Siswa menerima sebagian acak' : 'Siswa menerima seluruh soal' ?></span>
        </span>
    </div>
</div>

<form method="post" action="/admin/exams/<?= (int)$exam['id'] ?>/questions">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

    <div class="table-card">
        <div class="table-footer" style="border-bottom:1px solid var(--border);border-top:0;padding:16px 20px;">
            <div>
                <div class="panel-title">Daftar Butir Soal Tersedia</div>
                <p class="muted" style="margin:4px 0 0;font-size:12.5px;">Centang soal yang ingin dimasukkan ke paket ujian ini.</p>
            </div>
            <?php if (!$locked): ?>
                <div class="flex gap-1 flex-wrap">
                    <button type="button" class="btn btn-secondary btn-sm" onclick="toggleAllQuestions(true)">Pilih Semua</button>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="toggleAllQuestions(false)">Kosongkan</button>
                    <button type="submit" class="btn btn-primary btn-sm">Simpan Alokasi</button>
                </div>
            <?php endif; ?>
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th style="width:54px;text-align:center;">Pilih</th>
                        <th style="width:64px;">ID</th>
                        <th>Naskah Soal</th>
                        <th style="width:110px;">Tipe</th>
                        <th style="width:80px;">Kelas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($availableQuestions)): ?>
                        <tr>
                            <td colspan="5">
                                <div class="empty-state" style="padding:44px 16px;">
                                    <span class="empty-icon">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>
                                    </span>
                                    <h3>Bank Soal Masih Kosong</h3>
                                    <p>Belum ada butir soal aktif untuk mata pelajaran <?= htmlspecialchars((string)$exam['subject_code'], ENT_QUOTES, 'UTF-8') ?>.</p>
                                    <a href="/admin/questions/create" class="btn btn-primary btn-sm" target="_blank">Tambah Soal Baru</a>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($availableQuestions as $question): ?>
                            <?php $isAssigned = in_array((int)$question['id'], $currentPoolIds, true); ?>
                            <tr style="<?= $isAssigned ? 'background:#fbfdfc;' : '' ?>">
                                <td style="text-align:center;">
                                    <input type="checkbox" name="question_ids[]" value="<?= (int)$question['id'] ?>" class="question-checkbox" <?= $isAssigned ? 'checked' : '' ?> <?= $locked ? 'disabled' : '' ?> style="width:18px;height:18px;accent-color:var(--brand-900);">
                                </td>
                                <td><span class="row-index">#<?= (int)$question['id'] ?></span></td>
                                <td>
                                    <div class="cell-title" style="font-weight:600;line-height:1.55;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                                        <?php $plainPreview = \App\Services\HtmlSanitizer::toPlainText((string)$question['question_text']); ?>
                                        <?= htmlspecialchars(mb_substr($plainPreview, 0, 180) . (mb_strlen($plainPreview) > 180 ? '…' : ''), ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                    <div class="cell-sub">Oleh <?= htmlspecialchars((string)$question['creator_name'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= date('d M Y', strtotime((string)$question['created_at'])) ?></div>
                                </td>
                                <td>
                                    <span class="badge <?= \App\Support\QuestionTypes::badge((string)$question['question_type']) ?>"><?= htmlspecialchars(\App\Support\QuestionTypes::shortLabel((string)$question['question_type']), ENT_QUOTES, 'UTF-8') ?></span>
                                </td>
                                <td>
                                    <span class="cell-sub" style="font-weight:600;"><?= htmlspecialchars((string)($question['class_label'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</form>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
function toggleAllQuestions(checked) {
    document.querySelectorAll('.question-checkbox').forEach(function (cb) { cb.checked = checked; });
}
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'exams';
require dirname(__DIR__, 2) . '/layouts/admin.php';
