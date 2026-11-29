<?php
ob_start();
/**
 * @var array $user
 * @var array $classes
 * @var int $classId
 * @var array|null $matrix
 */
$matrix = $matrix ?? null;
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
        <?php if ($matrix !== null && $matrix['exams'] !== []): ?>
            <a href="/admin/reports/leger/excel?class_id=<?= $classId ?>" class="btn btn-secondary">
                <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>
                Excel
            </a>
        <?php endif; ?>
    </div>
</div>

<form method="get" action="/admin/reports/leger" class="filter-card" data-auto-filter>
    <div class="filter-grid" style="grid-template-columns:minmax(220px,1fr);">
        <select name="class_id" class="filter-select" aria-label="Pilih kelas">
            <option value="">Pilih Kelas</option>
            <?php foreach ($classes as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $classId === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$c['name'], ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="sr-only">Terapkan filter</button>
    </div>
</form>

<?php if ($classId <= 0 || $matrix === null): ?>
    <div class="card" style="padding:0;">
        <div class="empty-state" style="border:1.5px dashed var(--border-strong);border-radius:var(--radius-lg);margin:16px;background:#fbfcfc;">
            <span class="empty-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18M15 3v18"/></svg>
            </span>
            <h3>Pilih Kelas</h3>
            <p>Pilih kelas untuk menampilkan leger nilainya.</p>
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
<?php else: ?>
    <div class="table-card">
        <div class="table-responsive">
            <table class="data-table table-matrix">
                <thead>
                    <tr>
                        <th style="width:56px;">NO</th>
                        <th style="width:110px;">NIS</th>
                        <th style="width:200px;">NAMA SISWA</th>
                        <?php foreach ($matrix['exams'] as $e): ?>
                            <?php
                            $examLabel = trim((string)($e['subject_code'] ?? '') . ' - ' . (string)($e['title'] ?? ''), ' -');
                            $examTip = $examLabel === '' ? 'Nilai skala 100' : $examLabel . ' (nilai skala 100)';
                            ?>
                            <th style="min-width:110px;" data-tip="<?= htmlspecialchars($examTip, ENT_QUOTES, 'UTF-8') ?>">
                                <div style="max-width:130px;white-space:normal;line-height:1.3;"><?= htmlspecialchars($examLabel, ENT_QUOTES, 'UTF-8') ?></div>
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
                        foreach ($matrix['exams'] as $e) {
                            $entry = $matrix['scores'][(int)$s['id']][(int)$e['id']] ?? null;
                            if ($entry !== null) {
                                $sum += $entry['percent'];
                                $count++;
                            }
                        }
                        ?>
                        <tr>
                            <td><span class="row-index"><?= $i + 1 ?></span></td>
                            <td class="cell-muted"><?= htmlspecialchars((string)$s['student_number'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="cell-title"><?= htmlspecialchars((string)$s['full_name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <?php foreach ($matrix['exams'] as $e): ?>
                                <?php
                                $entry = $matrix['scores'][(int)$s['id']][(int)$e['id']] ?? null;
                                $scoreTip = $entry !== null
                                    ? 'Skor asli ' . number_format($entry['score'], 1, ',', '.') . ' dari maks ' . number_format($entry['max'], 1, ',', '.')
                                    : '';
                                ?>
                                <td class="cell-muted" style="text-align:center;" <?= $scoreTip !== '' ? 'data-tip="' . htmlspecialchars($scoreTip, ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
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
<?php endif; ?>

<?php
$content = ob_get_clean();
$activeMenu = 'leger';
require dirname(__DIR__, 2) . '/layouts/admin.php';
