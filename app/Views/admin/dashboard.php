<?php
ob_start();
/**
 * @var array $stats
 * @var array $chart
 * @var array $recentActivity
 * @var array $calendar
 * @var string $csrf
 */
$statCards = [
    [
        'label' => 'Total Siswa',
        'value' => (int)$stats['students'],
        'href' => '/admin/students',
        'icon' => 'users',
        'bg' => '#e8efff',
        'fg' => '#2f5fe0',
    ],
    [
        'label' => 'Total Guru',
        'value' => (int)$stats['teachers'],
        'href' => '/admin/teachers',
        'icon' => 'users',
        'bg' => '#e3f7ee',
        'fg' => '#047857',
    ],
    [
        'label' => 'Pendaftar SPMB',
        'value' => (int)$stats['ppdb'],
        'href' => '/admin/ppdb',
        'icon' => 'doc',
        'bg' => '#e3f7ee',
        'fg' => '#047857',
    ],
    [
        'label' => 'Jadwal Aktif',
        'value' => (int)$stats['exams'],
        'href' => '/admin/exams',
        'icon' => 'clock',
        'bg' => '#e8efff',
        'fg' => '#2f5fe0',
    ],
    [
        'label' => 'Sesi Berlangsung',
        'value' => (int)$stats['ongoing'],
        'href' => '/admin/monitoring',
        'icon' => 'pulse',
        'bg' => '#fef4e2',
        'fg' => '#9a5204',
    ],
];

$icons = [
    'users' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
    'doc' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8"/><path d="M8 17h6"/></svg>',
    'mail' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>',
    'pulse' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>',
    'clock' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
];

// Grafik aktivitas ujian: rentang, label sumbu, dan keterangan.
$chartRanges = [
    '1d' => ['label' => '24 Jam', 'every' => 4, 'caption' => '24 jam terakhir'],
    '7d' => ['label' => '7 Hari', 'every' => 1, 'caption' => '7 hari terakhir'],
    '30d' => ['label' => '30 Hari', 'every' => 5, 'caption' => '30 hari terakhir'],
];
$chartActive = '7d';

// Label ramah untuk aksi audit (fallback: aksi dirapikan).
$actionLabels = [
    'login' => 'Masuk',
    'logout' => 'Keluar',
    'exams.create' => 'Membuat ujian',
    'exams.update' => 'Memperbarui ujian',
    'exams.delete' => 'Menghapus ujian',
    'create_class' => 'Menambah kelas',
    'update_class' => 'Memperbarui kelas',
    'delete_class' => 'Menghapus kelas',
    'create_major' => 'Menambah jurusan',
    'update_major' => 'Memperbarui jurusan',
    'delete_major' => 'Menghapus jurusan',
    'create_subject' => 'Menambah mata pelajaran',
    'update_subject' => 'Memperbarui mata pelajaran',
    'delete_subject' => 'Menghapus mata pelajaran',
    'questions.bulk' => 'Impor soal',
    'questions.import' => 'Impor soal',
    'grading.essay' => 'Menilai jawaban esai',
    'import_students' => 'Impor siswa',
    'import_teachers' => 'Impor guru',
    'monitoring.reset_all' => 'Reset semua sesi',
    'monitoring.reset_session' => 'Reset sesi ujian',
    'monitoring.terminate_session' => 'Menghentikan sesi ujian',
    'monitoring.add_time' => 'Menambah waktu sesi',
    'monitoring.attendance' => 'Presensi ujian',
    'toggle_status_teacher' => 'Ubah status guru',
    'update_ppdb_periode' => 'Ubah periode PPDB',
];
$entityLabels = [
    'users' => 'Akun',
    'students' => 'Siswa',
    'teachers' => 'Guru',
    'classes' => 'Kelas',
    'majors' => 'Jurusan',
    'subjects' => 'Mata pelajaran',
    'questions' => 'Soal',
    'exams' => 'Ujian',
    'answers' => 'Jawaban',
    'exam_sessions' => 'Sesi ujian',
    'attendance' => 'Presensi',
    'school_settings' => 'Pengaturan',
];
$roleTones = ['admin' => 'tone-green', 'teacher' => 'tone-blue', 'student' => 'tone-amber'];

$initials = static function (string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $out = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $out .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    return $out !== '' ? $out : '?';
};

$relativeTime = static function (?string $utc): string {
    if ($utc === null || $utc === '') {
        return '-';
    }
    $ts = strtotime($utc . ' UTC');
    if ($ts === false) {
        return '-';
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'baru saja';
    }
    if ($diff < 3600) {
        return intdiv($diff, 60) . ' mnt lalu';
    }
    if ($diff < 86400) {
        return intdiv($diff, 3600) . ' jam lalu';
    }
    if ($diff < 604800) {
        return intdiv($diff, 86400) . ' hari lalu';
    }
    return date('d M Y', $ts);
};

$ongoing = (int)($stats['ongoing'] ?? 0);

// Sapaan berdasarkan waktu (WIB).
$hour = (int)(new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('G');
$greeting = match (true) {
    $hour >= 5 && $hour < 11 => 'Selamat Pagi',
    $hour >= 11 && $hour < 15 => 'Selamat Siang',
    $hour >= 15 && $hour < 18 => 'Selamat Sore',
    default => 'Selamat Malam',
};
$authUser = \App\Core\Auth::user();
$userName = trim((string)($authUser['full_name'] ?? ''));
if ($userName === '') {
    $userName = 'Administrator';
}
$heroTitle = $greeting . ', ' . $userName;
$heroText = 'Ringkasan Operasional Situs, SPMB dan CBT hari ini.';
?>
<section class="dash-hero" aria-label="Ringkasan dashboard">
    <div class="dash-hero-body">
        <h1 class="dash-hero-title"><?= htmlspecialchars($heroTitle, ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="dash-hero-text"><?= htmlspecialchars($heroText, ENT_QUOTES, 'UTF-8') ?></p>
        <div class="dash-hero-actions">
            <a class="dash-hero-btn" href="/admin/exams">Kelola Ujian</a>
            <a class="dash-hero-btn dash-hero-btn--ghost" href="/admin/monitoring">Monitoring Sesi</a>
            <a class="dash-hero-btn dash-hero-btn--ghost" href="/admin/konten" style="border-color:rgba(255,255,255,0.4);color:#ffffff;">Konten Situs</a>
        </div>
    </div>
    <div class="dash-hero-art" aria-hidden="true">
        <svg viewBox="0 0 280 200" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="214" cy="52" r="46" fill="#ffffff" fill-opacity=".10"/>
            <circle cx="250" cy="122" r="14" fill="#ffffff" fill-opacity=".10"/>
            <circle cx="34" cy="58" r="6" fill="#ffffff" fill-opacity=".22"/>
            <circle cx="48" cy="40" r="3" fill="#ffffff" fill-opacity=".30"/>

            <!-- Badge centang -->
            <g transform="translate(196 18)">
                <circle cx="19" cy="19" r="19" fill="#ffffff" fill-opacity=".95"/>
                <path d="m11 19 5.5 5.5L27 13" stroke="#1f7a55" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
            </g>

            <!-- Badge jam -->
            <g transform="translate(236 86)">
                <circle cx="16" cy="16" r="16" fill="#ffffff" fill-opacity=".88"/>
                <circle cx="16" cy="16" r="10" stroke="#2e7d5b" stroke-width="2"/>
                <path d="M16 11v5l3.5 2" stroke="#2e7d5b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </g>

            <!-- Pelajar -->
            <path d="M46 156c0-24 15-38 33-38s33 14 33 38Z" fill="#ffffff" fill-opacity=".92"/>
            <circle cx="79" cy="96" r="17" fill="#ffffff" fill-opacity=".96"/>
            <path d="M62 94a17 17 0 0 1 34 0h-7a10 10 0 0 0-20 0Z" fill="#12523b" fill-opacity=".55"/>

            <!-- Laptop dengan layar ujian -->
            <rect x="112" y="86" width="82" height="62" rx="8" fill="#ffffff" fill-opacity=".96"/>
            <rect x="119" y="93" width="68" height="44" rx="5" fill="#e9f7f0"/>
            <circle cx="131" cy="107" r="5.5" fill="#2e9e70"/>
            <path d="m128.5 107 1.8 1.8 3.2-3.4" stroke="#ffffff" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="142" y="104" width="32" height="4" rx="2" fill="#b7e6d1"/>
            <rect x="126" y="116" width="48" height="4" rx="2" fill="#c4e8d6"/>
            <rect x="126" y="124" width="30" height="4" rx="2" fill="#c4e8d6"/>
            <path d="M104 148h98l9 9H95Z" fill="#ffffff" fill-opacity=".9"/>

            <!-- Meja -->
            <rect x="34" y="158" width="212" height="9" rx="4.5" fill="#0d4a34" fill-opacity=".35"/>
        </svg>
    </div>
</section>

<div class="stat-grid">
    <?php foreach ($statCards as $card): ?>
        <a href="<?= htmlspecialchars($card['href'], ENT_QUOTES, 'UTF-8') ?>" class="stat-card">
            <span class="stat-icon" style="background:<?= $card['bg'] ?>;color:<?= $card['fg'] ?>;">
                <?= $icons[$card['icon']] ?? '' ?>
            </span>
            <span class="stat-body">
                <span class="stat-label"><?= htmlspecialchars($card['label'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="stat-value"><?= number_format($card['value']) ?></span>
            </span>
        </a>
    <?php endforeach; ?>
</div>

<div class="dash-split">
    <!-- Grafik aktivitas ujian -->
    <section class="card dash-panel dash-chart" data-chart>
        <div class="chart-head">
            <div>
                <h2 class="chart-title">Aktivitas Ujian</h2>
                <p class="dash-sub">Sesi ujian yang dimulai per rentang waktu.</p>
            </div>
            <div class="chart-tabs" role="tablist" aria-label="Rentang waktu grafik">
                <?php foreach ($chartRanges as $key => $range): ?>
                    <button type="button" role="tab"
                            class="chart-tab<?= $key === $chartActive ? ' active' : '' ?>"
                            data-range="<?= $key ?>"
                            aria-selected="<?= $key === $chartActive ? 'true' : 'false' ?>"><?= $range['label'] ?></button>
                <?php endforeach; ?>
            </div>
        </div>

        <?php foreach ($chartRanges as $key => $range): ?>
            <?php
            $series = $chart[$key] ?? ['labels' => [], 'values' => [], 'total' => 0];
            $labels = $series['labels'] ?? [];
            $values = $series['values'] ?? [];
            $total = (int)($series['total'] ?? 0);
            $maxValue = $values === [] ? 0 : max($values);
            $lastIndex = count($values) - 1;
            ?>
            <div class="chart-series" data-series="<?= $key ?>"<?= $key === $chartActive ? '' : ' hidden' ?>>
                <div class="mini-bars<?= $total === 0 ? ' is-empty' : '' ?>">
                    <?php if ($total === 0): ?>
                        <span class="chart-empty is-shown">Belum ada sesi ujian pada rentang ini.</span>
                    <?php else: ?>
                        <?php foreach ($values as $i => $value): ?>
                            <?php
                            $value = (int)$value;
                            $height = $maxValue > 0 ? $value * 100 / $maxValue : 0;
                            $label = (string)($labels[$i] ?? '');
                            ?>
                            <div class="mini-bar"
                                 style="height:<?= max(2, round($height, 1)) ?>%;"
                                 title="<?= htmlspecialchars($label . ': ' . $value . ' sesi', ENT_QUOTES, 'UTF-8') ?>"></div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="mini-axis" aria-hidden="true">
                    <?php foreach ($labels as $i => $label): ?>
                        <?php $show = $i % $range['every'] === 0 || $i === $lastIndex; ?>
                        <span><?= $show ? htmlspecialchars((string)$label, ENT_QUOTES, 'UTF-8') : '' ?></span>
                    <?php endforeach; ?>
                </div>
                <p class="chart-foot">
                    Total <strong><?= number_format($total) ?></strong> sesi dimulai dalam <?= $range['caption'] ?>.
                    <?php if ($ongoing > 0): ?><strong><?= number_format($ongoing) ?></strong> sedang berlangsung.<?php endif; ?>
                </p>
            </div>
        <?php endforeach; ?>
    </section>

    <!-- Aktivitas terbaru dari log audit -->
    <section class="card dash-panel dash-activity">
        <div class="dash-panel-head">
            <div>
                <h2 class="chart-title">Aktivitas Terbaru</h2>
                <p class="dash-sub">Jejak tindakan pengguna terakhir.</p>
            </div>
            <a class="dash-link" href="/admin/audit">Log Aktivitas</a>
        </div>

        <?php if ($recentActivity === []): ?>
            <p class="dash-empty">Belum ada aktivitas tercatat.</p>
        <?php else: ?>
            <div class="activity-list">
                <?php foreach ($recentActivity as $row): ?>
                    <?php
                    $name = trim((string)($row['full_name'] ?? '')) ?: 'Sistem';
                    $action = (string)($row['action'] ?? '');
                    $actionLabel = $actionLabels[$action] ?? ucfirst(str_replace(['.', '_'], ' ', $action));
                    $entityType = (string)($row['entity_type'] ?? '');
                    $entityLabel = $entityLabels[$entityType] ?? ($entityType !== '' ? ucfirst(str_replace('_', ' ', $entityType)) : '');
                    $entityId = $row['entity_id'] !== null ? (int)$row['entity_id'] : null;
                    $tone = $roleTones[(string)($row['role'] ?? '')] ?? 'tone-sky';
                    ?>
                    <div class="activity-item">
                        <span class="activity-avatar <?= $tone ?>"><?= htmlspecialchars($initials($name), ENT_QUOTES, 'UTF-8') ?></span>
                        <div class="activity-main">
                            <div class="activity-name"><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="activity-meta">
                                <span><?= htmlspecialchars($actionLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if ($entityLabel !== ''): ?>
                                    <span class="activity-dot"></span>
                                    <span><?= htmlspecialchars($entityLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php if ($entityId !== null): ?><span class="activity-id">#<?= $entityId ?></span><?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <span class="activity-time"><?= htmlspecialchars($relativeTime($row['created_at'] ?? null), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php
$content = ob_get_clean();
$activeMenu = 'dashboard';
require dirname(__DIR__) . '/layouts/admin.php';
