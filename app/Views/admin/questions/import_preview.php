<?php
ob_start();
/**
 * @var array $user
 * @var array $result
 * @var int|null $prefill_subject_id
 * @var int|null $prefill_class_id
 * @var string $csrf
 */
$cancelQuery = [];
if ((int)($prefill_subject_id ?? 0) > 0) {
    $cancelQuery['subject_id'] = (int)$prefill_subject_id;
}
if ((int)($prefill_class_id ?? 0) > 0) {
    $cancelQuery['class_id'] = (int)$prefill_class_id;
}
$cancelUrl = '/admin/questions/import' . ($cancelQuery !== [] ? '?' . http_build_query($cancelQuery) : '');

$validCount = (int)($result['valid_count'] ?? 0);
$invalidCount = (int)($result['invalid_count'] ?? 0);
$totalCount = (int)($result['total_rows'] ?? 0);
$isWord = ($result['source'] ?? '') === 'word';
$warnings = (array)($result['warnings'] ?? []);
$renderRich = static fn(string $html): string => \App\Services\HtmlSanitizer::sanitize($html);
?>
<div class="page-head">
    <div class="page-title">
        <a href="/admin/questions" class="back-link">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            Bank Soal
        </a>
        <h1>Preview &amp; Validasi Import Soal</h1>
        <p>Periksa hasil validasi sebelum menyimpan soal ke bank soal.</p>
    </div>
    <div class="page-actions">
        <a href="<?= htmlspecialchars($cancelUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-secondary">Batalkan &amp; Unggah Ulang</a>
    </div>
</div>

<div class="step-strip">
    <span class="step-pill"><b>1</b> Unggah</span>
    <span class="step-pill active"><b>2</b> Pratinjau</span>
    <span class="step-pill"><b>3</b> Simpan</span>
</div>

<div class="stats-grid" style="margin-bottom:20px;">
    <div class="stat-card">
        <span class="stat-icon tone-blue">
            <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Total Baris Terbaca</span>
            <span class="stat-value"><?= $totalCount ?></span>
            <span class="stat-desc">Baris soal yang teridentifikasi pada file</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-green">
            <svg viewBox="0 0 24 24"><path d="m4 12 5 5L20 6"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Baris Valid</span>
            <span class="stat-value"><?= $validCount ?></span>
            <span class="stat-desc">Siap diimpor ke bank soal</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon tone-rose">
            <svg viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </span>
        <span class="stat-body">
            <span class="stat-label">Baris Bermasalah</span>
            <span class="stat-value"><?= $invalidCount ?></span>
            <span class="stat-desc">Akan dilewati dan tidak disimpan</span>
        </span>
    </div>
</div>

<?php if (!empty($result['fallback'])): ?>
    <div class="settings-card" style="border-left:4px solid #0ea5e9;padding:16px 20px;margin-bottom:20px;">
        <div class="panel-title" style="color:#0369a1;">Teks mentah berhasil dibaca</div>
        <p class="muted" style="margin:6px 0 0;font-size:13px;">
            Pola nomor soal tidak dikenali, tetapi isi dokumen masih dapat dibaca. Setiap bagian disajikan sebagai soal esai.
            Periksa naskahnya, lalu gunakan menu <strong>Lihat/Edit Soal</strong> untuk merapikan atau mengubah tipe soal setelah disimpan.
        </p>
    </div>
<?php endif; ?>

<?php if ($warnings !== []): ?>
    <div class="settings-card" style="border-left:4px solid #f59e0b;padding:16px 20px;margin-bottom:20px;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <div>
                <div class="panel-title" style="color:#b45309;">Perlu Diperiksa</div>
                <p class="muted" style="margin:4px 0 0;font-size:12.5px;">Soal tetap dapat disimpan, tetapi bagian berikut sebaiknya dicek ulang.</p>
            </div>
            <span class="badge badge-warning"><?= count($warnings) ?> Catatan</span>
        </div>
        <ul style="margin:12px 0 0;padding-left:18px;font-size:12.5px;line-height:1.65;color:var(--ink-700);">
            <?php foreach ($warnings as $warning): ?>
                <li><?= htmlspecialchars((string)$warning, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($invalidCount > 0): ?>
    <div class="table-card" style="border-top:3px solid var(--danger);">
        <div class="table-footer" style="border-bottom:1px solid var(--border);border-top:0;padding:16px 20px;">
            <div>
                <div class="panel-title" style="color:#b91c1c;">Baris Error</div>
                <p class="muted" style="margin:4px 0 0;font-size:12.5px;">Perbaiki baris berikut agar dapat diimpor.</p>
            </div>
            <span class="badge badge-danger"><?= $invalidCount ?> Baris</span>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th style="width:90px;">Baris</th>
                        <th style="width:130px;">Mapel</th>
                        <th style="width:100px;">Tipe</th>
                        <th>Naskah Soal</th>
                        <th style="width:280px;">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($result['invalid_rows'] as $row): ?>
                        <tr>
                            <td><span class="row-index">#<?= (int)$row['row_index'] ?></span></td>
                            <td><code class="mono"><?= htmlspecialchars($row['subject_code'] ?: '-', ENT_QUOTES, 'UTF-8') ?></code></td>
                            <td><span class="badge badge-info"><?= htmlspecialchars((string)$row['question_type'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="cell-muted"><?= htmlspecialchars(mb_substr(\App\Services\HtmlSanitizer::toPlainText((string)($row['question_text'] ?? '')) ?: '(Kosong)', 0, 100), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <ul style="color:var(--danger);font-size:12px;padding-left:16px;margin:0;line-height:1.55;">
                                    <?php foreach ($row['errors'] as $error): ?>
                                        <li><?= htmlspecialchars((string)$error, ENT_QUOTES, 'UTF-8') ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="table-card">
    <div class="table-footer" style="border-bottom:1px solid var(--border);border-top:0;padding:16px 20px;">
        <div>
            <div class="panel-title">Baris Valid</div>
            <p class="muted" style="margin:4px 0 0;font-size:12.5px;">Butir soal yang lolos seluruh pemeriksaan.</p>
        </div>
        <span class="badge badge-success"><?= $validCount ?> Siap Simpan</span>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th style="width:90px;">Baris</th>
                    <th style="width:150px;">Mapel</th>
                    <th style="width:100px;">Tipe</th>
                    <th>Naskah Soal &amp; Kunci</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($result['valid_rows'])): ?>
                    <tr>
                        <td colspan="4">
                            <div class="empty-state" style="padding:44px 16px;">
                                <span class="empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                                </span>
                                <h3>Tidak Ada Baris Valid</h3>
                                <p>Perbaiki file Anda lalu unggah ulang.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($result['valid_rows'] as $row): ?>
                        <tr>
                            <td><span class="row-index">#<?= (int)$row['row_index'] ?></span></td>
                            <td>
                                <div class="cell-title"><?= htmlspecialchars((string)$row['subject_code'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="cell-sub"><?= htmlspecialchars((string)$row['subject_name'], ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td>
                                <span class="badge <?= \App\Support\QuestionTypes::badge((string)$row['question_type']) ?>"><?= htmlspecialchars(\App\Support\QuestionTypes::shortLabel((string)$row['question_type']), ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td>
                                <?php if ($isWord): ?>
                                    <div class="rich-preview"><?= $renderRich((string)$row['question_text']) ?></div>
                                <?php else: ?>
                                    <div style="font-weight:600;line-height:1.55;">
                                        <?= nl2br(htmlspecialchars(mb_substr((string)$row['question_text'], 0, 150) . (mb_strlen((string)$row['question_text']) > 150 ? '…' : ''), ENT_QUOTES, 'UTF-8')) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($row['options'])): ?>
                                    <div style="margin-top:8px;display:grid;gap:4px;font-size:12.5px;">
                                        <?php foreach ($row['options'] as $opt): ?>
                                            <?php
                                            $isCorrectOpt = !empty($opt['is_correct']);
                                            $optKey = (string)($opt['option_key'] ?? '');
                                            $optText = $isWord
                                                ? $renderRich((string)($opt['option_text'] ?? ''))
                                                : htmlspecialchars((string)($opt['option_text'] ?? ''), ENT_QUOTES, 'UTF-8');
                                            ?>
                                            <div style="display:flex;align-items:flex-start;gap:6px;padding:3px 6px;border-radius:6px;<?= $isCorrectOpt ? 'background:#ecfdf5;color:#065f46;font-weight:600;' : 'color:var(--ink-700);' ?>">
                                                <span style="min-width:20px;"><?= htmlspecialchars($optKey, ENT_QUOTES, 'UTF-8') ?>.</span>
                                                <span><?= $optText ?></span>
                                                <?php if ($isCorrectOpt): ?>
                                                    <span class="badge badge-success" style="margin-left:auto;font-size:11px;">Kunci</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <div style="margin-top:6px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                        <?php if ((string)($row['correct_answer'] ?? '') !== ''): ?>
                                            <span class="badge badge-success">Kunci: <?= htmlspecialchars((string)$row['correct_answer'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                        <span class="cell-muted"><?= count($row['options']) ?> <?= $row['question_type'] === 'matching' ? 'pasangan' : 'opsi' ?> terisi</span>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($validCount > 0): ?>
    <div class="settings-card" style="display:flex;justify-content:space-between;align-items:center;gap:18px;flex-wrap:wrap;">
        <div>
            <h2 style="font-size:16px;margin-bottom:4px;">Konfirmasi Eksekusi Import</h2>
            <p class="muted" style="margin:0;font-size:13px;">Aksi ini menyimpan <strong><?= $validCount ?> butir soal</strong> ke bank soal. Periksa naskah, opsi, dan kunci jawaban di atas sebelum melanjutkan.</p>
        </div>
        <form method="post" action="/admin/questions/import/commit" style="display:flex;gap:10px;flex-wrap:wrap;">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="batch_id" value="<?= htmlspecialchars((string)$result['batch_id'], ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="source" value="<?= htmlspecialchars((string)($result['source'] ?? 'excel'), ENT_QUOTES, 'UTF-8') ?>">
            <a href="<?= htmlspecialchars($cancelUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-emerald">
                <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="m4 12 5 5L20 6"/></svg>
                Ya, Simpan <?= $validCount ?> Soal
            </button>
        </form>
    </div>
<?php endif; ?>

<?php
$content = ob_get_clean();
$activeMenu = 'questions';
require dirname(__DIR__, 2) . '/layouts/admin.php';
