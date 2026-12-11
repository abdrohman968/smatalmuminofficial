<?php
ob_start();
/**
 * Laporan PPDB: rekap status, tren 30 hari, export Excel/PDF.
 *
 * @var array $counts
 * @var array $perDay
 * @var string $csrf
 */
$totalAll = array_sum($counts);
$verifiedRate = $totalAll > 0 ? round(((int)$counts['verified'] + (int)$counts['accepted']) * 100 / $totalAll) : 0;
$acceptedRate = $totalAll > 0 ? round((int)$counts['accepted'] * 100 / $totalAll) : 0;
$maxDay = 1;
$chartTotal = 0;
foreach ($perDay as $d) {
    $maxDay = max($maxDay, (int)$d['total']);
    $chartTotal += (int)$d['total'];
}
?>
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
            </span>
            Laporan PPDB
        </h1>
    </div>
    <div class="page-actions">
        <a href="/admin/ppdb/laporan/excel" class="btn btn-primary">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/></svg>
            Export Excel
        </a>
        <a href="/admin/ppdb/laporan/pdf" class="btn btn-emerald">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/></svg>
            Export PDF
        </a>
    </div>
</div>

<div class="stat-grid stat-grid--four">
    <div class="stat-card">
        <span class="stat-icon tone-blue">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Total Pendaftar</span>
            <span class="stat-value"><?= number_format($totalAll) ?></span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-violet">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Verifikasi + Diterima</span>
            <span class="stat-value"><?= number_format((int)$counts['verified'] + (int)$counts['accepted']) ?></span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-amber">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 16v-5M12 16V8M17 16v-3"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Tingkat Verifikasi</span>
            <span class="stat-value"><?= $verifiedRate ?>%</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-green">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="m5 13 4 4L19 7"/><path d="M21 12a9 9 0 1 1-6.2-8.6"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Tingkat Penerimaan</span>
            <span class="stat-value"><?= $acceptedRate ?>%</span>
        </span>
    </div>
</div>

<div class="table-card">
    <!-- Rekap status -->
                <div class="ppdb-panel-head">
            <div class="panel-title">Rekap Status Pendaftar</div>
        </div>
        <div class="table-responsive">
            <table class="data-table" data-stack>
                <thead>
                    <tr>
                        <th>STATUS</th>
                        <th style="width:120px;">JUMLAH</th>
                        <th style="width:120px;">PERSENTASE</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $statusRows = [
                        ['label' => 'Menunggu', 'value' => (int)$counts['pending']],
                        ['label' => 'Terverifikasi', 'value' => (int)$counts['verified']],
                        ['label' => 'Diterima', 'value' => (int)$counts['accepted']],
                        ['label' => 'Ditolak', 'value' => (int)$counts['rejected']],
                    ];
                    ?>
                    <?php foreach ($statusRows as $row): ?>
                        <?php $pct = $totalAll > 0 ? round($row['value'] * 100 / $totalAll) : 0; ?>
                        <tr>
                            <td class="stack-lead" data-label="Status"><span class="cell-title"><?= htmlspecialchars($row['label'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td data-label="Jumlah"><span class="cell-muted" style="font-weight:700;"><?= number_format($row['value']) ?></span></td>
                            <td data-label="Persentase"><span class="cell-muted"><?= $pct ?>%</span></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td class="stack-lead" data-label="Status"><span class="cell-title">Total</span></td>
                        <td data-label="Jumlah"><span class="cell-muted" style="font-weight:700;"><?= number_format($totalAll) ?></span></td>
                        <td data-label="Persentase"><span class="cell-muted"><?= $totalAll > 0 ? '100%' : '0%' ?></span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tren 30 hari -->
    <div class="ppdb-panel" style="margin-top:16px;">
        <h2 style="margin-bottom:4px;">Tren 30 Hari Terakhir</h2>
        <p class="cell-muted" style="margin:0 0 12px;font-size:12px;">Total <?= number_format($chartTotal) ?> pendaftar per hari.</p>
        <?php if ($chartTotal > 0): ?>
            <div class="ppdb-chart" style="gap:3px;">
                <?php foreach ($perDay as $d): ?>
                    <?php $h = (int)$d['total'] * 100 / $maxDay; ?>
                    <div class="ppdb-chart-col" title="<?= date('d M', strtotime($d['date'])) ?>: <?= (int)$d['total'] ?>">
                        <div class="ppdb-chart-track">
                            <div class="ppdb-chart-bar" style="min-height:2px;height:<?= max(2, $h) ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:10px;color:var(--ink-400);margin-top:8px;">
                <span><?= date('d M', strtotime($perDay[0]['date'])) ?></span>
                <span><?= date('d M', strtotime($perDay[count($perDay) - 1]['date'])) ?></span>
            </div>
        <?php else: ?>
            <div class="ppdb-chart-empty">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/></svg>
                <span>Belum ada pendaftar dalam 30 hari terakhir.</span>
            </div>
        <?php endif; ?>
    </div>

<?php
$content = ob_get_clean();
$activeMenu = 'ppdb_laporan';
require dirname(__DIR__, 2) . '/layouts/admin.php';
