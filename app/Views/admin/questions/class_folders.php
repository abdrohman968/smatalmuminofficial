<?php
ob_start();
/**
 * @var array $user
 * @var array $subject
 * @var array<int, array<string, mixed>> $classGroups
 */
$classGroups = is_array($classGroups ?? null) ? $classGroups : [];

$totalQuestions = 0;
$totalActive = 0;
$filledClasses = 0;
foreach ($classGroups as $group) {
    $questionCount = (int)($group['question_count'] ?? 0);
    $totalQuestions += $questionCount;
    $totalActive += (int)($group['active_count'] ?? 0);
    if ($questionCount > 0) {
        $filledClasses++;
    }
}

$subjectMeta = array_values(array_filter([
    trim((string)($subject['code'] ?? '')),
    trim((string)($subject['major_name'] ?? '')),
    trim((string)($subject['class_name'] ?? '')),
], static fn(string $value): bool => $value !== ''));

$subjectId = (int)($subject['id'] ?? 0);
?>
<div class="page-head question-page-head">
    <div class="page-title">
        <a href="/admin/questions" class="back-link">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            Bank Soal
        </a>
        <h1><?= htmlspecialchars((string)$subject['name'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p>
            <?= $subjectMeta !== [] ? htmlspecialchars(implode(' • ', $subjectMeta), ENT_QUOTES, 'UTF-8') . ' - ' : '' ?>
            Pilih sub folder kelas untuk melihat daftar soalnya.
        </p>
    </div>
    <div class="page-actions">
        <a href="/admin/questions/import?subject_id=<?= $subjectId ?>" class="btn btn-emerald">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
            Import Soal
        </a>
        <a href="/admin/questions/export?subject_id=<?= $subjectId ?>" class="btn btn-soft-info">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/></svg>
            Ekspor Semua
        </a>
        <a href="/admin/questions/create?subject_id=<?= $subjectId ?>" class="btn btn-primary">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
            Buat Soal Baru
        </a>
    </div>
</div>

<div class="subject-summary">
    <div class="subject-summary-item">
        <span class="subject-summary-label">Total soal</span>
        <strong><?= $totalQuestions ?></strong>
    </div>
    <div class="subject-summary-item">
        <span class="subject-summary-label">Soal aktif</span>
        <strong><?= $totalActive ?></strong>
    </div>
    <div class="subject-summary-item">
        <span class="subject-summary-label">Sub folder terisi</span>
        <strong><?= $filledClasses ?>/<?= count($classGroups) ?></strong>
    </div>
    <a class="subject-summary-link" href="/admin/questions?subject_id=<?= $subjectId ?>&amp;class_id=all">
        Lihat semua soal
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
    </a>
</div>

<form method="get" action="/admin/questions" class="class-picker" data-auto-filter>
    <input type="hidden" name="subject_id" value="<?= $subjectId ?>">
    <label for="classPicker">Pilih Kelas</label>
    <select id="classPicker" name="class_id" class="filter-select" aria-label="Pilih Kelas">
        <option value="all">Semua Kelas</option>
        <?php foreach ($classGroups as $group): ?>
            <?php
            $groupId = (int)($group['class_id'] ?? 0);
            $groupLabel = trim((string)($group['class_name'] ?? '')) ?: 'Umum (Tanpa Kelas)';
            ?>
            <option value="<?= $groupId ?>"><?= htmlspecialchars($groupLabel, ENT_QUOTES, 'UTF-8') ?></option>
        <?php endforeach; ?>
    </select>
</form>

<?php if ($classGroups === []): ?>
    <div class="table-card">
        <div class="empty-state" style="padding:56px 20px;">
            <h3>Belum Ada Sub Folder</h3>
            <p>Tambahkan kelas terlebih dahulu agar soal dapat dikelompokkan.</p>
            <a href="/admin/classes" class="btn btn-primary btn-sm">Buka Data Kelas</a>
        </div>
    </div>
<?php else: ?>
    <div class="table-card class-folder-card">
        <div class="table-heading">
            <div>
                <h2>Sub Folder Soal per Kelas</h2>
                <p>Klik nama kelas untuk membuka daftar soal. Tombol Tambah Soal langsung memilih kelas tersebut.</p>
            </div>
        </div>
        <div class="table-responsive">
            <table class="data-table class-folder-table">
                <thead>
                    <tr>
                        <th scope="col">Sub Folder</th>
                        <th scope="col" class="is-num">Jumlah Soal</th>
                        <th scope="col" class="is-num">Aktif</th>
                        <th scope="col">Diperbarui</th>
                        <th scope="col" class="is-actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($classGroups as $group): ?>
                        <?php
                        $classId = (int)($group['class_id'] ?? 0);
                        $classLabel = trim((string)($group['class_name'] ?? '')) ?: 'Umum (Tanpa Kelas)';
                        $questionCount = (int)($group['question_count'] ?? 0);
                        $activeCount = (int)($group['active_count'] ?? 0);
                        $lastUpdated = trim((string)($group['last_updated'] ?? ''));
                        $updatedLabel = $lastUpdated !== ''
                            ? date('d/m/Y', strtotime($lastUpdated))
                            : 'Belum ada soal';

                        $listUrl = '/admin/questions?subject_id=' . $subjectId . '&class_id=' . $classId;
                        $addUrl = '/admin/questions/create?subject_id=' . $subjectId . '&class_id=' . $classId;
                        $importUrl = '/admin/questions/import?subject_id=' . $subjectId . '&class_id=' . $classId;
                        ?>
                        <tr>
                            <td data-label="Sub Folder">
                                <div class="class-folder-name">
                                    <span class="class-folder-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/></svg>
                                    </span>
                                    <div>
                                        <a href="<?= htmlspecialchars($listUrl, ENT_QUOTES, 'UTF-8') ?>" class="class-folder-link">
                                            <?= htmlspecialchars($classLabel, ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                        <?php if ($questionCount === 0): ?>
                                            <span class="class-folder-note">Kosong</span>
                                        <?php else: ?>
                                            <span class="class-folder-note"><?= $questionCount - $activeCount ?> nonaktif</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Jumlah Soal" class="is-num">
                                <strong class="class-folder-count"><?= $questionCount ?></strong>
                            </td>
                            <td data-label="Aktif" class="is-num">
                                <span class="class-folder-active"><?= $activeCount ?></span>
                            </td>
                            <td data-label="Diperbarui" class="class-folder-updated"><?= htmlspecialchars($updatedLabel, ENT_QUOTES, 'UTF-8') ?></td>
                            <td data-label="Aksi" class="is-actions">
                                <div class="class-folder-actions">
                                    <a class="btn btn-secondary btn-sm" href="<?= htmlspecialchars($listUrl, ENT_QUOTES, 'UTF-8') ?>">Lihat Soal</a>
                                    <a class="btn btn-primary btn-sm" href="<?= htmlspecialchars($addUrl, ENT_QUOTES, 'UTF-8') ?>">Tambah Soal</a>
                                    <a class="btn btn-emerald btn-sm" href="<?= htmlspecialchars($importUrl, ENT_QUOTES, 'UTF-8') ?>">Import</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php
$content = ob_get_clean();
$activeMenu = 'questions';
require dirname(__DIR__, 2) . '/layouts/admin.php';
