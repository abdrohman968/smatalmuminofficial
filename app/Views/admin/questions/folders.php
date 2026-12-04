<?php
ob_start();
/**
 * @var array $user
 * @var array $folders
 * @var array $subjects
 * @var array $classes
 * @var array $filters
 * @var array<string, string> $groupLabels
 * @var string $csrf
 */
$isAdmin = (string)($user['role'] ?? '') === 'admin';
$hasFilter = trim((string)($filters['search'] ?? '')) !== ''
    || (int)($filters['mapel_id'] ?? 0) > 0
    || (int)($filters['class_id'] ?? 0) > 0
    || (string)($filters['group'] ?? '') !== '';

$typeAbbr = [
    'single_choice' => 'PG',
    'multiple_choice' => 'PGK',
    'true_false' => 'BS',
    'matching' => 'Jodoh',
    'short_answer' => 'Isian',
    'essay' => 'Esai',
];
?>
<div class="page-head folder-page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
            </span>
            Bank Soal
        </h1>
        <p><?= $isAdmin
            ? 'Pilih mata pelajaran untuk mengelola bank soal.'
            : 'Bank soal mata pelajaran yang Anda ampu.' ?></p>
    </div>
    <div class="page-actions">
        <a href="/admin/questions/create" class="btn btn-primary">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Soal Baru
        </a>
    </div>
</div>

<form method="get" action="/admin/questions" class="filter-card folder-filter-card" data-auto-filter>
    <div class="filter-grid folder-filter-grid">
        <div class="search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
            <input type="text" name="search" placeholder="Cari nama mata pelajaran..." aria-label="Cari nama mata pelajaran" value="<?= htmlspecialchars((string)($filters['search'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <select name="group" class="filter-select" aria-label="Filter grup kurikulum">
            <option value="">Semua Grup</option>
            <?php foreach ($groupLabels as $groupKey => $groupLabel): ?>
                <option value="<?= htmlspecialchars((string)$groupKey, ENT_QUOTES, 'UTF-8') ?>" <?= (string)($filters['group'] ?? '') === (string)$groupKey ? 'selected' : '' ?>>
                    <?= htmlspecialchars($groupLabel, ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="mapel_id" class="filter-select" aria-label="Filter mata pelajaran">
            <option value="">Semua Mapel</option>
            <?php
            $subjectOptionsSelected = (int)($filters['mapel_id'] ?? 0);
            require dirname(__DIR__, 1) . '/subjects/_subject_options.php';
            ?>
        </select>
        <select name="class_id" class="filter-select" aria-label="Filter kelas">
            <option value="">Semua Kelas</option>
            <?php foreach (($classOptions ?? []) as $opt): ?>
                <option value="<?= (int)$opt['value'] ?>" <?= (int)($filters['class_id'] ?? 0) > 0 && in_array((int)($filters['class_id'] ?? 0), $opt['ids'], true) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($opt['label'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="sr-only">Terapkan filter</button>
    </div>
</form>

<?php if (empty($folders)): ?>
    <div class="table-card">
        <div class="empty-state">
            <span class="empty-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/></svg>
            </span>
            <?php if ($hasFilter): ?>
                <h3>Mata Pelajaran Tidak Ditemukan</h3>
                <p>Tidak ada mata pelajaran aktif yang cocok dengan kata kunci atau filter yang dipilih.</p>
            <?php else: ?>
                <h3>Belum Ada Mata Pelajaran Aktif</h3>
                <p>Tambahkan mata pelajaran terlebih dahulu agar folder Bank Soal dapat digunakan.</p>
                <a href="/admin/subjects" class="btn btn-primary btn-sm">Buka Mata Pelajaran</a>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div class="subject-cards">
        <?php foreach ($folders as $folder): ?>
            <?php
            $folderId = (int)($folder['id'] ?? 0);
            $questionCount = (int)($folder['question_count'] ?? 0);
            $classLabel = trim((string)($folder['class_name'] ?? '')) ?: 'Semua Kelas';
            $teacherNames = array_values(array_filter(array_map(
                'trim',
                explode('|', (string)($folder['teacher_names'] ?? ''))
            )));
            $teacherDisplay = $teacherNames === [] ? 'Belum ditugaskan' : implode(', ', $teacherNames);
            $teacherShort = $teacherDisplay;
            if (count($teacherNames) > 1) {
                $teacherShort = $teacherNames[0] . ' +' . (count($teacherNames) - 1) . ' guru';
            }

            $createdRaw = (string)($folder['first_question_at'] ?? '');
            $createdLabel = $createdRaw !== ''
                ? date('d M Y - H:i', strtotime($createdRaw))
                : '-';
            $activeCount = (int)($folder['active_count'] ?? 0);

            $availableTypes = [];
            foreach (\App\Support\QuestionTypes::ALL as $type) {
                $typeCount = (int)($folder[$type . '_count'] ?? 0);
                if ($typeCount <= 0) {
                    continue;
                }
                $availableTypes[] = [
                    'abbr' => $typeAbbr[$type] ?? \App\Support\QuestionTypes::shortLabel($type),
                    'label' => \App\Support\QuestionTypes::label($type),
                    'count' => $typeCount,
                ];
            }

            $detailUrl = '/admin/questions?subject_id=' . $folderId;
            $folderCode = trim((string)($folder['code'] ?? ''));
            $folderName = trim((string)($folder['name'] ?? ''));
            $folderCodeAddsInfo = \App\Support\SubjectLabel::differs($folderCode, $folderName);
            $folderLabel = $folderName === '' || $folderCodeAddsInfo ? $folderCode : $folderName;
            if ($folderLabel === '') {
                $folderLabel = 'Mapel';
            }
            ?>
            <article class="subject-card">
                <div class="subject-card-head">
                    <a class="subject-card-code" href="<?= $detailUrl ?>" title="Buka bank soal <?= htmlspecialchars($folderLabel, ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($folderLabel, ENT_QUOTES, 'UTF-8') ?>
                    </a>
                    <span class="subject-card-count"><?= $questionCount ?> soal</span>
                    <?php if ($isAdmin): ?>
                        <div class="subject-card-tools">
                            <a class="subject-card-tool is-edit"
                               href="/admin/subjects?search=<?= rawurlencode((string)($folder['code'] ?? '')) ?>"
                               title="Kelola mata pelajaran" aria-label="Kelola mata pelajaran <?= htmlspecialchars((string)($folder['code'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                            </a>
                            <form method="post"
                                  action="/admin/subjects/<?= $folderId ?>/delete"
                                  data-confirm="Hapus mapel <?= htmlspecialchars((string)($folder['code'] ?? ''), ENT_QUOTES, 'UTF-8') ?>? Mapel yang masih dipakai soal atau ujian tidak akan terhapus."
                                  data-confirm-title="Hapus Mata Pelajaran?"
                                  data-confirm-ok="Hapus">
                                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="subject-card-tool is-delete"
                                        title="Hapus mata pelajaran" aria-label="Hapus mata pelajaran <?= htmlspecialchars((string)($folder['code'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="subject-card-body">
                    <div class="subject-card-row">
                        <span class="subject-card-label">Guru Mapel</span>
                        <span class="subject-card-value"<?= $teacherNames === [] ? ' style="color:var(--ink-400);font-weight:500;"' : '' ?> title="<?= htmlspecialchars($teacherDisplay, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($teacherShort, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="subject-card-row">
                        <span class="subject-card-label"><?= $folderCodeAddsInfo ? 'Mapel' : 'Kelompok' ?></span>
                        <span class="subject-card-value">
                            <?php if ($folderCodeAddsInfo): ?>
                                <?= htmlspecialchars($folderName, ENT_QUOTES, 'UTF-8') ?>
                            <?php endif; ?>
                            <?php
                            $folderGroup = \App\Core\SubjectGroup::normalize($folder['curriculum_group'] ?? null);
                            $folderGroupBadge = $folderGroup === \App\Core\SubjectGroup::PESANTREN ? 'badge-warning' : 'badge-success';
                            ?>
                            <span class="badge <?= $folderGroupBadge ?>"><?= htmlspecialchars($groupLabels[$folderGroup], ENT_QUOTES, 'UTF-8') ?></span>
                        </span>
                    </div>
                    <div class="subject-card-row">
                        <span class="subject-card-label">Kelas</span>
                        <span class="subject-card-value"><?= htmlspecialchars($classLabel, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="subject-card-row">
                        <span class="subject-card-label">Tipe</span>
                        <span class="subject-card-value">
                            <?php if ($availableTypes !== []): ?>
                                <span class="subject-type-line">
                                    <?php foreach ($availableTypes as $available): ?>
                                        <span class="subject-type-item" title="<?= htmlspecialchars($available['label'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($available['abbr'], ENT_QUOTES, 'UTF-8') ?>:
                                            <strong><?= (int)$available['count'] ?></strong>
                                        </span>
                                    <?php endforeach; ?>
                                </span>
                            <?php else: ?>
                                <span class="is-muted" style="color:var(--ink-400);font-weight:600;">Belum ada soal</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="subject-card-row">
                        <span class="subject-card-label">Dibuat</span>
                        <span class="subject-card-value"><?= htmlspecialchars($createdLabel, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="subject-card-row">
                        <span class="subject-card-label">Status</span>
                        <span class="subject-card-value">
                            <?php if ($activeCount > 0): ?>
                                <span class="badge badge-success">Aktif &middot; <?= $activeCount ?> soal</span>
                            <?php else: ?>
                                <span class="badge badge-warning">Belum aktif</span>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>

                <div class="subject-card-footer">
                    <div class="subject-card-buttons">
                        <a class="subject-card-btn is-import" href="/admin/questions/import?subject_id=<?= $folderId ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
                            Import Soal
                        </a>
                        <a class="subject-card-btn is-open" href="<?= $detailUrl ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            Lihat/Edit Soal
                        </a>
                    </div>
                    <a class="subject-card-btn subject-card-download" href="/admin/questions/export?subject_id=<?= $folderId ?>">
                        <span class="subject-card-download-title">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
                            Download Soal Untuk Siswa
                        </span>
                        <small>untuk keperluan ujian kertas</small>
                    </a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php
$content = ob_get_clean();
$activeMenu = 'questions';
require dirname(__DIR__, 2) . '/layouts/admin.php';
