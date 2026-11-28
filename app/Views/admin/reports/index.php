<?php
ob_start();
/**
 * @var string $type  "results" | "analysis"
 * @var array $exams
 * @var array $pagination
 * @var string $csrf
 */
$isResults = ($type ?? 'results') === 'results';
$pageTitle = $isResults ? 'Hasil Ujian' : 'Analisis Soal';
$pageIntro = $isResults
    ? 'Pilih ujian untuk melihat rekapitulasi nilai dan mengunduh laporan PDF.'
    : 'Pilih ujian untuk melihat analisis butir soal dan tingkat kesukaran.';
?>
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 20V10M12 20V4M6 20v-6"/></svg>
            </span>
            <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>
        </h1>
        <p><?= htmlspecialchars($pageIntro, ENT_QUOTES, 'UTF-8') ?></p>
    </div>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 70px;">NO</th>
                    <th>UJIAN &amp; MATA PELAJARAN</th>
                    <th style="width: 190px;">JADWAL DIBUKA</th>
                    <th style="width: 130px;">STATUS</th>
                    <th style="width: 150px;">PESERTA SELESAI</th>
                    <th style="width:68px; text-align: right;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($exams)): ?>
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <span class="empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>
                                </span>
                                <h3>Belum Ada Ujian</h3>
                                <p>Buat jadwal ujian terlebih dahulu untuk melihat laporan.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
<?php $offset = ($pagination['page'] - 1) * 20; ?>
                    <?php foreach ($exams as $idx => $e): ?>
                        <?php $status = (string)$e['status']; ?>
                        <tr>
                            <td><span class="row-index"><?= $offset + $idx + 1 ?></span></td>
                            <td>
                                <span class="cell-title"><?= htmlspecialchars((string)$e['title'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="cell-sub"><?= htmlspecialchars((string)$e['subject_name'], ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td class="cell-muted"><?= htmlspecialchars((new \DateTimeImmutable((string)$e['opens_at'], new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('Asia/Jakarta'))->format('d M Y H:i'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <span class="badge <?= $status === 'published' ? 'badge-success' : ($status === 'draft' ? 'badge-warning' : 'badge-neutral') ?>">
                                    <?= htmlspecialchars(strtoupper($status), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="cell-muted"><?= (int)$e['submitted_count'] ?> siswa</td>
                            <td style="text-align:right;">
                                <a href="/admin/exams/<?= (int)$e['id'] ?>/<?= $isResults ? 'recap' : 'analysis' ?>" class="icon-link neutral" data-tip="<?= $isResults ? 'Lihat rekap' : 'Lihat analisis' ?>" aria-label="<?= $isResults ? 'Lihat rekap' : 'Lihat analisis' ?>">
                                    <?php if ($isResults): ?>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>
                                    <?php else: ?>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M8 17v-5M13 17V7M18 17v-8"/></svg>
                                    <?php endif; ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($pagination['last_page'] > 1): ?>
    <div class="exam-pagination">
        <span>Halaman <?= (int)$pagination['page'] ?> dari <?= (int)$pagination['last_page'] ?> &bull; <?= (int)$pagination['total'] ?> ujian</span>
        <div class="pagination-links">
            <?php if ($pagination['page'] > 1): ?>
                <a class="page-link" href="?<?= htmlspecialchars(http_build_query(['page' => $pagination['page'] - 1]), ENT_QUOTES, 'UTF-8') ?>" aria-label="Halaman sebelumnya">&lsaquo;</a>
            <?php endif; ?>
            <?php if ($pagination['page'] < $pagination['last_page']): ?>
                <a class="page-link" href="?<?= htmlspecialchars(http_build_query(['page' => $pagination['page'] + 1]), ENT_QUOTES, 'UTF-8') ?>" aria-label="Halaman berikutnya">&rsaquo;</a>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php
$content = ob_get_clean();
$activeMenu = $isResults ? 'results' : 'analysis';
require dirname(__DIR__, 2) . '/layouts/admin.php';
