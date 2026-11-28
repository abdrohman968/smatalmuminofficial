<?php
ob_start();
/**
 * @var array $user
 * @var array $profile
 * @var array $history
 * @var string $csrf
 */
?>
<div class="page-head">
    <div class="page-title">
        <h1>Riwayat Ujian</h1>
        <p>Lihat semua hasil pengerjaan ujian Anda di sini.</p>
    </div>
</div>

<?php if (empty($history)): ?>
    <div class="card" style="padding:56px 24px;">
        <div class="empty-state" style="border:0;background:transparent;padding:0;">
            <span class="empty-icon" style="width:126px;height:126px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="width:64px;height:64px;"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/></svg>
            </span>
            <h3 style="font-size:23px;color:var(--ink-300);">Belum Ada Riwayat</h3>
            <p style="max-width:360px;color:var(--ink-400);">Ujian yang Anda selesaikan akan muncul di sini untuk Anda tinjau kembali.</p>
            <a href="/student/dashboard" class="btn btn-primary" style="min-width:210px;min-height:48px;">Kembali ke Dashboard</a>
        </div>
    </div>
<?php else: ?>
    <div class="table-card">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th style="width:54px;">No</th>
                        <th>Ujian</th>
                        <th>Kelas / Jurusan</th>
                        <th>Nilai</th>
                        <th>Waktu Selesai</th>
                        <th style="text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $i => $row): ?>
                        <?php
                        $isReleased = (int)($row['show_result'] ?? 0) === 1 || (int)($row['is_practice'] ?? 0) === 1;
                        $isPractice = (int)($row['is_practice'] ?? 0) === 1;
                        $max = (float)($row['max_score'] ?? 0);
                        $score = $row['score'] !== null ? (float)$row['score'] : null;
                        $display = $isReleased && $score !== null ? number_format($score, 1, ',', '.') : '-';
                        $completedAt = $row['submitted_at'] ?: $row['started_at'];
                        ?>
                        <tr>
                            <td><span class="row-index"><?= $i + 1 ?></span></td>
                            <td>
                                <div class="cell-title"><?= htmlspecialchars((string)$row['exam_title'], ENT_QUOTES, 'UTF-8') ?>
                                    <?php if ($isPractice): ?><span class="badge badge-info" style="font-size:10px;margin-left:6px;">LATIHAN</span><?php endif; ?>
                                </div>
                                <div class="cell-sub upper"><?= htmlspecialchars((string)$row['subject_name'], ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td class="cell-muted">
                                <?= htmlspecialchars((string)($row['class_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                                <div class="cell-sub"><?= htmlspecialchars((string)($row['major_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td>
                                <?php if ($isReleased): ?>
                                    <strong style="font-size:15px;"><?= htmlspecialchars($display, ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="cell-muted"> / <?= htmlspecialchars($max > 0 ? number_format($max, 0, ',', '.') : '-', ENT_QUOTES, 'UTF-8') ?></span>
                                <?php else: ?>
                                    <span class="cell-muted" data-tip="Nilai belum dirilis">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="cell-muted"><?= $completedAt ? date('d M Y H:i', strtotime((string)$completedAt)) : '-' ?></td>
                            <td>
                                <div class="row-actions">
                                    <?php if ($isReleased): ?>
                                        <a href="/student/exam/<?= (int)$row['session_id'] ?>/result" class="icon-link neutral" data-tip="Lihat hasil" aria-label="Lihat hasil">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </a>
                                    <?php else: ?>
                                        <span class="badge badge-neutral">Selesai</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php
$content = ob_get_clean();
$activeMenu = 'history';
require dirname(__DIR__) . '/layouts/student.php';
