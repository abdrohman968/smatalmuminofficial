<?php
/**
 * Partial form butir soal (dipakai create.php dan edit.php).
 *
 * @var string $mode 'create' | 'edit'
 * @var array|null $question
 * @var array $subjects
 * @var array<int, array{value:int, label:string, ids: array<int, int>}> $classOptions
 * @var string $csrf
 * @var string|null $form_error
 * @var bool $ai_enabled
 */

use App\Core\SchoolProfile;

$isEdit = ($mode ?? 'create') === 'edit';
$question = $question ?? [];
$formError = trim((string)($form_error ?? ''));
$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');

$type = \App\Support\QuestionTypes::normalize((string)($question['question_type'] ?? 'single_choice'))
    ?? \App\Support\QuestionTypes::SINGLE_CHOICE;

$existingOptions = is_array($question['options'] ?? null) ? $question['options'] : [];
$optionMap = [];
$matchMap = [];
$correctKeys = [];
foreach ($existingOptions as $option) {
    $key = (string)($option['option_key'] ?? '');
    if ($key === '') {
        continue;
    }
    $optionMap[$key] = \App\Services\HtmlSanitizer::toHtml((string)($option['option_text'] ?? ''));
    $matchMap[$key] = \App\Services\HtmlSanitizer::toHtml((string)($option['match_text'] ?? ''));
    if ((int)($option['is_correct'] ?? 0) === 1) {
        $correctKeys[] = $key;
    }
}

$singleCorrect = $correctKeys[0] ?? '';
$multiCorrect = $correctKeys;
$trueFalseCorrect = 'BENAR';
if ($type === \App\Support\QuestionTypes::TRUE_FALSE) {
    foreach ($correctKeys as $k) {
        $upper = strtoupper($k);
        if ($upper === 'SALAH') {
            $trueFalseCorrect = 'SALAH';
        } elseif ($upper === 'BENAR') {
            $trueFalseCorrect = 'BENAR';
        }
    }
}
$shortAnswers = '';
if ($type === \App\Support\QuestionTypes::SHORT_ANSWER) {
    $shortAnswers = implode("\n", array_map(
        static fn($k) => \App\Services\HtmlSanitizer::toPlainText($optionMap[$k] ?? ''),
        $correctKeys
    ));
}

$optionLetters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
$optionKeysForSingle = [];
$optionKeysForMultiple = [];
foreach ($optionLetters as $letter) {
    $optionKeysForSingle[$letter] = $optionMap[$letter] ?? '';
    $optionKeysForMultiple[$letter] = $optionMap[$letter] ?? '';
}
// Minimal 5 baris untuk tipe pilihan, atau sebanyak opsi yang sudah ada.
$singleRowCount = max(5, count(array_filter($optionKeysForSingle, static fn($v) => $v !== '')));
$multipleRowCount = max(5, count(array_filter($optionKeysForMultiple, static fn($v) => $v !== '')));

$matchRowKeys = [];
foreach ($optionLetters as $letter) {
    if (isset($optionMap[$letter]) && ($optionMap[$letter] !== '' || ($matchMap[$letter] ?? '') !== '')) {
        $matchRowKeys[] = $letter;
    }
}
for ($i = 0; count($matchRowKeys) < 4 && $i < count($optionLetters); $i++) {
    if (!in_array($optionLetters[$i], $matchRowKeys, true)) {
        $matchRowKeys[] = $optionLetters[$i];
    }
}
sort($matchRowKeys);
$matchRowKeys = array_slice($matchRowKeys, 0, 8);

$questionTextRaw = \App\Services\HtmlSanitizer::toHtml((string)($question['question_text'] ?? ''));
$explanationRaw = \App\Services\HtmlSanitizer::toHtml((string)($question['explanation'] ?? ''));
$topicValue = (string)($question['topic'] ?? '');
$aiEnabled = !empty($ai_enabled);
$typeLabels = \App\Support\QuestionTypes::LABELS;

$cancelUrl = '/admin/questions';
if ((int)($question['subject_id'] ?? 0) > 0) {
    $cancelUrl .= '?subject_id=' . (int)$question['subject_id']
        . '&class_id=' . (int)($question['class_id'] ?? 0);
}
?>

<?php if ($formError !== ''): ?>
    <div class="alert alert-danger qf-form-alert" id="questionFormAlert" role="alert" tabindex="-1">
        <span><strong>Soal belum bisa disimpan.</strong> <?= $e($formError) ?></span>
    </div>
<?php endif; ?>

<form method="post"
      action="<?= $isEdit ? '/admin/questions/' . (int)$question['id'] : '/admin/questions' ?>"
      enctype="multipart/form-data"
      id="questionForm"
      class="qf-form"
      novalidate
      data-mode="<?= $isEdit ? 'edit' : 'create' ?>"
      data-initial-type="<?= $e($type) ?>">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">

    <div class="form-card qf-card">
        <div class="form-section">
            <div class="section-head">
                <h2>Identitas Soal</h2>
                <p>Tentukan mata pelajaran, kelompok kelas, dan tipe soal sebelum menulis naskah.</p>
            </div>

            <div class="qf-grid qf-grid--3">
                <div class="field mb-0">
                    <label class="field-label" for="subject_id">Mata Pelajaran <span style="color:var(--danger)">*</span></label>
                    <select id="subject_id" name="subject_id" class="form-control" required>
                        <option value="">-- Pilih Mata Pelajaran --</option>
                        <?php
                        $subjectOptionsSelected = (int)($question['subject_id'] ?? 0);
                        require dirname(__DIR__, 1) . '/subjects/_subject_options.php';
                        ?>
                    </select>
                </div>

                <div class="field mb-0">
                    <label class="field-label" for="class_id">Kelompok Kelas <span class="muted">(Opsional)</span></label>
                    <select id="class_id" name="class_id" class="form-control">
                        <option value="" <?= ((int)($question['class_id'] ?? 0) === 0) ? 'selected' : '' ?>>-- Umum (Tanpa Kelas) --</option>
                        <?php foreach (($classOptions ?? []) as $opt): ?>
                            <option value="<?= (int)$opt['value'] ?>" <?= (int)($question['class_id'] ?? 0) > 0 && in_array((int)($question['class_id'] ?? 0), $opt['ids'], true) ? 'selected' : '' ?>>
                                <?= $e($opt['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field mb-0">
                    <label class="field-label" for="question_type">Tipe Soal <span style="color:var(--danger)">*</span></label>
                    <select id="question_type" name="question_type" class="form-control" required>
                        <?php foreach ($typeLabels as $value => $label): ?>
                            <option value="<?= $e($value) ?>" <?= $type === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="field mt-3">
                <label class="field-label" for="topic">Topik / Bab <span class="muted">(Opsional)</span></label>
                <input type="text" id="topic" name="topic" class="form-control"
                       placeholder="Contoh: Aljabar, Persamaan Kuadrat" value="<?= $e($topicValue) ?>">
            </div>
        </div>

        <div class="form-section">
            <div class="section-head">
                <h2>Naskah Soal</h2>
                <p>Tulis pertanyaan dengan editor kaya. Gambar pendukung bersifat opsional.</p>
            </div>

            <div class="rich-editor"
                 data-rich="full"
                 data-placeholder="Tuliskan naskah soal di sini... Gunakan toolbar untuk tebal, miring, daftar, atau rumus sederhana.">
                <textarea id="question_text" name="question_text" class="rich-source" rows="6"
                          placeholder="Tuliskan butir soal di sini..."><?= $e($questionTextRaw) ?></textarea>
            </div>

            <div class="qf-media-row">
                <label class="file-btn" style="margin:0;">
                    <?= $isEdit ? 'Ganti Gambar' : 'Pilih Gambar' ?>
                    <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                </label>
                <span class="file-name" id="imageName"><?= !empty($question['image_path']) ? $e($question['image_path']) : 'Belum ada file dipilih' ?></span>
                <?php if ($isEdit && !empty($question['image_path'])): ?>
                    <img src="<?= $e(SchoolProfile::versionedMediaUrl('/media/question/' . (string)$question['image_path'])) ?>" alt="Gambar soal" class="media-thumb" style="max-height:54px;">
                    <label class="option-correct" style="color:var(--danger);margin-left:auto;">
                        <input type="checkbox" name="remove_image" value="1"> Hapus gambar
                    </label>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-section">
            <div class="section-head">
                <h2>Pilihan Jawaban (Opsi) &amp; Kunci</h2>
                <p id="answerSectionHint">Isi opsi jawaban sesuai tipe soal. Kunci dapat berupa satu atau beberapa pilihan.</p>
            </div>

            <!-- Pilihan Ganda -->
            <div class="answer-panel <?= $type === 'single_choice' ? 'is-active' : '' ?>" data-panel="single_choice">
                <div class="qf-opt-list" data-opt-list="single_choice">
                    <?php for ($i = 0; $i < $singleRowCount; $i++): $key = $optionLetters[$i]; ?>
                        <div class="qf-opt-row <?= $singleCorrect === $key ? 'is-correct' : '' ?>" data-key="<?= $key ?>">
                            <span class="option-key"><?= $key ?></span>
                            <div class="rich-editor" data-rich="compact" data-placeholder="Teks pilihan <?= $key ?>...">
                                <textarea name="options[<?= $key ?>]" class="rich-source" rows="1" <?= $type === 'single_choice' ? '' : 'disabled' ?>><?= $e($optionKeysForSingle[$key]) ?></textarea>
                            </div>
                            <label class="qf-key-toggle">
                                <input type="radio" name="correct_answer" value="<?= $key ?>" <?= $singleCorrect === $key ? 'checked' : '' ?> <?= $type === 'single_choice' ? '' : 'disabled' ?>>
                                Kunci
                            </label>
                        </div>
                    <?php endfor; ?>
                </div>
                <div class="qf-add-row">
                    <button type="button" class="btn btn-secondary btn-sm" data-add-option="single_choice">+ Tambah opsi</button>
                </div>
            </div>

            <!-- Pilihan Ganda Kompleks -->
            <div class="answer-panel <?= $type === 'multiple_choice' ? 'is-active' : '' ?>" data-panel="multiple_choice">
                <div class="qf-opt-list" data-opt-list="multiple_choice">
                    <?php for ($i = 0; $i < $multipleRowCount; $i++): $key = $optionLetters[$i]; ?>
                        <div class="qf-opt-row <?= in_array($key, $multiCorrect, true) ? 'is-correct' : '' ?>" data-key="<?= $key ?>">
                            <span class="option-key"><?= $key ?></span>
                            <div class="rich-editor" data-rich="compact" data-placeholder="Teks pilihan <?= $key ?>...">
                                <textarea name="options[<?= $key ?>]" class="rich-source" rows="1" <?= $type === 'multiple_choice' ? '' : 'disabled' ?>><?= $e($optionKeysForMultiple[$key]) ?></textarea>
                            </div>
                            <label class="qf-key-toggle">
                                <input type="checkbox" name="correct_answers[]" value="<?= $key ?>" <?= in_array($key, $multiCorrect, true) ? 'checked' : '' ?> <?= $type === 'multiple_choice' ? '' : 'disabled' ?>>
                                Kunci
                            </label>
                        </div>
                    <?php endfor; ?>
                </div>
                <div class="qf-add-row">
                    <button type="button" class="btn btn-secondary btn-sm" data-add-option="multiple_choice">+ Tambah opsi</button>
                </div>
            </div>

            <!-- Benar / Salah -->
            <div class="answer-panel <?= $type === 'true_false' ? 'is-active' : '' ?>" data-panel="true_false">
                <div class="tf-picker">
                    <label class="tf-choice">
                        <input type="radio" name="true_false_answer" value="benar" <?= $trueFalseCorrect === 'BENAR' ? 'checked' : '' ?> <?= $type === 'true_false' ? '' : 'disabled' ?>>
                        <span>Benar</span>
                    </label>
                    <label class="tf-choice">
                        <input type="radio" name="true_false_answer" value="salah" <?= $trueFalseCorrect === 'SALAH' ? 'checked' : '' ?> <?= $type === 'true_false' ? '' : 'disabled' ?>>
                        <span>Salah</span>
                    </label>
                </div>
            </div>

            <!-- Menjodohkan -->
            <div class="answer-panel <?= $type === 'matching' ? 'is-active' : '' ?>" data-panel="matching">
                <div class="qf-match-list" data-match-list>
                    <?php foreach ($matchRowKeys as $key): ?>
                        <div class="qf-match-row" data-key="<?= $key ?>">
                            <span class="option-key"><?= $key ?></span>
                            <div class="rich-editor" data-rich="compact" data-placeholder="Pernyataan kiri...">
                                <textarea name="match_left[<?= $key ?>]" class="rich-source" rows="1" <?= $type === 'matching' ? '' : 'disabled' ?>><?= $e(($matchMap[$key] ?? '') !== '' ? ($optionMap[$key] ?? '') : '') ?></textarea>
                            </div>
                            <span class="qf-match-arrow" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                            </span>
                            <div class="rich-editor" data-rich="compact" data-placeholder="Pasangan kanan...">
                                <textarea name="match_right[<?= $key ?>]" class="rich-source" rows="1" <?= $type === 'matching' ? '' : 'disabled' ?>><?= $e($matchMap[$key] ?? '') ?></textarea>
                            </div>
                            <button type="button" class="qf-remove-row" data-remove-match title="Hapus pasangan" aria-label="Hapus pasangan" <?= $type === 'matching' ? '' : 'disabled' ?>>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="qf-add-row">
                    <button type="button" class="btn btn-secondary btn-sm" data-add-match <?= $type === 'matching' ? '' : 'disabled' ?>>+ Tambah pasangan</button>
                </div>
            </div>

            <!-- Isian Singkat -->
            <div class="answer-panel <?= $type === 'short_answer' ? 'is-active' : '' ?>" data-panel="short_answer">
                <div class="field mb-0 qf-short-answers">
                    <label class="field-label" for="short_answers">Kunci Jawaban yang Diterima</label>
                    <textarea id="short_answers" name="short_answers" class="form-control" rows="4"
                              placeholder="Satu jawaban per baris, contoh:&#10;fotosintesis&#10;proses fotosintesis"
                              <?= $type === 'short_answer' ? '' : 'disabled' ?>><?= $e($shortAnswers) ?></textarea>
                </div>
            </div>

            <!-- Esai / Uraian -->
            <div class="answer-panel <?= $type === 'essay' ? 'is-active' : '' ?>" data-panel="essay">
                <div class="qf-info-box">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/></svg>
                    <div>
                        <strong>Soal uraian dinilai manual</strong>
                        Jawaban siswa tidak dinilai otomatis dan masuk ke daftar koreksi guru setelah ujian selesai.
                    </div>
                </div>
            </div>
        </div>

        <div class="form-section">
            <div class="section-head">
                <h2>Pembahasan / Rubrik Penilaian</h2>
                <p>Opsional. Pembahasan tampil pada pratinjau soal dan membantu guru saat koreksi.</p>
            </div>

            <div class="rich-editor"
                 data-rich="full"
                 data-placeholder="Tulis pembahasan atau rubrik penilaian di sini...">
                <textarea id="explanation" name="explanation" class="rich-source" rows="4"
                          placeholder="Contoh: Jawaban benar adalah C karena 5 + 7 = 12."><?= $e($explanationRaw) ?></textarea>
            </div>

            <?php if ($aiEnabled): ?>
                <div class="qf-media-row" style="margin-top:10px;">
                    <button type="button" class="btn btn-secondary btn-sm" id="btnAiSuggest">Saran Pembahasan (AI)</button>
                    <span class="muted" id="aiSuggestStatus" style="font-size:12px;"></span>
                </div>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <span class="muted" id="questionFormStatus" style="margin-right:auto;font-size:12px;"></span>
            <a href="<?= $e($cancelUrl) ?>" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary" id="btnSubmitQuestion">
                <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="m5 12 5 5L20 7"/></svg>
                <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Butir Soal' ?>
            </button>
        </div>
    </div>
</form>

<!-- Template baris opsi (dipakai JS) -->
<template id="optRowTemplate">
    <div class="qf-opt-row" data-key="__KEY__">
        <span class="option-key">__KEY__</span>
        <div class="rich-editor" data-rich="compact" data-placeholder="Teks pilihan __KEY__...">
            <textarea name="options[__KEY__]" class="rich-source" rows="1"></textarea>
        </div>
        <label class="qf-key-toggle">
            <input type="__INPUT__" name="__NAME__" value="__KEY__">
            Kunci
        </label>
    </div>
</template>

<!-- Template baris menjodohkan (dipakai JS) -->
<template id="matchRowTemplate">
    <div class="qf-match-row" data-key="__KEY__">
        <span class="option-key">__KEY__</span>
        <div class="rich-editor" data-rich="compact" data-placeholder="Pernyataan kiri...">
            <textarea name="match_left[__KEY__]" class="rich-source" rows="1"></textarea>
        </div>
        <span class="qf-match-arrow" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
        </span>
        <div class="rich-editor" data-rich="compact" data-placeholder="Pasangan kanan...">
            <textarea name="match_right[__KEY__]" class="rich-source" rows="1"></textarea>
        </div>
        <button type="button" class="qf-remove-row" data-remove-match title="Hapus pasangan" aria-label="Hapus pasangan">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>
</template>

<script nonce="<?= \App\Core\Csp::nonce() ?>" src="/assets/js/rich-editor.js?v=20261130a"></script>
<script nonce="<?= \App\Core\Csp::nonce() ?>">
(function () {
    'use strict';

    const form = document.getElementById('questionForm');
    if (!form) return;

    const typeSelect = document.getElementById('question_type');
    const suggestStatus = document.getElementById('questionFormStatus');
    const letters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
    const isEdit = form.dataset.mode === 'edit';

    function currentType() {
        return typeSelect.value;
    }

    function panel(type) {
        return form.querySelector('[data-panel="' + type + '"]');
    }

    function textOf(html) {
        if (window.RichEditor) return window.RichEditor.plainText(html);
        const tmp = document.createElement('div');
        tmp.innerHTML = html || '';
        return (tmp.textContent || '').replace(/\u00a0/g, ' ').trim();
    }

    function editorValue(id) {
        const el = document.getElementById(id);
        if (!el) return '';
        const editor = el.closest('.rich-editor');
        if (editor && window.RichEditor && editor.dataset.richReady === '1') {
            window.RichEditor.sync(editor);
        }
        return el.value || '';
    }

    /**
     * Saat tipe berubah: tampilkan panel yang sesuai dan nonaktifkan input
     * panel lain agar tidak ikut terkirim (nama field sama antar panel).
     */
    function togglePanelInputs() {
        form.querySelectorAll('.answer-panel').forEach(function (pane) {
            const active = pane.classList.contains('is-active');
            pane.querySelectorAll('input, textarea, select, button').forEach(function (el) {
                if (el.dataset.alwaysEnabled === '1') return;
                el.disabled = !active;
            });
        });
    }

    function setPanel(type) {
        form.querySelectorAll('.answer-panel').forEach(function (pane) {
            pane.classList.toggle('is-active', pane.dataset.panel === type);
        });
        togglePanelInputs();
        const hint = document.getElementById('answerSectionHint');
        if (hint) {
            const hints = {
                single_choice: 'Isi opsi jawaban, lalu tandai tepat satu kunci.',
                multiple_choice: 'Isi opsi jawaban, lalu tandai satu atau lebih kunci. Nilai dihitung proporsional.',
                true_false: 'Tentukan apakah pernyataan bernilai Benar atau Salah.',
                matching: 'Pasangkan pernyataan kiri dengan jawaban kanan yang tepat.',
                short_answer: 'Tulis semua alternatif jawaban yang diterima, satu per baris.',
                essay: 'Soal uraian dinilai manual oleh guru setelah ujian selesai.'
            };
            hint.textContent = hints[type] || hint.textContent;
        }
    }

    function optionRows(type) {
        const pane = panel(type);
        if (!pane) return [];
        return Array.from(pane.querySelectorAll('.qf-opt-row'));
    }

    function optionData(type) {
        return optionRows(type).map(function (row) {
            const key = row.dataset.key;
            const source = row.querySelector('textarea.rich-source');
            const correct = row.querySelector('input[type="radio"], input[type="checkbox"]');
            return {
                key: key,
                text: textOf(source ? source.value : ''),
                correct: !!(correct && correct.checked)
            };
        }).filter(function (item) { return item.text !== ''; });
    }

    function matchingData() {
        const pane = panel('matching');
        if (!pane) return [];
        return Array.from(pane.querySelectorAll('.qf-match-row')).map(function (row) {
            const left = row.querySelector('textarea[name^="match_left"]');
            const right = row.querySelector('textarea[name^="match_right"]');
            return {
                key: row.dataset.key,
                text: textOf(left ? left.value : ''),
                match_text: textOf(right ? right.value : '')
            };
        }).filter(function (item) { return item.text !== '' || item.match_text !== ''; });
    }

    function shortAnswerData() {
        const el = document.getElementById('short_answers');
        if (!el) return [];
        return (el.value || '').split(/\r\n|\r|\n|\|/).map(function (v) {
            return v.trim();
        }).filter(function (v) { return v !== ''; }).map(function (v, i) {
            return { key: 'A' + (i + 1), text: v, correct: true };
        });
    }

    function nextKeyForRows(rows) {
        for (let i = 0; i < letters.length; i++) {
            if (!rows.some(function (row) { return row.dataset.key === letters[i]; })) {
                return letters[i];
            }
        }
        return null;
    }

    function addOptionRow(type) {
        const pane = panel(type);
        if (!pane) return;
        const list = pane.querySelector('[data-opt-list]');
        const rows = Array.from(list.querySelectorAll('.qf-opt-row'));
        const key = nextKeyForRows(rows);
        if (!key) return;

        let html = document.getElementById('optRowTemplate').innerHTML;
        const inputType = type === 'multiple_choice' ? 'checkbox' : 'radio';
        const inputName = type === 'multiple_choice' ? 'correct_answers[]' : 'correct_answer';
        html = html.replace(/__KEY__/g, key).replace(/__INPUT__/g, inputType).replace(/__NAME__/g, inputName);

        const holder = document.createElement('div');
        holder.innerHTML = html.trim();
        const row = holder.firstElementChild;
        list.appendChild(row);
        if (window.RichEditor) window.RichEditor.init(row);
        if (!pane.classList.contains('is-active')) {
            row.querySelectorAll('input, textarea').forEach(function (el) { el.disabled = true; });
        }
    }

    function addMatchRow() {
        const pane = panel('matching');
        if (!pane) return;
        const list = pane.querySelector('[data-match-list]');
        const rows = Array.from(list.querySelectorAll('.qf-match-row'));
        const key = nextKeyForRows(rows);
        if (!key) return;

        let html = document.getElementById('matchRowTemplate').innerHTML.replace(/__KEY__/g, key);
        const holder = document.createElement('div');
        holder.innerHTML = html.trim();
        const row = holder.firstElementChild;
        list.appendChild(row);
        if (window.RichEditor) window.RichEditor.init(row);
        if (!pane.classList.contains('is-active')) {
            row.querySelectorAll('input, textarea, button').forEach(function (el) { el.disabled = true; });
        }
    }

    // Event: tipe soal
    typeSelect.addEventListener('change', function () {
        setPanel(currentType());
    });

    // Tambah/hapus baris
    form.querySelectorAll('[data-add-option]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            addOptionRow(btn.dataset.addOption);
        });
    });
    const addMatchBtn = form.querySelector('[data-add-match]');
    if (addMatchBtn) {
        addMatchBtn.addEventListener('click', addMatchRow);
    }
    form.addEventListener('click', function (event) {
        const remove = event.target.closest('[data-remove-match]');
        if (!remove) return;
        const list = remove.closest('[data-match-list]');
        const rows = list.querySelectorAll('.qf-match-row');
        if (rows.length <= 2) {
            if (window.showToast) window.showToast({ variant: 'warning', message: 'Minimal 2 pasangan menjodohkan.' });
            return;
        }
        remove.closest('.qf-match-row').remove();
    });

    // Inisialisasi
    if (window.RichEditor) window.RichEditor.init(form);
    setPanel(currentType());

    // Notifikasi validasi ditampilkan di tempat (di atas form), bukan
    // mengalihkan pengguna ke halaman lain.
    function showFormError(message) {
        let alert = document.getElementById('questionFormAlert');
        if (!alert) {
            alert = document.createElement('div');
            alert.id = 'questionFormAlert';
            alert.className = 'alert alert-danger qf-form-alert';
            alert.setAttribute('role', 'alert');
            alert.setAttribute('tabindex', '-1');
            form.parentNode.insertBefore(alert, form);
        }
        const strong = document.createElement('strong');
        strong.textContent = 'Soal belum bisa disimpan.';
        const text = document.createElement('span');
        text.textContent = ' ' + message;
        alert.replaceChildren(strong, text);
        alert.scrollIntoView({ block: 'center' });
        alert.focus({ preventScroll: true });
    }

    function hideFormError() {
        const alert = document.getElementById('questionFormAlert');
        if (alert) alert.remove();
    }

    function validateQuestionForm() {
        if (currentType() === '') {
            return 'Pilih tipe soal terlebih dahulu.';
        }
        if (form.querySelector('#subject_id').value === '') {
            return 'Pilih mata pelajaran terlebih dahulu.';
        }
        if (textOf(editorValue('question_text')) === '') {
            return 'Naskah soal belum diisi.';
        }

        const type = currentType();
        if (type === 'single_choice' || type === 'multiple_choice') {
            const filled = optionData(type);
            if (filled.length < 2) {
                return 'Isi minimal 2 opsi jawaban.';
            }
            const correct = filled.filter(function (option) { return option.correct; }).length;
            if (type === 'multiple_choice' && correct < 1) {
                return 'Tandai minimal satu kunci jawaban.';
            }
            if (type === 'single_choice' && correct !== 1) {
                return 'Tandai tepat satu kunci jawaban pada opsi yang terisi.';
            }
        } else if (type === 'matching') {
            const complete = matchingData().filter(function (pair) {
                return pair.text !== '' && pair.match_text !== '';
            });
            if (complete.length < 2) {
                return 'Lengkapi minimal 2 pasangan menjodohkan (kiri dan kanan).';
            }
        } else if (type === 'short_answer') {
            if (shortAnswerData().length === 0) {
                return 'Isi minimal satu kunci jawaban yang diterima.';
            }
        }

        return '';
    }

    const aiBtn = document.getElementById('btnAiSuggest');
    if (aiBtn) {
        aiBtn.addEventListener('click', function () {
            const problem = validateQuestionForm();
            if (problem !== '') {
                showFormError(problem);
                return;
            }

            const status = document.getElementById('aiSuggestStatus');
            const originalLabel = aiBtn.textContent;
            aiBtn.disabled = true;
            aiBtn.textContent = 'Meminta saran...';
            if (status) status.textContent = '';

            if (window.RichEditor) window.RichEditor.sync(form);
            const payload = new FormData(form);
            payload.delete('image');
            payload.delete('remove_image');

            fetch('/admin/questions/ai-suggest', {
                method: 'POST',
                body: payload,
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': form.elements['_csrf'].value }
            })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data };
                    });
                })
                .then(function (result) {
                    if (!result.ok || !result.data.ok) {
                        throw new Error(result.data.message || 'Saran AI gagal dibuat.');
                    }
                    const explanation = document.getElementById('explanation');
                    const html = (result.data.suggestion && result.data.suggestion.explanation) || '';
                    explanation.value = html;
                    const editor = explanation.closest('.rich-editor');
                    if (window.RichEditor && editor && editor.dataset.richReady === '1') {
                        window.RichEditor.set(editor, html);
                    }
                    if (status) status.textContent = 'Saran pembahasan berhasil dimasukkan. Periksa kembali sebelum menyimpan.';
                })
                .catch(function (error) {
                    if (status) status.textContent = error.message || 'Saran AI gagal dibuat.';
                })
                .finally(function () {
                    aiBtn.disabled = false;
                    aiBtn.textContent = originalLabel;
                });
        });
    }

    // Sembunyikan notifikasi begitu pengguna mulai memperbaiki isian.
    ['input', 'change', 'rich:change'].forEach(function (eventName) {
        form.addEventListener(eventName, hideFormError);
    });

    // Pastikan nilai editor tersinkron sebelum submit.
    form.addEventListener('submit', function (event) {
        if (window.RichEditor) window.RichEditor.sync(form);
    });

    form.addEventListener('submit', function (event) {
        const message = validateQuestionForm();
        if (message !== '') {
            event.preventDefault();
            // Tunda satu frame: sinkronisasi editor masih berjalan saat event
            // submit menyebar, dan event `rich:change` akan menghapus alert.
            window.requestAnimationFrame(function () {
                showFormError(message);
            });
            return;
        }

        if (!isEdit && suggestStatus) {
            suggestStatus.textContent = 'Menyimpan butir soal...';
        }
    });
})();
</script>
