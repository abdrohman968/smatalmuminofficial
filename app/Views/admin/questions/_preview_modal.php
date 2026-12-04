<?php
/**
 * Modal pratinjau butir soal. Dipakai daftar soal per kelas dan halaman kelas.
 */
?>
<div class="modal-backdrop" id="questionPreviewModal">
    <div class="modal is-lg" role="dialog" aria-modal="true" aria-labelledby="questionPreviewTitle">
        <div class="modal-header">
            <h3 id="questionPreviewTitle">Pratinjau Soal</h3>
            <button type="button" class="modal-close" data-close-modal aria-label="Tutup pratinjau">&times;</button>
        </div>
        <div class="modal-body qp-body" id="questionPreviewBody">
            <p class="muted">Memuat pratinjau...</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-close-modal>Tutup</button>
        </div>
    </div>
</div>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
(function () {
    'use strict';

    const modal = document.getElementById('questionPreviewModal');
    const body = document.getElementById('questionPreviewBody');
    if (!modal || !body) return;

    function esc(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function optionRowsHtml(question) {
        const type = question.type;
        const options = Array.isArray(question.options) ? question.options : [];

        if (type === 'essay' || options.length === 0) {
            return '<p class="qp-note">Soal uraian tidak memiliki opsi jawaban dan dinilai manual oleh guru.</p>';
        }

        if (type === 'matching') {
            return '<div class="qp-match-list">' + options.map(function (option) {
                return '<div class="qp-match-row">'
                    + '<div class="qp-match-side">' + option.text + '</div>'
                    + '<span class="qp-match-arrow" aria-hidden="true">→</span>'
                    + '<div class="qp-match-side qp-match-right">' + (option.match_text || '') + '</div>'
                    + '</div>';
            }).join('') + '</div>';
        }

        if (type === 'short_answer') {
            return '<div class="qp-answer-list">' + options.map(function (option) {
                return '<span class="qp-answer-chip">' + option.text + '</span>';
            }).join('') + '</div>';
        }

        const hideKey = type === 'true_false';
        return '<div class="qp-option-list">' + options.map(function (option) {
            return '<div class="qp-option' + (option.is_correct ? ' is-correct' : '') + '">'
                + (hideKey ? '' : '<span class="qp-option-key">' + esc(option.key) + '</span>')
                + '<div class="qp-option-text">' + option.text + '</div>'
                + (option.is_correct ? '<span class="badge badge-success">Kunci</span>' : '')
                + '</div>';
        }).join('') + '</div>';
    }

    function renderPreview(question) {
        const status = question.is_active
            ? '<span class="badge badge-success">Aktif</span>'
            : '<span class="badge badge-neutral">Nonaktif</span>';
        const usage = question.usage_count > 0
            ? '<span class="badge badge-info">' + question.usage_count + ' ujian</span>'
            : '<span class="badge badge-neutral">Belum dipakai</span>';

        body.innerHTML =
            '<div class="qp-meta">'
                + '<span class="badge ' + esc(question.type_badge) + '">' + esc(question.type_label) + '</span>'
                + '<span class="qp-meta-text">' + esc(question.subject) + '</span>'
                + status + usage
            + '</div>'
            + '<div class="qp-stem">' + question.question_text + '</div>'
            + (question.image_url ? '<img class="qp-image" src="' + esc(question.image_url) + '" alt="Gambar soal">' : '')
            + '<div class="qp-section">'
                + '<h4>' + (question.type === 'short_answer' ? 'Jawaban yang diterima' : (question.type === 'essay' ? 'Ketentuan penilaian' : 'Pilihan jawaban')) + '</h4>'
                + optionRowsHtml(question)
            + '</div>'
            + '<div class="qp-key-line">Kunci: <strong>' + esc(question.correct_summary) + '</strong></div>'
            + (question.explanation
                ? '<div class="qp-section"><h4>Pembahasan</h4><div class="qp-explanation">' + question.explanation + '</div></div>'
                : '')
            + '<div class="qp-footer-meta">Dibuat oleh ' + esc(question.creator || '-') + ' · Diperbarui ' + esc(question.updated_at || '-') + '</div>';
    }

    document.addEventListener('click', async function (event) {
        const trigger = event.target.closest('[data-preview-id]');
        if (!trigger) return;

        body.innerHTML = '<p class="muted">Memuat pratinjau...</p>';
        if (window.openModal) window.openModal(modal);

        try {
            const response = await fetch('/admin/questions/' + encodeURIComponent(trigger.dataset.previewId) + '/preview', {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            });
            const data = await response.json();
            if (!response.ok || !data.ok) {
                throw new Error(data.message || 'Pratinjau gagal dimuat.');
            }
            renderPreview(data.question);
        } catch (error) {
            body.innerHTML = '<p class="qp-note">' + esc(error.message) + '</p>';
        }
    });
})();
</script>
