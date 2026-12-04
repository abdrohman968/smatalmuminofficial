<?php
/**
 * CBT exam runner - single-question view with authoritative countdown.
 *
 * @var array $user
 * @var array $state
 * @var array $questions
 * @var int $sessionId
 * @var string $csrf
 */
$title = 'Ujian: ' . $state['exam_title'];
$studentName = $user['name'] ?? 'Siswa';
$totalQuestions = count($questions);

$renderRich = static function (string $text): string {
    $safe = \App\Services\HtmlSanitizer::sanitize($text);
    if ($safe !== '' && strip_tags($safe) === $safe) {
        return nl2br(htmlspecialchars($safe, ENT_QUOTES, 'UTF-8'), false);
    }
    return $safe;
};

ob_start();
?>
<div id="examContainer"
     data-session-id="<?= (int)$sessionId ?>"
     data-exam-id="<?= (int)$state['exam_id'] ?>"
     data-csrf="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>"
     data-remaining="<?= (int)$state['remaining_seconds'] ?>"
     data-reset-marker="<?= htmlspecialchars((string)($state['reset_marker'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
     data-max-warnings="<?= (int)($state['max_tab_warnings'] ?? 3) ?>"
     data-camera="<?= (int)($state['proctor_camera'] ?? 0) ?>">

    <div class="page-head">
        <div class="page-title">
            <h1><?= htmlspecialchars((string)$state['exam_title'], ENT_QUOTES, 'UTF-8') ?></h1>
            <p>
                <?= htmlspecialchars((string)$state['subject_name'], ENT_QUOTES, 'UTF-8') ?>
                &bull; Peserta: <strong><?= htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') ?></strong>
                &bull; <?= $totalQuestions ?> butir soal
            </p>
        </div>
        <div class="page-actions">
            <span class="live-chip"><span class="pulse-dot"></span> Sesi Berlangsung</span>
        </div>
    </div>

    <div class="exam-topbar">
        <div class="flex items-center gap-2 flex-wrap">
            <div id="timerBox" class="exam-timer">
                <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2.5"/><path d="M9 2h6"/></svg>
                <span id="timerDisplay">--:--</span>
            </div>
            <span class="muted" style="font-size:12.5px;">Sisa waktu ujian</span>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <div style="display:inline-flex;align-items:center;gap:4px;background:#ffffff;border:1px solid var(--border);border-radius:10px;padding:3px;">
                <button type="button" class="btn btn-sm btn-gray" onclick="adjustExamFont(-1)" title="Perkecil Teks">A-</button>
                <button type="button" class="btn btn-sm btn-gray" onclick="adjustExamFont(1)" title="Perbesar Teks">A+</button>
            </div>
            <button type="button" class="btn btn-secondary" data-modal-open="modalQuestionNav" title="Daftar Nomor Soal">
                <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                Daftar Soal (<?= $totalQuestions ?>)
            </button>
            <button type="button" id="topbarFinishBtn" class="btn btn-danger" onclick="openFinishModal()">
                Selesai Ujian
                <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="m5 12 5 5L20 7"/></svg>
            </button>
        </div>
    </div>

    <div id="offlineBanner" class="offline-banner" hidden>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h.01"/><path d="M8.5 16.4a5 5 0 0 1 7 0"/><path d="M5 12.9a10 10 0 0 1 14 0"/><path d="M2 9.8a15 15 0 0 1 4-2.6"/><path d="M18 7.2a15 15 0 0 1 4 2.6"/><path d="M3 3l18 18"/></svg>
        <span>Koneksi terputus. Timer tetap berjalan; jawaban tersimpan di perangkat dan terkirim otomatis saat koneksi kembali.</span>
    </div>

    <div class="exam-shell">
        <main>
            <?php foreach ($questions as $idx => $q): ?>
                <?php
                $qType = (string)$q['question_type'];
                $answerData = is_array($q['answer_data'] ?? null) ? $q['answer_data'] : [];
                $selectedIds = array_map('intval', is_array($answerData['selected_option_ids'] ?? null) ? $answerData['selected_option_ids'] : []);
                $matchPairs = is_array($answerData['pairs'] ?? null) ? $answerData['pairs'] : [];
                ?>
                <div class="question-pane" id="pane-<?= $idx ?>" data-sq="<?= (int)$q['session_question_id'] ?>" style="<?= ($idx === 0) ? 'display:block;' : 'display:none;' ?>">
                    <article class="question-card">
                        <div class="flex items-center justify-between gap-1 flex-wrap" style="margin-bottom:14px;">
                            <span class="question-index">Soal <?= $idx + 1 ?> dari <?= $totalQuestions ?></span>
                            <div class="flex items-center gap-1">
                                <span class="badge badge-neutral"><?= \App\Support\QuestionTypes::label($qType) ?></span>
                            </div>
                        </div>

                        <div class="question-text">
                            <?= $renderRich((string)$q['question_text']) ?>
                        </div>

                        <?php if (!empty($q['image_path'])): ?>
                            <div class="question-media">
                                <img src="/media/question/<?= rawurlencode(basename((string)$q['image_path'])) ?>" alt="Gambar butir soal" class="media-thumb" style="max-height:320px;cursor:zoom-in;" onclick="openExamImageZoom(this.src)">
                            </div>
                        <?php endif; ?>

                        <?php if ($qType === 'single_choice' || $qType === 'true_false'): ?>
                            <div class="answer-list">
                                <?php foreach ($q['options'] as $opt): ?>
                                    <?php
                                    $isChecked = ((int)$q['selected_option_id'] === (int)$opt['option_id']);
                                    $letter = chr(64 + (int)$opt['display_order']);
                                    ?>
                                    <label class="answer-option option-item <?= $isChecked ? 'selected' : '' ?>" id="label-opt-<?= (int)$opt['option_id'] ?>">
                                        <input type="radio"
                                               name="answer_<?= (int)$q['session_question_id'] ?>"
                                               value="<?= (int)$opt['option_id'] ?>"
                                               <?= $isChecked ? 'checked' : '' ?>
                                               onchange="onSelectOption(<?= (int)$q['session_question_id'] ?>, <?= (int)$opt['option_id'] ?>, <?= $idx ?>)">
                                        <span class="key"><?= $qType === 'true_false' ? ($letter === 'A' ? 'B' : 'S') : htmlspecialchars($letter, ENT_QUOTES, 'UTF-8') ?></span>
                                        <div class="text"><?= $renderRich((string)$opt['option_text']) ?></div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php elseif ($qType === 'multiple_choice'): ?>
                            <p class="multi-hint">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 11 3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                                Pilih semua jawaban yang benar. Boleh lebih dari satu.
                            </p>
                            <div class="answer-list">
                                <?php foreach ($q['options'] as $opt): ?>
                                    <?php
                                    $isChecked = in_array((int)$opt['option_id'], $selectedIds, true);
                                    $letter = chr(64 + (int)$opt['display_order']);
                                    ?>
                                    <label class="answer-option option-item <?= $isChecked ? 'selected' : '' ?>" id="label-opt-<?= (int)$opt['option_id'] ?>">
                                        <input type="checkbox"
                                               name="answer_<?= (int)$q['session_question_id'] ?>[]"
                                               value="<?= (int)$opt['option_id'] ?>"
                                               data-option-id="<?= (int)$opt['option_id'] ?>"
                                               <?= $isChecked ? 'checked' : '' ?>
                                               onchange="onToggleMultiple(<?= (int)$q['session_question_id'] ?>, <?= $idx ?>)">
                                        <span class="key"><?= htmlspecialchars($letter, ENT_QUOTES, 'UTF-8') ?></span>
                                        <div class="text"><?= $renderRich((string)$opt['option_text']) ?></div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php elseif ($qType === 'matching'): ?>
                            <p class="multi-hint">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                                Pilih pasangan jawaban yang tepat untuk setiap pernyataan.
                            </p>
                            <div class="matching-list" data-matching-list="<?= (int)$q['session_question_id'] ?>">
                                <?php foreach ($q['options'] as $opt): ?>
                                    <?php
                                    $optionId = (int)$opt['option_id'];
                                    $letter = chr(64 + (int)$opt['display_order']);
                                    $currentPair = (string)($matchPairs[(string)$optionId] ?? '');
                                    ?>
                                    <div class="matching-row" data-match-row="<?= $optionId ?>">
                                        <div class="matching-left">
                                            <span class="key"><?= htmlspecialchars($letter, ENT_QUOTES, 'UTF-8') ?></span>
                                            <div><?= $renderRich((string)$opt['option_text']) ?></div>
                                        </div>
                                        <select class="matching-select"
                                                data-match-select="<?= $optionId ?>"
                                                onchange="onSelectMatch(<?= (int)$q['session_question_id'] ?>, <?= $idx ?>)">
                                            <option value="">- Pilih pasangan -</option>
                                            <?php foreach (($q['match_choices'] ?? []) as $choice): ?>
                                                <?php $choiceText = \App\Services\HtmlSanitizer::toPlainText((string)$choice); ?>
                                                <option value="<?= htmlspecialchars($choiceText, ENT_QUOTES, 'UTF-8') ?>" <?= $currentPair === $choiceText ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($choiceText, ENT_QUOTES, 'UTF-8') ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php elseif ($qType === 'short_answer'): ?>
                            <div class="field" style="margin-top:20px;">
                                <label class="field-label" for="short-<?= $idx ?>">Jawaban Singkat Anda</label>
                                <textarea id="short-<?= $idx ?>"
                                          class="form-control"
                                          rows="2"
                                          placeholder="Tuliskan jawaban singkat..."
                                          oninput="onInputTextAnswer(<?= (int)$q['session_question_id'] ?>, this.value, <?= $idx ?>)"><?= htmlspecialchars((string)($q['answer_text'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                        <?php else: ?>
                            <div class="field" style="margin-top:20px;">
                                <label class="field-label" for="essay-<?= $idx ?>">Jawaban Esai Anda</label>
                                <textarea id="essay-<?= $idx ?>"
                                          class="form-control"
                                          rows="7"
                                          placeholder="Tuliskan uraian jawaban Anda di sini..."
                                          oninput="onInputTextAnswer(<?= (int)$q['session_question_id'] ?>, this.value, <?= $idx ?>)"><?= htmlspecialchars((string)($q['answer_text'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                        <?php endif; ?>

                        <div class="flex items-center justify-between gap-2 flex-wrap" style="margin-top:24px;padding-top:18px;border-top:1px solid var(--border);">
                            <button type="button"
                                    class="btn btn-doubtful <?= !empty($q['is_doubtful']) ? 'active' : '' ?>"
                                    id="btn-doubtful-<?= $idx ?>"
                                    onclick="onToggleDoubtful(<?= (int)$q['session_question_id'] ?>, <?= $idx ?>)">
                                <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                                <span id="doubtful-text-<?= $idx ?>"><?= !empty($q['is_doubtful']) ? 'Ragu-ragu (Ditandai)' : 'Tandai Ragu-ragu' ?></span>
                            </button>

                            <div class="flex gap-1 flex-wrap">
                                <button type="button" class="btn btn-secondary" onclick="navigateQuestion(<?= $idx - 1 ?>)" <?= ($idx === 0) ? 'disabled' : '' ?>>
                                    &larr; Sebelumnya
                                </button>
                                <?php if ($idx < $totalQuestions - 1): ?>
                                    <button type="button" class="btn btn-primary" onclick="navigateQuestion(<?= $idx + 1 ?>)">
                                        Berikutnya &rarr;
                                    </button>
                                <?php else: ?>
                                    <button type="button" class="btn btn-danger" onclick="openFinishModal()">Selesai Ujian</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </main>

        <aside id="modalQuestionNav" class="modal-backdrop">
            <div class="modal" style="max-width:520px;">
                <div class="modal-header">
                    <h3>Daftar Nomor Soal</h3>
                    <button type="button" class="btn btn-sm btn-gray" data-modal-close="modalQuestionNav">Tutup</button>
                </div>
                <div class="modal-body">
                    <p class="muted" style="margin:0 0 14px;font-size:12.5px;">Klik nomor untuk berpindah soal.</p>

                    <div class="nav-grid">
                        <?php foreach ($questions as $idx => $q): ?>
                            <?php
                            $isAns = (
                                !empty($q['selected_option_id'])
                                || !empty(trim((string)($q['answer_text'] ?? '')))
                                || !empty($q['answer_data'])
                            );
                            $isDbt = !empty($q['is_doubtful']);
                            $cls = [];
                            if ($idx === 0) $cls[] = 'current';
                            if ($isAns) $cls[] = 'answered';
                            if ($isDbt) $cls[] = 'doubtful';
                            ?>
                            <button type="button" class="nav-cell <?= implode(' ', $cls) ?>" id="nav-cell-<?= $idx ?>" data-qtype="<?= htmlspecialchars((string)$q['question_type'], ENT_QUOTES, 'UTF-8') ?>" onclick="navigateQuestion(<?= $idx ?>); closeModal('modalQuestionNav');">
                                <?= $idx + 1 ?>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <div class="nav-legend" style="margin-top:18px;padding-top:14px;border-top:1px solid var(--border);display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;font-size:12.5px;color:var(--ink-500);">
                        <div class="flex items-center gap-1">
                            <span style="width:14px;height:14px;border-radius:4px;background:var(--brand-900);"></span>
                            <span>Sudah Dijawab</span>
                        </div>
                        <div class="flex items-center gap-1">
                            <span style="width:14px;height:14px;border-radius:4px;background:#f5b544;"></span>
                            <span>Ragu-ragu</span>
                        </div>
                        <div class="flex items-center gap-1">
                            <span style="width:14px;height:14px;border-radius:4px;border:1px solid var(--border-strong);background:#fff;"></span>
                            <span>Belum Dijawab</span>
                        </div>
                    </div>

                    <div class="save-indicator" style="margin-top:16px;padding-top:14px;border-top:1px solid var(--border);display:flex;align-items:center;gap:8px;font-size:12.5px;color:var(--ink-500);">
                        <span class="status-dot" id="saveDot"></span>
                        <span id="saveStatus">Jawaban tersimpan otomatis</span>
                    </div>
                    <div id="proctorStatus" style="display:none;margin-top:10px;font-size:12px;color:var(--ink-500);">
                        <span class="status-dot status-online"></span> Kamera pengawas aktif
                    </div>

                    <div class="hint-strip" id="warningBox" style="margin-top:14px;<?= ((int)$state['warning_count'] > 0) ? '' : 'display:none;' ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                        <span>Peringatan fokus: <strong id="warningCount"><?= (int)$state['warning_count'] ?></strong> kali</span>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</div>

<div id="modalFullscreen" class="modal-backdrop" data-locked>
    <div class="modal is-sm">
        <div class="modal-header">
            <h3>Mode Layar Penuh</h3>
        </div>
        <div class="modal-body">
            <p style="font-size:13.5px;color:var(--ink-700);">Ujian harus dikerjakan dalam mode layar penuh. Klik tombol di bawah untuk masuk. Keluar dari fullscreen akan tercatat pengawas.</p>
            <button type="button" class="btn btn-primary btn-block" id="btnEnterFullscreen" onclick="enterFullscreen()">Masuk Fullscreen</button>
        </div>
    </div>
</div>

<div id="modalTabWarning" class="modal-backdrop" data-locked>
    <div class="modal is-sm">
        <div class="modal-header">
            <h3>Peringatan: Keluar Aplikasi</h3>
        </div>
        <div class="modal-body">
            <div class="alert alert-warning" style="font-size:13px;">Anda terdeteksi keluar dari aplikasi ujian (pindah tab atau aplikasi lain). Kejadian ini dicatat pengawas.</div>
            <p style="font-size:13.5px;color:var(--ink-700);">Peringatan Anda: <strong id="tabWarningCount">0</strong> dari <strong id="tabWarningMax">3</strong>. Melewati batas menandai sesi untuk ditinjau pengawas.</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-primary" data-modal-close="modalTabWarning">Lanjutkan Ujian</button>
        </div>
    </div>
</div>

<div id="finishModal" class="modal-backdrop">
    <div class="modal is-sm">
        <div class="modal-header">
            <h3>Konfirmasi Selesai Ujian</h3>
            <button type="button" class="modal-close" onclick="closeFinishModal()" aria-label="Tutup">&times;</button>
        </div>
        <div class="modal-body">
            <p style="font-size:13.5px;color:var(--ink-700);">Apakah Anda yakin ingin mengakhiri sesi ujian ini?</p>
            <div class="q-preview" style="margin-top:14px;font-size:12.5px;color:var(--ink-600);">
                <div>Jumlah soal terjawab: <strong id="modalAnsweredCount">0</strong> dari <?= $totalQuestions ?> soal</div>
                <div id="modalNonEssayInfo" style="margin-top:4px;color:#0f172a;"></div>
                <div id="modalEssayNote" style="margin-top:4px;color:#0369a1;display:none;">Soal esai tidak wajib diisi penuh dan dinilai manual oleh guru.</div>
                <div id="modalDoubtfulNotice" style="color:#9a5204;margin-top:6px;display:none;">
                    <strong>Perhatian:</strong> masih ada soal yang ditandai <em>ragu-ragu</em>.
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeFinishModal()">Lanjutkan Mengerjakan</button>
            <button type="button" class="btn btn-danger" id="btnConfirmFinish" onclick="submitFinishExam()">Ya, Selesaikan Ujian</button>
        </div>
    </div>
</div>

<div id="modalLocked" class="modal-backdrop" data-locked>
    <div class="modal is-sm">
        <div class="modal-header">
            <h3>Sesi Ujian Dikunci Pengawas</h3>
        </div>
        <div class="modal-body">
            <div class="alert alert-danger" style="font-size:13px;">Sesi ujian Anda telah dihentikan oleh pengawas. Anda tidak dapat menyimpan jawaban lagi.</div>
            <p style="font-size:13.5px;color:var(--ink-700);">Jawaban yang sudah tersimpan tetap aman di server sekolah. Hubungi pengawas bila Anda diizinkan melanjutkan.</p>
            <p style="font-size:12.5px;color:var(--ink-500);">Halaman ini akan dialihkan ke ringkasan ujian...</p>
        </div>
    </div>
</div>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
    const appEl = document.getElementById('examContainer');
    const sessionId = appEl.dataset.sessionId;
    const csrfToken = appEl.dataset.csrf;
    const deviceId = (function () {
        try {
            let id = localStorage.getItem('cbt_device_id');
            if (!id) {
                id = (window.crypto && typeof crypto.randomUUID === 'function')
                    ? crypto.randomUUID()
                    : Date.now().toString(36) + '-' + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2);
                localStorage.setItem('cbt_device_id', id);
            }
            document.cookie = 'cbt_device_id=' + encodeURIComponent(id) + '; path=/; max-age=31536000; SameSite=Lax';
            return id;
        } catch (_) {
            return '';
        }
    })();
    function examHeaders(extra) {
        return Object.assign({ 'X-Device-Id': deviceId }, extra || {});
    }
    let isSubmitting = false;
    let isLocked = false;
    function redirectAfterForcedLogout(res) {
        if (res.status !== 401) return false;
        window.location.href = '/login?next=' + encodeURIComponent('/student/exam/' + sessionId);
        return true;
    }
    // Sesi dibatalkan pengawas: hentikan pengerjaan dan beri tahu siswa sebelum
    // dialihkan ke ringkasan. Tanpa ini siswa hanya terlempar tanpa penjelasan.
    function lockExamSession() {
        if (isLocked) return;
        isLocked = true;
        isSubmitting = true;
        try { localStorage.removeItem(storageKey); } catch (_) {}
        openModal('modalLocked');
        setTimeout(function () {
            window.location.href = `/student/exam/${sessionId}/result`;
        }, 3000);
    }
    let remainingSeconds = parseInt(appEl.dataset.remaining, 10);
    let serverSyncEpoch = Date.now();
    let currentIndex = 0;
    const totalQuestions = <?= $totalQuestions ?>;
    let essayDebounceTimer = null;

    // Offline queue (tahan koneksi putus): jawaban tertahan disimpan di localStorage
    // agar selamat dari reload/tab tertutup, lalu dikirim ulang otomatis.
    const storageKey = `cbt_exam_${sessionId}_${appEl.dataset.examId}_${appEl.dataset.resetMarker || 'none'}`;
    const indexKey = `${storageKey}:index`;
    let buffer = {};
    try { buffer = JSON.parse(localStorage.getItem(storageKey) || '{}'); } catch (_) { buffer = {}; }
    try {
        const savedIndex = parseInt(localStorage.getItem(indexKey) || '0', 10);
        if (savedIndex > 0 && savedIndex < totalQuestions) {
            document.getElementById('pane-0').style.display = 'none';
            document.getElementById('nav-cell-0').classList.remove('current');
            document.getElementById(`pane-${savedIndex}`).style.display = 'block';
            document.getElementById(`nav-cell-${savedIndex}`).classList.add('current');
            currentIndex = savedIndex;
        }
    } catch (_) {}
    function persistBuffer() {
        try { localStorage.setItem(storageKey, JSON.stringify(buffer)); } catch (_) {}
    }
    function pendingCount() { return Object.keys(buffer).length; }

    let isFlushingQueue = false;

    // Timer Authoritative Countdown
    function updateTimer() {
        const elapsed = Math.floor((Date.now() - serverSyncEpoch) / 1000);
        const currentRemaining = Math.max(0, remainingSeconds - elapsed);

        const m = Math.floor(currentRemaining / 60);
        const s = currentRemaining % 60;
        const formatted = `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
        document.getElementById('timerDisplay').textContent = formatted;

        const box = document.getElementById('timerBox');
        if (currentRemaining <= 300) {
            box.classList.add('warning');
        } else {
            box.classList.remove('warning');
        }

        if (currentRemaining <= 0) {
            autoSubmitExpired();
        }
    }

    setInterval(updateTimer, 1000);
    updateTimer();

    // Sync with server state every 30 seconds
    async function syncServerState() {
        if (isLocked) return;
        try {
            const res = await fetch(`/api/sessions/${sessionId}/state`, {
                headers: examHeaders({ 'Cache-Control': 'no-store' })
            });
            const data = await res.json();
            if (redirectAfterForcedLogout(res)) return;
            if (data.ok && data.state) {
                remainingSeconds = parseInt(data.state.remaining_seconds, 10);
                serverSyncEpoch = Date.now();
                // Sinkronisasi berhasil: koneksi pulih bila sebelumnya dianggap putus
                if (offlineSince !== null) setOffline(false);
                if (data.state.status === 'cancelled') {
                    lockExamSession();
                    return;
                }
                if (data.state.status !== 'in_progress') {
                    window.location.href = `/student/exam/${sessionId}/result`;
                }
            }
        } catch (err) {
            // Network glitch; keep local countdown going
        }
    }
    setInterval(syncServerState, 15000);

    // Navigation between questions
    function navigateQuestion(idx) {
        if (idx < 0 || idx >= totalQuestions) return;
        document.getElementById(`pane-${currentIndex}`).style.display = 'none';
        document.getElementById(`nav-cell-${currentIndex}`).classList.remove('current');

        currentIndex = idx;
        document.getElementById(`pane-${currentIndex}`).style.display = 'block';
        document.getElementById(`nav-cell-${currentIndex}`).classList.add('current');
        try { localStorage.setItem(indexKey, String(idx)); } catch (_) {}
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // Saving state indicator
    function setSaveStatus(status, text) {
        const dot = document.getElementById('saveDot');
        const msg = document.getElementById('saveStatus');
        dot.className = 'status-dot';
        if (status === 'saving') {
            dot.classList.add('saving');
            msg.textContent = text || 'Menyimpan jawaban...';
        } else if (status === 'error') {
            dot.classList.add('error');
            msg.textContent = text || 'Gagal tersimpan ke server. Mencoba lagi...';
        } else {
            msg.textContent = text || 'Semua jawaban tersimpan';
        }
    }

    // Send Answer with Offline/Retry Queue
    async function sendAnswerPayload(payload) {
        if (isLocked) return null;
        setSaveStatus('saving');
        const sqId = payload.session_question_id;
        if (sqId) { buffer[sqId] = payload; persistBuffer(); }
        try {
            const res = await fetch(`/api/sessions/${sessionId}/answer`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken, 'X-Device-Id': deviceId
                },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (redirectAfterForcedLogout(res)) return null;
            if (!res.ok) {
                if (res.status === 409) {
                    // Sesi tidak aktif (mis. dikunci pengawas): cek status terbaru
                    // agar siswa langsung melihat alasan, bukan retry tanpa henti.
                    await syncServerState();
                    const inactive = new Error(data.message || 'Sesi ujian tidak aktif.');
                    inactive.sessionInactive = true;
                    throw inactive;
                }
                throw new Error(data.message || 'Gagal menyimpan.');
            }
            if (sqId) {
                // Jangan hapus payload yang lebih baru yang masuk saat request
                // sebelumnya masih berjalan.
                if (buffer[sqId] === payload) {
                    delete buffer[sqId];
                    persistBuffer();
                }
            }
            setSaveStatus('saved');
            return data;
        } catch (err) {
            setSaveStatus('error', err.message);
            if (err.sessionInactive || isLocked) {
                throw err;
            }
            setOffline(true);
            scheduleQueueFlush();
            throw err;
        }
    }

    function scheduleQueueFlush() {
        if (isFlushingQueue) return;
        isFlushingQueue = true;
        setTimeout(flushQueue, isOfflineNow() ? 5000 : 2000);
    }

    async function flushQueue() {
        const ids = Object.keys(buffer);
        if (ids.length === 0) {
            isFlushingQueue = false;
            setSaveStatus('saved');
            return;
        }
        if (isOfflineNow()) {
            isFlushingQueue = false;
            return;
        }
        setSaveStatus('saving', `Mengirim ${ids.length} jawaban tertahan...`);
        try {
            await sendAnswerPayload(buffer[ids[0]]);
        } catch (_) {}
        setTimeout(flushQueue, 1500);
    }

    // Kirim semua jawaban tertahan sekarang (dipakai sebelum mengakhiri ujian)
    async function flushAllNow(maxMs = 20000) {
        const deadline = Date.now() + maxMs;
        let guard = 0;
        while (pendingCount() > 0 && guard < 300 && Date.now() < deadline) {
            guard++;
            const id = Object.keys(buffer)[0];
            try {
                await sendAnswerPayload(buffer[id]);
            } catch (_) {
                if (Date.now() >= deadline) break;
                await new Promise(r => setTimeout(r, 1500));
            }
        }
        return pendingCount() === 0;
    }

    // Option selection (Single Choice)
    async function onSelectOption(sessionQuestionId, optionId, idx) {
        const pane = document.getElementById(`pane-${idx}`);
        pane.querySelectorAll('.option-item').forEach(el => el.classList.remove('selected'));
        document.getElementById(`label-opt-${optionId}`).classList.add('selected');

        const nav = document.getElementById(`nav-cell-${idx}`);
        nav.classList.add('answered');

        await sendAnswerPayload({
            session_question_id: sessionQuestionId,
            selected_option_id: optionId
        });
    }

    // Multiple Choice (select all that apply)
    async function onToggleMultiple(sessionQuestionId, idx) {
        const pane = document.getElementById(`pane-${idx}`);
        if (!pane) return;

        const selected = [];
        pane.querySelectorAll('input[data-option-id]').forEach(input => {
            const label = input.closest('.option-item');
            if (label) label.classList.toggle('selected', input.checked);
            if (input.checked) selected.push(parseInt(input.value, 10));
        });

        const nav = document.getElementById(`nav-cell-${idx}`);
        nav.classList.toggle('answered', selected.length > 0);

        await sendAnswerPayload({
            session_question_id: sessionQuestionId,
            answer_json: { selected_option_ids: selected }
        });
    }

    // Matching (choose right-hand pair for each statement)
    async function onSelectMatch(sessionQuestionId, idx) {
        const pane = document.getElementById(`pane-${idx}`);
        if (!pane) return;

        const pairs = {};
        let hasPair = false;
        pane.querySelectorAll('[data-match-select]').forEach(select => {
            if (select.value !== '') {
                pairs[select.dataset.matchSelect] = select.value;
                hasPair = true;
            }
        });

        const nav = document.getElementById(`nav-cell-${idx}`);
        nav.classList.toggle('answered', hasPair);

        await sendAnswerPayload({
            session_question_id: sessionQuestionId,
            answer_json: { pairs }
        });
    }

    // Short answer / essay input with debouncing
    function onInputTextAnswer(sessionQuestionId, text, idx) {
        setSaveStatus('saving', 'Mengetik...');
        clearTimeout(essayDebounceTimer);

        const nav = document.getElementById(`nav-cell-${idx}`);
        nav.classList.toggle('answered', text.trim() !== '');

        const payload = {
            session_question_id: sessionQuestionId,
            answer_text: text
        };
        // Simpan versi terbaru ke buffer segera agar reload/tutup tab/finish
        // tidak kehilangan ketikan yang belum sempat dikirim.
        buffer[sessionQuestionId] = payload;
        persistBuffer();

        const secondsLeft = remainingSeconds - Math.floor((Date.now() - serverSyncEpoch) / 1000);
        if (secondsLeft <= 5) {
            sendAnswerPayload(payload).catch(function () {});
            return;
        }

        essayDebounceTimer = setTimeout(async () => {
            try {
                await sendAnswerPayload(payload);
            } catch (_) {}
        }, 800);
    }

    // Toggle Doubtful
    async function onToggleDoubtful(sessionQuestionId, idx) {
        try {
            const res = await fetch(`/api/sessions/${sessionId}/doubtful`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken, 'X-Device-Id': deviceId
                },
                body: JSON.stringify({ session_question_id: sessionQuestionId })
            });
            const data = await res.json();
            if (data.ok) {
                const btn = document.getElementById(`btn-doubtful-${idx}`);
                const txt = document.getElementById(`doubtful-text-${idx}`);
                const nav = document.getElementById(`nav-cell-${idx}`);

                if (data.is_doubtful) {
                    btn.classList.add('active');
                    txt.textContent = 'Ragu-ragu (Ditandai)';
                    nav.classList.add('doubtful');
                } else {
                    btn.classList.remove('active');
                    txt.textContent = 'Tandai Ragu-ragu';
                    nav.classList.remove('doubtful');
                }
            }
        } catch (err) {
            window.showToast({ variant: 'danger', message: 'Gagal memperbarui status ragu-ragu: ' + err.message });
        }
    }

    // Browser Event Monitoring (Visibility & Fullscreen)
    async function sendEvent(type, extraDetails) {
        try {
            const details = {
                visibility: document.visibilityState,
                fullscreen: Boolean(document.fullscreenElement),
                client_time: new Date().toISOString()
            };
            if (extraDetails && typeof extraDetails === 'object') {
                Object.keys(extraDetails).forEach(k => { details[k] = extraDetails[k]; });
            }
            const res = await fetch(`/api/sessions/${sessionId}/event`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken, 'X-Device-Id': deviceId
                },
                body: JSON.stringify({
                    event_type: type,
                    details: details
                })
            });
            const data = await res.json();
            if (data.ok && data.warning_count !== undefined) {
                lastWarningCount = parseInt(data.warning_count, 10) || 0;
                const box = document.getElementById('warningBox');
                document.getElementById('warningCount').textContent = lastWarningCount;
                box.style.display = (lastWarningCount > 0) ? 'block' : 'none';
            }
        } catch (_) {}
    }

    let lastEventAt = 0;
    let lastWarningCount = 0;
    function debouncedEvent(type) {
        const now = Date.now();
        if (now - lastEventAt < 2000) return;
        lastEventAt = now;
        sendEvent(type);
    }

    // === Paksa fullscreen (modal peringatan) ===
    const maxWarnings = parseInt(appEl.dataset.maxWarnings, 10) || 3;
    document.getElementById('tabWarningMax').textContent = maxWarnings;

    function isFullscreen() {
        return Boolean(document.fullscreenElement || document.webkitFullscreenElement);
    }

    function supportsFullscreen() {
        const el = document.documentElement;
        return Boolean(el.requestFullscreen || el.webkitRequestFullscreen || el.mozRequestFullScreen || el.msRequestFullscreen);
    }

    function allowExamWithoutFullscreen() {
        appEl.classList.remove('exam-locked-blur');
        closeModal('modalFullscreen');
        initProctorCamera();
    }

    function enterFullscreen() {
        const el = document.documentElement;
        const req = el.requestFullscreen || el.webkitRequestFullscreen || el.mozRequestFullScreen || el.msRequestFullscreen;
        if (!req) {
            allowExamWithoutFullscreen();
            return;
        }
        try {
            const p = req.call(el);
            if (p && typeof p.then === 'function') {
                p.then(() => allowExamWithoutFullscreen()).catch(() => allowExamWithoutFullscreen());
            } else {
                allowExamWithoutFullscreen();
            }
        } catch (_) {
            allowExamWithoutFullscreen();
        }
    }

    function onFullscreenChange() {
        if (!supportsFullscreen()) return;
        if (!isFullscreen()) {
            appEl.classList.add('exam-locked-blur');
            debouncedEvent('fullscreen_exit');
            openModal('modalFullscreen');
        } else {
            allowExamWithoutFullscreen();
        }
    }
    document.addEventListener('fullscreenchange', onFullscreenChange);
    document.addEventListener('webkitfullscreenchange', onFullscreenChange);

    // Tampilan awal: wajib masuk fullscreen pada browser yang mendukung;
    // pada perangkat iOS/iPhone yang tidak mendukung Fullscreen API, izinkan masuk langsung.
    window.addEventListener('load', () => {
        if (supportsFullscreen() && !isFullscreen()) {
            appEl.classList.add('exam-locked-blur');
            openModal('modalFullscreen');
        } else {
            appEl.classList.remove('exam-locked-blur');
        }
        initProctorCamera();
    });

    // === Peringatan modal saat pindah tab/aplikasi ===
    let pendingTabWarning = false;
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') {
            debouncedEvent('visibility_hidden');
            pendingTabWarning = true;
        } else if (pendingTabWarning) {
            pendingTabWarning = false;
            document.getElementById('tabWarningCount').textContent = lastWarningCount;
            openModal('modalTabWarning');
        } else {
            // Kembali ke tab: cek status sesi segera agar pembatalan pengawas
            // langsung terlihat tanpa menunggu interval berikutnya.
            syncServerState();
        }
    });

    // === Kamera pengawasan (ANBK/TKA style) ===
    let cameraStream = null;
    let cameraRequested = false;

    async function initProctorCamera() {
        if (cameraRequested || appEl.dataset.camera !== '1' || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) return;
        cameraRequested = true;
        try {
            cameraStream = await navigator.mediaDevices.getUserMedia({ video: { width: 320 }, audio: false });
            const video = document.createElement('video');
            video.style.display = 'none';
            video.setAttribute('playsinline', '');
            video.srcObject = cameraStream;
            document.body.appendChild(video);
            await video.play();
            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d');
            const shot = () => {
                if (isOfflineNow()) return;
                if (!cameraStream || cameraStream.getVideoTracks()[0].readyState !== 'live') return;
                canvas.width = 320;
                canvas.height = Math.round(320 * (video.videoHeight || 240) / (video.videoWidth || 320));
                ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                canvas.toBlob(async (blob) => {
                    if (!blob) return;
                    const fd = new FormData();
                    fd.append('shot', blob, 'shot.jpg');
                    try {
                        await fetch(`/api/sessions/${sessionId}/proctor-shot`, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrfToken, 'X-Device-Id': deviceId },
                            body: fd
                        });
                    } catch (_) {}
                }, 'image/jpeg', 0.5);
            };
            shot();
            setInterval(shot, 60000);
            document.getElementById('proctorStatus').style.display = 'block';
        } catch (err) {
            // Izin kamera ditolak: tidak menghukum siswa, tetapi catat agar
            // pengawas tahu snapshot tidak tersedia.
            sendEvent('camera_denied');
        }
    }
    function stopProctorCamera() {
        if (cameraStream) {
            cameraStream.getTracks().forEach(t => t.stop());
            cameraStream = null;
        }
    }
    // === Toast peringatan pelanggaran & pemblokiran keras copy/paste/klik kanan/shortcut ===
    function showExamWarningToast(msg) {
        let el = document.getElementById('examWarningToast');
        if (!el) {
            el = document.createElement('div');
            el.id = 'examWarningToast';
            el.style.cssText = 'position:fixed;top:18px;right:18px;z-index:9999;background:#b91c1c;color:#fff;padding:12px 16px;border-radius:12px;font-size:13px;font-weight:700;box-shadow:0 12px 28px rgba(185,28,28,0.35);max-width:340px;';
            document.body.appendChild(el);
        }
        el.textContent = msg;
        el.style.display = 'block';
        clearTimeout(el._hideTimer);
        el._hideTimer = setTimeout(() => { el.style.display = 'none'; }, 3500);
    }

    document.addEventListener('copy', (e) => {
        e.preventDefault();
        debouncedEvent('copy_attempt');
        showExamWarningToast('Menyalin soal dilarang dan dicatat pengawas.');
    });
    document.addEventListener('paste', (e) => {
        e.preventDefault();
        debouncedEvent('paste_attempt');
        showExamWarningToast('Menempel teks (paste) dilarang selama ujian.');
    });
    document.addEventListener('contextmenu', (e) => {
        e.preventDefault();
        debouncedEvent('context_menu');
        showExamWarningToast('Klik kanan dinonaktifkan selama ujian.');
    });
    document.addEventListener('keydown', (e) => {
        const key = (e.key || '').toLowerCase();
        if (key === 'f12' || (e.ctrlKey && e.shiftKey && ['i', 'j', 'c'].includes(key)) || (e.ctrlKey && ['c', 'v', 'x', 'u', 'p'].includes(key))) {
            e.preventDefault();
            debouncedEvent('shortcut_attempt');
            showExamWarningToast('Pintasan keyboard tersebut dinonaktifkan selama ujian.');
        }
    });

    // === Zoom Font & Gambar Soal ===
    let examFontSize = 15.5;
    function adjustExamFont(delta) {
        examFontSize = Math.max(13, Math.min(22, examFontSize + delta * 1.5));
        document.querySelectorAll('.question-text, .answer-option .text').forEach((el) => {
            el.style.fontSize = examFontSize + 'px';
        });
    }
    function openExamImageZoom(src) {
        let modal = document.getElementById('modalImageZoom');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'modalImageZoom';
            modal.className = 'modal-backdrop';
            modal.innerHTML = '<div class="modal" style="max-width:90vw;width:auto;"><div class="modal-header"><h3>Perbesar Gambar</h3><button type="button" class="btn btn-sm btn-gray" onclick="closeModal(\'modalImageZoom\')">Tutup</button></div><div class="modal-body" style="text-align:center;"><img id="zoomedExamImg" src="" alt="" style="max-width:100%;max-height:75vh;border-radius:10px;"></div></div>';
            document.body.appendChild(modal);
        }
        document.getElementById('zoomedExamImg').src = src;
        openModal('modalImageZoom');
    }

    // === Status Tombol Selesai Saat Soal Terisi (Esai Opsional) ===
    function refreshFinishButtonState() {
        const cells = Array.from(document.querySelectorAll('.nav-cell'));
        const nonEssay = cells.filter(c => (c.dataset.qtype || '') !== 'essay');
        const nonEssayDone = nonEssay.filter(c => c.classList.contains('answered')).length;
        const totalDone = cells.filter(c => c.classList.contains('answered')).length;
        const btn = document.getElementById('topbarFinishBtn');
        if (!btn) return;
        if (nonEssay.length > 0 && nonEssayDone === nonEssay.length) {
            btn.classList.remove('btn-danger');
            btn.classList.add('btn-primary');
            btn.innerHTML = `Kirim / Selesai (${totalDone}/${cells.length})`;
        } else {
            btn.classList.remove('btn-primary');
            btn.classList.add('btn-danger');
            btn.innerHTML = `Selesai Ujian (${totalDone}/${cells.length})`;
        }
    }
    const navObserver = new MutationObserver(refreshFinishButtonState);
    document.querySelectorAll('.nav-cell').forEach(cell => navObserver.observe(cell, { attributes: true, attributeFilter: ['class'] }));
    window.addEventListener('load', refreshFinishButtonState);

    // === Tahan koneksi putus ===
    let offlineSince = null;
    let lostSent = false;

    function isOfflineNow() {
        return !navigator.onLine || offlineSince !== null;
    }

    function setOffline(on) {
        const banner = document.getElementById('offlineBanner');
        if (on) {
            if (offlineSince === null) offlineSince = Date.now();
            if (!lostSent) {
                lostSent = true;
                sendEvent('connection_lost');
            }
            banner.hidden = false;
        } else {
            if (offlineSince !== null) {
                const secs = Math.min(86400, Math.max(0, Math.round((Date.now() - offlineSince) / 1000)));
                // Bila event "lost" sempat terkirim, cukup catat durasi via event restore
                sendEvent('connection_restored', lostSent ? { offline_seconds: secs } : undefined);
            }
            offlineSince = null;
            lostSent = false;
            banner.hidden = true;
            scheduleQueueFlush();
            syncServerState();
        }
    }

    window.addEventListener('offline', () => setOffline(true));
    window.addEventListener('online', () => setOffline(false));

    // Pulihkan jawaban yang tertahan saat koneksi putus sebelumnya (reload/tab tertutup)
    (function restoreBuffered() {
        const ids = Object.keys(buffer);
        if (ids.length === 0) return;
        let restored = 0;
        ids.forEach(function (id) {
            if (applyAnswerToUi(buffer[id])) restored++;
        });
        if (restored > 0) {
            setSaveStatus('saving', `Memulihkan ${restored} jawaban tertahan...`);
            scheduleQueueFlush();
        } else {
            buffer = {};
            persistBuffer();
        }
    })();

    function applyAnswerToUi(p) {
        if (!p || !p.session_question_id) return false;
        const pane = document.querySelector(`.question-pane[data-sq="${p.session_question_id}"]`);
        if (!pane) return false;
        const idx = pane.id.replace('pane-', '');
        const nav = document.getElementById(`nav-cell-${idx}`);

        if (p.selected_option_id !== undefined && p.selected_option_id !== null) {
            const input = pane.querySelector(`input[type="radio"][value="${p.selected_option_id}"]`);
            if (!input) return false;
            input.checked = true;
            const label = input.closest('.option-item');
            if (label) label.classList.add('selected');
            if (nav) nav.classList.add('answered');
            return true;
        }

        if (p.answer_text !== undefined && p.answer_text !== null) {
            const ta = pane.querySelector('textarea');
            if (!ta) return false;
            ta.value = p.answer_text;
            if (nav) nav.classList.toggle('answered', p.answer_text.trim() !== '');
            return true;
        }

        if (p.answer_json) {
            let data = p.answer_json;
            if (typeof data === 'string') {
                try { data = JSON.parse(data); } catch (_) { return false; }
            }
            if (Array.isArray(data.selected_option_ids)) {
                let any = false;
                pane.querySelectorAll('input[data-option-id]').forEach(function (cb) {
                    const on = data.selected_option_ids.includes(parseInt(cb.value, 10));
                    cb.checked = on;
                    cb.closest('.option-item').classList.toggle('selected', on);
                    if (on) any = true;
                });
                if (nav) nav.classList.toggle('answered', any);
                return true;
            }
            if (data.pairs && typeof data.pairs === 'object') {
                let any = false;
                Object.keys(data.pairs).forEach(function (optId) {
                    const sel = pane.querySelector(`[data-match-select="${optId}"]`);
                    if (sel) { sel.value = data.pairs[optId]; any = true; }
                });
                if (nav) nav.classList.toggle('answered', any);
                return true;
            }
        }
        return false;
    }

    // Cegah penutupan tab saat masih ada jawaban yang belum terkirim
    window.addEventListener('beforeunload', function (e) {
        if (pendingCount() > 0 && !isSubmitting) {
            e.preventDefault();
            e.returnValue = 'Masih ada jawaban yang belum terkirim ke server. Tetap keluar?';
            return e.returnValue;
        }
    });

    // Kirim jawaban terakhir saat halaman ditutup/dipindah. keepalive membuat
    // request tetap berjalan walau halaman sudah dilepas browser.
    window.addEventListener('pagehide', function () {
        if (isLocked) return;
        clearTimeout(essayDebounceTimer);
        Object.keys(buffer).forEach(function (id) {
            const payload = buffer[id];
            if (!payload) return;
            try {
                fetch(`/api/sessions/${sessionId}/answer`, {
                    method: 'POST',
                    keepalive: true,
                    headers: examHeaders({
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }),
                    body: JSON.stringify(payload)
                }).catch(function () {});
            } catch (_) {}
        });
    });

    // Finish Modal & Submission
    function openFinishModal() {
        let answered = 0;
        let doubtful = 0;
        let nonEssayTotal = 0;
        let nonEssayAnswered = 0;
        let essayTotal = 0;
        document.querySelectorAll('.nav-cell').forEach(cell => {
            const isEssay = (cell.dataset.qtype || '') === 'essay';
            const isAns = cell.classList.contains('answered');
            if (isAns) answered++;
            if (cell.classList.contains('doubtful')) doubtful++;
            if (isEssay) {
                essayTotal++;
            } else {
                nonEssayTotal++;
                if (isAns) nonEssayAnswered++;
            }
        });

        document.getElementById('modalAnsweredCount').textContent = answered;
        const neInfo = document.getElementById('modalNonEssayInfo');
        if (neInfo) {
            neInfo.textContent = nonEssayTotal > 0
                ? `Soal objektif terjawab: ${nonEssayAnswered} dari ${nonEssayTotal} soal.`
                : '';
        }
        const eNote = document.getElementById('modalEssayNote');
        if (eNote) {
            eNote.style.display = essayTotal > 0 ? 'block' : 'none';
        }
        const dNotice = document.getElementById('modalDoubtfulNotice');
        dNotice.style.display = (doubtful > 0) ? 'block' : 'none';

        document.getElementById('finishModal').classList.add('open');
    }

    function closeFinishModal() {
        document.getElementById('finishModal').classList.remove('open');
    }

    async function submitFinishExam() {
        if (isSubmitting || isLocked) return;
        isSubmitting = true;
        const btn = document.getElementById('btnConfirmFinish');
        btn.disabled = true;
        btn.textContent = 'Mengirim Jawaban...';
        clearTimeout(essayDebounceTimer);

        // Pastikan semua jawaban tertahan terkirim sebelum menutup sesi.
        // Jangan menutup sesi bila masih ada jawaban yang belum masuk server.
        if (navigator.onLine) {
            const flushed = await flushAllNow();
            if (!flushed) {
                window.showToast({ variant: 'danger', message: 'Masih ada jawaban yang belum tersimpan. Periksa koneksi lalu coba lagi.' });
                isSubmitting = false;
                btn.disabled = false;
                btn.textContent = 'Ya, Selesaikan Ujian';
                return;
            }
        } else if (pendingCount() > 0) {
            window.showToast({ variant: 'warning', message: 'Koneksi terputus dan masih ada jawaban tertahan. Sambungkan internet lalu coba lagi.' });
            isSubmitting = false;
            btn.disabled = false;
            btn.textContent = 'Ya, Selesaikan Ujian';
            return;
        }

        try {
            const res = await fetch(`/api/sessions/${sessionId}/finish`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken, 'X-Device-Id': deviceId
                }
            });
            const data = await res.json();
            if (redirectAfterForcedLogout(res)) return;
            if (!res.ok) throw new Error(data.message || 'Gagal mengirim ujian.');
            try { localStorage.removeItem(storageKey); } catch (_) {}
            window.location.href = data.redirect || `/student/exam/${sessionId}/result`;
        } catch (err) {
            if (!navigator.onLine) {
                window.showToast({ variant: 'warning', message: 'Koneksi terputus. Jawaban aman di perangkat; ujian dikirim otomatis saat koneksi kembali.' });
                const handler = () => {
                    window.removeEventListener('online', handler);
                    submitFinishExam();
                };
                window.addEventListener('online', handler);
            } else {
                window.showToast({ variant: 'danger', message: 'Gagal mengakhiri ujian: ' + err.message });
                isSubmitting = false;
                btn.disabled = false;
                btn.textContent = 'Ya, Selesaikan Ujian';
            }
        }
    }

    async function autoSubmitExpired() {
        if (isSubmitting || isLocked) return;
        isSubmitting = true;
        clearTimeout(essayDebounceTimer);
        // Waktu habis: kirim dulu jawaban yang masih tertahan (best effort),
        // lalu tutup sesi. Server tetap menolak jawaban setelah ends_at.
        if (navigator.onLine && pendingCount() > 0) {
            try { await flushAllNow(8000); } catch (_) {}
        }
        try {
            const res = await fetch(`/api/sessions/${sessionId}/finish`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken, 'X-Device-Id': deviceId
                }
            });
            const data = await res.json();
            if (redirectAfterForcedLogout(res)) return;
            try { localStorage.removeItem(storageKey); } catch (_) {}
            window.location.href = data.redirect || `/student/exam/${sessionId}/result`;
        } catch (_) {
            // Koneksi putus saat waktu habis: coba lagi tiap 5 detik sampai server dijangkau
            isSubmitting = false;
            setTimeout(autoSubmitExpired, 5000);
        }
    }
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'exams';
$examMode = true;
require dirname(__DIR__) . '/layouts/student.php';
