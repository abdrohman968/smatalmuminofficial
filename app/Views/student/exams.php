<?php
ob_start();
/**
 * @var array $user
 * @var array $profile
 * @var array $exams
 * @var string $csrf
 */
?>
<div class="page-head">
    <div class="page-title">
        <h1>Daftar Ujian Tersedia</h1>
        <p>Silakan pilih ujian yang ingin Anda kerjakan.</p>
    </div>
</div>

<?php if (empty($exams)): ?>
    <div class="empty-state" style="border:1.5px dashed var(--border-strong);border-radius:var(--radius-lg);background:#fbfcfc;padding:64px 24px;">
        <span class="empty-icon" style="width:86px;height:86px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="width:42px;height:42px;"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/><path d="m10 15 4 4M14 15l-4 4"/></svg>
        </span>
        <p style="font-size:16px;color:var(--ink-600);">Saat ini belum ada jadwal ujian aktif.</p>
    </div>
<?php else: ?>
    <div class="table-card">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th style="width:54px;">No</th>
                        <th>Ujian</th>
                        <th>Jadwal</th>
                        <th>Durasi</th>
                        <th>Status</th>
                        <th style="text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($exams as $i => $exam): ?>
                        <?php
                        $now = (int)$exam['now_epoch'];
                        $opens = (int)$exam['opens_epoch'];
                        $closes = (int)$exam['closes_epoch'];
                        $status = $exam['session_status'] ?? null;
                        $isUpcoming = $now < $opens;
                        $isExpired = $now >= $closes;
                        $finished = (int)($exam['finished_count'] ?? 0);
                        $maxAttempts = (int)($exam['max_attempts'] ?? 1);
                        $tolerance = max(0, (int)($exam['late_tolerance_minutes'] ?? 0));
                        $remedialAvailable = $finished < $maxAttempts && $status !== 'in_progress' && !$isUpcoming && !$isExpired;
                        ?>
                        <tr>
                            <td><span class="row-index"><?= $i + 1 ?></span></td>
                            <td>
                                <div class="cell-title"><?= htmlspecialchars((string)$exam['title'], ENT_QUOTES, 'UTF-8') ?>
                                    <?php if ((int)($exam['is_practice'] ?? 0) === 1): ?><span class="badge badge-info" style="font-size:10px;margin-left:6px;">LATIHAN</span><?php endif; ?>
                                    <?php if ($maxAttempts > 1): ?><span class="badge badge-neutral" style="font-size:10px;margin-left:4px;"><?= $finished ?>/<?= $maxAttempts ?> percobaan</span><?php endif; ?>
                                </div>
                                <div class="cell-sub upper"><?= htmlspecialchars((string)$exam['subject_name'], ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td class="cell-muted">
                                <?= \App\Core\LocalTime::format((string)$exam['opens_at']) ?><br>
                                <span style="font-size:11.5px;">s.d. <?= \App\Core\LocalTime::format((string)$exam['closes_at']) ?><?php if ($tolerance > 0): ?> <span style="color:var(--ink-400);">(+<?= $tolerance ?> mnt toleransi)</span><?php endif; ?></span>
                            </td>
                            <td class="cell-muted"><?= (int)$exam['duration_minutes'] ?> menit</td>
                            <td>
                                <?php if ($status === 'in_progress'): ?>
                                    <span class="badge badge-warning">Sedang Mengerjakan</span>
                                <?php elseif ($status === 'submitted'): ?>
                                    <span class="badge badge-success">Selesai</span>
                                <?php elseif ($status === 'expired'): ?>
                                    <span class="badge badge-neutral">Waktu Habis</span>
                                <?php elseif ($status === 'cancelled'): ?>
                                    <span class="badge badge-danger">Sesi Dibatalkan</span>
                                <?php elseif ($isUpcoming): ?>
                                    <span class="badge badge-info">Belum Dibuka</span>
                                <?php elseif ($isExpired): ?>
                                    <span class="badge badge-neutral">Berakhir</span>
                                <?php else: ?>
                                    <span class="badge badge-success">Siap Dimulai</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:right;">
                                <div class="row-actions" style="justify-content:flex-end;">
                                    <?php if ($status === 'in_progress'): ?>
                                        <a href="/student/exam/<?= (int)$exam['session_id'] ?>" class="btn btn-sm btn-primary">Lanjutkan</a>
                                    <?php elseif (in_array($status, ['submitted', 'expired'], true)): ?>
                                        <?php $isReleased = (int)($exam['show_result'] ?? 0) === 1 || (int)($exam['is_practice'] ?? 0) === 1; ?>
                                        <?php if ($isReleased): ?>
                                            <a href="/student/exam/<?= (int)$exam['session_id'] ?>/result" class="btn btn-sm btn-secondary">Lihat Hasil</a>
                                        <?php else: ?>
                                            <span class="badge badge-neutral" style="min-width:40px;">Belum Dirilis</span>
                                        <?php endif; ?>
                                        <?php if ($remedialAvailable): ?>
                                            <button type="button" class="btn btn-sm btn-primary" onclick="openTokenModal(<?= (int)$exam['id'] ?>, '<?= htmlspecialchars(addslashes((string)$exam['title']), ENT_QUOTES, 'UTF-8') ?>')">Kerjakan Lagi</button>
                                        <?php endif; ?>
                                    <?php elseif ($status === 'cancelled'): ?>
                                        <span class="badge badge-danger">Dibatalkan</span>
                                    <?php elseif (!$isUpcoming && !$isExpired): ?>
                                        <button type="button" class="btn btn-sm btn-primary" onclick="openTokenModal(<?= (int)$exam['id'] ?>, '<?= htmlspecialchars(addslashes((string)$exam['title']), ENT_QUOTES, 'UTF-8') ?>')">Mulai Ujian</button>
                                    <?php else: ?>
                                        <span class="badge badge-neutral">Terkunci</span>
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

<?php require dirname(__DIR__) . '/student/partials/token_modal.php'; ?>

<?php
$content = ob_get_clean();
$activeMenu = 'exams';
require dirname(__DIR__) . '/layouts/student.php';
