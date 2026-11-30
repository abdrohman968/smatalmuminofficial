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
$duplicateRows = (array)($result['duplicate_rows'] ?? []);
$duplicateCount = count($duplicateRows);
$isWord = ($result['source'] ?? '') === 'word';
$warnings = (array)($result['warnings'] ?? []);
$renderRich = static fn(string $html): string => \App\Services\HtmlSanitizer::sanitize($html);
$validPercent = $totalCount > 0 ? (int)round($validCount / $totalCount * 100) : 0;
$validWidth = max(0, min(100, $validPercent));
?>
<div class="page-head page-head--import-preview">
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

<section class="import-review" aria-labelledby="importReviewTitle">
    <div class="import-review__head">
        <div class="import-review__intro">
            <p class="import-review__kicker">Hasil validasi berkas</p>
            <h2 id="importReviewTitle">Ringkasan sebelum disimpan</h2>
            <p><?= $validCount ?> dari <?= $totalCount ?> baris siap disimpan<?= $duplicateCount > 0 ? ', ' . $duplicateCount . ' baris duplikat dilewati' : '' ?>.</p>
        </div>
        <div class="import-review__score">
            <strong><?= $validPercent ?>%</strong>
            <span>lolos validasi</span>
        </div>
    </div>
    <div class="import-review__meter" aria-hidden="true">
        <span style="width: <?= $validWidth ?>%;"></span>
    </div>
    <div class="import-review__metrics">
        <article class="import-metric">
            <span class="import-metric__label">Total Baris Terbaca</span>
            <strong class="import-metric__value"><?= $totalCount ?></strong>
            <span class="import-metric__hint">Baris soal yang teridentifikasi pada file</span>
        </article>
        <article class="import-metric import-metric--valid">
            <span class="import-metric__label">Baris Valid</span>
            <strong class="import-metric__value"><?= $validCount ?></strong>
            <span class="import-metric__hint">Siap diimpor ke bank soal</span>
        </article>
        <article class="import-metric<?= $duplicateCount > 0 ? ' import-metric--duplicate' : '' ?>">
            <span class="import-metric__label">Duplikat</span>
            <strong class="import-metric__value"><?= $duplicateCount ?></strong>
            <span class="import-metric__hint">Sudah ada atau berulang, dilewati saat simpan</span>
        </article>
        <article class="import-metric<?= $invalidCount > 0 ? ' import-metric--issue' : '' ?>">
            <span class="import-metric__label">Baris Bermasalah</span>
            <strong class="import-metric__value"><?= $invalidCount ?></strong>
            <span class="import-metric__hint">Akan dilewati dan tidak disimpan</span>
        </article>
    </div>
</section>

<?php if (!empty($result['fallback'])): ?>
    <section class="import-note import-note--info" aria-labelledby="importFallbackTitle">
        <span class="import-note__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
        </span>
        <div class="import-note__body">
            <div class="import-note__head">
                <h2 id="importFallbackTitle">Teks mentah berhasil dibaca</h2>
            </div>
            <p>Pola nomor soal tidak dikenali, tetapi isi dokumen masih dapat dibaca. Setiap bagian disajikan sebagai soal esai.</p>
            <p>Periksa naskahnya, lalu gunakan menu <strong>Lihat/Edit Soal</strong> untuk merapikan atau mengubah tipe soal setelah disimpan.</p>
        </div>
    </section>
<?php endif; ?>

<?php if ($warnings !== []): ?>
    <section class="import-note import-note--warning" aria-labelledby="importWarningTitle">
        <span class="import-note__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/></svg>
        </span>
        <div class="import-note__body">
            <div class="import-note__head">
                <h2 id="importWarningTitle">Perlu Diperiksa</h2>
                <span class="import-note__count"><?= count($warnings) ?> Catatan</span>
            </div>
            <p>Soal tetap dapat disimpan, tetapi bagian berikut sebaiknya dicek ulang.</p>
            <ul class="import-note__list">
                <?php foreach ($warnings as $warning): ?>
                    <li><?= htmlspecialchars((string)$warning, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>
<?php endif; ?>

<?php if ($invalidCount > 0): ?>
    <div class="table-card import-table-card--danger">
        <div class="import-section-head import-section-head--danger">
            <div>
                <h2>Baris Error</h2>
                <p>Perbaiki baris berikut agar dapat diimpor.</p>
            </div>
            <span class="badge badge-danger"><?= $invalidCount ?> Baris</span>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th class="import-col-row">Baris</th>
                        <th class="import-col-subject">Mapel</th>
                        <th class="import-col-type">Tipe</th>
                        <th>Naskah Soal</th>
                        <th class="import-col-issue">Keterangan</th>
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
                                <ul class="import-error-list">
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

<?php if ($duplicateCount > 0): ?>
    <div class="table-card">
        <div class="import-section-head">
            <div>
                <h2>Baris Duplikat</h2>
                <p>Soal berikut sudah ada di bank soal atau berulang di berkas ini, sehingga tidak akan disimpan.</p>
            </div>
            <span class="badge badge-warning"><?= $duplicateCount ?> Baris</span>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th class="import-col-row">Baris</th>
                        <th class="import-col-subject">Mapel</th>
                        <th class="import-col-type">Tipe</th>
                        <th>Naskah Soal</th>
                        <th class="import-col-issue">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($duplicateRows as $row): ?>
                        <tr>
                            <td><span class="row-index">#<?= (int)($row['row_index'] ?? 0) ?></span></td>
                            <td><code class="mono"><?= htmlspecialchars((string)($row['subject_code'] ?? '') ?: '-', ENT_QUOTES, 'UTF-8') ?></code></td>
                            <td><span class="badge badge-info"><?= htmlspecialchars((string)($row['question_type'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="cell-muted"><?= htmlspecialchars(mb_substr(\App\Services\HtmlSanitizer::toPlainText((string)($row['question_text'] ?? '')) ?: '(Kosong)', 0, 100), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($row['duplicate_reason'] ?? 'Duplikat.'), ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="table-card">
    <div class="import-section-head">
        <div>
            <h2>Baris Valid</h2>
            <p>Butir soal yang lolos seluruh pemeriksaan dan tidak terdeteksi duplikat.</p>
        </div>
        <span class="badge badge-success"><?= $validCount ?> Siap Simpan</span>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th class="import-col-row">Baris</th>
                    <th class="import-col-subject import-col-subject--wide">Mapel</th>
                    <th class="import-col-type">Tipe</th>
                    <th>Naskah Soal &amp; Kunci</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($result['valid_rows'])): ?>
                    <tr>
                        <td colspan="4">
                            <div class="empty-state import-empty-state">
                                <span class="empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                                </span>
                                <h3>Tidak Ada Baris Valid</h3>
                                <p><?= $duplicateCount > 0 ? 'Semua baris valid sudah ada di bank soal atau berulang di berkas ini.' : 'Perbaiki file Anda lalu unggah ulang.' ?></p>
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
                                    <div class="import-question-text">
                                        <?= nl2br(htmlspecialchars(mb_substr((string)$row['question_text'], 0, 150) . (mb_strlen((string)$row['question_text']) > 150 ? '…' : ''), ENT_QUOTES, 'UTF-8')) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($row['options'])): ?>
                                    <div class="import-options">
                                        <?php foreach ($row['options'] as $opt): ?>
                                            <?php
                                            $isCorrectOpt = !empty($opt['is_correct']);
                                            $optKey = (string)($opt['option_key'] ?? '');
                                            $optText = $isWord
                                                ? $renderRich((string)($opt['option_text'] ?? ''))
                                                : htmlspecialchars((string)($opt['option_text'] ?? ''), ENT_QUOTES, 'UTF-8');
                                            ?>
                                            <div class="import-option<?= $isCorrectOpt ? ' is-correct' : '' ?>">
                                                <span class="import-option__key"><?= htmlspecialchars($optKey, ENT_QUOTES, 'UTF-8') ?>.</span>
                                                <span class="import-option__text"><?= $optText ?></span>
                                                <?php if ($isCorrectOpt): ?>
                                                    <span class="badge badge-success import-option__badge">Kunci</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="import-answer-row">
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
    <section class="import-confirm" aria-labelledby="importConfirmTitle">
        <div>
            <h2 id="importConfirmTitle">Konfirmasi Eksekusi Import</h2>
            <p>Aksi ini menyimpan <strong><?= $validCount ?> butir soal</strong> ke bank soal.<?= $duplicateCount > 0 ? ' ' . $duplicateCount . ' baris duplikat akan dilewati.' : '' ?> Periksa naskah, opsi, dan kunci jawaban di atas sebelum melanjutkan.</p>
        </div>
        <form method="post" action="/admin/questions/import/commit" class="import-confirm__actions">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="batch_id" value="<?= htmlspecialchars((string)$result['batch_id'], ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="source" value="<?= htmlspecialchars((string)($result['source'] ?? 'excel'), ENT_QUOTES, 'UTF-8') ?>">
            <a href="<?= htmlspecialchars($cancelUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-emerald">
                <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="m4 12 5 5L20 6"/></svg>
                Ya, Simpan <?= $validCount ?> Soal
            </button>
        </form>
    </section>
<?php endif; ?>

<?php
$content = ob_get_clean();
$activeMenu = 'questions';
require dirname(__DIR__, 2) . '/layouts/admin.php';
