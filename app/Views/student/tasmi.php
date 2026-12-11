<?php
ob_start();
/**
 * @var array $student
 * @var array $summary
 * @var array $juzProgress
 * @var array $records
 * @var array $surahs
 * @var array $examSchedules
 * @var array $registrations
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
$pendingCount = 0;
foreach ($records as $record) {
    if ((string)$record['status'] === 'pending') {
        $pendingCount++;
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
.tasmi-exam-list { display: grid; gap: 12px; }
.tasmi-exam-card { border: 1px solid #e2e8f0; border-radius: 16px; padding: 14px 16px; background: #fbfdfc; }
.tasmi-exam-card > header { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; }
.tasmi-exam-card header strong { display: block; font-size: 14px; font-weight: 800; color: #0f172a; }
.tasmi-exam-card header span { display: block; font-size: 12px; color: #64748b; margin-top: 2px; }
.tasmi-exam-form { margin-top: 12px; display: grid; gap: 10px; }
.tasmi-exam-grid { display: grid; grid-template-columns: 1fr 1.4fr; gap: 12px; }
.tasmi-exam-reg { margin-top: 12px; padding: 12px 14px; border-radius: 12px; background: #ecfdf5; border: 1px solid #c7f0dc; }
.tasmi-exam-reg p { margin: 0 0 4px; font-size: 13px; color: #065f46; }
.tasmi-exam-result { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-top: 10px; }
.tasmi-exam-result div { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 8px; text-align: center; }
.tasmi-exam-result span { display: block; font-size: 11px; color: #64748b; }
.tasmi-exam-result strong { font-size: 17px; font-weight: 800; color: #0f172a; }
.tasmi-exam-note { margin-top: 10px; font-size: 12.5px; color: #334155; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 8px 10px; }
@media (max-width: 560px) { .tasmi-exam-grid { grid-template-columns: 1fr; } }
@media (max-width: 560px) { .tasmi-juz-grid { grid-template-columns: repeat(5, 1fr); } }
.tasmi-tabs { display: flex; gap: 3px; width: 100%; margin-bottom: 16px; background: #f2f4f7; border: 0; border-radius: 999px; padding: 4px; overflow-x: auto; }
.tasmi-tab {
    flex: 1 1 auto; white-space: nowrap; border: 0; background: transparent; color: #667085;
    font-size: 13px; font-weight: 600; font-family: inherit; padding: 10px 14px; border-radius: 999px;
    cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 7px; min-height: 40px;
}
.tasmi-tab:hover { color: #1f5c43; }
.tasmi-tab.active, .tasmi-tab[aria-selected="true"] { background: #fff; color: #1f5c43; box-shadow: 0 1px 2px rgba(16, 24, 40, .12); }
.tasmi-tab-count { background: rgba(102, 112, 133, .18); color: #475569; border-radius: 999px; font-size: 11px; font-weight: 800; padding: 1px 7px; }
.tasmi-tab.active .tasmi-tab-count, .tasmi-tab[aria-selected="true"] .tasmi-tab-count { background: #1f5c43; color: #fff; }
.tasmi-tab-count-warn { background: #fdecc0; color: #b45309; }
.tasmi-tab.active .tasmi-tab-count-warn, .tasmi-tab[aria-selected="true"] .tasmi-tab-count-warn { background: #d97706; color: #fff; }
.tasmi-tabpanel[hidden] { display: none; }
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

<div class="tasmi-tabs" role="tablist" aria-label="Menu Tasmi">
    <button type="button" class="tasmi-tab active" id="tab-ujian" role="tab" aria-controls="panel-ujian" aria-selected="true" data-tasmi-tab="ujian">
        Ujian Tasmi
        <?php if (count($examSchedules) > 0): ?><span class="tasmi-tab-count"><?= count($examSchedules) ?></span><?php endif; ?>
    </button>
    <button type="button" class="tasmi-tab" id="tab-setoran" role="tab" aria-controls="panel-setoran" aria-selected="false" tabindex="-1" data-tasmi-tab="setoran">
        Setoran
    </button>
    <button type="button" class="tasmi-tab" id="tab-riwayat" role="tab" aria-controls="panel-riwayat" aria-selected="false" tabindex="-1" data-tasmi-tab="riwayat">
        Riwayat Setoran
        <?php if ($pendingCount > 0): ?><span class="tasmi-tab-count tasmi-tab-count-warn"><?= $pendingCount ?></span><?php endif; ?>
    </button>
</div>

<div class="tasmi-tabpanel" id="panel-ujian" role="tabpanel" aria-labelledby="tab-ujian" data-tasmi-panel="ujian">
<section class="tasmi-panel">
    <h2>Ujian Tasmi</h2>
    <p class="sub">Pilih juz dan hari ujian sesuai kuota yang masih tersedia. Jadwal muncul otomatis setelah dipublikasikan.</p>

    <?php if (empty($examSchedules)): ?>
        <div class="empty-state" style="padding:26px 16px;">
            <h3>Belum Ada Ujian Tasmi</h3>
            <p>Jadwal ujian tasmi' akan tampil di sini setelah dipublikasikan admin/guru.</p>
        </div>
    <?php else: ?>
        <div class="tasmi-exam-list">
            <?php foreach ($examSchedules as $sch): ?>
                <?php
                $reg = $sch['registration'] ?? null;
                $days = $sch['days'] ?? [];
                $isGraded = $reg && (string)$reg['status'] === 'graded';
                $schTs = strtotime((string)$sch['scheduled_at']);
                ?>
                <article class="tasmi-exam-card">
                    <header>
                        <div>
                            <strong><?= $e($sch['title']) ?></strong>
                            <span>
                                <?= $schTs !== false ? $e(date('d M Y', $schTs)) : '-' ?>
                                <?php if (!empty($sch['location'])): ?> &middot; <?= $e($sch['location']) ?><?php endif; ?>
                                <?php
                                $evNames = array_map(static fn($row) => (string)$row['teacher_name'], $sch['evaluators'] ?? []);
                                if ($evNames !== []): ?> &middot; Penilai: <?= $e(implode(', ', $evNames)) ?><?php elseif (!empty($sch['examiner_name'])): ?> &middot; Penilai: <?= $e($sch['examiner_name']) ?><?php endif; ?>
                                <?php if (!empty($sch['class_name'])): ?> &middot; <?= $e($sch['class_name']) ?><?php endif; ?>
                            </span>
                        </div>
                        <span class="badge" style="background:#eff6ff;color:#1d4ed8;border-color:#dbeafe;">Ujian</span>
                    </header>

                    <?php if ($reg): ?>
                        <?php $slotTs = strtotime((string)$reg['slot_at']); ?>
                        <div class="tasmi-exam-reg">
                            <p>
                                Terdaftar: <strong>Juz <?= (int)$reg['juz'] ?></strong>
                                &middot; <?= $slotTs !== false ? $e(date('l, d M Y H:i', $slotTs)) : '-' ?> WIB
                                <?php if (!empty($reg['slot_location'])): ?> &middot; <?= $e($reg['slot_location']) ?><?php endif; ?>
                                <?php if (!empty($reg['evaluator_name'])): ?> &middot; Guru penilai: <strong><?= $e($reg['evaluator_name']) ?></strong><?php endif; ?>
                                <?php $attLabel = ['pending' => 'Belum ditandai', 'present' => 'Hadir', 'absent' => 'Tidak hadir', 'cancelled' => 'Batal'][(string)($reg['attendance'] ?? 'pending')] ?? '-'; ?>
                                &middot; Kehadiran: <strong><?= $e($attLabel) ?></strong>
                            </p>
                            <?php if ($isGraded): ?>
                                <div class="tasmi-exam-result">
                                    <div>
                                        <span>Nilai Angka</span>
                                        <strong><?= $reg['score'] !== null ? $e(number_format((float)$reg['score'], 0)) : '-' ?></strong>
                                    </div>
                                    <div>
                                        <span>Nilai Sikap</span>
                                        <strong><?= $reg['attitude_score'] !== null ? $e(number_format((float)$reg['attitude_score'], 0)) : '-' ?></strong>
                                    </div>
                                    <div>
                                        <span>Predikat</span>
                                        <strong style="font-size:13px;"><?= $e($reg['predicate'] ?? '-') ?></strong>
                                    </div>
                                </div>
                                <?php if (!empty($reg['notes'])): ?>
                                    <div class="tasmi-exam-note">Catatan guru/murrobi: <?= $e($reg['notes']) ?></div>
                                <?php endif; ?>
                            <?php else: ?>
                                <p style="margin-top:6px;">
                                    <span class="badge" style="background:#fffbeb;color:#b45309;border-color:#fdecc0;">Menunggu dinilai</span>
                                </p>
                                <form method="post" action="/student/tasmi/daftar/<?= (int)$reg['id'] ?>/batal" data-confirm="Batalkan pendaftaran ujian ini?" data-confirm-title="Batalkan Pendaftaran?" data-confirm-ok="Batalkan" style="margin-top:8px;">
                                    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                    <button type="submit" class="btn btn-sm btn-soft-danger">Batalkan Pendaftaran</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php elseif (!empty($days)): ?>
                        <form method="post" action="/student/tasmi/daftar" class="tasmi-exam-form">
                            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                            <input type="hidden" name="schedule_id" value="<?= (int)$sch['id'] ?>">
                            <div class="tasmi-exam-grid">
                                <div class="field" style="margin-bottom:0;">
                                    <label class="field-label" for="examJuz<?= (int)$sch['id'] ?>">Juz yang diujikan</label>
                                    <select id="examJuz<?= (int)$sch['id'] ?>" name="juz" class="form-control" required>
                                        <?php for ($j = 1; $j <= 30; $j++): ?>
                                            <option value="<?= $j ?>">Juz <?= $j ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="field" style="margin-bottom:0;">
                                    <label class="field-label" for="examSlot<?= (int)$sch['id'] ?>">Hari &amp; waktu</label>
                                    <select id="examSlot<?= (int)$sch['id'] ?>" name="slot_id" class="form-control" required>
                                        <?php foreach ($days as $day): ?>
                                            <?php
                                            $dayTs = strtotime((string)$day['scheduled_at']);
                                            $remaining = $day['remaining'];
                                            $isFull = $remaining !== null && $remaining <= 0;
                                            ?>
                                            <option value="<?= (int)$day['id'] ?>" <?= $isFull ? 'disabled' : '' ?>>
                                                <?= $dayTs !== false ? $e(date('d M Y H:i', $dayTs)) : '-' ?> WIB
                                                <?php if (!empty($day['location'])): ?> — <?= $e($day['location']) ?><?php endif; ?>
                                                (<?= $remaining === null ? 'kuota bebas' : ($isFull ? 'kuota penuh' : 'sisa ' . $remaining . ' kursi') ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <?php if (!empty($sch['evaluators'])): ?>
                                    <div class="field" style="margin-bottom:0;grid-column:1/-1;">
                                        <label class="field-label" for="examEvaluator<?= (int)$sch['id'] ?>">Guru penilai</label>
                                        <select id="examEvaluator<?= (int)$sch['id'] ?>" name="evaluator_id" class="form-control" required>
                                            <?php foreach ($sch['evaluators'] as $ev): ?>
                                                <?php
                                                $evRemaining = $ev['remaining'];
                                                $evFull = $evRemaining !== null && $evRemaining <= 0;
                                                ?>
                                                <option value="<?= (int)$ev['id'] ?>" <?= $evFull ? 'disabled' : '' ?>>
                                                    <?= $e($ev['teacher_name']) ?>
                                                    (<?= $evRemaining === null ? 'kuota bebas' : ($evFull ? 'kuota penuh' : 'sisa ' . $evRemaining . ' kursi') ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div>
                                <button type="submit" class="btn btn-primary" <?= empty($sch['has_open_slot']) ? 'disabled' : '' ?>>
                                    <?= empty($sch['has_open_slot']) ? 'Kuota penuh' : 'Daftar Ujian' ?>
                                </button>
                            </div>
                        </form>
                    <?php else: ?>
                        <p class="field-help" style="margin-top:10px;">Belum ada hari pelaksanaan yang dibuka untuk jadwal ini.</p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
</div><!-- /panel-ujian -->

<div class="tasmi-tabpanel" id="panel-setoran" role="tabpanel" aria-labelledby="tab-setoran" data-tasmi-panel="setoran" hidden>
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
</div><!-- /panel-setoran -->

<div class="tasmi-tabpanel" id="panel-riwayat" role="tabpanel" aria-labelledby="tab-riwayat" data-tasmi-panel="riwayat" hidden>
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
</div><!-- /panel-riwayat -->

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

(function () {
    var tabs = Array.prototype.slice.call(document.querySelectorAll('[data-tasmi-tab]'));
    var panels = Array.prototype.slice.call(document.querySelectorAll('[data-tasmi-panel]'));
    if (!tabs.length) return;

    function activate(name, focus) {
        var found = false;
        tabs.forEach(function (t) {
            var on = t.getAttribute('data-tasmi-tab') === name;
            if (on) found = true;
            t.classList.toggle('active', on);
            t.setAttribute('aria-selected', on ? 'true' : 'false');
            t.tabIndex = on ? 0 : -1;
            if (on && focus) t.focus();
        });
        if (!found) return;
        panels.forEach(function (p) {
            p.hidden = p.getAttribute('data-tasmi-panel') !== name;
        });
        if (window.history && history.replaceState) {
            history.replaceState(null, '', '#' + name);
        } else {
            window.location.hash = name;
        }
    }

    tabs.forEach(function (t, i) {
        t.addEventListener('click', function () {
            activate(t.getAttribute('data-tasmi-tab'), false);
        });
        t.addEventListener('keydown', function (e) {
            var k = e.key, idx;
            if (k === 'ArrowRight') idx = (i + 1) % tabs.length;
            else if (k === 'ArrowLeft') idx = (i - 1 + tabs.length) % tabs.length;
            else if (k === 'Home') idx = 0;
            else if (k === 'End') idx = tabs.length - 1;
            else return;
            e.preventDefault();
            activate(tabs[idx].getAttribute('data-tasmi-tab'), true);
        });
    });

    var initial = (window.location.hash || '').replace(/^#/, '');
    var valid = tabs.some(function (t) { return t.getAttribute('data-tasmi-tab') === initial; });
    activate(valid ? initial : tabs[0].getAttribute('data-tasmi-tab'), false);
})();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/student.php';
