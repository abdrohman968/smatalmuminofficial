(function () {
    'use strict';

    function qs(root, selector) {
        return root.querySelector(selector);
    }

    function qsa(root, selector) {
        return Array.prototype.slice.call(root.querySelectorAll(selector));
    }

    function showNotice(root, ok, message) {
        if (window.showToast) {
            window.showToast({ variant: ok ? 'success' : 'danger', message: message, timeout: ok ? 4000 : 0 });
            return;
        }
        var notification = qs(root, '#alertNotification');
        if (!notification) return;
        notification.className = 'alert ' + (ok ? 'alert-success' : 'alert-danger');
        notification.textContent = message;
        notification.style.display = 'flex';
    }

    function postGrade(answerId, points, feedback, csrf) {
        return fetch('/api/answers/' + answerId + '/grade', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify({ points: points, feedback: feedback })
        }).then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (data) {
                if (!response.ok || !data.ok) {
                    throw new Error(data.message || data.error || 'Terjadi kesalahan');
                }
                return data;
            });
        });
    }

    function formatPoints(value) {
        return String(Math.round(value * 100) / 100).replace('.', ',');
    }

    function init(root) {
        if (!root || root.getAttribute('data-essay-grading-ready') === '1') return;
        root.setAttribute('data-essay-grading-ready', '1');
        var csrf = root.getAttribute('data-csrf') || '';

        function cards() {
            return qsa(root, '.essay-card');
        }

        function inputFor(answerId) {
            return qs(root, '[id="points-' + answerId + '"]');
        }

        function feedbackFor(answerId) {
            return qs(root, '[id="feedback-' + answerId + '"]');
        }

        function cardFor(answerId) {
            return qs(root, '[id="card-answer-' + answerId + '"]');
        }

        function maxOf(card) {
            return parseFloat(card.getAttribute('data-max-points') || '0') || 0;
        }

        function updateQuickPreview(answerId) {
            var card = cardFor(answerId);
            var preview = qs(root, '[id="quickPreview-' + answerId + '"]');
            var input = inputFor(answerId);
            if (!card || !preview || !input) return;
            var max = maxOf(card);
            var value = input.value === '' ? NaN : parseFloat(input.value);
            if (!isFinite(value) || max <= 0) {
                preview.textContent = '';
                return;
            }
            var percent = Math.max(0, Math.min(100, (value / max) * 100));
            preview.textContent = formatPoints(value) + ' / ' + formatPoints(max) + ' poin (' + Math.round(percent) + '%)';
        }

        function updateUngradedCount() {
            var counter = qs(root, '#ungradedCount');
            if (!counter) return;
            counter.textContent = String(cards().filter(function (card) {
                return card.classList.contains('is-ungraded');
            }).length);
        }

        function markCardGraded(answerId, points) {
            var card = cardFor(answerId);
            if (!card) return;
            card.classList.remove('is-ungraded');
            card.classList.add('is-graded');
            card.style.borderLeft = 'none';
            card.setAttribute('data-saved-points', String(points));
            var badge = card.querySelector('.badge');
            if (badge) {
                badge.className = 'badge badge-success';
                badge.textContent = formatPoints(points) + '/' + formatPoints(maxOf(card)) + ' poin';
            }
            updateUngradedCount();
        }

        function setQuick(answerId, percent) {
            var card = cardFor(answerId);
            var input = inputFor(answerId);
            if (!card || !input) return;
            input.value = String(Math.round(maxOf(card) * percent / 100 * 100) / 100);
            updateQuickPreview(answerId);
            input.focus();
        }

        function updateBulkPreview() {
            var questionSelect = qs(root, '#bulkQuestion');
            var levelSelect = qs(root, '#bulkLevel');
            var preview = qs(root, '#bulkPreview');
            if (!questionSelect || !levelSelect || !preview) return;
            var option = questionSelect.options[questionSelect.selectedIndex];
            var max = option ? parseFloat(option.getAttribute('data-max') || '0') : 0;
            var percent = parseFloat(levelSelect.value);
            if (!isFinite(max) || max <= 0) {
                preview.textContent = '';
                return;
            }
            preview.textContent = '= ' + formatPoints(max * percent / 100) + ' dari ' + formatPoints(max) + ' poin';
        }

        function fillBulk() {
            var questionSelect = qs(root, '#bulkQuestion');
            var levelSelect = qs(root, '#bulkLevel');
            if (!questionSelect || !levelSelect) return;
            var questionId = questionSelect.value;
            var percent = parseFloat(levelSelect.value);
            var targets = cards().filter(function (card) {
                if (card.getAttribute('data-question-id') !== questionId) return false;
                if (!card.classList.contains('is-ungraded')) return false;
                var input = inputFor(card.getAttribute('data-answer-id'));
                return !!input && input.value === '';
            });
            if (targets.length === 0) {
                showNotice(root, false, 'Tidak ada jawaban kosong untuk soal ini.');
                return;
            }
            targets.forEach(function (card) {
                var answerId = card.getAttribute('data-answer-id');
                var input = inputFor(answerId);
                if (!input) return;
                input.value = String(Math.round(maxOf(card) * percent / 100 * 100) / 100);
                updateQuickPreview(answerId);
            });
            showNotice(root, true, targets.length + ' jawaban diisi ' + percent + '% dari poin. Klik "Simpan semua terisi" untuk menyimpan.');
        }

        function saveAllGrades() {
            var btn = qs(root, '#saveAllBtn');
            var pending = cards().filter(function (card) {
                var input = inputFor(card.getAttribute('data-answer-id'));
                if (!input || input.value === '') return false;
                var saved = card.getAttribute('data-saved-points');
                return saved === '' || parseFloat(saved) !== parseFloat(input.value);
            });
            if (pending.length === 0) {
                showNotice(root, false, 'Tidak ada nilai baru untuk disimpan.');
                return Promise.resolve();
            }
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Menyimpan...';
            }
            var saved = 0;
            var failed = 0;
            var chain = Promise.resolve();
            pending.forEach(function (card) {
                chain = chain.then(function () {
                    var answerId = card.getAttribute('data-answer-id');
                    var input = inputFor(answerId);
                    var feedbackInput = feedbackFor(answerId);
                    return postGrade(answerId, parseFloat(input.value), feedbackInput ? feedbackInput.value : '', csrf)
                        .then(function () {
                            markCardGraded(answerId, parseFloat(input.value));
                            updateQuickPreview(answerId);
                            saved++;
                        })
                        .catch(function () {
                            failed++;
                        });
                });
            });
            return chain.then(function () {
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = 'Simpan semua terisi';
                }
                if (failed === 0) {
                    showNotice(root, true, saved + ' nilai esai disimpan.');
                } else {
                    showNotice(root, false, saved + ' nilai tersimpan, ' + failed + ' gagal. Periksa kembali.');
                }
            });
        }

        function saveGrade(event, answerId) {
            event.preventDefault();
            var btn = qs(root, '[id="btn-save-' + answerId + '"]');
            var input = inputFor(answerId);
            var feedbackInput = feedbackFor(answerId);
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Menyimpan...';
            }
            return postGrade(answerId, parseFloat(input.value), feedbackInput ? feedbackInput.value : '', csrf)
                .then(function () {
                    showNotice(root, true, 'Nilai esai disimpan.');
                    markCardGraded(answerId, parseFloat(input.value));
                    updateQuickPreview(answerId);
                })
                .catch(function (err) {
                    showNotice(root, false, 'Gagal menyimpan nilai: ' + (err && err.message ? err.message : 'Terjadi kesalahan'));
                })
                .then(function () {
                    if (btn) {
                        btn.disabled = false;
                        btn.textContent = 'Simpan Nilai';
                    }
                });
        }

        function jumpEssay(direction) {
            var list = cards();
            if (list.length === 0) return;
            var current = list.findIndex(function (c) { return c.classList.contains('is-focused'); });
            var ungraded = list.filter(function (c) { return c.querySelector('.badge-warning'); });
            if (ungraded.length === 0) return;
            var target;
            if (direction >= 0) {
                var pool = current === -1 ? ungraded : ungraded.filter(function (c) {
                    return list.indexOf(c) > current;
                });
                target = (pool.length > 0 ? pool : ungraded)[0];
            } else {
                var poolBack = current === -1 ? ungraded : ungraded.filter(function (c) {
                    return list.indexOf(c) < current;
                });
                target = (poolBack.length > 0 ? poolBack[poolBack.length - 1] : ungraded[ungraded.length - 1]);
            }
            list.forEach(function (c) { c.classList.remove('is-focused'); });
            target.classList.add('is-focused');
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        function rootActive() {
            if (!root.isConnected) return false;
            var backdrop = root.closest ? root.closest('.modal-backdrop') : null;
            return !backdrop || backdrop.classList.contains('open');
        }

        root.addEventListener('click', function (event) {
            var quick = event.target.closest('[data-quick]');
            if (quick) {
                setQuick(quick.getAttribute('data-answer-id'), parseFloat(quick.getAttribute('data-quick')));
                return;
            }
            if (event.target.closest('[data-fill-bulk]')) {
                fillBulk();
                return;
            }
            if (event.target.closest('[data-save-all]')) {
                saveAllGrades();
            }
        });

        root.addEventListener('submit', function (event) {
            var form = event.target.closest('[data-save-grade]');
            if (!form) return;
            saveGrade(event, form.getAttribute('data-answer-id'));
        });

        root.addEventListener('change', function (event) {
            if (event.target.id === 'bulkQuestion' || event.target.id === 'bulkLevel') {
                updateBulkPreview();
            }
        });

        root.addEventListener('input', function (event) {
            if (event.target.id && event.target.id.indexOf('points-') === 0) {
                updateQuickPreview(event.target.id.slice('points-'.length));
            }
        });

        document.addEventListener('keydown', function (event) {
            if (!rootActive()) return;
            var tag = (event.target.tagName || '').toLowerCase();
            if (tag === 'input' || tag === 'textarea' || tag === 'select') return;
            if (event.key === 'j') { event.preventDefault(); jumpEssay(1); }
            if (event.key === 'k') { event.preventDefault(); jumpEssay(-1); }
        });

        cards().forEach(function (card) {
            updateQuickPreview(card.getAttribute('data-answer-id'));
        });
        updateBulkPreview();
    }

    window.EssayGrading = { init: init };

    document.addEventListener('DOMContentLoaded', function () {
        var root = document.querySelector('[data-essay-grading]');
        if (root) init(root);
    });
})();