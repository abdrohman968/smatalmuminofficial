<?php
ob_start();
/**
 * @var array $student
 * @var array $summary
 * @var array $juzProgress
 * @var array $records
 * @var array $surahs
 * @var string $csrf
 */
$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$statusMeta = [
    'pending' => ['Menunggu verifikasi', 'background:#fffbeb;color:#b45309;border-color:#fdecc0;'],
    'verified' => ['Terverifikasi', 'background:#ecfdf5;color:#047857;border-color:#c7f0dc;'],
    'rejected' => ['Ditolak', 'background:#fef2f2;color:#b91c1c;border-color:#fbd5d5;'],
];
$typeLabels = ['setoran' => 'Setoran', 'murojaah' => "Muroja'ah", 'ujian' => 'Ujian'];
$verifiedJuz = 0;
foreach ($juzProgress as $count) {
    if ($count > 0) {
        $verifiedJuz++;
    }
}
?>
<style>
.tasmi-hero {
    background: linear-gradient(135deg, #0f172a 0%, #047857 62%, #0ea5e9 100%);
    color: #fff; border-radius: 22px; padding: 22px; margin-bottom: 18px;
    box-shadow: 0 16px 36px rgba(4, 120, 87, 0.24);
}
.tasmi-hero h1 { margin: 0 0 4px; font-size: 21px; font-weight: 800; color: #fff; letter-spacing: -0.02em; }
.tasmi-hero p { margin: 0; font-size: 13px; color: rgba(255,255,255,0.9); }
.tasmi-hero-metrics { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-top: 18px; background: rgba(15,23,42,0.3); border: 1px solid rgba(255,255,255,0.14); border-radius: 16px; padding: 12px 14px; }
.tasmi-hero-metric span { display: block; font-size: 11px; color: rgba(255,255,255,0.85); }
.tasmi-hero-metric strong { font-size: 20px; font-weight: 800; }
.tasmi-layout { display: grid; grid-template-columns: 1.1fr 1fr; gap: 16px; margin-bottom: 18px; }
@media (max-width: 860px) { .tasmi-layout { grid-template-columns: 1fr; } }
.tasmi-panel { background: #fff; border: 1px solid rgba(15,23,42,0.08); border-radius: 18px; padding: 18px; box-shadow: 0 4px 14px rgba(15,23,42,0.04); }
.tasmi-panel h2 { margin: 0 0 4px; font-size: 15px; font-weight: 800; color: #0f172a; }
.tasmi-panel .sub { margin: 0 0 14px; font-size: 12.5px; color: #64748b; }
.tasmi-juz-grid { display: grid; grid-template-columns: repeat(6, 1fr); gap: 6px; }
.tasmi-juz-cell { border-radius: 9px; border: 1px solid #e2e8f0; background: #f8fafc; padding: 7px 4px; text-align: center; font-size: 11px; font-weight: 700; color: #64748b; }
.tasmi-juz-cell.has-data { background: #dcfce7; border-color: #86efac; color: #047857; }
.tasmi-juz-cell.is-strong { background: #047857; border-color: #047857; color: #fff; }
.tasmi-record-list { display: grid; gap: 10px; }
.tasmi-record { display: flex; justify-content: space-between; gap: 12px; padding: 12px 14px; border: 1px solid #e2e8f0; border-radius: 14px; background: #fbfdfc; }
.tasmi-record-main { min-width: 0; }
.tasmi-record-main strong { display: block; font-size: 13.5px; color: #0f172a; }
.tasmi-record-main span { display: block; font-size: 12px; color: #64748b; margin-top: 2px; }
.tasmi-record-side { text-align: right; flex-shrink: 0; }
.tasmi-record-side .score { font-size: 17px; font-weight: 800; color: #0f172a; }
.tasmi-note { margin-top: 6px; font-size: 12px; color: #b45309; background: #fffbeb; border: 1px solid #fdecc0; border-radius: 8px; padding: 6px 8px; }
@media (max-width: 560px) { .tasmi-juz-grid { grid-template-columns: repeat(5, 1fr); } }
</style>

<section class="tasmi-hero">
    <h1>Tasmi' Saya</h1>
    <p><?= $e($student['full_name']) ?> &middot; <?= $e($student['class_name'] ?? 'tanpa kelas') ?> &middot; NIS <?= $e($student['student_number']) ?></p>
    <div class="tasmi-hero-metrics">
        <div class="tasmi-hero-metric">
            <span>Setoran terverifikasi</span>
            <strong><?= (int)$summary['verified'] ?></strong>
        </div>
        <div class="tasmi-hero-metric">
            <span>Menunggu guru</span>
            <strong><?= (int)$summary['pending'] ?></strong>
        </div>
        <div class="tasmi-hero-metric">
            <span>Juz tercatat</span>
            <strong><?= $verifiedJuz ?>/30</strong>
        </div>
    </div>
</section>

<div class="tasmi-layout">
    <section class="tasmi-panel">
        <h2>Ajukan Setoran</h2>
        <p class="sub">Isi setoran yang sudah kamu hafal. Guru akan memverifikasi dan memberi nilai.</p>
        <form method="post" action="/student/tasmi">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="field" style="margin-bottom:0;">
                    <label class="field-label" for="studentType">Jenis</label>
                    <select id="studentType" name="type" class="form-control">
                        <option value="setoran">Setoran</option>
                        <option value="murojaah">Muroja'ah</option>
                    </select>
                </div>
                <div class="field" style="margin-bottom:0;">
                    <label class="field-label" for="studentDate">Tanggal</label>
                    <input id="studentDate" type="date" name="submitted_at" class="form-control" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
                </div>
            </div>
            <div class="field" style="margin-top:12px;">
                <label class="field-label" for="studentSurah">Surah</label>
                <select id="studentSurah" name="surah_number" class="form-control" required>
                    <option value="">Pilih surah...</option>
                    <?php foreach ($surahs as $surah): ?>
                        <option value="<?= (int)$surah['number'] ?>" data-ayah="<?= (int)$surah['ayah_count'] ?>">
                            <?= (int)$surah['number'] ?>. <?= $e($surah['name']) ?> (<?= (int)$surah['ayah_count'] ?> ayat)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="field" style="margin-bottom:0;">
                    <label class="field-label" for="studentAyahStart">Ayat Awal</label>
                    <input id="studentAyahStart" type="number" name="ayah_start" class="form-control" min="1" required>
                </div>
                <div class="field" style="margin-bottom:0;">
                    <label class="field-label" for="studentAyahEnd">Ayat Akhir</label>
                    <input id="studentAyahEnd" type="number" name="ayah_end" class="form-control" min="1" required>
                </div>
            </div>
            <p class="field-help" style="margin-top:8px;">Juz dihitung otomatis: <strong id="studentJuzPreview">-</strong></p>
            <div class="field">
                <label class="field-label" for="studentNotes">Catatan (opsional)</label>
                <input id="studentNotes" type="text" name="notes" class="form-control" maxlength="2000" placeholder="Misalnya: baru pertama kali setoran">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Kirim Setoran</button>
        </form>
    </section>

    <section class="tasmi-panel">
        <h2>Progres Juz</h2>
        <p class="sub">Hijau berarti sudah ada setoran terverifikasi pada juz tersebut.</p>
        <div class="tasmi-juz-grid" aria-label="Progres per juz">
            <?php foreach ($juzProgress as $juz => $count): ?>
                <?php
                $class = 'tasmi-juz-cell';
                if ($count > 0) {
                    $class .= ' has-data';
                }
                if ($count >= 3) {
                    $class .= ' is-strong';
                }
                ?>
                <div class="<?= $class ?>" title="Juz <?= (int)$juz ?>: <?= (int)$count ?> setoran terverifikasi">
                    <span>Juz <?= (int)$juz ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="field-help" style="margin-top:12px;">
            <?= (int)$summary['verified'] ?> setoran terverifikasi
            <?php if (!empty($summary['last_verified'])): ?>
                &middot; terakhir <?= $e(date('d/m/Y', strtotime((string)$summary['last_verified']))) ?>
            <?php endif; ?>
        </p>
    </section>
</div>

<section class="tasmi-panel">
    <h2>Riwayat Setoran</h2>
    <p class="sub">Setoran yang dikirim akan berstatus menunggu sampai guru memverifikasi.</p>

    <?php if (empty($records)): ?>
        <div class="empty-state" style="padding:30px 16px;">
            <span class="empty-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 4h6a4 4 0 0 1 4 4v12a3 3 0 0 0-3-3H2z"/><path d="M22 4h-6a4 4 0 0 0-4 4v12a3 3 0 0 1 3-3h7z"/></svg>
            </span>
            <h3>Belum Ada Setoran</h3>
            <p>Ajukan setoran pertama dengan formulir di atas. Guru akan memverifikasinya.</p>
        </div>
    <?php else: ?>
        <div class="tasmi-record-list">
            <?php foreach ($records as $record): ?>
                <?php
                [$statusLabel, $statusStyle] = $statusMeta[(string)$record['status']] ?? [(string)$record['status'], ''];
                ?>
                <div class="tasmi-record">
                    <div class="tasmi-record-main">
                        <strong><?= $e($record['surah_name']) ?> : <?= (int)$record['ayah_start'] ?>–<?= (int)$record['ayah_end'] ?></strong>
                        <span>
                            Juz <?= (int)$record['juz'] ?>
                            &middot; <?= $e($typeLabels[$record['type']] ?? $record['type']) ?>
                            &middot; <?= $e(date('d/m/Y', strtotime((string)$record['submitted_at']))) ?>
                            <?php if (!empty($record['teacher_name'])): ?>
                                &middot; dinilai <?= $e($record['teacher_name']) ?>
                            <?php endif; ?>
                        </span>
                        <?php if (!empty($record['notes'])): ?>
                            <span style="color:#475569;">Catatan saya: <?= $e($record['notes']) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($record['verification_note'])): ?>
                            <div class="tasmi-note">Catatan guru: <?= $e($record['verification_note']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="tasmi-record-side">
                        <span class="badge" style="<?= $e($statusStyle) ?>"><?= $e($statusLabel) ?></span>
                        <?php if ($record['score'] !== null): ?>
                            <div class="score"><?= $e(number_format((float)$record['score'], 0)) ?></div>
                            <div class="field-help" style="margin-top:0;"><?= $e($record['predicate'] ?? '-') ?></div>
                        <?php endif; ?>
                        <?php if ((string)$record['status'] === 'pending'): ?>
                            <form method="post" action="/student/tasmi/<?= (int)$record['id'] ?>/delete" data-confirm="Batalkan pengajuan setoran ini?" data-confirm-title="Batalkan Setoran?" data-confirm-ok="Batalkan" style="margin-top:8px;">
                                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                <button type="submit" class="btn btn-sm btn-soft-danger">Batalkan</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
(function () {
    var starts = <?= json_encode(\App\Support\Quran::juzStarts(), JSON_UNESCAPED_UNICODE) ?>;
    var surah = document.getElementById('studentSurah');
    var ayahStart = document.getElementById('studentAyahStart');
    var ayahEnd = document.getElementById('studentAyahEnd');
    var preview = document.getElementById('studentJuzPreview');

    function juzFor(s, a) {
        var juz = 1;
        for (var n = 1; n <= 30; n++) {
            var start = starts[String(n)];
            if (!start) continue;
            if (s > start[0] || (s === start[0] && a >= start[1])) {
                juz = n;
            } else {
                break;
            }
        }
        return juz;
    }

    function update() {
        var option = surah.options[surah.selectedIndex];
        var max = option ? parseInt(option.getAttribute('data-ayah') || '0', 10) : 0;
        if (max > 0) {
            ayahStart.max = String(max);
            ayahEnd.max = String(max);
        }
        var s = parseInt(surah.value || '0', 10);
        var a = parseInt(ayahStart.value || '0', 10);
        preview.textContent = (s > 0 && a > 0) ? 'Juz ' + juzFor(s, a) : '-';
    }

    surah.addEventListener('change', function () {
        ayahStart.value = '';
        ayahEnd.value = '';
        update();
    });
    ayahStart.addEventListener('input', update);
    ayahEnd.addEventListener('input', update);
})();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__, 2) . '/layouts/student.php';
