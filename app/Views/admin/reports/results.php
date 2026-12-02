<?php
ob_start();
/**
 * @var array $rows
 * @var array $pagination
 * @var array $classes
 * @var array $subjects
 * @var array $filters
 * @var string $csrf
 */
?>
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
            </span>
            Hasil Ujian
        </h1>
        <p>Daftar nilai siswa yang telah menyelesaikan ujian.</p>
    </div>
    <div class="page-actions">
        <?php if (!empty($recapExams)): ?>
            <select class="filter-select" style="max-width:260px;" aria-label="Buka rekap nilai ujian"
                    onchange="if(this.value){window.location.href='/admin/exams/'+this.value+'/recap';}">
                <option value="">Buka Rekap Ujian…</option>
                <?php foreach ($recapExams as $re): ?>
                    <option value="<?= (int)$re['id'] ?>"><?= htmlspecialchars((string)$re['title'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <a href="/admin/reports/results/excel?<?= htmlspecialchars(http_build_query($filters), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-soft-success">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>
            Excel
        </a>
        <a href="/admin/reports/results/pdf?<?= htmlspecialchars(http_build_query($filters), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-soft-danger">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>
            PDF
        </a>
    </div>
</div>

<form method="get" action="/admin/reports/results" class="filter-card" data-auto-filter>
    <div class="filter-grid" style="grid-template-columns:minmax(220px,1.4fr) minmax(150px,1fr) minmax(150px,1fr);">
        <div class="search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
            <input type="text" name="search" value="<?= htmlspecialchars($filters['search'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Nama atau NISN..." aria-label="Cari siswa">
        </div>
        <select name="class_id" class="filter-select" aria-label="Filter kelas">
            <option value="">Semua Kelas</option>
            <?php foreach ($classes as $class): ?>
                <option value="<?= (int)$class['id'] ?>" <?= (string)$class['id'] === $filters['class_id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$class['name'], ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
        </select>
        <select name="subject_id" class="filter-select" aria-label="Filter mapel">
            <option value="">Semua Mapel</option>
            <?php foreach ($subjects as $subject): ?>
                <option value="<?= (int)$subject['id'] ?>" <?= (string)$subject['id'] === $filters['subject_id'] ? 'selected' : '' ?>><?= htmlspecialchars(\App\Support\SubjectLabel::of($subject['code'] ?? '', $subject['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="sr-only">Terapkan filter</button>
    </div>
</form>

<div class="table-card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 70px;">NO</th>
                    <th style="width: 260px;">SISWA</th>
                    <th>KELAS / JURUSAN</th>
                    <th>UJIAN</th>
                    <th style="width: 170px;">NILAI</th>
                    <th style="width: 150px;">WAKTU SELESAI</th>
                    <th style="width: 140px; text-align: right;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <span class="empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>
                                </span>
                                <h3>Belum Ada Hasil Ujian</h3>
                                <p>Belum ada hasil ujian.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php $rowNumber = ((int)$pagination['page'] - 1) * (int)$pagination['per_page']; ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><span class="row-index"><?= ++$rowNumber ?></span></td>
                            <td>
                                <div class="cell-title"><?= htmlspecialchars((string)$row['student_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="cell-sub">NIS <?= htmlspecialchars((string)$row['student_number'], ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td>
                                <div class="cell-title" style="font-size:13px;"><?= htmlspecialchars((string)($row['class_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="cell-sub"><?= htmlspecialchars((string)($row['major_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td>
                                <div class="cell-title" style="font-size:13px;"><?= htmlspecialchars((string)$row['exam_title'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="cell-sub upper"><?= htmlspecialchars((string)$row['subject_name'], ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td>
                                <?php
                                $score = $row['score'];
                                $maxScore = $row['max_score'];
                                $percent = ($score !== null && $maxScore !== null && (float)$maxScore > 0)
                                    ? ((float)$score / (float)$maxScore) * 100
                                    : null;
                                $scoreClass = $percent === null
                                    ? 'badge-neutral'
                                    : ($percent < 60 ? 'badge-danger' : ($percent < 75 ? 'badge-warning' : 'badge-success'));
                                $correct = $row['correct_count'] !== null ? (int)$row['correct_count'] : null;
                                $objectiveTotal = (int)($row['objective_total'] ?? 0);
                                ?>
                                <?php if ($score !== null): ?>
                                    <div style="display:flex;flex-direction:column;align-items:flex-start;gap:2px;">
                                        <span class="badge <?= $scoreClass ?>" style="font-size:12.5px;" title="Persentase nilai">
                                            <?= $percent !== null ? htmlspecialchars(number_format($percent, 1, ',', '.'), ENT_QUOTES, 'UTF-8') . '%' : '-' ?>
                                        </span>
                                        <span class="cell-sub"><?= htmlspecialchars(number_format((float)$score, 1, ',', '.'), ENT_QUOTES, 'UTF-8') ?> / <?= htmlspecialchars(number_format((float)($maxScore ?? 0), 1, ',', '.'), ENT_QUOTES, 'UTF-8') ?> poin</span>
                                        <?php if ($correct !== null): ?>
                                            <span class="cell-sub" title="Jumlah jawaban benar dari soal objektif (di luar esai)">Benar <?= $correct ?><?= $objectiveTotal > 0 ? '/' . $objectiveTotal : '' ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="cell-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="cell-muted">
                                <?php if (!empty($row['submitted_at'])): ?>
                                    <div><?= htmlspecialchars(\App\Core\LocalTime::format((string)$row['submitted_at'], 'd M Y'), ENT_QUOTES, 'UTF-8') ?></div>
                                    <div><?= htmlspecialchars(\App\Core\LocalTime::format((string)$row['submitted_at'], 'H:i'), ENT_QUOTES, 'UTF-8') ?> WIB</div>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="row-actions" style="justify-content:flex-end;">
                                    <?php $hasEssay = (int)($row['question_total'] ?? 0) > (int)($row['objective_total'] ?? 0); ?>
                                    <?php if ($hasEssay): ?>
                                        <a href="/admin/sessions/<?= (int)$row['session_id'] ?>/grading" class="btn btn-secondary btn-sm">Koreksi Esai</a>
                                    <?php else: ?>
                                        <a href="/admin/exams/<?= (int)$row['exam_id'] ?>/recap" class="btn btn-secondary btn-sm">Rekap</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$resultQs = array_filter([
    'search' => $filters['search'],
    'class_id' => $filters['class_id'],
    'subject_id' => $filters['subject_id'],
], static fn($v): bool => $v !== null && $v !== '');
?>
<?php if ($pagination['last_page'] > 1): ?>
    <div class="exam-pagination">
        <span>Halaman <?= (int)$pagination['page'] ?> dari <?= (int)$pagination['last_page'] ?> &bull; <?= (int)$pagination['total'] ?> hasil</span>
        <div class="pagination-links">
            <?php if ($pagination['page'] > 1): ?>
                <a class="page-link" href="?<?= htmlspecialchars(http_build_query(['page' => $pagination['page'] - 1] + $resultQs), ENT_QUOTES, 'UTF-8') ?>" aria-label="Halaman sebelumnya">&lsaquo;</a>
            <?php endif; ?>
            <?php if ($pagination['page'] < $pagination['last_page']): ?>
                <a class="page-link" href="?<?= htmlspecialchars(http_build_query(['page' => $pagination['page'] + 1] + $resultQs), ENT_QUOTES, 'UTF-8') ?>" aria-label="Halaman berikutnya">&rsaquo;</a>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php
$content = ob_get_clean();
$activeMenu = 'results';
require dirname(__DIR__, 2) . '/layouts/admin.php';
