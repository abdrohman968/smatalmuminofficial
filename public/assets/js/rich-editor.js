/**
 * Editor teks kaya ringan (contenteditable) untuk naskah soal, opsi
 * jawaban, pasangan menjodohkan, dan pembahasan.
 *
 * Tidak memakai dependensi eksternal. Semua HTML tetap dibersihkan ulang
 * di server (App\Services\HtmlSanitizer) sebelum disimpan.
 */
(function () {
    'use strict';

    const TOOLBAR = [
        { cmd: 'bold', label: 'B', title: 'Tebal (Ctrl+B)', style: 'font-weight:800' },
        { cmd: 'italic', label: 'I', title: 'Miring (Ctrl+I)', style: 'font-style:italic' },
        { cmd: 'underline', label: 'U', title: 'Garis bawah (Ctrl+U)', style: 'text-decoration:underline' },
        { cmd: 'strikeThrough', label: 'S', title: 'Coret', style: 'text-decoration:line-through' },
        { sep: true },
        { cmd: 'subscript', label: 'x₂', title: 'Subskrip' },
        { cmd: 'superscript', label: 'x²', title: 'Superskrip' },
        { sep: true },
        { cmd: 'formatBlock', value: 'p', label: 'Paragraf', title: 'Paragraf' },
        { cmd: 'formatBlock', value: 'h3', label: 'H3', title: 'Subjudul' },
        { sep: true },
        { cmd: 'insertUnorderedList', label: '•', title: 'Daftar poin' },
        { cmd: 'insertOrderedList', label: '1.', title: 'Daftar bernomor' },
        { cmd: 'formatBlock', value: 'blockquote', label: '❝', title: 'Kutipan' },
        { sep: true },
        { cmd: 'insertImageFromLibrary', label: '🖼', title: 'Sisipkan gambar dari pustaka media' },
        { sep: true },
        { cmd: 'removeFormat', label: 'Tx', title: 'Hapus format' },
        { cmd: 'undo', label: '↶', title: 'Urungkan' },
        { cmd: 'redo', label: '↷', title: 'Ulangi' }
    ];

    let idCounter = 0;

    /** Base URL aplikasi (kosong bila dilayani dari virtual host root). */
    function appBase() {
        return window.__APP_BASE || '';
    }

    function ensureMediaModal() {
        let overlay = document.getElementById('rich-media-picker');
        if (overlay) return overlay;

        overlay = document.createElement('div');
        overlay.id = 'rich-media-picker';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.setAttribute('aria-label', 'Pilih gambar dari pustaka media');
        overlay.innerHTML =
            '<div class="rich-media-card" style="background:#fff;max-width:860px;max-height:78vh;overflow:auto;border-radius:12px;padding:18px;box-shadow:0 24px 64px -24px rgba(0,0,0,.45);">' +
            '  <div style="display:flex;gap:10px;align-items:center;margin-bottom:12px;">' +
            '    <strong style="flex:1;">Pilih gambar dari pustaka media</strong>' +
            '    <input type="search" id="rich-media-search" placeholder="Cari nama berkas..." style="padding:7px 10px;border:1px solid #ccc;border-radius:8px;">' +
            '    <button type="button" id="rich-media-close" class="rich-btn" aria-label="Tutup">✕</button>' +
            '  </div>' +
            '  <div id="rich-media-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px;"></div>' +
            '  <div id="rich-media-status" style="margin-top:10px;font-size:13px;color:#555;">Memuat...</div>' +
            '</div>';
        Object.assign(overlay.style, {
            position: 'fixed', inset: '0', zIndex: 9999, background: 'rgba(15,23,42,.55)',
            display: 'flex', alignItems: 'center', justifyContent: 'center', padding: '20px'
        });
        document.body.appendChild(overlay);

        overlay.addEventListener('click', function (event) {
            if (event.target === overlay) closeMediaModal();
        });
        overlay.querySelector('#rich-media-close').addEventListener('click', closeMediaModal);
        overlay.querySelector('#rich-media-search').addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                loadMedia(overlay, event.target.value);
            }
        });

        return overlay;
    }

    function closeMediaModal() {
        const overlay = document.getElementById('rich-media-picker');
        if (overlay) overlay.remove();
    }

    function loadMedia(overlay, search) {
        const grid = overlay.querySelector('#rich-media-grid');
        const status = overlay.querySelector('#rich-media-status');
        grid.innerHTML = '';
        status.textContent = 'Memuat...';

        const url = appBase() + '/admin/konten/media/api' + (search ? ('?search=' + encodeURIComponent(search)) : '');
        fetch(url, { credentials: 'same-origin' })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data || !data.ok || !data.items || data.items.length === 0) {
                    status.textContent = 'Belum ada gambar. Unggah lewat menu Media terlebih dahulu.';
                    return;
                }
                status.textContent = data.items.length + ' gambar ditemukan. Klik gambar untuk menyisipkan.';
                data.items.forEach(function (item) {
                    const tile = document.createElement('button');
                    tile.type = 'button';
                    tile.title = item.filename;
                    tile.style.cssText = 'border:1px solid #ddd;border-radius:10px;padding:0;overflow:hidden;cursor:pointer;background:#fff;';
                    tile.innerHTML =
                        '<img src="' + item.url + '" alt="" style="width:100%;height:110px;object-fit:cover;display:block;">' +
                        '<span style="display:block;padding:6px 8px;font-size:11px;color:#444;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' +
                        (item.alt || item.filename) + '</span>';
                    tile.addEventListener('click', function () {
                        insertImageHtml(item.url, item.alt || item.filename);
                        closeMediaModal();
                    });
                    grid.appendChild(tile);
                });
            })
            .catch(function () {
                status.textContent = 'Gagal memuat pustaka media. Coba lagi.';
            });
    }

    function insertImageHtml(url, alt) {
        const safeUrl = url.replace(/"/g, '&quot;');
        const safeAlt = (alt || '').replace(/"/g, '&quot;');
        const html = '<img src="' + safeUrl + '" alt="' + safeAlt + '" loading="lazy">';
        try {
            document.execCommand('insertHTML', false, html);
        } catch (_) {
            document.execCommand('insertImage', false, safeUrl);
        }
    }

    function plainText(html) {
        const tmp = document.createElement('div');
        tmp.innerHTML = html || '';
        return (tmp.textContent || '').replace(/\u00a0/g, ' ').trim();
    }

    function makeButton(def, editor) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'rich-btn';
        btn.title = def.title;
        btn.setAttribute('aria-label', def.title);
        btn.textContent = def.label;
        if (def.style) {
            btn.setAttribute('style', def.style);
        }
        btn.addEventListener('mousedown', function (event) {
            // Pertahankan seleksi di canvas saat tombol diklik.
            event.preventDefault();
        });
        btn.addEventListener('click', function () {
            if (def.cmd === 'insertImageFromLibrary') {
                // Sisip gambar dari pustaka media (endpoint JSON admin).
                const overlay = ensureMediaModal();
                loadMedia(overlay, '');
                return;
            }
            const canvas = editor.querySelector('.rich-canvas');
            canvas.focus();
            try {
                document.execCommand('styleWithCSS', false, false);
                document.execCommand(def.cmd, false, def.value || null);
            } catch (_) {
                // Browser lama tanpa dukungan perintah tertentu.
            }
            sync(editor);
            refreshToolbar(editor);
        });
        return btn;
    }

    function refreshToolbar(editor) {
        const buttons = editor.querySelectorAll('.rich-btn');
        buttons.forEach(function (btn) {
            const title = btn.title || '';
            let active = false;
            try {
                if (title.indexOf('Tebal') === 0) active = document.queryCommandState('bold');
                else if (title.indexOf('Miring') === 0) active = document.queryCommandState('italic');
                else if (title.indexOf('Garis bawah') === 0) active = document.queryCommandState('underline');
                else if (title.indexOf('Coret') === 0) active = document.queryCommandState('strikeThrough');
                else if (title.indexOf('Daftar poin') === 0) active = document.queryCommandState('insertUnorderedList');
                else if (title.indexOf('Daftar bernomor') === 0) active = document.queryCommandState('insertOrderedList');
            } catch (_) {
                active = false;
            }
            btn.classList.toggle('is-active', !!active);
        });
    }

    function sync(editor) {
        const canvas = editor.querySelector('.rich-canvas');
        const source = editor.querySelector('.rich-source');
        if (!canvas || !source) return;

        const html = plainText(canvas.innerHTML) === '' ? '' : canvas.innerHTML;
        source.value = html;
        editor.dispatchEvent(new CustomEvent('rich:change', { bubbles: true, detail: { html: html } }));
    }

    function init(editor) {
        if (!editor || editor.dataset.richReady === '1') return;
        const source = editor.querySelector('.rich-source');
        if (!source) return;

        const compact = editor.dataset.rich === 'compact';
        const canvas = document.createElement('div');
        canvas.className = 'rich-canvas';
        canvas.contentEditable = 'true';
        canvas.setAttribute('role', 'textbox');
        canvas.setAttribute('aria-multiline', 'true');
        canvas.dataset.placeholder = editor.dataset.placeholder || source.getAttribute('placeholder') || 'Tulis di sini...';

        let toolbar = null;
        if (editor.dataset.toolbar !== 'none') {
            toolbar = document.createElement('div');
            toolbar.className = 'rich-toolbar';
            toolbar.setAttribute('role', 'toolbar');

            const defs = compact ? TOOLBAR.slice(0, 6) : TOOLBAR;
            defs.forEach(function (def) {
                if (def.sep) {
                    const sep = document.createElement('span');
                    sep.className = 'rich-sep';
                    sep.setAttribute('aria-hidden', 'true');
                    toolbar.appendChild(sep);
                    return;
                }
                toolbar.appendChild(makeButton(def, editor));
            });
        }

        if (editor.dataset.rich === 'compact') {
            editor.classList.add('rich-editor--sm');
        }

        const id = 'rich-' + (++idCounter);
        canvas.id = id;

        if (toolbar) {
            editor.insertBefore(toolbar, source);
        }
        editor.insertBefore(canvas, source);

        canvas.innerHTML = source.value || '';
        editor.classList.add('is-ready');
        editor.dataset.richReady = '1';

        canvas.addEventListener('input', function () {
            sync(editor);
        });
        canvas.addEventListener('blur', function () {
            if (plainText(canvas.innerHTML) === '') {
                canvas.innerHTML = '';
            }
            sync(editor);
            refreshToolbar(editor);
        });
        canvas.addEventListener('keyup', function () {
            refreshToolbar(editor);
        });
        canvas.addEventListener('mouseup', function () {
            refreshToolbar(editor);
        });
        canvas.addEventListener('paste', function (event) {
            // Tempel sebagai teks polos agar tidak membawa markup asing;
            // server tetap membersihkan HTML jika ada.
            event.preventDefault();
            const text = (event.clipboardData || window.clipboardData).getData('text/plain');
            try {
                document.execCommand('insertText', false, text);
            } catch (_) {
                const escaped = text
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/\n/g, '<br>');
                document.execCommand('insertHTML', false, escaped);
            }
            sync(editor);
        });

        sync(editor);
    }

    function collect(root) {
        const scope = root || document;
        const editors = [];
        if (scope.nodeType === 1 && scope.matches && scope.matches('.rich-editor')) {
            editors.push(scope);
        }
        if (scope.querySelectorAll) {
            scope.querySelectorAll('.rich-editor').forEach(function (editor) {
                if (editors.indexOf(editor) === -1) editors.push(editor);
            });
        }
        return editors;
    }

    function initAll(root) {
        collect(root).forEach(init);
    }

    function syncAll(root) {
        collect(root).forEach(function (editor) {
            if (editor.dataset.richReady === '1') sync(editor);
        });
    }

    function get(editor) {
        const source = editor.querySelector('.rich-source');
        return source ? source.value : '';
    }

    function set(editor, html) {
        const canvas = editor.querySelector('.rich-canvas');
        const source = editor.querySelector('.rich-source');
        if (source) source.value = html || '';
        if (canvas) canvas.innerHTML = html || '';
    }

    function valueOf(id) {
        const source = document.getElementById(id);
        if (!source) return '';
        const editor = source.closest('.rich-editor');
        if (editor && editor.dataset.richReady === '1') sync(editor);
        return source.value || '';
    }

    document.addEventListener('DOMContentLoaded', function () {
        initAll(document);
    });

    document.addEventListener('submit', function () {
        syncAll(document);
    });

    window.RichEditor = {
        init: initAll,
        sync: syncAll,
        get: get,
        set: set,
        valueOf: valueOf,
        plainText: plainText
    };
})();
