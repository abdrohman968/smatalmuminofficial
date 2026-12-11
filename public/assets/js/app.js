/* ==========================================================================
   smatalmuminofficial — UI helpers
   ========================================================================== */
(function () {
    'use strict';

    function resetSubmitLoading() {
        document.querySelectorAll('form[data-submit-loading="1"]').forEach(function (form) {
            delete form.dataset.submitLoading;
            form.removeAttribute('aria-busy');
            var btn = form.querySelector('[data-submit-original]');
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = btn.dataset.submitOriginal;
                btn.removeAttribute('aria-busy');
                delete btn.dataset.submitOriginal;
            }
        });
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || form.tagName !== 'FORM') return;
        if (form.hasAttribute('data-ajax-form') || form.hasAttribute('data-confirm') || form.hasAttribute('data-no-submit-loading')) return;
        if (form.hasAttribute('onsubmit')) return;
        if (String(form.getAttribute('method') || 'get').toLowerCase() === 'get') return;
        if (form.dataset.submitLoading === '1') return;

        var btn = form.querySelector('button[type="submit"], button:not([type])');
        if (!btn || btn.disabled) return;

        form.dataset.submitLoading = '1';
        form.setAttribute('aria-busy', 'true');
        btn.dataset.submitOriginal = btn.innerHTML;
        btn.setAttribute('aria-busy', 'true');
        btn.disabled = true;
        btn.innerHTML = '<span class="btn-spinner" aria-hidden="true"></span> Memproses...';
    });

    function ensureProgressBar() {
        var bar = document.getElementById('app-progress');
        if (!bar) {
            bar = document.createElement('div');
            bar.id = 'app-progress';
            bar.className = 'app-progress';
            bar.setAttribute('aria-hidden', 'true');
            document.body.appendChild(bar);
        }
        return bar;
    }

    var progressTimer = null;
    var progressShowTimer = null;
    var progressWatchdog = null;

    function startProgress() {
        var bar = ensureProgressBar();
        document.body.classList.add('is-navigating');
        clearInterval(progressTimer);
        clearTimeout(progressShowTimer);
        clearTimeout(progressWatchdog);
        bar.classList.remove('is-done');
        bar.style.transform = 'scaleX(0)';

        // Jaring pengaman: unduhan atau navigasi yang dibatalkan tidak memicu
        // pagehide, jadi bar tidak boleh berputar selamanya.
        progressWatchdog = setTimeout(stopProgress, 10000);

        // Tunda 180ms: navigasi yang sudah siap (prerender/prefetch) selesai
        // lebih cepat dari itu, sehingga bar tidak sempat berkedip.
        progressShowTimer = setTimeout(function () {
            bar.classList.add('is-active');
            bar.style.transform = 'scaleX(0.08)';
            progressTimer = setInterval(function () {
                var match = /scaleX\(([\d.]+)\)/.exec(bar.style.transform);
                var current = match ? parseFloat(match[1]) : 0.08;
                if (current < 0.9) {
                    bar.style.transform = 'scaleX(' + (current + (0.9 - current) * 0.12).toFixed(3) + ')';
                }
            }, 180);
        }, 180);
    }

    function stopProgress() {
        document.body.classList.remove('is-navigating');
        clearInterval(progressTimer);
        clearTimeout(progressShowTimer);
        clearTimeout(progressWatchdog);
        var bar = document.getElementById('app-progress');
        if (!bar) return;
        if (!bar.classList.contains('is-active')) {
            bar.classList.remove('is-done');
            bar.style.transform = 'scaleX(0)';
            return;
        }
        bar.style.transform = 'scaleX(1)';
        bar.classList.add('is-done');
        setTimeout(function () {
            bar.classList.remove('is-active', 'is-done');
            bar.style.transform = 'scaleX(0)';
        }, 220);
    }

    function showFilterLoading() {
        startProgress();
    }

    function hideFilterLoading() {
        stopProgress();
    }

    /* Bar tipis di atas halaman: penanda navigasi yang tidak menutupi konten
       (pengganti overlay "Memuat..." yang membuat layar berkedip). */
    document.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.button !== 0) return;
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        var link = event.target.closest ? event.target.closest('a[href]') : null;
        if (!link || link.target || link.hasAttribute('download') || link.hasAttribute('data-no-progress')) return;
        if (link.origin !== window.location.origin) return;
        var href = link.getAttribute('href') || '';
        if (/^(#|javascript:)/i.test(href)) return;
        // Berkas unduhan tidak mengganti halaman; jangan tampilkan progres
        // navigasi yang tidak akan pernah selesai.
        if (/(template|unduh|download|ekspor|export|cetak|print|kartu|pdf|excel|xlsx?|csv|docx?|word)(\/|\?|$|-|_)/i.test(link.pathname + link.search)) return;
        startProgress();
    }, true);

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || form.tagName !== 'FORM') return;
        if (form.hasAttribute('data-ajax-form') || form.hasAttribute('data-confirm')) return;
        if (String(form.getAttribute('method') || 'get').toLowerCase() !== 'get') return;
        startProgress();
    }, true);

    window.addEventListener('pagehide', stopProgress);

    window.addEventListener('pageshow', function () {
        resetSubmitLoading();
        hideFilterLoading();
    });

    /* ------------------------------ Modals ------------------------------ */
    var scrollLockCount = 0;
    var previousBodyPaddingRight = '';

    function lockScroll() {
        if (scrollLockCount === 0) {
            // Kunci scroll tanpa menggeser halaman saat scrollbar hilang.
            var gap = window.innerWidth - document.documentElement.clientWidth;
            previousBodyPaddingRight = document.body.style.paddingRight;
            document.body.style.overflow = 'hidden';
            if (gap > 0) document.body.style.paddingRight = gap + 'px';
        }
        scrollLockCount += 1;
    }

    function unlockScroll() {
        scrollLockCount = Math.max(0, scrollLockCount - 1);
        if (scrollLockCount === 0) {
            document.body.style.overflow = '';
            document.body.style.paddingRight = previousBodyPaddingRight;
        }
    }

    function openModal(id) {
        var el = typeof id === 'string' ? document.getElementById(id) : id;
        if (!el || el.classList.contains('open')) return;
        el.classList.add('open');
        lockScroll();
        var focusable = el.querySelector('input:not([type="hidden"]), select, textarea');
        if (focusable) setTimeout(function () { focusable.focus(); }, 60);
    }

    function closeModal(id) {
        var el = typeof id === 'string' ? document.getElementById(id) : id;
        if (!el || !el.classList.contains('open')) return;
        el.classList.remove('open');
        unlockScroll();
    }

    window.openModal = openModal;
    window.closeModal = closeModal;

    document.addEventListener('click', function (event) {
        var closer = event.target.closest('[data-close-modal]');
        if (closer) {
            closeModal(closer.closest('.modal-backdrop'));
            return;
        }
        if (event.target.classList && event.target.classList.contains('modal-backdrop') && !event.target.hasAttribute('data-locked')) {
            closeModal(event.target);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            var open = document.querySelectorAll('.modal-backdrop.open:not([data-locked])');
            if (open.length) {
                open.forEach(function (el) { closeModal(el); });
            }
        }
    });

    /* -------------------------- Account menu ---------------------------- */
    document.querySelectorAll('.account').forEach(function (account) {
        var toggle = account.querySelector('.account-toggle');
        if (!toggle) return;
        toggle.addEventListener('click', function (event) {
            event.stopPropagation();
            account.classList.toggle('open');
            toggle.setAttribute('aria-expanded', account.classList.contains('open') ? 'true' : 'false');
        });
    });

    document.addEventListener('click', function (event) {
        document.querySelectorAll('.account.open').forEach(function (account) {
            if (!account.contains(event.target)) account.classList.remove('open');
        });
    });

    /* ------------------------- Filter otomatis -------------------------- */
    document.querySelectorAll('form[data-auto-filter]').forEach(function (form) {
        var timer = null;

        function applyFilter() {
            showFilterLoading();
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        }

        form.addEventListener('invalid', hideFilterLoading, true);

        form.querySelectorAll('select').forEach(function (select) {
            select.addEventListener('change', applyFilter);
        });

        form.querySelectorAll('input[type="text"], input[type="search"]').forEach(function (input) {
            input.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(applyFilter, 500);
            });
            input.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    clearTimeout(timer);
                    applyFilter();
                }
            });
        });
    });

    /* ------------------------- Nav groups ------------------------------- */
    document.querySelectorAll('.nav-group').forEach(function (group) {
        var toggle = group.querySelector(':scope > .nav-toggle');
        if (!toggle) return;
        toggle.addEventListener('click', function () {
            group.classList.toggle('open');
        });
    });

    /* --------------------------- Sidebar -------------------------------- */
    var sidebar = document.querySelector('.sidebar');
    var scrim = document.querySelector('.sidebar-scrim');

    /* Posisi gulir sidebar disimpan per tab. Tanpa ini, setiap pindah menu
       sidebar kembali ke paling atas dan halaman terasa melompat. */
    if (sidebar) {
        var sidebarScrollKey = 'appSidebarScroll';
        var readSidebarScroll = function () {
            try { return parseInt(sessionStorage.getItem(sidebarScrollKey), 10) || 0; } catch (e) { return 0; }
        };
        var saveSidebarScroll = function () {
            try { sessionStorage.setItem(sidebarScrollKey, String(sidebar.scrollTop)); } catch (e) {}
        };

        var restoredScroll = readSidebarScroll();
        if (restoredScroll > 0) sidebar.scrollTop = restoredScroll;
        sidebar.querySelectorAll('a[href]').forEach(function (link) {
            link.addEventListener('click', saveSidebarScroll);
        });
        window.addEventListener('pagehide', saveSidebarScroll);
    }

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('open');
        if (scrim) scrim.classList.remove('open');
    }

    document.querySelectorAll('[data-sidebar-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!sidebar) return;
            sidebar.classList.toggle('open');
            if (scrim) scrim.classList.toggle('open', sidebar.classList.contains('open'));
        });
    });

    if (scrim) scrim.addEventListener('click', closeSidebar);

    /* -------------------------- Fullscreen ------------------------------ */
    document.querySelectorAll('[data-fullscreen]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!document.fullscreenElement) {
                if (document.documentElement.requestFullscreen) {
                    document.documentElement.requestFullscreen().catch(function () {});
                }
            } else if (document.exitFullscreen) {
                document.exitFullscreen().catch(function () {});
            }
        });
    });

    /* ---------------------------- Alerts -------------------------------- */
    document.querySelectorAll('.alert[data-auto-dismiss]').forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity .25s ease, transform .25s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-6px)';
            setTimeout(function () { alert.remove(); }, 260);
        }, 6000);
    });

    /* -------------------------- File inputs & In-Box Previews ----------------------------- */
    var previewUrls = new WeakMap();

    function releasePreview(input) {
        var previous = previewUrls.get(input);
        if (previous) {
            URL.revokeObjectURL(previous);
            previewUrls.delete(input);
        }
    }

    function previewHost(input) {
        var host = input.closest('.upload-row') || input.closest('.field') || input.closest('.form-group') || input.parentNode;
        // .file-btn memotong isinya (overflow:hidden), jadi pratinjau tidak boleh
        // diletakkan di dalam label tombol pilih berkas.
        if (host && host.closest && host.closest('.file-btn')) {
            host = host.parentElement || host;
        }
        var box = host && host.querySelector ? host.querySelector('.input-inline-thumb') : null;
        if (!box) {
            box = document.createElement('div');
            box.className = 'input-inline-thumb';
            box.hidden = true;
            host.appendChild(box);
        }
        return box;
    }

    document.querySelectorAll('input[type="file"]').forEach(function (input) {
        var targetId = input.getAttribute('data-file-name');
        if (targetId) {
            input.addEventListener('change', function () {
                var label = document.getElementById(targetId);
                if (!label) return;
                var files = input.files || [];
                label.textContent = files.length > 1
                    ? files.length + ' gambar dipilih'
                    : (files.length ? files[0].name : 'Tidak ada file yang dipilih');
            });
        }

        var accept = (input.getAttribute('accept') || '').toLowerCase();
        var isImage = accept.indexOf('image') !== -1 || /\.(jpe?g|png|webp|gif)$/i.test(input.name || '');
        if (isImage) {
            setupInBoxImagePreview(input);
        }
    });

    function setupInBoxImagePreview(input) {
        var heroCard = input.closest('.hero-menu-card');
        var heroPreview = heroCard ? heroCard.querySelector('.hero-menu-preview') : null;
        var uploadRow = input.closest('.upload-row');
        var box = heroPreview ? null : previewHost(input);
        var parentField = input.closest('.field') || input.closest('.form-group');

        input.addEventListener('change', function () {
            releasePreview(input);

            var files = Array.prototype.slice.call(input.files || []);
            var images = files.filter(function (file) {
                return /^image\//i.test(file.type || '');
            });

            if (!images.length) {
                if (box) {
                    box.hidden = true;
                    box.innerHTML = '';
                }
                return;
            }

            var file = images[0];
            var objectUrl = URL.createObjectURL(file);
            previewUrls.set(input, objectUrl);

            // Hero menu: perbarui latar kotak pratinjau di atas kartu.
            if (heroPreview) {
                heroPreview.style.backgroundImage = 'url("' + objectUrl + '")';
                heroPreview.style.filter = 'brightness(0.95)';
                var tag = heroPreview.querySelector('.hero-menu-tag');
                if (tag) tag.textContent = '✓ Siap Disimpan';
            }

            // Logo, favicon, dan foto profil: ganti gambar yang sudah tampil.
            if (uploadRow) {
                var existingImg = uploadRow.querySelector('img');
                if (existingImg) {
                    existingImg.src = objectUrl;
                    existingImg.style.borderColor = 'var(--brand-500, #10b981)';
                } else {
                    var notice = uploadRow.querySelector('.file-name');
                    if (notice) {
                        var img = document.createElement('img');
                        img.src = objectUrl;
                        img.alt = 'Pratinjau gambar';
                        img.style.height = input.id === 'favicon' ? '28px' : '42px';
                        img.style.width = input.id === 'favicon' ? '28px' : '42px';
                        img.style.objectFit = 'contain';
                        img.style.border = '2px solid var(--brand-500, #10b981)';
                        img.style.borderRadius = '8px';
                        img.style.padding = '2px';
                        img.style.background = '#fff';
                        notice.parentNode.replaceChild(img, notice);
                    }
                }
            }

            if (box) {
                box.hidden = false;
                box.innerHTML = '';

                var thumb = document.createElement('img');
                thumb.src = objectUrl;
                thumb.alt = 'Pratinjau gambar';
                box.appendChild(thumb);

                var info = document.createElement('span');
                info.textContent = images.length > 1
                    ? file.name + ' (+' + (images.length - 1) + ')'
                    : file.name + ' (' + (file.size / 1024).toFixed(0) + ' KB)';
                box.appendChild(info);

                var cancel = document.createElement('button');
                cancel.type = 'button';
                cancel.title = 'Batal';
                cancel.textContent = '×';
                cancel.addEventListener('click', function () {
                    input.value = '';
                    releasePreview(input);
                    box.hidden = true;
                    box.innerHTML = '';
                });
                box.appendChild(cancel);
            }

            // Sampul halaman/berita dan gambar soal memakai <img> sebelum field.
            if (parentField && parentField.previousElementSibling) {
                var prevImg = parentField.previousElementSibling.querySelector('img');
                if (prevImg) {
                    prevImg.src = objectUrl;
                    prevImg.style.borderColor = 'var(--brand-500, #10b981)';
                }
            }
        });
    }

    /* ---------------------------- Toasts -------------------------------- */
    var TOAST_ICONS = {
        success: '<path d="m4 12 5 5L20 6"/>',
        danger: '<circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/>',
        warning: '<path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 2.6 17a2 2 0 0 0 1.7 3h15.4a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>',
        info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>'
    };

    function toastStack() {
        var stack = document.getElementById('toastStack');
        if (!stack) {
            stack = document.createElement('div');
            stack.id = 'toastStack';
            stack.className = 'toast-stack';
            stack.setAttribute('aria-live', 'polite');
            stack.setAttribute('aria-atomic', 'false');
            document.body.appendChild(stack);
        }
        return stack;
    }

    function dismissToast(toast) {
        if (!toast || toast.classList.contains('is-leaving')) return;
        toast.classList.add('is-leaving');
        setTimeout(function () { toast.remove(); }, 220);
    }

    function showToast(options) {
        options = options || {};
        var variant = options.variant === 'error' ? 'danger' : (options.variant || 'success');
        var stack = toastStack();

        var toast = document.createElement('div');
        toast.className = 'toast toast-' + variant;
        toast.setAttribute('role', variant === 'danger' ? 'alert' : 'status');

        var icon = document.createElement('span');
        icon.className = 'toast-icon';
        icon.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
            + (TOAST_ICONS[variant] || TOAST_ICONS.success) + '</svg>';

        var body = document.createElement('div');
        body.className = 'toast-body';
        if (options.title) {
            var title = document.createElement('strong');
            title.textContent = options.title;
            body.appendChild(title);
        }
        if (options.message) {
            var message = document.createElement('p');
            message.textContent = options.message;
            body.appendChild(message);
        }

        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'toast-close';
        close.setAttribute('aria-label', 'Tutup notifikasi');
        close.innerHTML = '&times;';
        close.addEventListener('click', function () { dismissToast(toast); });

        toast.appendChild(icon);
        toast.appendChild(body);
        toast.appendChild(close);

        var timeout = options.timeout === undefined ? 6500 : Number(options.timeout);
        if (timeout > 0) {
            toast.classList.add('has-timer');
            toast.style.setProperty('--toast-life', timeout + 'ms');
        }

        stack.appendChild(toast);

        if (timeout > 0) setTimeout(function () { dismissToast(toast); }, timeout);
        return toast;
    }

    window.showToast = showToast;

    if (Array.isArray(window.__toasts)) {
        window.__toasts.forEach(function (item) { showToast(item); });
    }

    /* -------------------------- Confirm dialog --------------------------- */
    function appConfirm(options) {
        options = options || {};

        return new Promise(function (resolve) {
            var previousFocus = document.activeElement;
            var backdrop = document.createElement('div');
            backdrop.className = 'modal-backdrop is-confirm open';
            // Dialog konfirmasi menangani klik backdrop dan Escape sendiri.
            backdrop.setAttribute('data-locked', '');

            var card = document.createElement('div');
            card.className = 'dialog-card is-confirm' + (options.danger === false ? '' : ' is-danger');
            card.setAttribute('role', 'alertdialog');
            card.setAttribute('aria-modal', 'true');
            card.setAttribute('aria-labelledby', 'appConfirmTitle');
            card.setAttribute('aria-describedby', 'appConfirmText');

            var kicker = document.createElement('span');
            kicker.className = 'confirm-kicker';
            kicker.textContent = 'Konfirmasi';

            var title = document.createElement('h2');
            title.className = 'dialog-title';
            title.id = 'appConfirmTitle';
            title.textContent = options.title || 'Konfirmasi';

            var text = document.createElement('p');
            text.className = 'dialog-text';
            text.id = 'appConfirmText';
            text.textContent = options.message || 'Lanjutkan tindakan ini?';

            var actions = document.createElement('div');
            actions.className = 'dialog-actions';

            var cancel = document.createElement('button');
            cancel.type = 'button';
            cancel.className = 'btn btn-secondary';
            cancel.textContent = options.cancelText || 'Batal';

            var confirm = document.createElement('button');
            confirm.type = 'button';
            confirm.className = 'btn ' + (options.danger === false ? 'btn-primary' : 'btn-danger');
            confirm.textContent = options.okText || 'Ya, Lanjutkan';

            function preventScroll(event) {
                event.preventDefault();
            }

            function finish(result) {
                document.removeEventListener('keydown', onKeydown, true);
                backdrop.removeEventListener('wheel', preventScroll, false);
                backdrop.removeEventListener('touchmove', preventScroll, false);
                backdrop.classList.remove('open');
                if (backdrop.parentNode) backdrop.parentNode.removeChild(backdrop);
                if (previousFocus && typeof previousFocus.focus === 'function') {
                    previousFocus.focus();
                }
                resolve(result);
            }

            function onKeydown(event) {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    finish(false);
                    return;
                }
                if (['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End'].indexOf(event.key) !== -1) {
                    event.preventDefault();
                    return;
                }
                if (event.key !== 'Tab') return;

                var focusable = [cancel, confirm];
                var first = focusable[0];
                var last = focusable[focusable.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }

            cancel.addEventListener('click', function () { finish(false); });
            confirm.addEventListener('click', function () { finish(true); });
            backdrop.addEventListener('click', function (event) {
                if (event.target === backdrop) finish(false);
            });

            actions.appendChild(cancel);
            actions.appendChild(confirm);
            card.appendChild(kicker);
            card.appendChild(title);
            card.appendChild(text);
            card.appendChild(actions);
            backdrop.appendChild(card);
            document.body.appendChild(backdrop);
            // Tidak menyentuh overflow/padding body: scrollbar tetap di tempatnya
            // sehingga area transparan tidak bergeser saat dialog muncul.
            backdrop.addEventListener('wheel', preventScroll, false);
            backdrop.addEventListener('touchmove', preventScroll, false);

            document.addEventListener('keydown', onKeydown, true);
            setTimeout(function () { cancel.focus(); }, 40);
        });
    }

    window.appConfirm = appConfirm;

    /* Intercept destructive forms that opt in with data-confirm. */
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || form.tagName !== 'FORM') return;

        var message = form.getAttribute('data-confirm');
        if (!message) return;

        if (form.dataset.confirmBypass === '1') {
            delete form.dataset.confirmBypass;
            return;
        }

        event.preventDefault();
        var submitter = event.submitter && event.submitter.form === form ? event.submitter : undefined;

        appConfirm({
            title: form.getAttribute('data-confirm-title') || 'Konfirmasi',
            message: message,
            okText: form.getAttribute('data-confirm-ok') || 'Ya, Lanjutkan',
            cancelText: form.getAttribute('data-confirm-cancel') || 'Batal',
            danger: form.getAttribute('data-confirm-danger') !== 'false'
        }).then(function (confirmed) {
            if (!confirmed) return;
            form.dataset.confirmBypass = '1';
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit(submitter);
            } else {
                HTMLFormElement.prototype.submit.call(form);
            }
        });
    });

    /* --------------------------- Toggles -------------------------------- */
    document.querySelectorAll('[data-toggle-target]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = document.getElementById(btn.getAttribute('data-toggle-target'));
            if (target) target.classList.toggle('hidden');
        });
    });

    /* --------------------------- Tooltips ------------------------------- */
    /* Floating tooltip for [data-tip] so it never gets clipped by the
       scrollable table container. */
    (function () {
        var tip = null;
        var current = null;

        function ensureTip() {
            if (!tip) {
                tip = document.createElement('div');
                tip.className = 'app-tip';
                tip.setAttribute('role', 'tooltip');
                document.body.appendChild(tip);
            }
            return tip;
        }

        function show(target) {
            var text = target.getAttribute('data-tip');
            if (!text) return;
            current = target;
            var el = ensureTip();
            el.textContent = text;
            el.classList.remove('is-visible', 'is-below');

            var r = target.getBoundingClientRect();
            var tw = el.offsetWidth;
            var th = el.offsetHeight;
            var gap = 8;
            var below = r.top - th - gap < 6;
            var centerX = r.left + r.width / 2;
            var minX = tw / 2 + 6;
            var maxX = window.innerWidth - tw / 2 - 6;
            centerX = Math.max(minX, Math.min(maxX, centerX));

            el.style.left = centerX + 'px';
            el.style.top = (below ? r.bottom : r.top) + 'px';
            if (below) el.classList.add('is-below');
            el.classList.add('is-visible');
        }

        function hide(target) {
            if (!tip) return;
            if (target && target !== current) return;
            tip.classList.remove('is-visible');
            current = null;
        }

        document.addEventListener('pointerover', function (event) {
            var target = event.target.closest('[data-tip]');
            if (target && target !== current) show(target);
        });
        document.addEventListener('pointerout', function (event) {
            var target = event.target.closest('[data-tip]');
            if (!target) return;
            if (event.relatedTarget && target.contains(event.relatedTarget)) return;
            hide(target);
        });
        document.addEventListener('focusin', function (event) {
            var target = event.target.closest && event.target.closest('[data-tip]');
            if (target) show(target);
        });
        document.addEventListener('focusout', function (event) {
            var target = event.target.closest && event.target.closest('[data-tip]');
            if (target) hide(target);
        });
        window.addEventListener('scroll', function () { hide(); }, true);
        window.addEventListener('resize', function () { hide(); });
    })();

    /* -------------------- Dashboard: tab grafik ujian -------------------- */
    document.querySelectorAll('[data-chart]').forEach(function (root) {
        var tabs = root.querySelectorAll('.chart-tab');
        var series = root.querySelectorAll('.chart-series');
        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                var range = tab.getAttribute('data-range');
                tabs.forEach(function (item) {
                    var active = item === tab;
                    item.classList.toggle('active', active);
                    item.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                series.forEach(function (item) {
                    item.hidden = item.getAttribute('data-series') !== range;
                });
            });
        });
    });

    /* ------------- Tabel daftar: kartu label–nilai di ponsel ------------- */
    var mqPhone = window.matchMedia('(max-width: 720px)');
    var INDEX_LABELS = /^(no|no\.|id|#|baris)$/i;

    function tableHeaders(table) {
        var head = table.tHead;
        if (!head || !head.rows.length) return null;
        var row = head.rows[head.rows.length - 1];
        var labels = [];
        for (var i = 0; i < row.cells.length; i++) {
            var cell = row.cells[i];
            if (cell.colSpan > 1) return null;
            labels.push((cell.textContent || '').replace(/\s+/g, ' ').trim());
        }
        return labels;
    }

    function stackTable(table) {
        if (table.hasAttribute('data-stack')) return true;
        if (table.classList.contains('table-matrix')) return false;
        if (table.closest('.modal-backdrop')) return false;
        var labels = tableHeaders(table);
        if (!labels) return false;
        var body = table.tBodies[0];
        if (!body || !body.rows.length) return false;
        if (body.querySelector('td[colspan]')) return false;

        for (var r = 0; r < body.rows.length; r++) {
            var row = body.rows[r];
            if (row.cells.length < 3) return false;
            var leadDone = false;
            for (var c = 0; c < row.cells.length; c++) {
                var td = row.cells[c];
                var label = labels[c] || '';
                td.setAttribute('data-label', label);
                var text = (td.textContent || '').replace(/\s+/g, ' ').trim();
                var meaningful = text !== '' && !/^[-–—]+$/.test(text);
                var control = td.querySelector('input, select, button, a, textarea');

                if (td.querySelector('input[type="checkbox"]') && !meaningful) {
                    td.classList.add('stack-select');
                    continue;
                }
                if (label === '' && !meaningful) {
                    td.classList.add('is-index');
                    continue;
                }
                if (INDEX_LABELS.test(label) && text.length <= 12) {
                    td.classList.add('is-index');
                    continue;
                }
                if (!meaningful && !td.querySelector('.row-actions') && !control) {
                    td.classList.add('is-empty');
                    continue;
                }
                if (td.querySelector('.row-actions')) {
                    td.classList.add('stack-actions');
                }
                if (!leadDone && meaningful) {
                    td.classList.add('stack-lead');
                    leadDone = true;
                }
            }
        }
        table.setAttribute('data-stack', '');
        return true;
    }

    function unstackTable(table) {
        table.removeAttribute('data-stack');
        table.querySelectorAll('td').forEach(function (td) {
            td.classList.remove('is-index', 'is-empty', 'stack-lead', 'stack-actions', 'stack-select');
            td.removeAttribute('data-label');
        });
    }

    function markScrollable() {
        document.querySelectorAll('.table-responsive').forEach(function (wrap) {
            wrap.removeAttribute('data-scroll');
            var table = wrap.querySelector(':scope > table');
            if (!mqPhone.matches || !table || table.hasAttribute('data-stack')) return;
            if (wrap.scrollWidth <= wrap.clientWidth + 1) return;
            wrap.setAttribute('data-scroll', '');
            if (!wrap.previousElementSibling || !wrap.previousElementSibling.classList.contains('table-scroll-hint')) {
                var hint = document.createElement('p');
                hint.className = 'table-scroll-hint';
                hint.textContent = 'Geser tabel ke samping untuk melihat kolom lainnya.';
                wrap.parentNode.insertBefore(hint, wrap);
            }
        });
    }

    function refreshTables() {
        document.querySelectorAll('table').forEach(function (table) {
            if (mqPhone.matches) {
                stackTable(table);
            } else if (table.hasAttribute('data-stack')) {
                unstackTable(table);
            }
        });
        document.querySelectorAll('.table-scroll-hint').forEach(function (hint) {
            hint.remove();
        });
        markScrollable();
    }

    refreshTables();
    var tableResizeTimer = null;
    window.addEventListener('resize', function () {
        clearTimeout(tableResizeTimer);
        tableResizeTimer = setTimeout(refreshTables, 180);
    });

    /* ---------------------- Dropdown Menu Titik Tiga (Global) ---------------------- */
    function closeRowMenus(except) {
        document.querySelectorAll('.menu-wrap.open').forEach(function (w) {
            if (w === except) return;
            w.classList.remove('open');
            var trigger = w.querySelector('[data-action="toggleRowMenu"]');
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
        });
    }

    window.onAction_toggleRowMenu = function (btn) {
        var wrap = btn.closest('.menu-wrap');
        if (!wrap) return;
        var wasOpen = wrap.classList.contains('open');
        closeRowMenus(wrap);
        if (wasOpen) {
            wrap.classList.remove('open');
            btn.setAttribute('aria-expanded', 'false');
            return;
        }
        wrap.classList.add('open');
        btn.setAttribute('aria-expanded', 'true');
    };

    window.toggleRowMenu = function (e, btn) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        window.onAction_toggleRowMenu(btn);
    };

    document.querySelectorAll('[data-action="toggleRowMenu"]').forEach(function (btn) {
        btn.setAttribute('aria-expanded', 'false');
    });

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.menu-wrap')) {
            closeRowMenus();
        }
    });

    /* ---------------------- Global Event Delegation ---------------------- */
    // Modal open: <button data-modal-open="modalId">
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-modal-open]');
        if (!btn) return;
        e.preventDefault();
        var modalId = btn.getAttribute('data-modal-open');
        if (modalId) window.openModal(modalId);
    });

    // Modal close: <button data-modal-close="modalId"> or <button class="modal-close" data-modal-close>
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-modal-close], .modal-close[data-modal-close]');
        if (!btn) return;
        e.preventDefault();
        var modalId = btn.getAttribute('data-modal-close');
        if (modalId) window.closeModal(modalId);
    });

    // Generic action buttons: <button data-action="actionName" data-...>
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-action]');
        if (!btn) return;
        e.preventDefault();
        var action = btn.getAttribute('data-action');
        if (!action) return;
        var data = {};
        // Collect all data-* attributes except 'action'
        Array.from(btn.attributes).forEach(function (attr) {
            if (attr.name.startsWith('data-') && attr.name !== 'data-action') {
                var key = attr.name.slice(5); // remove 'data-'
                data[key] = attr.value;
            }
        });
        // Dispatch to onAction_* handler, then fall back to a same-named global function.
        var handler = window['onAction_' + action];
        if (typeof handler !== 'function') handler = window[action];
        if (typeof handler === 'function') {
            handler(btn, data);
        }
    });

    // Form submit delegation: <form data-form-action="actionName">
    document.addEventListener('submit', function (e) {
        var form = e.target.closest('form[data-form-action]');
        if (!form) return;
        e.preventDefault();
        var action = form.getAttribute('data-form-action');
        var handler = window['onFormSubmit_' + form.getAttribute('data-form-action')];
        if (typeof handler === 'function') {
            handler(form);
        }
    });

    // Change/input delegation: <select data-onchange="handlerName">, <input data-oninput="handlerName">
    document.addEventListener('change', function (e) {
        var el = e.target.closest('[data-onchange]');
        if (!el) return;
        var handlerName = el.getAttribute('data-onchange');
        var handler = window['onChange_' + handlerName];
        if (typeof handler === 'function') {
            handler(el);
        }
    });

    document.addEventListener('input', function (e) {
        var el = e.target.closest('[data-oninput]');
        if (!el) return;
        var handlerName = el.getAttribute('data-oninput');
        var handler = window['onInput_' + handlerName];
        if (typeof handler === 'function') {
            handler(el);
        }
    });

    // Change/input delegation: <select data-onchange="handlerName">, <input data-oninput="handlerName">
    document.addEventListener('change', function (e) {
        var el = e.target.closest('[data-onchange]');
        if (!el) return;
        var handlerName = el.getAttribute('data-onchange');
        var handler = window['onChange_' + handlerName];
        if (typeof handler === 'function') {
            handler(el);
        }
    });

    document.addEventListener('input', function (e) {
        var el = e.target.closest('[data-oninput]');
        if (!el) return;
        var handlerName = el.getAttribute('data-oninput');
        var handler = window['onInput_' + handlerName];
        if (typeof handler === 'function') {
            handler(el);
        }
    });

    /* ---------------------- Action Handlers ---------------------- */
    // Modal actions
    window.onAction_openModal = function (btn, data) {
        var modalId = data.modal || btn.getAttribute('data-modal');
        if (data.modalId) modalId = data.modalId; // backward compat
        if (modalId) window.openModal(modalId);
    };

    window.onAction_closeModal = function (btn, data) {
        var modalId = data.modal || btn.getAttribute('data-modal');
        if (modalId) window.closeModal(modalId);
    };

    window.onAction_copy = function (btn, data) {
        var text = data.text || btn.getAttribute('data-copy-text');
        if (text) {
            navigator.clipboard.writeText(text).then(function () {
                var original = btn.textContent;
                btn.textContent = 'Tersalin!';
                setTimeout(function () { btn.textContent = original; }, 1500);
            });
        }
    };

    window.onAction_print = function () {
        window.print();
    };

    // Form submit handlers
    window.onFormSubmit_submitToken = function (form) {
        window.submitToken(new Event('submit'));
    };

    window.onFormSubmit_saveGrade = function (form) {
        var answerId = form.getAttribute('data-answer-id');
        if (answerId) window.saveGrade(new Event('submit'), answerId);
    };

    window.onFormSubmit_submitReset = function (form) {
        window.submitReset(new Event('submit'));
    };

    window.onFormSubmit_submitResetLogin = function (form) {
        window.submitResetLogin(new Event('submit'));
    };

    window.onFormSubmit_submitHardReset = function (form) {
        window.submitHardReset(new Event('submit'));
    };

    window.onFormSubmit_submitAddTime = function (form) {
        window.submitAddTime(new Event('submit'));
    };

    window.onFormSubmit_submitTerminate = function (form) {
        window.submitTerminate(new Event('submit'));
    };

    window.onFormSubmit_saveGrade = function (form) {
        var answerId = form.getAttribute('data-answer-id');
        if (answerId) window.saveGrade(new Event('submit'), answerId);
    };

    // Change handlers
    window.onChange_onSelectOption = function (el) {
        var parts = el.getAttribute('data-params').split(',');
        window.onSelectOption(parseInt(parts[0]), parseInt(parts[1]), parseInt(parts[2]));
    };

    window.onChange_onToggleMultiple = function (el) {
        var parts = el.getAttribute('data-params').split(',');
        window.onToggleMultiple(parseInt(parts[0]), parseInt(parts[1]));
    };

    window.onChange_onSelectMatch = function (el) {
        var parts = el.getAttribute('data-params').split(',');
        window.onSelectMatch(parseInt(parts[0]), parseInt(parts[1]));
    };

    window.onChange_masterImportFile = function (el) {
        var nameEl = document.getElementById('masterImportName');
        if (nameEl) nameEl.textContent = el.files.length ? el.files[0].name : 'Tidak ada file yang dipilih';
    };

    window.onChange_teacherExcelFile = function (el) {
        var nameEl = document.getElementById('teacherExcelName');
        if (nameEl) nameEl.textContent = el.files.length ? el.files[0].name : 'Tidak ada file yang dipilih';
    };

    window.onChange_teacherExcelFilePage = function (el) {
        var nameEl = document.getElementById('teacherExcelNamePage');
        if (nameEl) nameEl.textContent = el.files.length ? el.files[0].name : 'Tidak ada file yang dipilih';
    };

    window.onChange_studentCsvFile = function (el) {
        var nameEl = document.getElementById('studentCsvName');
        if (nameEl) nameEl.textContent = el.files.length ? el.files[0].name : 'Tidak ada file yang dipilih';
    };

    window.onChange_studentCsvFilePage = function (el) {
        var nameEl = document.getElementById('studentCsvNamePage');
        if (nameEl) nameEl.textContent = el.files.length ? el.files[0].name : 'Tidak ada file yang dipilih';
    };

    window.onChange_masterImportFilePage = function (el) {
        var nameEl = document.getElementById('masterImportNamePage');
        if (nameEl) nameEl.textContent = el.files.length ? el.files[0].name : 'Tidak ada file yang dipilih';
    };

    window.onChange_studentCsvFilePage = function (el) {
        var nameEl = document.getElementById('studentCsvNamePage');
        if (nameEl) nameEl.textContent = el.files.length ? el.files[0].name : 'Tidak ada file yang dipilih';
    };

    // Input handlers
    window.onInput_onInputTextAnswer = function (el) {
        var parts = el.getAttribute('data-params').split(',');
        window.onInputTextAnswer(parseInt(parts[0]), el.value, parseInt(parts[2]));
    };

    window.onInput_onInputTextAnswerPage = function (el) {
        var parts = el.getAttribute('data-params').split(',');
        window.onInputTextAnswer(parseInt(parts[0]), el.value, parseInt(parts[2]));
    };

    /* ---------------------- Credential Reveal Handler ---------------------- */
    function hideCredential(btn, el) {
        if (el) {
            el.textContent = '';
            el.hidden = true;
        }
        if (btn) {
            clearTimeout(btn._credentialTimer);
            btn.classList.remove('is-revealed');
            btn.setAttribute('aria-label', 'Tampilkan password awal');
            btn.title = 'Tampilkan password awal';
        }
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.credential-reveal');
        if (!btn) return;
        e.preventDefault();

        var url = btn.dataset.revealUrl;
        var targetId = btn.dataset.target;
        var targetEl = document.getElementById(targetId);
        if (!url || !targetEl) return;

        // Sudah tampil: sembunyikan langsung tanpa memanggil server lagi,
        // supaya klik toggle tidak mencatat ulang audit "reveal".
        if (!targetEl.hidden && targetEl.textContent) {
            hideCredential(btn, targetEl);
            return;
        }

        if (btn.dataset.busy === '1') return;
        btn.dataset.busy = '1';
        btn.disabled = true;

        var meta = document.querySelector('meta[name="csrf-token"]');
        var csrf = meta ? meta.getAttribute('content') : '';

        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (!data.ok) {
                window.showToast({ variant: 'danger', title: 'Gagal', message: data.message || 'Tidak dapat mengambil password.' });
                return;
            }
            var el = document.getElementById(targetId);
            if (!el) return;

            el.textContent = data.password;
            el.hidden = false;
            btn.classList.add('is-revealed');
            btn.setAttribute('aria-label', 'Sembunyikan password awal');
            btn.title = 'Sembunyikan password (otomatis 30 detik)';

            clearTimeout(btn._credentialTimer);
            btn._credentialTimer = setTimeout(function () {
                hideCredential(btn, el);
            }, 30000);
        })
        .catch(function () {
            window.showToast({ variant: 'danger', title: 'Gagal', message: 'Koneksi gagal.' });
        })
        .finally(function () {
            btn.disabled = false;
            delete btn.dataset.busy;
        });
    });
})();
