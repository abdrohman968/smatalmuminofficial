<?php
ob_start();
/**
 * @var array $user
 * @var array $exam
 * @var array $subjects
 * @var array $classes
 * @var string $csrf
 */
$activeSessions = (int)($exam['active_sessions_count'] ?? 0);
$finishedSessions = (int)($exam['finished_sessions_count'] ?? 0);
$isPublished = (string)($exam['status'] ?? '') === 'published';
$hardLocked = $activeSessions > 0 || ($finishedSessions > 0 && !$isPublished);
$publishedLocked = $isPublished && $activeSessions === 0;
$locked = $hardLocked;
?>
<div class="page-head">
    <div class="page-title">
        <h1>Edit Jadwal Ujian</h1>
        <p><?= htmlspecialchars((string)$exam['title'], ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    <div class="page-actions">
        <a href="/admin/exams" class="btn btn-secondary">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg>
            Kembali
        </a>
    </div>
</div>

<?php if ($hardLocked): ?>
    <div class="hint-strip mb-2">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
        <span>
            <?php if ($activeSessions > 0): ?>
                <strong><?= $activeSessions ?> peserta aktif</strong>. Konfigurasi terkunci hingga semua sesi selesai.
            <?php else: ?>
                Ujian ini sudah memiliki <strong>riwayat sesi selesai</strong>. Konfigurasi struktural dikunci untuk menjaga integritas nilai/jawaban. Buat salinan ujian baru jika perlu versi berbeda.
            <?php endif; ?>
        </span>
    </div>
<?php elseif ($publishedLocked): ?>
    <div class="hint-strip mb-2">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
        <span><strong>Ujian sudah diterbitkan.</strong> Anda hanya dapat memperpanjang waktu selesai. Untuk perubahan struktural, ubah status ke Draft lalu edit dan publikasikan kembali. Token ujian tetap dapat dikelola dari menu Token.</span>
    </div>
<?php endif; ?>

<form method="post" action="/admin/exams/<?= (int)$exam['id'] ?>">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($publishedLocked): ?><input type="hidden" name="published_lock" value="1"><?php endif; ?>

    <div class="form-card">
        <?php require __DIR__ . '/_form_fields.php'; ?>

        <?php if (!$hardLocked): ?>
            <div class="form-actions">
                <a href="/admin/exams" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary"><?= $publishedLocked ? 'Simpan Perpanjangan' : 'Simpan Perubahan' ?></button>
            </div>
        <?php endif; ?>
    </div>
</form>

<?php if ($isPublished): ?>
    <?php
    $susulanResult = $susulan_result ?? null;
    $participants = $participants ?? [];
    $resetModeLabels = [
        'lanjut' => 'Lanjutkan jawaban terakhir (siswa yang terhenti)',
        'ulang' => 'Ulang dari nol — hapus jawaban, nilai, dan rekaman kamera',
    ];
    $statusLabels = [
        'in_progress' => ['Sedang mengerjakan', 'badge'],
        'submitted' => ['Selesai', 'badge badge-success'],
        'expired' => ['Waktu habis', 'badge'],
        'cancelled' => ['Dibatalkan', 'badge'],
    ];
    ?>
    <div class="form-card" style="margin-top:18px;">
        <div class="section-head">
            <h2>Buka Susulan</h2>
            <p>Satu aksi untuk memperpanjang jendela ujian, menerbitkan token, dan membuka kembali sesi siswa. Berguna saat ujian sudah lewat hari atau terjadi kendala teknis.</p>
        </div>

        <?php if (is_array($susulanResult)): ?>
            <div class="hint-strip mb-2" style="border-left:3px solid var(--brand-700);">
                <span>
                    <strong>Susulan aktif sampai <?= htmlspecialchars(\App\Core\LocalTime::format((string)($susulanResult['closes_at'] ?? '')), ENT_QUOTES, 'UTF-8') ?>.</strong>
                    <?php if (!empty($susulanResult['token'])): ?>
                        Token baru: <code style="font-size:15px; font-weight:700; letter-spacing:1px;"><?= htmlspecialchars((string)$susulanResult['token'], ENT_QUOTES, 'UTF-8') ?></code> — catat sekarang, kode ini hanya ditampilkan sekali di sini (masih bisa dilihat di menu Token).
                    <?php endif; ?>
                    <?php if ((int)($susulanResult['resumed'] ?? 0) > 0): ?>
                        <?= (int)$susulanResult['resumed'] ?> sesi dilanjutkan dari jawaban terakhir.
                    <?php endif; ?>
                    <?php if ((int)($susulanResult['restarted'] ?? 0) > 0): ?>
                        <?= (int)$susulanResult['restarted'] ?> sesi diulang dari nol.
                    <?php endif; ?>
                    <?php if (!empty($susulanResult['skipped'])): ?>
                        Dilewati:
                        <?php
                        $skipParts = [];
                        foreach ((array)$susulanResult['skipped'] as $skipLabel => $skipCount) {
                            $skipParts[] = (int)$skipCount . ' ' . $skipLabel;
                        }
                        echo htmlspecialchars(implode(', ', $skipParts), ENT_QUOTES, 'UTF-8');
                        ?>.
                    <?php endif; ?>
                </span>
            </div>
        <?php endif; ?>

        <?php if ($participants === []): ?>
            <div class="hint-strip">
                <span>Belum ada siswa aktif pada kelas peserta ujian ini. Tetapkan kelas peserta terlebih dahulu.</span>
            </div>
        <?php else: ?>
            <form method="post" action="/admin/exams/<?= (int)$exam['id'] ?>/susulan" id="susulanForm">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

                <div class="grid-2">
                    <div class="field">
                        <label class="field-label" for="susulan_until">Buka sampai <span style="color:var(--danger)">*</span></label>
                        <input type="datetime-local" id="susulan_until" name="susulan_until" class="form-control"
                               value="<?= htmlspecialchars((string)$susulan_default_until, ENT_QUOTES, 'UTF-8') ?>" required>
                        <small class="cell-sub">Durasi ujian <?= (int)$exam['duration_minutes'] ?> menit. Agar siswa mendapat waktu penuh, pilih waktu minimal <?= (int)$exam['duration_minutes'] ?> menit dari sekarang.</small>
                    </div>
                    <div class="field">
                        <label class="field-label" for="reset_mode">Perlakuan sesi terpilih</label>
                        <select id="reset_mode" name="reset_mode" class="form-control">
                            <?php foreach ($resetModeLabels as $modeValue => $modeLabel): ?>
                                <option value="<?= htmlspecialchars($modeValue, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($modeLabel, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="cell-sub">Mode "ulang dari nol" menghapus jawaban dan nilai sesi terpilih; gunakan hanya bila nilai lama tidak dibutuhkan.</small>
                    </div>
                </div>

                <div class="grid-2" style="margin-top:14px;">
                    <div class="field">
                        <label class="field-label" for="token_usage_limit">Batas pemakaian token (opsional)</label>
                        <input type="number" id="token_usage_limit" name="token_usage_limit" class="form-control" min="1" max="100000" placeholder="Kosongkan = tanpa batas">
                        <label class="field-label" style="display:flex;align-items:center;gap:8px;margin-top:10px;font-weight:500;">
                            <input type="checkbox" name="issue_token" value="1" checked>
                            Terbitkan token baru (berlaku sampai waktu "Buka sampai")
                        </label>
                    </div>
                    <div class="field">
                        <label class="field-label">Catatan</label>
                        <small class="cell-sub">
                            Sesi yang sedang dikerjakan tidak akan diganggu. Siswa yang sudah submit hanya bisa diulang lewat mode "ulang dari nol".
                            Semua aksi tercatat di audit log.
                        </small>
                    </div>
                </div>

                <div class="table-card" style="margin-top:16px;">
                    <div class="table-responsive">
                        <table class="data-table table-compact">
                            <thead>
                                <tr>
                                    <th style="width:44px;"><input type="checkbox" id="susulanCheckAll" aria-label="Pilih semua siswa"></th>
                                    <th>Nama</th>
                                    <th>Kelas</th>
                                    <th>Status Sesi</th>
                                    <th>Mulai</th>
                                    <th>Selesai</th>
                                    <th>Nilai</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($participants as $participant): ?>
                                    <?php
                                    $sessionId = (int)($participant['session_id'] ?? 0);
                                    $sessionStatus = (string)($participant['session_status'] ?? '');
                                    $statusInfo = $statusLabels[$sessionStatus] ?? null;
                                    $defaultChecked = in_array($sessionStatus, ['submitted', 'expired', 'cancelled'], true);
                                    $score = $participant['score'];
                                    $maxScore = $participant['max_score'];
                                    $scoreLabel = ($score === null || $score === '')
                                        ? '-'
                                        : (string)round((float)$score, 2) . ($maxScore !== null && $maxScore !== '' ? ' / ' . (string)round((float)$maxScore, 2) : '');
                                    ?>
                                    <tr>
                                        <td>
                                            <?php if ($sessionId > 0): ?>
                                                <input type="checkbox" class="susulan-row-check" name="session_ids[]" value="<?= $sessionId ?>" <?= $defaultChecked ? 'checked' : '' ?> aria-label="Pilih <?= htmlspecialchars((string)$participant['full_name'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?php else: ?>
                                                <span class="cell-muted" title="Siswa belum punya sesi; cukup buka jendela dan bagikan token">&ndash;</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="cell-title"><?= htmlspecialchars((string)$participant['full_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                            <div class="cell-sub"><?= htmlspecialchars((string)($participant['student_number'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                                        </td>
                                        <td><?= htmlspecialchars((string)($participant['class_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <?php if ($statusInfo === null): ?>
                                                <span class="cell-muted">Belum mulai</span>
                                            <?php else: ?>
                                                <span class="badge <?= $statusInfo[1] ?>"><?= htmlspecialchars($statusInfo[0], ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars(\App\Core\LocalTime::format($participant['started_at'] ?? null, 'd M H:i'), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars(\App\Core\LocalTime::format($participant['submitted_at'] ?? null, 'd M H:i'), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($scoreLabel, ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="form-actions" style="margin-top:16px;">
                    <button type="submit" class="btn btn-primary">Buka Susulan</button>
                </div>
            </form>
            <script nonce="<?= \App\Core\Csp::nonce() ?>">
                (function () {
                    var all = document.getElementById('susulanCheckAll');
                    if (!all) return;
                    all.addEventListener('change', function () {
                        document.querySelectorAll('.susulan-row-check').forEach(function (box) {
                            box.checked = all.checked;
                        });
                    });
                })();
            </script>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php
$content = ob_get_clean();
$activeMenu = 'exams';
require dirname(__DIR__, 2) . '/layouts/admin.php';
