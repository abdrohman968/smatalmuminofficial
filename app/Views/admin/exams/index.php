<?php
ob_start();
/**
 * @var array $exams
 * @var array $pagination
 * @var array $subjects
 * @var array $classes
 * @var array $filters
 * @var string $csrf
 */
$hasFilter = trim((string)($filters['search'] ?? '')) !== ''
    || (int)($filters['subject_id'] ?? 0) > 0
    || trim((string)($filters['status'] ?? '')) !== '';

$dayNames = ['Sun' => 'Min', 'Mon' => 'Sen', 'Tue' => 'Sel', 'Wed' => 'Rab', 'Thu' => 'Kam', 'Fri' => 'Jum', 'Sat' => 'Sab'];
$monthNames = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];

$formatDateTime = static function (?string $value) use ($dayNames, $monthNames): string {
    $raw = trim((string)$value);
    if ($raw === '') {
        return '-';
    }
    $ts = strtotime($raw);
    if ($ts === false) {
        return '-';
    }
    $day = $dayNames[date('D', $ts)] ?? date('D', $ts);
    $month = $monthNames[(int)date('n', $ts)] ?? date('M', $ts);
    return $day . ', ' . date('d', $ts) . ' ' . $month . ' ' . date('Y', $ts) . ' • ' . date('H:i', $ts);
};

$statusLabels = ['published' => 'Aktif', 'draft' => 'Draft', 'archived' => 'Arsip'];
$yesNo = static fn(bool $value): string => $value ? 'Ya' : 'Tidak';
$isAdmin = (string)(\App\Core\Auth::user()['role'] ?? '') === 'admin';
?>
<div class="page-head exam-page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><path d="m9 16 2 2 4-4"/></svg>
            </span>
            Jadwal Ujian
        </h1>
        <p>Jadwal &amp; Manajemen Ujian: atur durasi, token, dan publikasi CBT.</p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-primary" data-modal-open="modalCreateExam" aria-label="Buat Jadwal Ujian Baru">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
            Buat Jadwal Baru
        </button>
    </div>
</div>

<form method="get" action="/admin/exams" class="filter-card exam-filter-card" data-auto-filter>
    <div class="filter-grid exam-filter-grid">
        <div class="search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
            <input type="text" name="search" placeholder="Cari judul atau mata pelajaran..." aria-label="Cari ujian" value="<?= htmlspecialchars((string)($filters['search'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <select name="subject_id" class="filter-select" aria-label="Mata pelajaran">
            <option value="">Semua Mapel</option>
            <?php
            $subjectOptionsSelected = $filters['subject_id'] ?? null;
            require dirname(__DIR__, 1) . '/subjects/_subject_options.php';
            ?>
        </select>
        <select name="status" class="filter-select" aria-label="Status ujian">
            <option value="">Semua Status</option>
            <option value="published" <?= ($filters['status'] ?? '') === 'published' ? 'selected' : '' ?>>Aktif</option>
            <option value="draft" <?= ($filters['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
            <option value="archived" <?= ($filters['status'] ?? '') === 'archived' ? 'selected' : '' ?>>Arsip</option>
        </select>
        <button type="submit" class="sr-only">Terapkan filter</button>
    </div>
</form>

<?php if (empty($exams)): ?>
    <div class="table-card">
        <div class="empty-state">
            <span class="empty-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4M16 2v4M3 10h18"/></svg>
            </span>
            <?php if ($hasFilter): ?>
                <h3>Jadwal Ujian Tidak Ditemukan</h3>
                <p>Tidak ada jadwal ujian yang cocok dengan kata kunci atau filter yang dipilih.</p>
            <?php else: ?>
                <h3>Belum Ada Jadwal Ujian</h3>
                <p>Buat jadwal ujian baru untuk memulai pelaksanaan CBT bagi siswa.</p>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div class="exam-cards">
        <?php $editModals = ''; ?>
        <?php foreach ($exams as $exam): ?>
            <?php
            $examId = (int)$exam['id'];
            $status = (string)($exam['status'] ?? 'draft');
            $isPublished = $status === 'published';
            $statusLabel = $statusLabels[$status] ?? 'Draft';
            $classNames = trim((string)($exam['class_names'] ?? ''));
            $hasToken = (int)($exam['usable_tokens_count'] ?? 0) > 0;
            $sessionsCount = (int)($exam['sessions_count'] ?? 0);
            $questionsCount = (int)($exam['questions_count'] ?? 0);
            $lateTolerance = max(0, (int)($exam['late_tolerance_minutes'] ?? 0));
            $examTitle = (string)($exam['title'] ?? '');
            $detailUrl = '/admin/exams/' . $examId . '/questions';
            ?>
            <article class="exam-card <?= $isPublished ? 'is-published' : 'is-inactive' ?>">
                <div class="exam-card-head">
                    <div class="exam-card-heading">
                        <a class="exam-card-title" href="<?= $detailUrl ?>" title="Atur soal ujian ini">
                            <?= htmlspecialchars($examTitle, ENT_QUOTES, 'UTF-8') ?>
                        </a>
                        <span class="exam-card-subject"><?= htmlspecialchars((string)($exam['subject_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="exam-card-classes">Kelas: <?= htmlspecialchars($classNames !== '' ? $classNames : 'Belum ditetapkan', ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="exam-card-tools">
                        <?php /* Pintasan kartu hanya token (modal). Monitoring & rekap
                                 diakses dari menu sidebar; alokasi soal lewat judul kartu. */ ?>
                        <a class="exam-card-tool" href="#" onclick="openModal('modalToken<?= $examId ?>'); return false;" data-tip="Token ujian" aria-label="Token ujian">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M17 5l3 3M15 7l3 3"/></svg>
                        </a>
                    </div>
                </div>

                <div class="exam-card-body">
                    <div class="exam-card-row">
                        <span class="exam-card-label">Mulai</span>
                        <span class="exam-card-value"><?= htmlspecialchars($formatDateTime((string)($exam['opens_at'] ?? '')), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="exam-card-row">
                        <span class="exam-card-label">Sampai</span>
                        <span class="exam-card-value"><?= htmlspecialchars($formatDateTime((string)($exam['closes_at'] ?? '')), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="exam-card-row">
                        <span class="exam-card-label">Durasi</span>
                        <span class="exam-card-value"><?= (int)$exam['duration_minutes'] ?> menit</span>
                    </div>
                    <div class="exam-card-row">
                        <span class="exam-card-label">Toleransi</span>
                        <span class="exam-card-value"><?= $lateTolerance > 0 ? $lateTolerance . ' menit' : 'Tanpa toleransi' ?></span>
                    </div>
                    <div class="exam-card-row">
                        <span class="exam-card-label">Soal</span>
                        <span class="exam-card-value">
                            <?= $questionsCount ?> butir
                            <?php if (!empty($exam['question_type_counts'])): ?>
                                <span class="exam-card-typebreakdown"><?php
                                    $breakdown = [];
                                    foreach ($exam['question_type_counts'] as $typeKey => $typeQty) {
                                        $breakdown[] = \App\Support\QuestionTypes::shortLabel($typeKey) . ' ' . $typeQty;
                                    }
                                    echo htmlspecialchars(implode(' · ', $breakdown), ENT_QUOTES, 'UTF-8');
                                ?></span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="exam-card-row">
                        <span class="exam-card-label">Token</span>
                        <span class="exam-card-value">
                            <?php if (!empty($exam['active_token'])): ?>
                                <code class="exam-card-token" style="cursor:pointer;" title="Klik untuk salin token"
                                      data-copy-token="<?= htmlspecialchars((string)$exam['active_token'], ENT_QUOTES, 'UTF-8') ?>"
                                      onclick="copyExamToken(this)"><?= htmlspecialchars((string)$exam['active_token'], ENT_QUOTES, 'UTF-8') ?></code>
                            <?php elseif ($hasToken): ?>
                                <a class="exam-card-token" href="#" onclick="openModal('modalToken<?= $examId ?>'); return false;">Token aktif tersedia</a>
                            <?php else: ?>
                                <a class="muted" href="#" onclick="openModal('modalToken<?= $examId ?>'); return false;">Belum ada token</a>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="exam-card-row">
                        <span class="exam-card-label">Status</span>
                        <span class="exam-card-value exam-card-status is-<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>

                <?php if ($status === 'draft' && (int)($exam['questions_count'] ?? 0) > 0 && (int)($exam['classes_count'] ?? 0) > 0): ?>
                    <form method="post" action="/admin/exams/<?= $examId ?>/status" class="exam-card-status-form"
                          data-confirm="Publikasikan jadwal ini? Siswa akan melihatnya setelah ini."
                          data-confirm-title="Publikasikan Jadwal Ujian?"
                          data-confirm-ok="Publikasikan"
                          data-confirm-danger="false">
                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="status" value="published">
                        <button type="submit" class="exam-card-btn is-publish">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="3"/></svg>
                            Publikasikan
                        </button>
                    </form>
                <?php elseif ($status === 'draft'): ?>
                    <p class="exam-card-publish-hint">Tambahkan minimal 1 soal dan 1 kelas sebelum publikasi.</p>
                <?php elseif ($isPublished): ?>
                    <form method="post" action="/admin/exams/<?= $examId ?>/status" class="exam-card-status-form"
                          data-confirm="Arsipkan jadwal ini? Siswa tidak akan melihatnya lagi."
                          data-confirm-title="Arsipkan Jadwal Ujian?"
                          data-confirm-ok="Arsipkan">
                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="status" value="archived">
                        <button type="submit" class="exam-card-btn is-archive">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="4" rx="1"/><path d="M5 8v11a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8M10 12h4"/></svg>
                            Arsipkan
                        </button>
                    </form>
                <?php endif; ?>

                <div class="exam-card-footer">
                    <button type="button" class="exam-card-btn is-edit" data-modal-open="modalEditExam<?= $examId ?>" aria-label="Edit jadwal <?= htmlspecialchars($examTitle, ENT_QUOTES, 'UTF-8') ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                        Edit
                    </button>
                    <form method="post" action="/admin/exams/<?= $examId ?>/delete" class="exam-card-delete-form"
                          data-confirm="Hapus jadwal ini? Tanpa riwayat peserta ujian dihapus permanen. Bila ada sesi peserta, status hanya diubah ke arsip."
                          data-confirm-title="Hapus Jadwal Ujian?"
                          data-confirm-ok="Hapus Jadwal"
                          data-ajax-form>
                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="exam-card-btn is-delete">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                            Hapus
                        </button>
                    </form>
                    <?php if ($isAdmin && !$isPublished && $sessionsCount === 0): ?>
                        <?php /* Force delete dinonaktifkan untuk ujian diterbitkan/berriwayat demi keamanan data ujian. */ ?>
                    <?php endif; ?>
                </div>
            </article>
            <?php
            ob_start();
            require __DIR__ . '/_edit_modal.php';
            require __DIR__ . '/_token_modal.php';
            $editModals .= ob_get_clean();
            ?>
        <?php endforeach; ?>
    </div>
    <?= $editModals ?>

    <?php if (($pagination['last_page'] ?? 1) > 1): ?>
        <?php
        $currentPage = max(1, (int)($pagination['page'] ?? 1));
        $lastPage = max(1, (int)($pagination['last_page'] ?? 1));
        $windowStart = max(1, $currentPage - 3);
        $windowEnd = min($lastPage, $windowStart + 6);
        $windowStart = max(1, $windowEnd - 6);
        $pageUrl = static fn(int $page): string => '?page=' . $page
            . '&search=' . urlencode((string)($filters['search'] ?? ''))
            . '&subject_id=' . urlencode((string)($filters['subject_id'] ?? ''))
            . '&status=' . urlencode((string)($filters['status'] ?? ''));
        ?>
        <div class="exam-pagination">
            <span>Menampilkan <?= $currentPage ?> dari <?= $lastPage ?> halaman • <?= (int)$pagination['total'] ?> ujian</span>
            <div class="pagination-links">
                <?php if ($currentPage > 1): ?>
                    <a class="page-link" href="<?= $pageUrl($currentPage - 1) ?>" aria-label="Halaman sebelumnya">&lsaquo;</a>
                <?php endif; ?>
                <?php for ($i = $windowStart; $i <= $windowEnd; $i++): ?>
                    <a class="page-link <?= $i === $currentPage ? 'active' : '' ?>" href="<?= $pageUrl($i) ?>"><?= $i ?></a>
                <?php endfor; ?>
                <?php if ($currentPage < $lastPage): ?>
                    <a class="page-link" href="<?= $pageUrl($currentPage + 1) ?>" aria-label="Halaman berikutnya">&rsaquo;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php
/* Reset konteks hasil loop sebelum modal create. Partial _form_fields memakai
   variabel-variabel ini, dan require berbagi scope dengan file ini.
   $hardLocked/$publishedLocked ikut direset: keduanya diatur oleh
   _edit_modal.php (Fix 87) dan kalau tidak direset, field modal create
   jadi disabled bila kartu ujian terakhir berstatus terbit/bersejarah. */
$exam = null;
$locked = false;
$hardLocked = false;
$publishedLocked = false;
$fieldPrefix = 'exam';
?>
<div id="modalCreateExam" class="modal-backdrop">
    <div class="modal is-lg">
        <div class="modal-header">
            <h3>Buat Jadwal Ujian Baru</h3>
            <button type="button" class="modal-close" data-modal-close="modalCreateExam" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="/admin/exams" data-ajax-form>
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <div class="modal-body exam-modal-body">
                <?php require __DIR__ . '/_form_fields.php'; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close="modalCreateExam">Batal</button>
                <button type="submit" class="btn btn-primary">
                    Simpan Jadwal &amp; Token
                    <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
                </button>
            </div>
        </form>
    </div>
</div>

<?php
$content = ob_get_clean();
$activeMenu = 'exams';

ob_start();
?>
<script nonce="<?= \App\Core\Csp::nonce() ?>">
(function() {
    'use strict';

    /* ---- AJAX form submission for create / edit / delete ---- */
    document.addEventListener('submit', function(e) {
        var form = e.target;
        if (!form || form.tagName !== 'FORM') return;
        if (!form.hasAttribute('data-ajax-form')) return;

        /* Let the confirm-dialog handler intercept first, then this handles
           the actual submission after confirmation or if no confirm needed. */
        if (form.hasAttribute('data-confirm') && form.dataset.confirmBypass !== '1') return;

        e.preventDefault();

        var submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.dataset.origText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<svg class="ico ico-sm spin" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" fill="none" stroke="currentColor" stroke-width="2" stroke-dasharray="31.4 31.4" stroke-linecap="round"/></svg> Memproses...';
        }

        var action = form.getAttribute('action') || '';
        var formData = new FormData(form);

        fetch(action, {
            method: 'POST',
            body: formData,
            headers: { 'Accept': 'text/html' },
            redirect: 'follow'
        }).then(function(response) {
            if (response.redirected) {
                /* Successful - server did a redirect */
                window.location.href = response.url;
                return;
            }
            if (!response.ok) {
                return response.text().then(function(html) {
                    /* Extract error message from the error page */
                    var msg = 'Terjadi kesalahan (HTTP ' + response.status + ')';
                    var match = html.match(/<p[^>]*>([\s\S]*?)<\/p>/);
                    if (match && match[1]) {
                        var tmp = document.createElement('div');
                        tmp.innerHTML = match[1];
                        msg = tmp.textContent.trim() || msg;
                    }
                    throw new Error(msg);
                });
            }
            /* If not redirected and 2xx, just reload */
            window.location.reload();
        }).catch(function(err) {
            if (window.showToast) {
                showToast({
                    variant: 'danger',
                    title: 'Gagal',
                    message: err.message || 'Terjadi kesalahan saat memproses permintaan.',
                    timeout: 8000
                });
            } else {
                alert(err.message || 'Terjadi kesalahan.');
            }
        }).finally(function() {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = submitBtn.dataset.origText || 'Simpan';
            }
        });
    });
})();

/* Klik token pada baris kartu = salin langsung (tanpa pindah halaman). */
function copyExamToken(el) {
    var token = el.getAttribute('data-copy-token') || '';
    if (!token) return;
    var done = function () {
        var old = el.textContent;
        el.textContent = 'Tersalin!';
        setTimeout(function () { el.textContent = old; }, 1500);
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(token).then(done).catch(function () { copyExamTokenFallback(token); done(); });
    } else {
        copyExamTokenFallback(token);
        done();
    }
}
function copyExamTokenFallback(text) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    try { document.execCommand('copy'); } catch (e) {}
    document.body.removeChild(ta);
}
</script>
<style>
@keyframes spin { to { transform: rotate(360deg); } }
.ico.spin { animation: spin .7s linear infinite; }
</style>
<?php
$scripts = ob_get_clean();
require dirname(__DIR__, 2) . '/layouts/admin.php';
