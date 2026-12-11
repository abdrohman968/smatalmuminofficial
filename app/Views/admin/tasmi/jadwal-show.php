<?php
ob_start();
/**
 * @var array $schedule
 * @var array $pagination
 * @var array $students
 * @var array $typeOptions
 * @var array $surahs
 * @var array $juzStarts
 * @var string $csrf
 * @var array $examSlots
 * @var array $evaluators
 * @var array $teachers
 * @var array $registrations
 * @var int $registrationTotal
 * @var array{q:string, attendance:string, graded:string} $participantFilters
 * @var string $viewerRole
 * @var array{total:int, data:array<int, array<string, mixed>>} $unregistered
 * @var string $unregisteredSearch
 * @var bool $unregisteredRestricted
 */
$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$typeLabels = ['setoran' => 'Setoran', 'murojaah' => "Muroja'ah", 'ujian' => 'Ujian'];
$statusLabels = [
    'draft' => ['Draf', 'background:#f1f5f9;color:#475569;border-color:#e2e8f0;'],
    'published' => ['Terbit', 'background:#ecfdf5;color:#047857;border-color:#c7f0dc;'],
    'done' => ['Selesai', 'background:#eff6ff;color:#1d4ed8;border-color:#dbeafe;'],
    'cancelled' => ['Dibatalkan', 'background:#fef2f2;color:#b91c1c;border-color:#fbd5d5;'],
];
$recordStatus = [
    'pending' => ['Menunggu', 'background:#fffbeb;color:#b45309;border-color:#fdecc0;'],
    'verified' => ['Terverifikasi', 'background:#ecfdf5;color:#047857;border-color:#c7f0dc;'],
    'rejected' => ['Ditolak', 'background:#fef2f2;color:#b91c1c;border-color:#fbd5d5;'],
];
[$scheduleStatusLabel, $scheduleStatusStyle] = $statusLabels[(string)$schedule['status']] ?? [(string)$schedule['status'], ''];
$isExam = (string)$schedule['type'] === 'ujian';
$attendanceMeta = [
    'pending' => ['Belum ditandai', 'background:#f1f5f9;color:#475569;border-color:#e2e8f0;'],
    'present' => ['Hadir', 'background:#ecfdf5;color:#047857;border-color:#c7f0dc;'],
    'absent' => ['Tidak hadir', 'background:#fef2f2;color:#b91c1c;border-color:#fbd5d5;'],
    'cancelled' => ['Batal', 'background:#fffbeb;color:#b45309;border-color:#fdecc0;'],
];
$verifiedCount = 0;
$pendingCount = 0;
foreach ($pagination['data'] as $row) {
    if ((string)$row['status'] === 'verified') {
        $verifiedCount++;
    } elseif ((string)$row['status'] === 'pending') {
        $pendingCount++;
    }
}
?>
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
            </span>
            <?= $e($schedule['title']) ?>
        </h1>
        <p>
            <?= $e(date('l, d F Y H:i', strtotime((string)$schedule['scheduled_at']))) ?> WIB
            &middot; <?= $e($schedule['location'] ?: 'Lokasi belum diisi') ?>
        </p>
    </div>
    <div class="page-actions">
        <a href="/admin/tasmi/jadwal" class="btn btn-secondary">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            Kembali
        </a>
        <?php if (!$isExam): ?>
        <button type="button" class="btn btn-primary" data-modal-open="modalCreateTasmi">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
            Catat Hasil
        </button>
        <?php endif; ?>
    </div>
</div>

<div class="stats-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-bottom:18px;">
    <?php if ($isExam): ?>
    <div class="stat-card">
        <span class="stat-icon tone-green">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="m5 13 4 4L19 7"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Pendaftar ujian</span>
            <span class="stat-value"><?= (int)$registrationTotal ?></span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-amber">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Hari pelaksanaan</span>
            <span class="stat-value"><?= count($examSlots) ?></span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-blue">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Belum mendaftar</span>
            <span class="stat-value"><?= (int)$unregistered['total'] ?></span>
        </span>
    </div>
    <?php else: ?>
    <div class="stat-card">
        <span class="stat-icon tone-green">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="m5 13 4 4L19 7"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Terverifikasi</span>
            <span class="stat-value"><?= $verifiedCount ?></span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-amber">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4l3 2"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Menunggu</span>
            <span class="stat-value"><?= $pendingCount ?></span>
        </span>
    </div>
    <?php endif; ?>
    <div class="stat-card">
        <span class="stat-icon tone-blue">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Kelas</span>
            <span class="stat-value" style="font-size:17px;"><?= $e($schedule['class_name'] ?? 'Semua kelas') ?></span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-violet">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m16 11 2 2 4-4"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Guru Penilai</span>
            <span class="stat-value" style="font-size:17px;">
                <?= count($evaluators) > 0 ? count($evaluators) . ' guru' : $e($schedule['examiner_name'] ?? 'Belum ditentukan') ?>
            </span>
        </span>
    </div>
</div>

<div class="info-note" style="margin-bottom:18px;">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
    <div>
        Status jadwal: <span class="badge" style="<?= $e($scheduleStatusStyle) ?>"><?= $e($scheduleStatusLabel) ?></span>
        &middot; <?= (int)$schedule['is_public'] === 1 ? 'Tampil di halaman publik.' : 'Tidak tampil di halaman publik.' ?>
        <?php if (!empty($schedule['notes'])): ?>
            <span style="display:block;margin-top:6px;"><?= $e($schedule['notes']) ?></span>
        <?php endif; ?>
    </div>
</div>

<?php if ($isExam): ?>
<div class="table-card" style="padding:16px;margin-bottom:18px;">
    <h3 style="margin:0 0 4px;font-size:15px;font-weight:800;color:#0f172a;">Hari Pelaksanaan &amp; Kuota</h3>
    <p class="cell-muted" style="margin:0 0 12px;font-size:12.5px;">Siswa memilih salah satu hari di bawah ini. Isi kuota 0 untuk tanpa batas.</p>
    <?php if (empty($examSlots)): ?>
        <div class="info-note" style="margin-bottom:12px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
            <div>
                Belum ada hari pelaksanaan khusus. Selama kosong, siswa memakai
                <strong>tanggal jadwal (<?= $e(date('d/m/Y H:i', strtotime((string)$schedule['scheduled_at']))) ?> WIB)</strong>
                sebagai hari ujian dengan kuota bebas. Tambah hari di bawah untuk mengatur beberapa hari beserta kuota per hari.
            </div>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>HARI &amp; WAKTU</th>
                        <th>LOKASI</th>
                        <th style="text-align:center;">KUOTA</th>
                        <th style="text-align:center;">TERISI</th>
                        <th style="text-align:center;">SISA</th>
                        <th style="text-align:center;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($examSlots as $slot): ?>
                        <?php
                        $quota = (int)$slot['quota'];
                        $filled = (int)$slot['registered'];
                        $total = (int)($slot['total_registrations'] ?? $filled);
                        $remaining = $quota > 0 ? max(0, $quota - $filled) : null;
                        $slotTs = strtotime((string)$slot['scheduled_at']);
                        ?>
                        <tr>
                            <td>
                                <span class="cell-title"><?= $slotTs !== false ? $e(date('d/m/Y', $slotTs)) : '-' ?></span>
                                <span class="cell-muted" style="display:block;font-size:12px;"><?= $slotTs !== false ? $e(date('H:i', $slotTs)) : '-' ?> WIB</span>
                            </td>
                            <td class="cell-muted"><?= $e($slot['location'] ?? '-') ?></td>
                            <td style="text-align:center;"><?= $quota > 0 ? $quota : '∞' ?></td>
                            <td style="text-align:center;"><?= $filled ?></td>
                            <td style="text-align:center;"><?= $remaining === null ? '∞' : $remaining ?></td>
                            <td style="text-align:center;">
                                <?php if ($total > 0): ?>
                                    <form method="post" action="/admin/tasmi/slot/<?= (int)$slot['id'] ?>/delete" data-confirm="<?= $total ?> pendaftaran pada hari ini akan dihapus permanen dan siswa terdampak akan diberi tahu. Lanjutkan?" data-confirm-title="Hapus Hari Ujian?" data-confirm-ok="Ya, Hapus" data-confirm-danger="true" style="margin:0;">
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                        <input type="hidden" name="force" value="1">
                                        <button type="submit" class="btn btn-sm btn-soft-danger">Hapus (<?= $total ?> peserta)</button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" action="/admin/tasmi/slot/<?= (int)$slot['id'] ?>/delete" data-confirm="Hapus hari ini?" data-confirm-title="Hapus Hari Ujian?" data-confirm-ok="Hapus" style="margin:0;">
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                        <button type="submit" class="btn btn-sm btn-soft-danger">Hapus</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <form method="post" action="/admin/tasmi/jadwal/<?= (int)$schedule['id'] ?>/slot" style="margin-top:14px;">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <div class="filter-grid" style="grid-template-columns:1.4fr 1fr 1.4fr auto;align-items:end;gap:10px;">
            <div class="form-group" style="margin:0;">
                <label class="form-label" for="slotDate">Hari &amp; waktu</label>
                <input id="slotDate" type="datetime-local" name="scheduled_at" class="form-control" required>
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label" for="slotQuota">Kuota (0 = bebas)</label>
                <input id="slotQuota" type="number" name="quota" class="form-control" min="0" value="0">
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label" for="slotLocation">Lokasi (opsional)</label>
                <input id="slotLocation" type="text" name="location" class="form-control" maxlength="160">
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-primary">Tambah Hari</button>
            </div>
        </div>
    </form>
</div>

<div class="table-card" style="padding:16px;margin-bottom:18px;">
    <h3 style="margin:0 0 4px;font-size:15px;font-weight:800;color:#0f172a;">Guru Penilai &amp; Kuota Peserta</h3>
    <p class="cell-muted" style="margin:0 0 12px;font-size:12.5px;">
        Satu jadwal boleh memuat beberapa guru penilai (mis. per gelombang). Siswa memilih salah satu guru penilai
        saat mendaftar; kuota 0 berarti tanpa batas.
    </p>
    <?php if (empty($evaluators)): ?>
        <div class="info-note" style="margin-bottom:12px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
            <div>
                Belum ada guru penilai. Siswa masih dapat mendaftar, tetapi belum ada pilihan guru penilai
                maupun batas kuota per guru. Tambahkan di bawah ini.
            </div>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>GURU PENILAI</th>
                        <th style="text-align:center;width:130px;">KUOTA</th>
                        <th style="text-align:center;width:90px;">TERISI</th>
                        <th style="text-align:center;width:90px;">SISA</th>
                        <th style="text-align:center;width:110px;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($evaluators as $ev): ?>
                        <?php
                        $evQuota = (int)$ev['quota'];
                        $evFilled = (int)$ev['registered'];
                        $evTotal = (int)($ev['total_registrations'] ?? $evFilled);
                        $evRemaining = $evQuota > 0 ? max(0, $evQuota - $evFilled) : null;
                        ?>
                        <tr>
                            <td>
                                <span class="cell-title"><?= $e($ev['teacher_name']) ?></span>
                                <?php if ($evQuota > 0 && $evFilled >= $evQuota): ?>
                                    <span class="badge" style="background:#fef2f2;color:#b91c1c;border-color:#fbd5d5;margin-left:6px;">Penuh</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center;">
                                <form method="post" action="/admin/tasmi/evaluator/<?= (int)$ev['id'] ?>" style="display:flex;gap:6px;justify-content:center;margin:0;">
                                    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                    <input type="number" name="quota" class="form-control" min="0" value="<?= $evQuota ?>" style="width:82px;padding:6px 8px;font-size:12.5px;" aria-label="Kuota <?= $e($ev['teacher_name']) ?>">
                                    <button type="submit" class="btn btn-sm btn-secondary">Simpan</button>
                                </form>
                            </td>
                            <td style="text-align:center;"><?= $evFilled ?></td>
                            <td style="text-align:center;"><?= $evRemaining === null ? '∞' : $evRemaining ?></td>
                            <td style="text-align:center;">
                                <?php if ($evTotal > 0): ?>
                                    <form method="post" action="/admin/tasmi/evaluator/<?= (int)$ev['id'] ?>/delete" data-confirm="<?= $evTotal ?> pendaftaran pada guru penilai ini akan dihapus permanen dan siswa terdampak akan diberi tahu. Lanjutkan?" data-confirm-title="Hapus Guru Penilai?" data-confirm-ok="Ya, Hapus" data-confirm-danger="true" style="margin:0;">
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                        <input type="hidden" name="force" value="1">
                                        <button type="submit" class="btn btn-sm btn-soft-danger">Hapus (<?= $evTotal ?>)</button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" action="/admin/tasmi/evaluator/<?= (int)$ev['id'] ?>/delete" data-confirm="Hapus guru penilai ini?" data-confirm-title="Hapus Guru Penilai?" data-confirm-ok="Hapus" style="margin:0;">
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                        <button type="submit" class="btn btn-sm btn-soft-danger">Hapus</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <form method="post" action="/admin/tasmi/jadwal/<?= (int)$schedule['id'] ?>/evaluator" style="margin-top:14px;">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <div class="filter-grid" style="grid-template-columns:2fr 1fr auto;align-items:end;gap:10px;">
            <div class="form-group" style="margin:0;">
                <label class="form-label" for="evaluatorTeacher">Guru penilai</label>
                <select id="evaluatorTeacher" name="teacher_id" class="form-control" required>
                    <option value="">Pilih guru penilai</option>
                    <?php foreach ($teachers as $teacher): ?>
                        <option value="<?= (int)$teacher['id'] ?>"><?= $e($teacher['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label" for="evaluatorQuota">Kuota (0 = bebas)</label>
                <input id="evaluatorQuota" type="number" name="quota" class="form-control" min="0" value="0">
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-primary">Tambah Guru</button>
            </div>
        </div>
    </form>
</div>

<div class="table-card" style="padding:16px;margin-bottom:18px;">
    <h3 style="margin:0 0 4px;font-size:15px;font-weight:800;color:#0f172a;">Pendaftar &amp; Hasil Ujian</h3>
    <p class="cell-muted" style="margin:0 0 12px;font-size:12.5px;">Nilai angka, nilai sikap, dan catatan diisi guru/murrobi setelah ujian tasmi'.</p>
    <?php
    $participantFiltered = $participantFilters['q'] !== ''
        || $participantFilters['attendance'] !== ''
        || $participantFilters['graded'] !== '';
    $participantResetUrl = '/admin/tasmi/jadwal/' . (int)$schedule['id']
        . ($unregisteredSearch !== '' ? '?q=' . urlencode($unregisteredSearch) : '');
    ?>
    <!-- pendaftar:start -->
    <form method="get" action="/admin/tasmi/jadwal/<?= (int)$schedule['id'] ?>" style="display:flex;flex-wrap:wrap;gap:8px;align-items:flex-end;margin:0 0 14px;">
        <?php if ($unregisteredSearch !== ''): ?>
            <input type="hidden" name="q" value="<?= $e($unregisteredSearch) ?>">
        <?php endif; ?>
        <div class="form-group" style="margin:0;min-width:200px;flex:1 1 220px;">
            <label class="form-label" for="participantQ">Cari peserta</label>
            <input id="participantQ" type="search" name="f_q" value="<?= $e($participantFilters['q']) ?>" class="form-control" placeholder="Nama / NISN / no. induk" maxlength="100">
        </div>
        <div class="form-group" style="margin:0;">
            <label class="form-label" for="participantAttendance">Kehadiran</label>
            <select id="participantAttendance" name="f_attendance" class="form-control" style="min-width:150px;">
                <option value="">Semua</option>
                <?php foreach ($attendanceMeta as $value => $meta): ?>
                    <option value="<?= $e($value) ?>" <?= $participantFilters['attendance'] === $value ? 'selected' : '' ?>><?= $e($meta[0]) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin:0;">
            <label class="form-label" for="participantGraded">Status nilai</label>
            <select id="participantGraded" name="f_graded" class="form-control" style="min-width:140px;">
                <option value="">Semua</option>
                <option value="1" <?= $participantFilters['graded'] === '1' ? 'selected' : '' ?>>Sudah dinilai</option>
                <option value="0" <?= $participantFilters['graded'] === '0' ? 'selected' : '' ?>>Belum dinilai</option>
            </select>
        </div>
        <button type="submit" class="btn btn-secondary btn-sm">Terapkan</button>
        <a class="btn btn-secondary btn-sm" href="<?= $e($participantResetUrl) ?>">Reset</a>
    </form>
    <?php if ($registrationTotal === 0): ?>
        <div class="cell-muted" style="font-size:13px;">Belum ada siswa yang mendaftar ujian ini.</div>
    <?php elseif (empty($registrations)): ?>
        <div class="cell-muted" style="font-size:13px;">Tidak ada peserta yang cocok dengan filter. <a href="<?= $e($participantResetUrl) ?>">Reset filter</a>.</div>
    <?php else: ?>
        <?php if ($participantFiltered): ?>
            <p class="cell-muted" style="margin:0 0 10px;font-size:12.5px;">Menampilkan <?= count($registrations) ?> dari <?= (int)$registrationTotal ?> peserta.</p>
        <?php endif; ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:48px;">NO</th>
                        <th style="width:140px;">HARI UJIAN</th>
                        <th>SISWA</th>
                        <th style="width:60px;text-align:center;">JUZ</th>
                        <th style="width:150px;">GURU PENILAI</th>
                        <th style="width:140px;text-align:center;">KEHADIRAN</th>
                        <th style="width:80px;text-align:center;">NILAI</th>
                        <th style="width:80px;text-align:center;">SIKAP</th>
                        <th>CATATAN</th>
                        <th style="width:110px;text-align:center;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($registrations as $idx => $reg): ?>
                        <?php
                        $graded = (string)$reg['status'] === 'graded';
                        $regTs = strtotime((string)$reg['slot_at']);
                        $regJson = htmlspecialchars(json_encode([
                            'id' => (int)$reg['id'],
                            'student' => (string)$reg['student_name'],
                            'juz' => (int)$reg['juz'],
                            'slot' => $regTs !== false ? date('d/m/Y H:i', $regTs) : '-',
                            'score' => $reg['score'] !== null ? (float)$reg['score'] : '',
                            'attitude_score' => $reg['attitude_score'] !== null ? (float)$reg['attitude_score'] : '',
                            'rubric' => [
                                'fluency' => $reg['rubric_fluency'] !== null ? (float)$reg['rubric_fluency'] : '',
                                'tajwid' => $reg['rubric_tajwid'] !== null ? (float)$reg['rubric_tajwid'] : '',
                                'makhraj' => $reg['rubric_makhraj'] !== null ? (float)$reg['rubric_makhraj'] : '',
                                'adab' => $reg['rubric_adab'] !== null ? (float)$reg['rubric_adab'] : '',
                            ],
                            'notes' => (string)($reg['notes'] ?? ''),
                            'graded' => $graded,
                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                        $canEditGrade = !$graded || $viewerRole === 'admin';
                        $gradedAtTs = !empty($reg['graded_at']) ? strtotime((string)$reg['graded_at']) : false;
                        ?>
                        <tr data-registration-id="<?= (int)$reg['id'] ?>">
                            <td><span class="row-index"><?= $idx + 1 ?></span></td>
                            <td class="cell-muted"><?= $regTs !== false ? $e(date('d/m/Y H:i', $regTs)) : '-' ?></td>
                            <td>
                                <span class="cell-title"><?= $e($reg['student_name']) ?></span>
                                <span class="cell-muted" style="display:block;font-size:12px;"><?= $e($reg['class_name'] ?? '-') ?> &middot; <?= $e($reg['student_number']) ?></span>
                            </td>
                            <td style="text-align:center;"><span class="badge badge-neutral"><?= (int)$reg['juz'] ?></span></td>
                            <td class="cell-muted"><?= $e($reg['evaluator_name'] ?? '—') ?></td>
                            <td style="text-align:center;">
                                <?php $att = (string)($reg['attendance'] ?? 'pending'); ?>
                                <form method="post" action="/admin/tasmi/registrasi/<?= (int)$reg['id'] ?>/kehadiran" style="display:flex;justify-content:center;margin:0;">
                                    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                    <select name="attendance" class="form-control" style="width:auto;min-width:120px;font-size:12.5px;padding:6px 8px;" onchange="this.form.submit()" aria-label="Kehadiran <?= $e($reg['student_name']) ?>">
                                        <?php foreach ($attendanceMeta as $value => $meta): ?>
                                            <option value="<?= $value ?>" <?= $att === $value ? 'selected' : '' ?>><?= $e($meta[0]) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                            </td>
                            <td style="text-align:center;">
                                <?php if ($reg['score'] !== null): ?>
                                    <strong><?= $e(number_format((float)$reg['score'], 0)) ?></strong>
                                    <span class="cell-muted" style="display:block;font-size:11.5px;"><?= $e($reg['predicate'] ?? '-') ?></span>
                                    <?php $regRubric = []; foreach (\App\Support\TasmiRubric::columns() as $rKey => $rCol) { $regRubric[$rKey] = $reg[$rCol] !== null ? (float)$reg[$rCol] : null; } ?>
                                    <?php if (\App\Support\TasmiRubric::complete($regRubric)): ?>
                                        <span class="cell-muted" style="display:block;font-size:11px;" title="Kelancaran · Tajwid · Makhraj · Adab"><?= $e(\App\Support\TasmiRubric::summary($regRubric)) ?></span>
                                    <?php endif; ?>
                                    <?php if ($graded && !empty($reg['grader_name'])): ?>
                                        <span class="cell-muted" style="display:block;font-size:11px;">oleh <?= $e($reg['grader_name']) ?><?= $gradedAtTs !== false ? ' · ' . $e(date('d/m/Y', $gradedAtTs)) : '' ?></span>
                                    <?php endif; ?>
                                <?php else: ?><span class="cell-muted">-</span><?php endif; ?>
                            </td>
                            <td style="text-align:center;"><?= $reg['attitude_score'] !== null ? $e(number_format((float)$reg['attitude_score'], 0)) : '-' ?></td>
                            <td class="cell-muted" style="max-width:240px;"><?= $reg['notes'] !== null ? $e(mb_strimwidth((string)$reg['notes'], 0, 90, '…')) : '-' ?></td>
                            <td style="text-align:center;">
                                <?php if (!$canEditGrade): ?>
                                    <span class="cell-muted" style="font-size:11.5px;">Hanya admin dapat mengubah</span>
                                <?php else: ?>
                                    <button type="button" class="btn btn-sm <?= $graded ? 'btn-secondary' : 'btn-primary' ?>" data-record="<?= $regJson ?>" data-action="prepareGrade" data-modal-open="modalGradeTasmi">
                                        <?= $graded ? 'Ubah Nilai' : 'Beri Nilai' ?>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <!-- pendaftar:end -->
</div>
<?php endif; ?>

<!-- belum-mendaftar:start -->
<?php if ($isExam): ?>
<div class="table-card" style="padding:16px;margin-bottom:18px;" id="belum-mendaftar">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:12px;">
        <div>
            <h3 style="margin:0 0 4px;font-size:15px;font-weight:800;color:#0f172a;">Siswa Belum Mendaftar</h3>
            <p class="cell-muted" style="margin:0;font-size:12.5px;">Siswa aktif pada lingkup jadwal ini yang belum mendaftar ujian tasmi'.</p>
        </div>
        <form method="get" action="/admin/tasmi/jadwal/<?= (int)$schedule['id'] ?>" style="display:flex;gap:8px;align-items:center;margin:0;">
            <?php if ($participantFilters['q'] !== ''): ?>
                <input type="hidden" name="f_q" value="<?= $e($participantFilters['q']) ?>">
            <?php endif; ?>
            <?php if ($participantFilters['attendance'] !== ''): ?>
                <input type="hidden" name="f_attendance" value="<?= $e($participantFilters['attendance']) ?>">
            <?php endif; ?>
            <?php if ($participantFilters['graded'] !== ''): ?>
                <input type="hidden" name="f_graded" value="<?= $e($participantFilters['graded']) ?>">
            <?php endif; ?>
            <input type="text" name="q" value="<?= $e($unregisteredSearch) ?>" class="form-control" placeholder="Cari nama / NISN" style="min-width:200px;" aria-label="Cari siswa belum mendaftar">
            <button type="submit" class="btn btn-secondary btn-sm">Cari</button>
            <?php if ($unregisteredSearch !== ''): ?>
                <a class="btn btn-sm btn-secondary" href="<?= $e($participantResetUrl) ?>">Reset</a>
            <?php endif; ?>
        </form>
    </div>
    <?php if ($unregisteredRestricted): ?>
        <div class="cell-muted" style="font-size:13px;">Jadwal ini berada di luar kelas yang Anda ampu, sehingga daftar siswa disembunyikan.</div>
    <?php elseif ($unregistered['total'] === 0): ?>
        <div class="cell-muted" style="font-size:13px;"><?= $unregisteredSearch !== '' ? 'Tidak ada siswa yang cocok dengan pencarian.' : 'Semua siswa pada lingkup ini sudah mendaftar.' ?></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:48px;">NO</th>
                        <th>SISWA</th>
                        <th style="width:180px;">KELAS</th>
                        <th style="width:180px;">NISN / NO. INDUK</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($unregistered['data'] as $idx => $candidate): ?>
                        <tr data-student-id="<?= (int)$candidate['id'] ?>">
                            <td><span class="row-index"><?= $idx + 1 ?></span></td>
                            <td><span class="cell-title"><?= $e($candidate['full_name']) ?></span></td>
                            <td class="cell-muted"><?= $e($candidate['class_name'] ?? '-') ?></td>
                            <td class="cell-muted"><?= $e((string)($candidate['nisn'] ?? '') !== '' ? $candidate['nisn'] : $candidate['student_number']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ((int)$unregistered['total'] > count($unregistered['data'])): ?>
            <p class="cell-muted" style="margin:10px 0 0;font-size:12px;">Menampilkan <?= count($unregistered['data']) ?> dari <?= (int)$unregistered['total'] ?> siswa. Persempit dengan pencarian.</p>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php endif; ?>
<!-- belum-mendaftar:end -->

<?php if (!$isExam): ?>
<div class="table-card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:48px;">NO</th>
                    <th style="width:110px;">TANGGAL</th>
                    <th>SISWA</th>
                    <th>SURAH / AYAT</th>
                    <th style="width:62px;text-align:center;">JUZ</th>
                    <th style="width:96px;">JENIS</th>
                    <th style="width:100px;text-align:center;">NILAI</th>
                    <th style="width:116px;">STATUS</th>
                    <th style="width:70px;text-align:center;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pagination['data'])): ?>
                    <tr>
                        <td colspan="9">
                            <div class="empty-state">
                                <span class="empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 4h6a4 4 0 0 1 4 4v12a3 3 0 0 0-3-3H2z"/><path d="M22 4h-6a4 4 0 0 0-4 4v12a3 3 0 0 1 3-3h7z"/></svg>
                                </span>
                                <h3>Belum Ada Hasil</h3>
                                <p>Catat hasil tasmi' untuk siswa yang mengikuti jadwal ini.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pagination['data'] as $idx => $row): ?>
                        <?php
                        [$label, $style] = $recordStatus[(string)$row['status']] ?? [(string)$row['status'], ''];
                        $recordJson = htmlspecialchars(json_encode([
                            'id' => (int)$row['id'],
                            'student' => (string)$row['student_name'],
                            'class' => (string)($row['class_name'] ?? '-'),
                            'surah' => (string)$row['surah_name'],
                            'ayah_start' => (int)$row['ayah_start'],
                            'ayah_end' => (int)$row['ayah_end'],
                            'juz' => (int)$row['juz'],
                            'score' => $row['score'] !== null ? (float)$row['score'] : '',
                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                        ?>
                        <tr>
                            <td><span class="row-index"><?= $idx + 1 ?></span></td>
                            <td class="cell-muted"><?= $e(date('d/m/Y', strtotime((string)$row['submitted_at']))) ?></td>
                            <td>
                                <span class="cell-title"><?= $e($row['student_name']) ?></span>
                                <span class="cell-muted" style="display:block;font-size:12px;"><?= $e($row['class_name'] ?? '-') ?></span>
                            </td>
                            <td><strong><?= $e($row['surah_name']) ?></strong> <span class="cell-muted">: <?= (int)$row['ayah_start'] ?>–<?= (int)$row['ayah_end'] ?></span></td>
                            <td style="text-align:center;"><span class="badge badge-neutral"><?= (int)$row['juz'] ?></span></td>
                            <td class="cell-muted"><?= $e($typeLabels[$row['type']] ?? $row['type']) ?></td>
                            <td style="text-align:center;">
                                <?php if ($row['score'] !== null): ?>
                                    <strong><?= $e(number_format((float)$row['score'], 0)) ?></strong>
                                    <span class="cell-muted" style="display:block;font-size:11.5px;"><?= $e($row['predicate'] ?? '-') ?></span>
                                <?php else: ?>
                                    <span class="cell-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge" style="<?= $e($style) ?>"><?= $e($label) ?></span></td>
                            <td style="text-align:center;">
                                <?php if ((string)$row['status'] === 'pending'): ?>
                                    <button type="button" class="btn btn-sm btn-secondary" data-record="<?= $recordJson ?>" data-action="prepareVerify" data-modal-open="modalVerifyTasmi">Verifikasi</button>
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
<?php endif; ?>

<!-- Modal Catat Hasil -->
<div id="modalCreateTasmi" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Catat Hasil Tasmi</h3>
            <button type="button" class="modal-close" data-modal-close="modalCreateTasmi" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="/admin/tasmi">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <input type="hidden" name="schedule_id" value="<?= (int)$schedule['id'] ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="tasmiStudent">Siswa</label>
                    <select id="tasmiStudent" name="student_id" class="form-control" required>
                        <option value="">Pilih siswa...</option>
                        <?php foreach ($students as $studentOption): ?>
                            <option value="<?= (int)$studentOption['id'] ?>">
                                <?= $e($studentOption['full_name']) ?> — <?= $e($studentOption['class_name'] ?? 'tanpa kelas') ?> (<?= $e($studentOption['student_number']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-grid" style="grid-template-columns:repeat(2,minmax(160px,1fr));">
                    <div class="form-group">
                        <label class="form-label" for="tasmiType">Jenis</label>
                        <select id="tasmiType" name="type" class="form-control">
                            <?php foreach ($typeOptions as $type): ?>
                                <option value="<?= $e($type) ?>" <?= $type === 'ujian' ? 'selected' : '' ?>><?= $e($typeLabels[$type] ?? $type) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="tasmiDate">Tanggal Setoran</label>
                        <input id="tasmiDate" type="date" name="submitted_at" class="form-control" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <div class="filter-grid" style="grid-template-columns:2fr 1fr 1fr;">
                    <div class="form-group">
                        <label class="form-label" for="tasmiSurah">Surah</label>
                        <select id="tasmiSurah" name="surah_number" class="form-control" required>
                            <option value="">Pilih surah...</option>
                            <?php foreach ($surahs as $surah): ?>
                                <option value="<?= (int)$surah['number'] ?>" data-ayah="<?= (int)$surah['ayah_count'] ?>">
                                    <?= (int)$surah['number'] ?>. <?= $e($surah['name']) ?> (<?= (int)$surah['ayah_count'] ?> ayat)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="tasmiAyahStart">Ayat Awal</label>
                        <input id="tasmiAyahStart" type="number" name="ayah_start" class="form-control" min="1" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="tasmiAyahEnd">Ayat Akhir</label>
                        <input id="tasmiAyahEnd" type="number" name="ayah_end" class="form-control" min="1" required>
                    </div>
                </div>
                <div class="filter-grid" style="grid-template-columns:repeat(2,minmax(160px,1fr));">
                    <div class="form-group">
                        <label class="form-label" for="tasmiScore">Nilai (0–100)</label>
                        <input id="tasmiScore" type="number" name="score" class="form-control" min="0" max="100" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="tasmiNotes">Catatan Guru (opsional)</label>
                        <input id="tasmiNotes" type="text" name="notes" class="form-control" maxlength="2000">
                    </div>
                </div>
                <p class="field-help" style="margin-top:-4px;">Juz dihitung otomatis: <strong id="tasmiJuzPreview">-</strong></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close="modalCreateTasmi">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Hasil</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Verifikasi -->
<div id="modalVerifyTasmi" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Verifikasi Setoran</h3>
            <button type="button" class="modal-close" data-modal-close="modalVerifyTasmi" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" id="formVerifyTasmi" action="#">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <div class="modal-body">
                <div class="info-note" style="margin-bottom:16px;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                    <div id="verifyTasmiInfo">-</div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="verifyTasmiScore">Nilai (0–100)</label>
                    <input id="verifyTasmiScore" type="number" name="score" class="form-control" min="0" max="100" step="0.01" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="verifyTasmiNote">Catatan Verifikasi (opsional)</label>
                    <input id="verifyTasmiNote" type="text" name="verification_note" class="form-control" maxlength="255">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close="modalVerifyTasmi">Batal</button>
                <button type="submit" class="btn btn-primary">Verifikasi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Nilai Hasil Ujian -->
<div id="modalGradeTasmi" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Nilai Hasil Ujian Tasmi</h3>
            <button type="button" class="modal-close" data-modal-close="modalGradeTasmi" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" id="formGradeTasmi" action="#">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <div class="modal-body">
                <div class="info-note" style="margin-bottom:16px;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                    <div id="gradeTasmiInfo">-</div>
                    <p class="cell-muted" id="gradeTasmiRegradeNote" style="display:none;margin:8px 0 0;font-size:12px;">Mengubah hasil yang sudah final. Nilai lama dan baru tercatat di audit, dan siswa menerima notifikasi bila nilainya berubah.</p>
                </div>
                <div class="form-group">
                    <label class="form-label">Rubrik Penilaian (bobot tetap)</label>
                    <div class="filter-grid" style="grid-template-columns:repeat(4,minmax(110px,1fr));gap:10px;">
                        <?php foreach (\App\Support\TasmiRubric::ASPECTS as $rKey => $rAspect): ?>
                            <div class="form-group" style="margin:0;">
                                <label class="form-label" for="gradeTasmiRubric<?= ucfirst($rKey) ?>" style="font-weight:600;font-size:12px;">
                                    <?= $e($rAspect['label']) ?> <span class="cell-muted">(<?= (int)$rAspect['weight'] ?>%)</span>
                                </label>
                                <input id="gradeTasmiRubric<?= ucfirst($rKey) ?>" type="number" name="rubric_<?= $e($rKey) ?>" class="form-control" min="0" max="100" step="0.01" data-rubric-key="<?= $e($rKey) ?>">
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="cell-muted" style="margin:6px 0 0;font-size:12px;">Isi keempat aspek agar nilai akhir dihitung otomatis. Kosongkan semua bila ingin mengisi nilai angka manual.</p>
                </div>
                <div class="filter-grid" style="grid-template-columns:repeat(2,minmax(160px,1fr));">
                    <div class="form-group">
                        <label class="form-label" for="gradeTasmiScore">Nilai Angka (0–100)</label>
                        <input id="gradeTasmiScore" type="number" name="score" class="form-control" min="0" max="100" step="0.01">
                        <p class="cell-muted" id="gradeTasmiScoreHint" style="margin:4px 0 0;font-size:12px;">Wajib bila rubrik dikosongkan.</p>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="gradeTasmiAttitude">Nilai Sikap (0–100, opsional)</label>
                        <input id="gradeTasmiAttitude" type="number" name="attitude_score" class="form-control" min="0" max="100" step="0.01">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="gradeTasmiNotes">Catatan Guru/Murrobi (opsional)</label>
                    <textarea id="gradeTasmiNotes" name="notes" class="form-control" rows="3" maxlength="2000"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close="modalGradeTasmi">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Nilai</button>
            </div>
        </form>
    </div>
</div>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
(function () {
    var juzStarts = <?= json_encode($juzStarts, JSON_UNESCAPED_UNICODE) ?>;
    var surahSelect = document.getElementById('tasmiSurah');
    var ayahStart = document.getElementById('tasmiAyahStart');
    var ayahEnd = document.getElementById('tasmiAyahEnd');
    var juzPreview = document.getElementById('tasmiJuzPreview');

    function juzFor(surah, ayah) {
        var juz = 1;
        for (var n = 1; n <= 30; n++) {
            var start = juzStarts[String(n)];
            if (!start) continue;
            if (surah > start[0] || (surah === start[0] && ayah >= start[1])) {
                juz = n;
            } else {
                break;
            }
        }
        return juz;
    }

    function updateAyahState() {
        if (!surahSelect) return;
        var option = surahSelect.options[surahSelect.selectedIndex];
        var max = option ? parseInt(option.getAttribute('data-ayah') || '0', 10) : 0;
        if (max > 0) {
            ayahStart.max = String(max);
            ayahEnd.max = String(max);
        }
        var surah = parseInt(surahSelect.value || '0', 10);
        var start = parseInt(ayahStart.value || '0', 10);
        juzPreview.textContent = (surah > 0 && start > 0) ? 'Juz ' + juzFor(surah, start) : '-';
    }

    if (surahSelect) {
        surahSelect.addEventListener('change', function () {
            ayahStart.value = '';
            ayahEnd.value = '';
            updateAyahState();
        });
        ayahStart.addEventListener('input', updateAyahState);
        ayahEnd.addEventListener('input', updateAyahState);
    }

    var rubricWeights = <?= json_encode(array_map(static fn(array $a): int => (int)$a['weight'], \App\Support\TasmiRubric::ASPECTS), JSON_UNESCAPED_UNICODE) ?>;
    var rubricInputs = Array.prototype.slice.call(document.querySelectorAll('#formGradeTasmi [data-rubric-key]'));
    var gradeScoreInput = document.getElementById('gradeTasmiScore');
    var gradeScoreHint = document.getElementById('gradeTasmiScoreHint');

    function recomputeRubric() {
        if (!gradeScoreInput) return;
        var total = 0;
        var weight = 0;
        var filled = 0;
        rubricInputs.forEach(function (input) {
            var w = rubricWeights[input.getAttribute('data-rubric-key')] || 0;
            if (input.value !== '') {
                total += parseFloat(input.value || '0') * w;
                weight += w;
                filled++;
            }
        });
        if (filled === rubricInputs.length && rubricInputs.length > 0) {
            gradeScoreInput.value = String(Math.round((total / weight) * 100) / 100);
            gradeScoreInput.readOnly = true;
            if (gradeScoreHint) gradeScoreHint.textContent = 'Dihitung otomatis dari rubrik.';
        } else {
            gradeScoreInput.readOnly = false;
            if (gradeScoreHint) gradeScoreHint.textContent = filled > 0 ? 'Lengkapi 4 aspek rubrik atau kosongkan semuanya.' : 'Wajib bila rubrik dikosongkan.';
        }
    }

    rubricInputs.forEach(function (input) {
        input.addEventListener('input', recomputeRubric);
    });

    window.prepareGrade = function (btn) {
        var d = JSON.parse(btn.dataset.record);
        var form = document.getElementById('formGradeTasmi');
        if (!form) return;
        form.action = (window.__APP_BASE || '') + '/admin/tasmi/registrasi/' + d.id + '/nilai';
        document.getElementById('gradeTasmiInfo').textContent =
            d.student + ' — Juz ' + d.juz + ' (' + d.slot + ')' + (d.graded ? ' · sudah dinilai' : '');
        var regradeNote = document.getElementById('gradeTasmiRegradeNote');
        if (regradeNote) {
            regradeNote.style.display = d.graded ? 'block' : 'none';
        }
        var rubric = d.rubric || {};
        rubricInputs.forEach(function (input) {
            var key = input.getAttribute('data-rubric-key');
            input.value = rubric[key] !== undefined && rubric[key] !== '' ? rubric[key] : '';
        });
        gradeScoreInput.value = d.score !== '' ? d.score : '';
        recomputeRubric();
        document.getElementById('gradeTasmiAttitude').value = d.attitude_score !== '' ? d.attitude_score : '';
        document.getElementById('gradeTasmiNotes').value = d.notes || '';
    };

    window.prepareVerify = function (btn) {
        var data = JSON.parse(btn.dataset.record);
        var form = document.getElementById('formVerifyTasmi');
        form.action = (window.__APP_BASE || '') + '/admin/tasmi/' + data.id + '/verify';
        document.getElementById('verifyTasmiInfo').textContent =
            data.student + ' (' + data.class + ') — ' + data.surah + ' ayat ' + data.ayah_start + '–' + data.ayah_end + ' (Juz ' + data.juz + ')';
        document.getElementById('verifyTasmiScore').value = data.score !== '' ? data.score : '';
    };
})();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__, 2) . '/layouts/admin.php';
