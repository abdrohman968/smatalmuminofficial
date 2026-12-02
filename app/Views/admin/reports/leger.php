<?php
ob_start();
/**
 * @var array $user
 * @var array $classes
 * @var int $classId
 * @var string|null $className
 * @var array|null $summary
 * @var array|null $stats
 * @var array $pageRows
 * @var array|null $pagination
 * @var array $filters
 */
$summary = $summary ?? null;
$stats = $stats ?? null;
$pageRows = $pageRows ?? [];
$pagination = $pagination ?? null;
$filters = $filters ?? ['search' => ''];
$className = $className ?? null;
$esc = static fn ($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$fmt = static fn ($value): string => $value !== null ? number_format((float)$value, 1, ',', '.') : '-';
$hasData = $summary !== null && $summary['subjects'] !== [] && $summary['rows'] !== [];
$subjectCount = $hasData ? count($summary['subjects']) : 0;
$colspan = $subjectCount + 6;

$actionQuery = ['class_id' => $classId];
if ($filters['search'] !== '') {
    $actionQuery['search'] = $filters['search'];
}
$actionQueryString = http_build_query($actionQuery);
$baseQuery = ['class_id' => $classId];
if ($filters['search'] !== '') {
    $baseQuery['search'] = $filters['search'];
}
?>
<style media="print">
    @page { size: A4 landscape; margin: 10mm; }
    .page-head--leger,
    .filter-card--leger,
    .stats-grid--leger,
    .exam-pagination { display: none !important; }
    .table-card { border: 0 !important; box-shadow: none !important; }
    .table-card .table-heading { padding: 0 0 8px; margin-bottom: 8px; border-bottom: 1.5px solid #17212B; }
    .table-card .table-heading p { display: none !important; }
    .table-responsive { overflow: visible !important; }
    .data-table { font-size: 8.5pt; }
    .data-table th, .data-table td { padding: 3px 5px; }
    .data-table .badge { padding: 0; border: 0; background: transparent !important; color: #17212B !important; font-size: inherit; }
    .data-table .row-index { background: transparent; padding: 0; }
</style>
<div class="page-head page-head--leger">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18M15 3v18"/></svg>
            </span>
            Leger Nilai
        </h1>
        <p>Rekap nilai dan kelengkapan peserta didik per kelas. Rata-rata dihitung dari seluruh ujian, sedangkan Nilai Rapor dihitung dari nilai akhir tiap mapel.</p>
    </div>
    <div class="page-actions">
        <a href="/admin/reports/leger/excel?<?= $esc($actionQueryString) ?>" class="btn btn-soft-success">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>
            Ekspor Excel
        </a>
        <a href="/admin/reports/leger/pdf?<?= $esc($actionQueryString) ?>" class="btn btn-soft-danger">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>
            Cetak PDF
        </a>
        <button type="button" class="btn btn-secondary" onclick="window.print()">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V3h12v6"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="7"/></svg>
            Pratinjau
        </button>
    </div>
</div>

<form method="get" action="/admin/reports/leger" class="filter-card filter-card--leger" data-auto-filter>
    <div class="filter-grid" style="grid-template-columns:minmax(170px,240px) minmax(220px,400px);">
        <select name="class_id" class="filter-select" aria-label="Pilih kelas">
            <option value="">Pilih Kelas</option>
            <?php foreach ($classes as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $classId === (int)$c['id'] ? 'selected' : '' ?>><?= $esc($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <div class="search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
            <input type="search" name="search" value="<?= $esc($filters['search']) ?>" placeholder="Cari nama siswa..." aria-label="Cari nama siswa">
        </div>
        <button type="submit" class="sr-only">Terapkan filter</button>
    </div>
</form>

<?php if ($stats !== null): ?>
    <div class="stats-grid stats-grid--leger">
        <div class="stat-card">
            <span class="stat-icon tone-blue">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
            <span class="stat-body">
                <span class="stat-label">Jumlah Siswa</span>
                <span class="stat-value"><?= (int)$stats['students'] ?></span>
                <span class="stat-desc">Peserta didik dalam kelas</span>
            </span>
        </div>
        <div class="stat-card">
            <span class="stat-icon tone-green">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/></svg>
            </span>
            <span class="stat-body">
                <span class="stat-label">Rata-rata Kelas</span>
                <span class="stat-value"><?= $fmt($stats['average']) ?></span>
                <span class="stat-desc">Rata-rata nilai rapor kelas</span>
            </span>
        </div>
        <div class="stat-card">
            <span class="stat-icon tone-amber">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 21h8"/><path d="M12 17v4"/><path d="M7 4h10v5a5 5 0 0 1-10 0V4Z"/><path d="M5 4h14"/><path d="M17 6h2a2 2 0 0 1 0 4h-2"/><path d="M7 6H5a2 2 0 0 0 0 4h2"/></svg>
            </span>
            <span class="stat-body">
                <span class="stat-label">Nilai Tertinggi</span>
                <span class="stat-value"><?= $fmt($stats['highest']) ?></span>
                <span class="stat-desc">Nilai rapor tertinggi di kelas</span>
            </span>
        </div>
        <div class="stat-card">
            <span class="stat-icon tone-violet">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/></svg>
            </span>
            <span class="stat-body">
                <span class="stat-label">Kelengkapan Nilai</span>
                <span class="stat-value"><?= number_format((int)$stats['complete_percent'], 0, ',', '.') ?>%</span>
                <span class="stat-desc"><?= (int)$stats['complete'] ?> dari <?= (int)$stats['students'] ?> siswa lengkap</span>
            </span>
        </div>
    </div>
<?php endif; ?>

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
        <div class="table-heading">
            <div>
                <h2>Rekap Leger Nilai Kelas <?= $esc($className) ?></h2>
                <p>Satu baris per siswa dan satu kolom per mapel.</p>
            </div>
        </div>
        <div class="table-responsive">
            <table class="data-table table-matrix">
                <thead>
                    <tr>
                        <th rowspan="2" style="width:56px;">NO</th>
                        <th rowspan="2" style="width:110px;">NIS</th>
                        <th rowspan="2" style="width:200px;">NAMA SISWA</th>
                        <th colspan="<?= $subjectCount ?>" style="text-align:center;">NILAI AKHIR PER MATA PELAJARAN</th>
                        <th rowspan="2" style="width:110px;">RATA-RATA</th>
                        <th rowspan="2" style="width:130px;">NILAI RAPOR</th>
                        <th rowspan="2" style="width:140px;">KETERANGAN</th>
                    </tr>
                    <tr>
                        <?php foreach ($summary['subjects'] as $subject): ?>
                            <?php $headerText = $subject['code'] !== '' ? $subject['code'] : $subject['label']; ?>
                            <th style="min-width:90px;" data-tip="<?= $esc($subject['label']) ?>">
                                <div style="max-width:120px;white-space:normal;line-height:1.3;"><?= $esc($headerText) ?></div>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($pageRows === []): ?>
                        <tr>
                            <td colspan="<?= $colspan ?>">
                                <div class="empty-state">
                                    <span class="empty-icon">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
                                    </span>
                                    <h3>Siswa Tidak Ditemukan</h3>
                                    <p>Tidak ada nama atau NIS yang cocok dengan pencarian.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($pageRows as $row): ?>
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
                                    <td class="cell-muted<?= $cell['final'] === null ? ' leger-missing' : '' ?>" style="text-align:center;" data-tip="<?= $esc($cellTip) ?>">
                                        <?= $fmt($cell['final']) ?>
                                    </td>
                                <?php endforeach; ?>
                                <td style="text-align:center;"><strong><?= $fmt($row['average']) ?></strong></td>
                                <td style="text-align:center;"><strong><?= $fmt($row['rapor']) ?></strong></td>
                                <td style="text-align:center;">
                                    <span class="badge <?= !empty($row['complete']) ? 'badge-success' : 'badge-warning' ?>">
                                        <?= !empty($row['complete']) ? 'Lengkap' : 'Belum Lengkap' ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($pagination !== null && $pagination['last_page'] > 1): ?>
            <div class="exam-pagination">
                <span>Halaman <?= (int)$pagination['page'] ?> dari <?= (int)$pagination['last_page'] ?> &bull; <?= (int)$pagination['total'] ?> siswa</span>
                <div class="pagination-links">
                    <?php if ($pagination['page'] > 1): ?>
                        <a class="page-link" href="?<?= $esc(http_build_query(array_merge($baseQuery, ['page' => $pagination['page'] - 1]))) ?>" aria-label="Halaman sebelumnya">&lsaquo;</a>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= (int)$pagination['last_page']; $i++): ?>
                        <a class="page-link <?= $i === (int)$pagination['page'] ? 'active' : '' ?>" href="?<?= $esc(http_build_query(array_merge($baseQuery, ['page' => $i]))) ?>"><?= $i ?></a>
                    <?php endfor; ?>
                    <?php if ($pagination['page'] < $pagination['last_page']): ?>
                        <a class="page-link" href="?<?= $esc(http_build_query(array_merge($baseQuery, ['page' => $pagination['page'] + 1]))) ?>" aria-label="Halaman berikutnya">&rsaquo;</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php
$content = ob_get_clean();
$activeMenu = 'leger';
require dirname(__DIR__, 2) . '/layouts/admin.php';
