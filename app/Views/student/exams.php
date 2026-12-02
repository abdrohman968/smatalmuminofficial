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
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px;">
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
            <article style="background:#ffffff;border:1px solid rgba(15,23,42,0.08);border-radius:18px;overflow:hidden;box-shadow:0 6px 18px rgba(15,23,42,0.05);display:flex;flex-direction:column;">
                <div style="background:linear-gradient(135deg,#1e3a8a,#2563eb);color:#ffffff;padding:14px 16px;display:flex;justify-content:space-between;align-items:center;gap:8px;">
                    <span style="font-size:11.5px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;color:rgba(255,255,255,0.92);">
                        <?= htmlspecialchars((string)$exam['subject_name'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <span style="background:rgba(255,255,255,0.2);color:#ffffff;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700;">
                        <?= (int)$exam['duration_minutes'] ?> Menit
                    </span>
                </div>
                <div style="padding:16px;flex:1;display:flex;flex-direction:column;gap:12px;">
                    <div>
                        <h3 style="margin:0 0 6px;font-size:16.5px;font-weight:800;color:#0f172a;">
                            <?= htmlspecialchars((string)$exam['title'], ENT_QUOTES, 'UTF-8') ?>
                        </h3>
                        <div style="display:flex;flex-wrap:wrap;gap:6px;">
                            <?php if ((int)($exam['is_practice'] ?? 0) === 1): ?><span class="badge badge-info">LATIHAN</span><?php endif; ?>
                            <?php if ($maxAttempts > 1): ?><span class="badge badge-neutral"><?= $finished ?>/<?= $maxAttempts ?> percobaan</span><?php endif; ?>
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
                        </div>
                    </div>

                    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:10px 12px;font-size:12.5px;color:#334155;">
                        <div><strong>Mulai:</strong> <?= \App\Core\LocalTime::format((string)$exam['opens_at']) ?></div>
                        <div><strong>Tutup:</strong> <?= \App\Core\LocalTime::format((string)$exam['closes_at']) ?><?php if ($tolerance > 0): ?> (+<?= $tolerance ?> mnt toleransi)<?php endif; ?></div>
                    </div>

                    <div style="margin-top:auto;display:flex;gap:8px;flex-wrap:wrap;">
                        <?php if ($status === 'in_progress'): ?>
                            <a href="/student/exam/<?= (int)$exam['session_id'] ?>" class="btn btn-primary btn-block">Lanjutkan Ujian</a>
                        <?php elseif (in_array($status, ['submitted', 'expired'], true)): ?>
                            <?php $isReleased = (int)($exam['show_result'] ?? 0) === 1 || (int)($exam['is_practice'] ?? 0) === 1; ?>
                            <?php if ($isReleased): ?>
                                <a href="/student/exam/<?= (int)$exam['session_id'] ?>/result" class="btn btn-secondary btn-block">Lihat Hasil</a>
                            <?php else: ?>
                                <span class="badge badge-neutral" style="width:100%;justify-content:center;padding:10px;">Nilai Belum Dirilis</span>
                            <?php endif; ?>
                            <?php if ($remedialAvailable): ?>
                                <button type="button" class="btn btn-primary btn-block" onclick="openTokenModal(<?= (int)$exam['id'] ?>, '<?= htmlspecialchars(addslashes((string)$exam['title']), ENT_QUOTES, 'UTF-8') ?>')">Kerjakan Lagi</button>
                            <?php endif; ?>
                        <?php elseif ($status === 'cancelled'): ?>
                            <span class="badge badge-danger" style="width:100%;justify-content:center;padding:10px;">Hubungi Pengawas</span>
                        <?php elseif (!$isUpcoming && !$isExpired): ?>
                            <button type="button" class="btn btn-primary btn-block" onclick="openTokenModal(<?= (int)$exam['id'] ?>, '<?= htmlspecialchars(addslashes((string)$exam['title']), ENT_QUOTES, 'UTF-8') ?>')">Mulai Ujian</button>
                        <?php else: ?>
                            <span class="badge badge-neutral" style="width:100%;justify-content:center;padding:10px;">Belum Tersedia</span>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require dirname(__DIR__) . '/student/partials/token_modal.php'; ?>

<?php
$content = ob_get_clean();
$activeMenu = 'exams';
require dirname(__DIR__) . '/layouts/student.php';
