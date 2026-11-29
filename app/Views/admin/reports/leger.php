<?php
ob_start();
/**
 * @var array $user
 * @var array $classes
 * @var int $classId
 * @var array|null $summary
 */
$summary = $summary ?? null;
$esc = static fn ($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$fmt = static fn ($value): string => $value !== null ? number_format((float)$value, 1, ',', '.') : '-';
$hasData = $summary !== null && $summary['subjects'] !== [] && $summary['rows'] !== [];
?>
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18M15 3v18"/></svg>
            </span>
            Leger Nilai
        </h1>
        <p>Rekap nilai tiap mapel untuk satu kelas. Rata-rata dihitung dari seluruh ujian, sedangkan Nilai Rapor dihitung dari nilai akhir tiap mapel.</p>
    </div>
    <div class="page-actions">
        <?php if ($hasData): ?>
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
                <option value="<?= (int)$c['id'] ?>" <?= $classId === (int)$c['id'] ? 'selected' : '' ?>><?= $esc($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="sr-only">Terapkan filter</button>
    </div>
</form>

<?php if (!$hasData): ?>
    <div class="card" style="padding:0;">
        <div class="empty-state" style="border:1.5px dashed var(--border-strong);border-radius:var(--radius-lg);margin:16px;background:#fbfcfc;">
            <span class="empty-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18M15 3v18"/></svg>
            </span>
            <h3><?= $summary === null ? 'Pilih Kelas' : 'Leger Belum Tersedia' ?></h3>
            <p><?= $summary === null ? 'Pilih kelas untuk menampilkan leger nilainya.' : 'Belum ada ujian aktif atau siswa pada kelas ini.' ?></p>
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
                        <?php foreach ($summary['subjects'] as $subject): ?>
                            <th style="min-width:130px;" data-tip="Rata-rata ujian pada mapel ini, skala 100">
                                <div style="max-width:150px;white-space:normal;line-height:1.3;"><?= $esc($subject['label']) ?></div>
                            </th>
                        <?php endforeach; ?>
                        <th style="width:110px;">RATA-RATA</th>
                        <th style="width:130px;">NILAI RAPOR</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($summary['rows'] as $row): ?>
                        <tr>
                            <td><span class="row-index"><?= (int)$row['no'] ?></span></td>
                            <td class="cell-muted"><?= $esc($row['student_number']) ?></td>
                            <td><span class="cell-title"><?= $esc($row['full_name']) ?></span></td>
                            <?php foreach ($summary['subjects'] as $subject): ?>
                                <?php
                                $cell = $row['subjects'][$subject['key']];
                                $cellTip = $cell['scored'] > 0
                                    ? 'Rata-rata ' . $cell['scored'] . ' ujian dinilai dari ' . $cell['total'] . ' ujian pada mapel ini'
                                    : 'Belum ada ujian selesai pada mapel ini';
                                ?>
                                <td class="cell-muted" style="text-align:center;" data-tip="<?= $esc($cellTip) ?>">
                                    <?= $fmt($cell['final']) ?>
                                </td>
                            <?php endforeach; ?>
                            <td style="text-align:center;"><strong><?= $fmt($row['average']) ?></strong></td>
                            <td style="text-align:center;"><strong><?= $fmt($row['rapor']) ?></strong></td>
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
