<?php
ob_start();
/**
 * @var array $user
 * @var array $classes
 * @var array $students
 * @var string $mode
 * @var int $classId
 * @var int $studentId
 * @var string|null $studentName
 * @var array|null $matrix
 * @var array $summary
 * @var array $studentRows
 * @var array $subjectRows
 */
$matrix = $matrix ?? null;
$summary = $summary ?? [];
$studentRows = $studentRows ?? [];
$subjectRows = $subjectRows ?? [];
$studentName = $studentName ?? null;
$esc = static fn ($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$tabHref = static function (string $target) use ($classId, $studentId): string {
    $query = ['mode' => $target];
    if ($classId > 0) {
        $query['class_id'] = $classId;
    }
    if ($studentId > 0 && $target !== 'class') {
        $query['student_id'] = $studentId;
    }
    return '/admin/reports/leger?' . http_build_query($query);
};
$classHref = static function (int $targetClassId) use ($mode): string {
    return '/admin/reports/leger?' . http_build_query([
        'mode' => $mode,
        'class_id' => $targetClassId,
    ]);
};
$excelQuery = ['mode' => $mode, 'class_id' => $classId];
if ($studentId > 0 && $mode !== 'class') {
    $excelQuery['student_id'] = $studentId;
}
$canExport = $matrix !== null && $matrix['exams'] !== [] && ($mode === 'class' || $studentName !== null);
?>
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18M15 3v18"/></svg>
            </span>
            Leger Nilai
        </h1>
        <p>Matriks nilai seluruh siswa satu kelas untuk semua ujian. Nilai tiap ujian disetarakan ke skala 100 berdasarkan nilai maksimum sesi.</p>
    </div>
    <div class="page-actions">
        <?php if ($canExport): ?>
            <a href="/admin/reports/leger/excel?<?= $esc(http_build_query($excelQuery)) ?>" class="btn btn-secondary">
                <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>
                Excel
            </a>
        <?php endif; ?>
    </div>
</div>

<nav class="leger-tabs" role="tablist" aria-label="Jenis Leger Nilai">
    <a class="leger-tab <?= $mode === 'class' ? 'active' : '' ?>" role="tab" aria-selected="<?= $mode === 'class' ? 'true' : 'false' ?>" href="<?= $esc($tabHref('class')) ?>">Per Kelas</a>
    <a class="leger-tab <?= $mode === 'student' ? 'active' : '' ?>" role="tab" aria-selected="<?= $mode === 'student' ? 'true' : 'false' ?>" href="<?= $esc($tabHref('student')) ?>">Per Siswa</a>
    <a class="leger-tab <?= $mode === 'subjects' ? 'active' : '' ?>" role="tab" aria-selected="<?= $mode === 'subjects' ? 'true' : 'false' ?>" href="<?= $esc($tabHref('subjects')) ?>">Semua Mapel</a>
</nav>

<?php if ($classes !== []): ?>
    <nav class="leger-class-tabs" aria-label="Pilih kelas">
        <?php foreach ($classes as $c): ?>
            <a class="leger-class-tab <?= $classId === (int)$c['id'] ? 'active' : '' ?>" href="<?= $esc($classHref((int)$c['id'])) ?>"><?= $esc($c['name']) ?></a>
        <?php endforeach; ?>
    </nav>
<?php endif; ?>

<?php if ($mode !== 'class'): ?>
    <form method="get" action="/admin/reports/leger" class="leger-filter" data-auto-filter>
        <input type="hidden" name="mode" value="<?= $esc($mode) ?>">
        <input type="hidden" name="class_id" value="<?= $classId ?>">
        <label for="leger_student_id">Pilih Siswa</label>
        <select id="leger_student_id" name="student_id" class="filter-select" aria-label="Pilih siswa" <?= $classId <= 0 ? 'disabled' : '' ?>>
            <option value="">Pilih Siswa</option>
            <?php foreach ($students as $s): ?>
                <option value="<?= (int)$s['id'] ?>" <?= $studentId === (int)$s['id'] ? 'selected' : '' ?>><?= $esc($s['student_number'] . ' - ' . $s['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="sr-only">Terapkan filter</button>
    </form>
<?php endif; ?>

<?php if ($classId <= 0 || $matrix === null): ?>
    <div class="card" style="padding:0;">
        <div class="empty-state" style="border:1.5px dashed var(--border-strong);border-radius:var(--radius-lg);margin:16px;background:#fbfcfc;">
            <span class="empty-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18M15 3v18"/></svg>
            </span>
            <h3>Pilih Kelas</h3>
            <p>Pilih kelas pada daftar kelas di atas untuk menampilkan leger nilainya.</p>
        </div>
    </div>
<?php elseif ($mode !== 'class' && $studentId <= 0): ?>
    <div class="card" style="padding:0;">
        <div class="empty-state" style="border:1.5px dashed var(--border-strong);border-radius:var(--radius-lg);margin:16px;background:#fbfcfc;">
            <span class="empty-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
            </span>
            <h3>Pilih Siswa</h3>
            <p>Pilih siswa pada kelas ini untuk melihat nilainya.</p>
        </div>
    </div>
<?php elseif ($matrix['exams'] === [] || $matrix['students'] === []): ?>
    <div class="card" style="padding:0;">
        <div class="empty-state" style="border:1.5px dashed var(--border-strong);border-radius:var(--radius-lg);margin:16px;background:#fbfcfc;">
            <span class="empty-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18M15 3v18"/></svg>
            </span>
            <h3>Leger Belum Tersedia</h3>
            <p>Belum ada ujian aktif atau siswa pada kelas ini.</p>
        </div>
    </div>
<?php elseif ($mode === 'class'): ?>
    <div class="table-card" style="margin-bottom:16px;">
        <div style="padding:14px 16px 0;">
            <h2 style="margin:0;font-size:1rem;font-weight:700;">Ringkasan Kelas</h2>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>UJIAN</th>
                        <th style="width:110px;">RATA-RATA</th>
                        <th style="width:100px;">TERENDAH</th>
                        <th style="width:100px;">TERTINGGI</th>
                        <th style="width:110px;">SELESAI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($summary as $row): ?>
                        <tr>
                            <td><span class="cell-title"><?= $esc($row['label']) ?></span></td>
                            <td style="text-align:center;"><strong><?= $row['average'] !== null ? number_format($row['average'], 1, ',', '.') : '-' ?></strong></td>
                            <td class="cell-muted" style="text-align:center;"><?= $row['min'] !== null ? number_format($row['min'], 1, ',', '.') : '-' ?></td>
                            <td class="cell-muted" style="text-align:center;"><?= $row['max'] !== null ? number_format($row['max'], 1, ',', '.') : '-' ?></td>
                            <td class="cell-muted" style="text-align:center;"><?= (int)$row['completed'] ?> / <?= (int)$row['total'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="table-card">
        <div class="table-responsive">
            <table class="data-table table-matrix">
                <thead>
                    <tr>
                        <th style="width:56px;">NO</th>
                        <th style="width:110px;">NIS</th>
                        <th style="width:200px;">NAMA SISWA</th>
                        <?php foreach ($matrix['exams'] as $exam): ?>
                            <?php
                            $examLabel = $esc(trim((string)($exam['subject_code'] ?? '') . ' - ' . (string)($exam['title'] ?? ''), ' -'));
                            $examTip = $examLabel === '' ? 'Nilai skala 100' : $examLabel . ' (nilai skala 100)';
                            ?>
                            <th style="min-width:110px;" data-tip="<?= $esc($examTip) ?>">
                                <div style="max-width:130px;white-space:normal;line-height:1.3;"><?= $examLabel ?></div>
                            </th>
                        <?php endforeach; ?>
                        <th style="width:90px;">JUMLAH</th>
                        <th style="width:110px;">RATA-RATA</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($matrix['students'] as $i => $s): ?>
                        <?php
                        $sum = 0.0;
                        $count = 0;
                        foreach ($matrix['exams'] as $exam) {
                            $entry = $matrix['scores'][(int)$s['id']][(int)$exam['id']] ?? null;
                            if ($entry !== null) {
                                $sum += $entry['percent'];
                                $count++;
                            }
                        }
                        ?>
                        <tr>
                            <td><span class="row-index"><?= $i + 1 ?></span></td>
                            <td class="cell-muted"><?= $esc($s['student_number']) ?></td>
                            <td><span class="cell-title"><?= $esc($s['full_name']) ?></span></td>
                            <?php foreach ($matrix['exams'] as $exam): ?>
                                <?php
                                $entry = $matrix['scores'][(int)$s['id']][(int)$exam['id']] ?? null;
                                $scoreTip = $entry !== null
                                    ? 'Skor asli ' . number_format($entry['score'], 1, ',', '.') . ' dari maks ' . number_format($entry['max'], 1, ',', '.')
                                    : '';
                                ?>
                                <td class="cell-muted" style="text-align:center;" <?= $scoreTip !== '' ? 'data-tip="' . $esc($scoreTip) . '"' : '' ?>>
                                    <?= $entry !== null ? number_format($entry['percent'], 1, ',', '.') : '-' ?>
                                </td>
                            <?php endforeach; ?>
                            <td style="text-align:center;"><strong><?= $count > 0 ? number_format($sum, 1, ',', '.') : '-' ?></strong></td>
                            <td style="text-align:center;"><?= $count > 0 ? number_format($sum / $count, 1, ',', '.') : '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php elseif ($mode === 'student'): ?>
    <?php
    $percentages = [];
    foreach ($studentRows as $row) {
        if ($row['entry'] !== null) {
            $percentages[] = $row['entry']['percent'];
        }
    }
    $studentAverage = $percentages !== [] ? round(array_sum($percentages) / count($percentages), 1) : null;
    ?>
    <div class="card" style="padding:12px 16px;margin-bottom:12px;">
        <strong><?= $esc($studentName) ?></strong>
        <span class="cell-muted">Rata-rata <?= $studentAverage !== null ? number_format($studentAverage, 1, ',', '.') : '-' ?></span>
    </div>
    <div class="table-card">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:56px;">NO</th>
                        <th>Mapel</th>
                        <th>Ujian</th>
                        <th style="width:110px;">SKOR ASLI</th>
                        <th style="width:90px;">MAKS</th>
                        <th style="width:100px;">NILAI</th>
                        <th style="width:190px;">WAKTU SELESAI (Asia/Jakarta)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($studentRows as $i => $row): ?>
                        <?php $entry = $row['entry']; ?>
                        <tr>
                            <td><span class="row-index"><?= $i + 1 ?></span></td>
                            <td><?= $esc($row['subject_name']) ?></td>
                            <td><span class="cell-title"><?= $esc($row['label']) ?></span></td>
                            <td class="cell-muted" style="text-align:center;"><?= $entry !== null ? number_format($entry['score'], 1, ',', '.') : '-' ?></td>
                            <td class="cell-muted" style="text-align:center;"><?= $entry !== null ? number_format($entry['max'], 1, ',', '.') : '-' ?></td>
                            <td style="text-align:center;"><strong><?= $entry !== null ? number_format($entry['percent'], 1, ',', '.') : '-' ?></strong></td>
                            <td class="cell-muted"><?= $entry !== null ? $esc(\App\Core\LocalTime::format($entry['submitted_at'])) : '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php else: ?>
    <div class="card" style="padding:12px 16px;margin-bottom:12px;">
        <strong><?= $esc($studentName) ?></strong>
        <span class="cell-muted">Nilai akhir tiap mapel untuk keperluan rapor</span>
    </div>
    <div class="table-card">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:56px;">NO</th>
                        <th style="width:100px;">KODE</th>
                        <th>MATA PELAJARAN</th>
                        <th style="width:130px;">NILAI AKHIR</th>
                        <th style="width:140px;">UJIAN DINILAI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($subjectRows as $i => $row): ?>
                        <tr>
                            <td><span class="row-index"><?= $i + 1 ?></span></td>
                            <td class="cell-muted"><?= $esc($row['code']) ?></td>
                            <td><span class="cell-title"><?= $esc($row['name']) ?></span></td>
                            <td style="text-align:center;"><strong><?= $row['final'] !== null ? number_format($row['final'], 1, ',', '.') : '-' ?></strong></td>
                            <td class="cell-muted" style="text-align:center;"><?= (int)$row['scored'] ?> dari <?= (int)$row['total'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php
$content = ob_get_clean();
$activeMenu = 'leger';
require dirname(__DIR__, 2) . '/layouts/admin.php';
