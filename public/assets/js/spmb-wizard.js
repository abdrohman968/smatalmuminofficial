/**
 * Wizard formulir pendaftaran SPMB (public/assets/js/spmb-wizard.js).
 *
 * Mengubah fieldset .ppdb-step yang sudah berurutan menjadi langkah:
 *   1. Data calon murid  2. Orang tua/wali  3. Unggah berkas  4. Persetujuan.
 *
 * Progressive enhancement: tanpa JavaScript seluruh langkah tetap tampil
 * dalam satu halaman (perilaku lama). Validasi server tidak berubah —
 * tombol kirim tetap POST ke /ppdb/register yang sama.
 *
 * Catatan: alur ini sengaja TIDAK menyediakan langkah pilihan
 * jurusan/program (keputusan sekolah).
 */
(function () {
    'use strict';

    const form = document.querySelector('.ppdb-card');
    if (!form) return;

    const steps = Array.from(form.querySelectorAll('fieldset.ppdb-step'));
    if (steps.length < 2) return;

    let current = 0;

    // Bar progres
    const progress = document.createElement('div');
    progress.className = 'wizard-progress';
    progress.setAttribute('aria-label', 'Langkah pendaftaran');
    steps.forEach((step, i) => {
        const legend = step.querySelector('legend');
        const label = document.createElement('span');
        label.className = 'wizard-progress-item';
        label.textContent = (i + 1) + '. ' + (legend ? legend.childNodes[0].nodeValue.trim() : 'Langkah ' + (i + 1));
        progress.appendChild(label);
    });
    form.insertBefore(progress, form.firstChild);

    // Navigasi per langkah
    const nav = document.createElement('div');
    nav.className = 'wizard-nav';
    const backBtn = document.createElement('button');
    backBtn.type = 'button';
    backBtn.className = 'btn btn-outline';
    backBtn.textContent = 'Kembali';
    const nextBtn = document.createElement('button');
    nextBtn.type = 'button';
    nextBtn.className = 'btn btn-primary';
    nextBtn.textContent = 'Lanjut';
    nav.append(backBtn, nextBtn);

    const hint = form.querySelector('.ppdb-hint');
    if (hint) {
        form.insertBefore(nav, hint);
    } else {
        form.appendChild(nav);
    }

    // Aksi asli (tombol kirim + tautan) hanya ditampilkan di langkah akhir.
    const originalActions = form.querySelector('.ppdb-actions');

    function labels() {
        return progress.children;
    }

    function stepHasVisibleError(step) {
        return Array.from(step.querySelectorAll('[aria-invalid="true"]')).length > 0;
    }

    function validateStep(index) {
        const fields = steps[index].querySelectorAll('input, select, textarea');
        for (const field of fields) {
            if (!field.checkValidity()) {
                field.reportValidity();
                return false;
            }
        }
        return true;
    }

    function render() {
        steps.forEach((step, i) => {
            step.hidden = i !== current;
        });
        Array.from(labels()).forEach((item, i) => {
            item.classList.toggle('done', i < current);
            item.classList.toggle('active', i === current);
        });
        backBtn.hidden = current === 0;
        nextBtn.hidden = current === steps.length - 1;
        if (originalActions) {
            originalActions.hidden = current !== steps.length - 1;
        }
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    backBtn.addEventListener('click', function () {
        if (current > 0) {
            current--;
            render();
        }
    });

    nextBtn.addEventListener('click', function () {
        if (!validateStep(current)) return;
        if (current < steps.length - 1) {
            current++;
            render();
        }
    });

    // Bila ada kesalahan dari server (error summary), buka langkah yang
    // memuat isian bermasalah; jika tidak ada, mulai dari langkah 1.
    const errorStep = steps.findIndex(stepHasVisibleError);
    current = errorStep >= 0 ? errorStep : 0;
    render();
})();
