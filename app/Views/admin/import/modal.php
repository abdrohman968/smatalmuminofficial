<?php
/**
 * Modal import Excel untuk data master.
 *
 * Variabel yang harus disiapkan sebelum require:
 * @var string $importTitle
 * @var string $importAction
 * @var string $importFormat
 * @var string $importNote
 * @var string $importTemplateUrl
 * @var string $csrf
 */
?>
<div id="modalImportMaster" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header" style="background:var(--brand-500);">
            <h3><?= htmlspecialchars($importTitle, ENT_QUOTES, 'UTF-8') ?></h3>
            <button type="button" class="modal-close" onclick="closeModal('modalImportMaster')" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="<?= htmlspecialchars($importAction, ENT_QUOTES, 'UTF-8') ?>" enctype="multipart/form-data">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <div class="modal-body">
                <label class="import-drop" for="masterImportFile">
                    <span class="import-drop-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h4M8 17h2"/></svg>
                        <span class="import-drop-badge">XLSX</span>
                    </span>
                    <span class="import-drop-title">Pilih file Excel untuk diimport</span>
                    <span class="import-drop-row">
                        <span class="btn btn-secondary btn-sm">Pilih File</span>
                        <span class="import-drop-name" id="masterImportName">Tidak ada file yang dipilih</span>
                    </span>
                    <input type="file" id="masterImportFile" name="excel" accept=".xlsx,.xls" required onchange="document.getElementById('masterImportName').textContent = this.files.length ? this.files[0].name : 'Tidak ada file yang dipilih';">
                </label>

                <div class="import-format">
                    <strong>FORMAT EXCEL (.XLSX):</strong>
                    <code><?= htmlspecialchars($importFormat, ENT_QUOTES, 'UTF-8') ?></code>
                    <span><?= htmlspecialchars($importNote, ENT_QUOTES, 'UTF-8') ?></span>
                    <a href="<?= htmlspecialchars($importTemplateUrl, ENT_QUOTES, 'UTF-8') ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>
                        Download Template Excel
                    </a>
                </div>

                <button type="submit" class="btn btn-emerald btn-block" style="min-height:48px;font-size:14.5px;">
                    Mulai Import
                </button>
            </div>
        </form>
    </div>
</div>
