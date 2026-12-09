<?php
ob_start();
/**
 * @var array $schedule
 * @var array $pagination
 * @var array $students
 * @var array $typeOptions
 * @var array $surahs
 * @var array $juzStarts
 * @var string $csrf
 */
$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$typeLabels = ['setoran' => 'Setoran', 'murojaah' => "Muroja'ah", 'ujian' => 'Ujian'];
$statusLabels = [
    'draft' => ['Draf', 'background:#f1f5f9;color:#475569;border-color:#e2e8f0;'],
    'published' => ['Terbit', 'background:#ecfdf5;color:#047857;border-color:#c7f0dc;'],
    'done' => ['Selesai', 'background:#eff6ff;color:#1d4ed8;border-color:#dbeafe;'],
    'cancelled' => ['Dibatalkan', 'background:#fef2f2;color:#b91c1c;border-color:#fbd5d5;'],
];
$recordStatus = [
    'pending' => ['Menunggu', 'background:#fffbeb;color:#b45309;border-color:#fdecc0;'],
    'verified' => ['Terverifikasi', 'background:#ecfdf5;color:#047857;border-color:#c7f0dc;'],
    'rejected' => ['Ditolak', 'background:#fef2f2;color:#b91c1c;border-color:#fbd5d5;'],
];
[$scheduleStatusLabel, $scheduleStatusStyle] = $statusLabels[(string)$schedule['status']] ?? [(string)$schedule['status'], ''];
$verifiedCount = 0;
$pendingCount = 0;
foreach ($pagination['data'] as $row) {
    if ((string)$row['status'] === 'verified') {
        $verifiedCount++;
    } elseif ((string)$row['status'] === 'pending') {
        $pendingCount++;
    }
}
?>
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
            </span>
            <?= $e($schedule['title']) ?>
        </h1>
        <p>
            <?= $e(date('l, d F Y H:i', strtotime((string)$schedule['scheduled_at']))) ?> WIB
            &middot; <?= $e($schedule['location'] ?: 'Lokasi belum diisi') ?>
        </p>
    </div>
    <div class="page-actions">
        <a href="/admin/tasmi/jadwal" class="btn btn-secondary">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            Kembali
        </a>
        <button type="button" class="btn btn-primary" data-modal-open="modalCreateTasmi">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
            Catat Hasil
        </button>
    </div>
</div>

<div class="stats-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-bottom:18px;">
    <div class="stat-card">
        <span class="stat-icon tone-green">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="m5 13 4 4L19 7"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Terverifikasi</span>
            <span class="stat-value"><?= $verifiedCount ?></span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-amber">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4l3 2"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Menunggu</span>
            <span class="stat-value"><?= $pendingCount ?></span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-blue">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Kelas</span>
            <span class="stat-value" style="font-size:17px;"><?= $e($schedule['class_name'] ?? 'Semua kelas') ?></span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-violet">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m16 11 2 2 4-4"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Guru Penilai</span>
            <span class="stat-value" style="font-size:17px;"><?= $e($schedule['examiner_name'] ?? 'Belum ditentukan') ?></span>
        </span>
    </div>
</div>

<div class="info-note" style="margin-bottom:18px;">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
    <div>
        Status jadwal: <span class="badge" style="<?= $e($scheduleStatusStyle) ?>"><?= $e($scheduleStatusLabel) ?></span>
        &middot; <?= (int)$schedule['is_public'] === 1 ? 'Tampil di halaman publik.' : 'Tidak tampil di halaman publik.' ?>
        <?php if (!empty($schedule['notes'])): ?>
            <span style="display:block;margin-top:6px;"><?= $e($schedule['notes']) ?></span>
        <?php endif; ?>
    </div>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:48px;">NO</th>
                    <th style="width:110px;">TANGGAL</th>
                    <th>SISWA</th>
                    <th>SURAH / AYAT</th>
                    <th style="width:62px;text-align:center;">JUZ</th>
                    <th style="width:96px;">JENIS</th>
                    <th style="width:100px;text-align:center;">NILAI</th>
                    <th style="width:116px;">STATUS</th>
                    <th style="width:70px;text-align:center;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pagination['data'])): ?>
                    <tr>
                        <td colspan="9">
                            <div class="empty-state">
                                <span class="empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 4h6a4 4 0 0 1 4 4v12a3 3 0 0 0-3-3H2z"/><path d="M22 4h-6a4 4 0 0 0-4 4v12a3 3 0 0 1 3-3h7z"/></svg>
                                </span>
                                <h3>Belum Ada Hasil</h3>
                                <p>Catat hasil tasmi' untuk siswa yang mengikuti jadwal ini.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pagination['data'] as $idx => $row): ?>
                        <?php
                        [$label, $style] = $recordStatus[(string)$row['status']] ?? [(string)$row['status'], ''];
                        $recordJson = htmlspecialchars(json_encode([
                            'id' => (int)$row['id'],
                            'student' => (string)$row['student_name'],
                            'class' => (string)($row['class_name'] ?? '-'),
                            'surah' => (string)$row['surah_name'],
                            'ayah_start' => (int)$row['ayah_start'],
                            'ayah_end' => (int)$row['ayah_end'],
                            'juz' => (int)$row['juz'],
                            'score' => $row['score'] !== null ? (float)$row['score'] : '',
                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                        ?>
                        <tr>
                            <td><span class="row-index"><?= $idx + 1 ?></span></td>
                            <td class="cell-muted"><?= $e(date('d/m/Y', strtotime((string)$row['submitted_at']))) ?></td>
                            <td>
                                <span class="cell-title"><?= $e($row['student_name']) ?></span>
                                <span class="cell-muted" style="display:block;font-size:12px;"><?= $e($row['class_name'] ?? '-') ?></span>
                            </td>
                            <td><strong><?= $e($row['surah_name']) ?></strong> <span class="cell-muted">: <?= (int)$row['ayah_start'] ?>–<?= (int)$row['ayah_end'] ?></span></td>
                            <td style="text-align:center;"><span class="badge badge-neutral"><?= (int)$row['juz'] ?></span></td>
                            <td class="cell-muted"><?= $e($typeLabels[$row['type']] ?? $row['type']) ?></td>
                            <td style="text-align:center;">
                                <?php if ($row['score'] !== null): ?>
                                    <strong><?= $e(number_format((float)$row['score'], 0)) ?></strong>
                                    <span class="cell-muted" style="display:block;font-size:11.5px;"><?= $e($row['predicate'] ?? '-') ?></span>
                                <?php else: ?>
                                    <span class="cell-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge" style="<?= $e($style) ?>"><?= $e($label) ?></span></td>
                            <td style="text-align:center;">
                                <?php if ((string)$row['status'] === 'pending'): ?>
                                    <button type="button" class="btn btn-sm btn-secondary" data-record="<?= $recordJson ?>" data-action="prepareVerify" data-modal-open="modalVerifyTasmi">Verifikasi</button>
                                <?php else: ?>
                                    <span class="cell-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Catat Hasil -->
<div id="modalCreateTasmi" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Catat Hasil Tasmi</h3>
            <button type="button" class="modal-close" data-modal-close="modalCreateTasmi" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="/admin/tasmi">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <input type="hidden" name="schedule_id" value="<?= (int)$schedule['id'] ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="tasmiStudent">Siswa</label>
                    <select id="tasmiStudent" name="student_id" class="form-control" required>
                        <option value="">Pilih siswa...</option>
                        <?php foreach ($students as $studentOption): ?>
                            <option value="<?= (int)$studentOption['id'] ?>">
                                <?= $e($studentOption['full_name']) ?> — <?= $e($studentOption['class_name'] ?? 'tanpa kelas') ?> (<?= $e($studentOption['student_number']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-grid" style="grid-template-columns:repeat(2,minmax(160px,1fr));">
                    <div class="form-group">
                        <label class="form-label" for="tasmiType">Jenis</label>
                        <select id="tasmiType" name="type" class="form-control">
                            <?php foreach ($typeOptions as $type): ?>
                                <option value="<?= $e($type) ?>" <?= $type === 'ujian' ? 'selected' : '' ?>><?= $e($typeLabels[$type] ?? $type) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="tasmiDate">Tanggal Setoran</label>
                        <input id="tasmiDate" type="date" name="submitted_at" class="form-control" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <div class="filter-grid" style="grid-template-columns:2fr 1fr 1fr;">
                    <div class="form-group">
                        <label class="form-label" for="tasmiSurah">Surah</label>
                        <select id="tasmiSurah" name="surah_number" class="form-control" required>
                            <option value="">Pilih surah...</option>
                            <?php foreach ($surahs as $surah): ?>
                                <option value="<?= (int)$surah['number'] ?>" data-ayah="<?= (int)$surah['ayah_count'] ?>">
                                    <?= (int)$surah['number'] ?>. <?= $e($surah['name']) ?> (<?= (int)$surah['ayah_count'] ?> ayat)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="tasmiAyahStart">Ayat Awal</label>
                        <input id="tasmiAyahStart" type="number" name="ayah_start" class="form-control" min="1" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="tasmiAyahEnd">Ayat Akhir</label>
                        <input id="tasmiAyahEnd" type="number" name="ayah_end" class="form-control" min="1" required>
                    </div>
                </div>
                <div class="filter-grid" style="grid-template-columns:repeat(2,minmax(160px,1fr));">
                    <div class="form-group">
                        <label class="form-label" for="tasmiScore">Nilai (0–100)</label>
                        <input id="tasmiScore" type="number" name="score" class="form-control" min="0" max="100" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="tasmiNotes">Catatan Guru (opsional)</label>
                        <input id="tasmiNotes" type="text" name="notes" class="form-control" maxlength="2000">
                    </div>
                </div>
                <p class="field-help" style="margin-top:-4px;">Juz dihitung otomatis: <strong id="tasmiJuzPreview">-</strong></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close="modalCreateTasmi">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Hasil</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Verifikasi -->
<div id="modalVerifyTasmi" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Verifikasi Setoran</h3>
            <button type="button" class="modal-close" data-modal-close="modalVerifyTasmi" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" id="formVerifyTasmi" action="#">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <div class="modal-body">
                <div class="info-note" style="margin-bottom:16px;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                    <div id="verifyTasmiInfo">-</div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="verifyTasmiScore">Nilai (0–100)</label>
                    <input id="verifyTasmiScore" type="number" name="score" class="form-control" min="0" max="100" step="0.01" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="verifyTasmiNote">Catatan Verifikasi (opsional)</label>
                    <input id="verifyTasmiNote" type="text" name="verification_note" class="form-control" maxlength="255">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close="modalVerifyTasmi">Batal</button>
                <button type="submit" class="btn btn-primary">Verifikasi</button>
            </div>
        </form>
    </div>
</div>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
(function () {
    var juzStarts = <?= json_encode($juzStarts, JSON_UNESCAPED_UNICODE) ?>;
    var surahSelect = document.getElementById('tasmiSurah');
    var ayahStart = document.getElementById('tasmiAyahStart');
    var ayahEnd = document.getElementById('tasmiAyahEnd');
    var juzPreview = document.getElementById('tasmiJuzPreview');

    function juzFor(surah, ayah) {
        var juz = 1;
        for (var n = 1; n <= 30; n++) {
            var start = juzStarts[String(n)];
            if (!start) continue;
            if (surah > start[0] || (surah === start[0] && ayah >= start[1])) {
                juz = n;
            } else {
                break;
            }
        }
        return juz;
    }

    function updateAyahState() {
        if (!surahSelect) return;
        var option = surahSelect.options[surahSelect.selectedIndex];
        var max = option ? parseInt(option.getAttribute('data-ayah') || '0', 10) : 0;
        if (max > 0) {
            ayahStart.max = String(max);
            ayahEnd.max = String(max);
        }
        var surah = parseInt(surahSelect.value || '0', 10);
        var start = parseInt(ayahStart.value || '0', 10);
        juzPreview.textContent = (surah > 0 && start > 0) ? 'Juz ' + juzFor(surah, start) : '-';
    }

    if (surahSelect) {
        surahSelect.addEventListener('change', function () {
            ayahStart.value = '';
            ayahEnd.value = '';
            updateAyahState();
        });
        ayahStart.addEventListener('input', updateAyahState);
        ayahEnd.addEventListener('input', updateAyahState);
    }

    window.prepareVerify = function (btn) {
        var data = JSON.parse(btn.dataset.record);
        var form = document.getElementById('formVerifyTasmi');
        form.action = (window.__APP_BASE || '') + '/admin/tasmi/' + data.id + '/verify';
        document.getElementById('verifyTasmiInfo').textContent =
            data.student + ' (' + data.class + ') — ' + data.surah + ' ayat ' + data.ayah_start + '–' + data.ayah_end + ' (Juz ' + data.juz + ')';
        document.getElementById('verifyTasmiScore').value = data.score !== '' ? data.score : '';
    };
})();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__, 2) . '/layouts/admin.php';
