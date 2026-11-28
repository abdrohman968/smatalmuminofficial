<?php
ob_start();
/**
 * @var array $exam
 * @var array $analysis
 */
$totalQuestions = count($analysis);
$mudahCount = 0;
$sedangCount = 0;
$sukarCount = 0;
foreach ($analysis as $item) {
    if (($item['difficulty_label'] ?? '') === 'Mudah') {
        $mudahCount++;
    } elseif (($item['difficulty_label'] ?? '') === 'Sedang') {
        $sedangCount++;
    } elseif (($item['difficulty_label'] ?? '') === 'Sukar') {
        $sukarCount++;
    }
}
$pct = static fn (int $count): string => $totalQuestions > 0 ? number_format(($count / $totalQuestions) * 100, 1) . '%' : '0%';
?>
<div class="page-head">
    <div class="page-title">
        <h1>Analisis Butir Soal</h1>
        <p><?= htmlspecialchars((string)($exam['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?> &bull; Tingkat Kesukaran & Distribusi Jawaban</p>
    </div>
    <div class="page-actions">
        <a href="/admin/exams/<?= (int)$exam['id'] ?>/recap" class="btn btn-secondary">Kembali ke Rekap Nilai</a>
        <a href="/admin/exams/<?= (int)$exam['id'] ?>/pdf" target="_blank" class="btn btn-primary">Cetak PDF Rekap</a>
    </div>
</div>

<div class="stats-grid" style="margin-bottom:20px;">
    <div class="stat-card">
        <span class="stat-icon tone-blue">
            <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Total Soal Dianalisis</span>
            <span class="stat-value"><?= $totalQuestions ?></span>
            <span class="stat-desc">Butir soal terdaftar</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-green">
            <svg viewBox="0 0 24 24"><path d="m4 12 5 5L20 6"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Kategori Mudah</span>
            <span class="stat-value"><?= $mudahCount ?></span>
            <span class="stat-desc">P ≥ 0,70 &bull; <?= $pct($mudahCount) ?></span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-amber">
            <svg viewBox="0 0 24 24"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Kategori Sedang</span>
            <span class="stat-value"><?= $sedangCount ?></span>
            <span class="stat-desc">0,30 – 0,69 &bull; <?= $pct($sedangCount) ?></span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-rose">
            <svg viewBox="0 0 24 24"><path d="M12 20V10M18 20V4M6 20v-4"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Kategori Sukar</span>
            <span class="stat-value"><?= $sukarCount ?></span>
            <span class="stat-desc">P &lt; 0,30 &bull; <?= $pct($sukarCount) ?></span>
        </span>
    </div>
</div>

<div class="table-card">
    <div class="table-footer" style="border-bottom:1px solid var(--border);border-top:0;padding:16px 20px;">
        <div>
            <div class="panel-title">Rincian Per Butir Soal</div>
            <p class="muted" style="margin:4px 0 0;font-size:12.5px;">P-Value = total benar ÷ total peserta yang menjawab.</p>
        </div>
    </div>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th style="width:56px;text-align:center;">No</th>
                    <th>Konten Soal &amp; Tipe</th>
                    <th style="width:90px;text-align:center;">Peserta</th>
                    <th style="width:120px;text-align:center;">Benar / Salah</th>
                    <th style="width:100px;text-align:center;">Rata-rata</th>
                    <th style="width:90px;text-align:center;">Indeks P</th>
                    <th style="width:130px;text-align:center;">Kesukaran</th>
                    <th style="width:190px;">Distribusi Opsi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($analysis)): ?>
                    <tr>
                        <td colspan="8">
                            <div class="empty-state" style="padding:44px 16px;">
                                <span class="empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/></svg>
                                </span>
                                <h3>Belum Ada Data Respons</h3>
                                <p>Analisis akan muncul setelah peserta menjawab butir soal pada ujian ini.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($analysis as $index => $item): ?>
                        <?php
                        $type = $item['question_type'] ?? $item['type'] ?? '';
                        $text = strip_tags((string)($item['question_text'] ?? $item['content'] ?? ''));
                        ?>
                        <tr>
                            <td style="text-align:center;"><span class="row-index"><?= $index + 1 ?></span></td>
                            <td>
                                <div class="flex items-center gap-1" style="margin-bottom:4px;">
                                    <span class="badge <?= \App\Support\QuestionTypes::badge($type) ?>"><?= htmlspecialchars(\App\Support\QuestionTypes::shortLabel($type), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="cell-muted">Maks <?= (float)($item['points'] ?? $item['max_points'] ?? 0) ?> poin</span>
                                </div>
                                <div class="cell-muted" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;max-width:520px;color:var(--ink-700);">
                                    <?= htmlspecialchars(mb_substr($text, 0, 180) . (mb_strlen($text) > 180 ? '…' : ''), ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            </td>
                            <td style="text-align:center;"><strong><?= (int)$item['total_participants'] ?></strong></td>
                            <td style="text-align:center;">
                                <strong style="color:var(--success);"><?= (int)$item['correct_count'] ?></strong>
                                <span class="cell-muted">/</span>
                                <strong style="color:var(--danger);"><?= (int)$item['incorrect_count'] ?></strong>
                                <?php if ((int)$item['blank_count'] > 0): ?>
                                    <div class="cell-sub"><?= (int)$item['blank_count'] ?> kosong</div>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center;"><?= number_format((float)$item['avg_points'], 1) ?></td>
                            <td style="text-align:center;"><span class="mono"><?= number_format((float)($item['difficulty_index'] ?? $item['p_value'] ?? 0), 2) ?></span></td>
                            <td style="text-align:center;">
                                <?php if (($item['difficulty_label'] ?? '') === 'Mudah'): ?>
                                    <span class="badge badge-success">Mudah</span>
                                <?php elseif (($item['difficulty_label'] ?? '') === 'Sedang'): ?>
                                    <span class="badge badge-warning">Sedang</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Sukar</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($type === 'single_choice' && !empty($item['options_distribution'])): ?>
                                    <div class="flex flex-wrap gap-1" style="gap:5px;">
                                        <?php foreach ($item['options_distribution'] as $option): ?>
                                            <?php $isCorrect = !empty($option['is_correct']); ?>
                                            <span class="badge <?= $isCorrect ? 'badge-success' : 'badge-neutral' ?>" title="<?= htmlspecialchars(strip_tags((string)($option['option_text'] ?? $option['label'] ?? '')), ENT_QUOTES, 'UTF-8') ?>">
                                                <?= htmlspecialchars((string)($option['option_key'] ?? $option['order_index'] ?? ''), ENT_QUOTES, 'UTF-8') ?>: <?= (int)($option['picked_count'] ?? $option['chosen_count'] ?? 0) ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="cell-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
$activeMenu = 'reports';
require dirname(__DIR__, 2) . '/layouts/admin.php';
