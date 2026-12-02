<?php
/**
 * Field form jadwal ujian (dipakai halaman create, modal di halaman index, dan halaman edit).
 *
 * @var array $subjects
 * @var array $classes
 * @var array|null $exam
 * @var bool $locked
 */
$exam = $exam ?? null;
$locked = $locked ?? false;
$publishedLocked = $publishedLocked ?? false;
$hardLocked = $hardLocked ?? $locked;
$prefix = (string)($fieldPrefix ?? 'exam');
$isEdit = is_array($exam);
$defaultOpens = $defaultOpens ?? ($isEdit ? \App\Core\LocalTime::format((string)$exam['opens_at'], 'Y-m-d\TH:i') : date('Y-m-d\TH:00'));
$defaultCloses = $defaultCloses ?? ($isEdit ? \App\Core\LocalTime::format((string)$exam['closes_at'], 'Y-m-d\TH:i') : date('Y-m-d\TH:00', strtotime('+7 days')));
$defaultTolerance = $isEdit ? max(0, (int)($exam['late_tolerance_minutes'] ?? 0)) : 15;
$toleranceMin = $publishedLocked ? $defaultTolerance : 0;
$activeClassIds = $isEdit ? array_map('intval', (array)($exam['class_ids'] ?? [])) : [];
$disabled = $hardLocked ? 'disabled' : '';
$structuralDisabled = ($hardLocked || $publishedLocked) ? 'disabled' : '';
?>
<div class="exam-form-grid" data-exam-form="<?= $isEdit ? 'edit' : 'create' ?>">
<div class="form-section">
    <div class="section-head">
        <h2>Informasi Ujian</h2>
    </div>

    <div class="form-panel">
        <div class="grid-2">
            <div class="field">
                <label class="field-label" for="<?= $prefix ?>_title">Judul Ujian <span style="color:var(--danger)">*</span></label>
                <input type="text" id="<?= $prefix ?>_title" name="title" class="form-control" value="<?= $isEdit ? htmlspecialchars((string)$exam['title'], ENT_QUOTES, 'UTF-8') : '' ?>" placeholder="Misal: Penilaian Akhir Semester Matematika X" required <?= $structuralDisabled ?>>
            </div>
            <div class="field">
                <label class="field-label" for="<?= $prefix ?>_subject_id">Mata Pelajaran <span style="color:var(--danger)">*</span></label>
                <select id="<?= $prefix ?>_subject_id" name="subject_id" class="form-control" required <?= $structuralDisabled ?>>
                    <?php if (!$isEdit): ?>
                        <option value="">-- Pilih Mata Pelajaran --</option>
                    <?php endif; ?>
                    <?php
                    $subjectOptionsSelected = $isEdit ? (int)$exam['subject_id'] : null;
                    require dirname(__DIR__, 1) . '/subjects/_subject_options.php';
                    ?>
                </select>
            </div>
        </div>
    </div>
</div>

<div class="form-section">
    <div class="section-head">
        <h2>Jadwal &amp; Durasi</h2>
    </div>

    <div class="form-panel">
        <div class="grid-3">
            <div class="field">
                <label class="field-label" for="<?= $prefix ?>_opens_at">Waktu Buka <span style="color:var(--danger)">*</span></label>
                <input type="datetime-local" id="<?= $prefix ?>_opens_at" name="opens_at" class="form-control" value="<?= htmlspecialchars($defaultOpens, ENT_QUOTES, 'UTF-8') ?>" required <?= $structuralDisabled ?>>
            </div>
            <div class="field">
                <label class="field-label" for="<?= $prefix ?>_closes_at">Waktu Tutup <span style="color:var(--danger)">*</span></label>
                <input type="datetime-local" id="<?= $prefix ?>_closes_at" name="closes_at" class="form-control" value="<?= htmlspecialchars($defaultCloses, ENT_QUOTES, 'UTF-8') ?>" min="<?= $publishedLocked ? htmlspecialchars($defaultCloses, ENT_QUOTES, 'UTF-8') : '' ?>" required <?= $hardLocked ? 'disabled' : '' ?>>
            </div>
            <div class="field">
                <label class="field-label" for="<?= $prefix ?>_duration_minutes">Durasi (Menit) <span style="color:var(--danger)">*</span></label>
                <input type="number" id="<?= $prefix ?>_duration_minutes" name="duration_minutes" class="form-control" value="<?= $isEdit ? (int)$exam['duration_minutes'] : 60 ?>" min="1" max="600" required <?= $structuralDisabled ?>>
            </div>
        </div>
        <div class="grid-2" style="margin-top:14px;">
            <div class="field mb-0">
                <label class="field-label" for="<?= $prefix ?>_late_tolerance_minutes">Toleransi Keterlambatan (Menit)</label>
                <input type="number" id="<?= $prefix ?>_late_tolerance_minutes" name="late_tolerance_minutes" class="form-control" value="<?= $defaultTolerance ?>" min="<?= $toleranceMin ?>" max="60" <?= $hardLocked ? 'disabled' : '' ?>>
                <div style="font-size:12px;color:var(--ink-500);margin-top:5px;">
                    Batas tambahan setelah Waktu Tutup untuk mulai ujian. Umumnya 15&ndash;30 menit; 0 = tanpa toleransi.<?= $publishedLocked ? ' Ujian terbit hanya boleh ditambah.' : '' ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="form-section">
    <div class="section-head">
        <h2>Pengaturan Ujian</h2>
    </div>

    <div class="form-panel">
        <div class="check-inline-grid check-inline-grid--compact">
            <label class="check-inline">
                <input type="checkbox" name="randomize_questions" value="1" <?= (!$isEdit || (int)$exam['randomize_questions'] === 1) ? 'checked' : '' ?> <?= $structuralDisabled ?>>
                <span>Acak Urutan Soal</span>
            </label>
            <label class="check-inline">
                <input type="checkbox" name="randomize_options" value="1" <?= (!$isEdit || (int)$exam['randomize_options'] === 1) ? 'checked' : '' ?> <?= $structuralDisabled ?>>
                <span>Acak Urutan Pilihan</span>
            </label>
            <label class="check-inline">
                <input type="checkbox" name="show_result" value="1" <?= ($isEdit && (int)$exam['show_result'] === 1) ? 'checked' : '' ?> <?= $structuralDisabled ?>>
                <span>Tampilkan Nilai</span>
            </label>
            <label class="check-inline">
                <input type="checkbox" name="proctor_camera" value="1" <?= ($isEdit && (int)($exam['proctor_camera'] ?? 0) === 1) ? 'checked' : '' ?> <?= $structuralDisabled ?>>
                <span>Kamera Pengawasan</span>
            </label>
            <label class="check-inline">
                <input type="checkbox" name="is_practice" value="1" <?= ($isEdit && (int)($exam['is_practice'] ?? 0) === 1) ? 'checked' : '' ?> <?= $structuralDisabled ?>>
                <span>Mode Latihan</span>
            </label>
        </div>
    </div>
</div>

<div class="form-section">
    <div class="section-head">
        <h2>Batas Integritas</h2>
    </div>

    <div class="form-panel">
        <div class="grid-2">
            <div class="field mb-0">
                <label class="field-label" for="<?= $prefix ?>_max_tab_warnings">Maks. Peringatan Pindah Tab</label>
                <input type="number" id="<?= $prefix ?>_max_tab_warnings" name="max_tab_warnings" class="form-control" value="<?= $isEdit ? (int)$exam['max_tab_warnings'] : 3 ?>" min="1" max="20" required <?= $structuralDisabled ?>>
            </div>
            <div class="field mb-0">
                <label class="field-label" for="<?= $prefix ?>_max_attempts">Maks. Percobaan (Remedial)</label>
                <input type="number" id="<?= $prefix ?>_max_attempts" name="max_attempts" class="form-control" value="<?= $isEdit ? (int)($exam['max_attempts'] ?? 1) : 1 ?>" min="1" max="10" required <?= $structuralDisabled ?>>
            </div>
        </div>
    </div>
</div>

<div class="form-section">
    <div class="section-head">
        <h2>Kelas Peserta</h2>
    </div>

    <div class="form-panel">
        <?php if (empty($classes)): ?>
            <div class="empty-state" style="padding:12px 10px;">
                <h3>Belum Ada Kelas Aktif</h3>
                <p>Tambahkan kelas melalui menu Master Kelas.</p>
                <a href="/admin/classes" class="btn btn-primary btn-sm">Tambah Kelas</a>
            </div>
        <?php else: ?>
            <div class="check-inline-grid check-inline-grid--scroll">
                <?php foreach ($classes as $class): ?>
                    <label class="check-inline">
                        <input type="checkbox" name="class_ids[]" value="<?= (int)$class['id'] ?>" <?= $isEdit && in_array((int)$class['id'], $activeClassIds, true) ? 'checked' : '' ?> <?= $structuralDisabled ?>>
                        <span><?= htmlspecialchars((string)$class['name'] . (isset($class['is_active']) && (int)$class['is_active'] !== 1 ? ' (nonaktif)' : ''), ENT_QUOTES, 'UTF-8') ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
</div>
<script>
(function () {
    'use strict';
    /* Waktu Tutup dihitung otomatis = Waktu Buka + Durasi. Saat form create
       dihitung ulang saat dimuat; saat edit hanya saat Buka/Durasi diubah
       (nilai jendela yang sudah tersimpan tidak berubah sampai disentuh). */
    document.querySelectorAll('.exam-form-grid').forEach(function (grid) {
        if (grid.dataset.timeCalc === '1') {
            return;
        }
        grid.dataset.timeCalc = '1';
        var form = grid.closest('form');
        if (!form) {
            return;
        }
        var opens = form.querySelector('input[name="opens_at"]');
        var closes = form.querySelector('input[name="closes_at"]');
        var dur = form.querySelector('input[name="duration_minutes"]');
        if (!opens || !closes || !dur) {
            return;
        }
        function recalc() {
            if (!opens.value || !dur.value) {
                return;
            }
            var mins = parseInt(dur.value, 10);
            if (!mins || mins < 1) {
                return;
            }
            var t = new Date(opens.value);
            if (isNaN(t.getTime())) {
                return;
            }
            t.setMinutes(t.getMinutes() + mins);
            var pad = function (n) { return (n < 10 ? '0' : '') + n; };
            closes.value = t.getFullYear() + '-' + pad(t.getMonth() + 1) + '-' + pad(t.getDate())
                + 'T' + pad(t.getHours()) + ':' + pad(t.getMinutes());
        }
        if (grid.dataset.examForm === 'create') {
            recalc();
        }
        opens.addEventListener('change', recalc);
        dur.addEventListener('input', recalc);
    });
})();
</script>
