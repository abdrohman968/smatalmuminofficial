<?php
ob_start();
/**
 * @var array $user
 * @var array<int, array<string, mixed>> $subjects
 * @var array<int, array<string, mixed>> $classOptions
 * @var int|null $prefill_subject_id
 * @var int|null $prefill_class_id
 * @var array<string, mixed>|null $import_error
 * @var string $csrf
 */
$prefillSubjectId = (int)($prefill_subject_id ?? 0);
$prefillClassId = (int)($prefill_class_id ?? 0);
$importError = is_array($import_error ?? null) ? $import_error : null;
?>
<div class="page-head import-page-head">
    <div class="page-title">
        <h1>Import Bank Soal</h1>
        <p>Unggah file atau tempel naskah soal, periksa pratinjau, lalu simpan. Belum ada soal tersimpan sebelum pratinjau disetujui.</p>
    </div>
    <div class="page-actions">
        <a href="/admin/questions" class="back-link import-back-link">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            Kembali ke Bank Soal
        </a>
    </div>
</div>

<div class="step-strip">
    <span class="step-pill active"><b>1</b> Masukkan</span>
    <span class="step-pill"><b>2</b> Pratinjau</span>
    <span class="step-pill"><b>3</b> Simpan</span>
</div>

<?php if ($importError !== null && trim((string)($importError['message'] ?? '')) !== ''): ?>
    <?php
    $errorMessage = trim((string)$importError['message']);
    $errorFile = trim((string)($importError['file_name'] ?? ''));
    $errorHints = array_values(array_filter((array)($importError['hints'] ?? []), 'is_string'));
    $errorRetry = is_array($importError['retry'] ?? null) ? $importError['retry'] : null;
    $retrySubjectId = (int)($importError['subject_id'] ?? 0);
    $retryClassId = (int)($importError['class_id'] ?? 0);
    ?>
    <section class="settings-card" role="alert" style="border-left:4px solid var(--danger);padding:18px 20px;margin-bottom:20px;">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;">
            <div>
                <h2 style="font-size:17px;margin:0;color:#b91c1c;">Import belum dapat diproses</h2>
                <p style="margin:6px 0 0;font-size:13.5px;line-height:1.6;">
                    <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
                </p>
                <?php if ($errorFile !== ''): ?>
                    <p class="muted" style="margin:6px 0 0;font-size:12.5px;">
                        Berkas: <strong><?= htmlspecialchars($errorFile, ENT_QUOTES, 'UTF-8') ?></strong>
                    </p>
                <?php endif; ?>
            </div>
            <span class="badge badge-danger">Belum tersimpan</span>
        </div>

        <?php if ($errorHints !== []): ?>
            <ul style="margin:12px 0 0;padding-left:18px;font-size:12.5px;line-height:1.65;color:var(--ink-700);">
                <?php foreach ($errorHints as $hint): ?>
                    <li><?= htmlspecialchars((string)$hint, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if (is_array($errorRetry) && ($errorRetry['token'] ?? '') !== ''): ?>
            <form method="post" action="/admin/questions/import/preview" style="margin-top:16px;padding-top:16px;border-top:1px solid var(--border);display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap;">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="retry_token" value="<?= htmlspecialchars((string)$errorRetry['token'], ENT_QUOTES, 'UTF-8') ?>">
                <div class="field mb-0" style="min-width:220px;flex:1;">
                    <label class="field-label" for="retrySubjectId">Baca ulang dengan mapel</label>
                    <select id="retrySubjectId" name="subject_id" class="form-control">
                        <option value="">-- Pilih mapel --</option>
                        <?php
                        $subjectOptionsSelected = $retrySubjectId;
                        require dirname(__DIR__, 1) . '/subjects/_subject_options.php';
                        ?>
                    </select>
                </div>
                <div class="field mb-0" style="min-width:160px;">
                    <label class="field-label" for="retryClassId">Kelas</label>
                    <select id="retryClassId" name="class_id" class="form-control">
                        <option value="">-- Umum --</option>
                        <?php foreach (($classOptions ?? []) as $opt): ?>
                            <option value="<?= (int)$opt['value'] ?>" <?= in_array($retryClassId, $opt['ids'], true) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($opt['label'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Baca ulang berkas ini</button>
            </form>
            <p class="muted" style="margin:8px 0 0;font-size:12px;">
                Berkas masih tersimpan di server selama 6 jam. Tidak perlu mengunggah ulang untuk mencoba mapel lain.
            </p>
        <?php endif; ?>
    </section>
<?php endif; ?>

<form method="post" action="/admin/questions/import/preview" enctype="multipart/form-data" id="questionImportForm" class="import-layout">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

    <section class="settings-card import-main">
        <div class="import-fields">
            <div class="field mb-0">
                <label for="import_subject_id" class="field-label">Mapel default <span class="muted">(opsional)</span></label>
                <select id="import_subject_id" name="subject_id" class="form-control">
                    <option value="">-- Deteksi dari naskah --</option>
                    <?php
                    $subjects = $subjects ?? [];
                    $subjectOptionsSelected = $prefillSubjectId;
                    require dirname(__DIR__, 1) . '/subjects/_subject_options.php';
                    ?>
                </select>
                <p class="field-help">Dipakai jika mapel tidak dikenali dari berkas maupun naskah.</p>
            </div>

            <div class="field mb-0">
                <label for="import_class_id" class="field-label">Kelas <span class="muted">(opsional)</span></label>
                <select id="import_class_id" name="class_id" class="form-control">
                    <option value="" <?= $prefillClassId === 0 ? 'selected' : '' ?>>-- Umum --</option>
                    <?php foreach (($classOptions ?? []) as $opt): ?>
                        <option value="<?= (int)$opt['value'] ?>" <?= in_array($prefillClassId, $opt['ids'], true) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($opt['label'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="field-help">Sub-folder tujuan hasil import; kelas sejajar digabung jadi satu pilihan.</p>
            </div>
        </div>

        <label class="upload-zone import-drop" for="questionImportFile">
            <span class="upload-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
            </span>
            <strong>Pilih file soal</strong>
            <span class="btn btn-secondary import-pick" aria-hidden="true">Pilih dari perangkat</span>
            <p class="import-formats" id="questionImportFormats">Excel .xlsx/.xls/.csv atau Word .docx maks.
                <?= htmlspecialchars(\App\Support\UploadLimits::label(), ENT_QUOTES, 'UTF-8') ?></p>
            <input type="file" id="questionImportFile" name="excel" accept=".xlsx,.xls,.csv,.docx" aria-describedby="questionImportFormats">
            <span class="import-file-name" id="questionImportFileName" aria-live="polite"></span>
        </label>
        <p class="import-form-error" id="questionImportError" role="alert"></p>

        <div class="import-template-block">
            <p class="import-template-label">Template import</p>
            <div class="import-template-grid">
                <a href="/admin/questions/import/template" class="import-template-card">
                    <span class="import-template-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="m9 13 6 6"/><path d="m15 13-6 6"/></svg>
                    </span>
                    <span class="import-template-body">
                        <strong>Excel .xlsx</strong>
                        <span>Kolom, contoh soal, dan kunci</span>
                    </span>
                    <svg class="import-template-dl" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
                </a>
                <a href="/admin/questions/import/template/word" class="import-template-card">
                    <span class="import-template-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8"/><path d="M8 17h5"/></svg>
                    </span>
                    <span class="import-template-body">
                        <strong>Word .docx</strong>
                        <span>Naskah dan contoh semua tipe</span>
                    </span>
                    <svg class="import-template-dl" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
                </a>
            </div>
        </div>

        <div class="import-submit">
            <a href="/admin/questions" class="btn btn-secondary">Kembali</a>
            <button type="submit" name="mode" value="file" class="btn btn-primary" data-import-submit>Lihat Pratinjau</button>
        </div>
    </section>

    <aside class="import-side">
        <section class="settings-card import-paste">
            <h2>Paste Soal di sini</h2>
            <p class="import-lead">Tempel naskah berurutan: nomor soal, opsi A sampai H, lalu kunci. Mendukung PG, PG kompleks, Benar/Salah, Menjodohkan, Isian Singkat, dan Esai.</p>

            <div class="field mb-0">
                <label for="pasted_text" class="field-label">Naskah soal</label>
                <textarea id="pasted_text" name="pasted_text" rows="12" maxlength="200000" class="form-control import-paste-area"
                    placeholder="1. Ibu kota Indonesia adalah ...&#10;A. Bandung&#10;B. Jakarta&#10;C. Surabaya&#10;&#10;Kunci: B"></textarea>
                <p class="field-help">Mapel dan kelas mengikuti pilihan di panel kiri.</p>
            </div>

            <div class="import-submit import-submit--paste">
                <button type="submit" name="mode" value="paste" class="btn btn-primary" data-import-submit>Pratinjau Tempelan</button>
            </div>
        </section>
    </aside>
</form>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
(function () {
    'use strict';
    const form = document.getElementById('questionImportForm');
    const fileInput = document.getElementById('questionImportFile');
    const fileName = document.getElementById('questionImportFileName');
    const pasteArea = document.getElementById('pasted_text');
    const formError = document.getElementById('questionImportError');
    if (!form || !fileInput || !pasteArea) return;

    function clearError() {
        if (formError) formError.textContent = '';
        fileInput.setCustomValidity('');
        pasteArea.setCustomValidity('');
    }

    fileInput.addEventListener('change', function () {
        const file = fileInput.files && fileInput.files[0];
        fileName.textContent = file ? file.name : '';
        clearError();
    });

    pasteArea.addEventListener('input', clearError);

    form.addEventListener('submit', function (event) {
        const mode = event.submitter ? event.submitter.value : 'file';
        clearError();

        if (mode === 'paste') {
            if (pasteArea.value.trim() === '') {
                event.preventDefault();
                pasteArea.setCustomValidity('Tempel naskah soal dulu sebelum pratinjau.');
                pasteArea.reportValidity();
                return;
            }
            if (fileInput.files && fileInput.files.length > 0) {
                fileInput.value = '';
                fileName.textContent = '';
            }
        } else if (!fileInput.files || fileInput.files.length === 0) {
            event.preventDefault();
            if (formError) formError.textContent = 'Pilih file soal dulu, atau tempel naskah di panel kanan.';
            return;
        }

        form.querySelectorAll('[data-import-submit]').forEach(function (button) {
            button.disabled = true;
        });
        if (event.submitter) event.submitter.textContent = 'Memproses...';
    });
})();
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'questions';
require dirname(__DIR__, 2) . '/layouts/admin.php';
