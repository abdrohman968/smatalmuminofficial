<?php
ob_start();
/**
 * Dashboard PPDB: statistik, grafik pendaftar 14 hari, ringkasan penerimaan.
 *
 * @var array $counts
 * @var array $perDay
 * @var array $period
 */
$maxDay = 1;
$chartTotal = 0;
foreach ($perDay as $d) {
    $maxDay = max($maxDay, (int)$d['total']);
    $chartTotal += (int)$d['total'];
}
$totalAll = array_sum($counts);
?> 
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg>
            </span>
            Dashboard PPDB
        </h1>
        <p>Statistik pendaftar, grafik, dan ringkasan penerimaan.</p>
    </div>
    <div class="page-actions">
        <a href="/admin/ppdb/laporan" class="btn btn-secondary">Laporan</a>
        <a href="/admin/ppdb/verifikasi" class="btn btn-emerald">Verifikasi Berkas</a>
        <a href="/admin/ppdb/seleksi" class="btn btn-primary">Seleksi &amp; Kelulusan</a>
    </div>
</div>

<!-- Status periode -->
<div class="card ppdb-period">
    <?php if ($period['active']): ?>
        <span class="badge" style="background:#e3f7ee;color:#047857;border-color:#a7e3c8;">PERIODE DIBUKA</span>
    <?php else: ?>
        <span class="badge" style="background:#fdecee;color:#be123c;border-color:#f9c4cc;">PERIODE DITUTUP</span>
    <?php endif; ?>
    <span class="cell-muted" style="font-size:13px;">
        <?php if ($period['start'] !== '' || $period['end'] !== ''): ?>
            <?= htmlspecialchars($period['start'] !== '' ? date('d M Y', strtotime($period['start'])) : '-', ENT_QUOTES, 'UTF-8') ?> s.d. <?= htmlspecialchars($period['end'] !== '' ? date('d M Y', strtotime($period['end'])) : '-', ENT_QUOTES, 'UTF-8') ?>
        <?php else: ?>
            Tanggal periode belum diatur - <a href="/admin/ppdb/periode">atur sekarang</a>
        <?php endif; ?>
    </span>
    <a href="/admin/ppdb/periode" class="btn btn-secondary" style="margin-left:auto;">Pengaturan Periode</a>
</div>

<!-- Ringkasan status -->
<div class="stat-grid stat-grid--five">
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
        <span class="stat-icon tone-amber">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Menunggu</span>
            <span class="stat-value"><?= number_format((int)$counts['pending']) ?></span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-violet">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Terverifikasi</span>
            <span class="stat-value"><?= number_format((int)$counts['verified']) ?></span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-green">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="m5 13 4 4L19 7"/><path d="M21 12a9 9 0 1 1-6.2-8.6"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Diterima</span>
            <span class="stat-value"><?= number_format((int)$counts['accepted']) ?></span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-rose">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Ditolak</span>
            <span class="stat-value"><?= number_format((int)$counts['rejected']) ?></span>
        </span>
    </div>
</div>

<div class="ppdb-panel ppdb-panel--column">
    <h2 style="margin-bottom:4px;">Pendaftar 14 Hari Terakhir</h2>
    <p class="cell-muted" style="margin:0 0 14px;font-size:12px;">Total <?= number_format($chartTotal) ?> pendaftar dalam 14 hari.</p>
    <?php if ($chartTotal > 0): ?>
        <div class="ppdb-chart">
            <?php foreach ($perDay as $d): ?>
                <?php $h = (int)$d['total'] * 100 / $maxDay; ?>
                <div class="ppdb-chart-col" title="<?= date('d M', strtotime($d['date'])) ?>: <?= (int)$d['total'] ?> pendaftar">
                    <span class="ppdb-chart-val"><?= (int)$d['total'] ?: '' ?></span>
                    <div class="ppdb-chart-track">
                        <div class="ppdb-chart-bar" style="height:<?= max(4, $h) ?>%;"></div>
                    </div>
                    <span class="ppdb-chart-day"><?= date('d', strtotime($d['date'])) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="ppdb-chart-empty">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/></svg>
            <span>Belum ada pendaftar dalam 14 hari terakhir.</span>
        </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
$activeMenu = 'ppdb_dashboard';
require dirname(__DIR__, 2) . '/layouts/admin.php';
