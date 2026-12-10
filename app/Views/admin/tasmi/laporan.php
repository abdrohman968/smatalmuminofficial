<?php
ob_start();
/**
 * @var array $pagination
 * @var array $summary
 * @var array $filters
 * @var array $classes
 * @var string $csrf
 */
$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$pageBase = ($pagination['page'] - 1) * $pagination['per_page'];
$queryBase = '&class_id=' . urlencode((string)($filters['class_id'] ?? ''))
    . '&from=' . urlencode((string)$filters['from'])
    . '&to=' . urlencode((string)$filters['to']);
$fmt = static fn($value): string => ($value === null || $value === '') ? '-' : (string)$value;
$exportQuery = ltrim($queryBase, '&');
?>
<style>
    @media print {
        .sidebar, .sidebar-scrim, .topbar, .filter-card, .page-actions, .table-footer { display: none !important; }
        .app-main { margin-left: 0 !important; }
        .content { padding: 0 !important; }
        body { background: #fff !important; }
        .table-card, .stat-card { border: 0 !important; box-shadow: none !important; }
    }
</style>
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 14l3-3 3 3 4-5"/></svg>
            </span>
            Laporan Tasmi
        </h1>
        <p>Rekap capaian setoran hafalan dan hasil ujian tasmi' per siswa dan per kelas.</p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-secondary" onclick="window.print()">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
            Cetak
        </button>
        <a href="/admin/tasmi/laporan/ekspor?<?= $e($exportQuery) ?>" class="btn btn-primary">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>
            Ekspor CSV
        </a>
    </div>
</div>

<form method="get" action="/admin/tasmi/laporan" class="filter-card" data-auto-filter>
    <div class="filter-grid">
        <select name="class_id" class="filter-select" aria-label="Filter kelas">
            <option value="">Semua Kelas</option>
            <?php foreach ($classes as $class): ?>
                <option value="<?= (int)$class['id'] ?>" <?= (int)($filters['class_id'] ?? 0) === (int)$class['id'] ? 'selected' : '' ?>>
                    <?= $e($class['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="from" class="filter-select" aria-label="Dari tanggal" value="<?= $e($filters['from']) ?>">
        <input type="date" name="to" class="filter-select" aria-label="Sampai tanggal" value="<?= $e($filters['to']) ?>">
        <button type="submit" class="sr-only">Terapkan filter</button>
    </div>
</form>

<div class="stats-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:18px;">
    <?php
    $cards = [
        ['Siswa', (int)$summary['students'], 'tone-blue'],
        ['Setoran terverifikasi', (int)$summary['verified'], 'tone-green'],
        ['Menunggu', (int)$summary['pending'], 'tone-amber'],
        ['Juz tercatat', (int)$summary['juz'], 'tone-violet'],
        ['Ujian dinilai', (int)$summary['graded'], 'tone-green'],
    ];
    foreach ($cards as $card):
        [$label, $value, $tone] = $card;
    ?>
        <div class="stat-card">
            <span class="stat-icon <?= $tone ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/></svg>
            </span>
            <span class="stat-body">
                <span class="stat-label"><?= $e($label) ?></span>
                <span class="stat-value"><?= $value ?></span>
            </span>
        </div>
    <?php endforeach; ?>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:48px;">NO</th>
                    <th>KELAS</th>
                    <th style="width:110px;">NIS</th>
                    <th>NAMA SISWA</th>
                    <th style="width:92px;text-align:center;">SETORAN</th>
                    <th style="width:92px;text-align:center;">MENUNGGU</th>
                    <th style="width:70px;text-align:center;">JUZ</th>
                    <th style="width:104px;text-align:center;">RATA2 SETORAN</th>
                    <th style="width:72px;text-align:center;">UJIAN</th>
                    <th style="width:72px;text-align:center;">HADIR</th>
                    <th style="width:92px;text-align:center;">TIDAK HADIR</th>
                    <th style="width:96px;text-align:center;">RATA2 UJIAN</th>
                    <th style="width:92px;text-align:center;">RATA2 SIKAP</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pagination['data'])): ?>
                    <tr>
                        <td colspan="13">
                            <div class="empty-state">
                                <span class="empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 14l3-3 3 3 4-5"/></svg>
                                </span>
                                <h3>Belum Ada Data</h3>
                                <p>Belum ada siswa atau aktivitas tasmi' untuk filter ini.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pagination['data'] as $idx => $row): ?>
                        <tr>
                            <td><span class="row-index"><?= $pageBase + $idx + 1 ?></span></td>
                            <td class="cell-muted"><?= $e($row['class_name'] ?? '-') ?></td>
                            <td class="cell-muted"><?= $e($row['student_number']) ?></td>
                            <td><span class="cell-title"><?= $e($row['student_name']) ?></span></td>
                            <td style="text-align:center;"><strong><?= (int)$row['verified_setoran'] ?></strong></td>
                            <td style="text-align:center;"><?= (int)$row['pending_setoran'] ?></td>
                            <td style="text-align:center;"><span class="badge badge-neutral"><?= (int)$row['juz_count'] ?></span></td>
                            <td style="text-align:center;"><?= $e($fmt($row['avg_setoran_score'])) ?></td>
                            <td style="text-align:center;"><?= (int)$row['graded_exams'] ?></td>
                            <td style="text-align:center;"><?= (int)($row['present_exams'] ?? 0) ?></td>
                            <td style="text-align:center;"><?= (int)($row['absent_exams'] ?? 0) ?></td>
                            <td style="text-align:center;"><?= $e($fmt($row['avg_exam_score'])) ?></td>
                            <td style="text-align:center;"><?= $e($fmt($row['avg_attitude_score'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pagination['total'] > 0): ?>
        <div class="table-footer">
            <span>Menampilkan <strong><?= $pageBase + 1 ?></strong>–<strong><?= min($pagination['total'], $pagination['page'] * $pagination['per_page']) ?></strong> dari <strong><?= (int)$pagination['total'] ?></strong> siswa</span>
            <div class="pagination-links">
                <?php if ($pagination['page'] > 1): ?>
                    <a href="?page=<?= $pagination['page'] - 1 ?><?= $queryBase ?>" class="page-link">&laquo;</a>
                <?php endif; ?>
                <?php for ($p = 1; $p <= $pagination['total_pages']; $p++): ?>
                    <a href="?page=<?= $p ?><?= $queryBase ?>" class="page-link <?= $p === $pagination['page'] ? 'active' : '' ?>"><?= $p ?></a>
                <?php endfor; ?>
                <?php if ($pagination['page'] < $pagination['total_pages']): ?>
                    <a href="?page=<?= $pagination['page'] + 1 ?><?= $queryBase ?>" class="page-link">&raquo;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
require dirname(__DIR__, 2) . '/layouts/admin.php';
